<?php

require_once __DIR__ . '/../models/StatutoryRule.php';
require_once __DIR__ . '/../config/database.php';

class StatutoryRuleController {
    private $rule;

    public function __construct() {
        $database = new Database();
        $db = $database->connect();
        $this->rule = new StatutoryRule($db);
    }

    public function getRule($month, $year) {
        if (!$this->isValidPeriod($month, $year)) {
            return ['success' => false, 'message' => 'Invalid month or year'];
        }

        $data = $this->rule->getRuleForPeriod((int)$month, (int)$year);
        if (!$data) {
            return ['success' => false, 'message' => 'No statutory rule found'];
        }

        // Parse JSON fields
        if (isset($data['pf_component_config'])) {
            $data['pf_component_config'] = json_decode($data['pf_component_config'], true) ?: [];
        }
        if (isset($data['esi_component_config'])) {
            $data['esi_component_config'] = json_decode($data['esi_component_config'], true) ?: [];
        }

        return ['success' => true, 'data' => $data];
    }

    public function upsertRule($month, $year, $payload) {
        if (!$this->isValidPeriod($month, $year)) {
            return ['success' => false, 'message' => 'Invalid month or year'];
        }

        $pfEnabled = (($payload['pf_enabled'] ?? 'Y') === 'N') ? 'N' : 'Y';
        $esiEnabled = (($payload['esi_enabled'] ?? 'Y') === 'N') ? 'N' : 'Y';

        $pfPercent = (float)($payload['pf_employee_percent'] ?? 12);
        $pfWageLimit = (float)($payload['pf_wage_limit'] ?? 15000);
        $esiPercent = (float)($payload['esi_employee_percent'] ?? 0.75);
        $esiWageLimit = (float)($payload['esi_wage_limit'] ?? 21000);

        // Validate percents
        if ($pfPercent < 0 || $pfPercent > 100 || $esiPercent < 0 || $esiPercent > 100) {
            return ['success' => false, 'message' => 'Percent values must be between 0 and 100'];
        }

        // Validate wage limits
        if ($pfWageLimit < 0 || $esiWageLimit < 0) {
            return ['success' => false, 'message' => 'Wage limits cannot be negative'];
        }

        // Validate and process component configs
        $validComponents = ['basic', 'da', 'hra', 'w_allowance', 'incentive', 'bonus', 'others'];
        
        $pfComponents = $payload['pf_component_config'] ?? ["basic", "w_allowance", "incentive"];
        $esiComponents = $payload['esi_component_config'] ?? ["basic", "hra", "da"];

        // Ensure components are arrays
        if (is_string($pfComponents)) {
            $pfComponents = json_decode($pfComponents, true) ?: [];
        }
        if (is_string($esiComponents)) {
            $esiComponents = json_decode($esiComponents, true) ?: [];
        }

        // Filter invalid components
        $pfComponents = array_filter($pfComponents, fn($c) => in_array($c, $validComponents));
        $esiComponents = array_filter($esiComponents, fn($c) => in_array($c, $validComponents));

        // Ensure at least basic is selected for PF
        if (empty($pfComponents)) {
            $pfComponents = ["basic"];
        }
        // Ensure at least basic is selected for ESI
        if (empty($esiComponents)) {
            $esiComponents = ["basic"];
        }

        $saved = $this->rule->upsertRule((int)$month, (int)$year, [
            'pf_enabled' => $pfEnabled,
            'pf_employee_percent' => $pfPercent,
            'pf_wage_limit' => $pfWageLimit,
            'pf_component_config' => $pfComponents,
            'esi_enabled' => $esiEnabled,
            'esi_employee_percent' => $esiPercent,
            'esi_wage_limit' => $esiWageLimit,
            'esi_component_config' => $esiComponents
        ]);

        if (!$saved) {
            return ['success' => false, 'message' => 'Failed to save statutory rule'];
        }

        $data = $this->rule->getRuleExact((int)$month, (int)$year) ?: $this->rule->getRuleForPeriod((int)$month, (int)$year);
        
        // Parse JSON fields for response
        if ($data && isset($data['pf_component_config'])) {
            $data['pf_component_config'] = json_decode($data['pf_component_config'], true) ?: [];
        }
        if ($data && isset($data['esi_component_config'])) {
            $data['esi_component_config'] = json_decode($data['esi_component_config'], true) ?: [];
        }

        return ['success' => true, 'message' => 'Statutory rule saved successfully', 'data' => $data];
    }

    private function isValidPeriod($month, $year) {
        $month = (int)$month;
        $year = (int)$year;
        return $month >= 1 && $month <= 12 && $year >= 2000 && $year <= 2100;
    }
}

?>
