<?php
/**
 * Session Management
 * Handles WordPress session management for authenticated users
 * Uses WordPress cookies and transients instead of PHP sessions
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_Tran_Session {
    
    /**
     * Session key prefix
     */
    const SESSION_PREFIX = 'wptran_';
    
    /**
     * Cookie name
     */
    const COOKIE_NAME = 'wptran_session';
    
    /**
     * Session expiration (1 hour)
     */
    const SESSION_EXPIRATION = 3600;
    
    /**
     * Get session ID from cookie or create new one
     */
    private static function get_session_id() {
        static $session_id = null;
        
        if ($session_id !== null) {
            return $session_id;
        }
        
        if (isset($_COOKIE[self::COOKIE_NAME])) {
            $session_id = sanitize_text_field($_COOKIE[self::COOKIE_NAME]);
        } else {
            // Generate new session ID
            $session_id = wp_generate_password(32, false);
            // Set cookie with httponly flag for security
            setcookie(self::COOKIE_NAME, $session_id, time() + self::SESSION_EXPIRATION, '/', '', is_ssl(), true);
        }
        
        return $session_id;
    }
    
    /**
     * Get transient key
     */
    private static function get_transient_key($key) {
        $session_id = self::get_session_id();
        return self::SESSION_PREFIX . $session_id . '_' . $key;
    }
    
    /**
     * Set session value
     */
    public static function set($key, $value) {
        $transient_key = self::get_transient_key($key);
        set_transient($transient_key, $value, self::SESSION_EXPIRATION);
    }
    
    /**
     * Get session value
     */
    public static function get($key, $default = null) {
        $transient_key = self::get_transient_key($key);
        $value = get_transient($transient_key);
        return $value !== false ? $value : $default;
    }
    
    /**
     * Delete session value
     */
    public static function delete($key) {
        $transient_key = self::get_transient_key($key);
        delete_transient($transient_key);
    }
    
    /**
     * Check if user is authenticated
     */
    public static function is_authenticated() {
        $token = self::get('customer_token');
        $customer_id = self::get('customer_id');
        
        if (!$token || !$customer_id) {
            return false;
        }
        
        // Verify token hasn't expired
        $expires_at = self::get('token_expires_at');
        if ($expires_at && strtotime($expires_at) < time()) {
            self::clear();
            return false;
        }
        
        return true;
    }
    
    /**
     * Set customer session
     */
    public static function set_customer_session($customer_id, $token, $expires_at = null, $customer_data = null) {
        self::set('customer_id', $customer_id);
        self::set('customer_token', $token);
        self::set('token_expires_at', $expires_at);
        
        if ($customer_data) {
            self::set('customer_data', $customer_data);
        }
        
        // Set merchant ID if available
        $merchant_id = get_option('wptran_default_merchant_id');
        if ($merchant_id) {
            self::set('merchant_id', $merchant_id);
        }
    }
    
    /**
     * Get customer ID
     */
    public static function get_customer_id() {
        return self::get('customer_id');
    }
    
    /**
     * Get customer token
     */
    public static function get_customer_token() {
        return self::get('customer_token');
    }
    
    /**
     * Get customer data
     */
    public static function get_customer_data() {
        return self::get('customer_data');
    }
    
    /**
     * Clear session
     */
    public static function clear() {
        $keys = array('customer_id', 'customer_token', 'token_expires_at', 'customer_data', 'merchant_id');
        foreach ($keys as $key) {
            self::delete($key);
        }
        
        // Clear cookie
        if (isset($_COOKIE[self::COOKIE_NAME])) {
            setcookie(self::COOKIE_NAME, '', time() - 3600, '/', '', is_ssl(), true);
        }
    }
    
    /**
     * Cleanup expired sessions
     */
    public static function cleanup_expired_sessions() {
        // WordPress doesn't have built-in session cleanup, but we can clean up transients
        // This would be called during deactivation or via cron
        global $wpdb;
        
        // Clean up expired tokens from database
        WP_Tran_Database::cleanup_expired_tokens();
    }
    
    /**
     * Get merchant ID from session
     */
    public static function get_merchant_id() {
        return self::get('merchant_id', get_option('wptran_default_merchant_id'));
    }
}

