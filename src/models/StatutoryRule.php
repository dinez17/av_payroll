<?php

class StatutoryRule {
    private $db;

    public function __construct($database) {
        $this->db = $database;
        $this->ensureTable();
        $this->addMissingColumns();
        $this->ensureDefaultRule();
    }

    private function ensureTable() {
        $query = "CREATE TABLE IF NOT EXISTS statutory_rules (
            id INT PRIMARY KEY AUTO_INCREMENT,
            period_month TINYINT NOT NULL,
            period_year SMALLINT NOT NULL,
            pf_enabled ENUM('Y', 'N') NOT NULL DEFAULT 'Y',
            pf_employee_percent DECIMAL(5,2) NOT NULL DEFAULT 12.00,
            pf_wage_limit DECIMAL(10,2) NOT NULL DEFAULT 15000.00,
            pf_component_config JSON,
            esi_enabled ENUM('Y', 'N') NOT NULL DEFAULT 'Y',
            esi_employee_percent DECIMAL(5,2) NOT NULL DEFAULT 0.75,
            esi_wage_limit DECIMAL(10,2) NOT NULL DEFAULT 21000.00,
            esi_component_config JSON,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_statutory_period (period_month, period_year),
            INDEX idx_statutory_period (period_year, period_month)
        )";

        $this->db->exec($query);
    }

    private function addMissingColumns() {
        $columns = ['pf_component_config', 'esi_component_config'];
        foreach ($columns as $column) {
            try {
                $checkColumn = $this->db->prepare("SHOW COLUMNS FROM statutory_rules WHERE Field = ?");
                $checkColumn->execute([$column]);
                if (!$checkColumn->fetch()) {
                    if ($column === 'pf_component_config') {
                        $this->db->exec("ALTER TABLE statutory_rules ADD COLUMN pf_component_config JSON");
                    } elseif ($column === 'esi_component_config') {
                        $this->db->exec("ALTER TABLE statutory_rules ADD COLUMN esi_component_config JSON");
                    }
                }
            } catch (Exception $e) {
                // Column might already exist, continue
            }
        }
    }

    private function ensureDefaultRule() {
        $month = (int)date('n');
        $year = (int)date('Y');

        $stmt = $this->db->prepare("SELECT id FROM statutory_rules WHERE period_month = ? AND period_year = ? LIMIT 1");
        $stmt->execute([$month, $year]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            return;
        }

        $insert = $this->db->prepare("INSERT INTO statutory_rules (
            period_month, period_year,
            pf_enabled, pf_employee_percent, pf_wage_limit,
            esi_enabled, esi_employee_percent, esi_wage_limit
        ) VALUES (?, ?, 'Y', 12.00, 15000.00, 'Y', 0.75, 21000.00)");

        $insert->execute([$month, $year]);
    }

    public function getRuleForPeriod($month, $year) {
        $month = (int)$month;
        $year = (int)$year;

        $stmt = $this->db->prepare("SELECT * FROM statutory_rules
            WHERE (period_year < ?) OR (period_year = ? AND period_month <= ?)
            ORDER BY period_year DESC, period_month DESC
            LIMIT 1");
        $stmt->execute([$year, $year, $month]);
        $rule = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($rule) {
            return $rule;
        }

        $fallback = $this->db->query("SELECT * FROM statutory_rules ORDER BY period_year DESC, period_month DESC LIMIT 1");
        return $fallback->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getRuleExact($month, $year) {
        $stmt = $this->db->prepare("SELECT * FROM statutory_rules WHERE period_month = ? AND period_year = ? LIMIT 1");
        $stmt->execute([(int)$month, (int)$year]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function upsertRule($month, $year, $data) {
        $month = (int)$month;
        $year = (int)$year;

        // Process component configs
        $pfComponents = $data['pf_component_config'] ?? ["basic", "w_allowance", "incentive"];
        $esiComponents = $data['esi_component_config'] ?? ["basic", "hra", "da"];

        if (is_array($pfComponents)) {
            $pfComponents = json_encode($pfComponents);
        }
        if (is_array($esiComponents)) {
            $esiComponents = json_encode($esiComponents);
        }

        $stmt = $this->db->prepare("INSERT INTO statutory_rules (
            period_month, period_year,
            pf_enabled, pf_employee_percent, pf_wage_limit, pf_component_config,
            esi_enabled, esi_employee_percent, esi_wage_limit, esi_component_config
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            pf_enabled = VALUES(pf_enabled),
            pf_employee_percent = VALUES(pf_employee_percent),
            pf_wage_limit = VALUES(pf_wage_limit),
            pf_component_config = VALUES(pf_component_config),
            esi_enabled = VALUES(esi_enabled),
            esi_employee_percent = VALUES(esi_employee_percent),
            esi_wage_limit = VALUES(esi_wage_limit),
            esi_component_config = VALUES(esi_component_config)");

        return $stmt->execute([
            $month,
            $year,
            ($data['pf_enabled'] ?? 'Y') === 'N' ? 'N' : 'Y',
            (float)($data['pf_employee_percent'] ?? 12),
            (float)($data['pf_wage_limit'] ?? 15000),
            $pfComponents,
            ($data['esi_enabled'] ?? 'Y') === 'N' ? 'N' : 'Y',
            (float)($data['esi_employee_percent'] ?? 0.75),
            (float)($data['esi_wage_limit'] ?? 21000),
            $esiComponents
        ]);
    }
}

?>
