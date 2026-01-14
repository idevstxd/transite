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
        // Check if Gravity Forms is active
        if (!class_exists('GFAPI')) {
            return;
        }
        
        // Get configured form ID (default to 4, but make it configurable)
        $form_id = get_option('wptran_application_form_id', 4);
        
        // Hook into Gravity Forms submission
        add_filter('gform_confirmation_' . $form_id, array($this, 'handle_form_submission'), 10, 4);
        
        // Add AJAX handler for processing page
        add_action('wp_ajax_wptran_process_application', array($this, 'ajax_process_application'));
        add_action('wp_ajax_nopriv_wptran_process_application', array($this, 'ajax_process_application'));
        
        // Handle processing page template
        add_action('template_redirect', array($this, 'handle_processing_page'));
        
        // Enqueue processing page scripts
        add_action('wp_enqueue_scripts', array($this, 'enqueue_processing_scripts'));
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
            '1.0.0',
            true
        );
        
        $entry_id = isset($_GET['entry_id']) ? intval($_GET['entry_id']) : 0;
        
        // Debug logging
        error_log('[WP_TRAN] Enqueue scripts - Entry ID from URL: ' . $entry_id);
        error_log('[WP_TRAN] Full GET params: ' . print_r($_GET, true));
        
        wp_localize_script('wptran-processing', 'wptranProcessing', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wptran_nonce'),
            'entry_id' => $entry_id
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
            wp_send_json_error(array('message' => 'Application already processed'));
            return;
        }
        
        try {
            // Map entry to API request
            $application_data = $this->map_entry_to_application_data($entry);
            
            if (!$application_data) {
                error_log('[WP_TRAN] Failed to map form entry to application data');
                wp_send_json_error(array('message' => 'Failed to map form data'));
                return;
            }
            
            // Log the mapped data (sanitized - no sensitive info)
            error_log('[WP_TRAN] Mapped application data structure: ' . print_r(array_keys($application_data), true));
            
            // Get merchant ID
            $merchant_id = get_option('wptran_default_merchant_id');
            
            if (!$merchant_id) {
                error_log('[WP_TRAN] Merchant ID not configured');
                wp_send_json_error(array('message' => 'Merchant ID not configured'));
                return;
            }
            
            // Create API client
            $api_client = new WP_Tran_API_Client($merchant_id);
            
            // Check if user is authenticated
            $is_authenticated = WP_Tran_Session::is_authenticated();
            error_log('[WP_TRAN] User authenticated: ' . ($is_authenticated ? 'yes' : 'no'));
            
            if ($is_authenticated) {
                $token = WP_Tran_Session::get('customer_token');
                if ($token) {
                    $api_client->set_token($token);
                    error_log('[WP_TRAN] Customer token set for API client');
                } else {
                    error_log('[WP_TRAN] User authenticated but no token found');
                }
            } else {
                // For public flow (new applications), we need authentication
                // The error "MerchantId in Token does not match" suggests the merchant token
                // doesn't have the merchant ID embedded correctly in its JWT claims
                // The merchant token might be created based on the initial auth token's merchant ID,
                // not the merchant ID we pass in the query parameter
                // Let's try using the initial auth token directly, as it might already have the correct merchant ID
                $initial_auth_token = get_option('wptran_initial_auth_token', '');
                error_log('[WP_TRAN] Initial auth token configured: ' . ($initial_auth_token ? 'yes (length: ' . strlen($initial_auth_token) . ')' : 'no'));
                
                if ($initial_auth_token) {
                    // Try using the initial auth token directly first
                    // The initial auth token might already have the correct merchant ID embedded
                    error_log('[WP_TRAN] Attempting to use initial auth token directly (it may already have correct merchant ID)');
                    $api_client->set_token($initial_auth_token);
                    
                    // Make the API call with initial auth token
                    // If it fails with merchant ID error, we'll try creating a merchant token
                } else {
                    error_log('[WP_TRAN] No initial auth token configured - cannot authenticate');
                    error_log('[WP_TRAN] Note: ProcessExpressApplication requires authentication. Please configure Initial Auth Token in settings.');
                }
            }
            
            // Process application
            error_log('[WP_TRAN] Calling process_express_application API...');
            $result = $api_client->process_express_application($application_data);
            
            // Log the result
            error_log('[WP_TRAN] API call result - success: ' . ($result['success'] ? 'yes' : 'no'));
            if (!$result['success']) {
                error_log('[WP_TRAN] API error: ' . (isset($result['error']) ? $result['error'] : 'Unknown error'));
                error_log('[WP_TRAN] API response code: ' . (isset($result['code']) ? $result['code'] : 'N/A'));
                if (isset($result['data'])) {
                    error_log('[WP_TRAN] API response data: ' . print_r($result['data'], true));
                }
                
                // If we get a merchant ID error with initial auth token, try creating a merchant token
                if (!$is_authenticated && 
                    isset($result['code']) && 
                    $result['code'] == 401 &&
                    isset($result['data']['error_description']) &&
                    strpos($result['data']['error_description'], 'MerchantId') !== false) {
                    
                    error_log('[WP_TRAN] Initial auth token failed with MerchantId error, trying merchant token creation');
                    
                    // Set initial auth token on API client (required for CreateMerchantToken)
                    $api_client->set_token($initial_auth_token);
                    error_log('[WP_TRAN] Initial auth token set on API client for merchant token creation');
                    
                    // Create a merchant token
                    error_log('[WP_TRAN] Creating merchant token for ProcessExpressApplication');
                    $merchant_token_result = $api_client->create_merchant_token($merchant_id, $merchant_id);
                    
                    // The create_merchant_token method returns token at 'token' key
                    $merchant_token = null;
                    if ($merchant_token_result['success']) {
                        if (isset($merchant_token_result['token']) && is_string($merchant_token_result['token'])) {
                            $merchant_token = $merchant_token_result['token'];
                        } elseif (isset($merchant_token_result['data']['token']['writtenToken'])) {
                            $merchant_token = $merchant_token_result['data']['token']['writtenToken'];
                        }
                        
                        if ($merchant_token) {
                            $api_client->set_token($merchant_token);
                            error_log('[WP_TRAN] Merchant token created and set successfully (length: ' . strlen($merchant_token) . ')');
                            
                            // Retry the API call with merchant token
                            error_log('[WP_TRAN] Retrying process_express_application with merchant token...');
                            $result = $api_client->process_express_application($application_data);
                            
                            // Log retry result
                            error_log('[WP_TRAN] Retry result - success: ' . ($result['success'] ? 'yes' : 'no'));
                            if (!$result['success']) {
                                error_log('[WP_TRAN] Retry API error: ' . (isset($result['error']) ? $result['error'] : 'Unknown error'));
                                error_log('[WP_TRAN] Retry API response code: ' . (isset($result['code']) ? $result['code'] : 'N/A'));
                            }
                        } else {
                            error_log('[WP_TRAN] Merchant token creation succeeded but token not found in response');
                        }
                    } else {
                        $error_msg = isset($merchant_token_result['error']) ? $merchant_token_result['error'] : 'Unknown error';
                        error_log('[WP_TRAN] Failed to create merchant token: ' . $error_msg);
                    }
                }
            } else {
                error_log('[WP_TRAN] API call successful');
                if (isset($result['data'])) {
                    error_log('[WP_TRAN] API response keys: ' . print_r(array_keys($result['data']), true));
                }
            }
            
            // Mark as processed
            set_transient($processed_key, true, 10 * MINUTE_IN_SECONDS);
            
            // Delete entry transient
            delete_transient($transient_key);
            
            if ($result['success']) {
                $response_data = $result['data'];
                
                // Check if approved with document ID
                if (isset($response_data['documentID']) && $response_data['documentID'] > 0) {
                    $appl_no = isset($response_data['applNo']) ? $response_data['applNo'] : null;
                    $document_id = $response_data['documentID'];
                    
                    $esignature_url = WP_Tran_Routes::get_esignature_url(array(
                        'appl_no' => $appl_no,
                        'document_id' => $document_id,
                        'return_url' => home_url('/thank-you/')
                    ));
                    
                    wp_send_json_success(array('redirect' => $esignature_url));
                    return;
                }
                
                // If approved without document ID
                if (isset($response_data['isApproved']) && $response_data['isApproved']) {
                    wp_send_json_success(array('redirect' => WP_Tran_Routes::get_route_url('dashboard')));
                    return;
                }
                
                // If denied
                if (isset($response_data['denialReasons']) && !empty($response_data['denialReasons'])) {
                    WP_Tran_Session::set('application_denial_reasons', $response_data['denialReasons']);
                    wp_send_json_success(array('redirect' => WP_Tran_Routes::get_route_url('application_denied')));
                    return;
                }
                
                // Unknown response
                wp_send_json_error(array('message' => 'Unexpected response from API'));
                
            } else {
                wp_send_json_error(array(
                    'message' => isset($result['error']) ? $result['error'] : 'Application submission failed',
                    'redirect' => WP_Tran_Routes::get_route_url('application_error')
                ));
            }
            
        } catch (Exception $e) {
            error_log('[WP_TRAN] Error in ajax_process_application: ' . $e->getMessage());
            wp_send_json_error(array(
                'message' => 'An error occurred processing your application',
                'redirect' => WP_Tran_Routes::get_route_url('application_error')
            ));
        }
    }
    
    /**
     * Map Gravity Forms entry to ProcessExpressApplication request format
     * 
     * @param array $entry Gravity Forms entry
     * @return array|false Application data array or false on error
     */
    private function map_entry_to_application_data($entry) {
        try {
            // Helper function to get field value
            $get_field = function($field_id) use ($entry) {
                return isset($entry[$field_id]) ? $entry[$field_id] : '';
            };
            
            // Helper to format date to ISO 8601
            $format_date = function($date_string) {
                if (empty($date_string)) {
                    return '';
                }
                try {
                    $date = new DateTime($date_string);
                    return $date->format('c'); // ISO 8601 format
                } catch (Exception $e) {
                    return $date_string; // Return as-is if parsing fails
                }
            };
            
            // Map customer info
            // According to API schema, all fields in AccountProfileData are nullable
            // Convert empty strings to null to match schema expectations
            $customer_info = array(
                'custId' => 0, // Will be set by API if new customer
                'firstName' => $get_field('1') ?: null,
                'lastName' => $get_field('2') ?: null,
                'last4SSN' => substr(preg_replace('/[^0-9]/', '', $get_field('29')), -4) ?: null,
                'custDOB' => $format_date($get_field('3')) ?: null,
                'custEmail' => $get_field('25') ?: null,
                'mobileNumber' => preg_replace('/[^0-9]/', '', $get_field('34')) ?: null,
                'phoneNumber' => preg_replace('/[^0-9]/', '', $get_field('6')) ?: null,
                'address1' => $get_field('5.1') ?: null,
                'address2' => $get_field('5.2') ?: null,
                'city' => $get_field('5.3') ?: null,
                'state' => $get_field('5.4') ?: null,
                'zip' => $get_field('5.5') ?: null
            );
            
            // Map bank account info
            // According to API schema, all fields in BankAccountData are nullable
            $account_type_code = strtoupper(substr($get_field('57'), 0, 1));
            $bank_account_info = array(
                'accountID' => 0, // Will be set by API if new
                'accountNumber' => $get_field('40') ?: null,
                'routingNumber' => $get_field('39') ?: null,
                'accountTypeCode' => $account_type_code ?: null,
                'accountTypeDescription' => $get_field('57') ?: null
            );
            
            // Map payroll/employer info
            $employer_name = trim($get_field('36'));
            $work_phone = preg_replace('/[^0-9]/', '', $get_field('11'));
            
            $payroll_info = array(
                'empId' => 0,
                'incomeTypeCode' => $this->map_income_type($get_field('9')),
                'workPhone' => $work_phone,
                'payrollTypeCode' => $this->map_payroll_type($get_field('48')),
                'payFrequencyCode' => $this->map_pay_frequency($get_field('14')),
                'payrollAmount' => floatval($get_field('37')),
                'lastPayDate' => $format_date($get_field('16')), // Date format: ISO 8601
                'nextPayDate' => $format_date($get_field('17')),
                'secondNextPayDate' => $format_date($get_field('18'))
            );
            
            // According to API schema, these fields are nullable - send null instead of omitting
            // The schema has "additionalProperties": false, so we must match exactly
            $payroll_info['employerName'] = !empty($employer_name) ? $employer_name : null;
            $payroll_info['workPhoneExtension'] = null; // Always include as null per schema
            $payroll_info['paySubFrequencyCode'] = null; // Always include as null per schema
            
            // Log if employer name is missing (might be required)
            if (empty($employer_name)) {
                error_log('[WP_TRAN] Warning: employerName is empty - sending as null');
            }
            
            // Map application info
            // According to API schema: requestedEffDate is optional but must be date-time format or null
            $requested_eff_date = $format_date($get_field('18')); // Use second pay date or leave empty
            if (empty($requested_eff_date)) {
                $requested_eff_date = null; // API schema shows this field is nullable
            }
            
            $application_info = array(
                'requestedLoanAmount' => floatval($get_field('31')),
                'requestedDueDate' => $format_date($get_field('17')), // Date format: ISO 8601
                'requestedEffDate' => $requested_eff_date // Optional, nullable
            );
            
            return array(
                'customerInfo' => $customer_info,
                'bankAccountInfo' => $bank_account_info,
                'payrollInfo' => $payroll_info,
                'applicationInfo' => $application_info
            );
            
        } catch (Exception $e) {
            error_log('[WP_TRAN] Error mapping entry to application data: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Map income type from form to API code
     */
    private function map_income_type($value) {
        $map = array(
            'Employed' => 'E',
            'Self Employed' => 'S',
            'Benefits' => 'B',
            'Unemployed' => 'U'
        );
        return isset($map[$value]) ? $map[$value] : 'E';
    }
    
    /**
     * Map payroll type from form to API code
     */
    private function map_payroll_type($value) {
        // D = Direct Deposit, P = Paper Check
        return strtoupper($value) === 'D' ? 'D' : 'P';
    }
    
    /**
     * Map pay frequency from form to API code
     */
    private function map_pay_frequency($value) {
        $map = array(
            'W' => 'W', // Weekly
            'B' => 'B', // Bi-Weekly
            'S' => 'S', // Semi-Monthly
            'M' => 'M'  // Monthly
        );
        return isset($map[$value]) ? $map[$value] : 'B';
    }
}

