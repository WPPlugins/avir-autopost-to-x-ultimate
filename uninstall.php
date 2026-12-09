<?php
/**
 * uninstall.php
 *
 * @package Auto_Post_to_X_Ultimate
 * @since 1.3.0
*/

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Remove all plugin options
$options_to_delete = array(
    // API Settings
    'avir_twitter_x_publishing_mode',
    'avir_twitter_x_auth_method',
    'avir_twitter_x_oauth2',
    'avir_twitter_x_oauth2_lock',
    'avir_twitter_x_api_key',
    'avir_twitter_x_api_key_secret',
    'avir_twitter_x_access_token',
    'avir_twitter_x_access_token_secret',
    
    // Content Settings
    'avir_twitter_x_char_limit',
    'avir_twitter_x_read_more_text',
    'avir_twitter_x_link_same_line',
    'avir_twitter_x_link_prefix',
    'avir_twitter_x_textarea_height',
    
    // Excerpt Settings
    'avir_twitter_x_excerpt_mode',
    'avir_twitter_x_excerpt_length',
    'avir_twitter_x_strip_headers',
    
    // Status Column Setting
    'avir_twitter_x_show_status_column',
    
    // Installation date
    'avir_twitter_x_install_date',
	
	// Version tracking
    'avir_twitter_x_version',
	
	// Post Type Support Setting
    'avir_twitter_x_supported_post_types',
);

// Delete all options
foreach ($options_to_delete as $option) {
    delete_option($option);
}

// Remove post meta data
global $wpdb;
$meta_keys = array(
    '_avir_x_post_status',
    '_avir_x_post_id',
    '_avir_x_post_date',
    '_avir_x_hashtags',
    '_avir_x_hashtag_position',
    '_avir_x_custom_excerpt',
    '_avir_x_post_format',
    '_avir_x_post_count',
);

foreach ($meta_keys as $meta_key) {
    delete_metadata('post', null, $meta_key, '', true);
}

// Clear any cached data
wp_cache_flush();
