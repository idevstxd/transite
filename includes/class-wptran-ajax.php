<?php
/**
 * AJAX Handler
 * Handles all AJAX requests from frontend
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_Tran_Ajax {
    
    /**
     * Constructor
     */
    public function __construct() {
        // Customer actions
        add_action('wp_ajax_wptran_customer_login', array($this, 'handle_customer_login'));
        add_action('wp_ajax_nopriv_wptran_customer_login', array($this, 'handle_customer_login'));
        
        add_action('wp_ajax_wptran_customer_logout', array($this, 'handle_customer_logout'));
        add_action('wp_ajax_nopriv_wptran_customer_logout', array($this, 'handle_customer_logout'));
        
        add_action('wp_ajax_wptran_get_customer_summary', array($this, 'handle_get_customer_summary'));
        add_action('wp_ajax_nopriv_wptran_get_customer_summary', array($this, 'handle_get_customer_summary'));
        
        add_action('wp_ajax_wptran_update_customer_profile', array($this, 'handle_update_customer_profile'));
        add_action('wp_ajax_nopriv_wptran_update_customer_profile', array($this, 'handle_update_customer_profile'));
        
        // Account history and payments
        add_action('wp_ajax_wptran_get_account_history', array($this, 'handle_get_account_history'));
        add_action('wp_ajax_nopriv_wptran_get_account_history', array($this, 'handle_get_account_history'));
        
        add_action('wp_ajax_wptran_get_payment', array($this, 'handle_get_payment'));
        add_action('wp_ajax_nopriv_wptran_get_payment', array($this, 'handle_get_payment'));
        
        add_action('wp_ajax_wptran_post_payment', array($this, 'handle_post_payment'));
        add_action('wp_ajax_nopriv_wptran_post_payment', array($this, 'handle_post_payment'));
        
        add_action('wp_ajax_wptran_get_documents', array($this, 'handle_get_documents'));
        add_action('wp_ajax_nopriv_wptran_get_documents', array($this, 'handle_get_documents'));
        
        // New dashboard endpoints
        add_action('wp_ajax_wptran_post_transaction', array($this, 'handle_post_transaction'));
        add_action('wp_ajax_nopriv_wptran_post_transaction', array($this, 'handle_post_transaction'));
        
        add_action('wp_ajax_wptran_get_transaction', array($this, 'handle_get_transaction'));
        add_action('wp_ajax_nopriv_wptran_get_transaction', array($this, 'handle_get_transaction'));
        
        add_action('wp_ajax_wptran_get_applications', array($this, 'handle_get_applications'));
        add_action('wp_ajax_nopriv_wptran_get_applications', array($this, 'handle_get_applications'));
        
        add_action('wp_ajax_wptran_update_application', array($this, 'handle_update_application'));
        add_action('wp_ajax_nopriv_wptran_update_application', array($this, 'handle_update_application'));
        
        add_action('wp_ajax_wptran_void_application', array($this, 'handle_void_application'));
        add_action('wp_ajax_nopriv_wptran_void_application', array($this, 'handle_void_application'));
        
        add_action('wp_ajax_wptran_save_note', array($this, 'handle_save_note'));
        add_action('wp_ajax_nopriv_wptran_save_note', array($this, 'handle_save_note'));
        add_action('wp_ajax_wptran_get_notes', array($this, 'handle_get_notes'));
        add_action('wp_ajax_nopriv_wptran_get_notes', array($this, 'handle_get_notes'));
        
        add_action('wp_ajax_wptran_contact_us', array($this, 'handle_contact_us'));
        add_action('wp_ajax_nopriv_wptran_contact_us', array($this, 'handle_contact_us'));
        
        add_action('wp_ajax_wptran_save_signatures', array($this, 'handle_save_signatures'));
        add_action('wp_ajax_nopriv_wptran_save_signatures', array($this, 'handle_save_signatures'));
        
        // 2FA and Authentication
        add_action('wp_ajax_wptran_send_sms_otp', array($this, 'handle_send_sms_otp'));
        add_action('wp_ajax_nopriv_wptran_send_sms_otp', array($this, 'handle_send_sms_otp'));
        add_action('wp_ajax_wptran_verify_sms_otp', array($this, 'handle_verify_sms_otp'));
        add_action('wp_ajax_nopriv_wptran_verify_sms_otp', array($this, 'handle_verify_sms_otp'));
        add_action('wp_ajax_wptran_validate_email', array($this, 'handle_validate_email'));
        add_action('wp_ajax_nopriv_wptran_validate_email', array($this, 'handle_validate_email'));
        
        // Registration and Password Reset
        add_action('wp_ajax_wptran_register', array($this, 'handle_register'));
        add_action('wp_ajax_nopriv_wptran_register', array($this, 'handle_register'));
        add_action('wp_ajax_wptran_reset_password', array($this, 'handle_reset_password'));
        add_action('wp_ajax_nopriv_wptran_reset_password', array($this, 'handle_reset_password'));
        add_action('wp_ajax_wptran_validate_token', array($this, 'handle_validate_token'));
        add_action('wp_ajax_nopriv_wptran_validate_token', array($this, 'handle_validate_token'));
        add_action('wp_ajax_wptran_update_password', array($this, 'handle_update_password'));
        add_action('wp_ajax_nopriv_wptran_update_password', array($this, 'handle_update_password'));
        
        // Merchant actions (admin only)
        add_action('wp_ajax_wptran_create_merchant_token', array($this, 'handle_create_merchant_token'));
    }
    
    /**
     * Handle customer login
     */
    public function handle_customer_login() {
        check_ajax_referer('wptran_nonce', 'nonce');
        
        $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        
        // Validation
        if (empty($email) || !is_email($email)) {
            wp_send_json_error(array(
                'message' => __('Please enter a valid email address.', 'wptran')
            ));
        }
        
        if (empty($password)) {
            wp_send_json_error(array(
                'message' => __('Please enter your password.', 'wptran')
            ));
        }
        
        // Get merchant ID
        $merchant_id = get_option('wptran_default_merchant_id');
        if (empty($merchant_id)) {
            wp_send_json_error(array(
                'message' => __('Merchant configuration is missing. Please configure your Merchant ID in WP Tran > Settings.', 'wptran')
            ));
        }
        
        // Log the merchant ID being used
        WP_Tran_Database::log(
            $merchant_id,
            'api_info',
            'info',
            'Customer login attempt',
            array('merchant_id' => $merchant_id, 'email' => $email),
            false
        );
        
        // Initialize API client
        $api_client = new WP_Tran_API_Client($merchant_id);
        
        // Try using the initial auth token directly for Login
        // The CreateMerchantToken endpoint may not be embedding the merchant ID correctly
        // So we'll try using the initial auth token that works in Postman
        $initial_auth_token = get_option('wptran_initial_auth_token', '');
        
        if (!empty($initial_auth_token)) {
            // Use the initial auth token directly for Login
            $api_client->set_token($initial_auth_token);
            
            WP_Tran_Database::log(
                $merchant_id,
                'api_info',
                'info',
                'Using initial auth token directly for customer login',
                array(
                    'merchant_id' => $merchant_id,
                    'has_initial_token' => true,
                    'token_length' => strlen($initial_auth_token)
                ),
                false
            );
        } else {
            // Fallback: Try creating a merchant token
            WP_Tran_Database::log(
                $merchant_id,
                'api_info',
                'info',
                'No initial auth token found, attempting to create merchant token',
                array('merchant_id' => $merchant_id),
                false
            );
            
            $token_result = $api_client->create_merchant_token($merchant_id);
            if ($token_result['success'] && isset($token_result['token'])) {
                $merchant_token = $token_result['token'];
                $api_client->set_token($merchant_token);
                
                WP_Tran_Database::log(
                    $merchant_id,
                    'api_info',
                    'info',
                    'Merchant token created for customer login',
                    array(
                        'merchant_id' => $merchant_id,
                        'token_received' => true,
                        'expires_at' => isset($token_result['expires_at']) ? $token_result['expires_at'] : null
                    ),
                    false
                );
            } else {
                $error_msg = isset($token_result['error']) ? $token_result['error'] : 'Failed to create merchant token';
                WP_Tran_Database::log(
                    $merchant_id,
                    'api_error',
                    'error',
                    'Failed to create merchant token for customer login',
                    array('error' => $error_msg),
                    false
                );
                
                wp_send_json_error(array(
                    'message' => __('Failed to authenticate with API. Please contact administrator.', 'wptran'),
                    'debug' => $error_msg
                ));
                return;
            }
        }
        
        // Attempt customer login
        WP_Tran_Database::log(
            $merchant_id,
            'api_info',
            'info',
            'Starting customer login API call',
            array(
                'merchant_id' => $merchant_id,
                'email' => $email,
                'api_base_url' => get_option('wptran_api_base_url', ''),
                'has_initial_token' => !empty($initial_auth_token),
                'php_version' => PHP_VERSION,
                'wp_version' => get_bloginfo('version')
            ),
            false
        );
        
        $result = $api_client->customer_login($email, $password);
        
        // Log the result for debugging
        WP_Tran_Database::log(
            $merchant_id,
            $result['success'] ? 'api_info' : 'api_error',
            $result['success'] ? 'info' : 'error',
            'Customer login API call completed',
            array(
                'success' => $result['success'],
                'error' => isset($result['error']) ? $result['error'] : null,
                'code' => isset($result['code']) ? $result['code'] : null,
                'has_token' => isset($result['token']) && !empty($result['token']),
                'has_customer_id' => isset($result['customer_id']) && !empty($result['customer_id'])
            ),
            false
        );
        
        if ($result['success']) {
            // Set session - also store session ID if available
            WP_Tran_Session::set_customer_session(
                $result['customer_id'],
                $result['token'],
                $result['expires_at'],
                $result['customer_data']
            );
            
            // Store session ID if provided
            if (isset($result['customer_data']['sessionId'])) {
                WP_Tran_Session::set('session_id', $result['customer_data']['sessionId']);
            }
            
            // Determine redirect URL - make it environment-agnostic
            $redirect_url = $this->get_redirect_url_after_login();
            
            wp_send_json_success(array(
                'message' => __('Login successful!', 'wptran'),
                'redirect_url' => $redirect_url
            ));
        } else {
            // Get the error message, with detailed logging
            $error_message = isset($result['error']) ? $result['error'] : __('Login failed. Please check your credentials.', 'wptran');
            $error_code = isset($result['code']) ? $result['code'] : 0;
            
            // Log the error details for debugging
            WP_Tran_Database::log(
                $merchant_id,
                'api_error',
                'error',
                'Customer login failed - sending error to frontend',
                array(
                    'error_message' => $error_message,
                    'error_code' => $error_code,
                    'result_keys' => array_keys($result),
                    'full_result' => $result
                ),
                false
            );
            
            wp_send_json_error(array(
                'message' => $error_message,
                'code' => $error_code,
                'debug' => WP_DEBUG ? $result : null
            ));
        }
    }
    
    /**
     * Handle customer logout
     */
    public function handle_customer_logout() {
        check_ajax_referer('wptran_nonce', 'nonce');
        
        $customer_id = WP_Tran_Session::get_customer_id();
        $merchant_id = WP_Tran_Session::get_merchant_id();
        $session_id = WP_Tran_Session::get('session_id');
        
        if ($customer_id && $merchant_id) {
            $api_client = new WP_Tran_API_Client($merchant_id);
            $token = WP_Tran_Session::get_customer_token();
            
            if ($token) {
                $api_client->set_token($token);
                $api_client->customer_logout($customer_id, $session_id);
            }
        }
        
        // Clear session
        WP_Tran_Session::clear();
        
        wp_send_json_success(array(
            'message' => __('Logged out successfully.', 'wptran'),
            'redirect_url' => home_url()
        ));
    }
    
    /**
     * Handle get customer summary
     */
    public function handle_get_customer_summary() {
        try {
            // Log the request attempt
            WP_Tran_Database::log(
                null,
                'api_info',
                'info',
                'GetCustomerSummary AJAX handler called',
                array(
                    'has_nonce' => isset($_POST['nonce']),
                    'nonce_value' => isset($_POST['nonce']) ? substr($_POST['nonce'], 0, 10) . '...' : 'missing',
                    'post_data_keys' => array_keys($_POST)
                ),
                false
            );
            
            // Check nonce - but don't die on failure, log it instead
            if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wptran_nonce')) {
                WP_Tran_Database::log(
                    null,
                    'api_error',
                    'error',
                    'GetCustomerSummary AJAX - nonce verification failed',
                    array(
                        'has_nonce' => isset($_POST['nonce']),
                        'nonce_valid' => isset($_POST['nonce']) ? wp_verify_nonce($_POST['nonce'], 'wptran_nonce') : false
                    ),
                    false
                );
                wp_send_json_error(array(
                    'message' => __('Security check failed. Please refresh the page and try again.', 'wptran')
                ));
                return;
            }
            
            // Verify authentication
            $auth_check = WP_Tran_Auth::verify_session();
            if (!$auth_check['success']) {
                WP_Tran_Database::log(
                    null,
                    'api_error',
                    'error',
                    'Customer summary request - authentication failed',
                    array('auth_check' => $auth_check),
                    false
                );
                wp_send_json_error($auth_check);
                return;
            }
        
        $customer_id = WP_Tran_Session::get_customer_id();
        $merchant_id = WP_Tran_Session::get_merchant_id();
        $token = WP_Tran_Session::get_customer_token();
        
        // Log session data for debugging
        WP_Tran_Database::log(
            $merchant_id,
            'api_info',
            'info',
            'Customer summary request - checking session data',
            array(
                'has_customer_id' => !empty($customer_id),
                'has_merchant_id' => !empty($merchant_id),
                'has_token' => !empty($token),
                'token_length' => $token ? strlen($token) : 0
            ),
            false
        );
        
        if (!$customer_id || !$merchant_id || !$token) {
            WP_Tran_Database::log(
                $merchant_id,
                'api_error',
                'error',
                'Customer summary request - session data missing',
                array(
                    'customer_id' => $customer_id,
                    'merchant_id' => $merchant_id,
                    'has_token' => !empty($token)
                ),
                false
            );
            wp_send_json_error(array(
                'message' => __('Session data is missing. Please log in again.', 'wptran')
            ));
        }
        
        $api_client = new WP_Tran_API_Client($merchant_id);
        $api_client->set_token($token);
        
        WP_Tran_Database::log(
            $merchant_id,
            'api_info',
            'info',
            'Calling get_customer_summary API',
            array(
                'customer_id' => $customer_id,
                'merchant_id' => $merchant_id,
                'endpoint' => '/api/v1/Account/GetSummary'
            ),
            false
        );
        
        $result = $api_client->get_customer_summary($customer_id);
        
        if ($result['success']) {
            WP_Tran_Database::log(
                $merchant_id,
                'api_info',
                'info',
                'Customer summary retrieved successfully',
                array(
                    'customer_id' => $customer_id,
                    'has_data' => !empty($result['data']),
                    'data_keys' => is_array($result['data']) ? array_keys($result['data']) : []
                ),
                false
            );
            wp_send_json_success($result['data']);
        } else {
            WP_Tran_Database::log(
                $merchant_id,
                'api_error',
                'error',
                'Customer summary API call failed',
                array(
                    'customer_id' => $customer_id,
                    'error' => $result['error'],
                    'code' => isset($result['code']) ? $result['code'] : 'unknown'
                ),
                false
            );
            wp_send_json_error(array(
                'message' => $result['error'] ?: __('Failed to retrieve customer summary.', 'wptran'),
                'code' => isset($result['code']) ? $result['code'] : null
            ));
        }
        } catch (Exception $e) {
            WP_Tran_Database::log(
                null,
                'api_error',
                'error',
                'GetCustomerSummary AJAX - PHP exception',
                array(
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => $e->getTraceAsString()
                ),
                false
            );
            wp_send_json_error(array(
                'message' => __('An error occurred while retrieving customer summary.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Handle update customer profile
     */
    public function handle_update_customer_profile() {
        // Log that handler was called (before any checks)
        error_log('WP Tran: UpdateCustomerProfile handler called');
        
        try {
            // Log the request
            WP_Tran_Database::log(
                null,
                'api_info',
                'info',
                'UpdateCustomerProfile AJAX handler called',
                array(
                    'has_nonce' => isset($_POST['nonce']),
                    'post_keys' => array_keys($_POST),
                    'request_method' => $_SERVER['REQUEST_METHOD'] ?? 'unknown'
                ),
                false
            );
            
            // Check nonce - but don't die, return error instead
            if (!isset($_POST['nonce'])) {
                error_log('WP Tran: No nonce in POST data');
                WP_Tran_Database::log(
                    null,
                    'api_error',
                    'error',
                    'UpdateCustomerProfile AJAX - no nonce in POST',
                    array('post_keys' => array_keys($_POST)),
                    false
                );
                wp_send_json_error(array(
                    'message' => __('Security check failed. Please refresh the page and try again.', 'wptran')
                ));
                return;
            }
            
            $nonce_valid = wp_verify_nonce($_POST['nonce'], 'wptran_nonce');
            if (!$nonce_valid) {
                error_log('WP Tran: Nonce verification failed. Nonce: ' . substr($_POST['nonce'], 0, 10) . '...');
                WP_Tran_Database::log(
                    null,
                    'api_error',
                    'error',
                    'UpdateCustomerProfile AJAX - nonce verification failed',
                    array(
                        'nonce_received' => isset($_POST['nonce']),
                        'nonce_length' => isset($_POST['nonce']) ? strlen($_POST['nonce']) : 0
                    ),
                    false
                );
                wp_send_json_error(array(
                    'message' => __('Security check failed. Please refresh the page and try again.', 'wptran')
                ));
                return;
            }
            
            error_log('WP Tran: Nonce verified successfully');
            
            // Verify authentication
            $auth_check = WP_Tran_Auth::verify_session();
            if (!$auth_check['success']) {
                WP_Tran_Database::log(
                    null,
                    'api_error',
                    'error',
                    'UpdateCustomerProfile AJAX - authentication failed',
                    array('auth_check' => $auth_check),
                    false
                );
                wp_send_json_error($auth_check);
                return;
            }
            
            $customer_id = WP_Tran_Session::get_customer_id();
            $merchant_id = WP_Tran_Session::get_merchant_id();
            $token = WP_Tran_Session::get_customer_token();
            
            if (!$customer_id || !$merchant_id || !$token) {
                WP_Tran_Database::log(
                    $merchant_id,
                    'api_error',
                    'error',
                    'UpdateCustomerProfile AJAX - session data missing',
                    array(
                        'has_customer_id' => !empty($customer_id),
                        'has_merchant_id' => !empty($merchant_id),
                        'has_token' => !empty($token)
                    ),
                    false
                );
                wp_send_json_error(array(
                    'message' => __('Session data is missing. Please log in again.', 'wptran')
                ));
                return;
            }
            
            // Get and sanitize profile data
            // API requires custEmail as minimum, and uses additionalFields for other data
            $profile_data = array();
            
            // Required field - try multiple sources
            if (isset($_POST['custEmail']) && !empty($_POST['custEmail'])) {
                $profile_data['custEmail'] = sanitize_email($_POST['custEmail']);
            } elseif (isset($_POST['email']) && !empty($_POST['email'])) {
                $profile_data['custEmail'] = sanitize_email($_POST['email']);
            } else {
                // Try to get from session
                $customer_data = WP_Tran_Session::get_customer_data();
                if (isset($customer_data['email']) && !empty($customer_data['email'])) {
                    $profile_data['custEmail'] = sanitize_email($customer_data['email']);
                } elseif (isset($customer_data['custEmail']) && !empty($customer_data['custEmail'])) {
                    $profile_data['custEmail'] = sanitize_email($customer_data['custEmail']);
                } else {
                    // Last resort: try to get from accountProfile if we have it stored
                    // This would require storing the full account summary, but for now we'll log and fail gracefully
                    WP_Tran_Database::log(
                        $merchant_id,
                        'api_error',
                        'error',
                        'UpdateCustomerProfile - email not found in POST or session',
                        array(
                            'post_keys' => array_keys($_POST),
                            'session_customer_data_keys' => $customer_data ? array_keys($customer_data) : []
                        ),
                        false
                    );
                }
            }
            
            // Optional fields that go directly in request
            if (isset($_POST['mobileNumber'])) {
                $profile_data['mobileNumber'] = sanitize_text_field($_POST['mobileNumber']);
            }
            if (isset($_POST['phoneNumber'])) {
                $profile_data['phoneNumber'] = sanitize_text_field($_POST['phoneNumber']);
            }
            
            // Additional profile fields (name, address)
            if (isset($_POST['firstName'])) {
                $profile_data['firstName'] = sanitize_text_field($_POST['firstName']);
            }
            if (isset($_POST['lastName'])) {
                $profile_data['lastName'] = sanitize_text_field($_POST['lastName']);
            }
            
            // Address fields - use address1 (not address) to match API
            if (isset($_POST['address'])) {
                $profile_data['address1'] = sanitize_text_field($_POST['address']);
            }
            if (isset($_POST['city'])) {
                $profile_data['city'] = sanitize_text_field($_POST['city']);
            }
            if (isset($_POST['state'])) {
                $profile_data['state'] = sanitize_text_field($_POST['state']);
            }
            if (isset($_POST['zipCode'])) {
                $profile_data['zipCode'] = sanitize_text_field($_POST['zipCode']);
            }
            
            // Communication preferences
            // jQuery sends nested objects with bracket notation (e.g., preferences[allowMarketingEmails])
            $preferences = array();
            
            // Check if preferences is already an array (shouldn't happen with jQuery, but check anyway)
            if (isset($_POST['preferences']) && is_array($_POST['preferences'])) {
                $preferences = array(
                    'allowMarketingEmails' => isset($_POST['preferences']['allowMarketingEmails']) ? filter_var($_POST['preferences']['allowMarketingEmails'], FILTER_VALIDATE_BOOLEAN) : false,
                    'allowMarketingCalls' => isset($_POST['preferences']['allowMarketingCalls']) ? filter_var($_POST['preferences']['allowMarketingCalls'], FILTER_VALIDATE_BOOLEAN) : false,
                    'allowMarketingTexts' => isset($_POST['preferences']['allowMarketingTexts']) ? filter_var($_POST['preferences']['allowMarketingTexts'], FILTER_VALIDATE_BOOLEAN) : false,
                    'allowServicingTexts' => isset($_POST['preferences']['allowServicingTexts']) ? filter_var($_POST['preferences']['allowServicingTexts'], FILTER_VALIDATE_BOOLEAN) : false
                );
            } else {
                // Parse bracket notation keys (jQuery serializes nested objects as preferences[key])
                $pref_keys = array('allowMarketingEmails', 'allowMarketingCalls', 'allowMarketingTexts', 'allowServicingTexts');
                foreach ($pref_keys as $key) {
                    // Check bracket notation first (preferences[allowMarketingEmails])
                    if (isset($_POST["preferences[{$key}]"])) {
                        $preferences[$key] = filter_var($_POST["preferences[{$key}]"], FILTER_VALIDATE_BOOLEAN);
                    }
                    // Then check if it's at root level (shouldn't happen, but fallback)
                    elseif (isset($_POST[$key])) {
                        $preferences[$key] = filter_var($_POST[$key], FILTER_VALIDATE_BOOLEAN);
                    } else {
                        $preferences[$key] = false;
                    }
                }
            }
            
            // Always include preferences object (even if all false)
            $profile_data['preferences'] = $preferences;
            
            // Log what POST data we received
            WP_Tran_Database::log(
                $merchant_id,
                'api_info',
                'info',
                'UpdateCustomerProfile - POST data received',
                array(
                    'post_keys' => array_keys($_POST),
                    'has_firstName' => isset($_POST['firstName']),
                    'has_lastName' => isset($_POST['lastName']),
                    'has_mobileNumber' => isset($_POST['mobileNumber']),
                    'has_phoneNumber' => isset($_POST['phoneNumber']),
                    'has_address' => isset($_POST['address']),
                    'has_city' => isset($_POST['city']),
                    'has_state' => isset($_POST['state']),
                    'has_zipCode' => isset($_POST['zipCode']),
                    'has_preferences' => isset($_POST['preferences']),
                    'preferences_type' => isset($_POST['preferences']) ? gettype($_POST['preferences']) : 'not_set'
                ),
                false
            );
            
            // NOTE: The API may have limitations on which fields can be updated
            // We'll send what we can, but address/name fields may need to be handled separately
            // Only send phone numbers and email at root level for now
            // Address and name fields cannot be updated via this endpoint based on API errors
            
            // Log the profile data being sent (including raw POST data for debugging)
            WP_Tran_Database::log(
                $merchant_id,
                'api_info',
                'info',
                'UpdateCustomerProfile - preparing request',
                array(
                    'customer_id' => $customer_id,
                    'has_custEmail' => isset($profile_data['custEmail']),
                    'has_additionalFields' => !empty($additional_fields),
                    'additionalFields_keys' => !empty($additional_fields) ? array_keys($additional_fields) : [],
                    'additionalFields_values' => !empty($additional_fields) ? $additional_fields : [],
                    'post_keys' => array_keys($_POST),
                    'profile_data_keys' => array_keys($profile_data)
                ),
                false
            );
            
            if (empty($profile_data) || !isset($profile_data['custEmail'])) {
                WP_Tran_Database::log(
                    $merchant_id,
                    'api_error',
                    'error',
                    'UpdateCustomerProfile - email is required',
                    array('profile_data_keys' => array_keys($profile_data)),
                    false
                );
                wp_send_json_error(array(
                    'message' => __('Email is required to update profile.', 'wptran')
                ));
                return;
            }
            
            $api_client = new WP_Tran_API_Client($merchant_id);
            $api_client->set_token($token);
            
            $result = $api_client->update_customer_profile($customer_id, $profile_data);
            
            if ($result['success']) {
                // Update session data if customer data is returned
                if (isset($result['data']['customer'])) {
                    WP_Tran_Session::set('customer_data', $result['data']['customer']);
                }
                
                WP_Tran_Database::log(
                    $merchant_id,
                    'api_info',
                    'info',
                    'UpdateCustomerProfile - success',
                    array('customer_id' => $customer_id),
                    false
                );
                
                wp_send_json_success(array(
                    'message' => __('Profile updated successfully.', 'wptran'),
                    'data' => $result['data']
                ));
            } else {
                WP_Tran_Database::log(
                    $merchant_id,
                    'api_error',
                    'error',
                    'UpdateCustomerProfile - API call failed',
                    array(
                        'customer_id' => $customer_id,
                        'error' => $result['error'],
                        'code' => isset($result['code']) ? $result['code'] : 'unknown'
                    ),
                    false
                );
                
                wp_send_json_error(array(
                    'message' => $result['error'] ?: __('Failed to update profile.', 'wptran'),
                    'code' => isset($result['code']) ? $result['code'] : null
                ));
            }
        } catch (Exception $e) {
            WP_Tran_Database::log(
                null,
                'api_error',
                'error',
                'UpdateCustomerProfile AJAX - PHP exception',
                array(
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ),
                false
            );
            wp_send_json_error(array(
                'message' => __('An error occurred while updating profile.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Get redirect URL after login - always redirect to /portal/
     */
    private function get_redirect_url_after_login() {
        // Always redirect to the portal dashboard
        return WP_Tran_Routes::get_route_url('dashboard');
    }
    
    /**
     * Handle create merchant token (admin only)
     */
    public function handle_create_merchant_token() {
        // Set error handler to catch any fatal errors
        set_error_handler(function($errno, $errstr, $errfile, $errline) {
            WP_Tran_Database::log(
                'unknown',
                'php_error',
                'error',
                'PHP Error in handle_create_merchant_token',
                array(
                    'errno' => $errno,
                    'errstr' => $errstr,
                    'errfile' => $errfile,
                    'errline' => $errline
                ),
                false
            );
            return false; // Let PHP handle it normally
        });
        
        check_ajax_referer('wptran_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array(
                'message' => __('You do not have permission to perform this action.', 'wptran')
            ));
        }
        
        $merchant_id = isset($_POST['merchant_id']) ? sanitize_text_field($_POST['merchant_id']) : '';
        $merchant_secret = isset($_POST['merchant_secret']) ? $_POST['merchant_secret'] : '';
        
        if (empty($merchant_id)) {
            wp_send_json_error(array(
                'message' => __('Merchant ID is required.', 'wptran')
            ));
        }
        
        // Merchant secret is optional - API may not require it
        try {
            $api_client = new WP_Tran_API_Client($merchant_id);
            $result = $api_client->create_merchant_token($merchant_id, $merchant_secret ?: null);
            
            // Ensure result is an array
            if (!is_array($result)) {
                $result = array('success' => false, 'error' => 'Invalid response from API client');
            }
            
            if (isset($result['success']) && $result['success']) {
                // Save merchant ID as default
                update_option('wptran_default_merchant_id', $merchant_id);
                
                // Check if we actually got a token
                if (isset($result['token']) && !empty($result['token'])) {
                    wp_send_json_success(array(
                        'message' => __('Merchant token created successfully.', 'wptran'),
                        'expires_at' => isset($result['expires_at']) ? $result['expires_at'] : null,
                        'token_received' => true
                    ));
                } else {
                    // API call succeeded but no token - this might be expected
                    $message = isset($result['message']) ? $result['message'] : __('API call succeeded but no token returned. Check logs for details.', 'wptran');
                    
                    // Don't include response_data in JSON if it's too large or contains non-serializable data
                    $response_data = null;
                    if (isset($result['response_data'])) {
                        // Only include if it's serializable
                        $test_serialize = @serialize($result['response_data']);
                        if ($test_serialize !== false && strlen($test_serialize) < 10000) {
                            $response_data = $result['response_data'];
                        }
                    }
                    
                    wp_send_json_success(array(
                        'message' => $message,
                        'note' => isset($result['note']) ? $result['note'] : null,
                        'token_received' => false,
                        'response_data' => $response_data
                    ));
                }
            } else {
                wp_send_json_error(array(
                    'message' => isset($result['error']) ? $result['error'] : __('Failed to create merchant token.', 'wptran'),
                    'code' => isset($result['code']) ? $result['code'] : null
                ));
            }
        } catch (Exception $e) {
            // Log the exception
            WP_Tran_Database::log(
                $merchant_id,
                'api_error',
                'error',
                'Exception in handle_create_merchant_token: ' . $e->getMessage(),
                array(
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => $e->getTraceAsString()
                ),
                false
            );
            
            wp_send_json_error(array(
                'message' => __('An error occurred: ', 'wptran') . $e->getMessage()
            ));
        } finally {
            // Restore error handler
            restore_error_handler();
        }
    }
    
    /**
     * Handle get account history
     */
    public function handle_get_account_history() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'wptran_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wptran')));
            return;
        }
        
        // Check authentication
        $auth_check = $this->check_authentication();
        if (!$auth_check['authenticated']) {
            wp_send_json_error($auth_check);
            return;
        }
        
        $merchant_id = get_option('wptran_default_merchant_id');
        $token = WP_Tran_Session::get('customer_token');
        $customer_id = WP_Tran_Session::get('customer_id');
        
        $include_loan_history = isset($_POST['include_loan_history']) ? filter_var($_POST['include_loan_history'], FILTER_VALIDATE_BOOLEAN) : true;
        $include_payment_history = isset($_POST['include_payment_history']) ? filter_var($_POST['include_payment_history'], FILTER_VALIDATE_BOOLEAN) : true;
        
        try {
            $api_client = new WP_Tran_API_Client($merchant_id);
            $api_client->set_token($token);
            
            $result = $api_client->get_account_history($include_loan_history, $include_payment_history);
            
            if ($result['success']) {
                wp_send_json_success($result['data']);
            } else {
                wp_send_json_error(array(
                    'message' => $result['error'] ?: __('Failed to retrieve account history.', 'wptran')
                ));
            }
        } catch (Exception $e) {
            WP_Tran_Database::log(
                $merchant_id,
                'api_error',
                'error',
                'Exception in handle_get_account_history: ' . $e->getMessage(),
                array('file' => $e->getFile(), 'line' => $e->getLine()),
                false
            );
            wp_send_json_error(array(
                'message' => __('An error occurred while retrieving account history.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Handle get payment information
     */
    public function handle_get_payment() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'wptran_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wptran')));
            return;
        }
        
        // Check authentication
        $auth_check = $this->check_authentication();
        if (!$auth_check['authenticated']) {
            wp_send_json_error($auth_check);
            return;
        }
        
        $merchant_id = get_option('wptran_default_merchant_id');
        $token = WP_Tran_Session::get('customer_token');
        
        $payment_date = isset($_POST['payment_date']) ? sanitize_text_field($_POST['payment_date']) : date('Y-m-d\TH:i:s');
        $payment_mode_code = isset($_POST['payment_mode_code']) ? sanitize_text_field($_POST['payment_mode_code']) : 'A'; // A = ACH, C = Card
        $delete_pending_transactions = isset($_POST['delete_pending_transactions']) ? filter_var($_POST['delete_pending_transactions'], FILTER_VALIDATE_BOOLEAN) : false;
        
        try {
            $api_client = new WP_Tran_API_Client($merchant_id);
            $api_client->set_token($token);
            
            $result = $api_client->get_payment($payment_date, $payment_mode_code, $delete_pending_transactions);
            
            if ($result['success']) {
                wp_send_json_success($result['data']);
            } else {
                wp_send_json_error(array(
                    'message' => $result['error'] ?: __('Failed to retrieve payment information.', 'wptran')
                ));
            }
        } catch (Exception $e) {
            WP_Tran_Database::log(
                $merchant_id,
                'api_error',
                'error',
                'Exception in handle_get_payment: ' . $e->getMessage(),
                array('file' => $e->getFile(), 'line' => $e->getLine()),
                false
            );
            wp_send_json_error(array(
                'message' => __('An error occurred while retrieving payment information.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Handle post payment
     */
    public function handle_post_payment() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'wptran_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wptran')));
            return;
        }
        
        // Check authentication
        $auth_check = $this->check_authentication();
        if (!$auth_check['authenticated']) {
            wp_send_json_error($auth_check);
            return;
        }
        
        $merchant_id = get_option('wptran_default_merchant_id');
        $token = WP_Tran_Session::get('customer_token');
        
        // Build payment data from POST
        $post_payments = array();
        
        // Check for applNo at root level as fallback (in case it's not in post_payments array)
        $root_appl_no = isset($_POST['applNo']) ? intval($_POST['applNo']) : 0;
        
        // Handle post_payments - could be JSON string or array
        $post_payments_raw = isset($_POST['post_payments']) ? $_POST['post_payments'] : null;
        if (is_string($post_payments_raw)) {
            // Try to decode JSON string
            $decoded = json_decode($post_payments_raw, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $post_payments_raw = $decoded;
            }
        }
        
        if (isset($post_payments_raw) && is_array($post_payments_raw)) {
            foreach ($post_payments_raw as $payment) {
                // Get applNo from payment array (camelCase)
                $appl_no = isset($payment['applNo']) ? intval($payment['applNo']) : 0;
                
                // If appl_no is missing from payment array, try root level
                if ($appl_no <= 0 && $root_appl_no > 0) {
                    $appl_no = $root_appl_no;
                }
                
                // If still no applNo, try to get from account summary
                if ($appl_no <= 0) {
                    try {
                        $api_client_temp = new WP_Tran_API_Client($merchant_id);
                        $api_client_temp->set_token($token);
                        $summary_result = $api_client_temp->get_summary();
                        if ($summary_result['success'] && isset($summary_result['data']['accountHeader']['applNo'])) {
                            $appl_no = intval($summary_result['data']['accountHeader']['applNo']);
                        }
                    } catch (Exception $e) {
                        // Log but continue
                        WP_Tran_Database::log($merchant_id, 'api_info', 'info', 'Failed to fetch applNo from summary: ' . $e->getMessage(), array(), false);
                    }
                }
                
                // Log for debugging
                WP_Tran_Database::log(
                    $merchant_id,
                    'api_info',
                    'info',
                    'Processing payment - applNo received',
                    array(
                        'applNo_from_payment' => isset($payment['applNo']) ? $payment['applNo'] : 'not set',
                        'applNo_from_root' => $root_appl_no,
                        'applNo_final' => $appl_no,
                        'payment_date' => isset($payment['payment_date']) ? $payment['payment_date'] : '',
                        'payment_amount' => isset($payment['payment_amount']) ? $payment['payment_amount'] : ''
                    ),
                    false
                );
                
                // Validate applNo is not zero
                if ($appl_no <= 0) {
                    wp_send_json_error(array(
                        'message' => __('Application number is required and must be valid.', 'wptran'),
                        'errors' => array('Application number is missing or invalid. Please refresh the page and try again.')
                    ));
                    return;
                }
                
                // Try sending as integer first (most APIs expect numeric IDs as integers)
                // But ensure it's a proper integer, not a string
                $post_payments[] = array(
                    'applNo' => intval($appl_no), // Ensure it's an integer, not string
                    'paymentDate' => isset($payment['payment_date']) ? sanitize_text_field($payment['payment_date']) : '',
                    'paymentAmount' => isset($payment['payment_amount']) ? floatval($payment['payment_amount']) : 0
                );
            }
        } else {
            // If post_payments is not an array, try to create one from root level data
            if ($root_appl_no > 0 && isset($_POST['payment_amount']) && isset($_POST['payment_date'])) {
                $post_payments[] = array(
                    'applNo' => intval($root_appl_no), // Ensure it's an integer
                    'paymentDate' => sanitize_text_field($_POST['payment_date']),
                    'paymentAmount' => floatval($_POST['payment_amount'])
                );
            } elseif (isset($_POST['payment_amount']) && isset($_POST['payment_date'])) {
                // Try to get applNo from account summary if not provided
                try {
                    $api_client_temp = new WP_Tran_API_Client($merchant_id);
                    $api_client_temp->set_token($token);
                    $summary_result = $api_client_temp->get_summary();
                    if ($summary_result['success'] && isset($summary_result['data']['accountHeader']['applNo'])) {
                        $appl_no_from_summary = intval($summary_result['data']['accountHeader']['applNo']);
                        if ($appl_no_from_summary > 0) {
                            $post_payments[] = array(
                                'applNo' => $appl_no_from_summary,
                                'paymentDate' => sanitize_text_field($_POST['payment_date']),
                                'paymentAmount' => floatval($_POST['payment_amount'])
                            );
                        }
                    }
                } catch (Exception $e) {
                    // Log but continue
                    WP_Tran_Database::log($merchant_id, 'api_info', 'info', 'Failed to fetch applNo from summary: ' . $e->getMessage(), array(), false);
                }
            }
        }
        
        // Validate we have at least one payment
        if (empty($post_payments)) {
            wp_send_json_error(array(
                'message' => __('At least one payment is required.', 'wptran')
            ));
            return;
        }
        
        // Get applNo from the first payment (if available) to include at root level as well
        $root_appl_no_for_api = 0;
        if (!empty($post_payments) && isset($post_payments[0]['applNo'])) {
            $root_appl_no_for_api = intval($post_payments[0]['applNo']);
        } elseif ($root_appl_no > 0) {
            $root_appl_no_for_api = $root_appl_no;
        }
        
        $payment_data = array(
            'paymentModeCode' => isset($_POST['payment_mode_code']) ? sanitize_text_field($_POST['payment_mode_code']) : '',
            'paymentTypeCode' => isset($_POST['payment_type_code']) ? sanitize_text_field($_POST['payment_type_code']) : '',
            'postPayments' => $post_payments
        );
        
        // Some APIs might expect applNo at root level as well - add it if we have it
        // (This is a fallback in case the API requires it at root level)
        if ($root_appl_no_for_api > 0) {
            $payment_data['applNo'] = $root_appl_no_for_api;
        }
        
        // Log the final payment data being sent (without sensitive info)
        WP_Tran_Database::log(
            $merchant_id,
            'api_info',
            'info',
            'Sending payment to API',
            array(
                'paymentModeCode' => $payment_data['paymentModeCode'],
                'paymentTypeCode' => $payment_data['paymentTypeCode'],
                'postPayments_count' => count($payment_data['postPayments']),
                'first_payment_applNo' => isset($payment_data['postPayments'][0]['applNo']) ? $payment_data['postPayments'][0]['applNo'] : 'missing',
                'first_payment_amount' => isset($payment_data['postPayments'][0]['paymentAmount']) ? $payment_data['postPayments'][0]['paymentAmount'] : 'missing'
            ),
            false
        );
        
        // Optional fields: existing account ID or new bank/card details
        if (isset($_POST['account_id']) && $_POST['account_id'] !== '') {
            $payment_data['accountID'] = intval($_POST['account_id']);
        }
        if (isset($_POST['routing_number']) && $_POST['routing_number'] !== '') {
            $payment_data['routingNumber'] = sanitize_text_field($_POST['routing_number']);
        }
        if (isset($_POST['account_number']) && $_POST['account_number'] !== '') {
            $payment_data['accountNumber'] = sanitize_text_field($_POST['account_number']);
        }
        if (isset($_POST['account_type_code'])) {
            $payment_data['accountTypeCode'] = sanitize_text_field($_POST['account_type_code']);
        }
        if (isset($_POST['card_number']) && $_POST['card_number'] !== '') {
            $payment_data['cardNumber'] = sanitize_text_field($_POST['card_number']);
        }
        if (isset($_POST['card_expiration_date']) && $_POST['card_expiration_date'] !== '') {
            $payment_data['cardExpirationDate'] = sanitize_text_field($_POST['card_expiration_date']);
        }
        if (isset($_POST['card_verification_code']) && $_POST['card_verification_code'] !== '') {
            $payment_data['cardVerificationCode'] = sanitize_text_field($_POST['card_verification_code']);
        }
        if (isset($_POST['update_bank_account'])) {
            $payment_data['updateBankAccount'] = filter_var($_POST['update_bank_account'], FILTER_VALIDATE_BOOLEAN);
        }
        if (isset($_POST['note'])) {
            $payment_data['note'] = sanitize_text_field($_POST['note']);
        }
        
        try {
            $api_client = new WP_Tran_API_Client($merchant_id);
            $api_client->set_token($token);
            
            $result = $api_client->post_payment($payment_data);
            
            if ($result['success']) {
                wp_send_json_success(array(
                    'message' => __('Payment submitted successfully.', 'wptran'),
                    'data' => $result['data']
                ));
            } else {
                wp_send_json_error(array(
                    'message' => $result['error'] ?: __('Payment failed.', 'wptran'),
                    'errors' => isset($result['errors']) ? $result['errors'] : array(),
                    'warnings' => isset($result['warnings']) ? $result['warnings'] : array()
                ));
            }
        } catch (Exception $e) {
            WP_Tran_Database::log(
                $merchant_id,
                'api_error',
                'error',
                'Exception in handle_post_payment: ' . $e->getMessage(),
                array('file' => $e->getFile(), 'line' => $e->getLine()),
                false
            );
            wp_send_json_error(array(
                'message' => __('An error occurred while processing payment.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Handle get documents
     */
    public function handle_get_documents() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'wptran_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wptran')));
            return;
        }
        
        $appl_no = isset($_POST['applNo']) ? intval($_POST['applNo']) : 0;
        
        if ($appl_no <= 0) {
            wp_send_json_error(array('message' => __('Application number is required.', 'wptran')));
            return;
        }
        
        // For public e-signature flow, allow access without auth when applNo is provided
        // Check if user is authenticated (optional for public e-signature)
        $is_authenticated = WP_Tran_Session::is_authenticated();
        $token = null;
        if ($is_authenticated) {
        $token = WP_Tran_Session::get('customer_token');
        }
        
        $merchant_id = get_option('wptran_default_merchant_id');
        $payment_type = isset($_POST['payment_type']) ? sanitize_text_field($_POST['payment_type']) : null;
        $pdf_only = isset($_POST['pdf_only']) ? filter_var($_POST['pdf_only'], FILTER_VALIDATE_BOOLEAN) : false;
        
        try {
            $api_client = new WP_Tran_API_Client($merchant_id);
            if ($token) {
            $api_client->set_token($token);
            }
            // Note: API call may fail if authentication is required by the API
            // This is expected for public e-signature flow - the API will return an error
            // which we'll handle gracefully
            
            $result = $api_client->get_documents($appl_no, $payment_type, $pdf_only);
            
            if ($result['success']) {
                wp_send_json_success($result['data']);
            } else {
                wp_send_json_error(array(
                    'message' => $result['error'] ?: __('Failed to retrieve documents.', 'wptran')
                ));
            }
        } catch (Exception $e) {
            WP_Tran_Database::log(
                $merchant_id,
                'api_error',
                'error',
                'Exception in handle_get_documents: ' . $e->getMessage(),
                array('file' => $e->getFile(), 'line' => $e->getLine()),
                false
            );
            wp_send_json_error(array(
                'message' => __('An error occurred while retrieving documents.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Handle post transaction (request draw)
     */
    public function handle_post_transaction() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'wptran_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wptran')));
            return;
        }
        
        $auth_check = $this->check_authentication();
        if (!$auth_check['authenticated']) {
            wp_send_json_error($auth_check);
            return;
        }
        
        $merchant_id = get_option('wptran_default_merchant_id');
        $token = WP_Tran_Session::get('customer_token');
        
        $transaction_amount = isset($_POST['transaction_amount']) ? floatval($_POST['transaction_amount']) : 0;
        $transaction_date = isset($_POST['transaction_date']) ? sanitize_text_field($_POST['transaction_date']) : date('Y-m-d\TH:i:s');
        $transaction_code = isset($_POST['transaction_code']) ? sanitize_text_field($_POST['transaction_code']) : '';
        $is_same_day = isset($_POST['is_same_day']) ? filter_var($_POST['is_same_day'], FILTER_VALIDATE_BOOLEAN) : false;
        $appl_no = isset($_POST['applNo']) ? intval($_POST['applNo']) : 
                  (isset($_POST['applNo']) ? intval($_POST['applNo']) : 0);
        
        if ($transaction_amount <= 0 || empty($transaction_code)) {
            wp_send_json_error(array('message' => __('Transaction amount and code are required.', 'wptran')));
            return;
        }
        
        // If applNo not provided, try to get from account summary
        if ($appl_no <= 0) {
            try {
                $api_client_temp = new WP_Tran_API_Client($merchant_id);
                $api_client_temp->set_token($token);
                $summary_result = $api_client_temp->get_summary();
                if ($summary_result['success'] && isset($summary_result['data']['accountHeader']['applNo'])) {
                    $appl_no = intval($summary_result['data']['accountHeader']['applNo']);
                }
            } catch (Exception $e) {
                // Log but continue
                WP_Tran_Database::log($merchant_id, 'api_info', 'info', 'Failed to fetch applNo for transaction: ' . $e->getMessage(), array(), false);
            }
        }
        
        try {
            $api_client = new WP_Tran_API_Client($merchant_id);
            $api_client->set_token($token);
            
            // PostTransaction may need applNo - check API documentation
            // For now, pass it if available (even if API doesn't require it, it might help)
            $result = $api_client->post_transaction($transaction_amount, $transaction_date, $transaction_code, $is_same_day, $appl_no);
            
            if ($result['success']) {
                wp_send_json_success(array(
                    'message' => __('Transaction submitted successfully.', 'wptran'),
                    'data' => $result['data']
                ));
            } else {
                wp_send_json_error(array(
                    'message' => $result['error'] ?: __('Transaction failed.', 'wptran')
                ));
            }
        } catch (Exception $e) {
            WP_Tran_Database::log($merchant_id, 'api_error', 'error', 'Exception in handle_post_transaction: ' . $e->getMessage(), array(), false);
            wp_send_json_error(array(
                'message' => __('An error occurred while processing transaction.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Handle get transaction details
     */
    public function handle_get_transaction() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'wptran_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wptran')));
            return;
        }
        
        $auth_check = $this->check_authentication();
        if (!$auth_check['authenticated']) {
            wp_send_json_error($auth_check);
            return;
        }
        
        $merchant_id = get_option('wptran_default_merchant_id');
        $token = WP_Tran_Session::get('customer_token');
        
        $transaction_id = isset($_POST['transaction_id']) ? sanitize_text_field($_POST['transaction_id']) : '';
        
        if (empty($transaction_id)) {
            wp_send_json_error(array('message' => __('Transaction ID is required.', 'wptran')));
            return;
        }
        
        try {
            $api_client = new WP_Tran_API_Client($merchant_id);
            $api_client->set_token($token);
            
            $result = $api_client->get_transaction($transaction_id);
            
            if ($result['success']) {
                wp_send_json_success($result['data']);
            } else {
                wp_send_json_error(array(
                    'message' => $result['error'] ?: __('Failed to retrieve transaction.', 'wptran')
                ));
            }
        } catch (Exception $e) {
            WP_Tran_Database::log($merchant_id, 'api_error', 'error', 'Exception in handle_get_transaction: ' . $e->getMessage(), array(), false);
            wp_send_json_error(array(
                'message' => __('An error occurred while retrieving transaction.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Handle get applications
     */
    public function handle_get_applications() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'wptran_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wptran')));
            return;
        }
        
        $auth_check = $this->check_authentication();
        if (!$auth_check['authenticated']) {
            wp_send_json_error($auth_check);
            return;
        }
        
        $merchant_id = get_option('wptran_default_merchant_id');
        $token = WP_Tran_Session::get('customer_token');
        
        try {
            $api_client = new WP_Tran_API_Client($merchant_id);
            $api_client->set_token($token);
            
            $result = $api_client->get_applications();
            
            // Log the API response for debugging
            WP_Tran_Database::log($merchant_id, 'get_applications', 'info', 'API response received', array(
                'success' => $result['success'],
                'data_structure' => is_array($result['data']) ? 'array with ' . count($result['data']) . ' items' : gettype($result['data']),
                'has_applications_key' => isset($result['data']['applications']),
                'error' => isset($result['error']) ? $result['error'] : null
            ), true);
            
            if ($result['success']) {
                // Ensure we're sending the data in the expected format
                $data = $result['data'];
                
                // If data is an array directly, wrap it
                if (is_array($data) && !isset($data['applications'])) {
                    // Check if it's an array of applications or something else
                    if (count($data) > 0 && (isset($data[0]['applNo']) || isset($data[0]['applicationNumber']))) {
                        $data = array('applications' => $data);
                    }
                }
                
                wp_send_json_success($data);
            } else {
                wp_send_json_error(array(
                    'message' => $result['error'] ?: __('Failed to retrieve applications.', 'wptran')
                ));
            }
        } catch (Exception $e) {
            WP_Tran_Database::log($merchant_id, 'api_error', 'error', 'Exception in handle_get_applications: ' . $e->getMessage(), array(), false);
            wp_send_json_error(array(
                'message' => __('An error occurred while retrieving applications.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Handle update application
     */
    public function handle_update_application() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'wptran_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wptran')));
            return;
        }
        
        $auth_check = $this->check_authentication();
        if (!$auth_check['authenticated']) {
            wp_send_json_error($auth_check);
            return;
        }
        
        $merchant_id = get_option('wptran_default_merchant_id');
        $token = WP_Tran_Session::get('customer_token');
        
        $requested_draw_amount = isset($_POST['requested_draw_amount']) ? floatval($_POST['requested_draw_amount']) : 0;
        
        if ($requested_draw_amount <= 0) {
            wp_send_json_error(array('message' => __('Requested draw amount must be greater than zero.', 'wptran')));
            return;
        }
        
        try {
            $api_client = new WP_Tran_API_Client($merchant_id);
            $api_client->set_token($token);
            
            $result = $api_client->update_application($requested_draw_amount);
            
            if ($result['success']) {
                wp_send_json_success(array(
                    'message' => __('Application updated successfully.', 'wptran'),
                    'data' => $result['data']
                ));
            } else {
                wp_send_json_error(array(
                    'message' => $result['error'] ?: __('Failed to update application.', 'wptran')
                ));
            }
        } catch (Exception $e) {
            WP_Tran_Database::log($merchant_id, 'api_error', 'error', 'Exception in handle_update_application: ' . $e->getMessage(), array(), false);
            wp_send_json_error(array(
                'message' => __('An error occurred while updating application.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Handle void application
     */
    public function handle_void_application() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'wptran_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wptran')));
            return;
        }
        
        $auth_check = $this->check_authentication();
        if (!$auth_check['authenticated']) {
            wp_send_json_error($auth_check);
            return;
        }
        
        $merchant_id = get_option('wptran_default_merchant_id');
        $token = WP_Tran_Session::get('customer_token');
        
        $void_reason = isset($_POST['void_reason']) ? sanitize_text_field($_POST['void_reason']) : null;
        
        try {
            $api_client = new WP_Tran_API_Client($merchant_id);
            $api_client->set_token($token);
            
            $result = $api_client->void_application($void_reason);
            
            if ($result['success']) {
                wp_send_json_success(array(
                    'message' => __('Application voided successfully.', 'wptran'),
                    'data' => $result['data']
                ));
            } else {
                wp_send_json_error(array(
                    'message' => $result['error'] ?: __('Failed to void application.', 'wptran')
                ));
            }
        } catch (Exception $e) {
            WP_Tran_Database::log($merchant_id, 'api_error', 'error', 'Exception in handle_void_application: ' . $e->getMessage(), array(), false);
            wp_send_json_error(array(
                'message' => __('An error occurred while voiding application.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Handle save note
     */
    public function handle_save_note() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'wptran_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wptran')));
            return;
        }
        
        $auth_check = $this->check_authentication();
        if (!$auth_check['authenticated']) {
            wp_send_json_error($auth_check);
            return;
        }
        
        $merchant_id = get_option('wptran_default_merchant_id');
        $token = WP_Tran_Session::get('customer_token');
        
        $note = isset($_POST['note']) ? sanitize_textarea_field($_POST['note']) : '';
        $is_urgent = isset($_POST['is_urgent']) ? filter_var($_POST['is_urgent'], FILTER_VALIDATE_BOOLEAN) : false;
        
        if (empty($note) || strlen($note) < 3) {
            wp_send_json_error(array('message' => __('Note must be at least 3 characters long.', 'wptran')));
            return;
        }
        
        try {
            $api_client = new WP_Tran_API_Client($merchant_id);
            $api_client->set_token($token);
            
            $result = $api_client->save_note($note, $is_urgent);
            
            if ($result['success']) {
                // Also save to local database for display
                $customer_id = WP_Tran_Session::get_customer_id();
                if ($customer_id) {
                    $save_result = WP_Tran_Database::save_note($merchant_id, $customer_id, $note, $is_urgent);
                    
                    // Log the save operation
                    WP_Tran_Database::log(
                        $merchant_id,
                        $save_result ? 'api_info' : 'api_error',
                        $save_result ? 'info' : 'error',
                        'Note saved to local database',
                        array(
                            'customer_id' => $customer_id,
                            'note_length' => strlen($note),
                            'is_urgent' => $is_urgent,
                            'save_result' => $save_result
                        ),
                        false
                    );
                } else {
                    // Log if customer_id is missing
                    WP_Tran_Database::log(
                        $merchant_id,
                        'api_error',
                        'error',
                        'Note saved to API but customer_id not found in session',
                        array('merchant_id' => $merchant_id),
                        false
                    );
                }
                
                wp_send_json_success(array(
                    'message' => __('Note saved successfully.', 'wptran'),
                    'data' => $result['data']
                ));
            } else {
                wp_send_json_error(array(
                    'message' => $result['error'] ?: __('Failed to save note.', 'wptran')
                ));
            }
        } catch (Exception $e) {
            WP_Tran_Database::log($merchant_id, 'api_error', 'error', 'Exception in handle_save_note: ' . $e->getMessage(), array(), false);
            wp_send_json_error(array(
                'message' => __('An error occurred while saving note.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Handle get notes
     */
    public function handle_get_notes() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'wptran_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wptran')));
            return;
        }
        
        $auth_check = $this->check_authentication();
        if (!$auth_check['authenticated']) {
            wp_send_json_error($auth_check);
            return;
        }
        
        $merchant_id = get_option('wptran_default_merchant_id');
        $customer_id = WP_Tran_Session::get_customer_id();
        
        if (!$customer_id) {
            wp_send_json_error(array('message' => __('Customer ID not found.', 'wptran')));
            return;
        }
        
        try {
            $notes = WP_Tran_Database::get_notes($merchant_id, $customer_id, 50);
            
            // Log retrieval for debugging
            WP_Tran_Database::log(
                $merchant_id,
                'api_info',
                'info',
                'Retrieved notes from database',
                array(
                    'customer_id' => $customer_id,
                    'notes_count' => count($notes)
                ),
                false
            );
            
            // Format notes for frontend
            $formatted_notes = array();
            if (is_array($notes) && count($notes) > 0) {
                foreach ($notes as $note) {
                    // Handle both object and array formats
                    $note_id = is_object($note) ? $note->id : (isset($note['id']) ? $note['id'] : null);
                    $note_text = is_object($note) ? $note->note : (isset($note['note']) ? $note['note'] : '');
                    $note_urgent = is_object($note) ? (bool)$note->is_urgent : (isset($note['is_urgent']) ? (bool)$note['is_urgent'] : false);
                    $note_date = is_object($note) ? $note->created_at : (isset($note['created_at']) ? $note['created_at'] : '');
                    
                    $formatted_notes[] = array(
                        'id' => $note_id,
                        'note' => $note_text,
                        'is_urgent' => $note_urgent,
                        'created_at' => $note_date
                    );
                }
            }
            
            wp_send_json_success(array(
                'notes' => $formatted_notes,
                'count' => count($formatted_notes)
            ));
        } catch (Exception $e) {
            WP_Tran_Database::log($merchant_id, 'api_error', 'error', 'Exception in handle_get_notes: ' . $e->getMessage(), array(), false);
            wp_send_json_error(array(
                'message' => __('An error occurred while retrieving notes.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Handle contact us
     */
    public function handle_contact_us() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'wptran_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wptran')));
            return;
        }
        
        $auth_check = $this->check_authentication();
        if (!$auth_check['authenticated']) {
            wp_send_json_error($auth_check);
            return;
        }
        
        $merchant_id = get_option('wptran_default_merchant_id');
        $token = WP_Tran_Session::get('customer_token');
        
        $contact_data = array(
            'firstName' => isset($_POST['first_name']) ? sanitize_text_field($_POST['first_name']) : '',
            'lastName' => isset($_POST['last_name']) ? sanitize_text_field($_POST['last_name']) : '',
            'contactEmail' => isset($_POST['contact_email']) ? sanitize_email($_POST['contact_email']) : '',
            'messageCategory' => isset($_POST['message_category']) ? sanitize_text_field($_POST['message_category']) : '',
            'messageBody' => isset($_POST['message_body']) ? sanitize_textarea_field($_POST['message_body']) : ''
        );
        
        if (isset($_POST['contact_phone'])) {
            $contact_data['contactPhone'] = sanitize_text_field($_POST['contact_phone']);
        }
        
        // Validation
        if (empty($contact_data['firstName']) || empty($contact_data['lastName']) || 
            empty($contact_data['contactEmail']) || empty($contact_data['messageCategory']) || 
            empty($contact_data['messageBody'])) {
            wp_send_json_error(array('message' => __('All required fields must be filled.', 'wptran')));
            return;
        }
        
        try {
            $api_client = new WP_Tran_API_Client($merchant_id);
            $api_client->set_token($token);
            
            $result = $api_client->contact_us($contact_data);
            
            if ($result['success']) {
                wp_send_json_success(array(
                    'message' => __('Message sent successfully.', 'wptran'),
                    'data' => $result['data']
                ));
            } else {
                wp_send_json_error(array(
                    'message' => $result['error'] ?: __('Failed to send message.', 'wptran')
                ));
            }
        } catch (Exception $e) {
            WP_Tran_Database::log($merchant_id, 'api_error', 'error', 'Exception in handle_contact_us: ' . $e->getMessage(), array(), false);
            wp_send_json_error(array(
                'message' => __('An error occurred while sending message.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Check authentication helper
     */
    private function check_authentication() {
        if (!WP_Tran_Session::is_authenticated()) {
            return array(
                'authenticated' => false,
                'message' => __('You must be logged in to perform this action.', 'wptran')
            );
        }
        
        $customer_id = WP_Tran_Session::get('customer_id');
        $merchant_id = WP_Tran_Session::get('merchant_id');
        $token = WP_Tran_Session::get('customer_token');
        
        if (!$customer_id || !$merchant_id || !$token) {
            return array(
                'authenticated' => false,
                'message' => __('Session data is missing. Please log in again.', 'wptran')
            );
        }
        
        return array('authenticated' => true);
    }
    
    /**
     * Handle save signatures
     */
    public function handle_save_signatures() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'wptran_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wptran')));
            return;
        }
        
        // For public e-signature flow, allow access without auth
        // Check if user is authenticated (optional for public e-signature)
        $is_authenticated = WP_Tran_Session::is_authenticated();
        $token = null;
        if ($is_authenticated) {
            $token = WP_Tran_Session::get('customer_token');
        }
        
        $merchant_id = get_option('wptran_default_merchant_id');
        
        // Get signatures data
        $signatures_data = isset($_POST['signatures_data']) ? $_POST['signatures_data'] : array();
        $payment_method_id = isset($_POST['payment_method_id']) ? intval($_POST['payment_method_id']) : null;
        $is_military_personnel = isset($_POST['is_military_personnel']) ? filter_var($_POST['is_military_personnel'], FILTER_VALIDATE_BOOLEAN) : false;
        
        // Validate signatures data
        if (empty($signatures_data) || !is_array($signatures_data)) {
            wp_send_json_error(array('message' => __('Signatures data is required.', 'wptran')));
            return;
        }
        
        // Validate each signature
        foreach ($signatures_data as $signature) {
            if (empty($signature['documentId']) || empty($signature['eSignatureText']) || empty($signature['eSignatureIPAddress']) || empty($signature['eSignatureDate'])) {
                wp_send_json_error(array('message' => __('All signature fields are required (documentId, eSignatureText, eSignatureIPAddress, eSignatureDate).', 'wptran')));
                return;
            }
        }
        
        try {
            $api_client = new WP_Tran_API_Client($merchant_id);
            if ($token) {
                $api_client->set_token($token);
            }
            // Note: API call may fail if authentication is required by the API
            // This is expected for public e-signature flow - the API will return an error
            // which we'll handle gracefully
            
            $result = $api_client->save_signatures($signatures_data, $payment_method_id, $is_military_personnel);
            
            // If signatures saved successfully, also update marketing preferences and other settings
            if ($result['success']) {
                // Update marketing preferences if provided
                $allow_marketing_emails = isset($_POST['allow_marketing_emails']) ? filter_var($_POST['allow_marketing_emails'], FILTER_VALIDATE_BOOLEAN) : null;
                $allow_marketing_calls = isset($_POST['allow_marketing_calls']) ? filter_var($_POST['allow_marketing_calls'], FILTER_VALIDATE_BOOLEAN) : null;
                $allow_marketing_texts = isset($_POST['allow_marketing_texts']) ? filter_var($_POST['allow_marketing_texts'], FILTER_VALIDATE_BOOLEAN) : null;
                
                if ($allow_marketing_emails !== null || $allow_marketing_calls !== null || $allow_marketing_texts !== null) {
                    // Get customer ID and email from session or account summary
                    $customer_id = null;
                    $customer_email = null;
                    $customer_data = WP_Tran_Session::get('customer_data');
                    if ($customer_data) {
                        $customer_id = isset($customer_data['custId']) ? $customer_data['custId'] : (isset($customer_data['customerId']) ? $customer_data['customerId'] : null);
                        $customer_email = isset($customer_data['custEmail']) ? $customer_data['custEmail'] : (isset($customer_data['email']) ? $customer_data['email'] : null);
                    }
                    
                    // If not in session, get from account summary
                    if (!$customer_id || !$customer_email) {
                        $summary_result = $api_client->get_summary();
                        if ($summary_result['success'] && $summary_result['data']) {
                            if (!$customer_id && isset($summary_result['data']['accountProfile']['custId'])) {
                                $customer_id = $summary_result['data']['accountProfile']['custId'];
                            }
                            if (!$customer_email && isset($summary_result['data']['accountProfile']['custEmail'])) {
                                $customer_email = $summary_result['data']['accountProfile']['custEmail'];
                            }
                        }
                    }
                    
                    // Update profile with marketing preferences
                    if ($customer_id && $customer_email) {
                        $update_data = array(
                            'custEmail' => $customer_email,
                            'preferences' => array()
                        );
                        if ($allow_marketing_emails !== null) {
                            $update_data['preferences']['allowMarketingEmails'] = $allow_marketing_emails;
                        }
                        if ($allow_marketing_calls !== null) {
                            $update_data['preferences']['allowMarketingCalls'] = $allow_marketing_calls;
                        }
                        if ($allow_marketing_texts !== null) {
                            $update_data['preferences']['allowMarketingTexts'] = $allow_marketing_texts;
                        }
                        
                        // Update profile (non-blocking - don't fail if this fails)
                        try {
                            $api_client->update_customer_profile($customer_id, $update_data);
                        } catch (Exception $e) {
                            // Log but don't fail the signature save
                            WP_Tran_Database::log($merchant_id, 'api_info', 'info', 'Failed to update marketing preferences after signature save: ' . $e->getMessage(), array(), false);
                        }
                    }
                }
                
                // Update application with requested draw amount if provided
                $requested_draw_amount = isset($_POST['requested_draw_amount']) ? floatval($_POST['requested_draw_amount']) : null;
                if ($requested_draw_amount !== null && $requested_draw_amount > 0) {
                    try {
                        $api_client->update_application($requested_draw_amount);
                    } catch (Exception $e) {
                        // Log but don't fail the signature save
                        WP_Tran_Database::log($merchant_id, 'api_info', 'info', 'Failed to update requested draw amount: ' . $e->getMessage(), array(), false);
                    }
                }
                
                wp_send_json_success(array(
                    'message' => __('Signatures and preferences saved successfully.', 'wptran'),
                    'data' => $result['data']
                ));
            } else {
                wp_send_json_error(array(
                    'message' => $result['error'] ?: __('Failed to save signatures.', 'wptran')
                ));
            }
        } catch (Exception $e) {
            WP_Tran_Database::log($merchant_id, 'api_error', 'error', 'Exception in handle_save_signatures: ' . $e->getMessage(), array(), false);
            wp_send_json_error(array(
                'message' => __('An error occurred while saving signatures.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Handle send SMS OTP
     */
    public function handle_send_sms_otp() {
        check_ajax_referer('wptran_nonce', 'nonce');
        
        $phone_number = isset($_POST['phone_number']) ? sanitize_text_field($_POST['phone_number']) : '';
        $client_context = isset($_POST['client_context']) ? sanitize_text_field($_POST['client_context']) : null;
        $cust_id = isset($_POST['cust_id']) ? sanitize_text_field($_POST['cust_id']) : null;
        
        if (empty($phone_number)) {
            wp_send_json_error(array(
                'message' => __('Phone number is required.', 'wptran')
            ));
            return;
        }
        
        $merchant_id = get_option('wptran_default_merchant_id');
        $token = WP_Tran_Session::get('customer_token');
        
        try {
            $api_client = new WP_Tran_API_Client($merchant_id);
            if ($token) {
                $api_client->set_token($token);
            }
            
            $result = $api_client->send_sms_otp($phone_number, $client_context, $cust_id);
            
            if ($result['success']) {
                wp_send_json_success(array(
                    'message' => __('OTP code sent successfully.', 'wptran'),
                    'data' => $result['data']
                ));
            } else {
                wp_send_json_error(array(
                    'message' => $result['error'] ?: __('Failed to send OTP code.', 'wptran')
                ));
            }
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => __('An error occurred while sending OTP.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Handle verify SMS OTP
     */
    public function handle_verify_sms_otp() {
        check_ajax_referer('wptran_nonce', 'nonce');
        
        $pin = isset($_POST['pin']) ? sanitize_text_field($_POST['pin']) : '';
        $url = isset($_POST['url']) ? esc_url_raw($_POST['url']) : null;
        $cust_id = isset($_POST['cust_id']) ? sanitize_text_field($_POST['cust_id']) : null;
        $ew_sid = isset($_POST['ew_sid']) ? sanitize_text_field($_POST['ew_sid']) : null;
        $pool = isset($_POST['pool']) ? sanitize_text_field($_POST['pool']) : null;
        $mobile_number = isset($_POST['mobile_number']) ? sanitize_text_field($_POST['mobile_number']) : '';
        
        if (empty($pin)) {
            wp_send_json_error(array(
                'message' => __('OTP code is required.', 'wptran')
            ));
            return;
        }
        
        $merchant_id = get_option('wptran_default_merchant_id');
        $token = WP_Tran_Session::get('customer_token');
        
        try {
            $api_client = new WP_Tran_API_Client($merchant_id);
            if ($token) {
                $api_client->set_token($token);
            }
            
            $result = $api_client->verify_sms_otp($pin, $url, $cust_id, $ew_sid, $pool, $mobile_number);
            
            if ($result['success']) {
                wp_send_json_success(array(
                    'message' => __('OTP verified successfully.', 'wptran'),
                    'data' => $result['data']
                ));
            } else {
                wp_send_json_error(array(
                    'message' => $result['error'] ?: __('Invalid OTP code.', 'wptran')
                ));
            }
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => __('An error occurred while verifying OTP.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Handle validate email
     */
    public function handle_validate_email() {
        check_ajax_referer('wptran_nonce', 'nonce');
        
        $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
        
        if (empty($email) || !is_email($email)) {
            wp_send_json_error(array(
                'message' => __('Please enter a valid email address.', 'wptran')
            ));
            return;
        }
        
        $merchant_id = get_option('wptran_default_merchant_id');
        $token = WP_Tran_Session::get('customer_token');
        
        try {
            $api_client = new WP_Tran_API_Client($merchant_id);
            if ($token) {
                $api_client->set_token($token);
            }
            
            $result = $api_client->validate_email($email);
            
            if ($result['success']) {
                wp_send_json_success(array(
                    'valid_email' => $result['valid_email'],
                    'multi_user' => $result['multi_user'],
                    'two_factor_enabled' => $result['two_factor_enabled'],
                    'users' => $result['users'],
                    'applNo' => $result['applNo'],
                    'data' => $result['data']
                ));
            } else {
                wp_send_json_error(array(
                    'message' => $result['error'] ?: __('Failed to validate email.', 'wptran')
                ));
            }
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => __('An error occurred while validating email.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Handle register (create account)
     */
    public function handle_register() {
        check_ajax_referer('wptran_nonce', 'nonce');
        
        $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
        $user_name = isset($_POST['user_name']) ? sanitize_text_field($_POST['user_name']) : null;
        $first_name = isset($_POST['first_name']) ? sanitize_text_field($_POST['first_name']) : null;
        $last_name = isset($_POST['last_name']) ? sanitize_text_field($_POST['last_name']) : null;
        $customer_id = isset($_POST['customer_id']) ? intval($_POST['customer_id']) : null;
        $cust_ssn = isset($_POST['cust_ssn']) ? sanitize_text_field($_POST['cust_ssn']) : null;
        $dob = isset($_POST['dob']) ? sanitize_text_field($_POST['dob']) : null;
        
        if (empty($email) || !is_email($email)) {
            wp_send_json_error(array(
                'message' => __('Please enter a valid email address.', 'wptran')
            ));
            return;
        }
        
        if (empty($password) || strlen($password) < 8) {
            wp_send_json_error(array(
                'message' => __('Password must be at least 8 characters long.', 'wptran')
            ));
            return;
        }

        // Enforce password policy (8-20 chars, upper/lower/number/special, no spaces)
        if (
            strlen($password) > 20 ||
            !preg_match('/[A-Z]/', $password) ||
            !preg_match('/[a-z]/', $password) ||
            !preg_match('/[0-9]/', $password) ||
            !preg_match('/[^A-Za-z0-9]/', $password) ||
            preg_match('/\s/', $password)
        ) {
            wp_send_json_error(array(
                'message' => __('Password must be 8-20 characters with uppercase, lowercase, number, special character, and no spaces.', 'wptran')
            ));
            return;
        }

        if (empty($cust_ssn) || !preg_match('/^\d{4}$/', $cust_ssn)) {
            wp_send_json_error(array(
                'message' => __('Last 4 of SSN is required and must be exactly 4 digits.', 'wptran')
            ));
            return;
        }

        if (empty($dob)) {
            wp_send_json_error(array(
                'message' => __('Date of birth is required.', 'wptran')
            ));
            return;
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
            wp_send_json_error(array(
                'message' => __('Date of birth must be in YYYY-MM-DD format.', 'wptran')
            ));
            return;
        }
        
        if ($password !== $confirm_password) {
            wp_send_json_error(array(
                'message' => __('Passwords do not match.', 'wptran')
            ));
            return;
        }
        
        $merchant_id = get_option('wptran_default_merchant_id');
        $token = WP_Tran_Session::get('customer_token');
        
        try {
            $api_client = new WP_Tran_API_Client($merchant_id);
            if ($token) {
                $api_client->set_token($token);
            }
            
            $result = $api_client->register($email, $password, $confirm_password, $user_name, $first_name, $last_name, $customer_id, $cust_ssn, $dob);
            
            if ($result['success']) {
                wp_send_json_success(array(
                    'message' => __('Account created successfully.', 'wptran'),
                    'data' => $result['data']
                ));
            } else {
                wp_send_json_error(array(
                    'message' => $result['error'] ?: __('Failed to create account.', 'wptran')
                ));
            }
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => __('An error occurred while creating account.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Handle reset password (initiate)
     */
    public function handle_reset_password() {
        check_ajax_referer('wptran_nonce', 'nonce');
        
        $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
        $last4_ssn = isset($_POST['last4_ssn']) ? sanitize_text_field($_POST['last4_ssn']) : null;
        $date_of_birth = isset($_POST['date_of_birth']) ? sanitize_text_field($_POST['date_of_birth']) : null;
        
        if (empty($email) || !is_email($email)) {
            wp_send_json_error(array(
                'message' => __('Please enter a valid email address.', 'wptran')
            ));
            return;
        }
        
        $merchant_id = get_option('wptran_default_merchant_id');
        $token = WP_Tran_Session::get('customer_token');
        
        try {
            $api_client = new WP_Tran_API_Client($merchant_id);
            if ($token) {
                $api_client->set_token($token);
            }
            
            $result = $api_client->reset_password($email, $last4_ssn, $date_of_birth);
            
            if ($result['success']) {
                wp_send_json_success(array(
                    'message' => __('Password reset email sent. Please check your inbox.', 'wptran'),
                    'token' => $result['token'],
                    'data' => $result['data']
                ));
            } else {
                wp_send_json_error(array(
                    'message' => $result['error'] ?: __('Failed to initiate password reset.', 'wptran')
                ));
            }
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => __('An error occurred while resetting password.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Handle validate token (for password reset)
     */
    public function handle_validate_token() {
        check_ajax_referer('wptran_nonce', 'nonce');
        
        $token = isset($_POST['token']) ? sanitize_text_field($_POST['token']) : '';
        
        if (empty($token)) {
            wp_send_json_error(array(
                'message' => __('Token is required.', 'wptran')
            ));
            return;
        }
        
        $merchant_id = get_option('wptran_default_merchant_id');
        
        try {
            $api_client = new WP_Tran_API_Client($merchant_id);
            // Token validation doesn't require customer token
            
            $result = $api_client->validate_token($token);
            
            if ($result['success']) {
                wp_send_json_success(array(
                    'valid' => $result['valid'],
                    'token_state' => $result['token_state'],
                    'email' => $result['email'],
                    'data' => $result['data']
                ));
            } else {
                wp_send_json_error(array(
                    'message' => $result['error'] ?: __('Invalid or expired token.', 'wptran')
                ));
            }
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => __('An error occurred while validating token.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
    
    /**
     * Handle update password (after reset)
     */
    public function handle_update_password() {
        check_ajax_referer('wptran_nonce', 'nonce');
        
        $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $last4_ssn = isset($_POST['last4_ssn']) ? sanitize_text_field($_POST['last4_ssn']) : null;
        $date_of_birth = isset($_POST['date_of_birth']) ? sanitize_text_field($_POST['date_of_birth']) : null;
        $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : null;
        $cust_id = isset($_POST['cust_id']) ? sanitize_text_field($_POST['cust_id']) : null;
        
        if (empty($email) || !is_email($email)) {
            wp_send_json_error(array(
                'message' => __('Please enter a valid email address.', 'wptran')
            ));
            return;
        }
        
        if (empty($password) || strlen($password) < 6) {
            wp_send_json_error(array(
                'message' => __('Password must be at least 6 characters long.', 'wptran')
            ));
            return;
        }
        
        if ($confirm_password && $password !== $confirm_password) {
            wp_send_json_error(array(
                'message' => __('Passwords do not match.', 'wptran')
            ));
            return;
        }
        
        $merchant_id = get_option('wptran_default_merchant_id');
        $token = WP_Tran_Session::get('customer_token');
        
        try {
            $api_client = new WP_Tran_API_Client($merchant_id);
            if ($token) {
                $api_client->set_token($token);
            }
            
            $result = $api_client->update_password($email, $password, $last4_ssn, $date_of_birth, $confirm_password, $cust_id);
            
            if ($result['success']) {
                wp_send_json_success(array(
                    'message' => __('Password updated successfully.', 'wptran'),
                    'updated' => $result['updated'],
                    'data' => $result['data']
                ));
            } else {
                wp_send_json_error(array(
                    'message' => $result['error'] ?: __('Failed to update password.', 'wptran')
                ));
            }
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => __('An error occurred while updating password.', 'wptran'),
                'error' => WP_DEBUG ? $e->getMessage() : null
            ));
        }
    }
}


