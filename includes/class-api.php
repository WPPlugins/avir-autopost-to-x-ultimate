<?php
/**
 * class-api.php
 *
 * @package Auto_Post_to_X_Ultimate
 * @since 1.3.0
*/

/**
 * Twitter/X API Functions
 * Handles all API interactions including posting and connection testing
 */

if (!defined('ABSPATH')) {
    exit;
}

class Avir_AutoPost_X_API {
    
    private $api_key;
    private $api_key_secret;
    private $access_token;
    private $access_token_secret;
    
    public function __construct() {
        $this->api_key = trim((string) get_option('avir_twitter_x_api_key', ''));
        $this->api_key_secret = trim((string) get_option('avir_twitter_x_api_key_secret', ''));
        $this->access_token = trim((string) get_option('avir_twitter_x_access_token', ''));
        $this->access_token_secret = trim((string) get_option('avir_twitter_x_access_token_secret', ''));
    }
    
    /**
     * Test API connection by getting user information
     */
    public function test_connection($method = null) {
        $url = 'https://api.x.com/2/users/me';
        if (($method === null ? Avir_AutoPost_X_OAuth2::method() : $method) === 'oauth2') { return $this->oauth2_test(); }
        
        // Create OAuth 1.0a signature
        $oauth = array(
            'oauth_consumer_key' => $this->api_key,
            'oauth_nonce' => time() . wp_rand(),
            'oauth_signature_method' => 'HMAC-SHA1',
            'oauth_token' => $this->access_token,
            'oauth_timestamp' => time(),
            'oauth_version' => '1.0'
        );
        
        // Generate OAuth signature
        $base_info = $this->buildBaseString($url, 'GET', $oauth);
        $composite_key = rawurlencode($this->api_key_secret) . '&' . rawurlencode($this->access_token_secret);
        $oauth_signature = base64_encode(hash_hmac('sha1', $base_info, $composite_key, true));
        $oauth['oauth_signature'] = $oauth_signature;
        
        // Create authorization header
        $auth_header = 'OAuth ';
        $values = array();
        foreach($oauth as $key => $value) {
            $values[] = "$key=\"" . rawurlencode($value) . "\"";
        }
        $auth_header .= implode(', ', $values);
        
        // Make the request
        $response = wp_remote_get($url, array(
            'headers' => array(
                'Authorization' => $auth_header
            ),
            'timeout' => 30,
            'redirection' => 0
        ));
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => __('HTTP Error: ', 'avir-autopost-to-x-ultimate') . $response->get_error_message()
            );
        }
        
        $body = wp_remote_retrieve_body($response);
        $http_code = wp_remote_retrieve_response_code($response);
        
        if ($http_code !== 200) {
            $error_data = json_decode($body, true);
            $error_message = __('Unknown error', 'avir-autopost-to-x-ultimate');
            
            if (isset($error_data['detail'])) {
                $error_message = $error_data['detail'];
            } elseif (isset($error_data['errors']) && is_array($error_data['errors'])) {
                $error_message = $error_data['errors'][0]['message'] ?? $error_message;
            } elseif (isset($error_data['title'])) {
                $error_message = $error_data['title'];
            }
            
            return array(
                'success' => false,
                'message' => __('Twitter/X API Error: ', 'avir-autopost-to-x-ultimate') . $error_message . ' (HTTP ' . $http_code . ') ' . $this->error_hint($http_code)
            );
        }
        
        $data = json_decode($body, true);
        
        return array(
            'success' => true,
            'data' => array(
                'username' => $data['data']['username'] ?? __('Unknown', 'avir-autopost-to-x-ultimate'),
                'name' => $data['data']['name'] ?? __('Unknown', 'avir-autopost-to-x-ultimate'),
                'id' => $data['data']['id'] ?? __('Unknown', 'avir-autopost-to-x-ultimate')
            )
        );
    }
    
    /**
     * Post a tweet to Twitter/X
     */
    public function post_to_twitter_x($text, $post_id, $include_image = false) {
        if (Avir_AutoPost_X_OAuth2::method() === 'oauth2') { return $this->oauth2_post($text, $post_id, $include_image); }
        // Twitter/X API v2 endpoint
        $url = 'https://api.x.com/2/tweets';
        
        $data = array(
            'text' => $text
        );
        
        // Handle image upload if requested
        if ($include_image && has_post_thumbnail($post_id)) {
            $media_id = $this->upload_media_to_twitter_x($post_id);
            if (!$media_id) {
                throw new Exception(__('Featured image upload failed. No post was sent to X. Try without an image or use manual sharing.', 'avir-autopost-to-x-ultimate'));
            }
            $data['media'] = array('media_ids' => array($media_id));
        }
        
        // Create OAuth 1.0a signature for user context
        $oauth = array(
            'oauth_consumer_key' => $this->api_key,
            'oauth_nonce' => time() . wp_rand(),
            'oauth_signature_method' => 'HMAC-SHA1',
            'oauth_token' => $this->access_token,
            'oauth_timestamp' => time(),
            'oauth_version' => '1.0'
        );
        
        // Generate OAuth signature
        $base_info = $this->buildBaseString($url, 'POST', $oauth);
        $composite_key = rawurlencode($this->api_key_secret) . '&' . rawurlencode($this->access_token_secret);
        $oauth_signature = base64_encode(hash_hmac('sha1', $base_info, $composite_key, true));
        $oauth['oauth_signature'] = $oauth_signature;
        
        // Create authorization header
        $auth_header = 'OAuth ';
        $values = array();
        foreach($oauth as $key => $value) {
            $values[] = "$key=\"" . rawurlencode($value) . "\"";
        }
        $auth_header .= implode(', ', $values);
        
        // Make the request
        $response = wp_remote_post($url, array(
            'headers' => array(
                'Authorization' => $auth_header,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($data),
            'timeout' => 30,
            'redirection' => 0
        ));
        
        if (is_wp_error($response)) {
            throw new Exception(esc_html(__('HTTP Error: ', 'avir-autopost-to-x-ultimate') . $response->get_error_message()));
        }
        
        $body = wp_remote_retrieve_body($response);
        $http_code = wp_remote_retrieve_response_code($response);
        
        if ($http_code !== 201) {
            $error_data = json_decode($body, true);
            $error_message = __('Unknown error', 'avir-autopost-to-x-ultimate');
            
            if (isset($error_data['detail'])) {
                $error_message = $error_data['detail'];
            } elseif (isset($error_data['errors']) && is_array($error_data['errors'])) {
                $error_message = $error_data['errors'][0]['message'] ?? $error_message;
            } elseif (isset($error_data['title'])) {
                $error_message = $error_data['title'];
            }
            
            throw new Exception(esc_html(__('Twitter/X API Error: ', 'avir-autopost-to-x-ultimate') . $error_message . ' (HTTP ' . $http_code . ') ' . $this->error_hint($http_code)));
        }
        
        return true;
    }
    
    /**
     * Upload media to Twitter/X
     */
    private function upload_media_to_twitter_x($post_id) {
        $thumbnail_id = get_post_thumbnail_id($post_id);
        if (!$thumbnail_id) {
            return false;
        }
        
        $image_path = get_attached_file($thumbnail_id);
        if (!$image_path || !is_file($image_path) || !is_readable($image_path) || filesize($image_path) > 5 * 1024 * 1024) {
            return false;
        }
        
        $url = 'https://upload.x.com/1.1/media/upload.json';
        
        // Read image file
        $image_data = file_get_contents($image_path);
        if ($image_data === false) {
            return false;
        }
        $image_base64 = base64_encode($image_data);
        
        $post_data = array(
            'media_data' => $image_base64
        );
        
        // Create OAuth 1.0a signature
        $oauth = array(
            'oauth_consumer_key' => $this->api_key,
            'oauth_nonce' => time() . wp_rand(),
            'oauth_signature_method' => 'HMAC-SHA1',
            'oauth_token' => $this->access_token,
            'oauth_timestamp' => time(),
            'oauth_version' => '1.0'
        );
        
        // Generate OAuth signature for media upload
        $base_info = $this->buildBaseString($url, 'POST', array_merge($oauth, $post_data));
        $composite_key = rawurlencode($this->api_key_secret) . '&' . rawurlencode($this->access_token_secret);
        $oauth_signature = base64_encode(hash_hmac('sha1', $base_info, $composite_key, true));
        $oauth['oauth_signature'] = $oauth_signature;
        
        // Create authorization header
        $auth_header = 'OAuth ';
        $values = array();
        foreach($oauth as $key => $value) {
            $values[] = "$key=\"" . rawurlencode($value) . "\"";
        }
        $auth_header .= implode(', ', $values);
        
        // Make the request
        $response = wp_remote_post($url, array(
            'headers' => array(
                'Authorization' => $auth_header,
                'Content-Type' => 'application/x-www-form-urlencoded'
            ),
            'body' => $post_data,
            'timeout' => 60,
            'redirection' => 0
        ));
        
        if (is_wp_error($response)) {
            return false;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        return wp_remote_retrieve_response_code($response) === 200 && !empty($data['media_id_string']) ? $data['media_id_string'] : false;
    }
    
    private function oauth2_request($method, $path, $body = null, $token = null) {
        $headers = array('Authorization' => 'Bearer ' . ($token === null ? Avir_AutoPost_X_OAuth2::access_token() : $token));
        $args = array('method'=>$method, 'headers'=>$headers, 'timeout'=>60, 'redirection'=>0);
        if ($body !== null) {
            $args['headers']['Content-Type'] = 'application/json';
            $args['body'] = wp_json_encode($body);
        }
        $response = wp_remote_request('https://api.x.com' . $path, $args);
        if (is_wp_error($response)) { throw new Exception(__('X network request failed. Check your connection and X profile before retrying a post.', 'avir-autopost-to-x-ultimate')); }
        $status = wp_remote_retrieve_response_code($response);
        $data = json_decode(wp_remote_retrieve_body($response), true);
        $expected = $path === '/2/tweets' ? 201 : 200;
        if ($status !== $expected || !is_array($data)) {
            $hint = $status === 401 ? __('Reconnect your X account in settings.', 'avir-autopost-to-x-ultimate') : $this->error_hint($status);
            $detail = $data['detail'] ?? $data['errors'][0]['message'] ?? $data['title'] ?? '';
            throw new Exception(sprintf(__('X API error (HTTP %d). %s %s', 'avir-autopost-to-x-ultimate'), $status, is_string($detail) ? sanitize_text_field($detail) : '', $hint));
        }
        return $data;
    }
    private function oauth2_test() {
        $result = $this->oauth2_request('GET', '/2/users/me');
        if (empty($result['data']['id']) || empty($result['data']['username'])) { throw new Exception(__('X returned no account information.', 'avir-autopost-to-x-ultimate')); }
        return array('success'=>true,'data'=>array('id'=>$result['data']['id'],'username'=>$result['data']['username'],'name'=>$result['data']['name'] ?? ''));
    }
    private function oauth2_post($text, $post_id, $include_image) {
        // Use the same authorized account for the image and post within this request.
        $token = Avir_AutoPost_X_OAuth2::access_token();
        $body = array('text'=>$text);
        if ($include_image && has_post_thumbnail($post_id)) {
            $path = get_attached_file(get_post_thumbnail_id($post_id));
            if (!$path || !is_file($path) || !is_readable($path) || filesize($path) > 5*1024*1024) { throw new Exception(__('Featured image must be a readable local file no larger than 5 MB. No post was sent.', 'avir-autopost-to-x-ultimate')); }
            $image = file_get_contents($path);
            if ($image === false || $image === '') { throw new Exception(__('Unable to read featured image. No post was sent.', 'avir-autopost-to-x-ultimate')); }
            $media = $this->oauth2_request('POST', '/2/media/upload', array('media'=>base64_encode($image),'media_category'=>'tweet_image'), $token);
            if (empty($media['data']['id']) || (isset($media['data']['processing_info']['state']) && $media['data']['processing_info']['state'] !== 'succeeded')) { throw new Exception(__('X did not return a ready featured image. No post was sent. Try another image or manual sharing.', 'avir-autopost-to-x-ultimate')); }
            $body['media'] = array('media_ids'=>array((string)$media['data']['id']));
        }
        $result = $this->oauth2_request('POST', '/2/tweets', $body, $token);
        if (empty($result['data']['id'])) { throw new Exception(__('X did not return a post ID. Check your X profile before retrying.', 'avir-autopost-to-x-ultimate')); }
        return true;
    }

    private function error_hint($code) {
        switch ((int) $code) {
            case 401: return __('Check the four OAuth credentials, app status and server clock.', 'avir-autopost-to-x-ultimate');
            case 402: return __('Check your X developer API credits and billing.', 'avir-autopost-to-x-ultimate');
            case 403: return __('Check X app permissions and developer API access.', 'avir-autopost-to-x-ultimate');
            case 429: return __('Check X API rate or usage limits.', 'avir-autopost-to-x-ultimate');
            default: return '';
        }
    }

    /**
     * Build OAuth base string
     */
    private function buildBaseString($baseURI, $method, $params) {
        $return = array();
        ksort($params);
        
        foreach($params as $key => $value) {
            $return[] = rawurlencode($key) . '=' . rawurlencode($value);
        }
        
        return $method . "&" . rawurlencode($baseURI) . '&' . rawurlencode(implode('&', $return));
    }

    /**
     * Verify if an image exists and is accessible
     */
	private function verify_image_availability($image_url) {
		// Check if it's a local file
		if (strpos($image_url, site_url()) !== false) {
			$upload_dir = wp_upload_dir();
			$relative_path = str_replace($upload_dir['baseurl'], '', $image_url);
			$file_path = $upload_dir['basedir'] . $relative_path;
			return file_exists($file_path) && is_readable($file_path);
		}

		// For remote images, do a quick HEAD request
		$response = wp_remote_head($image_url, [
			'timeout' => 5,
			'redirection' => 2
		]);

		return !is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200;
	}
	

    /**
     * Check image accessibility with Twitter's user agent
     */
    private function is_image_accessible($image_url) {
        $response = wp_remote_head($image_url, [
            'timeout' => 5,
            'redirection' => 2,
            'user-agent' => 'facebookexternalhit/1.1'
        ]);
        
        return !is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200;
    }
}
