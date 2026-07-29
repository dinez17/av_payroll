<?php

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../helpers/Auth.php';
require_once __DIR__ . '/../controllers/WhatsAppController.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/AuditLogger.php';

$controller = new WhatsAppController();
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
        // Do not block WhatsApp operations because audit logging failed.
    }
};

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'getSettings':
            auth_require_ajax_page('whatsapp-settings.php');
            echo json_encode($controller->getSettings());
            break;

        case 'account':
            auth_require_ajax_page('dashboard.php');
            echo json_encode($controller->getAccountDetails());
            break;

        case 'saveSettings':
            auth_require_ajax_page('whatsapp-settings.php');
            $payload = json_decode(file_get_contents('php://input'), true) ?? [];
            $result = $controller->updateSettings($payload);
            echo json_encode($result);

            if (!empty($result['success'])) {
                $logAudit([
                    'module' => 'whatsapp_settings',
                    'action' => 'update',
                    'entity_type' => 'whatsapp_settings',
                    'description' => 'WhatsApp settings updated',
                    'new_values' => array_merge($payload, ['authorization_token' => '********', 'app_token' => '********'])
                ]);
            }
            break;

        case 'sendAttendanceReport':
            auth_require_ajax_page('attendance-report.php');
            $payload = json_decode(file_get_contents('php://input'), true) ?? [];
            $year = $payload['year'] ?? '';
            $month = $payload['month'] ?? '';
            $branch = auth_scoped_branch($payload['branch'] ?? '');
            $department = $payload['department'] ?? '';
            $phone = trim((string)($payload['phone'] ?? ''));

            $result = $controller->sendAttendanceReport($year, $month, $branch, $department, $phone);
            echo json_encode($result);

            if (!empty($result['success'])) {
                $logAudit([
                    'module' => 'attendance',
                    'action' => 'send_whatsapp_report',
                    'entity_type' => 'attendance_report',
                    'description' => 'Attendance report sent through WhatsApp',
                    'metadata' => [
                        'year' => $year,
                        'month' => $month,
                        'branch' => $branch,
                        'department' => $department
                    ]
                ]);
            }
            break;

        case 'sendDailyAttendanceReport':
            auth_require_ajax_page('attendance.php');
            if (!auth_is_admin()) {
                auth_denied_ajax('WhatsApp attendance sending is available only for admins');
            }
            $payload = json_decode(file_get_contents('php://input'), true) ?? [];
            $date = $payload['date'] ?? '';
            $branch = auth_scoped_branch($payload['branch'] ?? '');
            $department = $payload['department'] ?? '';
            $phone = trim((string)($payload['phone'] ?? ''));

            $result = $controller->sendDailyAttendanceReport($date, $branch, $department, $phone);
            echo json_encode($result);

            if (!empty($result['success'])) {
                $logAudit([
                    'module' => 'attendance',
                    'action' => 'send_daily_whatsapp_report',
                    'entity_type' => 'attendance_report',
                    'entity_id' => $date,
                    'description' => 'Daily attendance report sent through WhatsApp',
                    'metadata' => [
                        'date' => $date,
                        'branch' => $branch,
                        'department' => $department
                    ]
                ]);
            }
            break;

        case 'sendDailyAttendanceAllBranches':
            auth_require_ajax_page('attendance.php');
            if (!auth_is_admin()) {
                auth_denied_ajax('WhatsApp attendance sending is available only for admins');
            }
            $payload = json_decode(file_get_contents('php://input'), true) ?? [];
            $date = $payload['date'] ?? '';
            $department = $payload['department'] ?? 'ALL';
            $phone = trim((string)($payload['phone'] ?? ''));

            $branchesResult = $controller->getBranches();
            $branches = !empty($branchesResult['success']) ? ($branchesResult['data'] ?? []) : [];

            $result = $controller->sendDailyAttendanceAllBranches($date, $branches, $department, $phone);
            echo json_encode($result);

            if (!empty($result['success'])) {
                $logAudit([
                    'module' => 'attendance',
                    'action' => 'send_all_branches_daily_whatsapp_report',
                    'entity_type' => 'attendance_report',
                    'entity_id' => $date,
                    'description' => 'All branches daily attendance report sent through WhatsApp',
                    'metadata' => [
                        'date' => $date,
                        'branches' => $branches,
                        'department' => $department
                    ]
                ]);
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

?>
