<?php
/**
 * Authentication Handler
 * Manages access control and authentication checks
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_Tran_Auth {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('template_redirect', array($this, 'check_protected_pages'));
        add_filter('wp_nav_menu_items', array($this, 'add_auth_menu_items'), 10, 2);
    }
    
    /**
     * Check if current page requires authentication
     */
    public function check_protected_pages() {
        // First check if this is a portal route
        $route_type = WP_Tran_Routes::get_current_route_type();
        if (!empty($route_type)) {
            $routes = WP_Tran_Routes::get_routes();
            if (isset($routes[$route_type]) && $routes[$route_type]['requires_auth']) {
                if (!WP_Tran_Session::is_authenticated()) {
                    // Redirect to dashboard (which will show login)
                    wp_redirect(WP_Tran_Routes::get_route_url('dashboard'));
                    exit;
                }
            }
            return; // Route handled, no need to check page IDs
        }
        
        // Fallback: Check actual pages (for backward compatibility)
        $protected_pages = get_option('wptran_protected_pages', array());
        
        if (empty($protected_pages)) {
            return;
        }
        
        $current_page_id = get_queried_object_id();
        
        // Check if current page is protected
        if (in_array($current_page_id, $protected_pages)) {
            if (!WP_Tran_Session::is_authenticated()) {
                // Redirect to dashboard (which will show login)
                wp_redirect(WP_Tran_Routes::get_route_url('dashboard'));
                exit;
            }
        }
    }
    
    /**
     * Add authentication menu items
     */
    public function add_auth_menu_items($items, $args) {
        if (!isset($args->theme_location) || $args->theme_location !== 'primary') {
            return $items;
        }
        
        if (WP_Tran_Session::is_authenticated()) {
            $customer_data = WP_Tran_Session::get_customer_data();
            $customer_name = isset($customer_data['name']) ? $customer_data['name'] : __('Customer', 'wptran');
            
            $items .= '<li class="wptran-customer-menu"><a href="#">' . esc_html($customer_name) . '</a>';
            $items .= '<ul class="sub-menu">';
            $items .= '<li><a href="#" class="wptran-view-profile">' . __('View Profile', 'wptran') . '</a></li>';
            $items .= '<li><a href="#" class="wptran-logout">' . __('Logout', 'wptran') . '</a></li>';
            $items .= '</ul></li>';
        } else {
            $login_page_id = get_option('wptran_login_page_id');
            if ($login_page_id) {
                $login_url = get_permalink($login_page_id);
                $items .= '<li><a href="' . esc_url($login_url) . '">' . __('Login', 'wptran') . '</a></li>';
            }
        }
        
        return $items;
    }
    
    /**
     * Verify user has valid session
     */
    public static function verify_session() {
        if (!WP_Tran_Session::is_authenticated()) {
            return array(
                'success' => false,
                'error' => __('Session expired. Please login again.', 'wptran')
            );
        }
        
        return array('success' => true);
    }
    
    /**
     * Require authentication (for use in shortcodes/templates)
     */
    public static function require_auth() {
        if (!WP_Tran_Session::is_authenticated()) {
            // Redirect to dashboard (which will show login)
            wp_redirect(WP_Tran_Routes::get_route_url('dashboard'));
            exit;
        }
        
        return true;
    }
}

