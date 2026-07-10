<?php
/**
 * Shared ProcessExpressApplication submission (Gravity Forms + /apply).
 */

if (!defined("ABSPATH")) {
    exit;
}

class WP_Tran_Express_Application_Service {

    /**
     * Run express application against API; set session / transients like legacy GF flow.
     *
     * @param array $application_data Mapped payload.
     * @param array $context {
     *   @type string $processed_transient_key Required. Idempotency / replay guard.
     *   @type string[] $delete_transient_keys Optional. Keys to delete on successful terminal outcomes.
     * }
     * @return array Result for AJAX: type success|error|error_json, plus redirect or data.
     */
    public static function process($application_data, $context) {
        $processed_key = isset($context["processed_transient_key"]) ? $context["processed_transient_key"] : "";
        $delete_keys = isset($context["delete_transient_keys"]) && is_array($context["delete_transient_keys"])
            ? $context["delete_transient_keys"] : array();

        if ($processed_key === "") {
            return array(
                "type" => "error_json",
                "data" => array("message" => "Invalid processing context"),
            );
        }

        try {
            error_log("[WP_TRAN] Mapped application data structure: " . print_r(array_keys($application_data), true));

            $merchant_id = get_option("wptran_default_merchant_id");
            if (!$merchant_id) {
                error_log("[WP_TRAN] Merchant ID not configured");
                return array(
                    "type" => "error_json",
                    "data" => array("message" => "Merchant ID not configured"),
                );
            }

            $api_client = new WP_Tran_API_Client($merchant_id);
            $is_authenticated = WP_Tran_Session::is_authenticated();
            error_log("[WP_TRAN] User authenticated: " . ($is_authenticated ? "yes" : "no"));

            $initial_auth_token = "";

            if ($is_authenticated) {
                $token = WP_Tran_Session::get("customer_token");
                if ($token) {
                    $api_client->set_token($token);
                    error_log("[WP_TRAN] Customer token set for API client");
                } else {
                    error_log("[WP_TRAN] User authenticated but no token found");
                }
            } else {
                $initial_auth_token = get_option("wptran_initial_auth_token", "");
                error_log("[WP_TRAN] Initial auth token configured: " . ($initial_auth_token ? "yes (length: " . strlen($initial_auth_token) . ")" : "no"));
                if ($initial_auth_token) {
                    error_log("[WP_TRAN] Attempting to use initial auth token directly (it may already have correct merchant ID)");
                    $api_client->set_token($initial_auth_token);
                } else {
                    error_log("[WP_TRAN] No initial auth token configured - cannot authenticate");
                    error_log("[WP_TRAN] Note: ProcessExpressApplication requires authentication. Please configure Initial Auth Token in settings.");
                }
            }

            error_log("[WP_TRAN] Calling process_express_application API...");
            $result = $api_client->process_express_application($application_data);
            $first_result = $result;

            error_log("[WP_TRAN] API call result - success: " . ($result["success"] ? "yes" : "no"));
            if (!$result["success"]) {
                error_log("[WP_TRAN] API error: " . (isset($result["error"]) ? $result["error"] : "Unknown error"));
                error_log("[WP_TRAN] API response code: " . (isset($result["code"]) ? $result["code"] : "N/A"));
                if (isset($result["data"])) {
                    error_log("[WP_TRAN] API response data: " . print_r($result["data"], true));
                }

                if (!$is_authenticated && $initial_auth_token && self::should_retry_with_merchant_token($result)) {
                    error_log("[WP_TRAN] Initial auth token rejected (HTTP " . (isset($result["code"]) ? $result["code"] : "n/a") . ") — retrying once with CreateMerchantToken for merchant " . $merchant_id);
                    $api_client->set_merchant_id($merchant_id);
                    $api_client->set_token($initial_auth_token);
                    $retry_result = self::process_express_with_merchant_token($api_client, $merchant_id, $application_data);
                    if (!empty($retry_result["success"])) {
                        $result = $retry_result;
                    } elseif (self::prefer_first_api_failure($first_result, $retry_result)) {
                        $result = $first_result;
                    } else {
                        $result = $retry_result;
                    }
                } elseif (!self::should_retry_with_merchant_token($result)) {
                    error_log("[WP_TRAN] Skipping merchant token retry — initial call returned HTTP " . (isset($result["code"]) ? $result["code"] : "n/a") . " (auth likely succeeded).");
                }
            } else {
                error_log("[WP_TRAN] API call successful");
                if (isset($result["data"])) {
                    error_log("[WP_TRAN] API response keys: " . print_r(array_keys($result["data"]), true));
                }
            }

            if ($result["success"]) {
                $response_data = $result["data"];

                if (isset($response_data["documentID"]) && $response_data["documentID"] > 0) {
                    $appl_no = isset($response_data["applNo"]) ? $response_data["applNo"] : null;
                    $document_id = $response_data["documentID"];

                    if ($appl_no) {
                        WP_Tran_Session::set("pending_document_id", $document_id);
                        WP_Tran_Session::set("pending_applNo", $appl_no);
                    }

                    $document_loader_url = WP_Tran_Routes::get_route_url("document_loader");
                    if ($appl_no) {
                        $document_loader_url = add_query_arg("applNo", $appl_no, $document_loader_url);
                    }
                    if ($document_id) {
                        $document_loader_url = add_query_arg("document_id", $document_id, $document_loader_url);
                    }
                    if (isset($response_data["calledFrom"]) && $response_data["calledFrom"]) {
                        $document_loader_url = add_query_arg("calledfrom", $response_data["calledFrom"], $document_loader_url);
                    }

                    set_transient($processed_key, true, 10 * MINUTE_IN_SECONDS);
                    foreach ($delete_keys as $k) {
                        delete_transient($k);
                    }

                    return array("type" => "success", "redirect" => $document_loader_url);
                }

                if (isset($response_data["isApproved"]) && $response_data["isApproved"]) {
                    set_transient($processed_key, true, 10 * MINUTE_IN_SECONDS);
                    foreach ($delete_keys as $k) {
                        delete_transient($k);
                    }
                    return array("type" => "success", "redirect" => WP_Tran_Routes::get_route_url("dashboard"));
                }

                if (isset($response_data["denialReasons"]) && !empty($response_data["denialReasons"])) {
                    WP_Tran_Session::set("application_denial_reasons", $response_data["denialReasons"]);
                    set_transient($processed_key, true, 10 * MINUTE_IN_SECONDS);
                    foreach ($delete_keys as $k) {
                        delete_transient($k);
                    }
                    return array("type" => "success", "redirect" => WP_Tran_Routes::get_route_url("application_denied"));
                }

                return array(
                    "type" => "error_json",
                    "data" => array("message" => "Unexpected response from API"),
                );
            }

            return array(
                "type" => "error_json",
                "data" => array(
                    "message" => isset($result["error"]) ? $result["error"] : "Application submission failed",
                    "code" => isset($result["code"]) ? intval($result["code"]) : null,
                    "redirect" => WP_Tran_Routes::get_route_url("application_error"),
                ),
            );
        } catch (Exception $e) {
            error_log("[WP_TRAN] Error in Express_Application_Service: " . $e->getMessage());
            return array(
                "type" => "error_json",
                "data" => array(
                    "message" => "An error occurred processing your application",
                    "redirect" => WP_Tran_Routes::get_route_url("application_error"),
                ),
            );
        }
    }

    /**
     * @param array $result
     * @return bool
     */
    private static function should_retry_with_merchant_token($result) {
        if (!is_array($result) || !empty($result["success"])) {
            return false;
        }
        if (self::is_platform_infrastructure_failure($result)) {
            return false;
        }
        $code = isset($result["code"]) ? intval($result["code"]) : 0;
        return in_array($code, array(401, 403), true);
    }

    /**
     * @param WP_Tran_API_Client $api_client
     * @param string $merchant_id
     * @param array $application_data
     * @return array
     */
    private static function process_express_with_merchant_token($api_client, $merchant_id, $application_data) {
        $merchant_token_result = $api_client->create_merchant_token($merchant_id, $merchant_id);
        $merchant_token = null;
        if (!empty($merchant_token_result["success"])) {
            if (isset($merchant_token_result["token"]) && is_string($merchant_token_result["token"])) {
                $merchant_token = $merchant_token_result["token"];
            } elseif (isset($merchant_token_result["data"]["token"]["writtenToken"])) {
                $merchant_token = $merchant_token_result["data"]["token"]["writtenToken"];
            }
        }
        if (!$merchant_token) {
            return array(
                "success" => false,
                "error" => isset($merchant_token_result["error"]) && is_string($merchant_token_result["error"])
                    ? $merchant_token_result["error"]
                    : "Failed to create merchant token",
                "code" => isset($merchant_token_result["code"]) ? intval($merchant_token_result["code"]) : null,
            );
        }
        $api_client->set_merchant_id($merchant_id);
        $api_client->set_token($merchant_token);
        error_log("[WP_TRAN] Retrying process_express_application with merchant token (length: " . strlen($merchant_token) . ")");
        return $api_client->process_express_application($application_data);
    }

    /**
     * @param array $first
     * @param array $retry
     * @return bool
     */
    private static function prefer_first_api_failure($first, $retry) {
        if (!is_array($first) || !empty($first["success"])) {
            return false;
        }
        if (!is_array($retry) || !empty($retry["success"])) {
            return true;
        }
        $first_code = isset($first["code"]) ? intval($first["code"]) : 0;
        $retry_code = isset($retry["code"]) ? intval($retry["code"]) : 0;
        if (!in_array($first_code, array(401, 403), true)) {
            return true;
        }
        if ($retry_code === 401 && self::is_merchant_id_mismatch_failure($retry)) {
            return $first_code !== 401;
        }
        return false;
    }

    /**
     * @param array $result
     * @return bool
     */
    private static function is_merchant_id_mismatch_failure($result) {
        $parts = array();
        if (isset($result["error"]) && is_string($result["error"])) {
            $parts[] = $result["error"];
        }
        $data = isset($result["data"]) && is_array($result["data"]) ? $result["data"] : array();
        foreach (array("error", "error_description", "StatusDescription", "statusDescription") as $k) {
            if (isset($data[$k]) && is_string($data[$k])) {
                $parts[] = $data[$k];
            }
        }
        $haystack = strtolower(implode(" ", $parts));
        return strpos($haystack, "merchantid") !== false || strpos($haystack, "merchant id") !== false;
    }

    /**
     * Detect upstream infra failures (e.g. API SQL/database down). Merchant token retry cannot fix these
     * and extra calls leave /apply/ AJAX hanging with a spinner.
     *
     * @param array $result Result from WP_Tran_API_Client::process_express_application().
     * @return bool
     */
    private static function is_platform_infrastructure_failure($result) {
        if (!is_array($result) || !empty($result["success"])) {
            return false;
        }
        $code = isset($result["code"]) ? intval($result["code"]) : 0;
        $parts = array();
        if (isset($result["error"]) && is_string($result["error"])) {
            $parts[] = $result["error"];
        }
        $data = isset($result["data"]) && is_array($result["data"]) ? $result["data"] : array();
        foreach (array("StatusDescription", "statusDescription", "message", "Message", "detail", "Detail") as $k) {
            if (isset($data[$k]) && is_string($data[$k])) {
                $parts[] = $data[$k];
            }
        }
        $haystack = strtolower(implode(" ", $parts));

        $transport_needles = array(
            "curl error 28",
            "failed to connect",
            "timeout was reached",
            "operation timed out",
            "connection timeout",
        );
        foreach ($transport_needles as $needle) {
            if ($haystack !== "" && strpos($haystack, $needle) !== false) {
                return true;
            }
        }

        if (!in_array($code, array(500, 502, 503, 504), true)) {
            return false;
        }
        if ($haystack === "") {
            return false;
        }
        $needles = array(
            "sql server",
            "named pipes",
            "could not open a connection",
            "establishing a connection to sql",
            "network-related or instance-specific",
            "transient failure",
            "enableretryonfailure",
            "usesqlserver",
            "an error occured. please try again later",
        );
        foreach ($needles as $needle) {
            if (strpos($haystack, $needle) !== false) {
                return true;
            }
        }
        return false;
    }
}
