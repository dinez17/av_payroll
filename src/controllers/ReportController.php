<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Payroll.php';

class ReportController {
    private $db;
    private $payroll;

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
        $this->payroll = new Payroll($this->db);
    }

    public function generatePayrollReport($month, $year, $branch = '', $department = '', $salaryMode = '') {
        $firstDay = sprintf('%04d-%02d-01', (int)$year, (int)$month);
        $lastDay = date('Y-m-t', strtotime($firstDay));
        $activeCondition = $this->activeDuringPeriodCondition($firstDay, $lastDay);
        $query = "SELECT 
                    p.id,
                    p.employee_id,
                    e.employee_code,
                    e.name,
                    e.branch,
                    e.salary_receiving_mode,
                    e.designation,
                    e.department,
                    ss.basic,
                    ss.da,
                    ss.hra,
                    ss.w_allowance,
                    ss.incentive,
                    ss.bonus,
                    ss.others,
                    p.gross_salary,
                    sd.pf,
                    sd.esi,
                    sd.advance,
                    sd.others as other_deductions,
                    p.total_deductions,
                    p.net_salary
                  FROM payrolls p
                  JOIN employees e ON p.employee_id = e.id
                  LEFT JOIN salary_structures ss ON e.id = ss.employee_id AND ss.effective_to IS NULL
                  LEFT JOIN salary_deductions sd ON e.id = sd.employee_id AND sd.effective_to IS NULL
                  WHERE {$activeCondition} AND p.month = ? AND p.year = ?";

        $params = [$month, $year];

        if ($branch !== '') {
            $query .= " AND e.branch = ?";
            $params[] = $branch;
        }

        if ($department !== '') {
            $query .= " AND e.department = ?";
            $params[] = $department;
        }

        if ($salaryMode !== '') {
            $query .= " AND e.salary_receiving_mode = ?";
            $params[] = $salaryMode;
        }

        $query .= "
                  ORDER BY e.name";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $employeeId = (int)($row['employee_id'] ?? 0);
            if ($employeeId <= 0) {
                continue;
            }

            $calculation = $this->payroll->calculatePayroll($employeeId, (int)$month, (int)$year);
            if (!$calculation) {
                continue;
            }

            $earned = $calculation['earned_components'] ?? [];
            $row['basic'] = $earned['basic'] ?? 0;
            $row['da'] = $earned['da'] ?? 0;
            $row['hra'] = $earned['hra'] ?? 0;
            $row['w_allowance'] = $earned['w_allowance'] ?? 0;
            $row['incentive'] = $earned['incentive'] ?? 0;
            $row['bonus'] = $earned['bonus'] ?? 0;
            $row['others'] = $earned['others'] ?? 0;

            $row['gross_salary'] = $calculation['gross_salary'] ?? $row['gross_salary'];
            $row['worked_days'] = $calculation['worked_days'] ?? 0;
            $row['pf'] = $calculation['pf_deduction'] ?? 0;
            $row['esi'] = $calculation['esi_deduction'] ?? 0;
            $row['advance'] = $calculation['advance_deduction'] ?? 0;
            $row['other_deductions'] = $calculation['other_deduction'] ?? 0;
            $row['total_deductions'] = $calculation['total_deductions'] ?? $row['total_deductions'];
            $row['net_salary'] = $calculation['net_salary'] ?? $row['net_salary'];
        }
        unset($row);

        return ['success' => true, 'data' => $rows];
    }

    public function generateSalaryStructureReport($branch = '', $department = '') {
        $query = "SELECT 
                    e.employee_code,
                    e.name,
                    e.branch,
                    e.designation,
                    e.department,
                    ss.basic,
                    ss.da,
                    ss.hra,
                    ss.w_allowance,
                    ss.incentive,
                    ss.bonus,
                    ss.others,
                    (ss.basic + ss.da + ss.hra + ss.w_allowance + ss.incentive + ss.bonus + ss.others) as total,
                    sd.pf,
                    sd.esi,
                    sd.advance,
                    sd.others as other_deductions
                  FROM employees e
                  LEFT JOIN salary_structures ss ON e.id = ss.employee_id AND ss.effective_to IS NULL
                  LEFT JOIN salary_deductions sd ON e.id = sd.employee_id AND sd.effective_to IS NULL
                  WHERE e.status = 'Active'";

        $params = [];

        if ($branch !== '') {
            $query .= " AND e.branch = ?";
            $params[] = $branch;
        }

        if ($department !== '') {
            $query .= " AND e.department = ?";
            $params[] = $department;
        }

        $query .= " ORDER BY e.name";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Normalize null values and append summary salary fields.
        foreach ($data as &$row) {
            $row['basic'] = (float)($row['basic'] ?? 0);
            $row['da'] = (float)($row['da'] ?? 0);
            $row['hra'] = (float)($row['hra'] ?? 0);
            $row['w_allowance'] = (float)($row['w_allowance'] ?? 0);
            $row['incentive'] = (float)($row['incentive'] ?? 0);
            $row['bonus'] = (float)($row['bonus'] ?? 0);
            $row['others'] = (float)($row['others'] ?? 0);
            $row['pf'] = $row['pf'] ?? 0;
            $row['esi'] = $row['esi'] ?? 0;
            $row['advance'] = $row['advance'] ?? 0;
            $row['other_deductions'] = $row['other_deductions'] ?? 0;

            $totalSalary =
                (float)$row['basic'] +
                (float)$row['da'] +
                (float)$row['hra'] +
                (float)$row['w_allowance'] +
                (float)$row['incentive'] +
                (float)$row['bonus'] +
                (float)$row['others'];

            $totalDeduction =
                (float)$row['pf'] +
                (float)$row['esi'] +
                (float)$row['advance'] +
                (float)$row['other_deductions'];

            $row['total_salary'] = round($totalSalary, 2);
            $row['total_deduction'] = round($totalDeduction, 2);
            $row['net_salary'] = round($totalSalary - $totalDeduction, 2);
        }
        unset($row);
        
        return ['success' => true, 'data' => $data];
    }

    public function generateEmployeeReport($branch = '', $department = '') {
        $query = "SELECT 
                    e.*,
                    eb.pf_eligible,
                    eb.esi_eligible,
                    eb.uan_no,
                    eb.esi_no,
                    ebd.bank_name,
                                        ebd.account_number,
                                        ebd.ifsc_code
                  FROM employees e
                  LEFT JOIN employee_benefits eb ON e.id = eb.employee_id
                  LEFT JOIN employee_bank_details ebd ON e.id = ebd.employee_id
                  WHERE e.status = 'Active'";

        $params = [];

        if ($branch !== '') {
            $query .= " AND e.branch = ?";
            $params[] = $branch;
        }

        if ($department !== '') {
            $query .= " AND e.department = ?";
            $params[] = $department;
        }

        $query .= " ORDER BY e.name";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        return ['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    }

    public function generateMonthlyPayrollSummary($month, $year, $branch = '') {
        $firstDay = sprintf('%04d-%02d-01', (int)$year, (int)$month);
        $lastDay = date('Y-m-t', strtotime($firstDay));
        $activeCondition = $this->activeDuringPeriodCondition($firstDay, $lastDay);
        $query = "SELECT 
                    COUNT(*) as total_employees,
                    SUM(p.gross_salary) as total_gross,
                    SUM(p.total_deductions) as total_deductions,
                    SUM(p.net_salary) as total_net
                  FROM payrolls p
                  INNER JOIN employees e ON e.id = p.employee_id
                  WHERE {$activeCondition} AND p.month = ? AND p.year = ?";
        $params = [$month, $year];
        if ($branch !== '') {
            $query .= " AND e.branch = ?";
            $params[] = $branch;
        }

        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        return ['success' => true, 'data' => $stmt->fetch(PDO::FETCH_ASSOC)];
    }

    public function getDashboardAnalytics($month, $year, $branch = '') {
        $month = (int)$month;
        $year = (int)$year;

        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
            return ['success' => false, 'message' => 'Invalid month/year'];
        }

        $trend = $this->getPayrollTrendSeries($month, $year, 6, $branch);
        $absentRate = $this->getMonthlyAbsentRate($month, $year, $branch);
        $costByDepartment = $this->getDepartmentCostBreakdown($month, $year, $branch);

        return [
            'success' => true,
            'data' => [
                'payroll_trend' => $trend,
                'absent_rate' => $absentRate,
                'cost_by_department' => $costByDepartment
            ]
        ];
    }

    private function getPayrollTrendSeries($month, $year, $points = 6, $branch = '') {
        $series = [];
        $cursorMonth = $month;
        $cursorYear = $year;

        for ($i = 0; $i < $points; $i++) {
            $series[] = ['month' => $cursorMonth, 'year' => $cursorYear];
            $cursorMonth--;
            if ($cursorMonth < 1) {
                $cursorMonth = 12;
                $cursorYear--;
            }
        }

        $series = array_reverse($series);

        $query = "SELECT COALESCE(SUM(p.net_salary), 0) AS total_net
                  FROM payrolls p
                  INNER JOIN employees e ON e.id = p.employee_id
                  WHERE e.status = 'Active' AND p.month = ? AND p.year = ?";
        if ($branch !== '') {
            $query .= " AND e.branch = ?";
        }
        $stmt = $this->db->prepare($query);

        $rows = [];
        foreach ($series as $period) {
            $params = [(int)$period['month'], (int)$period['year']];
            if ($branch !== '') {
                $params[] = $branch;
            }
            $stmt->execute($params);
            $totalNet = (float)($stmt->fetch(PDO::FETCH_ASSOC)['total_net'] ?? 0);

            $rows[] = [
                'month' => (int)$period['month'],
                'year' => (int)$period['year'],
                'label' => date('M y', strtotime(sprintf('%04d-%02d-01', $period['year'], $period['month']))),
                'total_net' => round($totalNet, 2)
            ];
        }

        $currentValue = (float)($rows[count($rows) - 1]['total_net'] ?? 0);
        $previousValue = (float)($rows[count($rows) - 2]['total_net'] ?? 0);
        $mom = 0.0;
        if ($previousValue > 0) {
            $mom = (($currentValue - $previousValue) / $previousValue) * 100;
        }

        return [
            'series' => $rows,
            'current_total' => round($currentValue, 2),
            'previous_total' => round($previousValue, 2),
            'mom_change_percent' => round($mom, 2)
        ];
    }

    private function getMonthlyAbsentRate($month, $year, $branch = '') {
        $firstDay = sprintf('%04d-%02d-01', $year, $month);
        $lastDay = date('Y-m-t', strtotime($firstDay));
        $activeCondition = $this->activeDuringPeriodCondition($firstDay, $lastDay);

        $query = "SELECT
                    SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) AS absent_count,
                    SUM(CASE WHEN status IN ('Present', 'Absent', 'Half Day', 'Leave') THEN 1 ELSE 0 END) AS total_marked
                  FROM attendance_records ar
                  INNER JOIN employees e ON e.id = ar.employee_id
                  WHERE {$activeCondition} AND ar.attendance_date BETWEEN ? AND ?";
        $params = [$firstDay, $lastDay];
        if ($branch !== '') {
            $query .= " AND e.branch = ?";
            $params[] = $branch;
        }
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $absentCount = (int)($row['absent_count'] ?? 0);
        $totalMarked = (int)($row['total_marked'] ?? 0);
        $rate = $totalMarked > 0 ? ($absentCount / $totalMarked) * 100 : 0;

        return [
            'absent_count' => $absentCount,
            'total_marked' => $totalMarked,
            'rate_percent' => round($rate, 2)
        ];
    }

    private function getDepartmentCostBreakdown($month, $year, $branch = '') {
        $firstDay = sprintf('%04d-%02d-01', (int)$year, (int)$month);
        $lastDay = date('Y-m-t', strtotime($firstDay));
        $activeCondition = $this->activeDuringPeriodCondition($firstDay, $lastDay);
        $query = "SELECT
                    COALESCE(e.department, 'Unassigned') AS department,
                    ROUND(COALESCE(SUM(p.net_salary), 0), 2) AS total_net
                  FROM payrolls p
                  INNER JOIN employees e ON e.id = p.employee_id
                  WHERE {$activeCondition} AND p.month = ? AND p.year = ?";
        $params = [(int)$month, (int)$year];
        if ($branch !== '') {
            $query .= " AND e.branch = ?";
            $params[] = $branch;
        }
        $query .= " GROUP BY COALESCE(e.department, 'Unassigned')
                  ORDER BY total_net DESC";

        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $total = 0.0;
        foreach ($rows as $row) {
            $total += (float)($row['total_net'] ?? 0);
        }

        $result = [];
        foreach ($rows as $row) {
            $value = (float)($row['total_net'] ?? 0);
            $result[] = [
                'department' => (string)($row['department'] ?? 'Unassigned'),
                'total_net' => round($value, 2),
                'share_percent' => $total > 0 ? round(($value / $total) * 100, 2) : 0
            ];
        }

        return [
            'total_net' => round($total, 2),
            'items' => $result
        ];
    }

    public function generateESIPFReport($month = '', $year = '', $branch = '', $department = '', $designation = '', $salaryMode = '', $type = '') {
        $activeCondition = "e.status = 'Active'";
        if ($month !== '' && $year !== '') {
            $firstDay = sprintf('%04d-%02d-01', (int)$year, (int)$month);
            $lastDay = date('Y-m-t', strtotime($firstDay));
            $activeCondition = $this->activeDuringPeriodCondition($firstDay, $lastDay);
        }
        $query = "SELECT 
                    e.id,
                    e.employee_code,
                    e.name,
                    e.branch,
                    e.department,
                    e.designation,
                    e.salary_receiving_mode,
                    eb.pf_eligible,
                    eb.esi_eligible,
                    eb.uan_no,
                    eb.esi_no
                  FROM employees e
                  LEFT JOIN employee_benefits eb ON e.id = eb.employee_id
                  WHERE {$activeCondition}";

        $params = [];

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

        if ($salaryMode !== '') {
            $query .= " AND e.salary_receiving_mode = ?";
            $params[] = $salaryMode;
        }

        $query .= " ORDER BY e.employee_code ASC";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Process each employee with payroll slip data
        $data = [];
        foreach ($employees as $emp) {
            $employeeId = (int)($emp['id'] ?? 0);
            if ($employeeId <= 0) {
                continue;
            }

            // Get PF/ESI - Calculate from payroll rules for specific month/year
            $pfAmount = 0;
            $esiAmount = 0;

            if ($month !== '' && $year !== '') {
                // For specific month/year, calculate based on payroll rules (as it would appear in payslip)
                $calculation = $this->payroll->calculatePayroll($employeeId, (int)$month, (int)$year);
                if ($calculation) {
                    $pfAmount = (float)($calculation['pf_deduction'] ?? 0);
                    $esiAmount = (float)($calculation['esi_deduction'] ?? 0);
                }
            } else {
                // If no specific month/year, get latest salary deductions
                $dedQuery = "SELECT pf, esi FROM salary_deductions 
                             WHERE employee_id = ? AND effective_to IS NULL LIMIT 1";
                $dedStmt = $this->db->prepare($dedQuery);
                $dedStmt->execute([$employeeId]);
                $ded = $dedStmt->fetch(PDO::FETCH_ASSOC);
                if ($ded) {
                    $pfAmount = (float)($ded['pf'] ?? 0);
                    $esiAmount = (float)($ded['esi'] ?? 0);
                }
            }

            // Apply type filter - only include relevant deductions
            if ($type === 'pf') {
                // PF Only: skip if no PF amount
                if ($pfAmount <= 0) {
                    continue;
                }
            } elseif ($type === 'esi') {
                // ESI Only: skip if no ESI amount
                if ($esiAmount <= 0) {
                    continue;
                }
            }
            // If type is empty or 'both', include all employees

            $data[] = [
                'employee_code' => $emp['employee_code'],
                'name' => $emp['name'],
                'branch' => $emp['branch'] ?? '',
                'department' => $emp['department'] ?? '',
                'designation' => $emp['designation'] ?? '',
                'salary_receiving_mode' => $emp['salary_receiving_mode'] ?? 'Bank',
                'pf_eligible' => $emp['pf_eligible'] ?? 'N',
                'esi_eligible' => $emp['esi_eligible'] ?? 'N',
                'uan_no' => $emp['uan_no'] ?? '',
                'esi_no' => $emp['esi_no'] ?? '',
                'pf_amount' => round($pfAmount, 2),
                'esi_amount' => round($esiAmount, 2),
                'total_deduction' => round($pfAmount + $esiAmount, 2)
            ];
        }

        return ['success' => true, 'data' => $data];
    }

    public function generateLoanReport($branch = '', $department = '', $salaryMode = '', $status = '', $month = '', $year = '') {
        try {
            $periodMonth = ($month !== '') ? (int)$month : (int)date('n');
            $periodYear = ($year !== '') ? (int)$year : (int)date('Y');
            $firstDay = sprintf('%04d-%02d-01', $periodYear, $periodMonth);
            $lastDay = date('Y-m-t', strtotime($firstDay));
            $activeCondition = $this->activeDuringPeriodCondition($firstDay, $lastDay);
            $query = "SELECT
                        l.id AS loan_id,
                        l.loan_name,
                        l.principal_amount,
                        l.emi_amount,
                        l.start_month,
                        l.start_year,
                        l.status AS loan_status,
                        e.id AS employee_id,
                        e.employee_code,
                        e.name,
                        e.branch,
                        e.department,
                        e.designation,
                        e.salary_receiving_mode,
                        COALESCE((
                            SELECT SUM(COALESCE(ll2.deducted_amount, 0))
                            FROM employee_loan_ledger ll2
                            WHERE ll2.loan_id = l.id AND ll2.deduction_status = 'Deducted'
                        ), 0) AS total_deducted,
                        (
                            SELECT ll3.override_emi
                            FROM employee_loan_ledger ll3
                            WHERE ll3.loan_id = l.id AND ll3.month = ? AND ll3.year = ?
                            LIMIT 1
                        ) AS selected_override_emi,
                        (
                            SELECT ll4.skip_deduction
                            FROM employee_loan_ledger ll4
                            WHERE ll4.loan_id = l.id AND ll4.month = ? AND ll4.year = ?
                            LIMIT 1
                        ) AS selected_skip_deduction,
                        (
                            SELECT ll5.deducted_amount
                            FROM employee_loan_ledger ll5
                            WHERE ll5.loan_id = l.id AND ll5.month = ? AND ll5.year = ?
                            LIMIT 1
                        ) AS selected_month_deducted
                      FROM employee_loans l
                      INNER JOIN employees e ON e.id = l.employee_id
                      WHERE {$activeCondition}";

            $params = [$periodMonth, $periodYear, $periodMonth, $periodYear, $periodMonth, $periodYear];

            if ($branch !== '') {
                $query .= " AND e.branch = ?";
                $params[] = $branch;
            }

            if ($department !== '') {
                $query .= " AND e.department = ?";
                $params[] = $department;
            }

            if ($salaryMode !== '') {
                $query .= " AND e.salary_receiving_mode = ?";
                $params[] = $salaryMode;
            }

            if ($status !== '') {
                $query .= " AND l.status = ?";
                $params[] = $status;
            }

            $query .= " ORDER BY e.employee_code ASC, l.id DESC";

            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $result = [];
            foreach ($rows as $row) {
                $principal = (float)($row['principal_amount'] ?? 0);
                $emi = (float)($row['emi_amount'] ?? 0);
                $totalDeducted = (float)($row['total_deducted'] ?? 0);
                $skip = ((int)($row['selected_skip_deduction'] ?? 0) === 1);
                $override = $row['selected_override_emi'] !== null ? (float)$row['selected_override_emi'] : null;
                $effectiveEmi = $skip ? 0 : ($override !== null ? $override : $emi);
                $selectedMonthDeducted = (float)($row['selected_month_deducted'] ?? 0);
                $outstandingBeforeSelectedMonth = max(0, $principal - max(0, $totalDeducted - $selectedMonthDeducted));
                $effectiveEmi = min($effectiveEmi, $outstandingBeforeSelectedMonth);
                $outstanding = max(0, $principal - $totalDeducted);

                $result[] = [
                    'loan_id' => (int)($row['loan_id'] ?? 0),
                    'employee_id' => (int)($row['employee_id'] ?? 0),
                    'employee_code' => $row['employee_code'] ?? '',
                    'name' => $row['name'] ?? '',
                    'branch' => $row['branch'] ?? '',
                    'department' => $row['department'] ?? '',
                    'designation' => $row['designation'] ?? '',
                    'salary_receiving_mode' => $row['salary_receiving_mode'] ?? 'Bank',
                    'loan_name' => $row['loan_name'] ?? 'Employee Loan',
                    'loan_status' => $row['loan_status'] ?? 'Active',
                    'principal_amount' => round($principal, 2),
                    'emi_amount' => round($emi, 2),
                    'effective_emi' => round($effectiveEmi, 2),
                    'selected_month_deducted' => round($selectedMonthDeducted, 2),
                    'total_deducted' => round($totalDeducted, 2),
                    'outstanding_amount' => round($outstanding, 2),
                    'start_month' => (int)($row['start_month'] ?? 0),
                    'start_year' => (int)($row['start_year'] ?? 0),
                    'is_skipped_for_selected_month' => $skip ? 'Y' : 'N'
                ];
            }

            return ['success' => true, 'data' => $result];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function generateBankSalaryReport($month, $year, $branch = '', $department = '', $designation = '', $salaryMode = '') {
        try {
            $month = (int)$month;
            $year = (int)$year;

            if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
                return ['success' => false, 'message' => 'Invalid month/year'];
            }

            $firstDay = sprintf('%04d-%02d-01', $year, $month);
            $lastDay = date('Y-m-t', strtotime($firstDay));
            $activeCondition = $this->activeDuringPeriodCondition($firstDay, $lastDay);

            $query = "SELECT
                        e.employee_code,
                        e.name,
                        COALESCE(ebd.account_number, '') AS account_number,
                        COALESCE(ebd.ifsc_code, '') AS ifsc_code,
                        ROUND(COALESCE(p.net_salary, 0), 0) AS net_salary,
                        e.branch,
                        e.department,
                        e.designation,
                        e.salary_receiving_mode
                      FROM payrolls p
                      INNER JOIN employees e ON e.id = p.employee_id
                      LEFT JOIN employee_bank_details ebd ON ebd.id = (
                          SELECT ebd2.id
                          FROM employee_bank_details ebd2
                          WHERE ebd2.employee_id = e.id
                          ORDER BY ebd2.id DESC
                          LIMIT 1
                      )
                      WHERE {$activeCondition} AND p.month = ? AND p.year = ?";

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

            if ($salaryMode !== '') {
                $query .= " AND e.salary_receiving_mode = ?";
                $params[] = $salaryMode;
            }

            $query .= " ORDER BY e.employee_code ASC";

            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $result = array_map(function ($row) {
                return [
                    'employee_code' => $row['employee_code'] ?? '',
                    'name' => $row['name'] ?? '',
                    'account_number' => $row['account_number'] ?? '',
                    'ifsc_code' => $row['ifsc_code'] ?? '',
                    'net_salary' => round((float)($row['net_salary'] ?? 0), 0),
                    'branch' => $row['branch'] ?? '',
                    'department' => $row['department'] ?? '',
                    'designation' => $row['designation'] ?? '',
                    'salary_receiving_mode' => $row['salary_receiving_mode'] ?? 'Bank'
                ];
            }, $rows);

            return ['success' => true, 'data' => $result];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    private function activeDuringPeriodCondition($firstDay, $lastDay) {
        $firstDay = $this->db->quote(date('Y-m-d', strtotime((string)$firstDay)));
        $lastDay = $this->db->quote(date('Y-m-d', strtotime((string)$lastDay)));
        return "(e.doj <= {$lastDay} AND (e.left_date IS NULL OR e.left_date >= {$firstDay} OR (e.rejoin_date IS NOT NULL AND e.rejoin_date <= {$lastDay})))";
    }
}

?>

