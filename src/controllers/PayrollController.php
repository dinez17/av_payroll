<?php

require_once __DIR__ . '/../models/Payroll.php';
require_once __DIR__ . '/../config/database.php';

class PayrollController {
    private $payroll;
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
        $this->payroll = new Payroll($this->db);
    }

    public function setSalaryStructure($employee_id, $data) {
        if ($this->payroll->setSalaryStructure($employee_id, $data)) {
            return ['success' => true, 'message' => 'Salary structure set successfully'];
        }
        return ['success' => false, 'message' => 'Failed to set salary structure'];
    }

    public function setSalaryDeductions($employee_id, $data) {
        if ($this->payroll->setSalaryDeductions($employee_id, $data)) {
            return ['success' => true, 'message' => 'Salary deductions set successfully'];
        }
        return ['success' => false, 'message' => 'Failed to set salary deductions'];
    }

    public function updateVariablePayComponents($items) {
        if (!is_array($items) || count($items) === 0) {
            return ['success' => false, 'message' => 'No employees selected'];
        }

        $updated = 0;
        $failed = 0;
        $errors = [];

        foreach ($items as $item) {
            $employeeId = (int)($item['employee_id'] ?? 0);
            if ($employeeId <= 0) {
                $failed++;
                $errors[] = 'Invalid employee selected';
                continue;
            }

            try {
                $saved = $this->payroll->updateVariablePayComponents($employeeId, [
                    'incentive' => $item['incentive'] ?? 0,
                    'bonus' => $item['bonus'] ?? 0,
                    'salary_others' => $item['salary_others'] ?? 0,
                    'advance' => $item['advance'] ?? 0,
                    'deduction_others' => $item['deduction_others'] ?? 0
                ]);

                if ($saved) {
                    $updated++;
                } else {
                    $failed++;
                    $errors[] = "Employee {$employeeId}: update failed";
                }
            } catch (Throwable $e) {
                $failed++;
                $errors[] = "Employee {$employeeId}: " . $e->getMessage();
            }
        }

        return [
            'success' => $updated > 0,
            'message' => $updated > 0 ? 'Variable pay updated successfully' : 'No records were updated',
            'data' => [
                'updated' => $updated,
                'failed' => $failed,
                'errors' => array_slice($errors, 0, 10)
            ]
        ];
    }

    public function getVariablePayRows($branch = '', $department = '', $designation = '') {
        return [
            'success' => true,
            'data' => $this->payroll->getVariablePayRows($branch, $department, $designation)
        ];
    }

    public function calculatePayroll($employee_id, $month, $year) {
        $calculation = $this->payroll->calculatePayroll($employee_id, $month, $year);
        if ($calculation) {
            return ['success' => true, 'data' => $calculation];
        }
        return ['success' => false, 'message' => 'Failed to calculate payroll'];
    }

    public function processPayroll($employee_id, $month, $year, $data) {
        if ($this->payroll->processPayroll($employee_id, $month, $year, $data)) {
            return ['success' => true, 'message' => 'Payroll processed successfully'];
        }
        return ['success' => false, 'message' => 'Failed to process payroll'];
    }

    public function getPayroll($employee_id, $month, $year) {
        $payroll = $this->payroll->getPayroll($employee_id, $month, $year);
        if ($payroll) {
            return ['success' => true, 'data' => $payroll];
        }
        return ['success' => false, 'message' => 'Payroll not found'];
    }

    public function getPayrollByMonth($month, $year, $branch = '', $department = '', $designation = '') {
        $payrolls = $this->payroll->getPayrollByMonth($month, $year, $branch, $department, $designation);
        return ['success' => true, 'data' => $payrolls];
    }

    public function processMonthlyPayroll($month, $year, $processed_by, $branch = '', $department = '', $designation = '') {
        if (empty($month) || empty($year)) {
            return ['success' => false, 'message' => 'Month and year are required'];
        }

        if (!is_numeric($month) || (int)$month < 1 || (int)$month > 12) {
            return ['success' => false, 'message' => 'Invalid month'];
        }

        if (!is_numeric($year) || (int)$year < 2000 || (int)$year > 2100) {
            return ['success' => false, 'message' => 'Invalid year'];
        }

        $summary = $this->payroll->processBulkPayroll(
            (int)$month,
            (int)$year,
            $processed_by ?: 'System',
            $branch,
            $department,
            $designation
        );

        return [
            'success' => true,
            'message' => 'Bulk payroll processed successfully',
            'data' => $summary
        ];
    }
}

?>
