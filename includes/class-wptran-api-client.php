<?php
/**
 * API Client for Dev Platform API
 * Handles all API requests with JWT authentication
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_Tran_API_Client {
    
    /**
     * API base URL
     */
    private $api_base_url;
    
    /**
     * Merchant ID
     */
    private $merchant_id;
    
    /**
     * Current JWT token
     */
    private $token;
    
    /**
     * Constructor
     */
    public function __construct($merchant_id = null) {
        $this->api_base_url = get_option('wptran_api_base_url', WPTRAN_API_BASE_URL);
        $this->merchant_id = $merchant_id ?: get_option('wptran_default_merchant_id', '');
    }
    
    /**
     * Set merchant ID
     */
    public function set_merchant_id($merchant_id) {
        $this->merchant_id = $merchant_id;
    }
    
    /**
     * Set JWT token
     */
    public function set_token($token) {
        $this->token = $token;
    }
    
    /**
     * Get JWT token
     */
    public function get_token() {
        return $this->token;
    }
    
    /**
     * Make API request
     */
    private function request($endpoint, $method = 'GET', $data = null, $headers = array()) {
        // Build URL - handle query parameters that might be in endpoint
        $base_url = rtrim($this->api_base_url, '/');
        $endpoint_clean = ltrim($endpoint, '/');
        $url = $base_url . '/' . $endpoint_clean;
        
        // Add JWT token to headers if available
        if ($this->token) {
            $headers['Authorization'] = 'Bearer ' . $this->token;
            
            // Log token usage for debugging (but don't log the actual token)
            WP_Tran_Database::log(
                $this->merchant_id,
                'api_info',
                'info',
                sprintf('API request with token (endpoint: %s)', $endpoint),
                array(
                    'has_token' => true,
                    'token_length' => strlen($this->token),
                    'merchant_id' => $this->merchant_id
                ),
                false
            );
        } else {
            // Log when no token is available
            WP_Tran_Database::log(
                $this->merchant_id,
                'api_warning',
                'warning',
                sprintf('API request without token (endpoint: %s)', $endpoint),
                array('merchant_id' => $this->merchant_id),
                false
            );
        }
        
        // Default headers
        $default_headers = array(
            'Content-Type' => 'application/json',
            'Accept' => 'application/json'
        );
        
        $headers = array_merge($default_headers, $headers);
        
        // For ProcessExpressApplication, log headers being sent
        if (strpos($endpoint, 'ProcessExpressApplication') !== false) {
            error_log('[WP_TRAN] ProcessExpressApplication headers: ' . print_r($headers, true));
        }
        
        // Prepare request arguments
        // Use longer timeout for production environments (60 seconds)
        // WordPress default is 5 seconds, which is too short for API calls
        $timeout = apply_filters('wptran_api_timeout', 60);
        
        // Connection timeout - how long to wait for initial connection
        // Increase this significantly for production network issues
        // The server appears to have a 10-second limit, so we'll try to override it
        $connect_timeout = apply_filters('wptran_api_connect_timeout', 30);
        
        $args = array(
            'method' => $method,
            'headers' => $headers,
            'timeout' => $timeout,
            'sslverify' => true,
            // Increase connection timeout separately - this is critical for production
            'connect_timeout' => $connect_timeout,
            // Also set blocking to true to ensure we wait for response
            'blocking' => true
        );
        
        // Add body for POST/PUT/PATCH requests (only if data is provided and not null)
        if (in_array($method, array('POST', 'PUT', 'PATCH'))) {
            if ($data !== null) {
                if (is_array($data)) {
                    // For ProcessExpressApplication, try keeping null values
                    // Some APIs require nullable fields to be present (even as null)
                    // The schema says "nullable" which might mean "can be null" not "can be omitted"
                    // Don't remove null values - let the API validate them
                    
                    // Encode with JSON_UNESCAPED_SLASHES
                    $json_body = json_encode($data, JSON_UNESCAPED_SLASHES);
                    
                    // Log JSON encoding errors
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        WP_Tran_Database::log(
                            $this->merchant_id,
                            'api_error',
                            'error',
                            'JSON encoding failed for request body',
                            array(
                                'json_error' => json_last_error_msg(),
                                'data_keys' => array_keys($data)
                            ),
                            false
                        );
                    }
                    
                    // For ProcessExpressApplication endpoint, log the exact JSON being sent
                    if (strpos($endpoint, 'ProcessExpressApplication') !== false) {
                        error_log('[WP_TRAN] ProcessExpressApplication JSON body: ' . $json_body);
                        error_log('[WP_TRAN] JSON body length: ' . strlen($json_body));
                        error_log('[WP_TRAN] JSON body (pretty): ' . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
                    }
                    
                    // For PostPayment endpoint, log the exact JSON being sent
                    if (strpos($endpoint, 'PostPayment') !== false) {
                        error_log('[WP_TRAN] PostPayment JSON body: ' . $json_body);
                        error_log('[WP_TRAN] PostPayment JSON body length: ' . strlen($json_body));
                        error_log('[WP_TRAN] PostPayment JSON body (pretty): ' . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
                        error_log('[WP_TRAN] PostPayment data structure: ' . print_r($data, true));
                    }
                    
                    $args['body'] = $json_body;
                } else {
                    $args['body'] = $data;
                }
            }
            // If data is null and method is POST, don't send body (for endpoints that don't need it)
        }
        
        // Log request with full URL for debugging
        WP_Tran_Database::log(
            $this->merchant_id,
            'api_request',
            'info',
            sprintf('API Request: %s %s', $method, $url),
            array(
                'url' => $url,
                'endpoint' => $endpoint,
                'method' => $method,
                'data' => $data,
                'has_body' => isset($args['body'])
            ),
            false
        );
        
        $curl_filter = function ($handle) use ($timeout, $connect_timeout) {
            $is_curl_handle = is_resource($handle);
            if (!$is_curl_handle && PHP_VERSION_ID >= 80000 && is_object($handle) && ($handle instanceof \CurlHandle)) {
                $is_curl_handle = true;
            }
            if (!$is_curl_handle) {
                return $handle;
            }
            $t = max(1, (int) $timeout);
            $ct = max(1, (int) $connect_timeout);
            curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, $ct);
            curl_setopt($handle, CURLOPT_TIMEOUT, $t);
            curl_setopt($handle, CURLOPT_CONNECTTIMEOUT_MS, $ct * 1000);
            curl_setopt($handle, CURLOPT_TIMEOUT_MS, $t * 1000);
            return $handle;
        };

        $timeout_filter = function ($timeout_value) use ($timeout) {
            return $timeout;
        };

        $request_args_filter = function ($args_filter) use ($connect_timeout) {
            $args_filter['connect_timeout'] = $connect_timeout;
            return $args_filter;
        };

        // Prefer cURL for our API host so http_api_curl timeouts always apply (Streams can ignore ms options).
        $api_host = wp_parse_url($base_url, PHP_URL_HOST);
        $prefer_curl_transport = function ($transports, $req_args) use ($api_host, $url) {
            if (!function_exists('curl_init') || !$api_host || !is_array($transports) || !isset($transports['curl'])) {
                return $transports;
            }
            $req_host = wp_parse_url($url, PHP_URL_HOST);
            if ($req_host && strcasecmp((string) $req_host, (string) $api_host) === 0) {
                return array('curl' => $transports['curl']) + $transports;
            }
            return $transports;
        };
        
        // Make request with retry logic for timeout errors
        $max_retries = 2;
        $retry_count = 0;
        $response = null;
        
        while ($retry_count <= $max_retries) {
            add_filter('http_api_curl', $curl_filter, 999);
            add_filter('http_request_timeout', $timeout_filter, 999);
            add_filter('http_request_args', $request_args_filter, 999);
            add_filter('http_api_transports', $prefer_curl_transport, 10, 2);

            $http_started = microtime(true);
            error_log(sprintf(
                '[WP_TRAN] HTTP %s begin %s (timeout=%ds connect=%ds attempt=%d)',
                $method,
                $url,
                (int) $timeout,
                (int) $connect_timeout,
                $retry_count + 1
            ));

            $response = wp_remote_request($url, $args);

            $http_elapsed = round(microtime(true) - $http_started, 2);
            $err_short = is_wp_error($response)
                ? $response->get_error_code() . ': ' . $response->get_error_message()
                : 'ok http_' . wp_remote_retrieve_response_code($response);
            error_log(sprintf('[WP_TRAN] HTTP %s end in %ss — %s', $method, $http_elapsed, $err_short));

            remove_filter('http_api_curl', $curl_filter, 999);
            remove_filter('http_request_timeout', $timeout_filter, 999);
            remove_filter('http_request_args', $request_args_filter, 999);
            remove_filter('http_api_transports', $prefer_curl_transport, 10);
            
            // If successful, break out of retry loop
            if (!is_wp_error($response)) {
                break;
            }
            
            $error_code = $response->get_error_code();
            $error_message = $response->get_error_message();
            
            // Only retry on timeout errors
            if (($error_code === 'http_request_failed' && 
                 (strpos($error_message, 'timeout') !== false || 
                  strpos($error_message, 'Connection timeout') !== false ||
                  strpos($error_message, 'timed out') !== false)) && 
                $retry_count < $max_retries) {
                
                $retry_count++;
                
                WP_Tran_Database::log(
                    $this->merchant_id,
                    'api_warning',
                    'warning',
                    sprintf('API timeout (attempt %d/%d), retrying...', $retry_count, $max_retries + 1),
                    array(
                        'endpoint' => $endpoint,
                        'method' => $method,
                        'error' => $error_message,
                        'retry_count' => $retry_count
                    ),
                    false
                );
                
                // Wait 2 seconds before retry
                sleep(2);
                continue;
            }
            
            // Not a timeout error, or max retries reached - break and return error
            break;
        }
        
        // Handle response
        if (is_wp_error($response)) {
            $error_code = $response->get_error_code();
            $error_message = $response->get_error_message();
            
            // Provide user-friendly error message for timeouts
            if ($error_code === 'http_request_failed' && 
                (strpos($error_message, 'timeout') !== false || 
                 strpos($error_message, 'Connection timeout') !== false ||
                 strpos($error_message, 'timed out') !== false)) {
                $error_message = sprintf(
                    'The API request timed out after %d seconds. This may be due to network issues or the API server being slow to respond. Please try again.',
                    $timeout
                );
            }
            
            WP_Tran_Database::log(
                $this->merchant_id,
                'api_error',
                'error',
                sprintf('API Error: %s', $error_message),
                array(
                    'endpoint' => $endpoint,
                    'method' => $method,
                    'error_code' => $error_code,
                    'retry_count' => $retry_count
                ),
                false
            );
            
            return array(
                'success' => false,
                'error' => $error_message,
                'code' => 0
            );
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $response_headers_obj = wp_remote_retrieve_headers($response);
        
        // Convert headers to array format
        $response_headers = array();
        if (is_object($response_headers_obj) && method_exists($response_headers_obj, 'getAll')) {
            $response_headers = $response_headers_obj->getAll();
        } elseif (is_array($response_headers_obj)) {
            $response_headers = $response_headers_obj;
        }
        
        // Parse JSON response
        $data = json_decode($body, true);
        
        // If JSON decode failed and body is not empty, log it
        if (json_last_error() !== JSON_ERROR_NONE && !empty($body)) {
            WP_Tran_Database::log(
                $this->merchant_id,
                'api_warning',
                'warning',
                'JSON decode failed for API response',
                array(
                    'json_error' => json_last_error_msg(),
                    'raw_body' => strlen($body) > 500 ? substr($body, 0, 500) . '...' : $body,
                    'status_code' => $status_code
                ),
                false
            );
            // Set data to empty array if JSON decode failed
            $data = array();
        }
        
        // If body is empty, set data to empty array
        if (empty($body)) {
            $data = array();
        }
        
        // Log response with more details
        $log_data = array(
            'status_code' => $status_code,
            'response' => $data,
            'url' => $url
        );
        
        // If response is not an array or is empty, log the raw body
        if (!is_array($data) || empty($data)) {
            $log_data['raw_body'] = strlen($body) > 1000 ? substr($body, 0, 1000) . '... (truncated)' : $body;
        }
        
        WP_Tran_Database::log(
            $this->merchant_id,
            'api_response',
            $status_code >= 200 && $status_code < 300 ? 'info' : 'error',
            sprintf('API Response: %s - Status: %d', $endpoint, $status_code),
            $log_data,
            false
        );
        
        // Ensure we always return a valid array structure
        $result = array(
            'success' => $status_code >= 200 && $status_code < 300,
            'data' => is_array($data) ? $data : array(),
            'code' => intval($status_code),
            'headers' => is_array($response_headers) ? $response_headers : array(),
            'raw_body' => $body // Include raw body for debugging, especially for 400 errors
        );
        
        return $result;
    }
    
    /**
     * Get API version path
     * According to Swagger docs, all environments use /api/v1/
     */
    private function get_api_path() {
        return '/api/v1';
    }
    
    /**
     * Create Merchant Token
     * POST /api/v1/Token/CreateMerchantToken?merchantIdKey={merchantIdKey}
     * 
     * According to API docs: Only requires merchantIdKey as query parameter, no secret needed
     * 
     * NOTE: This endpoint may create a token, but the token might not contain the merchant ID
     * in its claims. The merchant ID might need to be passed separately for other endpoints.
     */
    public function create_merchant_token($merchant_id, $merchant_secret = null) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Token/CreateMerchantToken';

        // Ensure merchant_id is a string (API might be sensitive to type)
        $merchant_id = (string) $merchant_id;
        
        // Trim any whitespace
        $merchant_id = trim($merchant_id);
        
        // Add merchantIdKey as query parameter (no request body needed)
        $endpoint .= '?merchantIdKey=' . urlencode($merchant_id);
        
        // Log the merchant ID format being used
        WP_Tran_Database::log(
            $merchant_id,
            'api_info',
            'info',
            'Creating merchant token',
            array(
                'merchant_id' => $merchant_id,
                'merchant_id_type' => gettype($merchant_id),
                'merchant_id_length' => strlen($merchant_id),
                'endpoint' => $endpoint,
                'has_existing_token' => !empty($this->token)
            ),
            false
        );
        
        // IMPORTANT: CreateMerchantToken requires a Bearer token per Swagger docs
        // We need an initial auth token to create a merchant token
        // Try to get an initial auth token from settings, or use existing token if available
        $initial_auth_token = get_option('wptran_initial_auth_token', '');
        if (empty($initial_auth_token) && !empty($this->token)) {
            // Use existing token if no initial token is configured
            $initial_auth_token = $this->token;
        }
        
        // Temporarily set the token for this request
        $previous_token = $this->token;
        $this->token = $initial_auth_token;
        
        WP_Tran_Database::log(
            $merchant_id,
            'api_info',
            'info',
            'CreateMerchantToken requires Bearer token - using initial auth token',
            array(
                'has_initial_token' => !empty($initial_auth_token),
                'token_source' => get_option('wptran_initial_auth_token', '') ? 'settings' : ($this->token ? 'existing' : 'none')
            ),
            false
        );
        
        // Make request with Bearer token in Authorization header
        $response = $this->request($endpoint, 'POST', null);
        
        // Restore previous token after request
        $this->token = $previous_token;
        
        // Ensure response is valid
        if (!is_array($response)) {
            return array(
                'success' => false,
                'error' => 'Invalid response format from API request'
            );
        }
        
        // API returns 200 on success, but response format may vary
        // Check various possible locations for the token
        if (isset($response['success']) && $response['success']) {
            // Initialize token as null - NEVER assign arrays to this variable
            $token = null;
            
            // Ensure response_data is an array
            $response_data = (isset($response['data']) && is_array($response['data'])) ? $response['data'] : array();
            
            // Safety check: if response_data itself looks like it might be a token (string), use it
            // But only if it's actually a string, not an array
            if (is_string($response['data']) && !empty($response['data']) && strlen($response['data']) > 10) {
                $token = $response['data'];
            }
            
            // Log the full response for debugging
            // Convert to JSON string for better logging (avoid serialization issues)
            $log_data = array(
                'response_data' => $response_data,
                'response_data_type' => gettype($response['data']),
                'response_data_is_array' => is_array($response['data']),
                'response_data_keys' => is_array($response['data']) ? array_keys($response['data']) : 'not_array',
                'code' => isset($response['code']) ? $response['code'] : 'unknown'
            );
            
            // Add headers if available (but limit to avoid huge logs)
            if (isset($response['headers']) && is_array($response['headers'])) {
                $log_data['response_headers_keys'] = array_keys($response['headers']);
                // Only include specific headers we care about
                $important_headers = array('authorization', 'Authorization', 'x-auth-token', 'X-Auth-Token');
                foreach ($important_headers as $header_key) {
                    if (isset($response['headers'][$header_key])) {
                        $header_value = $response['headers'][$header_key];
                        if (is_array($header_value)) {
                            $log_data['header_' . strtolower($header_key)] = $header_value[0];
                        } else {
                            $log_data['header_' . strtolower($header_key)] = substr((string)$header_value, 0, 100);
                        }
                    }
                }
            }
            
            // If response_data is empty, log the raw response
            if (empty($response_data) && isset($response['data'])) {
                $log_data['raw_response'] = is_string($response['data']) ? $response['data'] : json_encode($response['data']);
            }
            
            WP_Tran_Database::log(
                $merchant_id,
                'api_debug',
                'info',
                'CreateMerchantToken response details',
                $log_data,
                false
            );
            
            // Check various possible token locations in response
            // Ensure we only get strings, not arrays
            $token = null; // Initialize as null to ensure it's never an array
            
            // API returns token in nested structure: response_data['token']['writtenToken']
            if (isset($response_data['token']) && is_array($response_data['token'])) {
                // Check for writtenToken (the actual JWT token)
                if (isset($response_data['token']['writtenToken']) && is_string($response_data['token']['writtenToken']) && !empty($response_data['token']['writtenToken'])) {
                    $token = $response_data['token']['writtenToken'];
                }
                // Also check for expires in the token object
                if ($token && isset($response_data['token']['expires'])) {
                    // Store expiration from API response
                    $expires_at = $response_data['token']['expires'];
                }
            }
            
            // Fallback: check other possible token locations
            if (!$token && isset($response_data['token']) && is_string($response_data['token']) && !empty($response_data['token'])) {
                $token = $response_data['token'];
            } elseif (!$token && isset($response_data['tokenToUse']) && is_string($response_data['tokenToUse']) && !empty($response_data['tokenToUse'])) {
                $token = $response_data['tokenToUse'];
            } elseif (!$token && isset($response_data['accessToken']) && is_string($response_data['accessToken']) && !empty($response_data['accessToken'])) {
                $token = $response_data['accessToken'];
            } elseif (!$token && isset($response_data['bearerToken']) && is_string($response_data['bearerToken']) && !empty($response_data['bearerToken'])) {
                $token = $response_data['bearerToken'];
            }
            
            // Check top-level expires if not found in token object
            if ($token && !isset($expires_at) && isset($response_data['expires'])) {
                $expires_at = $response_data['expires'];
            }
            
            // Check headers if token not found in response body
            if (!$token && isset($response['headers']) && is_array($response['headers'])) {
                // Check Authorization header (case-insensitive)
                $auth_header = null;
                foreach (array('authorization', 'Authorization', 'AUTHORIZATION') as $header_key) {
                    if (isset($response['headers'][$header_key])) {
                        $auth_header = $response['headers'][$header_key];
                        break;
                    }
                }
                
                if ($auth_header) {
                    if (is_array($auth_header)) {
                        $auth_header = $auth_header[0];
                    }
                    if (is_string($auth_header) && preg_match('/Bearer\s+(.+)/i', $auth_header, $matches)) {
                        $token = trim($matches[1]);
                    }
                }
                
                // Check x-auth-token header if token still not found
                if (!$token) {
                    foreach (array('x-auth-token', 'X-Auth-Token', 'X-AUTH-TOKEN') as $header_key) {
                        if (isset($response['headers'][$header_key])) {
                            $token_header = $response['headers'][$header_key];
                            if (is_array($token_header)) {
                                // Get first element, but ensure it's a string
                                $potential_token = isset($token_header[0]) ? $token_header[0] : null;
                                if (is_string($potential_token) && !empty($potential_token)) {
                                    $token = $potential_token;
                                }
                            } elseif (is_string($token_header) && !empty($token_header)) {
                                $token = $token_header;
                            }
                            if ($token) {
                                break;
                            }
                        }
                    }
                }
            }
            
            // If we got a token, store it (ensure it's a string)
            // Final safety check - NEVER pass arrays to store_token
            if ($token !== null && is_string($token) && !empty(trim($token))) {
                // Try to decode JWT header to see what's in it (header is not encrypted)
                // The token is a JWE (encrypted), so we can only decode the header
                $token_parts = explode('.', $token);
                $token_header = null;
                if (count($token_parts) >= 1) {
                    try {
                        // JWT header is base64url encoded
                        $header_base64 = $token_parts[0];
                        // Add padding if needed
                        $padding = strlen($header_base64) % 4;
                        if ($padding) {
                            $header_base64 .= str_repeat('=', 4 - $padding);
                        }
                        $decoded_header = base64_decode(str_replace(array('-', '_'), array('+', '/'), $header_base64));
                        if ($decoded_header) {
                            $token_header = json_decode($decoded_header, true);
                        }
                    } catch (Exception $e) {
                        // Ignore decode errors
                    }
                }
                
                // Log token analysis
                WP_Tran_Database::log(
                    $merchant_id,
                    'api_info',
                    'info',
                    'Token created - analyzing structure',
                    array(
                        'token_length' => strlen($token),
                        'token_parts_count' => count($token_parts),
                        'token_header' => $token_header,
                        'merchant_id_used_for_creation' => $merchant_id,
                        'token_first_50_chars' => substr($token, 0, 50)
                    ),
                    false
                );
                
                // Use expiration from API if available, otherwise default to 24 hours
                if (!isset($expires_at)) {
                    $expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));
                } else {
                    // Convert ISO 8601 date to MySQL datetime format
                    try {
                        $expires_at = date('Y-m-d H:i:s', strtotime($expires_at));
                    } catch (Exception $e) {
                        $expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));
                    }
                }
                
                // Double-check token is still a string (defensive programming)
                if (!is_string($token)) {
                    WP_Tran_Database::log(
                        $merchant_id,
                        'token_error',
                        'error',
                        'Token became non-string before storage',
                        array('token_type' => gettype($token)),
                        true
                    );
                } else {
                    WP_Tran_Database::store_token(
                        $merchant_id,
                        null,
                        'merchant',
                        $token,
                        $expires_at
                    );
                }
                
                $this->set_token($token);
                
                return array(
                    'success' => true,
                    'token' => $token,
                    'expires_at' => $expires_at,
                    'message' => 'Merchant token created and stored successfully'
                );
            } else {
                // API returned 200 but no token found - log this for debugging
                WP_Tran_Database::log(
                    $merchant_id,
                    'api_warning',
                    'warning',
                    'CreateMerchantToken returned 200 but no token found in response',
                    array(
                        'response_data' => $response_data,
                        'response_keys' => is_array($response_data) ? array_keys($response_data) : 'not_array'
                    ),
                    false
                );
                
                // Return success but indicate token not found
                return array(
                    'success' => true,
                    'message' => 'API call succeeded (200) but no token found in response. Check logs for response details.',
                    'response_data' => $response_data,
                    'note' => 'You may need to use the Login endpoint to get a token instead'
                );
            }
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['errorMessages']) && is_array($response['data']['errorMessages'])
                ? implode(', ', $response['data']['errorMessages'])
                : (isset($response['data']['statusDescription']) ? $response['data']['statusDescription'] : 'Failed to create merchant token'),
            'code' => $response['code']
        );
    }
    
    /**
     * Customer Login
     * POST /api/v1/Auth/Login
     * 
     * Note: Requires a valid merchant token in Authorization header
     */
    public function customer_login($email, $password) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Auth/Login';
        
        // Verify we have a merchant token before attempting login
        if (!$this->token) {
            return array(
                'success' => false,
                'error' => 'Merchant token is required for customer login. Please ensure merchant token is created first.',
                'code' => 0
            );
        }
        
        // Verify we have a merchant ID
        if (empty($this->merchant_id)) {
            return array(
                'success' => false,
                'error' => 'Merchant ID is required for customer login.',
                'code' => 0
            );
        }
        
        // Build request body matching Postman working example
        // Required fields: userName, password
        // Optional fields: rememberMe, validateForActiveLoanPastPresent, fetchAdditionalInformation
        // Note: Do NOT include merchantId - it must be in the token
        $data = array(
            'userName' => $email,  // API uses userName, not email
            'password' => $password,
            'rememberMe' => true,  // Match Postman example
            'validateForActiveLoanPastPresent' => true,  // Match Postman example
            'fetchAdditionalInformation' => true  // Match Postman example
        );
        
        // userSession is optional but may be helpful for tracking
        // We'll include a minimal session object if needed
        // For now, we'll omit it unless the API requires it
        
        // Log the login attempt with merchant info
        WP_Tran_Database::log(
            $this->merchant_id,
            'api_info',
            'info',
            'Attempting customer login',
            array(
                'endpoint' => $endpoint,
                'merchant_id' => $this->merchant_id,
                'has_merchant_token' => !empty($this->token),
                'email' => $email
            ),
            false
        );
        
        // Some APIs require merchant ID in headers even when it's in the token
        // Based on Postman working example: Only send token in Authorization header
        // Do NOT include merchantId in body, headers, or query params
        // The merchant ID must be embedded in the token itself
        // Request body should only contain: userName, password, rememberMe, validateForActiveLoanPastPresent, fetchAdditionalInformation
        WP_Tran_Database::log(
            $this->merchant_id,
            'api_info',
            'info',
            'Attempting login with token only (matching Postman example)',
            array(
                'merchant_id' => $this->merchant_id,
                'request_body_keys' => array_keys($data),
                'has_token' => !empty($this->token),
                'token_length' => strlen($this->token)
            ),
            false
        );
        
        // Make request with just the token in Authorization header - no merchant ID in body or headers
        $response = $this->request($endpoint, 'POST', $data);
        
        // Handle 401 errors specifically - might indicate merchant token issue
        if ($response['code'] == 401) {
            $error_msg = 'Authentication failed';
            $error_description = '';
            
            if (isset($response['data']['error'])) {
                $error_msg = $response['data']['error'];
            } elseif (isset($response['data']['error_description'])) {
                $error_msg = $response['data']['error_description'];
            } elseif (isset($response['data']['errorMessages']) && is_array($response['data']['errorMessages'])) {
                $error_msg = implode(', ', $response['data']['errorMessages']);
            }
            
            if (isset($response['data']['error_description'])) {
                $error_description = $response['data']['error_description'];
            }
            
            // Check if this is specifically a MerchantId mismatch error
            $is_merchant_id_error = (
                strpos($error_msg, 'MerchantId') !== false || 
                strpos($error_description, 'MerchantId') !== false
            );
            
            // Log the 401 error with details
            WP_Tran_Database::log(
                $this->merchant_id,
                'api_error',
                'error',
                'Customer login failed with 401 - Merchant token issue',
                array(
                    'error' => $error_msg,
                    'error_description' => $error_description,
                    'merchant_id' => $this->merchant_id,
                    'merchant_id_type' => gettype($this->merchant_id),
                    'has_token' => !empty($this->token),
                    'is_merchant_id_error' => $is_merchant_id_error,
                    'response' => $response['data']
                ),
                false
            );
            
            // Provide more helpful error message for MerchantId issues
            if ($is_merchant_id_error) {
                return array(
                    'success' => false,
                    'error' => 'The merchant ID in your token does not match a valid merchant ID in the API system. Please verify: 1) The merchant ID "' . esc_html($this->merchant_id) . '" is correct and active in the API, 2) The merchant ID format matches what the API expects (check API documentation), 3) Your API account has access to this merchant ID.',
                    'code' => 401,
                    'merchant_id' => $this->merchant_id,
                    'api_error' => $error_msg,
                    'api_error_description' => $error_description
                );
            }
            
            return array(
                'success' => false,
                'error' => $error_msg . ($error_description ? ' - ' . $error_description : '') . ' Please ensure the merchant token is valid and matches your merchant ID.',
                'code' => 401
            );
        }
        
        // Check for success - API returns 200 with status field
        if ($response['success'] && isset($response['data']['status']) && $response['data']['status'] === true) {
            // Extract tokenToUse from response (per Swagger docs)
            $token_value = isset($response['data']['tokenToUse']) ? $response['data']['tokenToUse'] : null;
            
            // Ensure token is a string, not an array
            if (!is_string($token_value) || empty($token_value)) {
                // Log the issue
                WP_Tran_Database::log(
                    $this->merchant_id,
                    'api_error',
                    'error',
                    'Customer login returned non-string token',
                    array(
                        'token_type' => gettype($token_value),
                        'response_data_keys' => is_array($response['data']) ? array_keys($response['data']) : []
                    ),
                    true
                );
                $token_value = null;
            }
            
            $token = $token_value;
            $customer_id = isset($response['data']['custId']) ? $response['data']['custId'] : (isset($response['data']['id']) ? $response['data']['id'] : null);
            
            // API doesn't provide expires_at, so we'll use a default (tokens are typically long-lived)
            $expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));
            
            // Store token only if it's a valid string
            if ($customer_id && $token && is_string($token)) {
                WP_Tran_Database::store_token(
                    $this->merchant_id,
                    $customer_id,
                    'customer',
                    $token,
                    $expires_at
                );
            }
            
            $this->set_token($token);
            
            // Build customer data from response (matching Swagger response structure)
            $customer_data = array(
                'custId' => $customer_id,
                'id' => isset($response['data']['id']) ? $response['data']['id'] : $customer_id,
                'firstName' => isset($response['data']['firstName']) ? $response['data']['firstName'] : null,
                'lastName' => isset($response['data']['lastName']) ? $response['data']['lastName'] : null,
                'middleName' => isset($response['data']['middleName']) ? $response['data']['middleName'] : null,
                'email' => $email,
                'sessionId' => isset($response['data']['sessionId']) ? $response['data']['sessionId'] : null,
                'status' => isset($response['data']['status']) ? $response['data']['status'] : null,
                'statusDescription' => isset($response['data']['statusDescription']) ? $response['data']['statusDescription'] : null,
                'hasValidEsignatures' => isset($response['data']['hasValidEsignatures']) ? $response['data']['hasValidEsignatures'] : null
            );
            
            return array(
                'success' => true,
                'token' => $token,
                'customer_id' => $customer_id,
                'expires_at' => $expires_at,
                'customer_data' => $customer_data,
                'login_response' => $response['data'] // Include full response for reference
            );
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['errorMessages']) && is_array($response['data']['errorMessages']) 
                ? implode(', ', $response['data']['errorMessages'])
                : (isset($response['data']['statusDescription']) ? $response['data']['statusDescription'] : 'Login failed'),
            'code' => $response['code']
        );
    }
    
    /**
     * Get Customer Summary
     * POST /api/v1/Account/GetSummary
     */
    public function get_customer_summary($customer_id = null) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Account/GetSummary';
        
        // Log the request
        WP_Tran_Database::log(
            $this->merchant_id,
            'api_info',
            'info',
            'GetCustomerSummary API request',
            array(
                'endpoint' => $endpoint,
                'customer_id' => $customer_id,
                'has_token' => !empty($this->token),
                'token_length' => $this->token ? strlen($this->token) : 0
            ),
            false
        );
        
        // Some APIs require an empty JSON object {} instead of null body
        // Try with empty object first, fallback to null if needed
        $response = $this->request($endpoint, 'POST', array());
        
        // Log the response
        WP_Tran_Database::log(
            $this->merchant_id,
            $response['success'] ? 'api_info' : 'api_error',
            $response['success'] ? 'info' : 'error',
            'GetCustomerSummary API response',
            array(
                'endpoint' => $endpoint,
                'success' => $response['success'],
                'code' => isset($response['code']) ? $response['code'] : 'unknown',
                'has_data' => isset($response['data']) && !empty($response['data']),
                'error' => isset($response['data']['errorMessages']) ? $response['data']['errorMessages'] : (isset($response['data']['statusDescription']) ? $response['data']['statusDescription'] : null)
            ),
            false
        );
        
        if ($response['success']) {
            return array(
                'success' => true,
                'data' => $response['data']
            );
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['errorMessages']) && is_array($response['data']['errorMessages'])
                ? implode(', ', $response['data']['errorMessages'])
                : (isset($response['data']['statusDescription']) ? $response['data']['statusDescription'] : 'Failed to get customer summary'),
            'code' => $response['code']
        );
    }
    
    /**
     * Update Customer Profile
     * POST /api/v1/Account/UpdateProfile
     */
    public function update_customer_profile($customer_id, $profile_data) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Account/UpdateProfile';
        
        // Log the request
        WP_Tran_Database::log(
            $this->merchant_id,
            'api_info',
            'info',
            'UpdateCustomerProfile API request',
            array(
                'endpoint' => $endpoint,
                'customer_id' => $customer_id,
                'profile_data_keys' => array_keys($profile_data),
                'has_additionalFields' => isset($profile_data['additionalFields'])
            ),
            false
        );
        
        // API requires custEmail as minimum, map our fields to API format
        $api_data = array(
            'custEmail' => isset($profile_data['email']) ? $profile_data['email'] : (isset($profile_data['custEmail']) ? $profile_data['custEmail'] : '')
        );
        
        // Map optional fields that go directly in request
        if (isset($profile_data['mobileNumber'])) {
            $api_data['mobileNumber'] = $profile_data['mobileNumber'];
        }
        if (isset($profile_data['phoneNumber'])) {
            $api_data['phoneNumber'] = $profile_data['phoneNumber'];
        }
        
        // Address fields - send at root level
        if (isset($profile_data['address1'])) {
            $api_data['address1'] = $profile_data['address1'];
        }
        if (isset($profile_data['city'])) {
            $api_data['city'] = $profile_data['city'];
        }
        if (isset($profile_data['state'])) {
            $api_data['state'] = $profile_data['state'];
        }
        if (isset($profile_data['zipCode'])) {
            $api_data['zipCode'] = $profile_data['zipCode'];
        }
        
        // Communication preferences
        if (isset($profile_data['preferences']) && is_array($profile_data['preferences'])) {
            $api_data['preferences'] = $profile_data['preferences'];
        }
        
        // Log the API data being sent (full structure for debugging)
        WP_Tran_Database::log(
            $this->merchant_id,
            'api_info',
            'info',
            'UpdateCustomerProfile API data - final structure',
            array(
                'has_custEmail' => !empty($api_data['custEmail']),
                'has_mobileNumber' => isset($api_data['mobileNumber']),
                'has_phoneNumber' => isset($api_data['phoneNumber']),
                'has_address1' => isset($api_data['address1']),
                'has_city' => isset($api_data['city']),
                'has_state' => isset($api_data['state']),
                'has_zipCode' => isset($api_data['zipCode']),
                'has_preferences' => isset($api_data['preferences']),
                'preferences_keys' => isset($api_data['preferences']) ? array_keys($api_data['preferences']) : [],
                'full_api_data_keys' => array_keys($api_data)
            ),
            false
        );
        
        $response = $this->request($endpoint, 'POST', $api_data);
        
        // Log the response
        WP_Tran_Database::log(
            $this->merchant_id,
            $response['success'] ? 'api_info' : 'api_error',
            $response['success'] ? 'info' : 'error',
            'UpdateCustomerProfile API response',
            array(
                'endpoint' => $endpoint,
                'success' => $response['success'],
                'code' => isset($response['code']) ? $response['code'] : 'unknown',
                'error' => isset($response['data']['errorMessages']) ? $response['data']['errorMessages'] : (isset($response['data']['statusDescription']) ? $response['data']['statusDescription'] : null)
            ),
            false
        );
        
        if ($response['success']) {
            return array(
                'success' => true,
                'data' => $response['data']
            );
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['errorMessages']) && is_array($response['data']['errorMessages'])
                ? implode(', ', $response['data']['errorMessages'])
                : (isset($response['data']['statusDescription']) ? $response['data']['statusDescription'] : 'Failed to update customer profile'),
            'code' => $response['code']
        );
    }
    
    /**
     * Customer Logout
     * POST /api/v1/Auth/Logout
     * Requires UserSession in request body
     */
    public function customer_logout($customer_id = null, $session_id = null) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Auth/Logout';
        
        // API requires UserSession object in request body
        $data = array(
            'sessionId' => $session_id ?: (WP_Tran_Session::get('session_id') ?: ''),
            'userId' => $customer_id ? intval($customer_id) : 0
        );
        
        $response = $this->request($endpoint, 'POST', $data);
        
        // Delete stored token regardless of API response
        if ($customer_id) {
            WP_Tran_Database::delete_token(
                $this->merchant_id,
                $customer_id,
                'customer'
            );
        }
        
        $this->set_token(null);
        
        if ($response['success']) {
            return array(
                'success' => true,
                'message' => 'Logged out successfully'
            );
        }
        
        // Even if API call fails, we've cleared local token
        return array(
            'success' => true,
            'message' => 'Logged out locally',
            'api_error' => isset($response['data']['errorMessages']) && is_array($response['data']['errorMessages'])
                ? implode(', ', $response['data']['errorMessages'])
                : (isset($response['data']['statusDescription']) ? $response['data']['statusDescription'] : null)
        );
    }
    
    /**
     * Get Account History
     * POST /api/v1/Account/GetAccountHistory
     * Returns loan history and payment history
     */
    public function get_account_history($include_loan_history = true, $include_payment_history = true) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Account/GetAccountHistory';
        
        $data = array(
            'includeLoanHistory' => $include_loan_history,
            'includePaymentHistory' => $include_payment_history
        );
        
        $response = $this->request($endpoint, 'POST', $data);
        
        if ($response['success']) {
            return array(
                'success' => true,
                'data' => $response['data']
            );
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['statusDescription']) 
                ? $response['data']['statusDescription'] 
                : 'Failed to retrieve account history',
            'code' => $response['code']
        );
    }
    
    /**
     * Get Payment Information
     * POST /api/v1/Account/GetPayment
     * Returns payment details, amounts due, bank accounts, pending transactions
     */
    public function get_payment($payment_date, $payment_mode_code, $delete_pending_transactions = false) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Account/GetPayment';
        
        $data = array(
            'paymentDate' => $payment_date,
            'paymentModeCode' => $payment_mode_code,
            'deletePendingTransactions' => $delete_pending_transactions
        );
        
        $response = $this->request($endpoint, 'POST', $data);
        
        if ($response['success']) {
            return array(
                'success' => true,
                'data' => $response['data']
            );
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['statusDescription']) 
                ? $response['data']['statusDescription'] 
                : 'Failed to retrieve payment information',
            'code' => $response['code']
        );
    }
    
    /**
     * Post Payment
     * POST /api/v1/Account/PostPayment
     * Submit a payment
     */
    public function post_payment($payment_data) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Account/PostPayment';
        
        // Validate required fields
        if (!isset($payment_data['paymentModeCode']) || !isset($payment_data['paymentTypeCode']) || !isset($payment_data['postPayments'])) {
            return array(
                'success' => false,
                'error' => 'Missing required payment fields'
            );
        }
        
        // Validate postPayments array has valid applNo
        if (isset($payment_data['postPayments']) && is_array($payment_data['postPayments'])) {
            foreach ($payment_data['postPayments'] as $index => $payment) {
                // Check if applNo exists and is valid (can be string or int)
                $appl_no_value = isset($payment['applNo']) ? $payment['applNo'] : null;
                $appl_no_int = is_numeric($appl_no_value) ? intval($appl_no_value) : 0;
                
                if (empty($appl_no_value) || $appl_no_int <= 0) {
                    WP_Tran_Database::log(
                        $this->merchant_id,
                        'api_error',
                        'error',
                        'PostPayment - Invalid applNo in postPayments',
                        array(
                            'payment_index' => $index,
                            'applNo_raw' => $appl_no_value,
                            'applNo_type' => gettype($appl_no_value),
                            'applNo_int' => $appl_no_int,
                            'payment_data' => $payment,
                            'all_postPayments' => $payment_data['postPayments']
                        ),
                        false
                    );
                    return array(
                        'success' => false,
                        'error' => 'Invalid application number in payment data'
                    );
                }
                
                // Ensure applNo is an integer (most APIs expect numeric IDs as integers in JSON)
                // JSON will serialize integers properly
                if (is_numeric($appl_no_value) && $appl_no_int > 0) {
                    $payment_data['postPayments'][$index]['applNo'] = $appl_no_int;
                }
            }
        }
        
        // Log the exact data being sent to API
        WP_Tran_Database::log(
            $this->merchant_id,
            'api_info',
            'info',
            'PostPayment - Sending to API',
            array(
                'endpoint' => $endpoint,
                'paymentModeCode' => isset($payment_data['paymentModeCode']) ? $payment_data['paymentModeCode'] : 'missing',
                'paymentTypeCode' => isset($payment_data['paymentTypeCode']) ? $payment_data['paymentTypeCode'] : 'missing',
                'postPayments_count' => isset($payment_data['postPayments']) ? count($payment_data['postPayments']) : 0,
                'first_payment_applNo' => isset($payment_data['postPayments'][0]['applNo']) ? $payment_data['postPayments'][0]['applNo'] : 'missing',
                'first_payment_amount' => isset($payment_data['postPayments'][0]['paymentAmount']) ? $payment_data['postPayments'][0]['paymentAmount'] : 'missing',
                'first_payment_date' => isset($payment_data['postPayments'][0]['paymentDate']) ? $payment_data['postPayments'][0]['paymentDate'] : 'missing',
                'full_payment_data' => $payment_data
            ),
            false
        );
        
        // Log the exact JSON that will be sent
        $json_to_send = json_encode($payment_data, JSON_UNESCAPED_SLASHES);
        
        // Also log to error_log for immediate debugging
        error_log('[WP_TRAN] PostPayment Request Data: ' . print_r($payment_data, true));
        error_log('[WP_TRAN] PostPayment JSON Body: ' . $json_to_send);
        error_log('[WP_TRAN] PostPayment JSON Pretty: ' . json_encode($payment_data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
        
        WP_Tran_Database::log(
            $this->merchant_id,
            'api_info',
            'info',
            'PostPayment - JSON body being sent',
            array(
                'json_body' => $json_to_send,
                'json_pretty' => json_encode($payment_data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
                'postPayments_structure' => isset($payment_data['postPayments']) ? $payment_data['postPayments'] : 'missing'
            ),
            false
        );
        
        $response = $this->request($endpoint, 'POST', $payment_data);
        
        // Log the API response
        WP_Tran_Database::log(
            $this->merchant_id,
            'api_info',
            $response['success'] ? 'info' : 'error',
            'PostPayment - API response',
            array(
                'success' => $response['success'],
                'status' => isset($response['data']['status']) ? $response['data']['status'] : 'unknown',
                'statusDescription' => isset($response['data']['statusDescription']) ? $response['data']['statusDescription'] : 'none',
                'has_postedPayments' => isset($response['data']['postedPayments']) && !empty($response['data']['postedPayments']),
                'response_data_keys' => isset($response['data']) && is_array($response['data']) ? array_keys($response['data']) : array()
            ),
            false
        );
        
        if ($response['success']) {
            return array(
                'success' => true,
                'data' => $response['data']
            );
        }
        
        // Extract error messages
        $error_messages = array();
        if (isset($response['data']['errorMessages']) && is_array($response['data']['errorMessages'])) {
            $error_messages = $response['data']['errorMessages'];
        } elseif (isset($response['data']['statusDescription'])) {
            $error_messages[] = $response['data']['statusDescription'];
        } else {
            $error_messages[] = 'Payment failed';
        }
        
        return array(
            'success' => false,
            'error' => implode(', ', $error_messages),
            'errors' => $error_messages,
            'warnings' => isset($response['data']['warningMessages']) && is_array($response['data']['warningMessages']) 
                ? $response['data']['warningMessages'] 
                : array(),
            'code' => $response['code']
        );
    }
    
    /**
     * Get Documents
     * POST /api/v1/Account/GetDocuments
     * Returns statements and documents
     */
    public function get_documents($appl_no, $payment_type = null, $pdf_only = false) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Account/GetDocuments';
        
        $data = array(
            'applNo' => intval($appl_no),
            'pdfOnly' => $pdf_only
        );
        
        if ($payment_type !== null) {
            $data['paymentType'] = $payment_type;
        }
        
        $response = $this->request($endpoint, 'POST', $data);
        
        if ($response['success']) {
            return array(
                'success' => true,
                'data' => $response['data']
            );
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['statusDescription']) 
                ? $response['data']['statusDescription'] 
                : 'Failed to retrieve documents',
            'code' => $response['code']
        );
    }
    
    /**
     * Post Transaction (Draw/Advance)
     * POST /api/v1/Account/PostTransaction
     * Request a loan draw or advance
     */
    public function post_transaction($transaction_amount, $transaction_date, $transaction_code, $is_same_day = false, $appl_no = null) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Account/PostTransaction';
        
        $data = array(
            'transactionAmount' => floatval($transaction_amount),
            'transactionDate' => $transaction_date,
            'transactionCode' => $transaction_code,
            'isSameDay' => $is_same_day
        );
        
        // Include applNo if provided (some API versions may require it)
        if ($appl_no !== null && $appl_no > 0) {
            $data['applNo'] = intval($appl_no);
        }
        
        $response = $this->request($endpoint, 'POST', $data);
        
        if ($response['success']) {
            return array(
                'success' => true,
                'data' => $response['data']
            );
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['statusDescription']) 
                ? $response['data']['statusDescription'] 
                : 'Failed to post transaction',
            'code' => $response['code']
        );
    }
    
    /**
     * Get Transaction Details
     * POST /api/v1/Account/GetTransaction
     * Get detailed information about a specific transaction
     */
    public function get_transaction($transaction_id) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Account/GetTransaction';
        
        $data = array(
            'transactinId' => $transaction_id // Note: API uses this spelling
        );
        
        $response = $this->request($endpoint, 'POST', $data);
        
        if ($response['success']) {
            return array(
                'success' => true,
                'data' => $response['data']
            );
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['statusDescription']) 
                ? $response['data']['statusDescription'] 
                : 'Failed to retrieve transaction',
            'code' => $response['code']
        );
    }
    
    /**
     * Get Applications
     * GET /api/v1/Applications
     * Get all applications for the current customer
     */
    public function get_applications() {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Applications';
        
        $response = $this->request($endpoint, 'GET');
        
        if ($response['success']) {
            $data = $response['data'];
            
            // If status is false AND statusDescription indicates "Not Yet Implemented", return error
            if (isset($data['status']) && $data['status'] === false) {
                $status_desc = isset($data['statusDescription']) ? $data['statusDescription'] : '';
                
                // Check if this is a "Not Yet Implemented" response
                if (stripos($status_desc, 'not yet implemented') !== false) {
                    return array(
                        'success' => false,
                        'error' => $status_desc,
                        'code' => isset($response['code']) ? $response['code'] : null,
                        'data' => $data
                    );
                }
                
                // If status is false but no clear error message, check if applications array exists
                // Some APIs might return status: false but still provide data
                if (isset($data['applications']) && is_array($data['applications'])) {
                    // Even if status is false, if we have applications array, return it
                    return array(
                        'success' => true,
                        'data' => $data,
                        'warning' => $status_desc ?: 'Status is false but applications data found'
                    );
                }
                
                // Status is false and no applications array - return error
                return array(
                    'success' => false,
                    'error' => $status_desc ?: 'Failed to retrieve applications',
                    'code' => isset($response['code']) ? $response['code'] : null,
                    'data' => $data
                );
            }
            
            // Status is true or not set - check if we have applications data
            // applications can be an empty array (valid) or null (might indicate no applications)
            if (isset($data['applications'])) {
                // applications exists - return success (even if it's an empty array or null)
                return array(
                    'success' => true,
                    'data' => $data
                );
            }
            
            // No applications field at all - might be a different response structure
            return array(
                'success' => true,
                'data' => $data
            );
        }
        
        // HTTP request failed
        return array(
            'success' => false,
            'error' => isset($response['data']['statusDescription']) 
                ? $response['data']['statusDescription'] 
                : 'Failed to retrieve applications',
            'code' => $response['code'],
            'data' => isset($response['data']) ? $response['data'] : array()
        );
    }
    
    /**
     * Update Application
     * POST /api/v1/Applications
     * Update an application (e.g., change requested draw amount)
     */
    public function update_application($requested_draw_amount) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Applications';
        
        $data = array(
            'requestedDrawAmount' => floatval($requested_draw_amount)
        );
        
        $response = $this->request($endpoint, 'POST', $data);
        
        if ($response['success']) {
            return array(
                'success' => true,
                'data' => $response['data']
            );
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['statusDescription']) 
                ? $response['data']['statusDescription'] 
                : 'Failed to update application',
            'code' => $response['code']
        );
    }
    
    /**
     * Void Application
     * POST /api/v1/Applications/void
     * Void an application
     */
    public function void_application($void_reason = null) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Applications/void';
        
        $data = array();
        if ($void_reason !== null) {
            $data['voidReason'] = sanitize_text_field($void_reason);
        }
        
        $response = $this->request($endpoint, 'POST', $data);
        
        if ($response['success']) {
            return array(
                'success' => true,
                'data' => $response['data']
            );
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['statusDescription']) 
                ? $response['data']['statusDescription'] 
                : 'Failed to void application',
            'code' => $response['code']
        );
    }
    
    /**
     * Save Note
     * POST /api/v1/Account/SaveNote
     * Save a note about the account
     */
    public function save_note($note, $is_urgent = false) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Account/SaveNote';
        
        $data = array(
            'note' => sanitize_textarea_field($note),
            'isUrgent' => $is_urgent
        );
        
        $response = $this->request($endpoint, 'POST', $data);
        
        if ($response['success']) {
            return array(
                'success' => true,
                'data' => $response['data']
            );
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['statusDescription']) 
                ? $response['data']['statusDescription'] 
                : 'Failed to save note',
            'code' => $response['code']
        );
    }
    
    /**
     * Contact Us
     * POST /api/v1/Account/ContactUs
     * Send a contact/support message
     */
    public function contact_us($contact_data) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Account/ContactUs';
        
        $data = array(
            'firstName' => sanitize_text_field($contact_data['firstName']),
            'lastName' => sanitize_text_field($contact_data['lastName']),
            'contactEmail' => sanitize_email($contact_data['contactEmail']),
            'messageCategory' => sanitize_text_field($contact_data['messageCategory']),
            'messageBody' => sanitize_textarea_field($contact_data['messageBody'])
        );
        
        if (isset($contact_data['contactPhone'])) {
            $data['contactPhone'] = sanitize_text_field($contact_data['contactPhone']);
        }
        
        $response = $this->request($endpoint, 'POST', $data);
        
        if ($response['success']) {
            return array(
                'success' => true,
                'data' => $response['data']
            );
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['statusDescription']) 
                ? $response['data']['statusDescription'] 
                : 'Failed to send message',
            'code' => $response['code']
        );
    }
    
    /**
     * Save Signatures
     * POST /api/v1/Account/SaveSignatures
     * Save e-signatures for documents
     */
    public function save_signatures($signatures_data, $payment_method_id = null, $is_military_personnel = false) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Account/SaveSignatures';
        
        $data = array(
            'signaturesData' => $signatures_data,
            'isMilitaryPersonnel' => $is_military_personnel
        );
        
        if ($payment_method_id !== null) {
            $data['paymentMethodID'] = intval($payment_method_id);
        }
        
        $response = $this->request($endpoint, 'POST', $data);
        
        if ($response['success']) {
            return array(
                'success' => true,
                'data' => $response['data']
            );
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['statusDescription']) 
                ? $response['data']['statusDescription'] 
                : 'Failed to save signatures',
            'code' => $response['code']
        );
    }
    
    /**
     * Process Application (full DOSvcRequest)
     * POST /api/v1/Account/ProcessApplication
     *
     * @param array $dosvc_request transactionInfo + extTransactionData
     * @return array
     */
    public function process_application($dosvc_request) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Account/ProcessApplication';

        $request_data = array(
            'transactionInfo' => isset($dosvc_request['transactionInfo']) ? $dosvc_request['transactionInfo'] : array(),
            'extTransactionData' => isset($dosvc_request['extTransactionData']) ? $dosvc_request['extTransactionData'] : array(),
        );

        $log_data = $request_data;
        if (isset($log_data['extTransactionData']['customer']['custSSN'])) {
            $log_data['extTransactionData']['customer']['custSSN'] = '***';
        }
        if (isset($log_data['extTransactionData']['bank']['acctNo'])) {
            $log_data['extTransactionData']['bank']['acctNo'] = '****';
        }
        WP_Tran_Database::log(
            $this->merchant_id,
            'api_info',
            'info',
            'ProcessApplication - Request structure',
            $log_data,
            false
        );

        $response = $this->request($endpoint, 'POST', $request_data);

        $resp_code = isset($response['code']) ? intval($response['code']) : 0;
        if ($resp_code === 401 || $resp_code === 403 || $resp_code === 400 || $resp_code === 422 || $resp_code >= 500) {
            $log_data = array(
                'success' => $response['success'],
                'code' => $resp_code,
                'error' => isset($response['error']) ? $response['error'] : null,
                'data' => isset($response['data']) ? $response['data'] : null,
            );
            $correlation = $this->correlation_headers_for_log(isset($response['headers']) ? $response['headers'] : array());
            if (!empty($correlation)) {
                $log_data['correlation_headers'] = $correlation;
            }
            WP_Tran_Database::log(
                $this->merchant_id,
                'api_error',
                'error',
                'ProcessApplication - Response',
                $log_data,
                false
            );
        }

        if ($response['success']) {
            $data = $response['data'];
            if ($this->express_payload_body_indicates_api_failure($data)) {
                $failure_response = $response;
                $failure_response['success'] = false;
                return array(
                    'success' => false,
                    'error' => $this->process_application_failure_message($failure_response),
                    'code' => isset($response['code']) ? $response['code'] : 200,
                    'data' => is_array($data) ? $data : null,
                );
            }
            $data = $this->normalize_process_application_response_body($data);
            if (is_array($data) && array_key_exists('success', $data) && !$data['success']) {
                $failure_response = $response;
                $failure_response['success'] = false;
                $failure_response['data'] = $data;
                return array(
                    'success' => false,
                    'error' => $this->process_application_failure_message($failure_response),
                    'code' => isset($response['code']) ? $response['code'] : 200,
                    'data' => $data,
                );
            }

            return array(
                'success' => true,
                'data' => $data,
            );
        }

        return array(
            'success' => false,
            'error' => $this->process_application_failure_message($response),
            'code' => isset($response['code']) ? $response['code'] : null,
            'data' => isset($response['data']) ? $response['data'] : null,
        );
    }

    /**
     * @param mixed $data
     * @return mixed
     */
    private function normalize_process_application_response_body($data) {
        if (!is_array($data)) {
            return $data;
        }
        $pairs = array(
            'TokenToUse' => 'tokenToUse',
            'ExtTransactionId' => 'extTransactionId',
            'TransactionDate' => 'transactionDate',
            'ApplicationId' => 'applicationId',
            'CustomerId' => 'customerId',
            'ApprovedAmount' => 'approvedAmount',
            'Success' => 'success',
            'Message' => 'message',
            'Apr' => 'apr',
            'AppStatus' => 'appStatus',
            'LoanStatus' => 'loanStatus',
        );
        foreach ($pairs as $from => $to) {
            if (!array_key_exists($to, $data) && array_key_exists($from, $data)) {
                $data[$to] = $data[$from];
            }
        }
        if (array_key_exists('Success', $data) && !array_key_exists('success', $data)) {
            $data['success'] = $data['Success'];
        }
        return $data;
    }

    /**
     * @param array $response
     * @return string
     */
    private function process_application_failure_message($response) {
        $raw = $this->express_application_failure_message_extract($response);
        $code = isset($response['code']) ? intval($response['code']) : 0;
        if (in_array($code, array(401, 403), true) && $this->message_looks_like_merchant_id_mismatch($raw, $response)) {
            $user = sprintf(
                /* translators: %s: merchant ID from plugin settings */
                __('Unable to submit the application: the API token does not match merchant ID %s. In Transite Settings → API, use an Initial Auth Token issued for that merchant on the configured API base URL (same token that works in Postman).', 'wptran'),
                $this->merchant_id
            );
            return apply_filters('wptran_process_application_error_message', $user, $response, $raw);
        }
        if ($this->response_looks_like_underwriting_store_error($response, $raw)) {
            $user = $this->underwriting_configuration_error_message($response);
            return apply_filters('wptran_process_application_error_message', $user, $response, $raw);
        }
        $user = $this->sanitize_express_infra_message_for_user($raw);
        return apply_filters('wptran_process_application_error_message', $user, $response, $raw);
    }

    /**
     * QA ProcessApplication maps the merchant to legacy underwriting XML (store/user/password).
     *
     * @param array $response
     * @param string $raw
     * @return bool
     */
    private function response_looks_like_underwriting_store_error($response, $raw) {
        $parts = array();
        if (is_string($raw) && trim($raw) !== '') {
            $parts[] = $raw;
        }
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        foreach (array('title', 'Title', 'detail', 'Detail', 'type', 'Type') as $k) {
            if (isset($data[$k]) && is_string($data[$k])) {
                $parts[] = $data[$k];
            }
        }
        $haystack = strtolower(implode(' ', $parts));
        if ($haystack === '') {
            return false;
        }
        return strpos($haystack, 'filluwsxmlrequest') !== false
            || strpos($haystack, 'underwriting controller error') !== false
            || strpos($haystack, 'argumentoutofrangeexception') !== false;
    }

    /**
     * @param array $response
     * @return string
     */
    private function underwriting_configuration_error_message($response) {
        $trace = $this->extract_api_trace_reference($response);
        $mkt_codes = (string) get_option('wptran_process_application_mkt_codes', '');
        $pd_from = (string) get_option('wptran_process_application_pd_loan_rcvd_from', '');
        $config_bits = array();
        if ($mkt_codes !== '') {
            $config_bits[] = 'mktCodes=' . $mkt_codes;
        }
        if ($pd_from !== '') {
            $config_bits[] = 'pdLoanRcvdFrom=' . $pd_from;
        }
        $sent_note = $config_bits !== array()
            ? ' ' . sprintf(__('(Sent in request: %s.)', 'wptran'), implode(', ', $config_bits))
            : '';

        $message = sprintf(
            /* translators: 1: merchant ID, 2: note about fields already sent */
            __('The lending platform rejected merchant %1$s while building legacy underwriting credentials (store / user / password). Those values are configured on the API server for this merchant — not in the application form.%2$s Ask the API team to configure underwriting store credentials for merchantIdKey %1$s on QA.', 'wptran'),
            $this->merchant_id,
            $sent_note
        );
        if ($trace !== '') {
            $message .= ' ' . sprintf(__('Reference: %s', 'wptran'), $trace);
        }
        error_log('[WP_TRAN] ProcessApplication underwriting store mapping failed for merchant ' . $this->merchant_id
            . ($config_bits !== array() ? ' — request included ' . implode(', ', $config_bits) : '')
            . ($trace !== '' ? ' — traceId ' . $trace : ''));
        return $message;
    }

    /**
     * @param array $response
     * @return string
     */
    private function extract_api_trace_reference($response) {
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        foreach (array('traceId', 'TraceId', 'CorrelationId', 'correlationId') as $k) {
            if (isset($data[$k]) && is_string($data[$k]) && trim($data[$k]) !== '') {
                return trim($data[$k]);
            }
        }
        return '';
    }

    /**
     * Process Express Application
     * POST /api/v1/Account/ProcessExpressApplication
     * Submit a quick application for processing
     * 
     * @param array $application_data Array with customerInfo, bankAccountInfo, payrollInfo, applicationInfo
     * @return array Response with success status, isApproved, approvedAmount, documentID, etc.
     */
    public function process_express_application($application_data) {
        $api_path = $this->get_api_path();
        // Based on OpenAPI spec: /api/v1/Account/ProcessExpressApplication
        $endpoint = $api_path . '/Account/ProcessExpressApplication';
        
        // The API error "MerchantId in Token does not match" suggests the API reads merchant ID from the token itself
        // The query parameter might not be needed, but let's try without it first since the error says it's checking the token
        // If the merchant ID is in the token, it should be validated from there
        // Note: Some APIs ignore query params when they expect the merchant ID in the token
        
        // Log merchant ID being used for debugging
        WP_Tran_Database::log(
            $this->merchant_id,
            'api_info',
            'info',
            'ProcessExpressApplication - Merchant ID verification',
            array(
                'merchant_id' => $this->merchant_id,
                'merchant_id_length' => strlen($this->merchant_id),
                'merchant_id_type' => gettype($this->merchant_id),
                'has_token' => !empty($this->token),
                'token_length' => $this->token ? strlen($this->token) : 0
            ),
            false
        );
        
        // Log endpoint and request data structure
        WP_Tran_Database::log(
            $this->merchant_id,
            'api_info',
            'info',
            'ProcessExpressApplication - Preparing request',
            array(
                'endpoint' => $endpoint,
                'has_customerInfo' => isset($application_data['customerInfo']),
                'has_bankAccountInfo' => isset($application_data['bankAccountInfo']),
                'has_payrollInfo' => isset($application_data['payrollInfo']),
                'has_applicationInfo' => isset($application_data['applicationInfo']),
                'has_token' => !empty($this->token)
            ),
            false
        );
        
        // Build request body according to API spec
        // The API schema has "additionalProperties": false, so we must match exactly
        // Empty strings have already been converted to null in the mapping function
        // Don't use clean_request_data here - it might remove required nullable fields
        // NOTE: Do NOT add merchantId to the request body - it violates "additionalProperties": false
        // The merchant ID must come from the token (initial auth token or merchant token)
        $request_data = array(
            'customerInfo' => isset($application_data['customerInfo']) ? $application_data['customerInfo'] : array(),
            'bankAccountInfo' => isset($application_data['bankAccountInfo']) ? $application_data['bankAccountInfo'] : array(),
            'payrollInfo' => isset($application_data['payrollInfo']) ? $application_data['payrollInfo'] : array(),
            'applicationInfo' => isset($application_data['applicationInfo']) ? $application_data['applicationInfo'] : array()
        );
        
        // Log sanitized request data (no sensitive info)
        $log_data = $request_data;
        if (isset($log_data['customerInfo']['last4SSN'])) {
            $log_data['customerInfo']['last4SSN'] = '****';
        }
        if (isset($log_data['bankAccountInfo']['accountNumber'])) {
            $log_data['bankAccountInfo']['accountNumber'] = '****';
        }
        WP_Tran_Database::log(
            $this->merchant_id,
            'api_info',
            'info',
            'ProcessExpressApplication - Request data structure',
            $log_data,
            false
        );
        
        $response = $this->request($endpoint, 'POST', $request_data);

        // Some API environments reject nullable fields even when schema marks them nullable.
        // If validation fails, retry once with null values removed.
        if (
            !$response['success'] &&
            isset($response['code']) &&
            in_array(intval($response['code']), array(400, 422), true)
        ) {
            $clean_request_data = $this->remove_null_values($request_data);
            if ($clean_request_data !== $request_data) {
                WP_Tran_Database::log(
                    $this->merchant_id,
                    'api_info',
                    'info',
                    'ProcessExpressApplication - Retrying with null values removed',
                    array(
                        'original_customer_keys' => isset($request_data['customerInfo']) ? array_keys($request_data['customerInfo']) : array(),
                        'cleaned_customer_keys' => isset($clean_request_data['customerInfo']) ? array_keys($clean_request_data['customerInfo']) : array()
                    ),
                    false
                );
                $response = $this->request($endpoint, 'POST', $clean_request_data);
            }
        }

        // Some environments return HTTP 500 when null fields trigger an internal error; retry once without nulls.
        // Skip when the body is clearly a platform/DB outage — a second identical round-trip only doubles wait time.
        if (
            !$response['success'] &&
            isset($response['code']) &&
            intval($response['code']) === 500 &&
            !$this->message_looks_like_platform_unavailable($this->express_application_failure_message_extract($response))
        ) {
            $clean_request_data = $this->remove_null_values($request_data);
            if ($clean_request_data !== $request_data) {
                WP_Tran_Database::log(
                    $this->merchant_id,
                    'api_info',
                    'info',
                    'ProcessExpressApplication - Retrying after HTTP 500 with null values removed',
                    array(
                        'original_customer_keys' => isset($request_data['customerInfo']) ? array_keys($request_data['customerInfo']) : array(),
                        'cleaned_customer_keys' => isset($clean_request_data['customerInfo']) ? array_keys($clean_request_data['customerInfo']) : array(),
                        'prior_http_code' => 500
                    ),
                    false
                );
                $response = $this->request($endpoint, 'POST', $clean_request_data);
            }
        }
        
        // Log response with full details for debugging
        $log_data = array(
            'success' => $response['success'],
            'code' => isset($response['code']) ? $response['code'] : 'N/A',
            'error' => isset($response['error']) ? $response['error'] : null,
            'has_data' => isset($response['data']),
            'data_keys' => isset($response['data']) && is_array($response['data']) ? array_keys($response['data']) : null
        );
        
        // For 400, 422, and server errors, log parsed data and truncated raw body (HTML stack traces, ProblemDetails, etc.)
        $resp_code = isset($response['code']) ? intval($response['code']) : 0;
        if ($resp_code === 400 || $resp_code === 422 || $resp_code >= 500) {
            $log_data['full_response_data'] = isset($response['data']) ? $response['data'] : 'No data in response';
            $raw = isset($response['raw_body']) ? (string) $response['raw_body'] : '';
            $log_data['raw_response'] = strlen($raw) > 2000 ? substr($raw, 0, 2000) . '... (truncated)' : ($raw !== '' ? $raw : 'No raw body');
            $correlation = $this->correlation_headers_for_log(isset($response['headers']) ? $response['headers'] : array());
            if (!empty($correlation)) {
                $log_data['correlation_headers'] = $correlation;
            }
        }
        
        WP_Tran_Database::log(
            $this->merchant_id,
            $response['success'] ? 'api_info' : 'api_error',
            $response['success'] ? 'info' : 'error',
            'ProcessExpressApplication - Response',
            $log_data,
            false
        );
        
        if ($response['success']) {
            $data = $response['data'];

            // Some .NET APIs return HTTP 2xx with a JSON body where Status/StatusDescription indicate failure.
            if ($this->express_payload_body_indicates_api_failure($data)) {
                $failure_response = $response;
                $failure_response['success'] = false;
                $failure_response['data'] = is_array($data) ? $data : array();

                return array(
                    'success' => false,
                    'error' => $this->express_application_failure_message($failure_response),
                    'code' => isset($response['code']) ? $response['code'] : 200,
                    'data' => is_array($data) ? $data : null,
                );
            }

            $data = $this->normalize_process_express_response_body($data);

            return array(
                'success' => true,
                'data' => $data
            );
        }
        
        $error_message = $this->express_application_failure_message($response);

        return array(
            'success' => false,
            'error' => $error_message,
            'code' => isset($response['code']) ? $response['code'] : null,
            'data' => isset($response['data']) ? $response['data'] : null
        );
    }

    /**
     * True when ProcessExpress JSON uses Status=false (HTTP may still be 2xx).
     *
     * @param mixed $data
     * @return bool
     */
    private function express_payload_body_indicates_api_failure($data) {
        if (!is_array($data)) {
            return false;
        }

        if (array_key_exists('Status', $data)) {
            $s = $data['Status'];
            if ($s === false || $s === 0 || $s === '0' || $s === 'false' || $s === 'False') {
                return true;
            }
        }

        if (array_key_exists('status', $data)) {
            $s = $data['status'];
            if ($s === false || $s === 0 || $s === '0' || $s === 'false') {
                return true;
            }
        }

        return false;
    }

    /**
     * Map common PascalCase .NET property names to camelCase expected by WP_Tran_Express_Application_Service.
     *
     * @param mixed $data
     * @return mixed
     */
    private function normalize_process_express_response_body($data) {
        if (!is_array($data)) {
            return $data;
        }

        $pairs = array(
            'DocumentID' => 'documentID',
            'ApplNo' => 'applNo',
            'IsApproved' => 'isApproved',
            'DenialReasons' => 'denialReasons',
            'CalledFrom' => 'calledFrom',
            'ApprovedAmount' => 'approvedAmount',
        );

        foreach ($pairs as $from => $to) {
            if (!array_key_exists($to, $data) && array_key_exists($from, $data)) {
                $data[$to] = $data[$from];
            }
        }

        if (
            (!isset($data['documentID']) || intval($data['documentID']) <= 0)
            && isset($data['result'])
            && is_array($data['result'])
        ) {
            $inner = $this->normalize_process_express_response_body($data['result']);
            if (is_array($inner)) {
                foreach ($pairs as $from => $to) {
                    if (!array_key_exists($to, $data) && array_key_exists($to, $inner)) {
                        $data[$to] = $inner[$to];
                    }
                    if (!array_key_exists($to, $data) && array_key_exists($from, $inner)) {
                        $data[$to] = $inner[$from];
                    }
                }
            }
        }

        return $data;
    }

    /**
     * Raw vendor/API error text for ProcessExpressApplication (for logging and platform detection).
     *
     * @param array $response Return value from request().
     * @return string
     */
    private function express_application_failure_message_extract($response) {
        if (isset($response['error']) && is_string($response['error']) && trim($response['error']) !== '') {
            return trim($response['error']);
        }

        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();

        $string_fields = array(
            'statusDescription',
            'StatusDescription',
            'message',
            'Message',
            'error',
            'Error',
            'error_description',
            'detail',
            'Detail',
            'exceptionMessage',
            'ExceptionMessage',
        );
        foreach ($string_fields as $key) {
            if (!isset($data[$key]) || !is_string($data[$key])) {
                continue;
            }
            $msg = trim($data[$key]);
            if ($msg !== '') {
                return $msg;
            }
        }

        $title = null;
        if (isset($data['title']) && is_string($data['title'])) {
            $title = trim($data['title']);
        } elseif (isset($data['Title']) && is_string($data['Title'])) {
            $title = trim($data['Title']);
        }
        $detail = null;
        if (isset($data['detail']) && is_string($data['detail'])) {
            $detail = trim($data['detail']);
        } elseif (isset($data['Detail']) && is_string($data['Detail'])) {
            $detail = trim($data['Detail']);
        }
        if ($title !== null && $title !== '') {
            return $detail !== null && $detail !== '' ? $title . ': ' . $detail : $title;
        }

        if (isset($data['errors']) && is_array($data['errors'])) {
            $parts = array();
            foreach ($data['errors'] as $field_errors) {
                if (is_string($field_errors)) {
                    $t = trim($field_errors);
                    if ($t !== '') {
                        $parts[] = $t;
                    }
                    continue;
                }
                if (!is_array($field_errors)) {
                    continue;
                }
                foreach ($field_errors as $msg) {
                    if (is_string($msg)) {
                        $t = trim($msg);
                        if ($t !== '') {
                            $parts[] = $t;
                        }
                    }
                }
            }
            if (!empty($parts)) {
                return implode('; ', array_slice(array_unique($parts), 0, 8));
            }
        }

        $code = isset($response['code']) ? intval($response['code']) : 0;
        if ($code > 0) {
            return sprintf('Failed to process application (HTTP %d).', $code);
        }

        return 'Failed to process application';
    }

    /**
     * True when the API message indicates platform/SQL/EF outages, not customer validation.
     *
     * @param string $message Extracted API message.
     * @return bool
     */
    /**
     * @param string $message Extracted message.
     * @param array $response Optional full response for OAuth error bodies.
     * @return bool
     */
    private function message_looks_like_merchant_id_mismatch($message, $response = array()) {
        $parts = array();
        if (is_string($message) && trim($message) !== '') {
            $parts[] = $message;
        }
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        foreach (array('error', 'error_description', 'Error', 'ErrorDescription') as $k) {
            if (isset($data[$k]) && is_string($data[$k])) {
                $parts[] = $data[$k];
            }
        }
        $haystack = strtolower(implode(' ', $parts));
        if ($haystack === '') {
            return false;
        }
        return strpos($haystack, 'merchantid') !== false
            || strpos($haystack, 'merchant id') !== false
            || strpos($haystack, 'merchantid in token') !== false;
    }

    private function message_looks_like_platform_unavailable($message) {
        if (!is_string($message) || trim($message) === '') {
            return false;
        }
        $lower = strtolower($message);
        $needles = array(
            'transient failure',
            'enableretryonfailure',
            'usesqlserver',
            'sql server',
            'named pipes',
            'could not open a connection',
            'establishing a connection to sql',
            'network-related or instance-specific',
            'an error occured. please try again later',
            'curl error 28',
            'failed to connect',
            'timeout was reached',
            'operation timed out',
            'connection timeout',
        );
        foreach ($needles as $needle) {
            if (strpos($lower, $needle) !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Replace technical SQL/EF messages with a short, user-safe string.
     *
     * @param string $message Extracted API message.
     * @return string
     */
    private function sanitize_express_infra_message_for_user($message) {
        if ($this->message_looks_like_platform_unavailable($message)) {
            return __(
                'The application service is temporarily unavailable. Please try again in a few minutes.',
                'wptran'
            );
        }
        return $message;
    }

    /**
     * Build a user-facing message from ProcessExpressApplication failure (non-2xx or transport error).
     *
     * @param array $response Return value from request() (success, data, code, raw_body, optional error).
     * @return string
     */
    private function express_application_failure_message($response) {
        $raw = $this->express_application_failure_message_extract($response);
        $user = $this->sanitize_express_infra_message_for_user($raw);
        return apply_filters('wptran_express_application_error_message', $user, $response, $raw);
    }

    /**
     * Extract response headers useful for vendor support tickets.
     *
     * @param array $headers Headers from request().
     * @return array<string, string>
     */
    private function correlation_headers_for_log($headers) {
        if (!is_array($headers) || $headers === array()) {
            return array();
        }
        $needles = array('request-id', 'traceparent', 'x-correlation-id', 'x-request-id');
        $out = array();
        foreach ($headers as $name => $value) {
            $lower = strtolower((string) $name);
            if (!in_array($lower, $needles, true)) {
                continue;
            }
            if (is_array($value)) {
                $out[$lower] = implode(',', $value);
            } else {
                $out[$lower] = (string) $value;
            }
        }
        return $out;
    }
    
    /**
     * Remove null values from array recursively
     * Some APIs reject null values even though schema says nullable
     */
    private function remove_null_values($data) {
        if (!is_array($data)) {
            return $data;
        }
        
        $cleaned = array();
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $cleaned_value = $this->remove_null_values($value);
                // Only include array if it's not empty after cleaning
                if (!empty($cleaned_value) || (is_array($cleaned_value) && count($cleaned_value) > 0)) {
                    $cleaned[$key] = $cleaned_value;
                }
            } elseif ($value !== null) {
                // Only include non-null values
                $cleaned[$key] = $value;
            }
            // Skip null values entirely
        }
        return $cleaned;
    }
    
    /**
     * Clean request data - remove empty strings and null values
     * Some APIs reject requests with empty strings, preferring omitted fields or null
     * 
     * NOTE: The API schema has "additionalProperties": false, so we must be very careful
     * to only include fields that are defined in the schema. Empty strings should be
     * converted to null (not omitted) if the field is nullable in the schema.
     */
    private function clean_request_data($data) {
        if (!is_array($data)) {
            return $data;
        }
        
        $cleaned = array();
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $cleaned_value = $this->clean_request_data($value);
                // Always include arrays (even if empty) - let the API validate
                $cleaned[$key] = $cleaned_value;
            } elseif ($value === '') {
                // Convert empty strings to null (API may accept null but not empty string)
                $cleaned[$key] = null;
            } elseif ($value === null) {
                // Keep null values - API schema shows many fields are nullable
                $cleaned[$key] = null;
            } else {
                $cleaned[$key] = $value;
            }
        }
        return $cleaned;
    }
    
    /**
     * Validate API response
     */
    public function validate_response($response, $required_fields = array()) {
        if (!$response['success']) {
            return false;
        }
        
        if (empty($required_fields)) {
            return true;
        }
        
        $data = isset($response['data']) ? $response['data'] : array();
        
        foreach ($required_fields as $field) {
            if (!isset($data[$field])) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Send SMS OTP
     * POST /api/v1/Communications/SendSMSOTP
     */
    public function send_sms_otp($phone_number, $client_context = null, $cust_id = null) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Communications/SendSMSOTP';
        
        // Build query parameters
        $params = array();
        if ($phone_number) {
            $params[] = 'phoneNumber=' . urlencode($phone_number);
        }
        if ($client_context) {
            $params[] = 'clientContext=' . urlencode($client_context);
        }
        if ($cust_id) {
            $params[] = 'CustId=' . urlencode($cust_id);
        }
        
        if (!empty($params)) {
            $endpoint .= '?' . implode('&', $params);
        }
        
        $response = $this->request($endpoint, 'POST');
        
        if ($response['success']) {
            return array(
                'success' => true,
                'data' => $response['data']
            );
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['statusText']) ? $response['data']['statusText'] : 'Failed to send SMS OTP',
            'code' => $response['code']
        );
    }
    
    /**
     * Verify SMS OTP
     * POST /api/v1/Communications/VerifySMSOTP
     */
    public function verify_sms_otp($pin, $url = null, $cust_id = null, $ew_sid = null, $pool = null, $mobile_number = '') {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Communications/VerifySMSOTP';
        
        // Build query parameters
        $params = array();
        if ($pin) {
            $params[] = 'pin=' . urlencode($pin);
        }
        if ($url) {
            $params[] = 'url=' . urlencode($url);
        }
        if ($cust_id) {
            $params[] = 'CustId=' . urlencode($cust_id);
        }
        if ($ew_sid) {
            $params[] = 'ewSID=' . urlencode($ew_sid);
        }
        if ($pool) {
            $params[] = 'pool=' . urlencode($pool);
        }
        if ($mobile_number !== '') {
            $params[] = 'mobileNumber=' . urlencode($mobile_number);
        }
        
        if (!empty($params)) {
            $endpoint .= '?' . implode('&', $params);
        }
        
        $response = $this->request($endpoint, 'POST');
        
        if ($response['success']) {
            return array(
                'success' => true,
                'data' => $response['data']
            );
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['statusText']) ? $response['data']['statusText'] : 'Failed to verify SMS OTP',
            'code' => $response['code']
        );
    }
    
    /**
     * Register/Create Account
     * POST /api/v1/Auth/Register
     */
    public function register($email, $password, $confirm_password, $user_name = null, $first_name = null, $last_name = null, $customer_id = null, $cust_ssn = null, $dob = null) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Auth/Register';
        
        $data = array(
            'email' => $email,
            'password' => $password,
            'confirmPassword' => $confirm_password
        );
        
        if ($user_name) {
            $data['userName'] = $user_name;
        }
        if ($first_name) {
            $data['firstName'] = $first_name;
        }
        if ($last_name) {
            $data['lastName'] = $last_name;
        }
        if ($customer_id) {
            $data['customerId'] = $customer_id;
        }
        if ($cust_ssn) {
            $data['custSSN'] = $cust_ssn;
        }
        if ($dob) {
            $data['dob'] = $dob;
        }
        
        $response = $this->request($endpoint, 'POST', $data);
        
        if ($response['success']) {
            return array(
                'success' => true,
                'data' => $response['data']
            );
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['statusDescription']) ? $response['data']['statusDescription'] : 'Failed to register account',
            'code' => $response['code']
        );
    }
    
    /**
     * Reset Password (Initiate)
     * POST /api/v1/Auth/ResetPassword
     */
    public function reset_password($email, $last4_ssn = null, $date_of_birth = null) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Auth/ResetPassword';
        
        $data = array(
            'email' => $email
        );
        
        if ($last4_ssn) {
            $data['last4SSN'] = $last4_ssn;
        }
        if ($date_of_birth) {
            $data['dateOfBirth'] = $date_of_birth;
        }
        
        $response = $this->request($endpoint, 'POST', $data);
        
        if ($response['success']) {
            return array(
                'success' => true,
                'token' => isset($response['data']['token']) ? $response['data']['token'] : null,
                'data' => $response['data']
            );
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['statusDescription']) ? $response['data']['statusDescription'] : 'Failed to reset password',
            'code' => $response['code']
        );
    }
    
    /**
     * Validate Token (for password reset)
     * POST /api/v1/Auth/ValidateToken
     */
    public function validate_token($token) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Auth/ValidateToken';
        
        $data = array(
            'token' => $token
        );
        
        $response = $this->request($endpoint, 'POST', $data);
        
        if ($response['success']) {
            return array(
                'success' => true,
                'valid' => isset($response['data']['success']) ? $response['data']['success'] : false,
                'token_state' => isset($response['data']['tokenState']) ? $response['data']['tokenState'] : null,
                'email' => isset($response['data']['emailAddress']) ? $response['data']['emailAddress'] : null,
                'data' => $response['data']
            );
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['statusDescription']) ? $response['data']['statusDescription'] : 'Failed to validate token',
            'code' => $response['code']
        );
    }
    
    /**
     * Update Password (after reset token validation)
     * POST /api/v1/Auth/UpdatePassword
     */
    public function update_password($email, $password, $last4_ssn = null, $date_of_birth = null, $confirm_password = null, $cust_id = null) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Auth/UpdatePassword';
        
        $data = array(
            'email' => $email,
            'password' => $password
        );
        
        if ($last4_ssn) {
            $data['last4SSN'] = $last4_ssn;
        }
        if ($date_of_birth) {
            $data['dateOfBirth'] = $date_of_birth;
        }
        if ($confirm_password) {
            $data['confirmPassword'] = $confirm_password;
        }
        if ($cust_id) {
            $data['custId'] = $cust_id;
        }
        
        $response = $this->request($endpoint, 'POST', $data);
        
        if ($response['success']) {
            return array(
                'success' => true,
                'updated' => isset($response['data']['updated']) ? $response['data']['updated'] : false,
                'data' => $response['data']
            );
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['statusDescription']) ? $response['data']['statusDescription'] : 'Failed to update password',
            'code' => $response['code']
        );
    }
    
    /**
     * Validate Email (check if email exists and 2FA status)
     * POST /api/v1/Auth/ValidateEmail
     */
    public function validate_email($email_address) {
        $api_path = $this->get_api_path();
        $endpoint = $api_path . '/Auth/ValidateEmail';
        
        $data = array(
            'emailAddress' => $email_address
        );
        
        $response = $this->request($endpoint, 'POST', $data);
        
        if ($response['success']) {
            return array(
                'success' => true,
                'valid_email' => isset($response['data']['validEmail']) ? $response['data']['validEmail'] : false,
                'multi_user' => isset($response['data']['multiUser']) ? $response['data']['multiUser'] : false,
                'two_factor_enabled' => isset($response['data']['twoFactorAuthenticationEnabled']) ? $response['data']['twoFactorAuthenticationEnabled'] : false,
                'users' => isset($response['data']['users']) ? $response['data']['users'] : array(),
                'applNo' => isset($response['data']['applNo']) ? $response['data']['applNo'] : null,
                'data' => $response['data']
            );
        }
        
        return array(
            'success' => false,
            'error' => isset($response['data']['statusDescription']) ? $response['data']['statusDescription'] : 'Failed to validate email',
            'code' => $response['code']
        );
    }
}

