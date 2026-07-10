<?php
/**
 * Root /apply/ route: Transite-UX bundle + submit AJAX.
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_Tran_Apply {

    public function __construct() {
        add_action('wp_ajax_wptran_submit_express_application', array($this, 'ajax_submit_express_application'));
        add_action('wp_ajax_nopriv_wptran_submit_express_application', array($this, 'ajax_submit_express_application'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue'), 20);
        add_filter('script_loader_tag', array($this, 'script_type_module'), 10, 3);
    }

    public function script_type_module($tag, $handle, $src) {
        if ($handle === 'wptran-transite-apply') {
            return str_replace('<script ', '<script type="module" ', $tag);
        }
        return $tag;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function read_vite_manifest() {
        $path = WPTRAN_PLUGIN_DIR . 'assets/transite-ux/dist/.vite/manifest.json';
        if (!is_readable($path)) {
            return null;
        }
        $json = json_decode(file_get_contents($path), true);
        return is_array($json) ? $json : null;
    }

    public function enqueue() {
        if (WP_Tran_Routes::get_current_route_type() !== 'apply') {
            return;
        }

        $manifest = $this->read_vite_manifest();
        if (empty($manifest['index.html']['file'])) {
            return;
        }

        $js_rel = $manifest['index.html']['file'];
        $css_list = isset($manifest['index.html']['css']) && is_array($manifest['index.html']['css'])
            ? $manifest['index.html']['css'] : array();

        $base_url = WPTRAN_PLUGIN_URL . 'assets/transite-ux/dist/';
        $timeout_sec = intval(apply_filters('wptran_api_timeout', 60));
        // Browser fetch must outlast slow API + retry (two round-trips). Tunable via wptran_apply_fetch_timeout_ms.
        $client_timeout_ms = (int) apply_filters(
            'wptran_apply_fetch_timeout_ms',
            max(300000, ($timeout_sec + 180) * 1000)
        );
        $client_id = wp_generate_uuid4();

        wp_enqueue_style(
            'wptran-frontend',
            WPTRAN_PLUGIN_URL . 'assets/css/frontend.css',
            array(),
            WPTRAN_VERSION
        );
        $portal_max_width = get_option('wptran_portal_max_width', '1400px');
        $inline_root = WP_Tran_Theme_Colors::get_root_css();
        if (!empty($portal_max_width)) {
            $inline_root .= "\n:root { --wptran-portal-max-width: " . esc_attr($portal_max_width) . "; }";
        }
        wp_add_inline_style('wptran-frontend', $inline_root);

        $last_css_handle = 'wptran-frontend';

        wp_register_script('wptran-apply-config', false, array(), WPTRAN_VERSION, true);
        wp_enqueue_script('wptran-apply-config');
        $config = array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wptran_apply_nonce'),
            'clientId' => $client_id,
            'requestTimeoutMs' => $client_timeout_ms,
            'strings' => array(
                'stillWorking' => __('Still working — this can take up to a minute.', 'wptran'),
                'timeout' => __('The request timed out. Please try again.', 'wptran'),
                'network' => __('A network error occurred. Please try again.', 'wptran'),
                'genericError' => __('Something went wrong. Please try again.', 'wptran'),
            ),
        );
        wp_add_inline_script(
            'wptran-apply-config',
            'window.wptranApply=' . wp_json_encode($config) . ';',
            'before'
        );

        foreach ($css_list as $css_rel) {
            $handle = 'wptran-transite-apply-' . md5($css_rel);
            wp_enqueue_style(
                $handle,
                $base_url . $css_rel,
                array('wptran-frontend'),
                WPTRAN_VERSION
            );
            $last_css_handle = $handle;
        }

        wp_register_style('wptran-apply-theme', false, array($last_css_handle), WPTRAN_VERSION);
        wp_enqueue_style('wptran-apply-theme');
        wp_add_inline_style('wptran-apply-theme', WP_Tran_Theme_Colors::get_apply_root_css());

        wp_register_script(
            'wptran-transite-apply',
            $base_url . $js_rel,
            array('wptran-apply-config'),
            WPTRAN_VERSION,
            true
        );
        wp_enqueue_script('wptran-transite-apply');
    }

    public function ajax_submit_express_application() {
        check_ajax_referer('wptran_apply_nonce', 'nonce');

        @set_time_limit(300);
        if (function_exists('ini_set')) {
            @ini_set('max_execution_time', '300');
        }

        $api_timeout_bump = static function ($sec) {
            return max((int) $sec, 180);
        };
        $connect_timeout_bump = static function ($sec) {
            return max((int) $sec, 60);
        };
        add_filter('wptran_api_timeout', $api_timeout_bump, 99);
        add_filter('wptran_api_connect_timeout', $connect_timeout_bump, 99);

        try {
            $this->ajax_submit_express_application_body();
        } finally {
            remove_filter('wptran_api_timeout', $api_timeout_bump, 99);
            remove_filter('wptran_api_connect_timeout', $connect_timeout_bump, 99);
        }
    }

    private function ajax_submit_express_application_body() {
        if (function_exists('ignore_user_abort')) {
            ignore_user_abort(true);
        }

        $client_id = isset($_POST['client_id']) ? sanitize_text_field(wp_unslash($_POST['client_id'])) : '';
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $client_id)) {
            wp_send_json_error(array('message' => 'Invalid client id'));
            return;
        }

        $processed_key = 'wptran_processed_apply_' . md5(strtolower($client_id));
        if (get_transient($processed_key)) {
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
            if ($pending_appl_no) {
                wp_send_json_success(array(
                    'redirect' => WP_Tran_Routes::get_esignature_url(array('appl_no' => $pending_appl_no)),
                ));
                return;
            }
            wp_send_json_success(array('redirect' => WP_Tran_Routes::get_route_url('dashboard')));
            return;
        }

        $raw = isset($_POST['payload']) ? wp_unslash($_POST['payload']) : '';
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            wp_send_json_error(array('message' => 'Invalid payload'));
            return;
        }

        $clean = $this->sanitize_apply_payload($data);
        $validation_error = $this->validate_apply_payload($clean);
        if ($validation_error !== '') {
            // #region agent log
            self::agent_debug_log('H2', 'class-wptran-apply.php:ajax', 'Payload validation rejected', array(
                'reason' => $validation_error,
                'lastPayDate' => isset($clean['lastPayDate']) ? $clean['lastPayDate'] : '',
            ));
            // #endregion
            wp_send_json_error(array('message' => $validation_error));
            return;
        }

        if (wptran_use_process_application()) {
            $application_data = WP_Tran_Process_Application_Mapper::from_apply_payload($clean);
            if (!$application_data) {
                wp_send_json_error(array('message' => 'Could not read application data'));
                return;
            }
            $out = WP_Tran_Application_Service::process(
                $application_data,
                array(
                    'processed_transient_key' => $processed_key,
                    'delete_transient_keys' => array(),
                )
            );
        } else {
            $application_data = WP_Tran_Express_Application_Mapper::from_apply_payload($clean);
            if (!$application_data) {
                wp_send_json_error(array('message' => 'Could not read application data'));
                return;
            }
            $out = WP_Tran_Express_Application_Service::process(
                $application_data,
                array(
                    'processed_transient_key' => $processed_key,
                    'delete_transient_keys' => array(),
                )
            );
        }

        if ($out['type'] === 'success') {
            wp_send_json_success(array('redirect' => $out['redirect']));
            return;
        }

        wp_send_json_error($out['data']);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function sanitize_apply_payload($data) {
        $out = array();
        $out['firstName'] = isset($data['firstName']) ? sanitize_text_field($data['firstName']) : '';
        $out['lastName'] = isset($data['lastName']) ? sanitize_text_field($data['lastName']) : '';
        $out['email'] = isset($data['email']) ? sanitize_email($data['email']) : '';
        $out['phone'] = isset($data['phone']) ? sanitize_text_field($data['phone']) : '';
        $out['dob'] = isset($data['dob']) ? sanitize_text_field($data['dob']) : '';
        $out['ssn'] = isset($data['ssn']) ? sanitize_text_field($data['ssn']) : '';
        $out['address1'] = isset($data['address1']) ? sanitize_text_field($data['address1']) : '';
        $out['address2'] = isset($data['address2']) ? sanitize_text_field($data['address2']) : '';
        $out['city'] = isset($data['city']) ? sanitize_text_field($data['city']) : '';
        $out['state'] = isset($data['state']) ? sanitize_text_field($data['state']) : '';
        $out['zip'] = isset($data['zip']) ? sanitize_text_field($data['zip']) : '';
        $out['housing'] = isset($data['housing']) ? sanitize_text_field($data['housing']) : null;
        $out['incomeSource'] = isset($data['incomeSource']) ? sanitize_text_field($data['incomeSource']) : null;
        $out['employerName'] = isset($data['employerName']) ? sanitize_text_field($data['employerName']) : '';
        $out['monthlyIncome'] = isset($data['monthlyIncome']) ? sanitize_text_field($data['monthlyIncome']) : '';
        $out['payFrequency'] = isset($data['payFrequency']) ? sanitize_text_field($data['payFrequency']) : null;
        $out['lastPayDate'] = isset($data['lastPayDate']) ? sanitize_text_field($data['lastPayDate']) : '';
        $out['nextPayDate'] = isset($data['nextPayDate']) ? sanitize_text_field($data['nextPayDate']) : '';
        $out['secondPayDate'] = isset($data['secondPayDate']) ? sanitize_text_field($data['secondPayDate']) : '';
        $out['routing'] = isset($data['routing']) ? sanitize_text_field($data['routing']) : '';
        $out['account'] = isset($data['account']) ? sanitize_text_field($data['account']) : '';
        $out['accountType'] = isset($data['accountType']) ? sanitize_text_field($data['accountType']) : null;
        $out['paymentMethod'] = isset($data['paymentMethod']) ? sanitize_text_field($data['paymentMethod']) : null;
        $out['loanAmount'] = isset($data['loanAmount']) ? floatval($data['loanAmount']) : null;
        $out['reference1'] = $this->sanitize_reference(isset($data['reference1']) ? $data['reference1'] : array());
        $out['reference2'] = $this->sanitize_reference(isset($data['reference2']) ? $data['reference2'] : array());
        return $out;
    }

    /**
     * @param array<string, mixed> $ref
     * @return array<string, string>
     */
    private function sanitize_reference($ref) {
        if (!is_array($ref)) {
            $ref = array();
        }
        return array(
            'firstName' => isset($ref['firstName']) ? sanitize_text_field($ref['firstName']) : '',
            'lastName' => isset($ref['lastName']) ? sanitize_text_field($ref['lastName']) : '',
            'relation' => isset($ref['relation']) ? sanitize_text_field($ref['relation']) : '',
            'phone' => isset($ref['phone']) ? sanitize_text_field($ref['phone']) : '',
            'email' => isset($ref['email']) ? sanitize_email($ref['email']) : '',
        );
    }

    /**
     * @param array<string, mixed> $clean
     * @return string Empty string if valid, else error message.
     */
    private function validate_apply_payload($clean) {
        if (strlen($clean['zip']) !== 5 || strlen(preg_replace('/\D/', '', $clean['phone'])) !== 10) {
            return __('Please complete all required fields.', 'wptran');
        }
        if (!is_email($clean['email'])) {
            return __('Please enter a valid email address.', 'wptran');
        }
        if (wptran_use_process_application()) {
            if (trim($clean['address1']) === '' || trim($clean['city']) === '' || strlen(trim($clean['state'])) < 2) {
                return __('Please enter your full address.', 'wptran');
            }
            if ($clean['incomeSource'] === 'employment' && trim($clean['employerName']) === '') {
                return __('Please enter your employer name.', 'wptran');
            }
            if (trim($clean['lastPayDate']) === '' || trim($clean['nextPayDate']) === '') {
                return __('Please enter your pay dates.', 'wptran');
            }
            if (!self::is_valid_us_date($clean['dob'])) {
                return __('Please enter a valid date of birth (MM/DD/YYYY).', 'wptran');
            }
            if (!self::is_valid_us_date($clean['lastPayDate']) || !self::is_valid_us_date($clean['nextPayDate'])) {
                return __('Please enter valid pay dates (MM/DD/YYYY).', 'wptran');
            }
            if ($clean['secondPayDate'] !== '' && !self::is_valid_us_date($clean['secondPayDate'])) {
                return __('Second pay date must be a valid date (MM/DD/YYYY).', 'wptran');
            }
            if ($clean['accountType'] !== 'checking' && $clean['accountType'] !== 'savings') {
                return __('Please select your account type.', 'wptran');
            }
            foreach (array('reference1', 'reference2') as $key) {
                $ref = $clean[$key];
                if (trim($ref['firstName']) === '' || trim($ref['lastName']) === '' || trim($ref['relation']) === '') {
                    return __('Please complete both references.', 'wptran');
                }
                if (strlen(preg_replace('/\D/', '', $ref['phone'])) !== 10) {
                    return __('Each reference needs a 10-digit phone number.', 'wptran');
                }
            }
        }
        return '';
    }

    /**
     * @param string $value MM/DD/YYYY
     */
    private static function is_valid_us_date($value) {
        $value = trim((string) $value);
        if (!preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $value, $m)) {
            return false;
        }
        $month = (int) $m[1];
        $day = (int) $m[2];
        $year = (int) $m[3];
        if ($month < 1 || $month > 12 || $day < 1 || $day > 31 || $year < 1900 || $year > 2100) {
            return false;
        }
        return checkdate($month, $day, $year);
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
