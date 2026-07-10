<?php
/**
 * Admin Interface
 * Handles WordPress admin settings and configuration
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_Tran_Admin {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __('Transite Settings', 'wptran'),
            __('Transite', 'wptran'),
            'manage_options',
            'wptran-settings',
            array($this, 'settings_page'),
            'dashicons-admin-network',
            30
        );
        
        add_submenu_page(
            'wptran-settings',
            __('Settings', 'wptran'),
            __('Settings', 'wptran'),
            'manage_options',
            'wptran-settings',
            array($this, 'settings_page')
        );
        
        add_submenu_page(
            'wptran-settings',
            __('Logs', 'wptran'),
            __('Logs', 'wptran'),
            'manage_options',
            'wptran-logs',
            array($this, 'logs_page')
        );
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        // API Settings
        register_setting('wptran_settings', 'wptran_api_base_url');
        register_setting('wptran_settings', 'wptran_default_merchant_id');
        register_setting('wptran_settings', 'wptran_process_application_mkt_codes');
        register_setting('wptran_settings', 'wptran_process_application_pd_loan_rcvd_from');
        register_setting('wptran_settings', 'wptran_initial_auth_token');
        
        // Portal Settings
        register_setting('wptran_settings', 'wptran_navigation_show_logout');
        register_setting('wptran_settings', 'wptran_auto_navigation');
        register_setting('wptran_settings', 'wptran_portal_max_width');
        register_setting('wptran_settings', 'wptran_test_mode');
        
        // Contact Information
        register_setting('wptran_settings', 'wptran_contact_phone');
        register_setting('wptran_settings', 'wptran_contact_email');
        register_setting('wptran_settings', 'wptran_contact_address');
        
        // Application Form
        register_setting('wptran_settings', 'wptran_application_form_id');
    }
    
    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'wptran') === false) {
            return;
        }
        
        wp_enqueue_script(
            'wptran-admin',
            WPTRAN_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            WPTRAN_VERSION,
            true
        );
        
        wp_enqueue_style(
            'wptran-admin',
            WPTRAN_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            WPTRAN_VERSION
        );
        
        wp_localize_script('wptran-admin', 'wptranAdmin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wptran_admin_nonce')
        ));
    }
    
    /**
     * Settings page
     */
    public function settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // Handle flush rewrite rules
        if (isset($_POST['wptran_flush_permalinks']) && check_admin_referer('wptran_save_settings')) {
            WP_Tran_Routes::flush_rewrite_rules();
            add_settings_error('wptran_settings', 'permalinks_flushed', __('Permalinks flushed successfully!', 'wptran'), 'success');
        }
        
        // Handle form submission
        if (isset($_POST['wptran_save_settings']) && check_admin_referer('wptran_save_settings')) {
            // API Settings (only update when API tab was submitted - fields not present on other tabs)
            if (isset($_POST['wptran_api_base_url'])) {
                update_option('wptran_api_base_url', sanitize_text_field($_POST['wptran_api_base_url']));
            }
            if (isset($_POST['wptran_default_merchant_id'])) {
                update_option('wptran_default_merchant_id', sanitize_text_field($_POST['wptran_default_merchant_id']));
            }
            if (isset($_POST['wptran_initial_auth_token'])) {
                update_option('wptran_initial_auth_token', sanitize_text_field($_POST['wptran_initial_auth_token']));
            }
            if (isset($_POST['wptran_process_application_mkt_codes'])) {
                update_option('wptran_process_application_mkt_codes', sanitize_text_field($_POST['wptran_process_application_mkt_codes']));
            }
            if (isset($_POST['wptran_process_application_pd_loan_rcvd_from'])) {
                update_option('wptran_process_application_pd_loan_rcvd_from', sanitize_text_field($_POST['wptran_process_application_pd_loan_rcvd_from']));
            }
            
            // Portal Settings (only update when Portal tab was submitted)
            if (isset($_POST['wptran_portal_settings']) || isset($_POST['wptran_portal_max_width'])) {
                update_option('wptran_navigation_show_logout', isset($_POST['wptran_navigation_show_logout']) ? '1' : '0');
                update_option('wptran_auto_navigation', isset($_POST['wptran_auto_navigation']) ? '1' : '0');
                if (isset($_POST['wptran_portal_max_width'])) {
                    update_option('wptran_portal_max_width', sanitize_text_field($_POST['wptran_portal_max_width']));
                }
                update_option('wptran_test_mode', isset($_POST['wptran_test_mode']) ? '1' : '0');
            }
            
            // Contact Information
            if (isset($_POST['wptran_contact_phone'])) {
                update_option('wptran_contact_phone', sanitize_text_field($_POST['wptran_contact_phone']));
            }
            if (isset($_POST['wptran_contact_email'])) {
                update_option('wptran_contact_email', sanitize_email($_POST['wptran_contact_email']));
            }
            if (isset($_POST['wptran_contact_address'])) {
                update_option('wptran_contact_address', sanitize_textarea_field($_POST['wptran_contact_address']));
            }
            
            // Application Form
            if (isset($_POST['wptran_application_form_id'])) {
                update_option('wptran_application_form_id', intval($_POST['wptran_application_form_id']));
                update_option('wptran_use_legacy_gravity_apply', isset($_POST['wptran_use_legacy_gravity_apply']) ? '1' : '0');
            }
            
            echo '<div class="notice notice-success"><p>' . __('Settings saved.', 'wptran') . '</p></div>';
        }
        
        // Display settings errors
        settings_errors('wptran_settings');
        
        // Get current tab
        $current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'api';
        
        ?>
        <div class="wrap">
            <h1><?php _e('Transite Settings', 'wptran'); ?></h1>
            
            <nav class="nav-tab-wrapper">
                <a href="?page=wptran-settings&tab=api" class="nav-tab <?php echo $current_tab === 'api' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('API Settings', 'wptran'); ?>
                </a>
                <a href="?page=wptran-settings&tab=portal" class="nav-tab <?php echo $current_tab === 'portal' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('Portal Settings', 'wptran'); ?>
                </a>
                <a href="?page=wptran-settings&tab=contact" class="nav-tab <?php echo $current_tab === 'contact' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('Contact Information', 'wptran'); ?>
                </a>
                <a href="?page=wptran-settings&tab=application" class="nav-tab <?php echo $current_tab === 'application' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('Application Form', 'wptran'); ?>
                </a>
            </nav>
            
            <form method="post" action="">
                <?php wp_nonce_field('wptran_save_settings'); ?>
                
                <?php if ($current_tab === 'api') : ?>
                    <h2><?php _e('API Settings', 'wptran'); ?></h2>
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="wptran_api_base_url"><?php _e('API Base URL', 'wptran'); ?></label>
                            </th>
                            <td>
                                <input type="url" id="wptran_api_base_url" name="wptran_api_base_url" 
                                       value="<?php echo esc_attr(get_option('wptran_api_base_url', WPTRAN_API_BASE_URL)); ?>" 
                                       class="regular-text" required>
                                <p class="description"><?php _e('Base URL for the Dev Platform API.', 'wptran'); ?></p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="wptran_default_merchant_id"><?php _e('Default Merchant ID', 'wptran'); ?></label>
                            </th>
                            <td>
                                <input type="text" id="wptran_default_merchant_id" name="wptran_default_merchant_id" 
                                       value="<?php echo esc_attr(get_option('wptran_default_merchant_id', '')); ?>" 
                                       class="regular-text" required>
                                <p class="description"><?php _e('Default merchant ID for API requests.', 'wptran'); ?></p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="wptran_initial_auth_token"><?php _e('Initial Auth Token', 'wptran'); ?></label>
                            </th>
                            <td>
                                <input type="text" id="wptran_initial_auth_token" name="wptran_initial_auth_token" 
                                       value="<?php echo esc_attr(get_option('wptran_initial_auth_token', '')); ?>" 
                                       class="regular-text">
                                <p class="description"><?php _e('Bearer token required for CreateMerchantToken endpoint. This is the token you use in Postman for the CreateMerchantToken request. If left empty, the plugin will try to use an existing merchant token.', 'wptran'); ?></p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="wptran_process_application_mkt_codes"><?php _e('ProcessApplication mktCodes', 'wptran'); ?></label>
                            </th>
                            <td>
                                <input type="text" id="wptran_process_application_mkt_codes" name="wptran_process_application_mkt_codes"
                                       value="<?php echo esc_attr(get_option('wptran_process_application_mkt_codes', '')); ?>"
                                       class="regular-text">
                                <p class="description"><?php _e('Marketing/channel code sent in transactionInfo.mktCodes and application.mktCodes. Legacy underwriting store/user/password are configured on the API server per merchant — not in WordPress.', 'wptran'); ?></p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="wptran_process_application_pd_loan_rcvd_from"><?php _e('ProcessApplication pdLoanRcvdFrom', 'wptran'); ?></label>
                            </th>
                            <td>
                                <input type="text" id="wptran_process_application_pd_loan_rcvd_from" name="wptran_process_application_pd_loan_rcvd_from"
                                       value="<?php echo esc_attr(get_option('wptran_process_application_pd_loan_rcvd_from', '')); ?>"
                                       class="regular-text">
                                <p class="description"><?php _e('Optional lead source code (application.pdLoanRcvdFrom). Legacy integrations often used values like MYL1_0001.', 'wptran'); ?></p>
                            </td>
                        </tr>
                    </table>
                
                <?php elseif ($current_tab === 'portal') : ?>
                    <input type="hidden" name="wptran_portal_settings" value="1">
                    <h2><?php _e('Portal Settings', 'wptran'); ?></h2>
                    
                    <h3><?php _e('Portal Routes', 'wptran'); ?></h3>
                    <p class="description">
                        <?php _e('All portal pages are automatically available as virtual routes. No page creation or configuration needed. Content is automatically injected - no shortcode needed.', 'wptran'); ?>
                    </p>
                    <div class="notice notice-info inline">
                        <p>
                            <strong><?php _e('Available Portal Routes:', 'wptran'); ?></strong><br>
                            <?php
                            $routes = WP_Tran_Routes::get_routes();
                            $route_labels = array(
                                'dashboard' => __('Dashboard', 'wptran'),
                                'account_summary' => __('My Account', 'wptran'),
                                'payment' => __('Make Payment', 'wptran'),
                                'post_transaction' => __('Request Draw', 'wptran'),
                                'applications' => __('My Applications', 'wptran'),
                                'documents' => __('Documents', 'wptran'),
                                'update_profile' => __('My Profile', 'wptran'),
                                'contact_us' => __('Contact Support', 'wptran'),
                                'esignature' => __('E-Signature', 'wptran')
                            );
                            foreach ($routes as $route_type => $route_config) {
                                $url = WP_Tran_Routes::get_route_url($route_type);
                                $label = isset($route_labels[$route_type]) ? $route_labels[$route_type] : $route_config['title'];
                                echo sprintf(
                                    '<a href="%s" target="_blank">%s</a> - <code>%s</code><br>',
                                    esc_url($url),
                                    esc_html($label),
                                    esc_html($url)
                                );
                            }
                            ?>
                        </p>
                    </div>
                    <p>
                        <button type="submit" name="wptran_flush_permalinks" value="1" class="button">
                            <?php _e('Flush Rewrite Rules', 'wptran'); ?>
                        </button>
                        <span class="description" style="margin-left: 10px;">
                            <?php _e('Click this if portal routes are not working. This will regenerate WordPress rewrite rules.', 'wptran'); ?>
                        </span>
                    </p>
                    
                    <h3><?php _e('Navigation Settings', 'wptran'); ?></h3>
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="wptran_navigation_show_logout"><?php _e('Show Logout Link', 'wptran'); ?></label>
                            </th>
                            <td>
                                <input type="checkbox" id="wptran_navigation_show_logout" name="wptran_navigation_show_logout" value="1" 
                                       <?php checked(get_option('wptran_navigation_show_logout'), '1'); ?>>
                                <label for="wptran_navigation_show_logout"><?php _e('Display logout link in navigation menu', 'wptran'); ?></label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="wptran_auto_navigation"><?php _e('Auto-Inject Navigation', 'wptran'); ?></label>
                            </th>
                            <td>
                                <input type="checkbox" id="wptran_auto_navigation" name="wptran_auto_navigation" value="1" 
                                       <?php checked(get_option('wptran_auto_navigation', '1'), '1'); ?>>
                                <label for="wptran_auto_navigation"><?php _e('Automatically inject navigation menu on all dashboard pages (no shortcode needed)', 'wptran'); ?></label>
                                <p class="description">
                                    <?php _e('When enabled, navigation will be automatically added to all dashboard pages. You can disable this if you prefer to use the [wptran_navigation] shortcode manually.', 'wptran'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="wptran_portal_max_width"><?php _e('Portal Max Width', 'wptran'); ?></label>
                            </th>
                            <td>
                                <input type="text" id="wptran_portal_max_width" name="wptran_portal_max_width" 
                                       value="<?php echo esc_attr(get_option('wptran_portal_max_width', '1400px')); ?>" 
                                       class="regular-text" placeholder="1400px">
                                <p class="description">
                                    <?php _e('Maximum width of the portal/dashboard page. Use CSS units (e.g., 1400px, 90%, 1200px). Leave empty for no max-width constraint.', 'wptran'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="wptran_test_mode"><?php _e('Test Mode', 'wptran'); ?></label>
                            </th>
                            <td>
                                <input type="checkbox" id="wptran_test_mode" name="wptran_test_mode" value="1" 
                                       <?php checked(get_option('wptran_test_mode', '0'), '1'); ?>>
                                <label for="wptran_test_mode"><?php _e('Load portal pages in test mode', 'wptran'); ?></label>
                                <p class="description">
                                    <?php _e('<strong>ON:</strong> left nav shows every portal route (Request Draw, Contact Support, E-Signature, etc.) and links include <code>?test=1</code>. <strong>OFF:</strong> left nav shows only Dashboard, Account, Payments, Applications, Documents, Profile, and Logout — save on the Portal tab, then hard-refresh the portal page.', 'wptran'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                
                <?php elseif ($current_tab === 'contact') : ?>
                    <h2><?php _e('Contact Information', 'wptran'); ?></h2>
                    <p class="description">
                        <?php _e('Configure contact information that will be displayed on the Contact Support page.', 'wptran'); ?>
                    </p>
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="wptran_contact_phone"><?php _e('Phone Number', 'wptran'); ?></label>
                            </th>
                            <td>
                                <input type="text" id="wptran_contact_phone" name="wptran_contact_phone" 
                                       value="<?php echo esc_attr(get_option('wptran_contact_phone', '')); ?>" 
                                       class="regular-text">
                                <p class="description"><?php _e('Phone number displayed on contact page', 'wptran'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="wptran_contact_email"><?php _e('Email Address', 'wptran'); ?></label>
                            </th>
                            <td>
                                <input type="email" id="wptran_contact_email" name="wptran_contact_email" 
                                       value="<?php echo esc_attr(get_option('wptran_contact_email', '')); ?>" 
                                       class="regular-text">
                                <p class="description"><?php _e('Email address displayed on contact page', 'wptran'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="wptran_contact_address"><?php _e('Address', 'wptran'); ?></label>
                            </th>
                            <td>
                                <textarea id="wptran_contact_address" name="wptran_contact_address" rows="3" class="large-text"><?php echo esc_textarea(get_option('wptran_contact_address', '')); ?></textarea>
                                <p class="description"><?php _e('Physical address displayed on contact page', 'wptran'); ?></p>
                            </td>
                        </tr>
                    </table>
                
                <?php elseif ($current_tab === 'application') : ?>
                    <h2><?php _e('Application Form', 'wptran'); ?></h2>
                    <p class="description">
                        <?php _e('New applications use the public loan application at', 'wptran'); ?>
                        <a href="<?php echo esc_url(WP_Tran_Routes::get_route_url('apply')); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(WP_Tran_Routes::get_route_url('apply')); ?></a>.
                    </p>
                    <h3><?php _e('Hero / lead capture shortcode', 'wptran'); ?></h3>
                    <p class="description">
                        <?php _e('Place a compact email + loan amount form on any page (for example the home page hero). Submitting sends visitors to the full application with those fields pre-filled.', 'wptran'); ?>
                    </p>
                    <p>
                        <label><strong><?php _e('Shortcode', 'wptran'); ?></strong></label><br>
                        <code style="font-size: 14px; padding: 6px 10px; background: #f0f0f1; display: inline-block; margin-top: 6px;">[wptran_apply_lead]</code>
                    </p>
                    <p class="description">
                        <?php _e('Optional attributes:', 'wptran'); ?>
                        <code>class</code> (extra CSS class on the wrapper),
                        <code>default_amount</code> (e.g. 1500),
                        <code>button_text</code>,
                        <code>signin_url</code> (override sign-in link; defaults to the customer portal login).
                    </p>
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php _e('Legacy Gravity Forms', 'wptran'); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="wptran_use_legacy_gravity_apply" value="1" <?php checked(get_option('wptran_use_legacy_gravity_apply', '0'), '1'); ?> />
                                    <?php _e('Enable Gravity Forms integration for the apply + processing flow (off by default).', 'wptran'); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="wptran_application_form_id"><?php _e('Gravity Forms Form ID', 'wptran'); ?></label>
                            </th>
                            <td>
                                <input type="number" id="wptran_application_form_id" name="wptran_application_form_id" 
                                       value="<?php echo esc_attr(get_option('wptran_application_form_id', '4')); ?>" 
                                       class="small-text" min="1" step="1">
                                <p class="description">
                                    <?php _e('Used only when legacy Gravity Forms integration is enabled.', 'wptran'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                <?php endif; ?>
                
                <p class="submit">
                    <input type="submit" name="wptran_save_settings" class="button button-primary" 
                           value="<?php _e('Save Settings', 'wptran'); ?>">
                </p>
            </form>
        </div>
        <?php
    }
    
    /**
     * Logs page
     */
    public function logs_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // Get logs
        $merchant_id = isset($_GET['merchant_id']) ? sanitize_text_field($_GET['merchant_id']) : null;
        $log_type = isset($_GET['log_type']) ? sanitize_text_field($_GET['log_type']) : null;
        $logs = WP_Tran_Database::get_logs($merchant_id, $log_type, 100);
        
        ?>
        <div class="wrap">
            <h1><?php _e('Transite Logs', 'wptran'); ?></h1>
            
            <div class="wptran-logs-filters">
                <form method="get" action="">
                    <input type="hidden" name="page" value="wptran-logs">
                    <label>
                        <?php _e('Merchant ID:', 'wptran'); ?>
                        <input type="text" name="merchant_id" value="<?php echo esc_attr($merchant_id); ?>">
                    </label>
                    <label>
                        <?php _e('Log Type:', 'wptran'); ?>
                        <input type="text" name="log_type" value="<?php echo esc_attr($log_type); ?>">
                    </label>
                    <button type="submit" class="button"><?php _e('Filter', 'wptran'); ?></button>
                </form>
            </div>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('ID', 'wptran'); ?></th>
                        <th><?php _e('Merchant ID', 'wptran'); ?></th>
                        <th><?php _e('Type', 'wptran'); ?></th>
                        <th><?php _e('Level', 'wptran'); ?></th>
                        <th><?php _e('Message', 'wptran'); ?></th>
                        <th><?php _e('Sensitive', 'wptran'); ?></th>
                        <th><?php _e('Date', 'wptran'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)) : ?>
                        <tr>
                            <td colspan="7"><?php _e('No logs found.', 'wptran'); ?></td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($logs as $log) : ?>
                            <?php 
                            // Parse context data
                            $context = null;
                            if (!empty($log->context)) {
                                $context = maybe_unserialize($log->context);
                            }
                            ?>
                            <tr>
                                <td><?php echo $log->id; ?></td>
                                <td><?php echo esc_html($log->merchant_id ?: '-'); ?></td>
                                <td><?php echo esc_html($log->log_type); ?></td>
                                <td>
                                    <span class="wptran-log-level wptran-log-level-<?php echo esc_attr($log->log_level); ?>">
                                        <?php echo esc_html($log->log_level); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo esc_html($log->message); ?>
                                    <?php if ($context && is_array($context)) : ?>
                                        <details style="margin-top: 5px;">
                                            <summary style="cursor: pointer; color: #0073aa; font-size: 11px;">View Details</summary>
                                            <pre style="background: #f5f5f5; padding: 10px; margin: 5px 0; font-size: 11px; max-height: 300px; overflow: auto; white-space: pre-wrap; word-wrap: break-word;"><?php echo esc_html(print_r($context, true)); ?></pre>
                                        </details>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $log->is_sensitive ? __('Yes', 'wptran') : __('No', 'wptran'); ?></td>
                                <td><?php echo esc_html($log->created_at); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
}
