<?php
/**
 * class-settings.php
 *
 * @package Auto_Post_to_X_Ultimate
 * @since 1.3.0
*/

/**
 * Settings Page Functions
 * Handles all settings page functionality including API testing
 */

if (!defined('ABSPATH')) {
    exit;
}

class Avir_AutoPost_X_Settings {
	
	private $main_plugin;
    private $defaults;
    
    public function __construct($plugin) {
        $this->main_plugin = $plugin;
        $this->defaults = $plugin->get_defaults();
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('wp_ajax_avir_test_twitter_connection', array($this, 'test_api_connection'));
    }
	
	public function show_api_notice() {
        $screen = get_current_screen();
        
        // Show notice on plugin settings page and posts/pages
        if (!Avir_AutoPost_X_AutoPoster::are_api_credentials_set() &&
            ($screen->id === 'settings_page_avir-twitter-x-autoposter' || 
             in_array($screen->id, ['post', 'page', 'edit-post', 'edit-page']))) {
            
            echo '<div class="notice notice-warning is-dismissible">';
            echo '<p><strong>' . esc_html(__('AVIR Auto Post to X Ultimate:', 'avir-autopost-to-x-ultimate')) . '</strong> ';
            echo sprintf(/* translators: Preserve HTML & Syntax. */
				esc_html(__('API credentials are not configured. Please %1$sconfigure your Twitter/X API credentials%2$s to enable posting functionality.', 'avir-autopost-to-x-ultimate')),
				'<a href="' . esc_html(admin_url('options-general.php?page=avir-twitter-x-autoposter')) . '">',
				'</a>'
			) . '</p>';
            echo '</div>';
        }
    }
    
    public function add_admin_menu() {
        add_options_page(
            __('AVIR Auto Post to X Ultimate Settings', 'avir-autopost-to-x-ultimate'),
            __('AVIR Auto Post to X Ultimate', 'avir-autopost-to-x-ultimate'),
            'manage_options',
            'avir-twitter-x-autoposter',
            array($this, 'admin_page')
        );
    }
 
	private function save_settings() {
		// Verify nonce first
		if (!isset($_POST['avir_twitter_x_settings_nonce']) || 
			!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['avir_twitter_x_settings_nonce'])), 'avir_twitter_x_settings')) {
			return false;
		}

		// Check user capabilities
		if (!current_user_can('manage_options')) {
			return false;
		}

		$validation_errors = array();
		$settings_updated = false;
		
		// Required API Settings validation
		$required_fields = array(
			'avir_twitter_x_api_key' => __('API Key is required', 'avir-autopost-to-x-ultimate'),
			'avir_twitter_x_api_key_secret' => __('API Key Secret is required', 'avir-autopost-to-x-ultimate'),
			'avir_twitter_x_access_token' => __('Access Token is required', 'avir-autopost-to-x-ultimate'),
			'avir_twitter_x_access_token_secret' => __('Access Token Secret is required', 'avir-autopost-to-x-ultimate')
		);

		// Validate required fields
		foreach ($required_fields as $field => $message) {
			if (empty($_POST[$field])) {
				$validation_errors[$field] = $message;
			}
		}

		// Validate numeric fields
		if (isset($_POST['avir_twitter_x_char_limit'])) {
			$char_limit = intval($_POST['avir_twitter_x_char_limit']);
			if ($char_limit < 1 || $char_limit > 25000) {
				$validation_errors['avir_twitter_x_char_limit'] = __('Character limit must be between 1 and 25000', 'avir-autopost-to-x-ultimate');
			}
		}

		if (isset($_POST['avir_twitter_x_excerpt_length'])) {
			$excerpt_length = intval($_POST['avir_twitter_x_excerpt_length']);
			if ($excerpt_length < 1) {
				$validation_errors['avir_twitter_x_excerpt_length'] = __('Excerpt length must be greater than 0', 'avir-autopost-to-x-ultimate');
			}
		}

		if (isset($_POST['avir_twitter_x_textarea_height'])) {
			$textarea_height = intval($_POST['avir_twitter_x_textarea_height']);
			if ($textarea_height < 100 || $textarea_height > 800) {
				$validation_errors['avir_twitter_x_textarea_height'] = __('Textarea height must be between 100 and 800 pixels', 'avir-autopost-to-x-ultimate');
			}
		}

		// If there are validation errors, store them and return
		if (!empty($validation_errors)) {
			set_transient('avir_twitter_x_settings_errors', $validation_errors, 30);
			return false;
		}

		// Save API Settings
		$api_settings = array(
			'avir_twitter_x_api_key',
			'avir_twitter_x_api_key_secret',
			'avir_twitter_x_access_token',
			'avir_twitter_x_access_token_secret'
		);

		foreach ($api_settings as $setting) {
			if (isset($_POST[$setting])) {
				update_option($setting, sanitize_text_field(wp_unslash($_POST[$setting])));
				$settings_updated = true;
			}
		}
		
		// Save the supported post types
		if (isset($_POST['avir_twitter_x_supported_post_types'])) {
			// Sanitize the array of post types
			$supported_types = array_map('sanitize_text_field', wp_unslash($_POST['avir_twitter_x_supported_post_types']));

			// Ensure 'attachment' is not included
			$supported_types = array_diff($supported_types, ['attachment']);

			// Update the option
			update_option('avir_twitter_x_supported_post_types', $supported_types);
			$settings_updated = true;
		} else {
			// If no checkboxes were selected, save an empty array
			update_option('avir_twitter_x_supported_post_types', array());
			$settings_updated = true;
		}
		

		// Save Content Settings
		if (isset($_POST['avir_twitter_x_char_limit'])) {
			update_option('avir_twitter_x_char_limit', intval($_POST['avir_twitter_x_char_limit']));
			$settings_updated = true;
		}

		if (isset($_POST['avir_twitter_x_read_more_text'])) {
			update_option('avir_twitter_x_read_more_text', sanitize_text_field(wp_unslash($_POST['avir_twitter_x_read_more_text'])));
			$settings_updated = true;
		}

		// Radio button options
		if (isset($_POST['avir_twitter_x_link_same_line'])) {
			update_option('avir_twitter_x_link_same_line', 
				sanitize_text_field(wp_unslash($_POST['avir_twitter_x_link_same_line'])));
			$settings_updated = true;
		}

		if (isset($_POST['avir_twitter_x_link_prefix'])) {
			update_option('avir_twitter_x_link_prefix', 
				sanitize_text_field(wp_unslash($_POST['avir_twitter_x_link_prefix'])));
			$settings_updated = true;
		}

		// Excerpt Settings
		// Always set excerpt mode to chars (as per requirements)
		update_option('avir_twitter_x_excerpt_mode', 'chars');
		$settings_updated = true;

		if (isset($_POST['avir_twitter_x_excerpt_length'])) {
			update_option('avir_twitter_x_excerpt_length', absint($_POST['avir_twitter_x_excerpt_length']));
			$settings_updated = true;
		}

		// Checkbox options
		$checkbox_options = array(
			'avir_twitter_x_strip_headers',
			'avir_twitter_x_show_status_column'
		);

		foreach ($checkbox_options as $option) {
			$value = isset($_POST[$option]) ? 'yes' : 'no';
			update_option($option, $value);
			$settings_updated = true;
		}

		if (isset($_POST['avir_twitter_x_textarea_height'])) {
			update_option('avir_twitter_x_textarea_height', absint($_POST['avir_twitter_x_textarea_height']));
			$settings_updated = true;
		}

		// Clear validation errors if settings were updated successfully
		if ($settings_updated) {
			delete_transient('avir_twitter_x_settings_errors');

			// Store success message
			set_transient('avir_twitter_x_settings_updated', true, 30);
		}

		return $settings_updated;
	}

	
	

	
	
	public function admin_page() {
		// Handle form submission first
		if (isset($_POST['submit']) && isset($_POST['avir_twitter_x_settings_nonce'])) {
			if ($this->save_settings()) {
				// Clear any cached values that might affect the API credentials check
				wp_cache_delete('avir_twitter_x_api_key', 'options');
				wp_cache_delete('avir_twitter_x_api_key_secret', 'options');
				wp_cache_delete('avir_twitter_x_access_token', 'options');
				wp_cache_delete('avir_twitter_x_access_token_secret', 'options');

				echo '<div class="notice notice-success is-dismissible">';
				echo '<p>' . esc_html__('Settings saved successfully!', 'avir-autopost-to-x-ultimate') . '</p>';
				echo '</div>';
			}
		}

		// Get defaults from main plugin
		$defaults = $this->main_plugin->get_defaults();

		// Check for validation errors
		$validation_errors = get_transient('avir_twitter_x_settings_errors');
		delete_transient('avir_twitter_x_settings_errors');

		// Check for success message
		$settings_updated = get_transient('avir_twitter_x_settings_updated');
		delete_transient('avir_twitter_x_settings_updated');

		// Only show the API credentials notice if they're not set AND we haven't just processed a form submission
		if (!Avir_AutoPost_X_AutoPoster::are_api_credentials_set() && !isset($_POST['submit'])) {
			echo '<div class="notice notice-warning" style="margin: 20px 0;">';
			echo '<p><strong>' . esc_html__('API Configuration Required', 'avir-autopost-to-x-ultimate') . '</strong></p>';
			echo '<p>' . esc_html__('Please configure your Twitter/X API credentials below to enable posting functionality.', 'avir-autopost-to-x-ultimate') . '</p>';
			echo '<ol class="avir-twitter-x-autoposter-setup-instructions">';
			echo '<li>' . esc_html__('Please follow the detailed instructions are on the bottom', 'avir-autopost-to-x-ultimate') . '</li>';
			echo '<li>' . esc_html__('Enter credentials, [Save Changes] and then run the [Test API Connection] function on the bottom of the page to test the credentials', 'avir-autopost-to-x-ultimate') . '</li>';
			echo '</ol>';
			echo '</div>';
    	}
		

		// Handle form submission
		if (isset($_POST['submit']) && isset($_POST['avir_twitter_x_settings_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['avir_twitter_x_settings_nonce'])), 'avir_twitter_x_settings')) {
			$this->save_settings();
			//echo '<div class="notice notice-success"><p>' . esc_html(__('Settings saved!', 'avir-autopost-to-x-ultimate')) . '</p></div>';
		}

		// Get all settings with defaults
		$settings = [
			// API Settings
			'api_key' => get_option('avir_twitter_x_api_key', ''),
			'api_key_secret' => get_option('avir_twitter_x_api_key_secret', ''),
			'access_token' => get_option('avir_twitter_x_access_token', ''),
			'access_token_secret' => get_option('avir_twitter_x_access_token_secret', ''),

			// Content Settings
			'char_limit' => get_option('avir_twitter_x_char_limit', $defaults['max_characters']),
			'read_more_text' => get_option('avir_twitter_x_read_more_text', $defaults['read_more_text']),
			'link_same_line' => get_option('avir_twitter_x_link_same_line', $defaults['link_same_line']),
			'link_prefix' => get_option('avir_twitter_x_link_prefix', $defaults['link_prefix']),

			// Excerpt Settings
			'excerpt_mode' => get_option('avir_twitter_x_excerpt_mode', $defaults['excerpt_mode']),
			'excerpt_length' => get_option('avir_twitter_x_excerpt_length', $defaults['excerpt_length']),
			'strip_headers' => get_option('avir_twitter_x_strip_headers', $defaults['strip_headers']),
			'textarea_height' => get_option('avir_twitter_x_textarea_height', $defaults['textarea_height']),

			// Display Settings
			'show_status_column' => get_option('avir_twitter_x_show_status_column', 'yes')
		];

		// Suggested excerpt lengths from defaults
		$suggested_lengths = $defaults['suggested_excerpt_lengths'];

		?>
		<div class="wrap">
			<h1><?php esc_html_e('AVIR Auto Post to X Ultimate Settings', 'avir-autopost-to-x-ultimate'); ?></h1>

			<form method="post" action="">
				<?php wp_nonce_field('avir_twitter_x_settings', 'avir_twitter_x_settings_nonce'); ?>


				<div class="avir-twitter-x-autoposter-card" style="max-width: 800px;">
					<h2><?php esc_html_e('Post Type Support', 'avir-autopost-to-x-ultimate'); ?></h2>
					<table class="avir-twitter-x-autoposter-form-table">
						<tr>
							<th scope="row"><?php esc_html_e('Supported Post Types', 'avir-autopost-to-x-ultimate'); ?></th>
							<td>
								<?php
								// Get all public post types except 'attachment' (media)
								$post_types = get_post_types(array('public' => true), 'objects');

								// Get saved supported types or use default (post, page)
								$supported_types = get_option('avir_twitter_x_supported_post_types', array('post', 'page'));

								foreach ($post_types as $post_type) {
									// Skip attachment post type
									if ($post_type->name === 'attachment') {
										continue;
									}

									$type = $post_type->name;
									$checked = in_array($type, $supported_types) ? 'checked' : '';
									?>
									<label>
										<input type="checkbox" 
											   name="avir_twitter_x_supported_post_types[]" 
											   value="<?php echo esc_attr($type); ?>" 
											   <?php echo esc_html($checked); ?>>
										<?php echo esc_html($post_type->labels->singular_name); ?>
									</label><br>
									<?php
								}
								?>
								<p class="description"><?php esc_html_e('Select which post types should support auto-posting to X', 'avir-autopost-to-x-ultimate'); ?></p>
							</td>
						</tr>
					</table>
				</div>

				
				
				<!-- Content Settings Card -->
				<div class="avir-twitter-x-autoposter-card" style="max-width: 800px; margin-top: 20px;">
					<h2><?php esc_html_e('Content Settings', 'avir-autopost-to-x-ultimate'); ?></h2>
					<table class="avir-twitter-x-autoposter-form-table">
						<!-- Character Limit -->
						<tr>
							<th scope="row"><?php esc_html_e('Character Limit', 'avir-autopost-to-x-ultimate'); ?></th>
							<td>
								<input type="number" 
									   name="avir_twitter_x_char_limit" 
									   value="<?php echo esc_attr($settings['char_limit']); ?>" 
									   class="small-text" 
									   min="1" 
									   max="25000" 
									   required />
								<p class="description">
									<strong><?php esc_html_e('Common limits by account type:', 'avir-autopost-to-x-ultimate'); ?></strong><br>
									• <?php esc_html_e('Free accounts: 280 characters', 'avir-autopost-to-x-ultimate'); ?><br>
									• <?php esc_html_e('Twitter Blue subscribers: 25,000 characters', 'avir-autopost-to-x-ultimate'); ?><br>
									• <?php esc_html_e('Verified Organizations: 25,000 characters', 'avir-autopost-to-x-ultimate'); ?>
								</p>
							</td>
						</tr>

						<!-- Excerpt Settings -->
						<tr>
							<th scope="row"><?php esc_html_e('Excerpt Length', 'avir-autopost-to-x-ultimate'); ?></th>
							<td>
								<input type="number" 
									   name="avir_twitter_x_excerpt_length" 
									   value="<?php echo esc_attr($settings['excerpt_length']); ?>" 
									   class="small-text" />
								<p class="description">
									<strong><?php esc_html_e('Suggested lengths:', 'avir-autopost-to-x-ultimate'); ?></strong><br>
									• <?php printf(/* translators: Preserve HTML & Syntax. */esc_html(__('Standard: %1$d characters (~%2$d words)', 'avir-autopost-to-x-ultimate')),
										esc_html($suggested_lengths['standard']['chars']),
										esc_html($suggested_lengths['standard']['words'])); ?><br>
									• <?php printf(/* translators: Preserve HTML & Syntax. */esc_html(__('Premium: %1$d characters (~%2$d words)', 'avir-autopost-to-x-ultimate')),
										esc_html($suggested_lengths['premium']['chars']),
										esc_html($suggested_lengths['premium']['words'])); ?>
								</p>
							</td>
						</tr>

						<!-- Text Area Height -->
						<tr>
							<th scope="row"><?php esc_html_e('Post Text Area Height', 'avir-autopost-to-x-ultimate'); ?></th>
							<td>
								<input type="number" 
									   name="avir_twitter_x_textarea_height" 
									   value="<?php echo esc_attr($settings['textarea_height']); ?>" 
									   class="small-text" 
									   min="100" 
									   max="800" /> px
								<p class="description"><?php esc_html_e('Initial height of the post text area', 'avir-autopost-to-x-ultimate'); ?></p>
							</td>
						</tr>

						<!-- Strip Headers -->
						<tr>
							<th scope="row"><?php esc_html_e('Strip Headers', 'avir-autopost-to-x-ultimate'); ?></th>
							<td>
								<label>
									<input type="checkbox" 
										   name="avir_twitter_x_strip_headers" 
										   value="yes" 
										   <?php checked($settings['strip_headers'], 'yes'); ?> />
									<?php esc_html_e('Remove heading tags (h1-h6) from generated excerpts', 'avir-autopost-to-x-ultimate'); ?>
								</label>
							</td>
						</tr>

						<!-- Read More Text -->
						<tr>
							<th scope="row"><?php esc_html_e('Read More Text', 'avir-autopost-to-x-ultimate'); ?></th>
							<td>
								<input type="text" 
									   name="avir_twitter_x_read_more_text" 
									   value="<?php echo esc_attr($settings['read_more_text']); ?>" 
									   class="regular-text" />
							</td>
						</tr>

						<!-- Link Position -->
						<tr>
							<th scope="row"><?php esc_html_e('Link Position', 'avir-autopost-to-x-ultimate'); ?></th>
							<td>
								<label>
									<input type="radio" 
										   name="avir_twitter_x_link_same_line" 
										   value="yes" 
										   <?php checked($settings['link_same_line'], 'yes'); ?> />
									<?php esc_html_e('Same line as "Read more" text', 'avir-autopost-to-x-ultimate'); ?>
								</label><br>
								<label>
									<input type="radio" 
										   name="avir_twitter_x_link_same_line" 
										   value="no" 
										   <?php checked($settings['link_same_line'], 'no'); ?> />
									<?php esc_html_e('Next line after "Read more" text', 'avir-autopost-to-x-ultimate'); ?>
								</label>
							</td>
						</tr>

						<!-- Link Prefix -->
						<tr>
							<th scope="row"><?php esc_html_e('Link Prefix', 'avir-autopost-to-x-ultimate'); ?></th>
							<td>
								<input type="text" 
									   name="avir_twitter_x_link_prefix" 
									   value="<?php echo esc_attr($settings['link_prefix']); ?>" 
									   class="regular-text" />
								<p class="description"><?php esc_html_e('Symbol or text that appears before the link (e.g., "👉", ">>", "▶")', 'avir-autopost-to-x-ultimate'); ?></p>
							</td>
						</tr>

						<!-- Status Column Display -->
						<tr>
							<th scope="row"><?php esc_html_e('Post List Options', 'avir-autopost-to-x-ultimate'); ?></th>
							<td>
								<label>
									<input type="checkbox" 
										   name="avir_twitter_x_show_status_column" 
										   value="yes" 
										   <?php checked($settings['show_status_column'], 'yes'); ?> />
									<?php esc_html_e('Show X/Twitter post status in posts/pages list', 'avir-autopost-to-x-ultimate'); ?>
								</label>
							</td>
						</tr>
					</table>
				</div>

				<!-- API Configuration Card -->
				<div class="avir-twitter-x-autoposter-card" style="max-width: 800px;">
					<h2><?php esc_html_e('API Configuration', 'avir-autopost-to-x-ultimate'); ?></h2>
					<table class="avir-twitter-x-autoposter-form-table">
						<tr>
							<th scope="row"><?php esc_html_e('API Key', 'avir-autopost-to-x-ultimate'); ?></th>
							<td>
								<input type="text" 
									   name="avir_twitter_x_api_key" 
									   value="<?php echo esc_attr($settings['api_key']); ?>" 
									   class="regular-text" 
									   required />
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e('API Key Secret', 'avir-autopost-to-x-ultimate'); ?></th>
							<td>
								<input type="password" 
									   name="avir_twitter_x_api_key_secret" 
									   value="<?php echo esc_attr($settings['api_key_secret']); ?>" 
									   class="regular-text" 
									   required />
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e('Access Token', 'avir-autopost-to-x-ultimate'); ?></th>
							<td>
								<input type="text" 
									   name="avir_twitter_x_access_token" 
									   value="<?php echo esc_attr($settings['access_token']); ?>" 
									   class="regular-text" 
									   required />
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e('Access Token Secret', 'avir-autopost-to-x-ultimate'); ?></th>
							<td>
								<input type="password" 
									   name="avir_twitter_x_access_token_secret" 
									   value="<?php echo esc_attr($settings['access_token_secret']); ?>" 
									   class="regular-text" 
									   required />
							</td>
						</tr>
					</table>
				</div>

				<?php submit_button(); ?>
			</form>

			<!-- API Connection Test Card -->
			<div class="avir-twitter-x-autoposter-card" style="max-width: 800px; margin-top: 20px;">
				<h2><?php esc_html_e('API Connection Test', 'avir-autopost-to-x-ultimate'); ?></h2>
				<div style="margin: 20px 0;">
					<button type="button" id="avir-twitter-x-autoposter-test-connection" class="button button-secondary">
						<?php esc_html_e('Test API Connection', 'avir-autopost-to-x-ultimate'); ?>
					</button>
				</div>
				<div id="avir_connection_result"></div>
			</div>

			<!-- API Setup Instructions -->
			<div class="avir-twitter-x-autoposter-card" style="max-width: 800px; margin-bottom: 20px;">
				<h2><?php esc_html_e('How to Set Up X (Twitter) API Access', 'avir-autopost-to-x-ultimate'); ?></h2>
				<ol class="avir-twitter-x-autoposter-setup-instructions">
					<li>
						<strong><?php esc_html_e('Create an X Developer Account:', 'avir-autopost-to-x-ultimate'); ?></strong>
						<p><?php printf(wp_kses_post(__('Visit the <a href="https://developer.x.com" target="_blank">X Developer Portal</a> and sign up for a developer account.', 'avir-autopost-to-x-ultimate'))); ?>
						</p>
					</li>
					<li>
						<strong><?php esc_html_e('Create a New Project:', 'avir-autopost-to-x-ultimate'); ?></strong>
						<ul>
							<li><?php printf(wp_kses_post(__('Go to <a href="https://developer.x.com/en/portal/dashboard/" target="_blank">X Developer Dashboard</a>', 'avir-autopost-to-x-ultimate'))); ?></li>
							<li><?php esc_html_e('Once approved, create a new project in the X Developer Portal', 'avir-autopost-to-x-ultimate'); ?></li>
							<li><?php esc_html_e('Select "Create App" within your project', 'avir-autopost-to-x-ultimate'); ?></li>
						</ul>
					</li>
					<li>
						<strong><?php esc_html_e('Configure App Settings:', 'avir-autopost-to-x-ultimate'); ?></strong>
						<ul>
							<li><?php esc_html_e('Set App permissions to "Read and Write"', 'avir-autopost-to-x-ultimate'); ?></li>
							<li><?php esc_html_e('Set Type of App to "Web App, Automated App or Bot"', 'avir-autopost-to-x-ultimate'); ?></li>
							<li><?php esc_html_e('Add your website URL to App Info', 'avir-autopost-to-x-ultimate'); ?></li>
						</ul>
					</li>
					<li>
						<strong><?php esc_html_e('Get Your API Keys:', 'avir-autopost-to-x-ultimate'); ?></strong>
						<ul>
							<li><?php esc_html_e('Copy the "API Key" and "API Key Secret" from the "Keys and Tokens" tab', 'avir-autopost-to-x-ultimate'); ?></li>
							<li><?php esc_html_e('Generate "Access Token" and "Access Token Secret" for your account', 'avir-autopost-to-x-ultimate'); ?></li>
						</ul>
					</li>
					<li>
						<strong><?php esc_html_e('Enter Credentials Below:', 'avir-autopost-to-x-ultimate'); ?></strong>
						<p><?php esc_html_e('Copy and paste all four values into the corresponding fields in the API Configuration section below.', 'avir-autopost-to-x-ultimate'); ?></p>
					</li>
					<li>
						<strong><?php esc_html_e('Important Note About API Access:', 'avir-autopost-to-x-ultimate'); ?></strong>
						<p><?php esc_html_e('As of 2024, X requires a paid Basic tier or higher API access for automated posting. Make sure you have an active API subscription in the X Developer Portal.', 'avir-autopost-to-x-ultimate'); ?></p>
					</li>
				</ol>
			</div>						

		</div>
		<?php
	}

	
    
    public function test_api_connection() {
		// First check if nonce exists
		if (!isset($_POST['nonce'])) {
			wp_send_json_error(__('Security check failed: Missing nonce', 'avir-autopost-to-x-ultimate'));
			return;
		}

		// Then verify the nonce
		if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'avir_twitter_x_test_connection')) {
			wp_send_json_error(__('Security check failed: Invalid nonce', 'avir-autopost-to-x-ultimate'));
			return;
		}
        
        // Check user capabilities
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions', 'avir-autopost-to-x-ultimate'));
        }
        
        // Get API credentials
        $api_key = get_option('avir_twitter_x_api_key');
        $api_key_secret = get_option('avir_twitter_x_api_key_secret');
        $access_token = get_option('avir_twitter_x_access_token');
        $access_token_secret = get_option('avir_twitter_x_access_token_secret');
        
        if (empty($api_key) || empty($api_key_secret) || empty($access_token) || empty($access_token_secret)) {
            wp_send_json_error(__('Please fill in all API credentials before testing the connection.', 'avir-autopost-to-x-ultimate'));
        }
        
        try {
            $api = new Avir_AutoPost_X_API();
            $result = $api->test_connection();
            
            if ($result['success']) {
                wp_send_json_success(array(
                    'message' => __('API connection successful!', 'avir-autopost-to-x-ultimate'),
                    'user_info' => $result['data']
                ));
            } else {
                wp_send_json_error($result['message']);
            }
        } catch (Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }
}
