<?php
/**
 * Dedicated template for root /apply/ (Transite-UX loan application).
 */

if (!defined('ABSPATH')) {
    exit;
}

$route_type = get_query_var('wptran_route');
if ($route_type !== 'apply') {
    $route_type = 'apply';
}

get_header();
?>

<div id="primary" class="content-area wptran-portal-template wptran-apply-template">
    <main id="main" class="site-main">
        <?php
        if (have_posts()) {
            while (have_posts()) {
                the_post();
            }
        }
        ?>
        <div class="wptran-page-content entry-content">
            <h1 class="wptran-page-title screen-reader-text"><?php esc_html_e('Loan application', 'wptran'); ?></h1>
            <div id="wptran-apply-root" class="wptran-apply-root"></div>
        </div>
    </main>
</div>

<?php
get_footer();
