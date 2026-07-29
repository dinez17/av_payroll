<?php

session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../controllers/EmployeeController.php';
require_once __DIR__ . '/../helpers/Auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/AuditLogger.php';

$controller = new EmployeeController();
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
        case 'getAll':
            if (!auth_can_access_page('employees.php') && !auth_can_access_page('dashboard.php')) {
                auth_denied_ajax();
            }
            $activeOnly = isset($_GET['active_only']) && $_GET['active_only'] === '1';
            echo json_encode($controller->getAllEmployees(auth_scoped_branch(''), $activeOnly));
            break;

        case 'getById':
            auth_require_ajax_page('employees.php');
            $id = $_GET['id'] ?? null;
            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'ID is required']);
            } elseif (!auth_can_access_employee($id)) {
                auth_denied_ajax('You can access employees only within your branch');
            } else {
                echo json_encode($controller->getEmployee($id));
            }
            break;

        case 'generateEmployeeCode':
            auth_require_ajax_page('employees.php');
            $branch = $_GET['branch'] ?? '';
            $branch = auth_scoped_branch($branch);
            echo json_encode($controller->generateEmployeeCode($branch));
            break;

        case 'create':
            auth_require_ajax_page('employees.php');
            $data = json_decode(file_get_contents('php://input'), true);
            if (!auth_is_admin()) {
                $data['branch'] = auth_user_branch();
            }
            $result = $controller->createEmployee($data);
            echo json_encode($result);

            if (!empty($result['success'])) {
                $logAudit([
                    'module' => 'employee',
                    'action' => 'create',
                    'entity_type' => 'employee',
                    'entity_id' => $result['employee_id'] ?? null,
                    'description' => 'Employee created',
                    'new_values' => $data
                ]);
            }
            break;

        case 'update':
            auth_require_ajax_page('employees.php');
            $id = $_GET['id'] ?? null;
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'ID is required']);
            } elseif (!auth_can_access_employee($id)) {
                auth_denied_ajax('You can update employees only within your branch');
            } else {
                if (!auth_is_admin()) {
                    $data['branch'] = auth_user_branch();
                }
                $before = $controller->getEmployee($id);
                $result = $controller->updateEmployee($id, $data);
                echo json_encode($result);

                if (!empty($result['success'])) {
                    $logAudit([
                        'module' => 'employee',
                        'action' => 'update',
                        'entity_type' => 'employee',
                        'entity_id' => $id,
                        'description' => 'Employee updated',
                        'old_values' => $before['data'] ?? null,
                        'new_values' => $data
                    ]);
                }
            }
            break;

        case 'delete':
            auth_require_ajax_page('employees.php');
            $id = $_GET['id'] ?? null;
            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'ID is required']);
            } elseif (!auth_can_access_employee($id)) {
                auth_denied_ajax('You can delete employees only within your branch');
            } else {
                $before = $controller->getEmployee($id);
                $result = $controller->deleteEmployee($id);
                echo json_encode($result);

                if (!empty($result['success'])) {
                    $logAudit([
                        'module' => 'employee',
                        'action' => 'delete',
                        'entity_type' => 'employee',
                        'entity_id' => $id,
                        'description' => 'Employee deleted',
                        'old_values' => $before['data'] ?? null
                    ]);
                }
            }
            break;

        case 'deleteBulk':
            auth_require_ajax_page('employees.php');
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Invalid request method']);
                break;
            }

            $payload = json_decode(file_get_contents('php://input'), true);
            $ids = $payload['ids'] ?? [];
            if (!is_array($ids) || empty($ids)) {
                echo json_encode(['success' => false, 'message' => 'Employee IDs are required']);
                break;
            }

            $beforeById = [];
            foreach ($ids as $id) {
                $id = (int)$id;
                if ($id <= 0) {
                    continue;
                }

                if (!auth_can_access_employee($id)) {
                    continue;
                }
                $before = $controller->getEmployee($id);
                if (!empty($before['success'])) {
                    $beforeById[$id] = $before['data'] ?? null;
                }
            }

            $ids = array_values(array_filter($ids, function ($id) {
                return auth_can_access_employee($id);
            }));
            $result = $controller->deleteEmployees($ids);
            echo json_encode($result);

            if (!empty($result['success']) && !empty($result['deleted_ids']) && is_array($result['deleted_ids'])) {
                foreach ($result['deleted_ids'] as $deletedId) {
                    $deletedId = (int)$deletedId;
                    $logAudit([
                        'module' => 'employee',
                        'action' => 'delete',
                        'entity_type' => 'employee',
                        'entity_id' => $deletedId,
                        'description' => 'Employee deleted (bulk)',
                        'old_values' => $beforeById[$deletedId] ?? null,
                        'metadata' => [
                            'mode' => 'bulk'
                        ]
                    ]);
                }
            }
            break;

        case 'setBenefits':
            auth_require_ajax_page('employees.php');
            $employee_id = $_GET['employee_id'] ?? null;
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$employee_id) {
                echo json_encode(['success' => false, 'message' => 'Employee ID is required']);
            } elseif (!auth_can_access_employee($employee_id)) {
                auth_denied_ajax('You can update employees only within your branch');
            } else {
                $before = $controller->getEmployee($employee_id);
                $result = $controller->setBenefits($employee_id, $data);
                echo json_encode($result);

                if (!empty($result['success'])) {
                    $after = $controller->getEmployee($employee_id);
                    $logAudit([
                        'module' => 'employee',
                        'action' => 'set_benefits',
                        'entity_type' => 'employee',
                        'entity_id' => $employee_id,
                        'description' => 'Employee benefits updated',
                        'old_values' => $before['data'] ?? null,
                        'new_values' => $after['data'] ?? $data
                    ]);
                }
            }
            break;

        case 'setBankDetails':
            auth_require_ajax_page('employees.php');
            $employee_id = $_GET['employee_id'] ?? null;
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$employee_id) {
                echo json_encode(['success' => false, 'message' => 'Employee ID is required']);
            } elseif (!auth_can_access_employee($employee_id)) {
                auth_denied_ajax('You can update employees only within your branch');
            } else {
                $before = $controller->getEmployee($employee_id);
                $result = $controller->setBankDetails($employee_id, $data);
                echo json_encode($result);

                if (!empty($result['success'])) {
                    $after = $controller->getEmployee($employee_id);
                    $logAudit([
                        'module' => 'employee',
                        'action' => 'set_bank_details',
                        'entity_type' => 'employee',
                        'entity_id' => $employee_id,
                        'description' => 'Employee bank details updated',
                        'old_values' => $before['data'] ?? null,
                        'new_values' => $after['data'] ?? $data
                    ]);
                }
            }
            break;

        case 'setLoan':
            auth_require_ajax_page('loan-management.php');
            $employee_id = $_GET['employee_id'] ?? null;
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$employee_id) {
                echo json_encode(['success' => false, 'message' => 'Employee ID is required']);
            } elseif (!auth_can_access_employee($employee_id)) {
                auth_denied_ajax('You can access loans only within your branch');
            } else {
                echo json_encode($controller->setLoan($employee_id, $data));
            }
            break;

        case 'closeLoan':
            auth_require_ajax_page('loan-management.php');
            $employee_id = $_GET['employee_id'] ?? null;
            $loan_id = $_GET['loan_id'] ?? null;
            if (!$employee_id) {
                echo json_encode(['success' => false, 'message' => 'Employee ID is required']);
            } elseif (!auth_can_access_employee($employee_id)) {
                auth_denied_ajax('You can access loans only within your branch');
            } else {
                echo json_encode($controller->closeLoan($employee_id, $loan_id));
            }
            break;

        case 'getLoan':
            auth_require_ajax_page('loan-management.php');
            $employee_id = $_GET['employee_id'] ?? null;
            $loan_id = $_GET['loan_id'] ?? null;
            if (!$employee_id) {
                echo json_encode(['success' => false, 'message' => 'Employee ID is required']);
            } elseif (!auth_can_access_employee($employee_id)) {
                auth_denied_ajax('You can access loans only within your branch');
            } else {
                echo json_encode($controller->getLoan($employee_id, $loan_id));
            }
            break;

        case 'getLoans':
            auth_require_ajax_page('loan-management.php');
            $employee_id = $_GET['employee_id'] ?? null;
            $status = trim((string)($_GET['status'] ?? ''));
            if (!$employee_id) {
                echo json_encode(['success' => false, 'message' => 'Employee ID is required']);
            } elseif (!auth_can_access_employee($employee_id)) {
                auth_denied_ajax('You can access loans only within your branch');
            } else {
                echo json_encode($controller->getLoans($employee_id, $status));
            }
            break;

        case 'setLoanAdjustment':
            auth_require_ajax_page('loan-management.php');
            $employee_id = $_GET['employee_id'] ?? null;
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$employee_id) {
                echo json_encode(['success' => false, 'message' => 'Employee ID is required']);
            } elseif (!auth_can_access_employee($employee_id)) {
                auth_denied_ajax('You can access loans only within your branch');
            } else {
                echo json_encode($controller->setLoanAdjustment($employee_id, $data));
            }
            break;

        case 'getLoanLedger':
            auth_require_ajax_page('loan-management.php');
            $employee_id = $_GET['employee_id'] ?? null;
            $limit = (int)($_GET['limit'] ?? 24);
            $loan_id = $_GET['loan_id'] ?? null;
            if (!$employee_id) {
                echo json_encode(['success' => false, 'message' => 'Employee ID is required']);
            } elseif (!auth_can_access_employee($employee_id)) {
                auth_denied_ajax('You can access loans only within your branch');
            } else {
                echo json_encode($controller->getLoanLedger($employee_id, $limit, $loan_id));
            }
            break;

        case 'bulkImport':
            auth_require_ajax_page('employees.php');
            if (!auth_is_admin()) {
                auth_denied_ajax('Bulk import is available only for admins');
            }
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Invalid request method']);
                break;
            }

            $file = $_FILES['file'] ?? null;
            $result = $controller->bulkImportEmployees($file);
            echo json_encode($result);

            if (!empty($result['success'])) {
                $summary = $result['data'] ?? [];
                $logAudit([
                    'module' => 'employee',
                    'action' => 'bulk_import',
                    'entity_type' => 'employee',
                    'description' => 'Bulk employee import executed',
                    'metadata' => [
                        'created' => $summary['created'] ?? 0,
                        'updated' => $summary['updated'] ?? 0,
                        'failed' => $summary['failed'] ?? 0
                    ]
                ]);
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

?>
