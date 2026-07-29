<?php
require_once __DIR__ . '/../controllers/EmployeeController.php';
require_once __DIR__ . '/../helpers/Auth.php';

auth_require_page('employees.php');

$controller = new EmployeeController();
$result = $controller->getAllEmployees(auth_scoped_branch(''));
$employees = $result['data'] ?? [];

$filename = 'employee_import_export_' . date('Ymd_His') . '.xls';

header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$columns = [
    'employee_code',
    'name',
    'gender',
    'mobile',
    'dob',
    'doj',
    'left_date',
    'rejoin_date',
    'branch',
    'department',
    'designation',
    'salary_receiving_mode',
    'address',
    'aadhar_no',
    'pf_eligible',
    'esi_eligible',
    'uan_no',
    'esi_no',
    'bank_name',
    'bank_branch',
    'account_number',
    'account_holder_name',
    'ifsc_code',
    'basic',
    'da',
    'hra',
    'w_allowance',
    'incentive',
    'bonus',
    'others',
    'deduction_pf',
    'deduction_esi',
    'deduction_advance',
    'deduction_others'
];

echo implode("\t", $columns) . "\n";

foreach ($employees as $employee) {
    $row = [
        $employee['employee_code'] ?? '',
        $employee['name'] ?? '',
        $employee['gender'] ?? '',
        $employee['mobile'] ?? '',
        $employee['dob'] ?? '',
        $employee['doj'] ?? '',
        $employee['left_date'] ?? '',
        $employee['rejoin_date'] ?? '',
        $employee['branch'] ?? '',
        $employee['department'] ?? '',
        $employee['designation'] ?? '',
        $employee['salary_receiving_mode'] ?? 'Bank',
        $employee['address'] ?? '',
        $employee['aadhar_no'] ?? '',
        $employee['pf_eligible'] ?? 'N',
        $employee['esi_eligible'] ?? 'N',
        $employee['uan_no'] ?? '',
        $employee['esi_no'] ?? '',
        $employee['bank_name'] ?? '',
        $employee['bank_branch'] ?? '',
        $employee['account_number'] ?? '',
        $employee['account_holder_name'] ?? '',
        $employee['ifsc_code'] ?? '',
        $employee['basic'] ?? '',
        $employee['da'] ?? '',
        $employee['hra'] ?? '',
        $employee['w_allowance'] ?? '',
        $employee['incentive'] ?? '',
        $employee['bonus'] ?? '',
        $employee['others'] ?? '',
        $employee['pf_deduction'] ?? '',
        $employee['esi_deduction'] ?? '',
        $employee['advance'] ?? '',
        $employee['other_deductions'] ?? ''
    ];

    $textColumns = [
        3,  // mobile
        13, // aadhar_no
        16, // uan_no
        17, // esi_no
        20, // account_number
        22  // ifsc_code
    ];

    $escapedRow = array_map(function ($value, $index) use ($textColumns) {
        $value = (string)$value;
        $value = str_replace(["\t", "\r", "\n"], ' ', $value);
        if ($value !== '' && in_array($index, $textColumns, true)) {
            $value = '="' . str_replace('"', '""', $value) . '"';
            return '"' . str_replace('"', '""', $value) . '"';
        }
        return '"' . str_replace('"', '""', $value) . '"';
    }, $row, array_keys($row));

    echo implode("\t", $escapedRow) . "\n";
}

exit;
