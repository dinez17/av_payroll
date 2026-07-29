<?php

require_once __DIR__ . '/StatutoryRule.php';
require_once __DIR__ . '/EmployeeLoan.php';

class Payroll {
    private $db;
    private $statutoryRule;
    private $employeeLoan;

    public function __construct($database) {
        $this->db = $database;
        $this->statutoryRule = new StatutoryRule($database);
        $this->employeeLoan = new EmployeeLoan($database);
    }

    public function setSalaryStructure($employee_id, $data) {
        // Close existing salary structure
        $updateQuery = "UPDATE salary_structures SET effective_to = CURDATE() 
                       WHERE employee_id = ? AND effective_to IS NULL";
        $stmt = $this->db->prepare($updateQuery);
        $stmt->execute([$employee_id]);

        // Insert new salary structure
        $insertQuery = "INSERT INTO salary_structures (
            employee_id, basic, da, hra, w_allowance, incentive, bonus, others, effective_from
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURDATE())";
        
        $stmt = $this->db->prepare($insertQuery);
        return $stmt->execute([
            $employee_id,
            $data['basic'],
            $data['da'],
            $data['hra'],
            $data['w_allowance'],
            $data['incentive'],
            $data['bonus'],
            $data['others']
        ]);
    }

    public function setSalaryDeductions($employee_id, $data) {
        // Close existing deductions
        $updateQuery = "UPDATE salary_deductions SET effective_to = CURDATE() 
                       WHERE employee_id = ? AND effective_to IS NULL";
        $stmt = $this->db->prepare($updateQuery);
        $stmt->execute([$employee_id]);

        // Insert new deductions
        $insertQuery = "INSERT INTO salary_deductions (
            employee_id, pf, esi, advance, others, effective_from
        ) VALUES (?, ?, ?, ?, ?, CURDATE())";
        
        $stmt = $this->db->prepare($insertQuery);
        return $stmt->execute([
            $employee_id,
            $data['pf'],
            $data['esi'],
            $data['advance'],
            $data['others']
        ]);
    }

    public function updateVariablePayComponents($employee_id, $data) {
        $employeeId = (int)$employee_id;
        if ($employeeId <= 0) {
            return false;
        }

        $salaryStmt = $this->db->prepare("SELECT * FROM salary_structures WHERE employee_id = ? AND effective_to IS NULL LIMIT 1");
        $salaryStmt->execute([$employeeId]);
        $salary = $salaryStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $deductionStmt = $this->db->prepare("SELECT * FROM salary_deductions WHERE employee_id = ? AND effective_to IS NULL LIMIT 1");
        $deductionStmt->execute([$employeeId]);
        $deduction = $deductionStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $salaryPayload = [
            'basic' => (float)($salary['basic'] ?? 0),
            'da' => (float)($salary['da'] ?? 0),
            'hra' => (float)($salary['hra'] ?? 0),
            'w_allowance' => (float)($salary['w_allowance'] ?? 0),
            'incentive' => (float)($data['incentive'] ?? 0),
            'bonus' => (float)($data['bonus'] ?? 0),
            'others' => (float)($data['salary_others'] ?? 0)
        ];

        $deductionPayload = [
            'pf' => (float)($deduction['pf'] ?? 0),
            'esi' => (float)($deduction['esi'] ?? 0),
            'advance' => (float)($data['advance'] ?? 0),
            'others' => (float)($data['deduction_others'] ?? 0)
        ];

        $this->db->beginTransaction();
        try {
            $salarySaved = $this->setSalaryStructure($employeeId, $salaryPayload);
            $deductionSaved = $this->setSalaryDeductions($employeeId, $deductionPayload);

            if (!$salarySaved || !$deductionSaved) {
                throw new RuntimeException('Failed to update variable pay components');
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getVariablePayRows($branch = '', $department = '', $designation = '') {
        $query = "SELECT
                    e.id AS employee_id,
                    e.employee_code,
                    e.name,
                    e.branch,
                    e.department,
                    e.designation,
                    COALESCE(ss.incentive, 0) AS incentive,
                    COALESCE(ss.bonus, 0) AS bonus,
                    COALESCE(ss.others, 0) AS salary_others,
                    COALESCE(sd.advance, 0) AS advance,
                    COALESCE(sd.others, 0) AS deduction_others
                  FROM employees e
                  LEFT JOIN salary_structures ss ON e.id = ss.employee_id AND ss.effective_to IS NULL
                  LEFT JOIN salary_deductions sd ON e.id = sd.employee_id AND sd.effective_to IS NULL
                  WHERE e.status = 'Active'";
        $params = [];

        if (trim((string)$branch) !== '') {
            $query .= " AND e.branch = ?";
            $params[] = trim((string)$branch);
        }

        if (trim((string)$department) !== '') {
            $query .= " AND e.department = ?";
            $params[] = trim((string)$department);
        }

        if (trim((string)$designation) !== '') {
            $query .= " AND e.designation = ?";
            $params[] = trim((string)$designation);
        }

        $query .= " ORDER BY e.employee_code ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getAttendanceMetrics($employee_id, $month, $year) {
        $firstDay = sprintf('%04d-%02d-01', (int)$year, (int)$month);
        $lastDay = date('Y-m-t', strtotime($firstDay));
        $daysInMonth = 26;

        $query = "SELECT
                    COUNT(*) AS marked_days,
                    SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) AS present_days,
                    SUM(CASE WHEN status = 'Half Day' THEN 1 ELSE 0 END) AS half_days,
                    SUM(CASE WHEN status = 'Leave' THEN 1 ELSE 0 END) AS leave_days,
                    SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) AS absent_days
                  FROM attendance_records
                  WHERE employee_id = ? AND attendance_date BETWEEN ? AND ?";

        $stmt = $this->db->prepare($query);
        $stmt->execute([$employee_id, $firstDay, $lastDay]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $markedDays = (int)($result['marked_days'] ?? 0);
        $presentDays = (float)($result['present_days'] ?? 0);
        $halfDays = (float)($result['half_days'] ?? 0);
        $leaveDays = (float)($result['leave_days'] ?? 0);
        $absentDays = (float)($result['absent_days'] ?? 0);

        // Work units: Present = 1 day, Half Day = 0.5 day
        $workedDays = $presentDays + ($halfDays * 0.5);

        $payableRatio = $daysInMonth > 0 ? ($workedDays / $daysInMonth) : 0;
        $payableRatio = max(0, min(1, $payableRatio));

        return [
            'days_in_month' => $daysInMonth,
            'marked_days' => $markedDays,
            'present_days' => $presentDays,
            'half_days' => $halfDays,
            'leave_days' => $leaveDays,
            'absent_days' => $absentDays,
            'worked_days' => $workedDays,
            'payable_ratio' => $payableRatio
        ];
    }

    public function calculatePayroll($employee_id, $month, $year) {
        // Get current salary structure
        $salaryQuery = "SELECT * FROM salary_structures 
                       WHERE employee_id = ? AND effective_to IS NULL";
        $salaryStmt = $this->db->prepare($salaryQuery);
        $salaryStmt->execute([$employee_id]);
        $salary = $salaryStmt->fetch(PDO::FETCH_ASSOC);

        if (!$salary) {
            return null;
        }

        // Get current deductions
        $deductionQuery = "SELECT * FROM salary_deductions 
                         WHERE employee_id = ? AND effective_to IS NULL";
        $deductionStmt = $this->db->prepare($deductionQuery);
        $deductionStmt->execute([$employee_id]);
        $deduction = $deductionStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $benefitQuery = "SELECT * FROM employee_benefits WHERE employee_id = ? ORDER BY id DESC LIMIT 1";
        $benefitStmt = $this->db->prepare($benefitQuery);
        $benefitStmt->execute([$employee_id]);
        $benefits = $benefitStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $rule = $this->statutoryRule->getRuleForPeriod((int)$month, (int)$year);
        $pfEnabled = (($rule['pf_enabled'] ?? 'Y') === 'Y') && (($benefits['pf_eligible'] ?? 'N') === 'Y');
        $esiEnabled = (($rule['esi_enabled'] ?? 'Y') === 'Y') && (($benefits['esi_eligible'] ?? 'N') === 'Y');
        $pfPercent = (float)($rule['pf_employee_percent'] ?? 12.00);
        $pfWageLimit = (float)($rule['pf_wage_limit'] ?? 15000.00);
        $esiPercent = (float)($rule['esi_employee_percent'] ?? 0.75);
        $esiWageLimit = (float)($rule['esi_wage_limit'] ?? 21000.00);

        // Parse component configuration
        $pfComponents = [];
        $esiComponents = [];
        
        if (isset($rule['pf_component_config'])) {
            $pfComponents = json_decode($rule['pf_component_config'], true) ?: [];
        }
        if (isset($rule['esi_component_config'])) {
            $esiComponents = json_decode($rule['esi_component_config'], true) ?: [];
        }

        // Fallback to defaults if not configured
        if (empty($pfComponents)) {
            $pfComponents = ["basic", "w_allowance", "incentive"];
        }
        if (empty($esiComponents)) {
            $esiComponents = ["basic", "hra", "da"];
        }

        $attendance = $this->getAttendanceMetrics($employee_id, $month, $year);

        // Base gross salary from configured/default salary structure values
        $baseGross =
            (float)$salary['basic'] +
            (float)$salary['da'] +
            (float)$salary['hra'] +
            (float)$salary['w_allowance'] +
            (float)$salary['incentive'] +
            (float)$salary['bonus'] +
            (float)$salary['others'];

        // Attendance applies only to core components; incentive/bonus/others stay as default values
        $earnedComponents = [
            'basic' => round((float)$salary['basic'] * $attendance['payable_ratio'], 2),
            'da' => round((float)$salary['da'] * $attendance['payable_ratio'], 2),
            'hra' => round((float)$salary['hra'] * $attendance['payable_ratio'], 2),
            'w_allowance' => round((float)$salary['w_allowance'] * $attendance['payable_ratio'], 2),
            'incentive' => round((float)$salary['incentive'], 2),
            'bonus' => round((float)$salary['bonus'], 2),
            'others' => round((float)$salary['others'], 2)
        ];

        $gross = round(
            $earnedComponents['basic'] +
            $earnedComponents['da'] +
            $earnedComponents['hra'] +
            $earnedComponents['w_allowance'] +
            $earnedComponents['incentive'] +
            $earnedComponents['bonus'] +
            $earnedComponents['others'],
            2
        );

        // Calculate PF base on selected components only
        $pfBase = 0;
        foreach ($pfComponents as $component) {
            if (isset($earnedComponents[$component])) {
                $pfBase += $earnedComponents[$component];
            }
        }
        $pfBase = min($pfBase, $pfWageLimit);
        $pfDeduction = $pfEnabled ? round($pfBase * ($pfPercent / 100), 2) : 0.0;

        // Calculate ESI base on selected components only
        $esiBase = 0;
        foreach ($esiComponents as $component) {
            if (isset($earnedComponents[$component])) {
                $esiBase += $earnedComponents[$component];
            }
        }
        
        $esiDeduction = 0.0;
        if ($esiEnabled && $esiBase <= $esiWageLimit) {
            $esiDeduction = round($esiBase * ($esiPercent / 100), 2);
        }

        $baseAdvanceDeduction = round((float)($deduction['advance'] ?? 0), 2);
        $loanDeductionData = $this->employeeLoan->getLoanDeductionForMonth((int)$employee_id, (int)$month, (int)$year);
        $loanEmiDeduction = round((float)($loanDeductionData['loan_emi_deduction'] ?? 0), 2);
        $advanceDeduction = round($baseAdvanceDeduction + $loanEmiDeduction, 2);
        $otherDeduction = round((float)($deduction['others'] ?? 0), 2);

        // Calculate total deductions
        $totalDeductions = round($pfDeduction + $esiDeduction + $advanceDeduction + $otherDeduction, 2);

        // Net salary is paid as a rounded whole amount.
        $net = round($gross - $totalDeductions, 0);

        return [
            'base_gross_salary' => round($baseGross, 2),
            'gross_salary' => $gross,
            'earned_components' => [
                'basic' => round($earnedComponents['basic'], 2),
                'da' => round($earnedComponents['da'], 2),
                'hra' => round($earnedComponents['hra'], 2),
                'w_allowance' => round($earnedComponents['w_allowance'], 2),
                'incentive' => round($earnedComponents['incentive'], 2),
                'bonus' => round($earnedComponents['bonus'], 2),
                'others' => round($earnedComponents['others'], 2)
            ],
            'pf_deduction' => $pfDeduction,
            'esi_deduction' => $esiDeduction,
            'base_advance_deduction' => $baseAdvanceDeduction,
            'loan_emi_deduction' => $loanEmiDeduction,
            'advance_deduction' => $advanceDeduction,
            'other_deduction' => $otherDeduction,
            'total_deductions' => $totalDeductions,
            'net_salary' => $net,
            'days_in_month' => $attendance['days_in_month'],
            'marked_days' => $attendance['marked_days'],
            'present_days' => $attendance['present_days'],
            'half_days' => $attendance['half_days'],
            'leave_days' => $attendance['leave_days'],
            'absent_days' => $attendance['absent_days'],
            'worked_days' => $attendance['worked_days'],
            'payable_ratio' => $attendance['payable_ratio'],
            'statutory_rule' => [
                'period_month' => (int)($rule['period_month'] ?? $month),
                'period_year' => (int)($rule['period_year'] ?? $year),
                'pf_enabled' => $pfEnabled ? 'Y' : 'N',
                'pf_employee_percent' => $pfPercent,
                'pf_wage_limit' => $pfWageLimit,
                'pf_base' => round($pfBase, 2),
                'pf_components' => $pfComponents,
                'esi_enabled' => $esiEnabled ? 'Y' : 'N',
                'esi_employee_percent' => $esiPercent,
                'esi_wage_limit' => $esiWageLimit,
                'esi_base' => round($esiBase, 2),
                'esi_components' => $esiComponents,
                'esi_applicable' => ($esiEnabled && $esiBase <= $esiWageLimit) ? 'Y' : 'N'
            ]
        ];
    }

    public function processPayroll($employee_id, $month, $year, $data) {
        $netSalary = round((float)($data['net_salary'] ?? 0), 0);

        $query = "INSERT INTO payrolls (employee_id, month, year, gross_salary, total_deductions, net_salary, status, processed_by)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                  ON DUPLICATE KEY UPDATE
                  gross_salary = ?, total_deductions = ?, net_salary = ?, status = ?, processed_by = ?";
        
        $stmt = $this->db->prepare($query);
        $saved = $stmt->execute([
            $employee_id,
            $month,
            $year,
            $data['gross_salary'],
            $data['total_deductions'],
            $netSalary,
            'Processed',
            $data['processed_by'],
            $data['gross_salary'],
            $data['total_deductions'],
            $netSalary,
            'Processed',
            $data['processed_by']
        ]);

        if (!$saved) {
            return false;
        }

        $payrollRow = $this->getPayroll($employee_id, $month, $year);
        $payrollId = (int)($payrollRow['id'] ?? 0);

        $calculation = $this->calculatePayroll($employee_id, $month, $year);
        $loanEmiDeduction = (float)($calculation['loan_emi_deduction'] ?? 0);
        $this->employeeLoan->markLoanDeducted((int)$employee_id, (int)$month, (int)$year, $loanEmiDeduction, $payrollId > 0 ? $payrollId : null);

        return true;
    }

    public function getPayroll($employee_id, $month, $year) {
        $query = "SELECT p.*, e.name, e.employee_code FROM payrolls p
                  JOIN employees e ON p.employee_id = e.id
                  WHERE p.employee_id = ? AND p.month = ? AND p.year = ?";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([$employee_id, $month, $year]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getPayrollByMonth($month, $year, $branch = '', $department = '', $designation = '') {
        $query = "SELECT p.*, e.name, e.employee_code FROM payrolls p
                  JOIN employees e ON p.employee_id = e.id
                  WHERE p.month = ? AND p.year = ?";
        $params = [$month, $year];

        if ($branch !== '') {
            $query .= " AND e.branch = ?";
            $params[] = $branch;
        }

        if ($department !== '') {
            $query .= " AND e.department = ?";
            $params[] = $department;
        }

        if ($designation !== '') {
            $query .= " AND e.designation = ?";
            $params[] = $designation;
        }

        $query .= " ORDER BY e.name";

        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function processBulkPayroll($month, $year, $processedBy, $branch = '', $department = '', $designation = '') {
        $employeeQuery = "SELECT id, name, employee_code FROM employees WHERE status = 'Active'";
        $employeeParams = [];

        if ($branch !== '') {
            $employeeQuery .= " AND branch = ?";
            $employeeParams[] = $branch;
        }

        if ($department !== '') {
            $employeeQuery .= " AND department = ?";
            $employeeParams[] = $department;
        }

        if ($designation !== '') {
            $employeeQuery .= " AND designation = ?";
            $employeeParams[] = $designation;
        }

        $employeeQuery .= " ORDER BY name";

        $employeeStmt = $this->db->prepare($employeeQuery);
        $employeeStmt->execute($employeeParams);
        $employees = $employeeStmt->fetchAll(PDO::FETCH_ASSOC);

        $processedCount = 0;
        $skippedCount = 0;
        $errorCount = 0;
        $skippedEmployees = [];

        $this->db->beginTransaction();

        try {
            foreach ($employees as $employee) {
                try {
                    $employeeId = $employee['id'];
                    $calculation = $this->calculatePayroll($employeeId, $month, $year);

                    if (!$calculation) {
                        $skippedCount++;
                        $skippedEmployees[] = [
                            'employee_id' => (int)$employeeId,
                            'employee_code' => $employee['employee_code'],
                            'name' => $employee['name'],
                            'reason' => 'Salary structure not found'
                        ];
                        continue;
                    }

                    $payload = [
                        'gross_salary' => $calculation['gross_salary'],
                        'total_deductions' => $calculation['total_deductions'],
                        'net_salary' => $calculation['net_salary'],
                        'processed_by' => $processedBy
                    ];

                    if ($this->processPayroll($employeeId, $month, $year, $payload)) {
                        $processedCount++;
                    } else {
                        $errorCount++;
                        $skippedEmployees[] = [
                            'employee_id' => (int)$employeeId,
                            'employee_code' => $employee['employee_code'],
                            'name' => $employee['name'],
                            'reason' => 'Failed to process payroll row'
                        ];
                    }
                } catch (Throwable $e) {
                    $errorCount++;
                    $skippedEmployees[] = [
                        'employee_id' => (int)($employee['id'] ?? 0),
                        'employee_code' => $employee['employee_code'] ?? '',
                        'name' => $employee['name'] ?? '',
                        'reason' => $e->getMessage()
                    ];
                }
            }

            $this->db->commit();

            return [
                'total_employees' => count($employees),
                'processed_count' => $processedCount,
                'skipped_count' => $skippedCount,
                'error_count' => $errorCount,
                'skipped_employees' => $skippedEmployees
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}

?>
