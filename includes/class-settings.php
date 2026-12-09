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
        if (Avir_AutoPost_X_AutoPoster::get_publishing_mode() === 'api' && !Avir_AutoPost_X_AutoPoster::are_api_credentials_set() &&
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
		
        $mode = isset($_POST['avir_twitter_x_publishing_mode']) && $_POST['avir_twitter_x_publishing_mode'] === 'api' ? 'api' : 'manual';
        $auth_method = isset($_POST['avir_twitter_x_auth_method']) && in_array($_POST['avir_twitter_x_auth_method'], array('oauth1','oauth2'), true) ? $_POST['avir_twitter_x_auth_method'] : Avir_AutoPost_X_OAuth2::method();

		// API credentials are required only in API mode.
		$required_fields = array(
			'avir_twitter_x_api_key' => __('API Key is required', 'avir-autopost-to-x-ultimate'),
			'avir_twitter_x_api_key_secret' => __('API Key Secret is required', 'avir-autopost-to-x-ultimate'),
			'avir_twitter_x_access_token' => __('Access Token is required', 'avir-autopost-to-x-ultimate'),
			'avir_twitter_x_access_token_secret' => __('Access Token Secret is required', 'avir-autopost-to-x-ultimate')
		);

		// Validate required fields
		foreach ($required_fields as $field => $message) {
			if ($mode === 'api' && $auth_method === 'oauth1' && (!isset($_POST[$field]) || !is_string($_POST[$field]) || trim(wp_unslash($_POST[$field])) === '')) {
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

        if (isset($_POST['avir_oauth2_client_id'], $_POST['avir_oauth2_client_secret']) && is_string($_POST['avir_oauth2_client_id']) && is_string($_POST['avir_oauth2_client_secret'])) {
            try {
                Avir_AutoPost_X_OAuth2::save_client(trim(wp_unslash($_POST['avir_oauth2_client_id'])), trim(wp_unslash($_POST['avir_oauth2_client_secret'])));
            } catch (Exception $e) {
                set_transient('avir_twitter_x_settings_errors', array($e->getMessage()), 30);
                return false;
            }
        }
        update_option('avir_twitter_x_auth_method', $auth_method, false);
        update_option('avir_twitter_x_publishing_mode', $mode);
        $settings_updated = true;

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

	
	

	
	
    private function render_tabs($guide = false) {
        $base = admin_url('options-general.php?page=avir-twitter-x-autoposter');
        ?>
        <nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e('Plugin navigation', 'avir-autopost-to-x-ultimate'); ?>">
            <a class="nav-tab<?php echo $guide ? '' : ' nav-tab-active'; ?>" <?php if (!$guide) echo 'aria-current="page"'; ?> href="<?php echo esc_url($base); ?>"><?php esc_html_e('Settings', 'avir-autopost-to-x-ultimate'); ?></a>
            <a class="nav-tab<?php echo $guide ? ' nav-tab-active' : ''; ?>" <?php if ($guide) echo 'aria-current="page"'; ?> href="<?php echo esc_url(add_query_arg('tab', 'guide', $base)); ?>"><?php esc_html_e('Setup & User Guide', 'avir-autopost-to-x-ultimate'); ?></a>
        </nav>
        <?php
    }

    public function admin_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        // The guide is read-only and never enters the settings-save path.
        if (isset($_GET['tab']) && is_string($_GET['tab']) && sanitize_key(wp_unslash($_GET['tab'])) === 'guide') {
            echo '<div class="wrap"><h1>' . esc_html__('AVIR Auto Post to X Ultimate', 'avir-autopost-to-x-ultimate') . '</h1>';
            $this->render_tabs(true);
            require AVIR_AUTOPOST_X_PLUGIN_DIR . 'documentation/user-guide.php';
            echo '</div>';
            return;
        }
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

        Avir_AutoPost_X_OAuth2::notice();
		// Get defaults from main plugin
		$defaults = $this->main_plugin->get_defaults();

		// Check for validation errors
		$validation_errors = get_transient('avir_twitter_x_settings_errors');
		delete_transient('avir_twitter_x_settings_errors');
        if (is_array($validation_errors) && $validation_errors) {
            echo '<div class="notice notice-error"><ul>';
            foreach ($validation_errors as $error) {
                echo '<li>' . esc_html($error) . '</li>';
            }
            echo '</ul></div>';
        }

		// Check for success message
		$settings_updated = get_transient('avir_twitter_x_settings_updated');
		delete_transient('avir_twitter_x_settings_updated');

		// Only show the API credentials notice if they're not set AND we haven't just processed a form submission
		if (Avir_AutoPost_X_AutoPoster::get_publishing_mode() === 'api' && !Avir_AutoPost_X_AutoPoster::are_api_credentials_set() && !isset($_POST['submit'])) {
			echo '<div class="notice notice-warning" style="margin: 20px 0;">';
			echo '<p><strong>' . esc_html__('API Configuration Required', 'avir-autopost-to-x-ultimate') . '</strong></p>';
			echo '<p>' . esc_html__('Please configure your Twitter/X API credentials below to enable posting functionality.', 'avir-autopost-to-x-ultimate') . '</p>';
			echo '<ol class="avir-twitter-x-autoposter-setup-instructions">';
			echo '<li>' . esc_html__('Open the Setup & User Guide tab for the complete API setup procedure.', 'avir-autopost-to-x-ultimate') . '</li>';
			echo '<li>' . esc_html__('Enter and save credentials. For OAuth 2.0, click Connect to X and authorize the account. Then run the connection test for the saved authentication method.', 'avir-autopost-to-x-ultimate') . '</li>';
			echo '</ol>';
			echo '</div>';
    	}
		

		// Get all settings with defaults
		$settings = [
			// API Settings
			'publishing_mode' => Avir_AutoPost_X_AutoPoster::get_publishing_mode(),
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
            <?php $this->render_tabs(); ?>
            <p class="description"><?php esc_html_e('Use the Setup & User Guide tab for step-by-step configuration and troubleshooting.', 'avir-autopost-to-x-ultimate'); ?></p>

			<form method="post" action="">
				<?php wp_nonce_field('avir_twitter_x_settings', 'avir_twitter_x_settings_nonce'); ?>


                <div class="avir-twitter-x-autoposter-card" style="max-width: 800px;">
                    <h2><?php esc_html_e('Publishing Mode', 'avir-autopost-to-x-ultimate'); ?></h2>
                    <p><label><input type="radio" name="avir_twitter_x_publishing_mode" value="manual" <?php checked($settings['publishing_mode'], 'manual'); ?>> <strong><?php esc_html_e('Manual Sharing (Free)', 'avir-autopost-to-x-ultimate'); ?></strong></label></p>
                    <p class="description"><?php esc_html_e('Opens the X composer with your prepared text and hashtags. No API credentials or API credits are required. You must publish on X yourself.', 'avir-autopost-to-x-ultimate'); ?></p>
                    <p><label><input type="radio" name="avir_twitter_x_publishing_mode" value="api" <?php checked($settings['publishing_mode'], 'api'); ?>> <strong><?php esc_html_e('Direct Publishing (Paid X API)', 'avir-autopost-to-x-ultimate'); ?></strong></label></p>
                    <p class="description"><?php esc_html_e('Publishes directly from WordPress using your own X API credentials. X may charge for API calls, including connection tests. X Premium is separate from API billing.', 'avir-autopost-to-x-ultimate'); ?></p>
                    <p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-manual')); ?>" target="_blank" rel="noopener noreferrer">Manual sharing instructions &#8599;</a></p><p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-api')); ?>" target="_blank" rel="noopener noreferrer">Direct publishing instructions &#8599;</a></p><p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-billing')); ?>" target="_blank" rel="noopener noreferrer">Credits and spending limits &#8599;</a></p><p><a href="https://docs.x.com/x-api/getting-started/pricing" target="_blank" rel="noopener noreferrer"><?php esc_html_e('View current X API pricing', 'avir-autopost-to-x-ultimate'); ?></a></p>
                </div>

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
								<p class="description"><?php esc_html_e('Select which post types should show the publishing panel.', 'avir-autopost-to-x-ultimate'); ?></p>
							<p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-setting-types')); ?>" target="_blank" rel="noopener noreferrer">Detailed instructions &#8599;</a></p></td>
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
									• <?php esc_html_e('Eligible X subscribers: up to 25,000 characters on X', 'avir-autopost-to-x-ultimate'); ?><br>
									• <?php esc_html_e('Default for the Use settings post format. The editor estimates X weighted length. This setting does not unlock longer posts.', 'avir-autopost-to-x-ultimate'); ?>
								</p>
							<p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-setting-limit')); ?>" target="_blank" rel="noopener noreferrer">Detailed instructions &#8599;</a></p></td>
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
									<strong><?php esc_html_e('Example excerpt lengths (not account limits):', 'avir-autopost-to-x-ultimate'); ?></strong><br>
									• <?php printf(/* translators: Preserve HTML & Syntax. */esc_html(__('Long excerpt: %1$d characters (~%2$d words)', 'avir-autopost-to-x-ultimate')),
										esc_html($suggested_lengths['standard']['chars']),
										esc_html($suggested_lengths['standard']['words'])); ?><br>
									• <?php printf(/* translators: Preserve HTML & Syntax. */esc_html(__('Extended excerpt: %1$d characters (~%2$d words)', 'avir-autopost-to-x-ultimate')),
										esc_html($suggested_lengths['premium']['chars']),
										esc_html($suggested_lengths['premium']['words'])); ?>
								</p>
							<p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-setting-excerpt')); ?>" target="_blank" rel="noopener noreferrer">Detailed instructions &#8599;</a></p></td>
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
							<p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-setting-height')); ?>" target="_blank" rel="noopener noreferrer">Detailed instructions &#8599;</a></p></td>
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
							<p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-setting-headers')); ?>" target="_blank" rel="noopener noreferrer">Detailed instructions &#8599;</a></p></td>
						</tr>

						<!-- Read More Text -->
						<tr>
							<th scope="row"><?php esc_html_e('Read More Text', 'avir-autopost-to-x-ultimate'); ?></th>
							<td>
								<input type="text" 
									   name="avir_twitter_x_read_more_text" 
									   value="<?php echo esc_attr($settings['read_more_text']); ?>" 
									   class="regular-text" />
							<p class="description">Text placed before your article URL.</p><p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-setting-readmore')); ?>" target="_blank" rel="noopener noreferrer">Detailed instructions &#8599;</a></p></td>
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
							<p class="description">Choose where the URL appears relative to Read More Text.</p><p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-setting-position')); ?>" target="_blank" rel="noopener noreferrer">Detailed instructions &#8599;</a></p></td>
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
							<p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-setting-prefix')); ?>" target="_blank" rel="noopener noreferrer">Detailed instructions &#8599;</a></p></td>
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
							<p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-setting-column')); ?>" target="_blank" rel="noopener noreferrer">Detailed instructions &#8599;</a></p></td>
						</tr>
					</table>
				</div>

				<!-- API Configuration Card -->
				<div id="avir-api-configuration" class="avir-twitter-x-autoposter-card" style="max-width: 800px;">
					<h2><?php esc_html_e('API Configuration (Optional)', 'avir-autopost-to-x-ultimate'); ?></h2>
					<p class="description"><?php esc_html_e('Required only for Direct Publishing (Paid X API). You may save credentials while using Manual Sharing (Free).', 'avir-autopost-to-x-ultimate'); ?></p>
                    <p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-credentials')); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('How to configure OAuth 2.0 or legacy credentials', 'avir-autopost-to-x-ultimate'); ?></a></p>
                    <?php
                    $avir_oauth2 = Avir_AutoPost_X_OAuth2::config();
                    $avir_method = Avir_AutoPost_X_OAuth2::method();
                    $avir_ready = Avir_AutoPost_X_AutoPoster::are_api_credentials_set();
                    $avir_has_client = !empty($avir_oauth2['client_id']) && !empty($avir_oauth2['client_secret']);
                    $avir_auth_label = $avir_method === 'oauth2' ? 'OAuth 2.0' : 'OAuth 1.0a';
                    $avir_state = !$avir_has_client ? 'Credentials missing' : (Avir_AutoPost_X_OAuth2::ready() ? 'Connected — authorization saved' : (!empty($avir_oauth2['access_token']) ? 'Reconnection required' : 'Awaiting authorization'));
                    ?>
                    <p><label for="avir-auth-method"><strong><?php esc_html_e('API authentication method', 'avir-autopost-to-x-ultimate'); ?></strong></label></p>
                    <select name="avir_twitter_x_auth_method" id="avir-auth-method">
                        <option value="oauth2" <?php selected(Avir_AutoPost_X_OAuth2::method(), 'oauth2'); ?>>OAuth 2.0 (recommended)</option>
                        <option value="oauth1" <?php selected(Avir_AutoPost_X_OAuth2::method(), 'oauth1'); ?>>OAuth 1.0a (legacy)</option>
                    </select>
                    <div id="avir-oauth2" <?php if ($avir_method !== 'oauth2') echo 'hidden'; ?>>
                        <h3>OAuth 2.0</h3>
                        <p><strong>1. Register the Callback URL in X.</strong> Open the <a href="https://console.x.com/" target="_blank" rel="noopener noreferrer">X Developer Console</a> &gt; Apps &gt; your app &gt; Settings. Select Web app, automated app or bot (Confidential client). Under Callback URI / redirect URL, click + Add another if a URL already exists. Paste the exact URL below and save the app settings.</p>
                        <p><label for="avir-callback-url">Callback URL</label><br><input id="avir-callback-url" class="large-text code" type="text" readonly value="<?php echo esc_attr(Avir_AutoPost_X_OAuth2::callback_url()); ?>"> <button type="button" class="button" id="avir-copy-callback">Copy Callback URL</button> <span id="avir-callback-copy-status" role="status"></span></p>
                        <p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-oauth2-callback')); ?>" target="_blank" rel="noopener noreferrer">Detailed callback instructions &#8599;</a></p>
                        <p><strong>2. Copy your OAuth 2.0 credentials.</strong> In X, open your app &gt; Keys &amp; Tokens &gt; OAuth 2.0 keys.</p>
                        <p><label for="avir-oauth2-id">Client ID</label><br><input id="avir-oauth2-id" type="text" name="avir_oauth2_client_id" class="regular-text" value="<?php echo esc_attr($avir_oauth2['client_id']); ?>" autocomplete="off"></p>
                        <p class="description">Copy Client ID from OAuth 2.0 keys, not the Consumer Key.</p>
                        <p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-oauth2-keys')); ?>" target="_blank" rel="noopener noreferrer">Detailed instructions &#8599;</a></p>
                        <p><label for="avir-oauth2-secret">Client Secret</label><br><input id="avir-oauth2-secret" type="password" name="avir_oauth2_client_secret" class="regular-text" value="<?php echo esc_attr($avir_oauth2['client_secret']); ?>" autocomplete="new-password"></p>
                        <p class="description">Reveal and copy Client Secret from the same section. Keep it confidential. Changing either client credential removes the saved OAuth 2.0 authorization, not legacy credentials.</p>
                        <p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-oauth2-keys')); ?>" target="_blank" rel="noopener noreferrer">Detailed instructions &#8599;</a></p>
                        <p><strong>3. Click Save Changes below, then Connect to X.</strong> Authorize your account before testing.</p>
                        <p><strong>Saved status: <?php echo esc_html($avir_state); ?></strong></p>
                        <p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-oauth2')); ?>" target="_blank" rel="noopener noreferrer">Complete OAuth 2.0 setup &#8599;</a></p>
                    </div>
                    <div id="avir-legacy" <?php if ($avir_method !== 'oauth1') echo 'hidden'; ?>>
                    <h3>OAuth 1.0a (legacy)</h3>
                    <p class="description">Open <a href="https://console.x.com/" target="_blank" rel="noopener noreferrer">X Developer Console</a> &gt; Apps &gt; your app &gt; Keys &amp; Tokens &gt; OAuth 1.0a keys. Keep existing working credentials; they remain saved when you switch methods.</p><p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-oauth1')); ?>" target="_blank" rel="noopener noreferrer">Detailed instructions &#8599;</a></p>
					<table id="avir-legacy-credentials" class="avir-twitter-x-autoposter-form-table">
						<tr>
							<th scope="row"><?php esc_html_e('API Key', 'avir-autopost-to-x-ultimate'); ?></th>
							<td>
								<input type="text" 
									   name="avir_twitter_x_api_key" 
									   value="<?php echo esc_attr($settings['api_key']); ?>" 
									   class="regular-text" />
							<p class="description">Copy Consumer Key (API Key).</p><p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-legacy-api_key')); ?>" target="_blank" rel="noopener noreferrer">Detailed instructions &#8599;</a></p></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e('API Key Secret', 'avir-autopost-to-x-ultimate'); ?></th>
							<td>
								<input type="password" 
									   name="avir_twitter_x_api_key_secret" 
									   value="<?php echo esc_attr($settings['api_key_secret']); ?>" 
									   class="regular-text" />
							<p class="description">Copy the matching Consumer Secret (API Key Secret).</p><p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-legacy-api_key_secret')); ?>" target="_blank" rel="noopener noreferrer">Detailed instructions &#8599;</a></p></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e('Access Token', 'avir-autopost-to-x-ultimate'); ?></th>
							<td>
								<input type="text" 
									   name="avir_twitter_x_access_token" 
									   value="<?php echo esc_attr($settings['access_token']); ?>" 
									   class="regular-text" />
							<p class="description">Use the user Access Token with write permission, not an app-only Bearer Token.</p><p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-legacy-access_token')); ?>" target="_blank" rel="noopener noreferrer">Detailed instructions &#8599;</a></p></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e('Access Token Secret', 'avir-autopost-to-x-ultimate'); ?></th>
							<td>
								<input type="password" 
									   name="avir_twitter_x_access_token_secret" 
									   value="<?php echo esc_attr($settings['access_token_secret']); ?>" 
									   class="regular-text" />
							<p class="description">Copy the matching user Access Token Secret.</p><p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-legacy-access_token_secret')); ?>" target="_blank" rel="noopener noreferrer">Detailed instructions &#8599;</a></p></td>
						</tr>
					</table>
                    </div>
				</div>

				<?php submit_button(); ?>
			</form>

            <div id="avir-oauth2-connect-card" class="avir-twitter-x-autoposter-card" style="max-width:800px; margin-top:20px;" <?php if ($avir_method !== 'oauth2') echo 'hidden'; ?>>
                <h2>OAuth 2.0 connection</h2>
                <p><strong>4. Connect and authorize.</strong> Save the Client ID and Client Secret above. Click Connect to X, verify the app and account, select I trust this app if prompted, and click Authorize app. Return here to test the connection.</p>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="avir_x_oauth2_connect">
                    <?php wp_nonce_field('avir_x_oauth2_connect'); ?>
                    <button id="avir-connect-x" type="submit" class="button button-secondary" <?php disabled(empty($avir_oauth2['client_id']) || empty($avir_oauth2['client_secret'])); ?>><?php echo Avir_AutoPost_X_OAuth2::ready() ? 'Reconnect to X' : 'Connect to X'; ?></button>
                </form>
                <?php if (!empty($avir_oauth2['access_token'])) : ?>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin-top:10px;">
                    <input type="hidden" name="action" value="avir_x_oauth2_disconnect">
                    <?php wp_nonce_field('avir_x_oauth2_disconnect'); ?>
                    <button id="avir-disconnect-x" type="submit" class="button">Disconnect from WordPress</button>
                </form>
                <?php endif; ?>
                <p class="description">Disconnect removes local OAuth 2.0 tokens. To revoke access on X itself, visit <a href="https://x.com/settings/connected_apps" target="_blank" rel="noopener noreferrer">Connected apps</a>.</p><p class="description"><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-oauth2-authorize')); ?>" target="_blank" rel="noopener noreferrer">Detailed instructions &#8599;</a></p>
            </div>

			<!-- API Connection Test Card -->
			<div id="avir-api-test-card" class="avir-twitter-x-autoposter-card" style="max-width: 800px; margin-top: 20px;">
				<h2><?php esc_html_e('API Connection Test', 'avir-autopost-to-x-ultimate'); ?></h2>
                <p>Saved authentication method: <strong id="avir-saved-auth-label"><?php echo esc_html($avir_auth_label); ?></strong></p>
                <p class="description">This test uses saved credentials and may incur X API charges. It identifies the account; it does not verify publishing permissions or credits.</p>
                <p id="avir-test-status" class="description" role="status"><?php echo esc_html($settings['publishing_mode'] !== 'api' ? 'Save Direct Publishing (Paid X API) to enable testing.' : (!$avir_ready ? ($avir_method === 'oauth2' ? ($avir_has_client ? 'Click Connect to X to authorize or reconnect your account before testing.' : 'Enter and save the Client ID and Client Secret, then connect to X.') : 'Enter and save all four legacy credentials before testing.') : 'Ready to test the saved connection.')); ?></p>
                <div style="margin: 20px 0;">
                    <button type="button" id="avir-twitter-x-autoposter-test-connection" class="button button-secondary" data-method="<?php echo esc_attr($avir_method); ?>" data-mode="<?php echo esc_attr($settings['publishing_mode']); ?>" data-ready="<?php echo $avir_ready ? 'yes' : 'no'; ?>" <?php disabled($settings['publishing_mode'] !== 'api' || !$avir_ready); ?>><?php echo esc_html('Test ' . $avir_auth_label . ' Connection'); ?></button>
                </div>
                				<div id="avir_connection_result" aria-live="polite"></div><p><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-test')); ?>" target="_blank" rel="noopener noreferrer">Detailed connection test instructions &#8599;</a></p>
                <p><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-troubleshooting')); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Connection errors and troubleshooting', 'avir-autopost-to-x-ultimate'); ?></a></p>
			</div>

            <!-- API Setup Instructions: always visible, with links to the complete guide. -->
            <div id="avir-api-setup-card" class="avir-twitter-x-autoposter-card" style="max-width: 800px; margin-bottom: 20px;">
                <h2><?php esc_html_e('How to Set Up X (Twitter) API Access', 'avir-autopost-to-x-ultimate'); ?></h2>
                <p><?php esc_html_e('Use OAuth 2.0 for new developer apps. Existing OAuth 1.0a credentials remain supported until X retires the legacy method. Free manual sharing does not require either method.', 'avir-autopost-to-x-ultimate'); ?></p>
                <p><a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-api')); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Follow the API setup instructions', 'avir-autopost-to-x-ultimate'); ?></a> | <a href="<?php echo esc_url(admin_url('options-general.php?page=avir-twitter-x-autoposter&tab=guide#avir-guide-troubleshooting')); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Troubleshoot API errors', 'avir-autopost-to-x-ultimate'); ?></a></p>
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
        
        $method = Avir_AutoPost_X_OAuth2::method();
        $label = $method === 'oauth2' ? 'OAuth 2.0' : 'OAuth 1.0a';
        $expected = isset($_POST['auth_method']) && is_string($_POST['auth_method']) ? sanitize_key(wp_unslash($_POST['auth_method'])) : '';
        if ($expected !== $method) {
            wp_send_json_error(array('method' => $label, 'message' => 'The saved authentication method changed. Reload settings before testing.'));
        }
        if (Avir_AutoPost_X_AutoPoster::get_publishing_mode() !== 'api') {
            wp_send_json_error(array('method' => $label, 'message' => 'Save Direct Publishing (Paid X API) mode before testing.'));
        }
        if (!Avir_AutoPost_X_AutoPoster::are_api_credentials_set()) {
            $c = Avir_AutoPost_X_OAuth2::config();
            $message = $method === 'oauth2' ? ((!empty($c['client_id']) && !empty($c['client_secret'])) ? 'OAuth 2.0 credentials are saved. Click Connect to X to authorize or reconnect your account before testing.' : 'Enter and save your Client ID and Client Secret, then connect to X.') : 'Enter and save all four legacy credentials before testing.';
            wp_send_json_error(array('method' => $label, 'message' => $message));
        }
        try {
            $api = new Avir_AutoPost_X_API();
            $result = $api->test_connection($method);
            if ($result['success']) {
                wp_send_json_success(array('method' => $label, 'message' => $label . ' connection successful!', 'user_info' => $result['data']));
            }
            wp_send_json_error(array('method' => $label, 'message' => $result['message']));
        } catch (Exception $e) {
            wp_send_json_error(array('method' => $label, 'message' => $e->getMessage()));
        }
    }
}
