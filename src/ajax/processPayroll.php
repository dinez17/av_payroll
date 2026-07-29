<?php

session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../controllers/PayrollController.php';
require_once __DIR__ . '/../helpers/Auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/AuditLogger.php';

$controller = new PayrollController();
$database = new Database();
$auditLogger = new AuditLogger($database->connect());

$actorContext = [
    'user_id' => $_SESSION['user_id'] ?? null,
    'user_name' => $_SESSION['user_name'] ?? null,
    'user_role' => $_SESSION['user_role'] ?? null,
    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
];

$logAudit = function (array $payload) use ($auditLogger, $actorContext) {
    try {
        $auditLogger->log(array_merge($actorContext, $payload));
    } catch (Exception $e) {
        // Never break primary operation due to audit failure
    }
};

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'setSalaryStructure':
            auth_require_ajax_page('payroll.php');
            $employee_id = $_GET['employee_id'] ?? null;
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$employee_id) {
                echo json_encode(['success' => false, 'message' => 'Employee ID is required']);
            } elseif (!auth_can_access_employee($employee_id)) {
                auth_denied_ajax('You can process payroll only within your branch');
            } else {
                $result = $controller->setSalaryStructure($employee_id, $data);
                echo json_encode($result);

                if (!empty($result['success'])) {
                    $logAudit([
                        'module' => 'payroll',
                        'action' => 'set_salary_structure',
                        'entity_type' => 'employee',
                        'entity_id' => $employee_id,
                        'description' => 'Salary structure updated',
                        'new_values' => $data
                    ]);
                }
            }
            break;

        case 'setSalaryDeductions':
            auth_require_ajax_page('payroll.php');
            $employee_id = $_GET['employee_id'] ?? null;
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$employee_id) {
                echo json_encode(['success' => false, 'message' => 'Employee ID is required']);
            } elseif (!auth_can_access_employee($employee_id)) {
                auth_denied_ajax('You can process payroll only within your branch');
            } else {
                $result = $controller->setSalaryDeductions($employee_id, $data);
                echo json_encode($result);

                if (!empty($result['success'])) {
                    $logAudit([
                        'module' => 'payroll',
                        'action' => 'set_salary_deductions',
                        'entity_type' => 'employee',
                        'entity_id' => $employee_id,
                        'description' => 'Salary deductions updated',
                        'new_values' => $data
                    ]);
                }
            }
            break;

        case 'updateVariablePay':
            auth_require_ajax_page('variable-pay-update.php');
            $payload = json_decode(file_get_contents('php://input'), true) ?? [];
            $items = $payload['items'] ?? [];
            if (!is_array($items) || empty($items)) {
                echo json_encode(['success' => false, 'message' => 'No employees selected']);
                break;
            }

            foreach ($items as $item) {
                if (!auth_can_access_employee($item['employee_id'] ?? 0)) {
                    auth_denied_ajax('You can update salary data only within your branch');
                }
            }

            $result = $controller->updateVariablePayComponents($items);
            echo json_encode($result);

            if (!empty($result['success'])) {
                $logAudit([
                    'module' => 'payroll',
                    'action' => 'update_variable_pay',
                    'entity_type' => 'employee_salary',
                    'description' => 'Variable salary components updated',
                    'new_values' => $items,
                    'metadata' => $result['data'] ?? []
                ]);
            }
            break;

        case 'getVariablePayRows':
            auth_require_ajax_page('variable-pay-update.php');
            $branch = trim((string)($_GET['branch'] ?? ''));
            $branch = auth_scoped_branch($branch);
            $department = trim((string)($_GET['department'] ?? ''));
            $designation = trim((string)($_GET['designation'] ?? ''));
            echo json_encode($controller->getVariablePayRows($branch, $department, $designation));
            break;

        case 'calculate':
            auth_require_ajax_page('payroll.php');
            $employee_id = $_GET['employee_id'] ?? null;
            $month = $_GET['month'] ?? null;
            $year = $_GET['year'] ?? null;
            if (!$employee_id || !$month || !$year) {
                echo json_encode(['success' => false, 'message' => 'Employee ID, month, and year are required']);
            } elseif (!auth_can_access_employee($employee_id)) {
                auth_denied_ajax('You can process payroll only within your branch');
            } else {
                echo json_encode($controller->calculatePayroll($employee_id, $month, $year));
            }
            break;

        case 'process':
            auth_require_ajax_page('payroll.php');
            $employee_id = $_GET['employee_id'] ?? null;
            $month = $_GET['month'] ?? null;
            $year = $_GET['year'] ?? null;
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$employee_id || !$month || !$year) {
                echo json_encode(['success' => false, 'message' => 'Employee ID, month, and year are required']);
            } elseif (!auth_can_access_employee($employee_id)) {
                auth_denied_ajax('You can process payroll only within your branch');
            } else {
                $beforePayroll = $controller->getPayroll($employee_id, $month, $year);
                $result = $controller->processPayroll($employee_id, $month, $year, $data);
                echo json_encode($result);

                if (!empty($result['success'])) {
                    $afterPayroll = $controller->getPayroll($employee_id, $month, $year);
                    $logAudit([
                        'module' => 'payroll',
                        'action' => 'process_payroll',
                        'entity_type' => 'payroll',
                        'entity_id' => $employee_id . '-' . $month . '-' . $year,
                        'description' => 'Payroll processed',
                        'old_values' => $beforePayroll['data'] ?? null,
                        'new_values' => $afterPayroll['data'] ?? $data,
                        'metadata' => [
                            'employee_id' => $employee_id,
                            'month' => $month,
                            'year' => $year
                        ]
                    ]);
                }
            }
            break;

        case 'getPayroll':
            auth_require_ajax_page('payroll.php');
            $employee_id = $_GET['employee_id'] ?? null;
            $month = $_GET['month'] ?? null;
            $year = $_GET['year'] ?? null;
            if (!$employee_id || !$month || !$year) {
                echo json_encode(['success' => false, 'message' => 'Employee ID, month, and year are required']);
            } elseif (!auth_can_access_employee($employee_id)) {
                auth_denied_ajax('You can view payroll only within your branch');
            } else {
                echo json_encode($controller->getPayroll($employee_id, $month, $year));
            }
            break;

        case 'getByMonth':
            if (!auth_can_access_page('payroll.php') && !auth_can_access_page('dashboard.php')) {
                auth_denied_ajax();
            }
            $month = $_GET['month'] ?? null;
            $year = $_GET['year'] ?? null;
            $branch = trim((string)($_GET['branch'] ?? ''));
            $branch = auth_scoped_branch($branch);
            $department = trim((string)($_GET['department'] ?? ''));
            $designation = trim((string)($_GET['designation'] ?? ''));
            if (!$month || !$year) {
                echo json_encode(['success' => false, 'message' => 'Month and year are required']);
            } else {
                echo json_encode($controller->getPayrollByMonth($month, $year, $branch, $department, $designation));
            }
            break;

        case 'processMonthly':
            auth_require_ajax_page('payroll.php');
            if (!auth_is_admin()) {
                auth_denied_ajax('Bulk payroll processing is available only for admins');
            }
            $month = $_GET['month'] ?? null;
            $year = $_GET['year'] ?? null;
            $processed_by = $_GET['processed_by'] ?? 'System';
            if (!$month || !$year) {
                echo json_encode(['success' => false, 'message' => 'Month and year are required']);
            } else {
                $result = $controller->processMonthlyPayroll($month, $year, $processed_by, auth_scoped_branch(''));
                echo json_encode($result);

                if (!empty($result['success'])) {
                    $logAudit([
                        'module' => 'payroll',
                        'action' => 'bulk_process',
                        'entity_type' => 'payroll_month',
                        'entity_id' => $month . '-' . $year,
                        'description' => 'Monthly payroll processed in bulk',
                        'metadata' => [
                            'month' => $month,
                            'year' => $year,
                            'processed_by' => $processed_by,
                            'summary' => $result['data'] ?? []
                        ]
                    ]);
                }
            }
            break;

        case 'bulkProcess':
            auth_require_ajax_page('payroll.php');
            if (!auth_is_admin()) {
                auth_denied_ajax('Bulk payroll processing is available only for admins');
            }
            $month = $_GET['month'] ?? null;
            $year = $_GET['year'] ?? null;
            $payload = json_decode(file_get_contents('php://input'), true);
            $processed_by = $payload['processed_by'] ?? 'Admin';
            $branch = trim((string)($payload['branch'] ?? ''));
            $branch = auth_scoped_branch($branch);
            $department = trim((string)($payload['department'] ?? ''));
            $designation = trim((string)($payload['designation'] ?? ''));

            if (!$month || !$year) {
                echo json_encode(['success' => false, 'message' => 'Month and year are required']);
            } else {
                $result = $controller->processMonthlyPayroll($month, $year, $processed_by, $branch, $department, $designation);
                echo json_encode($result);

                if (!empty($result['success'])) {
                    $logAudit([
                        'module' => 'payroll',
                        'action' => 'bulk_process',
                        'entity_type' => 'payroll_month',
                        'entity_id' => $month . '-' . $year,
                        'description' => 'Monthly payroll processed in bulk',
                        'metadata' => [
                            'month' => $month,
                            'year' => $year,
                            'processed_by' => $processed_by,
                            'branch' => $branch,
                            'department' => $department,
                            'designation' => $designation,
                            'summary' => $result['data'] ?? []
                        ]
                    ]);
                }
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

?>
