<?php
/**
 * Template Name: Portal Page
 * 
 * Custom template for Transite portal pages
 * Provides full control over layout without theme interference
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get current route type
$route_type = get_query_var('wptran_route');
if (empty($route_type)) {
    $route_type = 'dashboard';
}

// Get route config
$routes = WP_Tran_Routes::get_routes();
$route_config = isset($routes[$route_type]) ? $routes[$route_type] : $routes['dashboard'];

// Check authentication if required
$is_authenticated = WP_Tran_Session::is_authenticated();
if ($route_config['requires_auth'] && !$is_authenticated) {
    wp_redirect(home_url('/portal/'));
    exit;
}

// Get navigation position (default to 'left' - can be changed in code if needed)
$nav_position = get_option('wptran_navigation_position', 'left');
$auto_nav = get_option('wptran_auto_navigation', '1') === '1';

// Get page content - render directly without layout wrapper (we handle layout in template)
$page_content = WP_Tran_Layout::render_content($route_type);

// Get page title
$page_title = $route_config['title'];

// Get theme header
get_header();
?>

<div id="primary" class="content-area wptran-portal-template">
    <main id="main" class="site-main">
        
        <?php if ($auto_nav && $is_authenticated && $nav_position === 'left') : ?>
            <!-- Left Navigation Layout -->
            <div class="wptran-page-wrapper">
                <?php echo WP_Tran_Layout::render_navigation(); ?>
                <div class="wptran-page-content entry-content">
                    <h1 class="wptran-page-title"><?php echo esc_html($page_title); ?></h1>
                    <?php echo $page_content; ?>
                </div>
            </div>
        <?php elseif ($auto_nav && $is_authenticated && $nav_position === 'top') : ?>
            <!-- Top Navigation Layout -->
            <?php echo WP_Tran_Layout::render_navigation(); ?>
            <div class="wptran-page-content entry-content">
                <h1 class="wptran-page-title"><?php echo esc_html($page_title); ?></h1>
                <?php echo $page_content; ?>
            </div>
        <?php else : ?>
            <!-- No Navigation (login page or auto-nav disabled) -->
            <div class="wptran-page-content entry-content wptran-login-page">
                <h1 class="wptran-page-title wptran-login-title"><?php echo esc_html($page_title); ?></h1>
                <?php echo $page_content; ?>
            </div>
        <?php endif; ?>
        
    </main>
</div>

<?php
get_footer();

