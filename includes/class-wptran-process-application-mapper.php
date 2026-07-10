<?php
/**
 * Maps Gravity Forms entries or Transite-UX /apply JSON to ProcessApplication (DOSvcRequest).
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_Tran_Process_Application_Mapper {

    /**
     * @param array<string, mixed> $entry
     * @return array<string, mixed>|false
     */
    public static function from_gravity_entry($entry) {
        try {
            $get = function ($field_id) use ($entry) {
                return isset($entry[$field_id]) ? (string) $entry[$field_id] : '';
            };

            $phone = preg_replace('/[^0-9]/', '', $get('34') ?: $get('6'));
            $ssn = preg_replace('/[^0-9]/', '', $get('29'));
            $dob = self::format_date_for_api($get('3'));
            $account_type = strtoupper(substr($get('57'), 0, 1));

            $clean = array(
                'firstName' => $get('1'),
                'lastName' => $get('2'),
                'email' => $get('25'),
                'phone' => $phone,
                'dob' => $dob,
                'ssn' => $ssn,
                'address1' => $get('5.1'),
                'address2' => $get('5.2'),
                'city' => $get('5.3'),
                'state' => $get('5.4'),
                'zip' => $get('5.5'),
                'housing' => '',
                'incomeSource' => self::gf_income_label($get('9')),
                'employerName' => trim($get('36')),
                'monthlyIncome' => $get('37'),
                'payFrequency' => self::gf_pay_frequency_key($get('14')),
                'lastPayDate' => self::format_date_for_api($get('16')),
                'nextPayDate' => self::format_date_for_api($get('17')),
                'secondPayDate' => self::format_date_for_api($get('18')),
                'routing' => $get('39'),
                'account' => $get('40'),
                'accountType' => ($account_type === 'S') ? 'savings' : 'checking',
                'paymentMethod' => (strtoupper($get('48')) === 'D') ? 'ach' : 'txta',
                'loanAmount' => $get('31') !== '' ? floatval($get('31')) : 0,
                'reference1' => array(
                    'firstName' => $get('1'),
                    'lastName' => $get('2'),
                    'relation' => 'Self',
                    'phone' => $phone,
                    'email' => $get('25'),
                ),
                'reference2' => array(
                    'firstName' => 'Reference',
                    'lastName' => 'Two',
                    'relation' => 'Friend',
                    'phone' => $phone,
                    'email' => '',
                ),
            );

            return self::from_apply_payload($clean);
        } catch (Exception $e) {
            error_log('[WP_TRAN] Error mapping GF entry to ProcessApplication: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * @param array<string, mixed> $d Sanitized apply payload.
     * @return array<string, mixed>|false
     */
    public static function from_apply_payload($d) {
        if (!is_array($d)) {
            return false;
        }

        $phone = isset($d['phone']) ? preg_replace('/[^0-9]/', '', (string) $d['phone']) : '';
        $ssn = isset($d['ssn']) ? preg_replace('/[^0-9]/', '', (string) $d['ssn']) : '';
        $dob = self::format_date_for_api(isset($d['dob']) ? (string) $d['dob'] : '');

        $income_source = isset($d['incomeSource']) ? (string) $d['incomeSource'] : '';
        $pay_freq = isset($d['payFrequency']) ? (string) $d['payFrequency'] : '';
        $payment_method = isset($d['paymentMethod']) ? (string) $d['paymentMethod'] : '';
        $housing = isset($d['housing']) ? (string) $d['housing'] : '';
        $account_type = isset($d['accountType']) ? (string) $d['accountType'] : '';

        $monthly = isset($d['monthlyIncome']) ? trim((string) $d['monthlyIncome']) : '';
        $loan_amount = isset($d['loanAmount']) ? $d['loanAmount'] : 0;

        $ref1 = isset($d['reference1']) && is_array($d['reference1']) ? $d['reference1'] : array();
        $ref2 = isset($d['reference2']) && is_array($d['reference2']) ? $d['reference2'] : array();

        $customer = self::empty_customer();
        $customer['custSSN'] = self::str($ssn);
        $customer['custFName'] = self::str(isset($d['firstName']) ? $d['firstName'] : '');
        $customer['custLName'] = self::str(isset($d['lastName']) ? $d['lastName'] : '');
        $customer['custAddress1'] = self::str(isset($d['address1']) ? $d['address1'] : '');
        $customer['custAddress2'] = self::str(isset($d['address2']) ? $d['address2'] : '');
        $customer['custCity'] = self::str(isset($d['city']) ? $d['city'] : '');
        $customer['custState'] = self::str(self::normalize_state_code(isset($d['state']) ? $d['state'] : ''));
        $customer['custZip'] = self::str(isset($d['zip']) ? preg_replace('/[^0-9]/', '', (string) $d['zip']) : '');
        $customer['custHomePhone'] = self::str($phone);
        $customer['custMobilePhone'] = self::str($phone);
        $customer['custEmail'] = self::str(isset($d['email']) ? $d['email'] : '');
        $customer['custDOB'] = self::str($dob);
        $customer['homeStatus'] = self::map_housing($housing);

        $bank = self::empty_bank();
        $bank['abaNo'] = self::str(isset($d['routing']) ? $d['routing'] : '');
        $bank['acctNo'] = self::str(isset($d['account']) ? $d['account'] : '');
        $bank['acctType'] = self::map_account_type($account_type);

        $employer = self::empty_employer();
        $employer['typeOfIncome'] = self::map_income_type($income_source);
        $employer['employerName'] = self::str(isset($d['employerName']) ? $d['employerName'] : '');
        $employer['phone'] = self::str($phone);
        $employer['monthlySalary'] = self::str($monthly);
        $employer['avgSalary'] = self::str($monthly);
        $employer['typeOfPayroll'] = self::map_payroll_type($payment_method);
        $employer['periodicity'] = self::map_pay_frequency($pay_freq);
        $employer['lastPayDate'] = self::str(self::format_date_for_api(isset($d['lastPayDate']) ? (string) $d['lastPayDate'] : ''));
        $employer['nextPayDate'] = self::str(self::format_date_for_api(isset($d['nextPayDate']) ? (string) $d['nextPayDate'] : ''));
        $employer['secondPayDate'] = self::str(self::format_date_for_api(isset($d['secondPayDate']) ? (string) $d['secondPayDate'] : ''));

        $mkt_codes = (string) get_option('wptran_process_application_mkt_codes', '');
        $pd_loan_rcvd_from = (string) get_option('wptran_process_application_pd_loan_rcvd_from', '');

        $application = self::empty_application();
        $application['requestedAmount'] = self::str($loan_amount !== '' && $loan_amount !== null ? $loan_amount : '');
        $application['paymentMethod'] = self::map_payment_method_label($payment_method);
        $application['applicationDate'] = self::str(gmdate('m/d/Y'));
        $application['mktCodes'] = self::str($mkt_codes);
        $application['pdLoanRcvdFrom'] = self::str($pd_loan_rcvd_from);

        $references = array(
            self::map_reference($ref1),
            self::map_reference($ref2),
        );

        return array(
            'transactionInfo' => self::build_transaction_info(),
            'extTransactionData' => array(
                'customer' => $customer,
                'bank' => $bank,
                'employer' => $employer,
                'references' => $references,
                'application' => $application,
            ),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function build_transaction_info() {
        $tx_id = wp_generate_uuid4();
        $ip = '';
        if (!empty($_SERVER['REMOTE_ADDR'])) {
            $ip = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']));
        }
        $ua = '';
        if (!empty($_SERVER['HTTP_USER_AGENT'])) {
            $ua = sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT']));
        }
        $server = '';
        if (!empty($_SERVER['SERVER_NAME'])) {
            $server = sanitize_text_field(wp_unslash($_SERVER['SERVER_NAME']));
        }

        $info = array(
            'validLeadProvider' => (bool) apply_filters('wptran_process_application_valid_lead_provider', true),
            'transactionType' => (string) apply_filters('wptran_process_application_transaction_type', 'WEB'),
            'transactionID' => $tx_id,
            'extTransactionID' => $tx_id,
            'customerID' => '',
            'applicationID' => 0,
            'mktCodes' => (string) get_option('wptran_process_application_mkt_codes', ''),
            'messageNumber' => '',
            'messageDesc' => '',
            'transactionDate' => gmdate('c'),
            'requestIPAddress' => $ip,
            'synthFlag' => (string) apply_filters('wptran_process_application_synth_flag', 'N'),
            'serverName' => $server,
            'dataXPixel' => '',
            'userAgent' => $ua,
            'sourceURL' => WP_Tran_Routes::get_route_url('apply'),
        );

        return apply_filters('wptran_process_application_transaction_info', $info);
    }

    /**
     * @param array<string, mixed> $ref
     * @return array<string, string>
     */
    private static function map_reference($ref) {
        $phone = isset($ref['phone']) ? preg_replace('/[^0-9]/', '', (string) $ref['phone']) : '';
        return array(
            'firstName' => self::str(isset($ref['firstName']) ? $ref['firstName'] : ''),
            'middleName' => '',
            'lastName' => self::str(isset($ref['lastName']) ? $ref['lastName'] : ''),
            'addressLine1' => '',
            'addressLine2' => '',
            'city' => '',
            'state' => '',
            'zip' => '',
            'zip4' => '',
            'homePhone' => self::str($phone),
            'mobilePhone' => self::str($phone),
            'msgPhone' => '',
            'fax' => '',
            'workPhone' => '',
            'workPhoneExt' => '',
            'email' => self::str(isset($ref['email']) ? $ref['email'] : ''),
            'relation' => self::str(isset($ref['relation']) ? $ref['relation'] : ''),
            'activeFlag' => 'Y',
        );
    }

    private static function str($value) {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? 'Y' : 'N';
        }
        return trim((string) $value);
    }

    /**
     * @param mixed $value
     */
    public static function format_date_for_api($value) {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            $parts = explode('-', $value);
            return $parts[1] . '/' . $parts[2] . '/' . $parts[0];
        }
        if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $value)) {
            return $value;
        }
        try {
            $date = new DateTime($value);
            return $date->format('m/d/Y');
        } catch (Exception $e) {
            return '';
        }
    }

    private static function map_housing($housing) {
        $map = array(
            'own' => 'O',
            'rent' => 'R',
            'other' => 'T',
        );
        return isset($map[$housing]) ? $map[$housing] : self::str($housing);
    }

    private static function map_account_type($type) {
        if ($type === 'savings') {
            return 'S';
        }
        if ($type === 'checking') {
            return 'C';
        }
        return self::str($type);
    }

    private static function map_income_type($source) {
        $map = array(
            'employment' => 'E',
            'benefits' => 'B',
            'self' => 'S',
            'other' => 'O',
        );
        return isset($map[$source]) ? $map[$source] : 'E';
    }

    private static function map_pay_frequency($freq) {
        $map = array(
            'weekly' => 'W',
            'biweekly' => 'B',
            'semimonthly' => 'S',
            'monthly' => 'M',
        );
        return isset($map[$freq]) ? $map[$freq] : 'B';
    }

    private static function map_payroll_type($method) {
        return $method === 'ach' ? 'D' : 'P';
    }

    private static function map_payment_method_label($method) {
        return $method === 'ach' ? 'ACH' : 'TxtaCheck';
    }

    private static function gf_income_label($value) {
        return $value !== '' ? $value : 'Employed';
    }

    private static function gf_pay_frequency_key($code) {
        $map = array(
            'W' => 'weekly',
            'B' => 'biweekly',
            'S' => 'semimonthly',
            'M' => 'monthly',
        );
        $code = strtoupper(trim($code));
        return isset($map[$code]) ? $map[$code] : 'biweekly';
    }

    public static function normalize_state_code($value) {
        $state = trim((string) $value);
        if ($state === '') {
            return '';
        }
        $upper = strtoupper($state);
        if (strlen($upper) === 2) {
            return $upper;
        }
        $map = array(
            'ALABAMA' => 'AL', 'ALASKA' => 'AK', 'ARIZONA' => 'AZ', 'ARKANSAS' => 'AR',
            'CALIFORNIA' => 'CA', 'COLORADO' => 'CO', 'CONNECTICUT' => 'CT', 'DELAWARE' => 'DE',
            'FLORIDA' => 'FL', 'GEORGIA' => 'GA', 'HAWAII' => 'HI', 'IDAHO' => 'ID',
            'ILLINOIS' => 'IL', 'INDIANA' => 'IN', 'IOWA' => 'IA', 'KANSAS' => 'KS',
            'KENTUCKY' => 'KY', 'LOUISIANA' => 'LA', 'MAINE' => 'ME', 'MARYLAND' => 'MD',
            'MASSACHUSETTS' => 'MA', 'MICHIGAN' => 'MI', 'MINNESOTA' => 'MN', 'MISSISSIPPI' => 'MS',
            'MISSOURI' => 'MO', 'MONTANA' => 'MT', 'NEBRASKA' => 'NE', 'NEVADA' => 'NV',
            'NEW HAMPSHIRE' => 'NH', 'NEW JERSEY' => 'NJ', 'NEW MEXICO' => 'NM', 'NEW YORK' => 'NY',
            'NORTH CAROLINA' => 'NC', 'NORTH DAKOTA' => 'ND', 'OHIO' => 'OH', 'OKLAHOMA' => 'OK',
            'OREGON' => 'OR', 'PENNSYLVANIA' => 'PA', 'RHODE ISLAND' => 'RI', 'SOUTH CAROLINA' => 'SC',
            'SOUTH DAKOTA' => 'SD', 'TENNESSEE' => 'TN', 'TEXAS' => 'TX', 'UTAH' => 'UT',
            'VERMONT' => 'VT', 'VIRGINIA' => 'VA', 'WASHINGTON' => 'WA', 'WEST VIRGINIA' => 'WV',
            'WISCONSIN' => 'WI', 'WYOMING' => 'WY',
        );
        return isset($map[$upper]) ? $map[$upper] : $upper;
    }

    /**
     * @return array<string, string>
     */
    private static function empty_customer() {
        return array_fill_keys(array(
            'custSSN', 'custFName', 'custMName', 'custLName', 'custAddress1', 'custAddress2',
            'custCity', 'custState', 'custZip', 'custZip4', 'custHomePhone', 'custMobilePhone',
            'custMsgPhone', 'custFAX', 'custWorkPhone', 'custWorkPhoneExt', 'custEmail',
            'custMomMaidName', 'custDOB', 'cust18YrsOld', 'custDLState', 'custDLNO',
            'utilBillVerified', 'yrsAtCurrAdd', 'mnthsAtCurrAdd', 'yrsAtPrevAdd', 'mnthsAtPrevAdd',
            'landLordName', 'landLordPhone', 'homeStatus', 'distFrmStore', 'custEducation',
            'grossIncome', 'previousCust', 'spouseSSN', 'spouseFName', 'spouseMName', 'spouseLName',
            'spouseDOB', 'spousePhone', 'spouseEmployer', 'spouseWorkPhone', 'spouseWorkPhoneExt',
            'idVerified', 'isMilitary',
        ), '');
    }

    /**
     * @return array<string, string>
     */
    private static function empty_bank() {
        return array_fill_keys(array(
            'abaNo', 'name', 'acctNo', 'acctType', 'add1', 'add2', 'city', 'state', 'zip', 'zip4',
            'phone', 'fax', 'voidedCheckNo', 'acctOpenDate', 'acctExpDate', 'acct30DaysOld',
            'recBankStmt', 'noOfNSF', 'noOfTran', 'endingStmtBal', 'activeFlag',
        ), '');
    }

    /**
     * @return array<string, string>
     */
    private static function empty_employer() {
        return array_fill_keys(array(
            'typeOfIncome', 'employerName', 'add1', 'add2', 'city', 'state', 'zip', 'zip4',
            'phone', 'phoneExt', 'fax', 'contactName', 'contactPhone', 'contactPhoneExt', 'contactFax',
            'benefitsStartDate', 'benefitsEndDate', 'emplType', 'jobTitle', 'workShift', 'avgSalary',
            'monthlySalary', 'typeOfPayroll', 'periodicity', 'incomeVerified', 'payGarnishment',
            'payBankruptcy', 'lastPayDate', 'nextPayDate', 'secondPayDate', 'payrollActiveFlag',
        ), '');
    }

    /**
     * @return array<string, string>
     */
    private static function empty_application() {
        return array_fill_keys(array(
            'requestedAmount', 'requestedDueDate', 'requestedEffectiveDate', 'financeCharge',
            'applicationDate', 'loanType', 'clnvLoanRep', 'mktCodes', 'paymentMethod',
            'pdLoanRcvdFrom', 'leadPrice', 'ceilingPrice', 'floorPrice', 'publisherName',
        ), '');
    }
}
