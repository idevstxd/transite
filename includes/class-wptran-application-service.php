<?php
/**
 * ProcessApplication submission (Gravity Forms + /apply).
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_Tran_Application_Service {

    /**
     * @param array<string, mixed> $dosvc_request Mapped ProcessApplication body.
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public static function process($dosvc_request, $context) {
        $processed_key = isset($context['processed_transient_key']) ? $context['processed_transient_key'] : '';
        $delete_keys = isset($context['delete_transient_keys']) && is_array($context['delete_transient_keys'])
            ? $context['delete_transient_keys'] : array();

        if ($processed_key === '') {
            return array(
                'type' => 'error_json',
                'data' => array('message' => 'Invalid processing context'),
            );
        }

        try {
            $merchant_id = get_option('wptran_default_merchant_id');
            if (!$merchant_id) {
                return array(
                    'type' => 'error_json',
                    'data' => array('message' => 'Merchant ID not configured'),
                );
            }

            $api_client = new WP_Tran_API_Client($merchant_id);
            $is_authenticated = WP_Tran_Session::is_authenticated();
            $initial_auth_token = '';

            if ($is_authenticated) {
                $token = WP_Tran_Session::get('customer_token');
                if ($token) {
                    $api_client->set_token($token);
                }
            } else {
                $initial_auth_token = get_option('wptran_initial_auth_token', '');
                if ($initial_auth_token) {
                    $api_client->set_token($initial_auth_token);
                }
            }

            error_log('[WP_TRAN] Calling process_application API...');
            $result = $api_client->process_application($dosvc_request);
            $first_result = $result;

            // #region agent log
            $agent_data = array(
                'http_code' => isset($result['code']) ? (int) $result['code'] : null,
                'api_success' => !empty($result['success']),
            );
            if (isset($result['data']) && is_array($result['data'])) {
                if (isset($result['data']['CorrelationId'])) {
                    $agent_data['correlationId'] = $result['data']['CorrelationId'];
                }
                if (isset($result['data']['correlationId'])) {
                    $agent_data['correlationId'] = $result['data']['correlationId'];
                }
                $agent_data['has_status_description'] = isset($result['data']['StatusDescription']) || isset($result['data']['statusDescription']);
            }
            $agent_data['user_error_preview'] = isset($result['error']) && is_string($result['error'])
                ? substr($result['error'], 0, 120)
                : (isset($result['error']) ? '' : 'will_extract_from_body');
            self::agent_debug_log('H1', 'application-service.php:process', 'ProcessApplication API result', $agent_data);
            // #endregion

            if (!$result['success'] && !$is_authenticated && $initial_auth_token) {
                $allow_merchant_retry = (bool) apply_filters('wptran_process_application_allow_merchant_token_retry', false);
                if ($allow_merchant_retry && self::should_retry_with_merchant_token($result)) {
                    error_log('[WP_TRAN] ProcessApplication auth failed — retrying once with CreateMerchantToken for merchant ' . $merchant_id);
                    $api_client->set_merchant_id($merchant_id);
                    $api_client->set_token($initial_auth_token);
                    $retry_result = self::process_application_with_merchant_token($api_client, $merchant_id, $dosvc_request);
                    if (!empty($retry_result['success'])) {
                        $result = $retry_result;
                    } elseif (self::prefer_first_api_failure($first_result, $retry_result)) {
                        $result = $first_result;
                    } else {
                        $result = $retry_result;
                    }
                } elseif (!self::should_retry_with_merchant_token($result)) {
                    error_log('[WP_TRAN] Skipping ProcessApplication merchant token retry — initial call returned HTTP ' . (isset($result['code']) ? $result['code'] : 'n/a') . ' (auth likely succeeded).');
                }
            }

            if ($result['success']) {
                $response_data = isset($result['data']) && is_array($result['data']) ? $result['data'] : array();
                if (!empty($response_data['tokenToUse']) && is_string($response_data['tokenToUse'])) {
                    WP_Tran_Session::set('process_application_token', $response_data['tokenToUse']);
                }
                return self::route_success_response($response_data, $processed_key, $delete_keys);
            }

            $user_message = isset($result['error']) && is_string($result['error']) && $result['error'] !== ''
                ? $result['error']
                : 'Application submission failed';

            // #region agent log
            self::agent_debug_log('H5', 'application-service.php:process', 'Returning error to apply UI', array(
                'user_message_len' => strlen($user_message),
                'is_infra_skip_retry' => self::is_platform_infrastructure_failure($result),
            ));
            // #endregion

            return array(
                'type' => 'error_json',
                'data' => array(
                    'message' => $user_message,
                    'code' => isset($result['code']) ? intval($result['code']) : null,
                    'redirect' => WP_Tran_Routes::get_route_url('application_error'),
                ),
            );
        } catch (Exception $e) {
            error_log('[WP_TRAN] Error in Application_Service: ' . $e->getMessage());
            return array(
                'type' => 'error_json',
                'data' => array(
                    'message' => 'An error occurred processing your application',
                    'redirect' => WP_Tran_Routes::get_route_url('application_error'),
                ),
            );
        }
    }

    /**
     * @param array<string, mixed> $response_data
     * @param string $processed_key
     * @param string[] $delete_keys
     * @return array<string, mixed>
     */
    private static function route_success_response($response_data, $processed_key, $delete_keys) {
        $application_id = isset($response_data['applicationId']) ? intval($response_data['applicationId']) : 0;
        $customer_id = isset($response_data['customerId']) ? $response_data['customerId'] : 0;
        $approved_amount = isset($response_data['approvedAmount']) ? floatval($response_data['approvedAmount']) : 0;
        $app_status = strtolower((string) (isset($response_data['appStatus']) ? $response_data['appStatus'] : ''));
        $loan_status = strtolower((string) (isset($response_data['loanStatus']) ? $response_data['loanStatus'] : ''));
        $message = isset($response_data['message']) ? (string) $response_data['message'] : '';
        $api_success = !empty($response_data['success']);

        if (!$api_success) {
            if (self::status_indicates_denied($app_status, $loan_status)) {
                WP_Tran_Session::set('application_denial_reasons', array($message ?: 'Application was not approved.'));
                return self::finish_success_redirect(WP_Tran_Routes::get_route_url('application_denied'), $processed_key, $delete_keys);
            }
            return array(
                'type' => 'error_json',
                'data' => array(
                    'message' => $message ?: 'Application could not be processed.',
                    'redirect' => WP_Tran_Routes::get_route_url('application_error'),
                ),
            );
        }

        if ($application_id > 0) {
            WP_Tran_Session::set('pending_application_id', $application_id);
            WP_Tran_Session::set('pending_applNo', (string) $application_id);
        }
        if ($customer_id) {
            WP_Tran_Session::set('pending_customer_id', $customer_id);
        }
        if (!empty($response_data['extTransactionId'])) {
            WP_Tran_Session::set('pending_ext_transaction_id', $response_data['extTransactionId']);
        }

        if (self::status_indicates_denied($app_status, $loan_status)) {
            WP_Tran_Session::set('application_denial_reasons', array($message ?: 'Application was not approved.'));
            return self::finish_success_redirect(WP_Tran_Routes::get_route_url('application_denied'), $processed_key, $delete_keys);
        }

        if ($approved_amount > 0 || self::status_indicates_approved($app_status, $loan_status)) {
            return self::finish_success_redirect(WP_Tran_Routes::get_route_url('dashboard'), $processed_key, $delete_keys);
        }

        if ($application_id > 0) {
            $esign_url = WP_Tran_Routes::get_esignature_url(array('appl_no' => $application_id));
            return self::finish_success_redirect($esign_url, $processed_key, $delete_keys);
        }

        return array(
            'type' => 'error_json',
            'data' => array('message' => $message ?: 'Unexpected response from API'),
        );
    }

    /**
     * @param string[] $delete_keys
     * @return array<string, mixed>
     */
    private static function finish_success_redirect($url, $processed_key, $delete_keys) {
        set_transient($processed_key, true, 10 * MINUTE_IN_SECONDS);
        foreach ($delete_keys as $k) {
            delete_transient($k);
        }
        return array('type' => 'success', 'redirect' => $url);
    }

    private static function status_indicates_denied($app_status, $loan_status) {
        foreach (array($app_status, $loan_status) as $status) {
            if ($status === '') {
                continue;
            }
            if (strpos($status, 'den') !== false || strpos($status, 'declin') !== false || strpos($status, 'reject') !== false) {
                return true;
            }
        }
        return false;
    }

    private static function status_indicates_approved($app_status, $loan_status) {
        foreach (array($app_status, $loan_status) as $status) {
            if ($status === '') {
                continue;
            }
            if (strpos($status, 'approv') !== false || strpos($status, 'fund') !== false || strpos($status, 'active') !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Merchant token retry only helps when the first failure is an auth rejection.
     *
     * @param array<string, mixed> $result
     * @return bool
     */
    private static function should_retry_with_merchant_token($result) {
        if (!is_array($result) || !empty($result['success'])) {
            return false;
        }
        if (self::is_platform_infrastructure_failure($result)) {
            return false;
        }
        $code = isset($result['code']) ? intval($result['code']) : 0;
        return in_array($code, array(401, 403), true);
    }

    /**
     * @param WP_Tran_API_Client $api_client
     * @param string $merchant_id
     * @param array<string, mixed> $dosvc_request
     * @return array<string, mixed>
     */
    private static function process_application_with_merchant_token($api_client, $merchant_id, $dosvc_request) {
        $merchant_token_result = $api_client->create_merchant_token($merchant_id, $merchant_id);
        $merchant_token = null;
        if (!empty($merchant_token_result['success'])) {
            if (isset($merchant_token_result['token']) && is_string($merchant_token_result['token'])) {
                $merchant_token = $merchant_token_result['token'];
            } elseif (isset($merchant_token_result['data']['token']['writtenToken'])) {
                $merchant_token = $merchant_token_result['data']['token']['writtenToken'];
            }
        }
        if (!$merchant_token) {
            return array(
                'success' => false,
                'error' => isset($merchant_token_result['error']) && is_string($merchant_token_result['error'])
                    ? $merchant_token_result['error']
                    : 'Failed to create merchant token',
                'code' => isset($merchant_token_result['code']) ? intval($merchant_token_result['code']) : null,
            );
        }
        $api_client->set_merchant_id($merchant_id);
        $api_client->set_token($merchant_token);
        return $api_client->process_application($dosvc_request);
    }

    /**
     * Keep the first API error when a retry obscures it (e.g. 500 then 401).
     *
     * @param array<string, mixed> $first
     * @param array<string, mixed> $retry
     * @return bool
     */
    private static function prefer_first_api_failure($first, $retry) {
        if (!is_array($first) || !empty($first['success'])) {
            return false;
        }
        if (!is_array($retry) || !empty($retry['success'])) {
            return true;
        }
        $first_code = isset($first['code']) ? intval($first['code']) : 0;
        $retry_code = isset($retry['code']) ? intval($retry['code']) : 0;
        if (!in_array($first_code, array(401, 403), true)) {
            return true;
        }
        if ($retry_code === 401 && self::is_merchant_id_mismatch_failure($retry)) {
            return $first_code !== 401;
        }
        return false;
    }

    /**
     * @param array<string, mixed> $result
     * @return bool
     */
    private static function is_merchant_id_mismatch_failure($result) {
        $parts = array();
        if (isset($result['error']) && is_string($result['error'])) {
            $parts[] = $result['error'];
        }
        $data = isset($result['data']) && is_array($result['data']) ? $result['data'] : array();
        foreach (array('error', 'error_description', 'StatusDescription', 'statusDescription') as $k) {
            if (isset($data[$k]) && is_string($data[$k])) {
                $parts[] = $data[$k];
            }
        }
        $haystack = strtolower(implode(' ', $parts));
        return strpos($haystack, 'merchantid') !== false || strpos($haystack, 'merchant id') !== false;
    }

    /**
     * @param array<string, mixed> $result
     * @return bool
     */
    private static function is_platform_infrastructure_failure($result) {
        if (!is_array($result) || !empty($result['success'])) {
            return false;
        }
        $code = isset($result['code']) ? intval($result['code']) : 0;
        $parts = array();
        if (isset($result['error']) && is_string($result['error'])) {
            $parts[] = $result['error'];
        }
        $data = isset($result['data']) && is_array($result['data']) ? $result['data'] : array();
        foreach (array('StatusDescription', 'statusDescription', 'message', 'Message', 'detail', 'Detail') as $k) {
            if (isset($data[$k]) && is_string($data[$k])) {
                $parts[] = $data[$k];
            }
        }
        $haystack = strtolower(implode(' ', $parts));

        $transport_needles = array(
            'curl error 28',
            'failed to connect',
            'timeout was reached',
            'operation timed out',
            'connection timeout',
        );
        foreach ($transport_needles as $needle) {
            if ($haystack !== '' && strpos($haystack, $needle) !== false) {
                return true;
            }
        }

        if (!in_array($code, array(500, 502, 503, 504), true)) {
            return false;
        }
        if ($haystack === '') {
            return false;
        }
        $platform_needles = array(
            'sql server', 'named pipes', 'could not open a connection',
            'establishing a connection to sql', 'network-related or instance-specific',
            'transient failure', 'enableretryonfailure', 'usesqlserver',
            'an error occured. please try again later',
        );
        foreach ($platform_needles as $needle) {
            if (strpos($haystack, $needle) !== false) {
                return true;
            }
        }
        return false;
    }

    // #region agent log
    /**
     * @param array<string, mixed> $data
     */
    private static function agent_debug_log($hypothesis_id, $location, $message, $data = array()) {
        $path = WPTRAN_PLUGIN_DIR . '.cursor/debug-584c99.log';
        $payload = array(
            'sessionId' => '584c99',
            'hypothesisId' => $hypothesis_id,
            'location' => $location,
            'message' => $message,
            'data' => $data,
            'timestamp' => (int) round(microtime(true) * 1000),
        );
        if (function_exists('wp_json_encode')) {
            @file_put_contents($path, wp_json_encode($payload) . "\n", FILE_APPEND | LOCK_EX);
        }
    }
    // #endregion
}

/**
 * Whether apply/GF submissions use ProcessApplication (default true).
 */
function wptran_use_process_application() {
    $opt = get_option('wptran_use_process_application', '1');
    return (bool) apply_filters('wptran_use_process_application', $opt === '1' || $opt === true);
}
