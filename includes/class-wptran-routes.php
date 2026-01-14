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
            'slug' => 'portal',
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
        'save_note' => array(
            'slug' => 'notes',
            'title' => 'Notes',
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
            'requires_auth' => true
        )
    );
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'add_rewrite_rules'));
        add_filter('query_vars', array($this, 'add_query_vars'));
        add_action('template_redirect', array($this, 'handle_route'));
        add_action('wp', array($this, 'set_route_title'));
    }
    
    /**
     * Add rewrite rules for all routes
     */
    public function add_rewrite_rules() {
        $prefix = self::$route_prefix;
        
        foreach (self::$routes as $route_type => $route_config) {
            $slug = $route_config['slug'];
            add_rewrite_rule(
                "^$prefix/$slug/?$",
                "index.php?wptran_route=$route_type",
                'top'
            );
        }
        
        // Also add base portal route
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
            'guid' => home_url('/portal/' . $route_config['slug'] . '/'),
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
        
        // Add body class to help theme identify portal pages
        add_filter('body_class', function($classes) {
            $classes[] = 'wptran-portal-route';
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
     */
    public static function get_route_url($route_type) {
        if (!isset(self::$routes[$route_type])) {
            return home_url('/');
        }
        
        $prefix = self::$route_prefix;
        $slug = self::$routes[$route_type]['slug'];
        
        return home_url("/$prefix/$slug/");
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
}

