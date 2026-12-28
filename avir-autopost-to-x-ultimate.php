<?php
/**
 * Plugin Name: AVIR Auto Post to X Ultimate
 * Description: Share WordPress posts to X (Twitter) for free without API keys, or publish directly via the paid X API using your own developer app.
 * Version: 1.4.7
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Avir Media
 * Author URI: https://avirmedia.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: avir-autopost-to-x-ultimate
 * Domain Path: /languages
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('AVIR_AUTOPOST_X_VERSION', '1.4.7');
define('AVIR_AUTOPOST_X_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AVIR_AUTOPOST_X_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AVIR_AUTOPOST_X_PLUGIN_FILE', __FILE__);


// Add at the beginning of the main plugin file
if (version_compare(PHP_VERSION, '7.4', '<')) {
    deactivate_plugins(plugin_basename(__FILE__));
    wp_die('Auto Post to X Ultimate requires PHP 7.4 or higher.');
}

if (version_compare($GLOBALS['wp_version'], '5.8', '<')) {
    deactivate_plugins(plugin_basename(__FILE__));
    wp_die('AVIR Auto Post to X Ultimate requires WordPress 5.8 or higher.');
}

// Main plugin class
class Avir_AutoPost_X_AutoPoster {
	
	private $admin;
    private $settings;
    
    // Default settings - single source of truth
    private $defaults = [
        'excerpt_mode' => 'chars',
        'excerpt_length' => 260,
        'max_characters' => 280,
        'read_more_text' => 'Read more at',
        'link_same_line' => 'no',
        'link_prefix' => '👉',
        'strip_headers' => 'yes',
        'textarea_height' => 248,
        'suggested_excerpt_lengths' => [
            'basic' => [
                'words' => 40,
                'chars' => 280
            ],
            'standard' => [
                'words' => 600,
                'chars' => 4000
            ],
            'premium' => [
                'words' => 4000,
                'chars' => 25000
            ]
        ]
    ];

    public function get_defaults() {
		return $this->defaults;
	}
	
	// Add a method to get a specific default value
    public function get_default($key) {
        return isset($this->defaults[$key]) ? $this->defaults[$key] : null;
    }
	
	public function __construct() {
		add_action('init', array($this, 'init'));
	}
    
    public function init() {
		// Include required files
		$this->include_files();

		// Initialize components
		if (is_admin()) {
			$this->admin = new Avir_AutoPost_X_Admin($this); // Pass $this as the plugin instance
			$this->settings = new Avir_AutoPost_X_Settings($this);
		}

		// Add settings link
		add_filter('plugin_action_links_' . plugin_basename(__FILE__), array($this, 'add_settings_link'));
	}
    
    private function include_files() {
        require_once AVIR_AUTOPOST_X_PLUGIN_DIR . 'includes/class-admin.php';
        require_once AVIR_AUTOPOST_X_PLUGIN_DIR . 'includes/class-settings.php';
        require_once AVIR_AUTOPOST_X_PLUGIN_DIR . 'includes/class-api.php';
        require_once AVIR_AUTOPOST_X_PLUGIN_DIR . 'includes/class-oauth2.php';
        if (is_admin()) { Avir_AutoPost_X_OAuth2::register(); }
    }
    
    public function add_settings_link($links) {
		$settings_link = '<a href="' . admin_url('options-general.php?page=avir-twitter-x-autoposter') . '">' . 
			__('Settings', 'avir-autopost-to-x-ultimate') . '</a>';
		array_unshift($links, $settings_link);
		return $links;
	}
	
    public static function get_publishing_mode() {
        return get_option('avir_twitter_x_publishing_mode', 'manual') === 'api' ? 'api' : 'manual';
    }

	public static function are_api_credentials_set() {
        if (Avir_AutoPost_X_OAuth2::method() === 'oauth2') { return Avir_AutoPost_X_OAuth2::ready(); }
		// Trim the values to ensure spaces aren't considered valid
		$api_key = trim(get_option('avir_twitter_x_api_key', ''));
		$api_key_secret = trim(get_option('avir_twitter_x_api_key_secret', ''));
		$access_token = trim(get_option('avir_twitter_x_access_token', ''));
		$access_token_secret = trim(get_option('avir_twitter_x_access_token_secret', ''));

		return !empty($api_key) && 
			   !empty($api_key_secret) && 
			   !empty($access_token) && 
			   !empty($access_token_secret);
	}

}

// Version check function
function avir_autopost_x_check_version() {
    $installed_version = get_option('avir_twitter_x_version');
    if ($installed_version !== AVIR_AUTOPOST_X_VERSION) {
        // Perform upgrade tasks
        update_option('avir_twitter_x_version', AVIR_AUTOPOST_X_VERSION);
    }
}
add_action('plugins_loaded', 'avir_autopost_x_check_version');

// Initialize the plugin
new Avir_AutoPost_X_AutoPoster();

// Activation hook
register_activation_hook(__FILE__, 'avir_autopost_x_activate');
function avir_autopost_x_activate() {
    // Create necessary options with defaults
    $defaults = (new Avir_AutoPost_X_AutoPoster())->get_defaults();

    // API Settings
    add_option('avir_twitter_x_publishing_mode', 'manual');
    add_option('avir_twitter_x_api_key', '');
    add_option('avir_twitter_x_api_key_secret', '');
    add_option('avir_twitter_x_access_token', '');
    add_option('avir_twitter_x_access_token_secret', '');

    // Content Settings
    add_option('avir_twitter_x_char_limit', $defaults['max_characters']);
    add_option('avir_twitter_x_read_more_text', $defaults['read_more_text']);
    add_option('avir_twitter_x_link_same_line', $defaults['link_same_line']);
    add_option('avir_twitter_x_link_prefix', $defaults['link_prefix']);
    add_option('avir_twitter_x_textarea_height', $defaults['textarea_height']);

    // Excerpt Settings
    add_option('avir_twitter_x_excerpt_mode', $defaults['excerpt_mode']);
    add_option('avir_twitter_x_excerpt_length', $defaults['excerpt_length']);
    add_option('avir_twitter_x_strip_headers', $defaults['strip_headers']);

    // Set installation date
    if (!get_option('avir_twitter_x_install_date')) {
        add_option('avir_twitter_x_install_date', time());
    }
	
	add_option('avir_twitter_x_version', AVIR_AUTOPOST_X_VERSION);
	
	// Supported post types
    add_option('avir_twitter_x_supported_post_types', array('post', 'page'));
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'avir_autopost_x_deactivate');
function avir_autopost_x_deactivate() {
}

