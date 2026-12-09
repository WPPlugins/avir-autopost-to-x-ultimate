<?php
/** X OAuth 2.0 user authorization, PKCE and token renewal. */
if (!defined('ABSPATH')) { exit; }

class Avir_AutoPost_X_OAuth2 {
    const OPTION = 'avir_twitter_x_oauth2';
    const LOCK = 'avir_twitter_x_oauth2_lock';
    const SCOPES = 'tweet.read tweet.write users.read offline.access media';

    public static function settings_url() {
        return admin_url('options-general.php?page=avir-twitter-x-autoposter');
    }
    public static function callback_url() {
        return admin_url('admin-post.php?action=avir_x_oauth2_callback');
    }
    public static function config() {
        $data = get_option(self::OPTION, array());
        return array_merge(array('client_id'=>'', 'client_secret'=>'', 'access_token'=>'', 'refresh_token'=>'', 'expires_at'=>0, 'generation'=>''), is_array($data) ? $data : array());
    }
    public static function method() {
        $saved = get_option('avir_twitter_x_auth_method', '');
        if (in_array($saved, array('oauth1','oauth2'), true)) { return $saved; }
        foreach (array('api_key','api_key_secret','access_token','access_token_secret') as $key) {
            if (trim((string) get_option('avir_twitter_x_' . $key, '')) !== '') { return 'oauth1'; }
        }
        return 'oauth2';
    }
    public static function ready() {
        $c = self::config();
        return $c['client_id'] !== '' && $c['client_secret'] !== '' && $c['access_token'] !== '' && ($c['expires_at'] > time() || $c['refresh_token'] !== '');
    }
    private static function random() { return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '='); }
    private static function field($source, $key) {
        return isset($source[$key]) && is_string($source[$key]) ? trim(wp_unslash($source[$key])) : '';
    }
    private static function safe_value($value) { return is_string($value) && $value !== '' && strlen($value) <= 8192 && !preg_match('/[\x00-\x20\x7f]/', $value); }
    // Serialize refresh, reconnect and credential changes to avoid losing rotated refresh tokens.
    private static function lock() {
        global $wpdb;
        $value = (time()+120) . ':' . self::random();
        // Atomic lock acquisition: WordPress option updates alone are not a mutex.
        $insert = $wpdb->prepare("INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", self::LOCK, $value);
        if ($wpdb->query($insert) === 1) { self::clear_config_cache(); return $value; }
        $old = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::LOCK));
        if ($old && (int) $old < time()) {
            self::unlock($old);
            if ($wpdb->query($insert) === 1) { self::clear_config_cache(); return $value; }
        }
        throw new Exception(__('Another X connection operation is in progress. Try again shortly.', 'avir-autopost-to-x-ultimate'));
    }
    private static function clear_config_cache() {
        wp_cache_delete(self::OPTION, 'options');
        wp_cache_delete('notoptions', 'options');
    }
    private static function unlock($value) {
        global $wpdb;
        // Compare and delete so an expired request cannot release a newer lock.
        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", self::LOCK, $value));
        wp_cache_delete(self::LOCK, 'options');
        wp_cache_delete('notoptions', 'options');
    }
    public static function save_client($id, $secret) {
        if (($id !== '' && !self::safe_value($id)) || ($secret !== '' && !self::safe_value($secret))) {
            throw new Exception(__('Invalid OAuth 2.0 client credentials. Copy the values exactly, without spaces.', 'avir-autopost-to-x-ultimate'));
        }
        $lock = self::lock();
        try {
            $c = self::config();
            if ($id !== $c['client_id'] || $secret !== $c['client_secret']) {
                update_option(self::OPTION, array('client_id'=>$id,'client_secret'=>$secret,'generation'=>self::random()), false);
            }
        } finally { self::unlock($lock); }
    }
    public static function register() {
        add_action('admin_post_avir_x_oauth2_connect', array(__CLASS__, 'connect'));
        add_action('admin_post_avir_x_oauth2_callback', array(__CLASS__, 'callback'));
        add_action('admin_post_avir_x_oauth2_disconnect', array(__CLASS__, 'disconnect'));
    }
    private static function admin_only() {
        if (!current_user_can('manage_options')) { wp_die(esc_html__('Insufficient permissions.', 'avir-autopost-to-x-ultimate'), '', array('response'=>403)); }
    }
    private static function finish($message, $success=false) {
        set_transient('avir_x_oauth2_notice_' . get_current_user_id(), array('message'=>$message,'success'=>$success), 120);
        wp_safe_redirect(self::settings_url() . '#avir-oauth2'); exit;
    }
    public static function notice() {
        $key = 'avir_x_oauth2_notice_' . get_current_user_id();
        $notice = get_transient($key); delete_transient($key);
        if (is_array($notice)) {
            echo '<div class="notice ' . ($notice['success'] ? 'notice-success' : 'notice-error') . ' is-dismissible"><p>' . esc_html($notice['message']) . '</p></div>';
        }
    }
    private static function state_key() { return 'avir_x_oauth2_state_' . get_current_user_id(); }
    public static function connect() {
        self::admin_only(); check_admin_referer('avir_x_oauth2_connect');
        $c = self::config();
        if (!self::safe_value($c['client_id']) || !self::safe_value($c['client_secret']) || strpos(self::callback_url(), 'https://') !== 0) {
            self::finish(__('Save the OAuth 2.0 Client ID and Client Secret first. The WordPress callback URL must use HTTPS.', 'avir-autopost-to-x-ultimate'));
        }
        try {
            $state = self::random(); $verifier = self::random();
            $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
            set_transient(self::state_key(), array('state'=>$state, 'verifier'=>$verifier, 'generation'=>$c['generation'], 'session'=>hash('sha256', wp_get_session_token()), 'redirect'=>self::callback_url()), 600);
            $url = 'https://x.com/i/oauth2/authorize?' . http_build_query(array('response_type'=>'code','client_id'=>$c['client_id'],'redirect_uri'=>self::callback_url(),'scope'=>self::SCOPES,'state'=>$state,'code_challenge'=>$challenge,'code_challenge_method'=>'S256'), '', '&', PHP_QUERY_RFC3986);
            // Fixed X authorization origin, not user supplied.
            wp_redirect($url); exit;
        } catch (Exception $e) { self::finish(__('Unable to start X authorization. Try again.', 'avir-autopost-to-x-ultimate')); }
    }
    public static function callback() {
        self::admin_only();
        $pending = get_transient(self::state_key());
        $state = self::field($_GET,'state');
        if (!is_array($pending) || !hash_equals($pending['state'], $state) || !hash_equals($pending['session'], hash('sha256', wp_get_session_token()))) {
            self::finish(__('X authorization expired or the security state did not match. Start Connect to X again in the same browser.', 'avir-autopost-to-x-ultimate'));
        }
        try {
            $lock = self::lock();
            try {
                $current = get_transient(self::state_key());
                if (!is_array($current) || !hash_equals($current['state'], $state)) { throw new Exception(__('Authorization has already been used. Start again.', 'avir-autopost-to-x-ultimate')); }
                delete_transient(self::state_key());
                $c = self::config();
                if ($c['generation'] !== $pending['generation'] || self::callback_url() !== $pending['redirect']) { throw new Exception(__('Client settings changed. Start Connect to X again.', 'avir-autopost-to-x-ultimate')); }
                $code = self::field($_GET,'code');
                if (isset($_GET['error']) || !self::safe_value($code)) { throw new Exception(__('X authorization was declined or no valid authorization code was returned.', 'avir-autopost-to-x-ultimate')); }
                $tokens = self::exchange($c, array('grant_type'=>'authorization_code','code'=>$code,'redirect_uri'=>$pending['redirect'],'code_verifier'=>$pending['verifier']));
                $c = array_merge($c, $tokens, array('generation'=>self::random()));
                update_option(self::OPTION, $c, false);
            } finally { self::unlock($lock); }
            self::finish(__('X authorization saved. Select OAuth 2.0 and Direct Publishing, save changes, then test the connection to verify the account.', 'avir-autopost-to-x-ultimate'), true);
        } catch (Exception $e) { self::finish($e->getMessage()); }
    }
    public static function disconnect() {
        self::admin_only(); check_admin_referer('avir_x_oauth2_disconnect');
        try {
            $lock = self::lock();
            try {
                $c = self::config();
                update_option(self::OPTION, array('client_id'=>$c['client_id'],'client_secret'=>$c['client_secret'],'generation'=>self::random()), false);
                delete_transient(self::state_key());
            } finally { self::unlock($lock); }
            self::finish(__('OAuth 2.0 tokens removed from WordPress. To revoke access on X, remove the app from X Connected apps.', 'avir-autopost-to-x-ultimate'), true);
        } catch (Exception $e) { self::finish($e->getMessage()); }
    }
    private static function exchange($c, $body) {
        $response = wp_remote_post('https://api.x.com/2/oauth2/token', array('headers'=>array('Authorization'=>'Basic '.base64_encode($c['client_id'].':'.$c['client_secret']), 'Content-Type'=>'application/x-www-form-urlencoded'), 'body'=>http_build_query($body, '', '&', PHP_QUERY_RFC3986), 'timeout'=>20, 'redirection'=>0));
        if (is_wp_error($response)) { throw new Exception(__('X token request could not reach X. Check HTTPS connectivity and try again.', 'avir-autopost-to-x-ultimate')); }
        $status = wp_remote_retrieve_response_code($response);
        $data = json_decode(wp_remote_retrieve_body($response), true);
        if ($status !== 200 || !is_array($data)) { throw new Exception(sprintf(__('X token request failed (HTTP %d). Check Client ID, Client Secret and callback URL; reconnect if authorization expired.', 'avir-autopost-to-x-ultimate'), $status)); }
        if (!self::safe_value($data['access_token'] ?? '') || strtolower((string) ($data['token_type'] ?? '')) !== 'bearer' || !is_numeric($data['expires_in'] ?? null) || (int)$data['expires_in'] <= 0) {
            throw new Exception(__('X did not return a valid user access token. Reconnect your account.', 'avir-autopost-to-x-ultimate'));
        }
        $refresh = $data['refresh_token'] ?? ($body['grant_type'] === 'refresh_token' ? $c['refresh_token'] : '');
        if (!self::safe_value($refresh)) { throw new Exception(__('X did not return a refresh token. Reconnect and grant the requested permissions.', 'avir-autopost-to-x-ultimate')); }
        if (isset($data['scope'])) {
            $scopes = explode(' ', (string)$data['scope']);
            if (in_array('media.write', $scopes, true)) { $scopes[] = 'media'; }
            if (array_diff(explode(' ', self::SCOPES), $scopes)) { throw new Exception(__('X did not grant all required permissions. Reconnect and approve the requested access.', 'avir-autopost-to-x-ultimate')); }
        }
        return array('access_token'=>$data['access_token'],'refresh_token'=>$refresh,'expires_at'=>time()+(int)$data['expires_in']);
    }
    public static function access_token() {
        $c = self::config();
        if (!self::ready()) { throw new Exception(__('Connect your X account using OAuth 2.0 in plugin settings first.', 'avir-autopost-to-x-ultimate')); }
        if ($c['expires_at'] > time()+60 && self::safe_value($c['access_token'])) { return $c['access_token']; }
        $lock = self::lock();
        try {
            $c = self::config();
            if (!self::ready()) { throw new Exception(__('Reconnect your X account in plugin settings.', 'avir-autopost-to-x-ultimate')); }
            if ($c['expires_at'] > time()+60 && self::safe_value($c['access_token'])) { return $c['access_token']; }
            $tokens = self::exchange($c, array('grant_type'=>'refresh_token','refresh_token'=>$c['refresh_token']));
            update_option(self::OPTION, array_merge($c, $tokens), false);
            return $tokens['access_token'];
        } finally { self::unlock($lock); }
    }
}
