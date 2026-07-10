<?php
/**
 * Plugin Name: Transite
 * Plugin URI: https://jasonrenai.com
 * Description: Bring the entire Tran LMS customer experience to Wordpress.
 * Version: 1.0.1
 * Author: Jason Renai
 * Author URI: https://jasonrenai.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wptran
 * Domain Path: /languages
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('WPTRAN_VERSION', '1.0.1');
define('WPTRAN_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WPTRAN_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WPTRAN_PLUGIN_FILE', __FILE__);
define('WPTRAN_API_BASE_URL', 'https://qa-platform-api.tdcapp.com');

// Include required files
require_once WPTRAN_PLUGIN_DIR . 'includes/class-wptran-database.php';
require_once WPTRAN_PLUGIN_DIR . 'includes/class-wptran-api-client.php';
require_once WPTRAN_PLUGIN_DIR . 'includes/class-wptran-theme-colors.php';
require_once WPTRAN_PLUGIN_DIR . 'includes/class-wptran-session.php';
require_once WPTRAN_PLUGIN_DIR . 'includes/class-wptran-routes.php';
require_once WPTRAN_PLUGIN_DIR . 'includes/class-wptran-auth.php';
require_once WPTRAN_PLUGIN_DIR . 'includes/class-wptran-admin.php';
require_once WPTRAN_PLUGIN_DIR . 'includes/class-wptran-frontend.php';
require_once WPTRAN_PLUGIN_DIR . 'includes/class-wptran-frontend-layout.php';
require_once WPTRAN_PLUGIN_DIR . 'includes/class-wptran-ajax.php';
require_once WPTRAN_PLUGIN_DIR . 'includes/class-wptran-express-application-mapper.php';
require_once WPTRAN_PLUGIN_DIR . 'includes/class-wptran-express-application-service.php';
require_once WPTRAN_PLUGIN_DIR . 'includes/class-wptran-process-application-mapper.php';
require_once WPTRAN_PLUGIN_DIR . 'includes/class-wptran-application-service.php';
require_once WPTRAN_PLUGIN_DIR . 'includes/class-wptran-apply.php';
require_once WPTRAN_PLUGIN_DIR . 'includes/class-wptran-gravity-forms.php';

/**
 * Main plugin class
 */
class WP_Tran {
    
    /**
     * Single instance of the class
     */
    private static $instance = null;
    
    /**
     * Get instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Activation and deactivation hooks
        register_activation_hook(WPTRAN_PLUGIN_FILE, array($this, 'activate'));
        register_deactivation_hook(WPTRAN_PLUGIN_FILE, array($this, 'deactivate'));
        
        // Initialize components
        add_action('plugins_loaded', array($this, 'init'));
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Create database tables
        WP_Tran_Database::create_tables();
        
        // Set default options
        if (!get_option('wptran_api_base_url')) {
            update_option('wptran_api_base_url', WPTRAN_API_BASE_URL);
        }
        
        // Mark that rewrite rules should be flushed on next load
        if (get_option('wptran_use_legacy_gravity_apply', null) === null) {
            add_option('wptran_use_legacy_gravity_apply', '0');
        }
        if (get_option('wptran_use_process_application', null) === null) {
            add_option('wptran_use_process_application', '1');
        }
        update_option('wptran_flush_rules_on_load', true);
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clean up sessions
        WP_Tran_Session::cleanup_expired_sessions();
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Initialize plugin components
     */
    public function init() {
        // Load text domain
        load_plugin_textdomain('wptran', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        // Initialize routes (always - needed for rewrite rules)
        new WP_Tran_Routes();
        
        // Initialize components
        if (is_admin()) {
            new WP_Tran_Admin();
        }
        
        new WP_Tran_Frontend();
        new WP_Tran_Ajax();
        new WP_Tran_Apply();
        new WP_Tran_Gravity_Forms();
    }
}

// Initialize the plugin
WP_Tran::get_instance();

