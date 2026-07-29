<?php

require_once __DIR__ . '/../models/Employee.php';
require_once __DIR__ . '/../models/Payroll.php';
require_once __DIR__ . '/../models/EmployeeLoan.php';
require_once __DIR__ . '/../config/database.php';

class EmployeeController {
    private $employee;
    private $payroll;
    private $employeeLoan;
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
        $this->employee = new Employee($this->db);
        $this->payroll = new Payroll($this->db);
        $this->employeeLoan = new EmployeeLoan($this->db);
    }

    public function createEmployee($data) {
        $validation = $this->validateLifecycleDates($data);
        if (!$validation['success']) {
            return $validation;
        }

        $employeeId = $this->employee->createEmployee($data);
        if ($employeeId) {
            return ['success' => true, 'message' => 'Employee created successfully', 'employee_id' => $employeeId];
        }
        return ['success' => false, 'message' => 'Failed to create employee'];
    }

    public function updateEmployee($id, $data) {
        $validation = $this->validateLifecycleDates($data);
        if (!$validation['success']) {
            return $validation;
        }

        if ($this->employee->updateEmployee($id, $data)) {
            return ['success' => true, 'message' => 'Employee updated successfully'];
        }
        return ['success' => false, 'message' => 'Failed to update employee'];
    }

    private function validateLifecycleDates($data) {
        $leftDate = trim((string)($data['left_date'] ?? ''));
        $rejoinDate = trim((string)($data['rejoin_date'] ?? ''));

        if ($leftDate !== '' && strtotime($leftDate) === false) {
            return ['success' => false, 'message' => 'Invalid left date'];
        }

        if ($rejoinDate !== '' && strtotime($rejoinDate) === false) {
            return ['success' => false, 'message' => 'Invalid rejoin date'];
        }

        return ['success' => true];
    }

    public function getEmployee($id) {
        $employee = $this->employee->getEmployeeById($id);
        if ($employee) {
            return ['success' => true, 'data' => $employee];
        }
        return ['success' => false, 'message' => 'Employee not found'];
    }

    public function getAllEmployees($branch = '', $activeOnly = false) {
        $employees = $this->employee->getAllEmployees($branch, $activeOnly);
        return ['success' => true, 'data' => $employees];
    }

    public function generateEmployeeCode($branch) {
        return $this->employee->generateNextEmployeeCodeByBranch($branch);
    }

    public function deleteEmployee($id) {
        if ($this->employee->deleteEmployee($id)) {
            return ['success' => true, 'message' => 'Employee deleted successfully'];
        }
        return ['success' => false, 'message' => 'Failed to delete employee'];
    }

    public function deleteEmployees($ids) {
        $result = $this->employee->deleteEmployees((array)$ids);
        $deletedCount = (int)($result['deleted'] ?? 0);
        $failedIds = $result['failed_ids'] ?? [];

        return [
            'success' => $deletedCount > 0,
            'message' => $deletedCount > 0
                ? "Deleted {$deletedCount} employee(s) successfully"
                : 'No employees were deleted',
            'deleted' => $deletedCount,
            'deleted_ids' => $result['deleted_ids'] ?? [],
            'failed_ids' => $failedIds
        ];
    }

    public function setBenefits($employee_id, $data) {
        if ($this->employee->setBenefits($employee_id, $data)) {
            return ['success' => true, 'message' => 'Benefits updated successfully'];
        }
        return ['success' => false, 'message' => 'Failed to update benefits'];
    }

    public function setBankDetails($employee_id, $data) {
        if ($this->employee->setBankDetails($employee_id, $data)) {
            return ['success' => true, 'message' => 'Bank details updated successfully'];
        }
        return ['success' => false, 'message' => 'Failed to update bank details'];
    }

    public function setLoan($employee_id, $data) {
        return $this->employeeLoan->setLoan($employee_id, (array)$data);
    }

    public function closeLoan($employee_id, $loan_id = null) {
        return $this->employeeLoan->closeLoan($employee_id, $loan_id);
    }

    public function getLoan($employee_id, $loan_id = null) {
        $loan = null;
        if ((int)$loan_id > 0) {
            $loan = $this->employeeLoan->getLoanById($employee_id, $loan_id);
        }
        if (!$loan) {
            $loan = $this->employeeLoan->getActiveLoan($employee_id);
        }
        return [
            'success' => true,
            'data' => $loan
        ];
    }

    public function getLoans($employee_id, $status = '') {
        return [
            'success' => true,
            'data' => $this->employeeLoan->getLoans($employee_id, $status)
        ];
    }

    public function setLoanAdjustment($employee_id, $data) {
        return $this->employeeLoan->setLoanAdjustment($employee_id, (array)$data);
    }

    public function getLoanLedger($employee_id, $limit = 24, $loan_id = null) {
        $ledger = $this->employeeLoan->getLoanLedger($employee_id, $limit, $loan_id);
        return [
            'success' => true,
            'data' => $ledger
        ];
    }

    private function normalizeImportDate($value) {
        $text = trim((string)$value);
        if ($text === '') {
            return null;
        }

        // Handle Excel serial date values (e.g., 45352).
        if (is_numeric($text) && preg_match('/^\d+(?:\.\d+)?$/', $text)) {
            $serial = (int)floor((float)$text);
            if ($serial > 0) {
                $base = new DateTime('1899-12-30');
                $base->modify('+' . $serial . ' days');
                return $base->format('Y-m-d');
            }
        }

        $formats = ['Y-m-d', 'Y/m/d', 'd-m-Y', 'd/m/Y', 'd.m.Y', 'm/d/Y'];
        foreach ($formats as $format) {
            $dt = DateTime::createFromFormat($format, $text);
            if ($dt && $dt->format($format) === $text) {
                return $dt->format('Y-m-d');
            }
        }

        $timestamp = strtotime($text);
        if ($timestamp !== false) {
            return date('Y-m-d', $timestamp);
        }

        return null;
    }

    public function bulkImportEmployees($file) {
        if (!$file || !isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['success' => false, 'message' => 'Please upload a valid CSV file'];
        }

        $extension = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
        if ($extension !== 'csv') {
            return ['success' => false, 'message' => 'Only CSV files are supported'];
        }

        $handle = fopen($file['tmp_name'], 'r');
        if (!$handle) {
            return ['success' => false, 'message' => 'Unable to read uploaded file'];
        }

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return ['success' => false, 'message' => 'CSV is empty'];
        }

        $normalizedHeader = array_map(function ($item) {
            $item = strtolower(trim((string)$item));
            $item = preg_replace('/\s+/', '_', $item);
            return $item;
        }, $header);

        $requiredColumns = ['name', 'gender', 'mobile', 'dob', 'doj', 'branch', 'department', 'designation'];
        foreach ($requiredColumns as $column) {
            if (!in_array($column, $normalizedHeader, true)) {
                fclose($handle);
                return ['success' => false, 'message' => "Missing required column: {$column}"];
            }
        }

        $created = 0;
        $updated = 0;
        $failed = 0;
        $lineNumber = 1;
        $errors = [];
        $failedRows = [];

        $registerFailure = function ($lineNumber, $employeeCode, $name, $mobile, $message) use (&$failed, &$errors, &$failedRows) {
            $failed++;
            $normalizedMessage = trim((string)$message);
            if ($normalizedMessage === '') {
                $normalizedMessage = 'Invalid row data';
            }

            $errors[] = "Line {$lineNumber}: {$normalizedMessage}";
            $failedRows[] = [
                'line' => (int)$lineNumber,
                'employee_code' => trim((string)$employeeCode),
                'name' => trim((string)$name),
                'mobile' => trim((string)$mobile),
                'error' => $normalizedMessage
            ];
        };

        while (($row = fgetcsv($handle)) !== false) {
            $lineNumber++;

            if (count(array_filter($row, function ($value) { return trim((string)$value) !== ''; })) === 0) {
                continue;
            }

            $rowData = [];
            foreach ($normalizedHeader as $index => $columnName) {
                $rowData[$columnName] = isset($row[$index]) ? trim((string)$row[$index]) : '';
            }

            $employeeCode = trim((string)($rowData['employee_code'] ?? ''));
            $name = $rowData['name'] ?? '';
            $gender = $rowData['gender'] ?? '';
            $mobile = $rowData['mobile'] ?? '';
            $dob = $rowData['dob'] ?? '';
            $doj = $rowData['doj'] ?? '';
            $leftDate = $rowData['left_date'] ?? '';
            $rejoinDate = $rowData['rejoin_date'] ?? '';
            $branch = $rowData['branch'] ?? '';
            $department = $rowData['department'] ?? '';
            $designation = $rowData['designation'] ?? '';
            $salaryReceivingModeRaw = trim((string)($rowData['salary_receiving_mode'] ?? ''));

            if ($name === '' || $gender === '' || $mobile === '' || $dob === '' || $doj === '' || $branch === '' || $department === '' || $designation === '') {
                $registerFailure($lineNumber, $employeeCode, $name, $mobile, 'Missing required employee values');
                continue;
            }

            // Auto-generate employee code by branch when omitted in CSV row.
            if ($employeeCode === '') {
                $generatedCode = $this->employee->generateNextEmployeeCodeByBranch($branch);
                if (empty($generatedCode['success']) || empty($generatedCode['employee_code'])) {
                    $registerFailure($lineNumber, $employeeCode, $name, $mobile, "Unable to auto-generate employee_code for branch '{$branch}'");
                    continue;
                }
                $employeeCode = (string)$generatedCode['employee_code'];
            }

            $normalizedGender = ucfirst(strtolower($gender));
            if (!in_array($normalizedGender, ['Male', 'Female', 'Other'], true)) {
                $registerFailure($lineNumber, $employeeCode, $name, $mobile, "Invalid gender '{$gender}'");
                continue;
            }

            $normalizedDob = $this->normalizeImportDate($dob);
            $normalizedDoj = $this->normalizeImportDate($doj);
            $normalizedLeftDate = $leftDate !== '' ? $this->normalizeImportDate($leftDate) : '';
            $normalizedRejoinDate = $rejoinDate !== '' ? $this->normalizeImportDate($rejoinDate) : '';
            if ($normalizedDob === null) {
                $registerFailure($lineNumber, $employeeCode, $name, $mobile, "Invalid DOB '{$dob}'");
                continue;
            }
            if ($normalizedDoj === null) {
                $registerFailure($lineNumber, $employeeCode, $name, $mobile, "Invalid DOJ '{$doj}'");
                continue;
            }
            if ($leftDate !== '' && $normalizedLeftDate === null) {
                $registerFailure($lineNumber, $employeeCode, $name, $mobile, "Invalid left_date '{$leftDate}'");
                continue;
            }
            if ($rejoinDate !== '' && $normalizedRejoinDate === null) {
                $registerFailure($lineNumber, $employeeCode, $name, $mobile, "Invalid rejoin_date '{$rejoinDate}'");
                continue;
            }
            $salaryReceivingMode = 'Bank';
            if ($salaryReceivingModeRaw !== '') {
                $normalizedMode = ucfirst(strtolower($salaryReceivingModeRaw));
                if (!in_array($normalizedMode, ['Bank', 'Cash'], true)) {
                    $registerFailure($lineNumber, $employeeCode, $name, $mobile, "Invalid salary_receiving_mode '{$salaryReceivingModeRaw}' (use Bank or Cash)");
                    continue;
                }
                $salaryReceivingMode = $normalizedMode;
            }

            $employeePayload = [
                'employee_code' => $employeeCode,
                'name' => $name,
                'gender' => $normalizedGender,
                'mobile' => $mobile,
                'dob' => $normalizedDob,
                'doj' => $normalizedDoj,
                'left_date' => $normalizedLeftDate,
                'rejoin_date' => $normalizedRejoinDate,
                'branch' => $branch,
                'department' => $department,
                'designation' => $designation,
                'salary_receiving_mode' => $salaryReceivingMode,
                'photo' => null,
                'address' => $rowData['address'] ?? '',
                'aadhar_no' => $rowData['aadhar_no'] ?? ''
            ];

            try {
                $this->db->beginTransaction();

                // Employee code is the import key: update existing rows, otherwise insert a new employee.
                $existing = $this->employee->getEmployeeByCode($employeeCode);
                $operation = $existing ? 'updated' : 'created';

                if ($existing) {
                    $employeeId = (int)$existing['id'];
                    $saved = $this->employee->updateEmployee($employeeId, $employeePayload);
                } else {
                    $employeeId = $this->employee->createEmployee($employeePayload);
                    $saved = (bool)$employeeId;
                }

                if (!$saved) {
                    throw new RuntimeException("Failed to save employee '{$employeeCode}'");
                }

                $this->employee->setBenefits($employeeId, [
                    'pf_eligible' => strtoupper($rowData['pf_eligible'] ?? 'N') === 'Y' ? 'Y' : 'N',
                    'esi_eligible' => strtoupper($rowData['esi_eligible'] ?? 'N') === 'Y' ? 'Y' : 'N',
                    'uan_no' => $rowData['uan_no'] ?? '',
                    'esi_no' => $rowData['esi_no'] ?? ''
                ]);

                $bankPayload = [
                    'bank_name' => trim((string)($rowData['bank_name'] ?? '')),
                    'bank_branch' => trim((string)($rowData['bank_branch'] ?? '')),
                    'account_number' => trim((string)($rowData['account_number'] ?? '')),
                    'account_holder_name' => trim((string)($rowData['account_holder_name'] ?? '')),
                    'ifsc_code' => strtoupper(trim((string)($rowData['ifsc_code'] ?? '')))
                ];

                $hasAnyBankField = $bankPayload['bank_name'] !== ''
                    || $bankPayload['bank_branch'] !== ''
                    || $bankPayload['account_number'] !== ''
                    || $bankPayload['account_holder_name'] !== ''
                    || $bankPayload['ifsc_code'] !== '';

                if ($hasAnyBankField) {
                    if ($bankPayload['account_number'] === '') {
                        throw new RuntimeException('account_number is required when bank details are provided');
                    }

                    $bankSaved = $this->employee->setBankDetails($employeeId, $bankPayload);
                    if (!$bankSaved) {
                        throw new RuntimeException("Failed to save bank details for employee '{$employeeCode}'");
                    }
                }

                $salaryKeys = ['basic', 'da', 'hra', 'w_allowance', 'incentive', 'bonus', 'others'];
                $hasSalaryData = false;
                $salaryPayload = [];
                foreach ($salaryKeys as $salaryKey) {
                    $value = trim((string)($rowData[$salaryKey] ?? ''));
                    if ($value !== '') {
                        $hasSalaryData = true;
                    }
                    $salaryPayload[$salaryKey] = $value === '' ? 0 : (float)$value;
                }
                if ($hasSalaryData) {
                    $this->payroll->setSalaryStructure($employeeId, $salaryPayload);
                }

                $deductionMap = [
                    'pf' => 'deduction_pf',
                    'esi' => 'deduction_esi',
                    'advance' => 'deduction_advance',
                    'others' => 'deduction_others'
                ];
                $hasDeductionData = false;
                $deductionPayload = [];
                foreach ($deductionMap as $targetKey => $sourceKey) {
                    $value = trim((string)($rowData[$sourceKey] ?? ''));
                    if ($value !== '') {
                        $hasDeductionData = true;
                    }
                    $deductionPayload[$targetKey] = $value === '' ? 0 : (float)$value;
                }
                if ($hasDeductionData) {
                    $this->payroll->setSalaryDeductions($employeeId, $deductionPayload);
                }

                $this->db->commit();
                if ($operation === 'updated') {
                    $updated++;
                } else {
                    $created++;
                }
            } catch (Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                $registerFailure($lineNumber, $employeeCode, $name, $mobile, $e->getMessage());
            }
        }

        fclose($handle);

        return [
            'success' => true,
            'message' => 'Bulk import completed',
            'data' => [
                'created' => $created,
                'updated' => $updated,
                'failed' => $failed,
                'errors' => array_slice($errors, 0, 20),
                'failed_rows' => array_slice($failedRows, 0, 200)
            ]
        ];
    }
}

?>
