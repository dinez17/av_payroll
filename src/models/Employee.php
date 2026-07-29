<?php

class Employee {
    private $db;

    public function __construct($database) {
        $this->db = $database;
        $this->ensureSalaryReceivingModeColumn();
        $this->ensureLifecycleColumns();
    }

    private function ensureSalaryReceivingModeColumn() {
        try {
            $stmt = $this->db->prepare("SHOW COLUMNS FROM employees WHERE Field = 'salary_receiving_mode'");
            $stmt->execute();
            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                $this->db->exec("ALTER TABLE employees ADD COLUMN salary_receiving_mode ENUM('Bank', 'Cash') NOT NULL DEFAULT 'Bank' AFTER designation");
            }
        } catch (Exception $e) {
            // Ignore schema migration errors to avoid breaking runtime flows.
        }
    }

    public function createEmployee($data) {
        $query = "INSERT INTO employees (
            employee_code, name, gender, mobile, dob, doj,
            left_date, rejoin_date, status, branch, department, designation, salary_receiving_mode, photo, address, aadhar_no
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $leftDate = trim((string)($data['left_date'] ?? ''));
        $rejoinDate = trim((string)($data['rejoin_date'] ?? ''));
        
        $stmt = $this->db->prepare($query);
        $isCreated = $stmt->execute([
            $data['employee_code'],
            $data['name'],
            $data['gender'],
            $data['mobile'],
            $data['dob'],
            $data['doj'],
            $leftDate !== '' ? $leftDate : null,
            $rejoinDate !== '' ? $rejoinDate : null,
            $this->deriveStatus($leftDate, $rejoinDate),
            $data['branch'],
            $data['department'],
            $data['designation'],
            ($data['salary_receiving_mode'] ?? 'Bank') === 'Cash' ? 'Cash' : 'Bank',
            $data['photo'] ?? null,
            $data['address'],
            $data['aadhar_no']
        ]);

        if (!$isCreated) {
            return false;
        }

        return (int)$this->db->lastInsertId();
    }

    public function updateEmployee($id, $data) {
        $salaryReceivingMode = null;
        if (array_key_exists('salary_receiving_mode', $data)) {
            $salaryReceivingMode = ($data['salary_receiving_mode'] ?? 'Bank') === 'Cash' ? 'Cash' : 'Bank';
        }

        $query = "UPDATE employees SET
            name = ?, gender = ?, mobile = ?, dob = ?, doj = ?,
            left_date = ?, rejoin_date = ?, status = ?, branch = ?, department = ?, designation = ?, salary_receiving_mode = COALESCE(?, salary_receiving_mode), address = ?, aadhar_no = ?
            WHERE id = ?";
        $leftDate = trim((string)($data['left_date'] ?? ''));
        $rejoinDate = trim((string)($data['rejoin_date'] ?? ''));
        
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            $data['name'],
            $data['gender'],
            $data['mobile'],
            $data['dob'],
            $data['doj'],
            $leftDate !== '' ? $leftDate : null,
            $rejoinDate !== '' ? $rejoinDate : null,
            $this->deriveStatus($leftDate, $rejoinDate),
            $data['branch'],
            $data['department'],
            $data['designation'],
            $salaryReceivingMode,
            $data['address'],
            $data['aadhar_no'],
            $id
        ]);
    }

    public function getEmployeeById($employee_id) {
        $query = "SELECT e.*, 
                  eb.pf_eligible, eb.esi_eligible, eb.uan_no, eb.esi_no,
                  ebd.bank_name, ebd.bank_branch, ebd.account_number, 
                  ebd.account_holder_name, ebd.ifsc_code,
                  ss.basic, ss.da, ss.hra, ss.w_allowance, ss.incentive, ss.bonus, ss.others,
                  sd.pf as pf_deduction, sd.esi as esi_deduction, sd.advance, sd.others as other_deductions
                  FROM employees e
                  LEFT JOIN employee_benefits eb ON eb.id = (
                      SELECT eb2.id FROM employee_benefits eb2
                      WHERE eb2.employee_id = e.id
                      ORDER BY eb2.id DESC
                      LIMIT 1
                  )
                  LEFT JOIN employee_bank_details ebd ON ebd.id = (
                      SELECT ebd2.id FROM employee_bank_details ebd2
                      WHERE ebd2.employee_id = e.id
                      ORDER BY ebd2.id DESC
                      LIMIT 1
                  )
                  LEFT JOIN salary_structures ss ON e.id = ss.employee_id AND ss.effective_to IS NULL
                  LEFT JOIN salary_deductions sd ON e.id = sd.employee_id AND sd.effective_to IS NULL
                  WHERE e.id = ?";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([$employee_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getEmployeeByCode($employeeCode) {
        $query = "SELECT * FROM employees WHERE employee_code = ? LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$employeeCode]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getAllEmployees($branch = '', $activeOnly = false) {
        $query = "SELECT * FROM employees";
        $params = [];
        $conditions = [];

        if ($activeOnly) {
            $conditions[] = "status = 'Active'";
        }

        if (trim((string)$branch) !== '') {
            $conditions[] = "branch = ?";
            $params[] = trim((string)$branch);
        }

        if (!empty($conditions)) {
            $query .= " WHERE " . implode(" AND ", $conditions);
        }

        $query .= " ORDER BY name";
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function ensureLifecycleColumns() {
        $columns = [
            'left_date' => "ALTER TABLE employees ADD COLUMN left_date DATE NULL AFTER doj",
            'rejoin_date' => "ALTER TABLE employees ADD COLUMN rejoin_date DATE NULL AFTER left_date",
            'status' => "ALTER TABLE employees ADD COLUMN status ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active' AFTER rejoin_date"
        ];

        foreach ($columns as $column => $alterSql) {
            try {
                $stmt = $this->db->prepare("SHOW COLUMNS FROM employees WHERE Field = ?");
                $stmt->execute([$column]);
                if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                    $this->db->exec($alterSql);
                }
            } catch (Exception $e) {
                // Ignore schema migration errors to avoid breaking runtime flows.
            }
        }
    }

    private function deriveStatus($leftDate, $rejoinDate) {
        $leftDate = trim((string)$leftDate);
        $rejoinDate = trim((string)$rejoinDate);

        if ($leftDate !== '' && $rejoinDate !== '') {
            return strtotime($rejoinDate) >= strtotime($leftDate) ? 'Active' : 'Inactive';
        }

        if ($leftDate !== '') {
            return 'Inactive';
        }

        return 'Active';
    }

    public function generateNextEmployeeCodeByBranch($branchName) {
        $branchName = trim((string)$branchName);
        if ($branchName === '') {
            return ['success' => false, 'message' => 'Branch is required'];
        }

        $branchStmt = $this->db->prepare("SELECT code_prefix FROM master_branches WHERE name = ? LIMIT 1");
        $branchStmt->execute([$branchName]);
        $branch = $branchStmt->fetch(PDO::FETCH_ASSOC);

        $prefix = strtoupper(trim((string)($branch['code_prefix'] ?? '')));
        if ($prefix === '') {
            return ['success' => false, 'message' => 'Branch prefix is not configured for selected branch'];
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) AS total FROM employees WHERE branch = ?");
        $countStmt->execute([$branchName]);
        $branchEmployeeCount = (int)($countStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

        // Business rule: next code is branch employee count + 1, e.g. 5 -> 006
        $nextNumber = $branchEmployeeCount + 1;
        $nextCode = $prefix . '-' . str_pad((string)$nextNumber, 3, '0', STR_PAD_LEFT);

        // Safety fallback to avoid duplicate code if historical data has gaps/deletions.
        $existsStmt = $this->db->prepare("SELECT 1 FROM employees WHERE employee_code = ? LIMIT 1");
        while (true) {
            $existsStmt->execute([$nextCode]);
            if (!$existsStmt->fetch(PDO::FETCH_ASSOC)) {
                break;
            }

            $nextNumber++;
            $nextCode = $prefix . '-' . str_pad((string)$nextNumber, 3, '0', STR_PAD_LEFT);
        }

        return [
            'success' => true,
            'employee_code' => $nextCode,
            'prefix' => $prefix
        ];
    }

    public function deleteEmployee($id) {
        $query = "DELETE FROM employees WHERE id = ?";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([$id]);
    }

    public function deleteEmployees(array $ids) {
        $normalizedIds = array_values(array_unique(array_filter(array_map('intval', $ids), function ($id) {
            return $id > 0;
        })));

        if (empty($normalizedIds)) {
            return [
                'deleted' => 0,
                'deleted_ids' => [],
                'failed_ids' => []
            ];
        }

        $stmt = $this->db->prepare("DELETE FROM employees WHERE id = ?");
        $deleted = 0;
        $deletedIds = [];
        $failedIds = [];

        foreach ($normalizedIds as $id) {
            try {
                $ok = $stmt->execute([$id]);
                if ($ok && $stmt->rowCount() > 0) {
                    $deleted++;
                    $deletedIds[] = $id;
                } else {
                    $failedIds[] = $id;
                }
            } catch (Throwable $e) {
                $failedIds[] = $id;
            }
        }

        return [
            'deleted' => $deleted,
            'deleted_ids' => $deletedIds,
            'failed_ids' => $failedIds
        ];
    }

    public function setBenefits($employee_id, $data) {
        $checkQuery = "SELECT id FROM employee_benefits WHERE employee_id = ? ORDER BY id DESC LIMIT 1";
        $checkStmt = $this->db->prepare($checkQuery);
        $checkStmt->execute([$employee_id]);
        $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $updateQuery = "UPDATE employee_benefits
                            SET pf_eligible = ?, esi_eligible = ?, uan_no = ?, esi_no = ?
                            WHERE id = ?";
            $updateStmt = $this->db->prepare($updateQuery);
            return $updateStmt->execute([
                $data['pf_eligible'] ?? 'N',
                $data['esi_eligible'] ?? 'N',
                $data['uan_no'] ?? null,
                $data['esi_no'] ?? null,
                $existing['id']
            ]);
        }

        $insertQuery = "INSERT INTO employee_benefits (employee_id, pf_eligible, esi_eligible, uan_no, esi_no)
                        VALUES (?, ?, ?, ?, ?)";
        $insertStmt = $this->db->prepare($insertQuery);
        return $insertStmt->execute([
            $employee_id,
            $data['pf_eligible'] ?? 'N',
            $data['esi_eligible'] ?? 'N',
            $data['uan_no'] ?? null,
            $data['esi_no'] ?? null
        ]);
    }

    public function setBankDetails($employee_id, $data) {
        $checkQuery = "SELECT id FROM employee_bank_details WHERE employee_id = ? ORDER BY id DESC LIMIT 1";
        $checkStmt = $this->db->prepare($checkQuery);
        $checkStmt->execute([$employee_id]);
        $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $updateQuery = "UPDATE employee_bank_details
                            SET bank_name = ?, bank_branch = ?, account_number = ?, account_holder_name = ?, ifsc_code = ?
                            WHERE id = ?";
            $updateStmt = $this->db->prepare($updateQuery);
            return $updateStmt->execute([
                $data['bank_name'] ?? '',
                $data['bank_branch'] ?? '',
                $data['account_number'] ?? '',
                $data['account_holder_name'] ?? '',
                $data['ifsc_code'] ?? '',
                $existing['id']
            ]);
        }

        $insertQuery = "INSERT INTO employee_bank_details (employee_id, bank_name, bank_branch, account_number, account_holder_name, ifsc_code)
                        VALUES (?, ?, ?, ?, ?, ?)";
        $insertStmt = $this->db->prepare($insertQuery);
        return $insertStmt->execute([
            $employee_id,
            $data['bank_name'] ?? '',
            $data['bank_branch'] ?? '',
            $data['account_number'] ?? '',
            $data['account_holder_name'] ?? '',
            $data['ifsc_code'] ?? ''
        ]);
    }
}

?>
