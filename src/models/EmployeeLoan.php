<?php

class EmployeeLoan {
    private $db;

    public function __construct($database) {
        $this->db = $database;
        $this->ensureLoanTables();
    }

    private function ensureLoanTables() {
        try {
            $loanTableSql = "CREATE TABLE IF NOT EXISTS employee_loans (
            id INT PRIMARY KEY AUTO_INCREMENT,
            employee_id INT NOT NULL,
            loan_name VARCHAR(120) NOT NULL DEFAULT 'Employee Loan',
            principal_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            emi_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
            start_month TINYINT NOT NULL,
            start_year SMALLINT NOT NULL,
            status ENUM('Active','Closed') NOT NULL DEFAULT 'Active',
            closed_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_employee_loan (employee_id, status),
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
        )";

        $ledgerTableSql = "CREATE TABLE IF NOT EXISTS employee_loan_ledger (
            id INT PRIMARY KEY AUTO_INCREMENT,
            loan_id INT NOT NULL,
            employee_id INT NOT NULL,
            month TINYINT NOT NULL,
            year SMALLINT NOT NULL,
            scheduled_emi DECIMAL(10,2) NOT NULL DEFAULT 0,
            override_emi DECIMAL(10,2) NULL,
            skip_deduction TINYINT(1) NOT NULL DEFAULT 0,
            deducted_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
            deduction_status ENUM('Pending','Deducted','Skipped') NOT NULL DEFAULT 'Pending',
            remarks VARCHAR(255) NULL,
            payroll_id INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_loan_period (loan_id, month, year),
            INDEX idx_employee_period (employee_id, year, month),
            FOREIGN KEY (loan_id) REFERENCES employee_loans(id) ON DELETE CASCADE,
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
        )";

            $this->db->exec($loanTableSql);
            $this->db->exec($ledgerTableSql);
        } catch (Throwable $e) {
            // Keep core payroll/employee flows working even if loan table migration is unavailable.
        }
    }

    private function closeLoanIfFullySettled($loanId) {
        $loanId = (int)$loanId;
        if ($loanId <= 0) {
            return;
        }

        $query = "SELECT
                    l.id,
                    l.status,
                    l.principal_amount,
                    COALESCE(SUM(CASE WHEN ll.deduction_status = 'Deducted' THEN ll.deducted_amount ELSE 0 END), 0) AS total_deducted
                  FROM employee_loans l
                  LEFT JOIN employee_loan_ledger ll ON ll.loan_id = l.id
                  WHERE l.id = ?
                  GROUP BY l.id, l.status, l.principal_amount";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$loanId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return;
        }

        $status = (string)($row['status'] ?? '');
        $principal = (float)($row['principal_amount'] ?? 0);
        $totalDeducted = (float)($row['total_deducted'] ?? 0);
        $outstanding = round($principal - $totalDeducted, 2);

        if ($status === 'Active' && $outstanding <= 0) {
            $update = "UPDATE employee_loans
                       SET status = 'Closed', closed_at = NOW()
                       WHERE id = ? AND status = 'Active'";
            $updateStmt = $this->db->prepare($update);
            $updateStmt->execute([$loanId]);
        }
    }

    private function getOutstandingBalance($loanId, $excludeMonth = null, $excludeYear = null) {
        $loanId = (int)$loanId;
        if ($loanId <= 0) {
            return 0.0;
        }

        $query = "SELECT
                    l.principal_amount,
                    COALESCE(SUM(CASE WHEN ll.deduction_status = 'Deducted' THEN ll.deducted_amount ELSE 0 END), 0) AS total_deducted
                  FROM employee_loans l
                  LEFT JOIN employee_loan_ledger ll ON ll.loan_id = l.id";

        $params = [];
        $query .= " AND (? IS NULL OR ? IS NULL OR NOT (ll.month = ? AND ll.year = ?))";
        $params[] = $excludeMonth !== null ? (int)$excludeMonth : null;
        $params[] = $excludeYear !== null ? (int)$excludeYear : null;
        $params[] = $excludeMonth !== null ? (int)$excludeMonth : null;
        $params[] = $excludeYear !== null ? (int)$excludeYear : null;

        $query .= " WHERE l.id = ? GROUP BY l.id, l.principal_amount";
        $params[] = $loanId;

        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return 0.0;
        }

        $principal = (float)($row['principal_amount'] ?? 0);
        $totalDeducted = (float)($row['total_deducted'] ?? 0);
        return max(0.0, round($principal - $totalDeducted, 2));
    }

    public function getActiveLoan($employeeId) {
        $activeLoans = $this->getActiveLoans($employeeId);
        return $activeLoans[0] ?? null;
    }

    public function getActiveLoans($employeeId) {
        $query = "SELECT *
                  FROM employee_loans
                  WHERE employee_id = ? AND status = 'Active'
                  ORDER BY id DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute([(int)$employeeId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getLoanById($employeeId, $loanId) {
        $query = "SELECT * FROM employee_loans WHERE employee_id = ? AND id = ? LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([(int)$employeeId, (int)$loanId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getLoans($employeeId, $status = '') {
        $employeeId = (int)$employeeId;
        $query = "SELECT
                    l.*,
                    COALESCE((
                        SELECT SUM(COALESCE(ll.deducted_amount, 0))
                        FROM employee_loan_ledger ll
                        WHERE ll.loan_id = l.id AND ll.deduction_status = 'Deducted'
                    ), 0) AS total_deducted,
                    GREATEST(0, l.principal_amount - COALESCE((
                        SELECT SUM(COALESCE(ll2.deducted_amount, 0))
                        FROM employee_loan_ledger ll2
                        WHERE ll2.loan_id = l.id AND ll2.deduction_status = 'Deducted'
                    ), 0)) AS outstanding_amount
                  FROM employee_loans l
                  WHERE l.employee_id = ?";

        $params = [$employeeId];
        if ($status !== '') {
            $query .= " AND l.status = ?";
            $params[] = $status;
        }

        $query .= " ORDER BY CASE WHEN l.status = 'Active' THEN 0 ELSE 1 END, l.id DESC";

        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function setLoan($employeeId, array $data) {
        $employeeId = (int)$employeeId;
        if ($employeeId <= 0) {
            return ['success' => false, 'message' => 'Invalid employee'];
        }

        $loanName = trim((string)($data['loan_name'] ?? 'Employee Loan'));
        $principal = (float)($data['principal_amount'] ?? 0);
        $emi = (float)($data['emi_amount'] ?? 0);
        $startMonth = (int)($data['start_month'] ?? date('n'));
        $startYear = (int)($data['start_year'] ?? date('Y'));

        if ($principal <= 0 || $emi <= 0) {
            return ['success' => false, 'message' => 'Principal amount and EMI amount must be greater than 0'];
        }

        if ($startMonth < 1 || $startMonth > 12 || $startYear < 2000 || $startYear > 2100) {
            return ['success' => false, 'message' => 'Invalid loan start period'];
        }

        $loanId = (int)($data['loan_id'] ?? 0);
        if ($loanId > 0) {
            $existingLoan = $this->getLoanById($employeeId, $loanId);
            if (!$existingLoan) {
                return ['success' => false, 'message' => 'Loan not found'];
            }

            if (($existingLoan['status'] ?? '') === 'Closed') {
                return ['success' => false, 'message' => 'Cannot update a closed loan'];
            }

            $update = "UPDATE employee_loans
                       SET loan_name = ?, principal_amount = ?, emi_amount = ?, start_month = ?, start_year = ?, status = 'Active', closed_at = NULL
                       WHERE id = ?";
            $stmt = $this->db->prepare($update);
            $ok = $stmt->execute([$loanName, $principal, $emi, $startMonth, $startYear, $loanId]);
            if (!$ok) {
                return ['success' => false, 'message' => 'Failed to update loan'];
            }

            $this->closeLoanIfFullySettled($loanId);

            return ['success' => true, 'message' => 'Loan updated successfully', 'loan_id' => $loanId];
        }

        $insert = "INSERT INTO employee_loans (employee_id, loan_name, principal_amount, emi_amount, start_month, start_year, status)
                   VALUES (?, ?, ?, ?, ?, ?, 'Active')";
        $stmt = $this->db->prepare($insert);
        $ok = $stmt->execute([$employeeId, $loanName, $principal, $emi, $startMonth, $startYear]);

        if (!$ok) {
            return ['success' => false, 'message' => 'Failed to create loan'];
        }

        $newLoanId = (int)$this->db->lastInsertId();
        $this->closeLoanIfFullySettled($newLoanId);

        return ['success' => true, 'message' => 'Loan created successfully', 'loan_id' => $newLoanId];
    }

    public function closeLoan($employeeId, $loanId = null) {
        $loan = null;
        $loanId = (int)($loanId ?? 0);
        if ($loanId > 0) {
            $loan = $this->getLoanById($employeeId, $loanId);
            if (!$loan || ($loan['status'] ?? '') !== 'Active') {
                return ['success' => false, 'message' => 'Active loan not found'];
            }
        } else {
            $loan = $this->getActiveLoan($employeeId);
        }

        if (!$loan) {
            return ['success' => false, 'message' => 'No active loan found'];
        }

        $update = "UPDATE employee_loans SET status = 'Closed', closed_at = NOW() WHERE id = ?";
        $stmt = $this->db->prepare($update);
        $ok = $stmt->execute([(int)$loan['id']]);

        if (!$ok) {
            return ['success' => false, 'message' => 'Failed to close loan'];
        }

        return ['success' => true, 'message' => 'Loan closed successfully'];
    }

    public function setLoanAdjustment($employeeId, array $data) {
        $employeeId = (int)$employeeId;
        $loanId = (int)($data['loan_id'] ?? 0);
        $loan = $loanId > 0 ? $this->getLoanById($employeeId, $loanId) : $this->getActiveLoan($employeeId);
        if (!$loan) {
            return ['success' => false, 'message' => 'No active loan found'];
        }
        if (($loan['status'] ?? '') !== 'Active') {
            return ['success' => false, 'message' => 'Adjustments can be set only for active loans'];
        }

        $month = (int)($data['month'] ?? 0);
        $year = (int)($data['year'] ?? 0);
        $overrideEmi = isset($data['override_emi']) && $data['override_emi'] !== '' ? (float)$data['override_emi'] : null;
        $skip = !empty($data['skip_deduction']) ? 1 : 0;
        $remarks = trim((string)($data['remarks'] ?? ''));

        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
            return ['success' => false, 'message' => 'Invalid adjustment month/year'];
        }

        if ($overrideEmi !== null && $overrideEmi < 0) {
            return ['success' => false, 'message' => 'Override EMI cannot be negative'];
        }

        $scheduledEmi = (float)($loan['emi_amount'] ?? 0);
        $effectiveDeduction = $skip ? 0 : ($overrideEmi !== null ? $overrideEmi : $scheduledEmi);
        $outstandingBefore = $this->getOutstandingBalance((int)$loan['id'], $month, $year);
        $effectiveDeduction = min($effectiveDeduction, $outstandingBefore);

        $existingQuery = "SELECT id, deduction_status FROM employee_loan_ledger WHERE loan_id = ? AND month = ? AND year = ? LIMIT 1";
        $existingStmt = $this->db->prepare($existingQuery);
        $existingStmt->execute([(int)$loan['id'], $month, $year]);
        $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $status = (string)($existing['deduction_status'] ?? 'Pending');
            $updateStatus = $status === 'Deducted' ? 'Deducted' : ($skip ? 'Skipped' : 'Pending');
            $deductedAmount = $status === 'Deducted' ? $effectiveDeduction : 0;

            $update = "UPDATE employee_loan_ledger
                       SET scheduled_emi = ?, override_emi = ?, skip_deduction = ?, deducted_amount = ?, deduction_status = ?, remarks = ?
                       WHERE id = ?";
            $stmt = $this->db->prepare($update);
            $ok = $stmt->execute([
                $scheduledEmi,
                $overrideEmi,
                $skip,
                $deductedAmount,
                $updateStatus,
                $remarks !== '' ? $remarks : null,
                (int)$existing['id']
            ]);

            if ($ok) {
                $this->closeLoanIfFullySettled((int)$loan['id']);
            }

            return $ok
                ? ['success' => true, 'message' => 'Loan adjustment updated']
                : ['success' => false, 'message' => 'Failed to update loan adjustment'];
        }

        $status = $skip ? 'Skipped' : 'Pending';
        $insert = "INSERT INTO employee_loan_ledger
                  (loan_id, employee_id, month, year, scheduled_emi, override_emi, skip_deduction, deducted_amount, deduction_status, remarks)
                  VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?)";
        $stmt = $this->db->prepare($insert);
        $ok = $stmt->execute([
            (int)$loan['id'],
            $employeeId,
            $month,
            $year,
            $scheduledEmi,
            $overrideEmi,
            $skip,
            $status,
            $remarks !== '' ? $remarks : null
        ]);

        if ($ok) {
            $this->closeLoanIfFullySettled((int)$loan['id']);
        }

        return $ok
            ? ['success' => true, 'message' => 'Loan adjustment saved']
            : ['success' => false, 'message' => 'Failed to save loan adjustment'];
    }

    public function getLoanLedger($employeeId, $limit = 24, $loanId = null) {
        $employeeId = (int)$employeeId;
        $loanId = (int)($loanId ?? 0);
        $query = "SELECT l.id AS loan_id,
                         l.loan_name,
                         l.principal_amount,
                         l.emi_amount,
                         l.start_month,
                         l.start_year,
                         l.status AS loan_status,
                         ll.month,
                         ll.year,
                         ll.scheduled_emi,
                         ll.override_emi,
                         ll.skip_deduction,
                         ll.deducted_amount,
                         ll.deduction_status,
                         ll.remarks,
                         ll.updated_at
                  FROM employee_loans l
                  LEFT JOIN employee_loan_ledger ll ON ll.loan_id = l.id
                  WHERE l.employee_id = ?";

        if ($loanId > 0) {
            $query .= " AND l.id = ?";
        }

        $query .= " ORDER BY l.id DESC, ll.year DESC, ll.month DESC, ll.id DESC
                    LIMIT ?";

        $stmt = $this->db->prepare($query);
        $stmt->bindValue(1, $employeeId, PDO::PARAM_INT);
        if ($loanId > 0) {
            $stmt->bindValue(2, $loanId, PDO::PARAM_INT);
            $stmt->bindValue(3, (int)$limit, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(2, (int)$limit, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getLoanDeductionForMonth($employeeId, $month, $year) {
        $employeeId = (int)$employeeId;
        $month = (int)$month;
        $year = (int)$year;

        $activeLoans = $this->getActiveLoans($employeeId);
        if (empty($activeLoans)) {
            return [
                'loan_emi_deduction' => 0,
                'has_loan' => false,
                'loan_id' => null,
                'scheduled_emi' => 0,
                'effective_emi' => 0,
                'is_skipped' => false,
                'loan_details' => []
            ];
        }

        $target = ($year * 100) + $month;

        $totalScheduled = 0.0;
        $totalEffective = 0.0;
        $loanDetails = [];
        $hasApplicableLoan = false;

        $ledgerQuery = "SELECT * FROM employee_loan_ledger WHERE loan_id = ? AND month = ? AND year = ? LIMIT 1";
        $ledgerStmt = $this->db->prepare($ledgerQuery);
        $insert = "INSERT INTO employee_loan_ledger
                  (loan_id, employee_id, month, year, scheduled_emi, override_emi, skip_deduction, deducted_amount, deduction_status)
                  VALUES (?, ?, ?, ?, ?, NULL, 0, 0, 'Pending')";
        $insertStmt = $this->db->prepare($insert);

        foreach ($activeLoans as $loan) {
            $loanStart = ((int)$loan['start_year'] * 100) + (int)$loan['start_month'];
            $scheduledEmi = round((float)($loan['emi_amount'] ?? 0), 2);

            if ($target < $loanStart) {
                $loanDetails[] = [
                    'loan_id' => (int)$loan['id'],
                    'loan_name' => $loan['loan_name'] ?? 'Employee Loan',
                    'scheduled_emi' => $scheduledEmi,
                    'effective_emi' => 0.0,
                    'is_skipped' => true,
                    'not_started' => true
                ];
                continue;
            }

            $hasApplicableLoan = true;
            $ledgerStmt->execute([(int)$loan['id'], $month, $year]);
            $ledger = $ledgerStmt->fetch(PDO::FETCH_ASSOC);

            if ($ledger === false) {
                $insertStmt->execute([(int)$loan['id'], $employeeId, $month, $year, $scheduledEmi]);
                $ledgerStmt->execute([(int)$loan['id'], $month, $year]);
                $ledger = $ledgerStmt->fetch(PDO::FETCH_ASSOC);
            }

            $overrideEmi = $ledger && $ledger['override_emi'] !== null ? (float)$ledger['override_emi'] : null;
            $isSkipped = $ledger ? ((int)($ledger['skip_deduction'] ?? 0) === 1) : false;
            $effectiveEmi = $isSkipped ? 0 : ($overrideEmi !== null ? $overrideEmi : $scheduledEmi);
            $outstandingBefore = $this->getOutstandingBalance((int)$loan['id'], $month, $year);
            $effectiveEmi = min($effectiveEmi, $outstandingBefore);

            $totalScheduled += $scheduledEmi;
            $totalEffective += $effectiveEmi;

            $loanDetails[] = [
                'loan_id' => (int)$loan['id'],
                'loan_name' => $loan['loan_name'] ?? 'Employee Loan',
                'scheduled_emi' => round($scheduledEmi, 2),
                'effective_emi' => round((float)$effectiveEmi, 2),
                'is_skipped' => $isSkipped,
                'not_started' => false
            ];
        }

        return [
            'loan_emi_deduction' => round($totalEffective, 2),
            'has_loan' => true,
            'loan_id' => (int)($activeLoans[0]['id'] ?? 0),
            'scheduled_emi' => round($totalScheduled, 2),
            'effective_emi' => round($totalEffective, 2),
            'is_skipped' => $hasApplicableLoan ? ($totalEffective <= 0) : true,
            'loan_details' => $loanDetails
        ];
    }

    public function markLoanDeducted($employeeId, $month, $year, $deductedAmount, $payrollId = null) {
        $employeeId = (int)$employeeId;
        $month = (int)$month;
        $year = (int)$year;
        $deductedAmount = round((float)$deductedAmount, 2);

        $activeLoans = $this->getActiveLoans($employeeId);
        if (empty($activeLoans)) {
            return true;
        }

        $target = ($year * 100) + $month;
        $ledgerQuery = "SELECT id, skip_deduction, override_emi, scheduled_emi FROM employee_loan_ledger WHERE loan_id = ? AND month = ? AND year = ? LIMIT 1";
        $ledgerStmt = $this->db->prepare($ledgerQuery);

        $allSaved = true;
        foreach ($activeLoans as $loan) {
            $loanStart = ((int)$loan['start_year'] * 100) + (int)$loan['start_month'];
            if ($target < $loanStart) {
                continue;
            }

            $ledgerStmt->execute([(int)$loan['id'], $month, $year]);
            $ledger = $ledgerStmt->fetch(PDO::FETCH_ASSOC);

            if (!$ledger) {
                // Ensure ledger row exists before marking.
                $this->getLoanDeductionForMonth($employeeId, $month, $year);
                $ledgerStmt->execute([(int)$loan['id'], $month, $year]);
                $ledger = $ledgerStmt->fetch(PDO::FETCH_ASSOC);
                if (!$ledger) {
                    $allSaved = false;
                    continue;
                }
            }

            $scheduledEmi = $ledger['scheduled_emi'] !== null
                ? (float)$ledger['scheduled_emi']
                : (float)($loan['emi_amount'] ?? 0);
            $overrideEmi = $ledger['override_emi'] !== null ? (float)$ledger['override_emi'] : null;
            $isSkipped = ((int)($ledger['skip_deduction'] ?? 0) === 1);
            $effectiveEmi = $isSkipped ? 0 : ($overrideEmi !== null ? $overrideEmi : $scheduledEmi);
            $outstandingBefore = $this->getOutstandingBalance((int)$loan['id'], $month, $year);
            $effectiveEmi = min($effectiveEmi, $outstandingBefore);
            $status = $isSkipped ? 'Skipped' : 'Deducted';

            $update = "UPDATE employee_loan_ledger
                       SET deducted_amount = ?, deduction_status = ?, payroll_id = ?
                       WHERE id = ?";
            $stmt = $this->db->prepare($update);
            $saved = $stmt->execute([
                $isSkipped ? 0 : round($effectiveEmi, 2),
                $status,
                $payrollId ? (int)$payrollId : null,
                (int)$ledger['id']
            ]);

            if (!$saved) {
                $allSaved = false;
            } else {
                $this->closeLoanIfFullySettled((int)$loan['id']);
            }
        }

        return $allSaved;
    }
}
