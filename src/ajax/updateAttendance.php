<?php

session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../controllers/AttendanceController.php';
require_once __DIR__ . '/../helpers/Auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/AuditLogger.php';

$controller = new AttendanceController();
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
        case 'branches':
            if (!auth_can_access_page('attendance.php') && !auth_can_access_page('attendance-report.php') && !auth_can_access_page('day-wise-absentees-report.php')) {
                auth_denied_ajax();
            }
            $result = $controller->getBranches();
            if (!auth_is_admin() && !empty($result['success']) && is_array($result['data'] ?? null)) {
                $result['data'] = [auth_user_branch()];
            }
            echo json_encode($result);
            break;

        case 'departments':
            if (!auth_can_access_page('attendance.php') && !auth_can_access_page('attendance-report.php') && !auth_can_access_page('day-wise-absentees-report.php')) {
                auth_denied_ajax();
            }
            $branch = $_GET['branch'] ?? '';
            $branch = auth_scoped_branch($branch);
            echo json_encode($controller->getDepartmentsByBranch($branch));
            break;

        case 'list':
            auth_require_ajax_page('attendance.php');
            $date = $_GET['date'] ?? '';
            $branch = $_GET['branch'] ?? '';
            $branch = auth_scoped_branch($branch);
            $department = $_GET['department'] ?? '';
            echo json_encode($controller->getAttendanceByDate($date, $branch, $department));
            break;

        case 'save':
            auth_require_ajax_page('attendance.php');
            $payload = json_decode(file_get_contents('php://input'), true);
            $date = $payload['attendance_date'] ?? '';
            $records = $payload['records'] ?? [];
            if (!auth_is_admin()) {
                $records = array_values(array_filter((array)$records, function ($record) {
                    return auth_can_access_employee($record['employee_id'] ?? 0);
                }));
            }
            $result = $controller->saveBulkAttendance($date, $records);
            echo json_encode($result);

            if (!empty($result['success'])) {
                $logAudit([
                    'module' => 'attendance',
                    'action' => 'bulk_save',
                    'entity_type' => 'attendance',
                    'entity_id' => $date,
                    'description' => 'Attendance updated for date',
                    'metadata' => [
                        'attendance_date' => $date,
                        'records_count' => is_array($records) ? count($records) : 0
                    ]
                ]);
            }
            break;

        case 'monthlyReport':
            auth_require_ajax_page('attendance-report.php');
            $year = $_GET['year'] ?? '';
            $month = $_GET['month'] ?? '';
            $branch = $_GET['branch'] ?? '';
            $branch = auth_scoped_branch($branch);
            $department = $_GET['department'] ?? '';
            echo json_encode($controller->getMonthlyReport($year, $month, $branch, $department));
            break;

        case 'dayAbsentees':
            auth_require_ajax_page('day-wise-absentees-report.php');
            $date = $_GET['date'] ?? '';
            $branch = auth_scoped_branch($_GET['branch'] ?? '');
            $department = $_GET['department'] ?? '';
            echo json_encode($controller->getDailyAbsenteesReport($date, $branch, $department));
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

?>
