<?php
/**
 * Dashboard Layout System
 * Handles automatic page layout with navigation and content injection
 * No shortcodes required - everything is auto-injected
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_Tran_Layout {
    
    /**
     * Get dashboard page type mapping
     */
    public static function get_page_type_mapping() {
        return array(
            'dashboard' => get_option('wptran_dashboard_page_id'),
            'account_summary' => get_option('wptran_account_summary_page_id'),
            'account_history' => get_option('wptran_account_history_page_id'),
            'payment' => get_option('wptran_payment_page_id'),
            'post_transaction' => get_option('wptran_post_transaction_page_id'),
            'applications' => get_option('wptran_applications_page_id'),
            'documents' => get_option('wptran_documents_page_id'),
            'update_profile' => get_option('wptran_update_profile_page_id'),
            'save_note' => get_option('wptran_save_note_page_id'),
            'contact_us' => get_option('wptran_contact_us_page_id'),
            'esignature' => get_option('wptran_esignature_page_id')
        );
    }
    
    /**
     * Get current page type
     */
    public static function get_current_page_type() {
        // First check if this is a virtual route
        $route_type = WP_Tran_Routes::get_current_route_type();
        if (!empty($route_type)) {
            return $route_type;
        }
        
        // Fallback: check for actual pages (for backward compatibility)
        $current_page_id = get_queried_object_id();
        if (!$current_page_id) {
            return null;
        }
        
        $mapping = self::get_page_type_mapping();
        
        // Also try to get by slug as fallback
        global $post;
        $current_slug = '';
        if ($post && isset($post->post_name)) {
            $current_slug = $post->post_name;
        }
        
        // Expected slugs for each page type
        $slug_mapping = array(
            'dashboard' => 'portal',
            'account_summary' => 'my-account',
            'account_history' => 'account-history',
            'payment' => 'make-payment',
            'post_transaction' => 'request-draw',
            'applications' => 'my-applications',
            'documents' => 'documents',
            'update_profile' => 'my-profile',
            'save_note' => 'notes',
            'contact_us' => 'contact-support',
            'esignature' => 'e-signature',
            'processing' => 'processing',
            'application_error' => 'application-error',
            'application_denied' => 'application-denied'
        );
        
        foreach ($mapping as $type => $page_id) {
            // First try by page ID
            if ($page_id && intval($page_id) === intval($current_page_id)) {
                return $type;
            }
            
            // Fallback: try by slug
            if (!empty($current_slug) && isset($slug_mapping[$type]) && $current_slug === $slug_mapping[$type]) {
                return $type;
            }
        }
        
        return null;
    }
    
    /**
     * Check if current page is a dashboard page
     */
    public static function is_dashboard_page() {
        // Check if this is a portal route
        if (WP_Tran_Routes::is_portal_route()) {
            return true;
        }
        
        // Fallback: check page type
        return self::get_current_page_type() !== null;
    }
    
    /**
     * Render navigation HTML
     */
    public static function render_navigation() {
        if (!WP_Tran_Session::is_authenticated()) {
            return '';
        }
        
        $position = get_option('wptran_navigation_position', 'top');
        $show_logout = get_option('wptran_navigation_show_logout', '1') === '1';
        
        // Get all routes
        $routes = WP_Tran_Routes::get_routes();
        
        // Build navigation items from routes
        $route_labels = array(
            'dashboard' => __('Dashboard', 'wptran'),
            'account_summary' => __('My Account', 'wptran'),
            'payment' => __('Make Payment', 'wptran'),
            'post_transaction' => __('Request Draw', 'wptran'),
            'applications' => __('My Applications', 'wptran'),
            'documents' => __('Documents', 'wptran'),
            'update_profile' => __('My Profile', 'wptran'),
            'save_note' => __('Notes', 'wptran'),
            'contact_us' => __('Contact Support', 'wptran'),
            'esignature' => __('E-Signature', 'wptran')
        );
        
        $dashboard_pages = array();
        foreach ($routes as $route_type => $route_config) {
            $dashboard_pages[$route_type] = array(
                'url' => WP_Tran_Routes::get_route_url($route_type),
                'label' => isset($route_labels[$route_type]) ? $route_labels[$route_type] : $route_config['title']
            );
        }
        
        $current_page_type = self::get_current_page_type();
        
        ob_start();
        ?>
        <nav class="wptran-navigation wptran-navigation-<?php echo esc_attr($position); ?>">
            <!-- Mobile Dropdown Selector -->
            <div class="wptran-nav-mobile-selector">
                <select class="wptran-nav-mobile-dropdown">
                    <option value=""><?php _e('Select a page...', 'wptran'); ?></option>
                    <?php foreach ($dashboard_pages as $route_type => $page) : 
                        $is_active = ($current_page_type === $route_type);
                        $selected = $is_active ? 'selected' : '';
                    ?>
                        <option value="<?php echo esc_url($page['url']); ?>" <?php echo $selected; ?>>
                            <?php echo esc_html($page['label']); ?>
                        </option>
                    <?php endforeach; ?>
                    
                    <?php if ($show_logout) : ?>
                        <option value="logout" class="wptran-logout-option"><?php _e('Logout', 'wptran'); ?></option>
                    <?php endif; ?>
                </select>
            </div>
            
            <!-- Desktop Navigation Menu -->
            <ul class="wptran-nav-menu">
                <?php foreach ($dashboard_pages as $route_type => $page) : 
                    $is_active = ($current_page_type === $route_type);
                ?>
                    <li class="wptran-nav-item <?php echo $is_active ? 'wptran-active' : ''; ?>">
                        <a href="<?php echo esc_url($page['url']); ?>" class="wptran-nav-link">
                            <?php echo esc_html($page['label']); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
                
                <?php if ($show_logout) : ?>
                    <li class="wptran-nav-item wptran-nav-logout">
                        <a href="#" class="wptran-nav-link wptran-logout-btn">
                            <?php _e('Logout', 'wptran'); ?>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render content HTML based on page type
     */
    public static function render_content($page_type) {
        if (empty($page_type)) {
            return '<p class="wptran-error">Page type not detected.</p>';
        }
        
        // Get the frontend instance from global
        global $wp_tran_frontend_instance;
        
        // Map page types to content render methods
        $content_methods = array(
            'dashboard' => 'render_dashboard_content',
            'account_summary' => 'render_account_summary_content',
            'account_history' => 'render_account_summary_content', // Redirects to account_summary (account history removed)
            'payment' => 'render_payment_content',
            'post_transaction' => 'render_post_transaction_content',
            'applications' => 'render_applications_content',
            'documents' => 'render_documents_content',
            'update_profile' => 'render_update_profile_content',
            'save_note' => 'render_save_note_content',
            'contact_us' => 'render_contact_us_content',
            'esignature' => 'render_esignature_content',
            'processing' => 'render_processing_content',
            'application_error' => 'render_application_error_content',
            'application_denied' => 'render_application_denied_content',
            'create_password' => 'render_create_password_content',
            'reset_password' => 'render_reset_password_content',
            'validate_token' => 'render_validate_token_content'
        );
        
        if (!isset($content_methods[$page_type])) {
            return '<p class="wptran-error">Unknown page type: ' . esc_html($page_type) . '</p>';
        }
        
        $method_name = $content_methods[$page_type];
        
        // Try to get existing instance first
        if (isset($wp_tran_frontend_instance) && is_object($wp_tran_frontend_instance)) {
            if (method_exists($wp_tran_frontend_instance, $method_name)) {
                $content = call_user_func(array($wp_tran_frontend_instance, $method_name));
                return $content ? $content : '<p class="wptran-error">Content render method returned empty for ' . esc_html($page_type) . '</p>';
            }
        }
        
        // If instance doesn't exist yet, create it (this will register hooks, but that's okay)
        // The hooks are idempotent - registering them multiple times is safe in WordPress
        if (!isset($wp_tran_frontend_instance) || !is_object($wp_tran_frontend_instance)) {
            $wp_tran_frontend_instance = new WP_Tran_Frontend();
        }
        
        if (method_exists($wp_tran_frontend_instance, $method_name)) {
            $content = call_user_func(array($wp_tran_frontend_instance, $method_name));
            return $content ? $content : '<p class="wptran-error">Content render method returned empty for ' . esc_html($page_type) . '</p>';
        }
        
        return '<p class="wptran-error">Render method not found: ' . esc_html($method_name) . '</p>';
    }
    
    /**
     * Apply dashboard layout to content
     */
    public static function apply_layout($content) {
        // Check if this is a portal route or dashboard page
        if (!self::is_dashboard_page()) {
            return $content;
        }
        
        // Check if auto-navigation is enabled
        if (get_option('wptran_auto_navigation', '1') !== '1') {
            return $content;
        }
        
        // Get current page type
        $page_type = self::get_current_page_type();
        
        // If page type not detected but we're here, something is wrong
        if (empty($page_type)) {
            // Log error but still return content
            if (defined('WP_DEBUG') && WP_DEBUG) {
                $current_page_id = get_queried_object_id();
                error_log('[WP_TRAN] Page type not detected for page ID: ' . $current_page_id);
            }
            return $content;
        }
        
        // If content is just our placeholder, replace it completely
        if (trim($content) === '<!-- wptran-virtual-route -->' || empty(trim($content))) {
            $content = '';
        }
        
        // Processing, e-signature, and error pages are public - no navigation, no auth check
        if (in_array($page_type, array('processing', 'esignature', 'application_error', 'application_denied'))) {
            $page_content = self::render_content($page_type);
            return $page_content;
        }
        
        // For dashboard page, always render (even if not authenticated - it will show login form)
        // For other pages, check authentication
        $is_authenticated = WP_Tran_Session::is_authenticated();
        if ($page_type !== 'dashboard' && !$is_authenticated) {
            return $content;
        }
        
        $position = get_option('wptran_navigation_position', 'top');
        
        // Render navigation (only show if authenticated)
        $navigation = '';
        if ($is_authenticated) {
            $navigation = self::render_navigation();
            if (empty($navigation)) {
                $navigation = '<p class="wptran-error">Navigation could not be loaded.</p>';
            }
        }
        
        // Render page-specific content
        $page_content = self::render_content($page_type);
        
        // Ensure we have content
        if (empty($page_content)) {
            $page_content = '<p class="wptran-error">Failed to load page content. Page type: ' . esc_html($page_type) . '</p>';
        }
        
        // Build layout based on position
        // Note: Page title is handled by theme - we don't add it here to avoid duplicates
        // The theme's page title will be moved into content area by JavaScript if needed
        
        // If not authenticated (dashboard login page), just return the content (login form)
        if (!$is_authenticated) {
            return $page_content;
        }
        
        // Get page title for display
        $page_title = '';
        if ($is_authenticated) {
            // Get title from route or WordPress
            $route_type = WP_Tran_Routes::get_current_route_type();
            if ($route_type) {
                $routes = WP_Tran_Routes::get_routes();
                if (isset($routes[$route_type]['title'])) {
                    $page_title = $routes[$route_type]['title'];
                }
            }
            
            // Fallback to WordPress title
            if (empty($page_title)) {
                $page_title = get_the_title();
            }
            
            // Create H1 element
            if (!empty($page_title)) {
                $page_title = '<h1 class="wptran-page-title" style="text-align: left; margin: 0 0 20px 0; width: 100%;">' . esc_html($page_title) . '</h1>';
            }
        }
        
        // If authenticated, show with navigation
        if ($position === 'left') {
            // Left navigation: wrap everything in flex container
            // H1 goes at the top of the content area
            return '<div class="wptran-page-wrapper">' . $navigation . '<div class="wptran-page-content">' . $page_title . $page_content . '</div></div>';
        } else {
            // Top navigation: navigation above content, title above content
            return $navigation . $page_title . $page_content;
        }
    }
}

