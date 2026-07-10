<?php
/**
 * Maps Gravity Forms entries or Transite-UX /apply JSON to ProcessExpressApplication payload.
 */

if (!defined("ABSPATH")) {
    exit;
}

class WP_Tran_Express_Application_Mapper {

    public static function from_gravity_entry($entry) {
        try {
            $get_field = function ($field_id) use ($entry) {
                return isset($entry[$field_id]) ? $entry[$field_id] : "";
            };

            $format_date = array(__CLASS__, "format_date_string");

            $customer_info = array(
                "custId" => 0,
                "firstName" => $get_field("1") ?: null,
                "lastName" => $get_field("2") ?: null,
                "last4SSN" => substr(preg_replace("/[^0-9]/", "", $get_field("29")), -4) ?: null,
                "custDOB" => $format_date($get_field("3")) ?: null,
                "custEmail" => $get_field("25") ?: null,
                "mobileNumber" => preg_replace("/[^0-9]/", "", $get_field("34")) ?: null,
                "phoneNumber" => preg_replace("/[^0-9]/", "", $get_field("6")) ?: null,
                "address1" => $get_field("5.1") ?: null,
                "address2" => $get_field("5.2") ?: null,
                "city" => $get_field("5.3") ?: null,
                "state" => self::normalize_state_code($get_field("5.4")),
                "zip" => $get_field("5.5") ?: null,
            );

            $account_type_code = strtoupper(substr($get_field("57"), 0, 1));
            $bank_account_info = array(
                "accountID" => 0,
                "accountNumber" => $get_field("40") ?: null,
                "routingNumber" => $get_field("39") ?: null,
                "accountTypeCode" => $account_type_code ?: null,
                "accountTypeDescription" => $get_field("57") ?: null,
            );

            $employer_name = trim($get_field("36"));
            $work_phone = preg_replace("/[^0-9]/", "", $get_field("11"));
            $payroll_amount_raw = $get_field("37");
            $requested_loan_raw = $get_field("31");

            $payroll_info = array(
                "empId" => 0,
                "incomeTypeCode" => self::map_income_type_label($get_field("9")),
                "workPhone" => $work_phone,
                "payrollTypeCode" => self::map_payroll_type($get_field("48")),
                "payFrequencyCode" => self::map_pay_frequency($get_field("14")),
                "payrollAmount" => ($payroll_amount_raw !== "" && $payroll_amount_raw !== null) ? floatval($payroll_amount_raw) : null,
                "lastPayDate" => $format_date($get_field("16")),
                "nextPayDate" => $format_date($get_field("17")),
                "secondNextPayDate" => $format_date($get_field("18")),
            );

            $payroll_info["employerName"] = !empty($employer_name) ? $employer_name : null;
            $payroll_info["workPhoneExtension"] = null;
            $payroll_info["paySubFrequencyCode"] = null;

            if (empty($employer_name)) {
                error_log("[WP_TRAN] Warning: employerName is empty - sending as null");
            }

            $requested_eff_date = $format_date($get_field("18"));
            if (empty($requested_eff_date)) {
                $requested_eff_date = null;
            }

            $application_info = array(
                "requestedLoanAmount" => ($requested_loan_raw !== "" && $requested_loan_raw !== null) ? floatval($requested_loan_raw) : null,
                "requestedDueDate" => $format_date($get_field("17")),
                "requestedEffDate" => $requested_eff_date,
            );

            return array(
                "customerInfo" => $customer_info,
                "bankAccountInfo" => $bank_account_info,
                "payrollInfo" => $payroll_info,
                "applicationInfo" => $application_info,
            );
        } catch (Exception $e) {
            error_log("[WP_TRAN] Error mapping Gravity entry: " . $e->getMessage());
            return false;
        }
    }

    public static function from_apply_payload($d) {
        if (!is_array($d)) {
            return false;
        }

        $phone_digits = isset($d["phone"]) ? preg_replace("/[^0-9]/", "", (string) $d["phone"]) : "";
        $ssn_digits = isset($d["ssn"]) ? preg_replace("/[^0-9]/", "", (string) $d["ssn"]) : "";
        $dob_api = self::format_us_dob(isset($d["dob"]) ? (string) $d["dob"] : "");

        $income_label = self::apply_income_source_to_label(isset($d["incomeSource"]) ? (string) $d["incomeSource"] : "");
        $pay_code = self::apply_pay_frequency_to_code(isset($d["payFrequency"]) ? (string) $d["payFrequency"] : "");
        $payroll_type = self::apply_payment_method_to_payroll_type(isset($d["paymentMethod"]) ? (string) $d["paymentMethod"] : "");

        $monthly = isset($d["monthlyIncome"]) ? trim((string) $d["monthlyIncome"]) : "";
        $payroll_amount = ($monthly !== "") ? floatval($monthly) : null;

        $customer_info = array(
            "custId" => 0,
            "firstName" => isset($d["firstName"]) ? self::null_if_empty($d["firstName"]) : null,
            "lastName" => isset($d["lastName"]) ? self::null_if_empty($d["lastName"]) : null,
            "last4SSN" => strlen($ssn_digits) >= 4 ? substr($ssn_digits, -4) : null,
            "custDOB" => $dob_api,
            "custEmail" => isset($d["email"]) ? self::null_if_empty($d["email"]) : null,
            "mobileNumber" => $phone_digits ?: null,
            "phoneNumber" => $phone_digits ?: null,
            "address1" => null,
            "address2" => null,
            "city" => null,
            "state" => null,
            "zip" => isset($d["zip"]) ? self::null_if_empty(preg_replace("/[^0-9]/", "", (string) $d["zip"])) : null,
        );

        $bank_account_info = array(
            "accountID" => 0,
            "accountNumber" => isset($d["account"]) ? self::null_if_empty($d["account"]) : null,
            "routingNumber" => isset($d["routing"]) ? self::null_if_empty($d["routing"]) : null,
            "accountTypeCode" => null,
            "accountTypeDescription" => null,
        );

        $payroll_info = array(
            "empId" => 0,
            "incomeTypeCode" => self::map_income_type_label($income_label),
            "workPhone" => $phone_digits,
            "payrollTypeCode" => $payroll_type,
            "payFrequencyCode" => $pay_code,
            "payrollAmount" => $payroll_amount,
            "lastPayDate" => null,
            "nextPayDate" => null,
            "secondNextPayDate" => null,
            "employerName" => null,
            "workPhoneExtension" => null,
            "paySubFrequencyCode" => null,
        );

        $loan_raw = isset($d["loanAmount"]) ? $d["loanAmount"] : null;
        $loan_amount = ($loan_raw !== "" && $loan_raw !== null) ? floatval($loan_raw) : null;

        $application_info = array(
            "requestedLoanAmount" => $loan_amount,
            "requestedDueDate" => null,
            "requestedEffDate" => null,
        );

        return array(
            "customerInfo" => $customer_info,
            "bankAccountInfo" => $bank_account_info,
            "payrollInfo" => $payroll_info,
            "applicationInfo" => $application_info,
        );
    }

    private static function format_us_dob($value) {
        $value = trim($value);
        if ($value === "") {
            return null;
        }
        $parts = explode("/", $value);
        if (count($parts) !== 3) {
            return null;
        }
        $m = intval($parts[0]);
        $day = intval($parts[1]);
        $y = intval($parts[2]);
        if ($m < 1 || $m > 12 || $day < 1 || $day > 31 || $y < 1900) {
            return null;
        }
        return sprintf("%04d-%02d-%02d", $y, $m, $day);
    }

    public static function format_date_string($date_string) {
        if (empty($date_string)) {
            return null;
        }
        try {
            $date = new DateTime($date_string);
            return $date->format("Y-m-d");
        } catch (Exception $e) {
            return null;
        }
    }

    private static function null_if_empty($v) {
        $v = is_string($v) ? trim($v) : $v;
        if ($v === "" || $v === null) {
            return null;
        }
        return $v;
    }

    private static function apply_income_source_to_label($src) {
        $map = array(
            "employment" => "Employed",
            "benefits" => "Benefits",
            "self" => "Self Employed",
            "other" => "Employed",
        );
        return isset($map[$src]) ? $map[$src] : "Employed";
    }

    private static function apply_pay_frequency_to_code($freq) {
        $map = array(
            "weekly" => "W",
            "biweekly" => "B",
            "semimonthly" => "S",
            "monthly" => "M",
        );
        return isset($map[$freq]) ? $map[$freq] : "B";
    }

    private static function apply_payment_method_to_payroll_type($method) {
        return $method === "ach" ? "D" : "P";
    }

    public static function map_income_type_label($value) {
        $map = array(
            "Employed" => "E",
            "Self Employed" => "S",
            "Benefits" => "B",
            "Unemployed" => "U",
        );
        return isset($map[$value]) ? $map[$value] : "E";
    }

    public static function map_payroll_type($value) {
        return strtoupper((string) $value) === "D" ? "D" : "P";
    }

    public static function map_pay_frequency($value) {
        $map = array(
            "W" => "W",
            "B" => "B",
            "S" => "S",
            "M" => "M",
        );
        return isset($map[$value]) ? $map[$value] : "B";
    }

    public static function normalize_state_code($value) {
        $state = trim((string) $value);
        if ($state === "") {
            return null;
        }
        $upper = strtoupper($state);
        if (strlen($upper) === 2) {
            return $upper;
        }
        $map = array(
            "ALABAMA" => "AL", "ALASKA" => "AK", "ARIZONA" => "AZ", "ARKANSAS" => "AR",
            "CALIFORNIA" => "CA", "COLORADO" => "CO", "CONNECTICUT" => "CT", "DELAWARE" => "DE",
            "FLORIDA" => "FL", "GEORGIA" => "GA", "HAWAII" => "HI", "IDAHO" => "ID",
            "ILLINOIS" => "IL", "INDIANA" => "IN", "IOWA" => "IA", "KANSAS" => "KS",
            "KENTUCKY" => "KY", "LOUISIANA" => "LA", "MAINE" => "ME", "MARYLAND" => "MD",
            "MASSACHUSETTS" => "MA", "MICHIGAN" => "MI", "MINNESOTA" => "MN", "MISSISSIPPI" => "MS",
            "MISSOURI" => "MO", "MONTANA" => "MT", "NEBRASKA" => "NE", "NEVADA" => "NV",
            "NEW HAMPSHIRE" => "NH", "NEW JERSEY" => "NJ", "NEW MEXICO" => "NM", "NEW YORK" => "NY",
            "NORTH CAROLINA" => "NC", "NORTH DAKOTA" => "ND", "OHIO" => "OH", "OKLAHOMA" => "OK",
            "OREGON" => "OR", "PENNSYLVANIA" => "PA", "RHODE ISLAND" => "RI", "SOUTH CAROLINA" => "SC",
            "SOUTH DAKOTA" => "SD", "TENNESSEE" => "TN", "TEXAS" => "TX", "UTAH" => "UT",
            "VERMONT" => "VT", "VIRGINIA" => "VA", "WASHINGTON" => "WA", "WEST VIRGINIA" => "WV",
            "WISCONSIN" => "WI", "WYOMING" => "WY",
        );
        return isset($map[$upper]) ? $map[$upper] : $upper;
    }
}
