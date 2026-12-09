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

require_once __DIR__ . '/class-x-text.php';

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
                'link_prefix' => 'Ã°Å¸â€˜â€°',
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
        add_action('wp_ajax_avir_regenerate_post', array($this, 'regenerate_post'));
        add_action('wp_ajax_avir_twitter_post', array($this, 'handle_twitter_post'));
        add_action('wp_ajax_avir_confirm_manual_share', array($this, 'confirm_manual_share'));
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
			esc_attr__('Posted to X/Twitter', 'avir-autopost-to-x-ultimate') . '">𝕏</span>';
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
            update_post_meta($post_id, '_avir_x_post_date', current_time('mysql'));
			// If manually setting to posted, set count to 1 if it was 0
			if ($post_count === 0) {
				$post_count = 1;
			}
		} else {
			// If setting to not posted, reset count to 0
			$post_count = 0;
            delete_post_meta($post_id, '_avir_x_post_id');
            delete_post_meta($post_id, '_avir_x_post_date');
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
        if (!in_array($status, array('posted', 'not_posted'), true)) {
            wp_send_json_error(__('Invalid status', 'avir-autopost-to-x-ultimate'));
        }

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
		
        $manual_mode = Avir_AutoPost_X_AutoPoster::get_publishing_mode() === 'manual';
        $api_ready = Avir_AutoPost_X_AutoPoster::are_api_credentials_set();
        $button_text = $manual_mode ? __('Share on X (Free)', 'avir-autopost-to-x-ultimate') : __('Post to X via API', 'avir-autopost-to-x-ultimate');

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
        $hashtags = get_post_meta($post->ID, '_avir_x_hashtags', true);
        $hashtag_position = get_post_meta($post->ID, '_avir_x_hashtag_position', true) ?: 'bottom';
        $custom_excerpt = get_post_meta($post->ID, '_avir_x_custom_excerpt', true);
        $format = $this->post_format($post->ID);
        $site_limit = $this->format_limit('site', 280);
        $char_limit = $format['limit'];
        if ($post->post_status === 'auto-draft' || $post->post_title === 'Auto Draft') {
            $default_text = '';
        } else {
            $default_text = !empty($custom_excerpt) ? $custom_excerpt : $this->build_post_text($post->ID, null, null, $format, $hashtags);
        }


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
		<div id="avir-twitter-x-autoposter-meta-box" data-post-id="<?php echo esc_attr($post->ID); ?>" data-mode="<?php echo esc_attr($manual_mode ? 'manual' : 'api'); ?>" data-api-ready="<?php echo esc_attr($api_ready ? 'yes' : 'no'); ?>">
            <p class="avir-publishing-mode"><strong><?php echo esc_html($manual_mode ? __('Manual Sharing (Free)', 'avir-autopost-to-x-ultimate') : __('Direct Publishing (Paid X API)', 'avir-autopost-to-x-ultimate')); ?></strong>
                <?php if (current_user_can('manage_options')): ?>
                (<a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter')); ?>"><?php esc_html_e('change mode', 'avir-autopost-to-x-ultimate'); ?></a>) · <a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-editor')); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('User guide', 'avir-autopost-to-x-ultimate'); ?></a>
                <?php endif; ?>
            </p>
            <?php if (!$manual_mode): ?>
                <p class="description">Authentication: <strong><?php echo esc_html(Avir_AutoPost_X_OAuth2::method() === 'oauth2' ? 'OAuth 2.0' : 'OAuth 1.0a'); ?></strong></p>
            <?php endif; ?>
            <?php if (!$manual_mode && !$api_ready): ?>
                <div class="notice notice-warning inline"><p><?php esc_html_e('API credentials are missing. Configure them or switch to free manual sharing in the plugin settings.', 'avir-autopost-to-x-ultimate'); ?></p></div>
            <?php endif; ?>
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
						<small class="status-hint"><?php esc_html_e('(click to change status manually)', 'avir-autopost-to-x-ultimate'); ?></small>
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

					<div class="avir-twitter-x-autoposter-text-controls">
						<div class="avir-post-format-controls">
                            <label for="avir-post-format"><strong><?php esc_html_e('Post Format:', 'avir-autopost-to-x-ultimate'); ?></strong></label>
                            <select id="avir-post-format" name="avir_x_post_format" data-site-limit="<?php echo esc_attr($site_limit); ?>">
                                <?php foreach (array('site' => sprintf(__('Use settings (%d)', 'avir-autopost-to-x-ultimate'), $site_limit), 'short' => __('Short Teaser — 280', 'avir-autopost-to-x-ultimate'), 'extended' => __('Extended Summary — 500', 'avir-autopost-to-x-ultimate'), 'detailed' => __('Detailed Excerpt — 1500', 'avir-autopost-to-x-ultimate'), 'custom' => __('Custom Length', 'avir-autopost-to-x-ultimate')) as $key => $label): ?>
                                    <option value="<?php echo esc_attr($key); ?>" <?php selected($format['preset'], $key); ?>><?php echo esc_html($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div id="avir-custom-limit-row" <?php if ($format['preset'] !== 'custom') echo 'hidden'; ?>>
                                <label for="avir-custom-limit"><?php esc_html_e('Custom limit (1–25,000)', 'avir-autopost-to-x-ultimate'); ?></label>
                                <input id="avir-custom-limit" name="avir_x_custom_limit" type="number" min="1" max="25000" step="1" value="<?php echo esc_attr($format['custom_limit']); ?>">
                            </div>
                            <label class="avir-include-title"><input id="avir-include-title" type="checkbox" name="avir_x_include_title" value="1" <?php checked($format['title']); ?>> <?php esc_html_e('Include article title', 'avir-autopost-to-x-ultimate'); ?></label>
                            <p id="avir-format-note" class="description" aria-live="polite"><?php esc_html_e('Choose a format, then click Regenerate Post to apply it.', 'avir-autopost-to-x-ultimate'); ?></p>
                            <?php if (current_user_can('manage_options')): ?><p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-post-formats')); ?>" target="_blank" rel="noopener noreferrer">Post format instructions &#8599;</a></p><?php endif; ?>
                        </div>
                        <label for="avir-twitter-x-autoposter-post-text"><strong><?php esc_html_e('Post Text:', 'avir-autopost-to-x-ultimate'); ?></strong></label>
						<span class="avir-twitter-x-autoposter-excerpt-settings">
							(<a href="<?php echo esc_html(admin_url('options-general.php?page=avir-twitter-x-autoposter#excerpt_length')); ?>" 
								class="avir-twitter-x-autoposter-highlight-setting"><?php esc_html_e('set default excerpt length', 'avir-autopost-to-x-ultimate'); ?></a>)
						</span>
						<textarea id="avir-twitter-x-autoposter-post-text" 
							name="avir-twitter-x-autoposter-post-text" rows="12" style="width: 100%; height: <?php echo esc_attr($textarea_height); ?>px; resize: vertical;" data-char-limit="<?php echo esc_attr($char_limit); ?>" placeholder="<?php esc_html_e('Enter your X-post text...', 'avir-autopost-to-x-ultimate'); ?>"><?php echo esc_textarea($default_text); ?></textarea>
						<div class="avir-twitter-x-autoposter-char-count-wrapper">
							<span id="avir-twitter-x-autoposter-char-count">0</span>/<span id="avir-active-limit"><?php echo esc_html($char_limit); ?></span> <?php esc_html_e('X characters', 'avir-autopost-to-x-ultimate'); ?>
							(<a href="<?php echo esc_html(admin_url('options-general.php?page=avir-twitter-x-autoposter#twitter_char_limit')); ?>" 
								class="avir-twitter-x-autoposter-highlight-setting"><?php esc_html_e('default limit', 'avir-autopost-to-x-ultimate'); ?></a>)
						</div>
						<div class="avir-twitter-x-autoposter-editor-actions">
							<button type="button" id="avir-copy-post-text" class="button button-secondary">
								<span class="dashicons dashicons-clipboard"></span> <?php esc_html_e('Copy', 'avir-autopost-to-x-ultimate'); ?>
							</button>
							<button type="button" id="avir-save-draft" class="button button-secondary">
								<span class="dashicons dashicons-saved"></span> <?php esc_html_e('Save Draft', 'avir-autopost-to-x-ultimate'); ?>
							</button>
                            <button type="button" id="avir-regenerate-post" class="button button-secondary">
                                <span class="dashicons dashicons-update" aria-hidden="true"></span> <?php esc_html_e('Regenerate Post', 'avir-autopost-to-x-ultimate'); ?>
                            </button>
                        </div>
                        <div id="avir-regenerate-status" role="status" aria-live="polite"></div>
                        <?php if (current_user_can('manage_options')): ?>
                        <p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-regenerate')); ?>" target="_blank" rel="noopener noreferrer">Regenerate Post instructions &#8599;</a></p>
                        <?php endif; ?>

					</div>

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

                    <?php if ($manual_mode): ?>
                        <p class="description"><?php esc_html_e('X may generate a link preview from your article. Web Intent cannot attach images automatically.', 'avir-autopost-to-x-ultimate'); ?></p>
                        <?php if (has_post_thumbnail($post->ID)): ?>
                            <p><a class="button button-secondary" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url(get_the_post_thumbnail_url($post->ID, 'full')); ?>"><?php esc_html_e('Open featured image', 'avir-autopost-to-x-ultimate'); ?></a><br><small><?php esc_html_e('Save the image and attach it manually in X if desired.', 'avir-autopost-to-x-ultimate'); ?></small></p>
                        <?php endif; ?>
                    <?php else: ?>
					<p>
						<label>
							<input type="checkbox" id="avir_include_featured_image" name="avir_include_featured_image" 
								value="1" <?php checked(has_post_thumbnail($post->ID), true); ?> 
								<?php echo has_post_thumbnail($post->ID) ? '' : 'disabled'; ?>>
							<?php esc_html_e('Include featured image', 'avir-autopost-to-x-ultimate'); ?> 
							<?php echo !has_post_thumbnail($post->ID) ? esc_html(__('(No featured image set)', 'avir-autopost-to-x-ultimate')) : ''; ?>
						</label>
					</p>
                    <?php endif; ?>
					<p>
						<label>
							<input type="checkbox" id="avir_preview_post" name="avir_preview_post" checked>
							<?php esc_html_e('Preview post before sending', 'avir-autopost-to-x-ultimate'); ?>
						</label>
					</p>

                    <p>
                        <button type="button" id="avir_post_to_twitter" class="button button-primary" style="width: 100%;" <?php disabled(!$manual_mode && !$api_ready); ?>>
                            <?php echo esc_html($button_text); ?>
                        </button>
                    </p>
                    <?php if ($manual_mode): ?>
                        <p class="description"><?php esc_html_e('Opens X in a new tab. Review and click Post there, then return here to confirm publication.', 'avir-autopost-to-x-ultimate'); ?></p>
                        <div id="avir-manual-confirmation" hidden>
                            <p><a id="avir-manual-reopen" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Open X again if needed', 'avir-autopost-to-x-ultimate'); ?></a></p>
                            <p><button type="button" id="avir-confirm-manual" class="button button-secondary" style="width:100%;"><?php esc_html_e('I published this on X', 'avir-autopost-to-x-ultimate'); ?></button></p>
                            <p><button type="button" id="avir-cancel-manual" class="button-link"><?php esc_html_e('Cancel confirmation', 'avir-autopost-to-x-ultimate'); ?></button></p>
                        </div>
                    <?php endif; ?>
				</div> <div id="avir_twitter_response" style="margin-top: 10px;"></div>
			<?php endif; ?>
		</div>



		

		<!-- Preview Modal -->
		<div id="avir-twitter-x-autoposter-preview-modal" class="avir-twitter-x-autoposter-modal">
			<div class="avir-twitter-x-autoposter-modal-content">
				<span class="avir-twitter-x-autoposter-modal-close">&times;</span>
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
						<?php echo esc_html($button_text); ?>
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
    private function format_limit($preset, $custom) {
        $limits = array('short' => 280, 'extended' => 500, 'detailed' => 1500);
        if (isset($limits[$preset])) { return $limits[$preset]; }
        if ($preset === 'custom') { return max(1, min(25000, (int) $custom)); }
        return max(1, min(25000, (int) get_option('avir_twitter_x_char_limit', $this->defaults['max_characters'])));
    }

    private function post_format($id, $input = null) {
        $saved = get_post_meta($id, '_avir_x_post_format', true);
        $saved = is_array($saved) ? $saved : array();
        $input = is_array($input) ? $input : $saved;
        $preset = isset($input['post_format']) && is_string($input['post_format']) ? $input['post_format'] : 'site';
        if (!in_array($preset, array('site', 'short', 'extended', 'detailed', 'custom'), true)) { $preset = 'site'; }
        $custom = isset($input['custom_limit']) && is_scalar($input['custom_limit']) ? max(1, min(25000, (int) $input['custom_limit'])) : $this->format_limit('site', 280);
        $title = isset($input['include_title']) && is_scalar($input['include_title']) ? in_array($input['include_title'], array('1', 1, true), true) : $preset !== 'short';
        return array('preset' => $preset, 'custom_limit' => $custom, 'title' => $title, 'limit' => $this->format_limit($preset, $custom));
    }

    private function save_format($id, $input) {
        if (!isset($input['post_format'])) { return; }
        // An unchecked title box is omitted in a normal WordPress form submission.
        if (!isset($input['include_title'])) { $input['include_title'] = '0'; }
        $format = $this->post_format($id, $input);
        update_post_meta($id, '_avir_x_post_format', array('post_format' => $format['preset'], 'custom_limit' => $format['custom_limit'], 'include_title' => $format['title'] ? '1' : '0'));
    }

    private function normalize_hashtags($value) {
        $tags = preg_split('/\s+/u', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY);
        $out = array();
        foreach ($tags as $tag) {
            $tag = preg_replace('/[^a-zA-Z0-9_]/', '', ltrim($tag, '#'));
            if ($tag !== '') { $out[] = '#' . $tag; }
        }
        return implode(' ', array_unique($out));
    }

    private function build_post_text($post_id, $title = null, $content = null, $format = null, $hashtags = null) {
        $format = $format === null ? $this->post_format($post_id) : $format;
        $hashtags = $this->normalize_hashtags($hashtags === null ? get_post_meta($post_id, '_avir_x_hashtags', true) : $hashtags);
        $title = trim(html_entity_decode($title === null ? get_the_title($post_id) : wp_strip_all_tags($title), ENT_QUOTES, 'UTF-8'));
        $excerpt = $this->generate_twitter_excerpt($post_id, $content, $format['preset'] !== 'site');
        $url = get_permalink($post_id);
        $read_more = get_option('avir_twitter_x_read_more_text', $this->defaults['read_more_text']);
        $separator = get_option('avir_twitter_x_link_same_line', $this->defaults['link_same_line']) === 'yes' ? ' ' : "\n";
        $prefix = get_option('avir_twitter_x_link_prefix', $this->defaults['link_prefix']);
        $footer = $format['preset'] === 'short' ? $url : trim($read_more . $separator . trim($prefix . ' ' . $url));
        $budget = $format['limit'] - ($hashtags === '' ? 0 : Avir_AutoPost_X_Text::length($hashtags) + 2);
        // Always keep the article URL intact. Fall back to the bare link if the configured footer consumes the budget.
        if (Avir_AutoPost_X_Text::length($footer) + 2 >= $budget) { $footer = $url; }
        $remaining = $budget - Avir_AutoPost_X_Text::length($footer) - 2;
        $body = '';
        if ($format['title'] && $title !== '' && $remaining > 0) {
            $body = Avir_AutoPost_X_Text::trim_to($title, $remaining);
            $remaining -= Avir_AutoPost_X_Text::length($body) + 2;
        }
        if ($excerpt !== '' && $remaining > 0) {
            $part = Avir_AutoPost_X_Text::trim_to($excerpt, $remaining);
            if ($part !== '') { $body .= ($body === '' ? '' : "\n\n") . $part; }
        }
        return ($body === '' ? '' : $body . "\n\n") . $footer;
    }

    public function regenerate_post() {
        if (!isset($_POST['nonce']) || !is_string($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'avir_twitter_x_autoposter_nonce')) {
            wp_send_json_error(__('Security check failed. Reload the editor.', 'avir-autopost-to-x-ultimate'));
        }
        $id = isset($_POST['post_id']) && is_scalar($_POST['post_id']) ? absint($_POST['post_id']) : 0;
        $post = get_post($id);
        if (!$id || !$post || $post->post_status !== 'publish' || !current_user_can('edit_post', $id) || !in_array($post->post_type, (array) get_option('avir_twitter_x_supported_post_types', array('post', 'page')), true)) {
            wp_send_json_error(__('You cannot regenerate text for this post.', 'avir-autopost-to-x-ultimate'));
        }
        // Treat editor values as text only; never execute shortcodes or render submitted HTML.
        $title = isset($_POST['editor_title']) && is_string($_POST['editor_title']) ? wp_unslash($_POST['editor_title']) : null;
        $content = isset($_POST['editor_content']) && is_string($_POST['editor_content']) ? wp_unslash($_POST['editor_content']) : null;
        $format = $this->post_format($id, isset($_POST['post_format']) ? $_POST : null);
        $tags = isset($_POST['hashtags']) && is_string($_POST['hashtags']) ? wp_unslash($_POST['hashtags']) : null;
        wp_send_json_success(array('text' => $this->build_post_text($id, $title, $content, $format, $tags), 'source' => $content === null ? 'saved' : 'editor'));
    }

    private function generate_twitter_excerpt($post_id, $raw_content = null, $full = false) {
		$mode = get_option('avir_twitter_x_excerpt_mode', $this->defaults['excerpt_mode']);
		$length = get_option('avir_twitter_x_excerpt_length', $this->defaults['excerpt_length']);

		// Get raw content
        if ($raw_content === null) {
            $post = get_post($post_id);
            $raw_content = $post->post_content;
        }

		// Strip headers if setting is enabled
		if (get_option('avir_twitter_x_strip_headers', $this->defaults['strip_headers']) === 'yes') {
			$raw_content = preg_replace('/\<h[1-6][^>]*\>.*?<\/h[1-6]\>\s*/is', '', $raw_content);
		}

        $raw_content = strip_shortcodes($raw_content);

        // Preserve paragraph boundaries before removing HTML (including inline images).
        // Opening tags also handle adjacent paragraphs with omitted closing tags.
        $raw_content = preg_replace('~</?p\b[^>]*>~i', "\n\n", $raw_content);
        $raw_content = preg_replace('~<br\b[^>]*>~i', "\n", $raw_content);
        $raw_content = wp_strip_all_tags($raw_content);

        // Keep exactly one blank line between paragraphs, irrespective of source indentation.
        $raw_content = str_replace(array("\r\n", "\r"), "\n", $raw_content);
        $raw_content = preg_replace('/\h*\n\h*/u', "\n", $raw_content);
        $raw_content = trim(preg_replace('/\n{3,}/', "\n\n", $raw_content));

        $raw_content = html_entity_decode($raw_content, ENT_QUOTES, 'UTF-8');
        $raw_content = Avir_AutoPost_X_Text::normalize($raw_content);
        if ($full) { return $raw_content; }

        // Apply length limits without flattening paragraph breaks.
        $length = max(1, (int) $length);
        $excerpt = $raw_content;
        if ($mode === 'words') {
            preg_match_all('/\S+/u', $raw_content, $words, PREG_OFFSET_CAPTURE);
            if (count($words[0]) > $length) {
                $excerpt = rtrim(substr($raw_content, 0, $words[0][$length][1]));
            }
        } else {
            return Avir_AutoPost_X_Text::trim_to($raw_content, $length);
        }
        if ($raw_content !== $excerpt) { $excerpt .= '...'; }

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
		 
        if (isset($_POST['avir_x_post_format'])) {
            $this->save_format($post_id, array('post_format' => $_POST['avir_x_post_format'], 'custom_limit' => $_POST['avir_x_custom_limit'] ?? $this->post_format($post_id)['custom_limit'], 'include_title' => $_POST['avir_x_include_title'] ?? '0'));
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
	

    public function confirm_manual_share() {
        if (!check_ajax_referer('avir_twitter_x_autoposter_nonce', 'nonce', false)) {
            wp_send_json_error(__('Security check failed', 'avir-autopost-to-x-ultimate'));
        }
        $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
        if (!$post_id || !current_user_can('edit_post', $post_id) || get_post_status($post_id) !== 'publish') {
            wp_send_json_error(__('Only published posts you can edit may be confirmed.', 'avir-autopost-to-x-ultimate'));
        }
        if (Avir_AutoPost_X_AutoPoster::get_publishing_mode() !== 'manual') {
            wp_send_json_error(__('Manual sharing is not enabled. Reload the editor.', 'avir-autopost-to-x-ultimate'));
        }
        $this->save_format($post_id, $_POST);
        // Store the WordPress draft that was prepared, not a claim about the final X text.
        if (isset($_POST['raw_post_text']) && is_string($_POST['raw_post_text'])) {
            update_post_meta($post_id, '_avir_x_custom_excerpt', wp_slash(sanitize_textarea_field(wp_unslash($_POST['raw_post_text']))));
        }
        if (isset($_POST['hashtags']) && is_string($_POST['hashtags'])) {
            update_post_meta($post_id, '_avir_x_hashtags', wp_slash(sanitize_text_field(wp_unslash($_POST['hashtags']))));
        }
        if (isset($_POST['hashtag_position'])) {
            update_post_meta($post_id, '_avir_x_hashtag_position', $_POST['hashtag_position'] === 'top' ? 'top' : 'bottom');
        }
        $count = (int) get_post_meta($post_id, '_avir_x_post_count', true) + 1;
        update_post_meta($post_id, '_avir_x_post_status', 'posted');
        update_post_meta($post_id, '_avir_x_post_count', $count);
        update_post_meta($post_id, '_avir_x_post_date', current_time('mysql'));
        delete_post_meta($post_id, '_avir_x_post_id');
        wp_send_json_success(array('count' => $count, 'message' => __('Publication marked as posted based on your confirmation.', 'avir-autopost-to-x-ultimate')));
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

		// Sanitize all incoming data
		$post_x_text = isset($_POST['post_x_text']) ? sanitize_textarea_field(wp_unslash($_POST['post_x_text'])) : '';
		$raw_post_text = isset($_POST['raw_post_text']) ? sanitize_textarea_field(wp_unslash($_POST['raw_post_text'])) : '';
		$include_image = isset($_POST['include_image']) && $_POST['include_image'] === 'true';
		$hashtags = isset($_POST['hashtags']) ? sanitize_text_field(wp_unslash($_POST['hashtags'])) : '';
		$hashtag_position = isset($_POST['hashtag_position']) && $_POST['hashtag_position'] === 'top' ? 'top' : 'bottom';
		$is_draft_save = isset($_POST['save_draft']) && $_POST['save_draft'] === 'true';

		// --- Check for a draft save FIRST ---
		if ($is_draft_save) {
            $this->save_format($post_id, $_POST);
			// Only save the content fields for a draft
			update_post_meta($post_id, '_avir_x_custom_excerpt', wp_slash($raw_post_text));
			update_post_meta($post_id, '_avir_x_hashtags', wp_slash($hashtags));
			update_post_meta($post_id, '_avir_x_hashtag_position', $hashtag_position);

			// Send a success message and stop execution. Do NOT change post status.
			wp_send_json_success(__('Draft saved successfully (not sent to X/Twitter)', 'avir-autopost-to-x-ultimate'));
			return;
		}

		// --- Logic below only runs for an actual "Post to X" request ---

        // The browser cannot override the configured publishing mode.
        if (Avir_AutoPost_X_AutoPoster::get_publishing_mode() !== 'api') {
            wp_send_json_error(__('Direct API publishing is disabled. Use free manual sharing.', 'avir-autopost-to-x-ultimate'));
        }
        if (!$post_id || get_post_status($post_id) !== 'publish' || trim($post_x_text) === '') {
            wp_send_json_error(__('A published WordPress post and non-empty X post text are required.', 'avir-autopost-to-x-ultimate'));
        }

        if (!Avir_AutoPost_X_AutoPoster::are_api_credentials_set()) {
            wp_send_json_error(__('X authorization is not configured. Check the selected authentication method in plugin settings.', 'avir-autopost-to-x-ultimate'));
        }

        $this->save_format($post_id, $_POST);
		// Save the custom text fields even when posting
		update_post_meta($post_id, '_avir_x_custom_excerpt', wp_slash($raw_post_text));
		update_post_meta($post_id, '_avir_x_hashtags', wp_slash($hashtags));
		update_post_meta($post_id, '_avir_x_hashtag_position', $hashtag_position);

        $format = $this->post_format($post_id, isset($_POST['post_format']) ? $_POST : null);
        if (Avir_AutoPost_X_Text::length($post_x_text) > $format['limit']) {
            wp_send_json_error(__('The text exceeds the selected local X character limit. Shorten it or choose a suitable post format.', 'avir-autopost-to-x-ultimate'));
        }

		try {
			$api = new Avir_AutoPost_X_API();
			$result = $api->post_to_twitter_x($post_x_text, $post_id, $include_image);

			if ($result) {
				// Set status to posted and update date
				update_post_meta($post_id, '_avir_x_post_status', 'posted');
				update_post_meta($post_id, '_avir_x_post_date', current_time('mysql'));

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
			'guide_url' => current_user_can('manage_options') ? admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-troubleshooting') : '',
            'settings_url' => admin_url('options-general.php?page=avir-twitter-x-autoposter'), // Fixed URL
			'strings' => array(
                'share' => __('Share on X (Free)', 'avir-autopost-to-x-ultimate'),
                'direct' => __('Post to X via API', 'avir-autopost-to-x-ultimate'),
                'manual_opened' => __('Review and publish on X, then confirm here. Opening the composer does not publish anything.', 'avir-autopost-to-x-ultimate'),
                'manual_confirmed' => __('Publication marked as posted based on your confirmation.', 'avir-autopost-to-x-ultimate'),
                'empty_text' => __('Please enter post text.', 'avir-autopost-to-x-ultimate'),
                'over_limit' => __('The text exceeds your selected X character limit. Shorten it or choose a suitable post format.', 'avir-autopost-to-x-ultimate'),
                'manual_long' => __('This text exceeds your selected limit or the standard 280-character X allowance. Check your account eligibility and the full text in X.', 'avir-autopost-to-x-ultimate'),
                'manual_url_long' => __('The sharing link is too long. Copy the complete text, open X, and paste it manually.', 'avir-autopost-to-x-ultimate'),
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
