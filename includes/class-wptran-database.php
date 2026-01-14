<?php
/**
 * Database management class
 * Handles custom table creation for configuration and logging
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_Tran_Database {
    
    /**
     * Create custom database tables
     */
    public static function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Table for merchant configuration
        $table_config = $wpdb->prefix . 'wptran_config';
        $sql_config = "CREATE TABLE IF NOT EXISTS $table_config (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            merchant_id varchar(100) NOT NULL,
            config_key varchar(255) NOT NULL,
            config_value longtext,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY merchant_config (merchant_id, config_key),
            KEY merchant_id (merchant_id)
        ) $charset_collate;";
        
        // Table for logs (sensitive and non-sensitive)
        $table_logs = $wpdb->prefix . 'wptran_logs';
        $sql_logs = "CREATE TABLE IF NOT EXISTS $table_logs (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            merchant_id varchar(100) DEFAULT NULL,
            log_type varchar(50) NOT NULL,
            log_level varchar(20) NOT NULL,
            message longtext NOT NULL,
            context longtext,
            is_sensitive tinyint(1) DEFAULT 0,
            ip_address varchar(45),
            user_agent text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY merchant_id (merchant_id),
            KEY log_type (log_type),
            KEY log_level (log_level),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        // Table for JWT tokens (encrypted storage)
        $table_tokens = $wpdb->prefix . 'wptran_tokens';
        $sql_tokens = "CREATE TABLE IF NOT EXISTS $table_tokens (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            merchant_id varchar(100) NOT NULL,
            customer_id varchar(100) DEFAULT NULL,
            token_type varchar(50) NOT NULL,
            token_hash varchar(255) NOT NULL,
            expires_at datetime NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY merchant_id (merchant_id),
            KEY customer_id (customer_id),
            KEY token_hash (token_hash),
            KEY expires_at (expires_at)
        ) $charset_collate;";
        
        // Table for customer notes
        $table_notes = $wpdb->prefix . 'wptran_notes';
        $sql_notes = "CREATE TABLE IF NOT EXISTS $table_notes (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            merchant_id varchar(100) NOT NULL,
            customer_id varchar(100) NOT NULL,
            note text NOT NULL,
            is_urgent tinyint(1) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY merchant_id (merchant_id),
            KEY customer_id (customer_id),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_config);
        dbDelta($sql_logs);
        dbDelta($sql_tokens);
        dbDelta($sql_notes);
    }
    
    /**
     * Get configuration value
     */
    public static function get_config($merchant_id, $config_key, $default = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'wptran_config';
        
        $value = $wpdb->get_var($wpdb->prepare(
            "SELECT config_value FROM $table WHERE merchant_id = %s AND config_key = %s",
            $merchant_id,
            $config_key
        ));
        
        return $value !== null ? maybe_unserialize($value) : $default;
    }
    
    /**
     * Set configuration value
     */
    public static function set_config($merchant_id, $config_key, $config_value) {
        global $wpdb;
        $table = $wpdb->prefix . 'wptran_config';
        
        return $wpdb->replace(
            $table,
            array(
                'merchant_id' => $merchant_id,
                'config_key' => $config_key,
                'config_value' => maybe_serialize($config_value)
            ),
            array('%s', '%s', '%s')
        );
    }
    
    /**
     * Log an event
     */
    public static function log($merchant_id, $log_type, $log_level, $message, $context = null, $is_sensitive = false) {
        global $wpdb;
        $table = $wpdb->prefix . 'wptran_logs';
        
        // Also log to WordPress debug log if enabled
        if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
            $log_message = sprintf('[WP_TRAN] [%s] [%s] %s', $log_level, $log_type, $message);
            if ($context) {
                $log_message .= ' | Context: ' . (is_array($context) ? json_encode($context) : $context);
            }
            error_log($log_message);
        }
        
        try {
            $result = $wpdb->insert(
                $table,
                array(
                    'merchant_id' => $merchant_id,
                    'log_type' => $log_type,
                    'log_level' => $log_level,
                    'message' => $message,
                    'context' => $context ? maybe_serialize($context) : null,
                    'is_sensitive' => $is_sensitive ? 1 : 0,
                    'ip_address' => self::get_client_ip(),
                    'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : null
                ),
                array('%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s')
            );
            
            // Log database errors if any
            if ($result === false && !empty($wpdb->last_error)) {
                if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
                    error_log('[WP_TRAN] Database log error: ' . $wpdb->last_error);
                }
            }
            
            return $result;
        } catch (Exception $e) {
            // Log exception to WordPress debug log
            if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
                error_log('[WP_TRAN] Log exception: ' . $e->getMessage());
            }
            return false;
        }
    }
    
    /**
     * Get logs
     */
    public static function get_logs($merchant_id = null, $log_type = null, $limit = 100) {
        global $wpdb;
        $table = $wpdb->prefix . 'wptran_logs';
        
        $where = array('1=1');
        $where_values = array();
        
        if ($merchant_id) {
            $where[] = 'merchant_id = %s';
            $where_values[] = $merchant_id;
        }
        
        if ($log_type) {
            $where[] = 'log_type = %s';
            $where_values[] = $log_type;
        }
        
        $where_clause = implode(' AND ', $where);
        
        if (!empty($where_values)) {
            $query = $wpdb->prepare(
                "SELECT * FROM $table WHERE $where_clause ORDER BY created_at DESC LIMIT %d",
                array_merge($where_values, array($limit))
            );
        } else {
            $query = $wpdb->prepare(
                "SELECT * FROM $table WHERE $where_clause ORDER BY created_at DESC LIMIT %d",
                $limit
            );
        }
        
        return $wpdb->get_results($query);
    }
    
    /**
     * Store JWT token
     */
    public static function store_token($merchant_id, $customer_id, $token_type, $token, $expires_at) {
        global $wpdb;
        $table = $wpdb->prefix . 'wptran_tokens';
        
        // Ensure token is a string
        if (!is_string($token)) {
            // Log the error
            self::log(
                $merchant_id,
                'token_error',
                'error',
                'Attempted to store non-string token',
                array(
                    'token_type' => gettype($token),
                    'token_value' => is_array($token) ? json_encode($token) : (string)$token
                ),
                true
            );
            return false;
        }
        
        // Hash the token for storage (we'll use WordPress salts for encryption)
        $token_hash = wp_hash($token);
        
        // Also store encrypted version in transient for quick access
        $encrypted_token = self::encrypt_token($token);
        set_transient("wptran_token_{$merchant_id}_{$customer_id}_{$token_type}", $encrypted_token, strtotime($expires_at) - time());
        
        return $wpdb->replace(
            $table,
            array(
                'merchant_id' => $merchant_id,
                'customer_id' => $customer_id,
                'token_type' => $token_type,
                'token_hash' => $token_hash,
                'expires_at' => $expires_at
            ),
            array('%s', '%s', '%s', '%s', '%s')
        );
    }
    
    /**
     * Get stored token
     */
    public static function get_token($merchant_id, $customer_id, $token_type) {
        $transient_key = "wptran_token_{$merchant_id}_{$customer_id}_{$token_type}";
        $encrypted_token = get_transient($transient_key);
        
        if ($encrypted_token) {
            return self::decrypt_token($encrypted_token);
        }
        
        return null;
    }
    
    /**
     * Delete token
     */
    public static function delete_token($merchant_id, $customer_id, $token_type) {
        global $wpdb;
        $table = $wpdb->prefix . 'wptran_tokens';
        
        delete_transient("wptran_token_{$merchant_id}_{$customer_id}_{$token_type}");
        
        return $wpdb->delete(
            $table,
            array(
                'merchant_id' => $merchant_id,
                'customer_id' => $customer_id,
                'token_type' => $token_type
            ),
            array('%s', '%s', '%s')
        );
    }
    
    /**
     * Clean up expired tokens
     */
    public static function cleanup_expired_tokens() {
        global $wpdb;
        $table = $wpdb->prefix . 'wptran_tokens';
        
        return $wpdb->query("DELETE FROM $table WHERE expires_at < NOW()");
    }
    
    /**
     * Encrypt token using WordPress salts
     */
    private static function encrypt_token($token) {
        if (!function_exists('openssl_encrypt')) {
            return base64_encode($token); // Fallback if OpenSSL not available
        }
        
        $key = wp_salt('auth');
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('AES-256-CBC'));
        $encrypted = openssl_encrypt($token, 'AES-256-CBC', $key, 0, $iv);
        return base64_encode($encrypted . '::' . $iv);
    }
    
    /**
     * Decrypt token
     */
    private static function decrypt_token($encrypted_token) {
        if (!function_exists('openssl_decrypt')) {
            return base64_decode($encrypted_token); // Fallback
        }
        
        $key = wp_salt('auth');
        $data = base64_decode($encrypted_token);
        list($encrypted, $iv) = explode('::', $data, 2);
        return openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
    }
    
    /**
     * Get client IP address
     */
    private static function get_client_ip() {
        $ip_keys = array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR');
        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
    }
    
    /**
     * Save a customer note
     */
    public static function save_note($merchant_id, $customer_id, $note, $is_urgent = false) {
        global $wpdb;
        $table = $wpdb->prefix . 'wptran_notes';
        
        // Ensure table exists
        self::create_tables();
        
        // Ensure customer_id is a string for consistency
        $customer_id = (string)$customer_id;
        $merchant_id = (string)$merchant_id;
        
        $result = $wpdb->insert(
            $table,
            array(
                'merchant_id' => $merchant_id,
                'customer_id' => $customer_id,
                'note' => sanitize_textarea_field($note),
                'is_urgent' => $is_urgent ? 1 : 0
            ),
            array('%s', '%s', '%s', '%d')
        );
        
        // Log database errors
        if ($result === false && !empty($wpdb->last_error)) {
            if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
                error_log('[WP_TRAN] Database save_note error: ' . $wpdb->last_error);
            }
        }
        
        return $result;
    }
    
    /**
     * Get customer notes
     */
    public static function get_notes($merchant_id, $customer_id, $limit = 50) {
        global $wpdb;
        $table = $wpdb->prefix . 'wptran_notes';
        
        // Ensure table exists
        self::create_tables();
        
        // Ensure customer_id is a string for consistency
        $customer_id = (string)$customer_id;
        $merchant_id = (string)$merchant_id;
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE merchant_id = %s AND customer_id = %s ORDER BY created_at DESC LIMIT %d",
            $merchant_id,
            $customer_id,
            $limit
        ));
        
        // Log database errors
        if ($results === false && !empty($wpdb->last_error)) {
            if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
                error_log('[WP_TRAN] Database get_notes error: ' . $wpdb->last_error);
            }
            return array();
        }
        
        return $results ? $results : array();
    }
}

