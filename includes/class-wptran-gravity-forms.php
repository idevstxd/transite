<?php
/**
 * Gravity Forms Integration
 * Handles Gravity Forms submissions and redirects to e-signature page
 */

if (!defined('ABSPATH')) {
    exit;
}

// Define plugin URL if not already defined
if (!defined('WPTRAN_PLUGIN_URL')) {
    define('WPTRAN_PLUGIN_URL', plugin_dir_url(dirname(dirname(__FILE__))));
}

class WP_Tran_Gravity_Forms {
    
    /**
     * Constructor
     */
    public function __construct() {
        // Processing page AJAX (used by legacy Gravity flow bookmarks)
        add_action('wp_ajax_wptran_process_application', array($this, 'ajax_process_application'));
        add_action('wp_ajax_nopriv_wptran_process_application', array($this, 'ajax_process_application'));
        add_action('template_redirect', array($this, 'handle_processing_page'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_processing_scripts'));

        if (!class_exists('GFAPI')) {
            return;
        }
        if (get_option('wptran_use_legacy_gravity_apply', '0') !== '1') {
            return;
        }

        $form_id = get_option('wptran_application_form_id', 4);
        add_filter('gform_confirmation_' . $form_id, array($this, 'handle_form_submission'), 10, 4);
    }
    
    /**
     * Handle Gravity Forms submission
     * Redirects to processing page instead of processing immediately
     * 
     * @param array $confirmation The confirmation array
     * @param array $form The form object
     * @param array $entry The entry object
     * @param bool $ajax Whether AJAX is enabled
     * @return array Modified confirmation with redirect to processing page
     */
    public function handle_form_submission($confirmation, $form, $entry, $ajax) {
        try {
            // Only process if Transite API client is available
            if (!class_exists('WP_Tran_API_Client')) {
                return $confirmation;
            }
            
            // Save entry data to transient for processing page
            $entry_id = isset($entry['id']) ? intval($entry['id']) : 0;
            
            if (!$entry_id) {
                error_log('[WP_TRAN] No entry ID found in form submission');
                return $confirmation;
            }
            
            $transient_key = 'wptran_application_entry_' . $entry_id;
            set_transient($transient_key, $entry, 10 * MINUTE_IN_SECONDS);
            
            // Log for debugging
            error_log('[WP_TRAN] Saved entry to transient: ' . $transient_key . ' (Entry ID: ' . $entry_id . ')');
            
            // Redirect to processing page (virtual route)
            $processing_url = WP_Tran_Routes::get_route_url('processing', array('entry_id' => $entry_id));
            error_log('[WP_TRAN] Redirecting to: ' . $processing_url);
            
            return array('redirect' => $processing_url);
            
        } catch (Exception $e) {
            error_log('[WP_TRAN] Error in handle_form_submission: ' . $e->getMessage());
            return $confirmation;
        }
    }
    
    /**
     * Handle processing page
     * No longer needed since we use virtual routes
     */
    public function handle_processing_page() {
        // Virtual routes handle this automatically
        // This method kept for backward compatibility but does nothing
    }
    
    /**
     * Enqueue scripts for processing page
     */
    public function enqueue_processing_scripts() {
        // Check if this is the processing route
        $route_type = WP_Tran_Routes::get_current_route_type();
        if ($route_type !== 'processing') {
            return;
        }
        
        wp_enqueue_script(
            'wptran-processing',
            WPTRAN_PLUGIN_URL . 'assets/js/processing.js',
            array('jquery'),
            file_exists(WPTRAN_PLUGIN_DIR . 'assets/js/processing.js') ? filemtime(WPTRAN_PLUGIN_DIR . 'assets/js/processing.js') : '1.0.0',
            true
        );
        
        $entry_id = isset($_GET['entry_id']) ? intval($_GET['entry_id']) : 0;
        
        // Debug logging
        error_log('[WP_TRAN] Enqueue scripts - Entry ID from URL: ' . $entry_id);
        error_log('[WP_TRAN] Full GET params: ' . print_r($_GET, true));
        
        wp_localize_script('wptran-processing', 'wptranProcessing', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wptran_nonce'),
            'entry_id' => $entry_id,
            'routes' => array(
                'application_error' => WP_Tran_Routes::get_route_url('application_error'),
                'application_denied' => WP_Tran_Routes::get_route_url('application_denied')
            )
        ));
    }
    
    /**
     * AJAX handler to process application
     */
    public function ajax_process_application() {
        check_ajax_referer('wptran_nonce', 'nonce');
        
        $entry_id = isset($_POST['entry_id']) ? intval($_POST['entry_id']) : 0;
        
        if (!$entry_id) {
            wp_send_json_error(array('message' => 'Entry ID is required'));
            return;
        }
        
        // Get entry from transient
        $transient_key = 'wptran_application_entry_' . $entry_id;
        $entry = get_transient($transient_key);
        
        // Debug logging
        error_log('[WP_TRAN] Looking for entry in transient: ' . $transient_key);
        error_log('[WP_TRAN] Entry ID from POST: ' . $entry_id);
        error_log('[WP_TRAN] Transient exists: ' . ($entry ? 'yes' : 'no'));
        
        if (!$entry) {
            // Try to get entry directly from Gravity Forms if transient expired
            if (class_exists('GFAPI')) {
                $entry = GFAPI::get_entry($entry_id);
                if (!is_wp_error($entry) && $entry) {
                    error_log('[WP_TRAN] Retrieved entry from Gravity Forms directly');
                    // Re-save to transient for future use
                    set_transient($transient_key, $entry, 10 * MINUTE_IN_SECONDS);
                } else {
                    error_log('[WP_TRAN] Could not retrieve entry from Gravity Forms: ' . (is_wp_error($entry) ? $entry->get_error_message() : 'Entry not found'));
                }
            }
            
            if (!$entry) {
                // Try to get all transients with our prefix to debug
                global $wpdb;
                $transients = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s",
                        '_transient_wptran_application_entry_%'
                    )
                );
                error_log('[WP_TRAN] Available transients: ' . print_r($transients, true));
                
                wp_send_json_error(array(
                    'message' => 'Entry not found or expired. Entry ID: ' . $entry_id,
                    'redirect' => WP_Tran_Routes::get_route_url('application_error')
                ));
                return;
            }
        }
        
        // Check if already processed
        $processed_key = 'wptran_processed_entry_' . $entry_id;
        if (get_transient($processed_key)) {
            // If already processed, continue the flow instead of sending user to error page
            $pending_document_id = WP_Tran_Session::get('pending_document_id');
            $pending_appl_no = WP_Tran_Session::get('pending_applNo');
            if ($pending_document_id) {
                $document_loader_url = WP_Tran_Routes::get_route_url('document_loader');
                if ($pending_appl_no) {
                    $document_loader_url = add_query_arg('applNo', $pending_appl_no, $document_loader_url);
                }
                $document_loader_url = add_query_arg('document_id', $pending_document_id, $document_loader_url);
                wp_send_json_success(array('redirect' => $document_loader_url));
                return;
            }
            wp_send_json_success(array('redirect' => WP_Tran_Routes::get_route_url('dashboard')));
            return;
        }
        
        try {
            if (wptran_use_process_application()) {
                $application_data = WP_Tran_Process_Application_Mapper::from_gravity_entry($entry);
                if (!$application_data) {
                    error_log('[WP_TRAN] Failed to map form entry to ProcessApplication data');
                    wp_send_json_error(array('message' => 'Failed to map form data'));
                    return;
                }
                $out = WP_Tran_Application_Service::process(
                    $application_data,
                    array(
                        'processed_transient_key' => $processed_key,
                        'delete_transient_keys' => array($transient_key),
                    )
                );
            } else {
                $application_data = WP_Tran_Express_Application_Mapper::from_gravity_entry($entry);
                if (!$application_data) {
                    error_log('[WP_TRAN] Failed to map form entry to application data');
                    wp_send_json_error(array('message' => 'Failed to map form data'));
                    return;
                }
                $out = WP_Tran_Express_Application_Service::process(
                    $application_data,
                    array(
                        'processed_transient_key' => $processed_key,
                        'delete_transient_keys' => array($transient_key),
                    )
                );
            }

            if ($out['type'] === 'success') {
                wp_send_json_success(array('redirect' => $out['redirect']));
                return;
            }

            wp_send_json_error($out['data']);
            return;

        } catch (Exception $e) {
            error_log('[WP_TRAN] Error in ajax_process_application: ' . $e->getMessage());
            wp_send_json_error(array(
                'message' => 'An error occurred processing your application',
                'redirect' => WP_Tran_Routes::get_route_url('application_error')
            ));
        }
    }
    
}
