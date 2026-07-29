<?php

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../helpers/Auth.php';
auth_require_ajax_page('statutory-settings.php');

require_once __DIR__ . '/../controllers/StatutoryRuleController.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/AuditLogger.php';

$controller = new StatutoryRuleController();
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

$action = $_GET['action'] ?? 'get';
$month = $_GET['month'] ?? date('n');
$year = $_GET['year'] ?? date('Y');

try {
    if ($action === 'get') {
        echo json_encode($controller->getRule($month, $year));
        exit;
    }

    if ($action === 'upsert') {
        $payload = json_decode(file_get_contents('php://input'), true) ?? [];
        $before = $controller->getRule($month, $year);
        $result = $controller->upsertRule($month, $year, $payload);
        echo json_encode($result);

        if (!empty($result['success'])) {
            $logAudit([
                'module' => 'payroll',
                'action' => 'update_statutory_rule',
                'entity_type' => 'statutory_rule',
                'entity_id' => ((int)$month) . '-' . ((int)$year),
                'description' => 'PF/ESI statutory rule updated for period',
                'old_values' => $before['data'] ?? null,
                'new_values' => $result['data'] ?? $payload,
                'metadata' => [
                    'month' => (int)$month,
                    'year' => (int)$year
                ]
            ]);
        }

        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
