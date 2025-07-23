<?php
/**
 * class-admin.php
 *
 * @package Auto_Post_to_X_Ultimate
 * @since 1.3.0
*/

/**
 * Admin Frontend Functions
 * Handles meta boxes, post editing interface, and AJAX requests
 */

if (!defined('ABSPATH')) {
    exit;
}

class Avir_AutoPost_X_Admin {
    private $main_plugin;
    private $defaults;
    
    public function __construct($plugin = null) {
        // Check if plugin instance is provided
        if ($plugin instanceof Avir_AutoPost_X_AutoPoster) {
            $this->main_plugin = $plugin;
            $this->defaults = $plugin->get_defaults();
        } else {
            // Fallback to default values if no plugin instance provided
            $this->defaults = [
                'excerpt_mode' => 'chars',
                'excerpt_length' => 260,
                'max_characters' => 280,
                'read_more_text' => 'Read more at',
                'link_same_line' => 'no',
                'link_prefix' => 'ðŸ‘‰',
                'strip_headers' => 'yes',
                'textarea_height' => 248,
                'suggested_excerpt_lengths' => [
                    'basic' => [
                        'words' => 40,
                        'chars' => 280
                    ],
                    'standard' => [
                        'words' => 70,
                        'chars' => 400
                    ],
                    'premium' => [
                        'words' => 4386,
                        'chars' => 25000
                    ]
                ]
            ];
        }

        // Add hooks
        add_action('add_meta_boxes', array($this, 'add_meta_box'));
        add_action('wp_ajax_avir_twitter_post', array($this, 'handle_twitter_post'));
        add_action('wp_ajax_avir_update_tweet_status', array($this, 'handle_tweet_status_update'));
		add_action('wp_ajax_avir_twitter_x_toggle_status', array($this, 'handle_toggle_status'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
        //add_action('save_post', array($this, 'save_post_meta'));
        

        // Get all supported post types
		$supported_types = get_option('avir_twitter_x_supported_post_types', array('post', 'page'));

		// Add status column if enabled
		if (get_option('avir_twitter_x_show_status_column', 'yes') === 'yes') {
			foreach ($supported_types as $post_type) {
				// Use consistent hook format for all post types
				add_filter("manage_{$post_type}_posts_columns", [$this, 'add_status_column']);
				add_action("manage_{$post_type}_posts_custom_column", [$this, 'display_status_column'], 10, 2);
				add_filter("manage_edit-{$post_type}_sortable_columns", [$this, 'make_status_column_sortable']);
			}

			// Common sorting handler
			add_action('pre_get_posts', [$this, 'handle_status_column_sorting']);
		}

    }
	
	public function add_status_column($columns) {
		$columns['avir-twitter-x-autoposter-col-status'] = '<span class="status-icon" title="' . 
			esc_attr__('Posted to X/Twitter', 'avir-autopost-to-x-ultimate') . '">ð•</span>';
		return $columns;
	}

	public function display_status_column($column, $post_id) {
		if ($column === 'avir-twitter-x-autoposter-col-status') {
			$posted = get_post_meta($post_id, '_avir_x_post_status', true) === 'posted';
			$post_count = (int)get_post_meta($post_id, '_avir_x_post_count', true);
			$nonce = wp_create_nonce('avir_twitter_x_toggle_status_' . $post_id);

			echo '<span class="avir-twitter-x-autoposter-column-status ' . ($posted ? 'posted' : 'not-posted') . '" ' .
				 'data-post-id="' . esc_attr($post_id) . '" ' .
				 'data-count="' . esc_attr($post_count) . '" ' .
				 'data-nonce="' . esc_attr($nonce) . '" ' .
				 'title="' . esc_attr($posted ? sprintf(__('Posted %d times', 'avir-autopost-to-x-ultimate'), $post_count) : __('Not Posted', 'avir-autopost-to-x-ultimate')) . '">' .
				 '𝕏' . ($post_count > 0 ? '<span class="post-count">' . esc_html($post_count) . '</span>' : '') . '</span>';
		}
	}

	public function make_status_column_sortable($columns) {
		$columns['avir-twitter-x-autoposter-col-status'] = 'avir-twitter-x-autoposter-col-status';
		return $columns;
	}

	public function handle_status_column_sorting($query) {
		if (!is_admin() || !$query->is_main_query()) {
			return;
		}

		$orderby = $query->get('orderby');
		if ($orderby === 'avir-twitter-x-autoposter-col-status') {
			$query->set('meta_key', '_avir_x_post_status');
			$query->set('orderby', 'meta_value');
		}
	}
	
	public function handle_toggle_status() {
		// Get post ID early to check permissions
		$post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;

		// Verify nonce with post ID included in the action
		if (!check_ajax_referer('avir_twitter_x_toggle_status_' . $post_id, 'nonce', false)) {
			wp_send_json_error(__('Invalid nonce', 'avir-autopost-to-x-ultimate'));
			return;
		}

		// Check user capabilities
		if (!current_user_can('edit_post', $post_id)) {
			wp_send_json_error(__('Permission denied', 'avir-autopost-to-x-ultimate'));
			return;
		}

		$current_status = get_post_meta($post_id, '_avir_x_post_status', true);
		$new_status = ($current_status === 'posted') ? 'not_posted' : 'posted';

		// Update post count
		$post_count = (int)get_post_meta($post_id, '_avir_x_post_count', true);

		if ($new_status === 'posted') {
			// If manually setting to posted, set count to 1 if it was 0
			if ($post_count === 0) {
				$post_count = 1;
			}
		} else {
			// If setting to not posted, reset count to 0
			$post_count = 0;
		}

		update_post_meta($post_id, '_avir_x_post_status', $new_status);
		update_post_meta($post_id, '_avir_x_post_count', $post_count);

		wp_send_json_success([
			'status' => $new_status,
			'count' => $post_count
		]);
}



	
	public function add_meta_box() {
		// Get supported post types from settings
		$supported_types = get_option('avir_twitter_x_supported_post_types', array('post', 'page'));

		// Allow developers to filter supported post types
		$supported_types = apply_filters('avir_twitter_x_supported_post_types', $supported_types);

		// Add meta box to each supported post type
		foreach ($supported_types as $post_type) {
			add_meta_box(
				'avir-twitter-x-autoposter-meta-box',
				__('AVIR Auto Post to X Ultimate', 'avir-autopost-to-x-ultimate'),
				array($this, 'meta_box_callback'),
				$post_type,
				'side',
				'high'
			);
		}
	}


	public function handle_tweet_status_update() {
		// Verify nonce first
		if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'avir_twitter_x_autoposter_nonce')) {
			wp_send_json_error(__('Security check failed', 'avir-autopost-to-x-ultimate'));
			return;
		}

		$post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;

		// Check user capabilities
		if (!current_user_can('edit_post', $post_id)) {
			wp_send_json_error(__('Permission denied', 'avir-autopost-to-x-ultimate'));
			return;
		}

		$status = isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : '';

		update_post_meta($post_id, '_avir_x_post_status', $status);

		// Update post count
		$post_count = (int)get_post_meta($post_id, '_avir_x_post_count', true);
		if ($status === 'posted') {
			// If manually setting to posted, set count to 1 if it was 0
			if ($post_count === 0) {
				$post_count = 1;
			}
			update_post_meta($post_id, '_avir_x_post_date', current_time('mysql'));
		} else {
			// If setting to not posted, reset count to 0
			$post_count = 0;
			delete_post_meta($post_id, '_avir_x_post_id');
			delete_post_meta($post_id, '_avir_x_post_date');
		}
		update_post_meta($post_id, '_avir_x_post_count', $post_count);

		wp_send_json_success([
			'message' => __('Status updated successfully', 'avir-autopost-to-x-ultimate'),
			'status' => $status,
			'count' => $post_count,
			'date' => current_time('mysql')
		]);
}


	
    
	public function meta_box_callback($post) {
		wp_nonce_field('avir_twitter_x_autoposter_nonce', 'avir_twitter_x_autoposter_nonce');
		
		// Check API credentials first
		if (!Avir_AutoPost_X_AutoPoster::are_api_credentials_set()) {
			echo '<div class="notice notice-warning inline" style="margin: 10px 0; padding: 10px;">';
			echo '<p><strong>' . esc_html(__('API Configuration Required', 'avir-autopost-to-x-ultimate')) . '</strong></p>';
			echo '<p>' . sprintf(/* translators: Preserve HTML & Syntax. */
				esc_html(__('Please configure your Twitter/X API credentials in the %1$splugin settings%2$s to enable posting.', 'avir-autopost-to-x-ultimate')),
				'<a href="' . esc_html(admin_url('options-general.php?page=avir-twitter-x-autoposter')) . '">',
				'</a>'
			) . '</p>';
			echo '</div>';
			return; // Don't show the rest of the meta box
		}
		
		// Get post type specific text
		$post_type_obj = get_post_type_object($post->post_type);
		$post_type_name = $post_type_obj->labels->singular_name;

		// Adjust button text based on post type
		$post_button_text = sprintf(/* translators: Preserve HTML & Syntax. */
			__('Post %s to X', 'avir-autopost-to-x-ultimate'),
			$post_type_name
		);
		
		$defaults = $this->defaults;
        $textarea_height = get_option('avir_twitter_x_textarea_height', $defaults['textarea_height']);
		$char_limit = get_option('avir_twitter_x_char_limit', $defaults['max_characters']);

        // Get other defaults as needed
		$post_url = get_permalink($post->ID);
		$post_title = get_the_title($post->ID);
		$post_excerpt = $this->generate_twitter_excerpt($post->ID);

		// Get saved meta values
		$hashtags = get_post_meta($post->ID, '_avir_x_hashtags', true);
		$hashtag_position = get_post_meta($post->ID, '_avir_x_hashtag_position', true) ?: 'bottom';
		
		// Get saved custom excerpt
    	$custom_excerpt = get_post_meta($post->ID, '_avir_x_custom_excerpt', true);
		
		// Clean up HTML entities in title and excerpt
		$post_title = html_entity_decode($post_title, ENT_QUOTES, 'UTF-8');
		$post_excerpt = $this->generate_twitter_excerpt($post->ID);

		// Get settings
		$read_more_text = get_option('avir_twitter_x_read_more_text', $this->defaults['read_more_text']);
		$link_same_line = get_option('avir_twitter_x_link_same_line', $this->defaults['link_same_line']);
		$link_prefix = get_option('avir_twitter_x_link_prefix', $this->defaults['link_prefix']);
		
		
		// Don't save meta for auto-draft posts or posts with "Auto Draft" title
		$post_status_check = get_post($post->ID);
		if ($post_status_check->post_status === 'auto-draft' || $post_status_check->post_title === 'Auto Draft') {
			$default_text ='';
		
		// Use saved custom excerpt if available, otherwise build default text
		} else {
			if (!empty($custom_excerpt)) {
				$default_text = $custom_excerpt;
			} else {
				// Build default text based on settings
				if ($link_same_line === 'yes') {
					$default_text = $post_title . "\n\n" . $post_excerpt . "\n\n" . $read_more_text . " " . $link_prefix . " " . $post_url;
				} else {
					$default_text = $post_title . "\n\n" . $post_excerpt . "\n\n" . $read_more_text . "\n" . $link_prefix . " " . $post_url;
				}
			}
		}

		// Get character limit from settings
		$char_limit = get_option('avir_twitter_x_char_limit', $this->defaults['max_characters']);

		// Check post status and Twitter post status
		$is_published = get_post_status($post->ID) === 'publish';
		$twitter_post_id = get_post_meta($post->ID, '_avir_x_post_id', true);
		$twitter_post_date = get_post_meta($post->ID, '_avir_x_post_date', true);
		
		// Tweet Status
		$tweet_status = get_post_meta($post->ID, '_avir_x_post_status', true) ?: 'not_posted';
		$tweet_id = get_post_meta($post->ID, '_avir_x_post_id', true);
		$tweet_date = get_post_meta($post->ID, '_avir_x_post_date', true);
        
		$status_class = $tweet_status === 'posted' ? 'posted' : 'not-posted';
        $status_text = $tweet_status === 'posted' ? __('Posted', 'avir-autopost-to-x-ultimate') : __('Not Posted', 'avir-autopost-to-x-ultimate');
		

		?>
		<div id="avir-twitter-x-autoposter-meta-box">
            <?php if (!$is_published): ?>
                <div class="avir-twitter-x-autoposter-publish-first-notice">
                    <div>
                        <strong><?php esc_html_e('Note:', 'avir-autopost-to-x-ultimate'); ?></strong> 
                        <?php esc_html_e('You need to publish this post first, then return here to post.', 'avir-autopost-to-x-ultimate'); ?>
                    </div>
                </div>
            <?php endif; ?>
			<?php if ($is_published): ?>
				<?php 
				// Get post count
				$post_count = (int)get_post_meta($post->ID, '_avir_x_post_count', true);
				if ($status_text and !$post_count) {
					$post_count_text = $status_text;
				} else {
					$post_count_text = $post_count > 0 ? sprintf(__('Posted %d times', 'avir-autopost-to-x-ultimate'), $post_count) : __('Not Posted', 'avir-autopost-to-x-ultimate');
				}
				?>
				<div id="avir-twitter-x-autoposter-status-section" class="avir-twitter-x-autoposter-status-section">
					<div class="avir-twitter-x-autoposter-status-indicator <?php echo esc_html($status_class); ?>" data-status="<?php echo esc_html($tweet_status); ?>" data-count="<?php echo esc_attr($post_count); ?>">
						<div class="status-row">
							<span class="status-icon"></span>
							<span class="status-text"><?php echo esc_html($post_count_text); ?></span>
						</div>
						<small class="status-hint"><?php esc_html_e('(click to change status)', 'avir-autopost-to-x-ultimate'); ?></small>
					</div>
					<div id="tweet_details" class="avir-twitter-x-autoposter-posted-status-details" <?php echo esc_html($tweet_status) !== 'posted' ? 'style="display:none;"' : ''; ?>>
						<?php if ($tweet_date): ?>
							<div class="avir-twitter-x-autoposter-posted-status-date">
								<?php 
								$date_time = new DateTime($tweet_date);
								echo sprintf(/* translators: Preserve HTML & Syntax. */
									esc_html(__('%1$s (%2$s)', 'avir-autopost-to-x-ultimate')),
									esc_html(human_time_diff(strtotime($tweet_date), current_time('timestamp')) . ' ago'),
									esc_html($date_time->format('M j, Y g:i A'))
								); 
								?>
							</div>
						<?php endif; ?>
						<?php if ($tweet_id): ?>
							<p class="avir-twitter-x-autoposter-posted-status-id">
								<?php esc_html_e('X Post ID:', 'avir-autopost-to-x-ultimate'); ?> 
								<code><?php echo esc_html($tweet_id); ?></code>
							</p>
						<?php endif; ?>
					</div>
				</div>
				<p>
					<b><a href="#" id="avir-twitter-x-toggle-post-settings"><?php esc_html_e('+ Create Post', 'avir-autopost-to-x-ultimate'); ?></a></b>
				</p>

				<div id="avir-twitter-x-autoposter-post-settings" style="display: none;">

					<p>
						<label for="avir-twitter-x-autoposter-post-text"><strong><?php esc_html_e('Post Text:', 'avir-autopost-to-x-ultimate'); ?></strong></label>
						<span class="avir-twitter-x-autoposter-excerpt-settings">
							(<a href="<?php echo esc_html(admin_url('options-general.php?page=avir-twitter-x-autoposter#excerpt_length')); ?>" 
								class="avir-twitter-x-autoposter-highlight-setting"><?php esc_html_e('set default excerpt length', 'avir-autopost-to-x-ultimate'); ?></a>)
						</span>
						<textarea id="avir-twitter-x-autoposter-post-text" 
							name="avir-twitter-x-autoposter-post-text" rows="12" style="width: 100%; height: <?php echo esc_attr($textarea_height); ?>px; resize: vertical;" data-char-limit="<?php echo esc_attr($char_limit); ?>" placeholder="<?php esc_html_e('Enter your X-post text...', 'avir-autopost-to-x-ultimate'); ?>"><?php echo esc_textarea($default_text); ?></textarea>
						<div class="avir-twitter-x-autoposter-editor-actions">
							<button type="button" id="avir-copy-post-text" class="button button-secondary">
								<span class="dashicons dashicons-clipboard"></span> <?php esc_html_e('Copy', 'avir-autopost-to-x-ultimate'); ?>
							</button>
							<button type="button" id="avir-save-draft" class="button button-secondary">
								<span class="dashicons dashicons-saved"></span> <?php esc_html_e('Save Draft', 'avir-autopost-to-x-ultimate'); ?>
							</button>
						</div>
						<div class="avir-twitter-x-autoposter-char-count-wrapper">
							<span id="avir-twitter-x-autoposter-char-count">0</span>/<?php echo esc_html($char_limit); ?> <?php esc_html_e('characters', 'avir-autopost-to-x-ultimate'); ?>
							(<a href="<?php echo esc_html(admin_url('options-general.php?page=avir-twitter-x-autoposter#twitter_char_limit')); ?>" 
								class="avir-twitter-x-autoposter-highlight-setting"><?php esc_html_e('set limit', 'avir-autopost-to-x-ultimate'); ?></a>)
						</div>
					</p>

					<p>
						<label for="avir-twitter-x-autoposter-hashtags"><strong><?php esc_html_e('Hashtags:', 'avir-autopost-to-x-ultimate'); ?></strong></label>
						<input type="text" id="avir-twitter-x-autoposter-hashtags" name="avir-twitter-x-autoposter-hashtags" 
							style="width: 100%;" 
							value="<?php echo esc_attr($hashtags); ?>" 
							placeholder="<?php esc_html_e('#example #hashtag', 'avir-autopost-to-x-ultimate'); ?>" />
						<small><?php esc_html_e('Separate hashtags with spaces', 'avir-autopost-to-x-ultimate'); ?></small>
					</p>

					<p>
						<label for="avir-twitter-x-autoposter-hashtag-position"><strong><?php esc_html_e('Hashtag Position:', 'avir-autopost-to-x-ultimate'); ?></strong></label>
						<select id="avir-twitter-x-autoposter-hashtag-position" name="avir-twitter-x-autoposter-hashtag-position" style="width: 100%;">
							<option value="top" <?php selected($hashtag_position, 'top'); ?>><?php esc_html_e('At the top of post', 'avir-autopost-to-x-ultimate'); ?></option>
							<option value="bottom" <?php selected($hashtag_position, 'bottom'); ?>><?php esc_html_e('At the bottom of post', 'avir-autopost-to-x-ultimate'); ?></option>
						</select>
					</p>

					<p>
						<label>
							<input type="checkbox" id="avir_include_featured_image" name="avir_include_featured_image" 
								value="1" <?php checked(has_post_thumbnail($post->ID), true); ?> 
								<?php echo has_post_thumbnail($post->ID) ? '' : 'disabled'; ?>>
							<?php esc_html_e('Include featured image', 'avir-autopost-to-x-ultimate'); ?> 
							<?php echo !has_post_thumbnail($post->ID) ? esc_html(__('(No featured image set)', 'avir-autopost-to-x-ultimate')) : ''; ?>
						</label>
					</p>
					<p>
						<label>
							<input type="checkbox" id="avir_preview_post" name="avir_preview_post" checked>
							<?php esc_html_e('Preview post before sending', 'avir-autopost-to-x-ultimate'); ?>
						</label>
					</p>

                    <p>
                        <button type="button" id="avir_post_to_twitter" class="button button-primary" style="width: 100%;">
                            <?php 
                            if ($twitter_post_id) {
                                esc_html_e('Post Again to X', 'avir-autopost-to-x-ultimate');
                            } else {
                                esc_html_e('Post to X', 'avir-autopost-to-x-ultimate');
                            }
                            ?>
                        </button>
                    </p>
				</div> <div id="avir_twitter_response" style="margin-top: 10px;"></div>
			<?php endif; ?>
		</div>



		

		<!-- Preview Modal -->
		<div id="avir-twitter-x-autoposter-preview-modal" class="avir-twitter-x-autoposter-modal">
			<div class="avir-twitter-x-autoposter-modal-content">
				<span class="avir-twitter-x-autoposter-modal-close">Ã—</span>
				<span class="avir-twitter-x-autoposter-modal-title"><?php esc_html_e('Preview Post', 'avir-autopost-to-x-ultimate'); ?></span>
				<div class="avir-twitter-x-autoposter-preview-container">
					<div class="avir-twitter-x-autoposter-preview-header">
						<img src="<?php echo esc_html(get_avatar_url(get_current_user_id())); ?>" class="avir-twitter-x-autoposter-preview-avatar">
						<div class="avir-twitter-x-autoposter-preview-name">
							<?php $user = wp_get_current_user(); ?>
							<strong><?php echo esc_html($user->display_name); ?></strong>
							<span>@<?php echo esc_html($user->user_login); ?></span>
						</div>
					</div>
					<div class="avir-twitter-x-autoposter-preview-content"></div>
					<?php if (has_post_thumbnail($post->ID)): ?>
					<div class="avir-twitter-x-autoposter-preview-image">
						<?php 
						if (has_post_thumbnail($post->ID)) {
							$featured_img_url = get_the_post_thumbnail_url($post->ID, 'medium');
							echo '<img src="' . esc_url($featured_img_url) . '" alt="Featured Image">';
						}
						?>
					</div>
					<?php endif; ?>
				</div>
				<div class="avir-twitter-x-autoposter-preview-actions">
					<button type="button" class="button button-primary" id="avir-send-tweet">
						<?php esc_html_e('Post to X', 'avir-autopost-to-x-ultimate'); ?>
					</button>
					<button type="button" class="button" id="avir-edit-tweet">
						<?php esc_html_e('Close', 'avir-autopost-to-x-ultimate'); ?>
					</button>
				</div>
			</div>
		</div>

		<?php
	}

	

    /**
     * Generate optimized excerpt for Twitter/X posts
     */
    private function generate_twitter_excerpt($post_id) {
		$mode = get_option('avir_twitter_x_excerpt_mode', $this->defaults['excerpt_mode']);
		$length = get_option('avir_twitter_x_excerpt_length', $this->defaults['excerpt_length']);

		// Get raw content
		$post = get_post($post_id);
		$raw_content = $post->post_content;

		// Strip headers if setting is enabled
		if (get_option('avir_twitter_x_strip_headers', $this->defaults['strip_headers']) === 'yes') {
			$raw_content = preg_replace('/\<h[1-6][^>]*\>.*?<\/h[1-6]\>\s*/is', '', $raw_content);
		}

		$raw_content = strip_shortcodes($raw_content);
		$raw_content = wp_strip_all_tags($raw_content);

		// Apply length limits based on mode
		if ($mode === 'words') {
			$words = explode(' ', $raw_content);
			$words = array_slice($words, 0, $length);
			$excerpt = implode(' ', $words);
		} else {
			$excerpt = mb_substr($raw_content, 0, $length);
			// Trim to nearest word
			$last_space = mb_strrpos($excerpt, ' ');
			if ($last_space !== false) {
				$excerpt = mb_substr($excerpt, 0, $last_space);
			}
		}

		// Add ellipsis if shortened
		if (strlen($raw_content) > strlen($excerpt)) {
			$excerpt .= '...';
		}

		return trim($excerpt);
	}


    /**
     * Helper function to trim words without WP filters
     */
    private function custom_trim_words($text, $num_words) {
        $text = strip_shortcodes($text);
        $text = wp_strip_all_tags($text);
        $words_array = preg_split("/[\n\r\t ]+/", $text, $num_words + 1, PREG_SPLIT_NO_EMPTY);
        
        if (count($words_array) > $num_words) {
            array_pop($words_array);
            $text = implode(' ', $words_array);
        } else {
            $text = implode(' ', $words_array);
        }
        
        return $text;
    }

    /**
     * Helper function to trim text to nearest word boundary
     */
    private function trim_to_nearest_word($text, $max_chars) {
        $text = trim($text);
        if (mb_strlen($text) <= $max_chars) {
            return $text;
        }
        
        $text = mb_substr($text, 0, $max_chars);
        $last_space = mb_strrpos($text, ' ');
        
        if ($last_space !== false) {
            $text = mb_substr($text, 0, $last_space);
        }
        
        return $text;
    }
    
    /**
     * Save post meta data
     */
	 public function save_post_meta($post_id) {
		// Verify nonce
		if (!isset($_POST['avir_twitter_x_autoposter_nonce']) || 
			!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['avir_twitter_x_autoposter_nonce'])), 'avir_twitter_x_autoposter_nonce')) {
			return;
		}

		// Check autosave
		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}

		// Check permissions
		if (!current_user_can('edit_post', $post_id)) {
			return;
		}
		 
    
		// Don't save meta for auto-draft posts or posts with "Auto Draft" title
		$post = get_post($post_id);

		if (!$post->post_status === 'published') {
			return;
		}
		 
		// Save custom excerpt
		if (isset($_POST['avir-twitter-x-autoposter-post-text'])) {
			update_post_meta($post_id, '_avir_x_custom_excerpt', 
				sanitize_textarea_field(wp_unslash($_POST['avir-twitter-x-autoposter-post-text'])));
		}

		// Save hashtags
		if (isset($_POST['avir-twitter-x-autoposter-hashtags'])) {
			update_post_meta($post_id, '_avir_x_hashtags', 
				sanitize_text_field(wp_unslash($_POST['avir-twitter-x-autoposter-hashtags'])));
		}

		// Save hashtag position
		if (isset($_POST['avir-twitter-x-autoposter-hashtag-position'])) {
			update_post_meta($post_id, '_avir_x_hashtag_position', 
				sanitize_text_field(wp_unslash($_POST['avir-twitter-x-autoposter-hashtag-position'])));
		}
	}

	
    public function handle_twitter_post() {
		// Verify nonce first
		if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'avir_twitter_x_autoposter_nonce')) {
			wp_send_json_error(__('Security check failed', 'avir-autopost-to-x-ultimate'));
			return;
		}

		// Get post ID early to check permissions
		$post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;

		// Check user capabilities
		if (!current_user_can('edit_post', $post_id)) {
			wp_send_json_error(__('Insufficient permissions', 'avir-autopost-to-x-ultimate'));
			return;
		}

		// Now it's safe to process the request
		$post_x_text = isset($_POST['post_x_text']) ? sanitize_textarea_field(wp_unslash($_POST['post_x_text'])) : '';
		$raw_post_text = isset($_POST['raw_post_text']) ? sanitize_textarea_field(wp_unslash($_POST['raw_post_text'])) : '';
		$include_image = isset($_POST['include_image']) && $_POST['include_image'] === 'true';

		// Save the raw post text to database (without hashtags)
		update_post_meta($post_id, '_avir_x_custom_excerpt', $raw_post_text);
		// Save hashtags
		if (isset($_POST['hashtags'])) {
			update_post_meta($post_id, '_avir_x_hashtags', sanitize_text_field(wp_unslash($_POST['hashtags'])));
		}
		// Save hashtag position
		if (isset($_POST['hashtag_position'])) {
			update_post_meta($post_id, '_avir_x_hashtag_position', sanitize_text_field(wp_unslash($_POST['hashtag_position'])));
		}

		// Get Twitter/X API credentials
		$api_key = get_option('avir_twitter_x_api_key');
		$api_key_secret = get_option('avir_twitter_x_api_key_secret');
		$access_token = get_option('avir_twitter_x_access_token');
		$access_token_secret = get_option('avir_twitter_x_access_token_secret');

		if (empty($api_key) || empty($api_key_secret) || empty($access_token) || empty($access_token_secret)) {
			wp_send_json_error(__('Twitter/X API credentials not configured. Please check plugin settings.', 'avir-autopost-to-x-ultimate'));
		}
		
		// Save successful post status as if it was posted
		update_post_meta($post_id, '_avir_x_post_status', 'posted');
		update_post_meta($post_id, '_avir_x_post_date', current_time('mysql'));

		// TESTING MODE: Skip actual API call but save the data
		if (1==2) {
			wp_send_json_success(__('TEST MODE: Post saved successfully (not sent to X/Twitter)', 'avir-autopost-to-x-ultimate'));
		
		// Save post DRAFT meta data
		} elseif (isset($_POST['save_draft']) && $_POST['save_draft'] === 'true') {
			update_post_meta($post_id, '_avir_x_custom_excerpt', $raw_post_text);
			update_post_meta($post_id, '_avir_x_hashtags', sanitize_text_field(wp_unslash($_POST['hashtags'])));
			update_post_meta($post_id, '_avir_x_hashtag_position', sanitize_text_field(wp_unslash($_POST['hashtag_position'])));
			
			if (1==2) {
				$post_count = (int)get_post_meta($post_id, '_avir_x_post_count', true);
				$post_count++;
				update_post_meta($post_id, '_avir_x_post_count', $post_count);
			}
			wp_send_json_success(__('<b>Draft saved successfully</b> (not sent to X/Twitter)', 'avir-autopost-to-x-ultimate'));
		
			return;
		
		} else {
			try {
				$api = new Avir_AutoPost_X_API();
				$result = $api->post_to_twitter_x($post_x_text, $post_id, $include_image);
				if ($result) {
					
					// Increment post count
					$post_count = (int)get_post_meta($post_id, '_avir_x_post_count', true);
					$post_count++;
					update_post_meta($post_id, '_avir_x_post_count', $post_count);

					wp_send_json_success([
						'message' => __('Tweet posted successfully!', 'avir-autopost-to-x-ultimate'),
						'count' => $post_count
					]);
					
				} else {
					wp_send_json_error(__('Failed to post tweet', 'avir-autopost-to-x-ultimate'));
				}
			} catch (Exception $e) {
				wp_send_json_error($e->getMessage());
			}
		}
	}

    
public function enqueue_scripts($hook) {
    if ($hook === 'post.php' || $hook === 'post-new.php' || $hook === 'edit.php') {
        // Enqueue CSS first
        wp_enqueue_style(
            'avir-twitter-x-autoposter-admin',
            AVIR_AUTOPOST_X_PLUGIN_URL . 'assets/admin-style.css',
            array(),
            AVIR_AUTOPOST_X_VERSION
        );

        // Ensure jQuery is properly loaded
        wp_enqueue_script('jquery');

        // Enqueue main admin script
        wp_enqueue_script(
            'avir-twitter-x-autoposter-admin',
            AVIR_AUTOPOST_X_PLUGIN_URL . 'assets/admin-script.js',
            array('jquery'),
            AVIR_AUTOPOST_X_VERSION,
            false // Load in header instead of footer
        );

        // Localize script
        wp_localize_script('avir-twitter-x-autoposter-admin', 'avirAutoPostXAjax', array(
			'ajaxurl' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('avir_twitter_x_toggle_status'),  // Correct nonce action
			'settings_url' => admin_url('options-general.php?page=avir-twitter-x-autoposter'), // Fixed URL
			'strings' => array(
				'posting' => __('Posting...', 'avir-autopost-to-x-ultimate'),
				'posted' => __('Posted to Twitter/X!', 'avir-autopost-to-x-ultimate'),
				/* translators: Preserve HTML & Syntax. */
				'posted_time' => __('Posted: %s', 'avir-autopost-to-x-ultimate'),
				'success' => __('Successfully posted to Twitter/X!', 'avir-autopost-to-x-ultimate'),
				'error' => __('Error:', 'avir-autopost-to-x-ultimate'),
				'network_error' => __('Network error occurred', 'avir-autopost-to-x-ultimate'),
				'preview' => __('Preview Post', 'avir-autopost-to-x-ultimate'),
				'post' => __('Post to X', 'avir-autopost-to-x-ultimate'),
				'post_again' => __('Post Again to Twitter/X', 'avir-autopost-to-x-ultimate'),
				/* translators: Preserve HTML & Syntax. */
				'length_exceeded' => __('Your post length (%1$d characters) exceeds the current limit of %2$d characters. You can %3$s in the plugin settings.', 'avir-autopost-to-x-ultimate'),
				'adjust_limit' => __('adjust the character limit', 'avir-autopost-to-x-ultimate'),
			)
		));
    }

    // Settings page specific scripts
    if ($hook === 'settings_page_avir-twitter-x-autoposter') {
        // Enqueue settings CSS
        wp_enqueue_style(
            'avir-twitter-x-autoposter-settings',
            AVIR_AUTOPOST_X_PLUGIN_URL . 'assets/admin-style.css',
            array(),
            AVIR_AUTOPOST_X_VERSION
        );

        // Enqueue settings script
        wp_enqueue_script(
            'avir-twitter-x-autoposter-settings',
            AVIR_AUTOPOST_X_PLUGIN_URL . 'assets/settings-script.js',
            array('jquery'),
            AVIR_AUTOPOST_X_VERSION,
            false // Load in header
        );

        // Localize settings script
        wp_localize_script('avir-twitter-x-autoposter-settings', 'avirAutoPostXSettings', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('avir_twitter_x_test_connection'),
            'strings' => array(
                'testing' => __('Testing Connection...', 'avir-autopost-to-x-ultimate'),
                'success' => __('Connection successful!', 'avir-autopost-to-x-ultimate'),
                'error' => __('Connection failed:', 'avir-autopost-to-x-ultimate'),
                'account_info' => __('Account Information:', 'avir-autopost-to-x-ultimate')
            )
        ));
    }
}

	
	
}
