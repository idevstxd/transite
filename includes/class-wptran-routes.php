<?php
/**
 * Virtual Routes Handler
 * Creates virtual pages using WordPress rewrite rules
 * No database pages needed - everything is code-based
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_Tran_Routes {
    
    /**
     * Route slug prefix
     */
    private static $route_prefix = 'portal';
    
    /**
     * Route definitions
     */
    private static $routes = array(
        'dashboard' => array(
            'slug' => '', // Empty slug for base route
            'title' => 'Customer Portal',
            'requires_auth' => false // Shows login if not authenticated
        ),
        'account_summary' => array(
            'slug' => 'my-account',
            'title' => 'My Account',
            'requires_auth' => true
        ),
        'payment' => array(
            'slug' => 'make-payment',
            'title' => 'Make Payment',
            'requires_auth' => true
        ),
        'post_transaction' => array(
            'slug' => 'request-draw',
            'title' => 'Request Draw',
            'requires_auth' => true
        ),
        'applications' => array(
            'slug' => 'my-applications',
            'title' => 'My Applications',
            'requires_auth' => true
        ),
        'documents' => array(
            'slug' => 'documents',
            'title' => 'Documents',
            'requires_auth' => true
        ),
        'update_profile' => array(
            'slug' => 'my-profile',
            'title' => 'My Profile',
            'requires_auth' => true
        ),
        'contact_us' => array(
            'slug' => 'contact-support',
            'title' => 'Contact Support',
            'requires_auth' => true
        ),
        'esignature' => array(
            'slug' => 'e-signature',
            'title' => 'E-Signature',
            'requires_auth' => false // Public - users sign before creating account
        ),
        'processing' => array(
            'slug' => 'processing',
            'title' => 'Processing Application',
            'requires_auth' => false // Public - processing happens before login
        ),
        'document_loader' => array(
            'slug' => 'document-loader',
            'title' => 'Adjust Loan Amount',
            'requires_auth' => false // Public - happens before login
        ),
        'application_error' => array(
            'slug' => 'application-error',
            'title' => 'Application Error',
            'requires_auth' => false // Public - error page
        ),
        'application_denied' => array(
            'slug' => 'application-denied',
            'title' => 'Application Denied',
            'requires_auth' => false // Public - denial page
        ),
        'create_password' => array(
            'slug' => 'create-password',
            'title' => 'Create Password',
            'requires_auth' => false // Public - account creation
        ),
        'reset_password' => array(
            'slug' => 'reset-password',
            'title' => 'Reset Password',
            'requires_auth' => false // Public - password reset
        ),
        'validate_token' => array(
            'slug' => 'validate-token',
            'title' => 'Validate Token',
            'requires_auth' => false // Public - token validation
        ),
        'loan_details' => array(
            'slug' => 'loan-details',
            'title' => 'Loan Details',
            'requires_auth' => true
        ),
        'apply' => array(
            'slug' => 'apply',
            'title' => 'Apply',
            'requires_auth' => false,
            'rewrite' => 'root'
        )
    );
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'add_rewrite_rules'));
        add_filter('query_vars', array($this, 'add_query_vars'));
        add_action('template_redirect', array($this, 'handle_route'));
        add_action('template_redirect', array('WP_Tran_Layout', 'maybe_redirect_without_test_param'), 20);
        add_action('wp', array($this, 'set_route_title'));
        
        // Use custom template for portal routes (priority 99 to run after theme checks)
        add_filter('template_include', array($this, 'use_portal_template'), 99);
        
        // Flush rewrite rules if needed (check on admin init to avoid performance issues)
        if (is_admin()) {
            add_action('admin_init', array($this, 'maybe_flush_rewrite_rules'));
        }
    }
    
    /**
     * Use custom template for portal routes
     */
    public function use_portal_template($template) {
        $route_type = get_query_var('wptran_route');
        
        if (!empty($route_type) && isset(self::$routes[$route_type])) {
            if ($route_type === 'apply') {
                $apply_template = WPTRAN_PLUGIN_DIR . 'templates/page-apply.php';
                if (file_exists($apply_template)) {
                    return $apply_template;
                }
            }
            $portal_template = WPTRAN_PLUGIN_DIR . 'templates/page-portal.php';
            if (file_exists($portal_template)) {
                return $portal_template;
            }
        }
        
        return $template;
    }
    
    /**
     * Check if rewrite rules need to be flushed
     */
    public function maybe_flush_rewrite_rules() {
        // Check if we need to flush rules
        $should_flush = get_option('wptran_flush_rules_on_load', false);
        if ($should_flush) {
            delete_option('wptran_flush_rules_on_load');
            self::flush_rewrite_rules();
        }
    }
    
    /**
     * Add rewrite rules for all routes
     */
    public function add_rewrite_rules() {
        $prefix = self::$route_prefix;
        
        foreach (self::$routes as $route_type => $route_config) {
            $slug = $route_config['slug'];

            if (!empty($route_config['rewrite']) && $route_config['rewrite'] === 'root') {
                add_rewrite_rule(
                    '^' . preg_quote($slug, '/') . '/?$',
                    'index.php?wptran_route=' . $route_type,
                    'top'
                );
                continue;
            }

            // Skip empty slugs (dashboard is handled by base route below)
            if (empty($slug)) {
                continue;
            }

            add_rewrite_rule(
                "^$prefix/$slug/?$",
                "index.php?wptran_route=$route_type",
                'top'
            );
        }
        
        // Add base portal route (for dashboard)
        add_rewrite_rule(
            "^$prefix/?$",
            "index.php?wptran_route=dashboard",
            'top'
        );
    }
    
    /**
     * Add query vars
     */
    public function add_query_vars($vars) {
        $vars[] = 'wptran_route';
        return $vars;
    }
    
    /**
     * Handle route request
     */
    public function handle_route() {
        $route_type = get_query_var('wptran_route');
        
        if (empty($route_type) || !isset(self::$routes[$route_type])) {
            return;
        }
        
        $route_config = self::$routes[$route_type];
        
        // Check authentication if required
        if ($route_config['requires_auth'] && !WP_Tran_Session::is_authenticated()) {
            // Redirect to dashboard (which will show login)
            wp_redirect(home_url('/portal/'));
            exit;
        }
        
        // Set up the page
        global $wp_query, $wp;
        
        // Mark as 200 OK
        status_header(200);
        
        // Set query vars to make WordPress think this is a page
        $wp_query->is_page = true;
        $wp_query->is_singular = true;
        $wp_query->is_404 = false;
        $wp_query->is_home = false;
        
        // Create a fake post object for the theme
        // Use a negative ID to avoid conflicts with real posts
        $virtual_post_id = -1000 - array_search($route_type, array_keys(self::$routes));
        
        // Use array format that can be converted to WP_Post
        $post_data = array(
            'ID' => $virtual_post_id,
            'post_author' => 0,
            'post_date' => current_time('mysql'),
            'post_date_gmt' => current_time('mysql', 1),
            'post_content' => '<!-- wptran-virtual-route -->', // Placeholder - content will be injected via filter
            'post_title' => $route_config['title'],
            'post_excerpt' => '',
            'post_status' => 'publish',
            'comment_status' => 'closed',
            'ping_status' => 'closed',
            'post_password' => '',
            'post_name' => $route_config['slug'],
            'to_ping' => '',
            'pinged' => '',
            'post_modified' => current_time('mysql'),
            'post_modified_gmt' => current_time('mysql', 1),
            'post_content_filtered' => '',
            'post_parent' => 0,
            'guid' => (!empty($route_config['rewrite']) && $route_config['rewrite'] === 'root')
                ? trailingslashit(home_url('/' . $route_config['slug']))
                : home_url('/portal/' . $route_config['slug'] . '/'),
            'menu_order' => 0,
            'post_type' => 'page',
            'post_mime_type' => '',
            'comment_count' => 0,
            'filter' => 'raw'
        );
        
        // Convert to WP_Post object for better compatibility
        $post = new WP_Post((object) $post_data);
        
        // Set as queried object
        $wp_query->queried_object = $post;
        $wp_query->queried_object_id = $virtual_post_id;
        $wp_query->post = $post;
        $wp_query->posts = array($post);
        $wp_query->post_count = 1;
        $wp_query->found_posts = 1;
        $wp_query->max_num_pages = 1;
        
        // Set global $post
        $GLOBALS['post'] = $post;
        setup_postdata($post);
        
        // Store route type for later use
        $wp_query->wptran_route_type = $route_type;
        
        // Prevent shortlink errors by filtering shortlink functions
        // WordPress tries to generate shortlinks for pages, but our virtual post causes errors
        add_filter('get_shortlink', function($shortlink, $id, $context, $allow_slugs) use ($post) {
            // If this is our virtual post, return empty to prevent errors
            if ($id == $post->ID || ($id == 0 && isset($GLOBALS['post']) && isset($GLOBALS['post']->ID) && $GLOBALS['post']->ID == $post->ID)) {
                return '';
            }
            return $shortlink;
        }, 10, 4);
        
        // Also filter pre_get_shortlink to prevent errors
        add_filter('pre_get_shortlink', function($shortlink, $id, $context, $allow_slugs) use ($post) {
            // If this is our virtual post, return empty to prevent errors
            if ($id == $post->ID || ($id == 0 && isset($GLOBALS['post']) && isset($GLOBALS['post']->ID) && $GLOBALS['post']->ID == $post->ID)) {
                return '';
            }
            return $shortlink;
        }, 10, 4);
        
        // Add body class to help theme identify portal pages
        add_filter('body_class', function($classes) use ($route_type) {
            $classes[] = 'wptran-portal-route';
            // Add specific page type classes
            if ($route_type === 'documents') {
                $classes[] = 'wptran-documents-page';
            } elseif ($route_type === 'esignature') {
                $classes[] = 'wptran-esignature-page';
            } elseif ($route_type === 'apply') {
                $classes[] = 'wptran-apply-page';
            }
            return $classes;
        });
        
        // Ensure content filter runs - add a small delay to ensure DOM is ready
        add_action('wp_footer', function() {
            echo '<script>
            if (typeof jQuery !== "undefined") {
                jQuery(document).ready(function($) {
                    // Ensure content area exists
                    var $content = $(".entry-content, .post-content, .content, article .content, .fl-content-full");
                    if ($content.length === 0) {
                        console.warn("[WP_TRAN] Content area not found - theme may need adjustment");
                    }
                });
            }
            </script>';
        }, 999);
    }
    
    /**
     * Set page title
     */
    public function set_route_title() {
        $route_type = get_query_var('wptran_route');
        
        if (empty($route_type) || !isset(self::$routes[$route_type])) {
            return;
        }
        
        $route_config = self::$routes[$route_type];
        
        // Filter document title
        add_filter('document_title_parts', function($title) use ($route_config) {
            $title['title'] = $route_config['title'];
            return $title;
        });
        
        // Filter page title - check both post ID and global post
        add_filter('the_title', function($title, $post_id) use ($route_config) {
            global $post;
            // Check if this is our virtual post by checking post_name
            if (isset($post) && isset($post->post_name) && 
                $post->post_name === $route_config['slug'] &&
                ($post_id == $post->ID || $post_id == 0 || $post_id < 0)) {
                return $route_config['title'];
            }
            return $title;
        }, 10, 2);
    }
    
    /**
     * Get route URL
     * 
     * @param string $route_type The route type (e.g., 'esignature', 'dashboard')
     * @param array $query_args Optional query parameters to append to the URL
     * @return string The full URL to the route
     */
    public static function get_route_url($route_type, $query_args = array()) {
        if (!isset(self::$routes[$route_type])) {
            return home_url('/');
        }
        
        $prefix = self::$route_prefix;
        $slug = self::$routes[$route_type]['slug'];
        $rc = self::$routes[$route_type];

        if (!empty($rc['rewrite']) && $rc['rewrite'] === 'root' && !empty($slug)) {
            $url = trailingslashit(home_url('/' . $slug));
        } elseif (empty($slug)) {
            $url = home_url("/$prefix/");
        } else {
            $url = home_url("/$prefix/$slug/");
        }
        
        // Add query parameters if provided
        if (!empty($query_args) && is_array($query_args)) {
            $url = add_query_arg($query_args, $url);
        }
        
        return $url;
    }
    
    /**
     * Get all routes
     */
    public static function get_routes() {
        return self::$routes;
    }
    
    /**
     * Get route type from current request
     */
    public static function get_current_route_type() {
        return get_query_var('wptran_route');
    }
    
    /**
     * Check if current request is a portal route
     */
    public static function is_portal_route() {
        return !empty(get_query_var('wptran_route'));
    }
    
    /**
     * Flush rewrite rules (call after activation or route changes)
     */
    public static function flush_rewrite_rules() {
        $instance = new self();
        $instance->add_rewrite_rules();
        flush_rewrite_rules();
    }
    
    /**
     * Helper function for other plugins to get e-signature URL
     * 
     * @param array $args Optional parameters:
     *   - 'applNo' (int): Application number
     *   - 'document_id' (int): Specific document ID to sign
     *   - 'return_url' (string): URL to redirect after signing
     *   - 'payment_method_id' (int): Payment method ID if applicable
     * @return string URL to e-signature page
     */
    public static function get_esignature_url($args = array()) {
        $query_args = array();
        
        if (!empty($args['applNo'])) {
            $query_args['applNo'] = intval($args['applNo']);
        }
        
        if (!empty($args['document_id'])) {
            $query_args['document_id'] = intval($args['document_id']);
        }
        
        if (!empty($args['return_url'])) {
            $query_args['return_url'] = esc_url_raw($args['return_url']);
        }
        
        if (!empty($args['payment_method_id'])) {
            $query_args['payment_method_id'] = intval($args['payment_method_id']);
        }
        
        return self::get_route_url('esignature', $query_args);
    }
}

