<?php
session_start();

// Check if user is authenticated
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/../controllers/UserController.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/AuditLogger.php';

header('Content-Type: application/json');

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

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'POST' && $action === 'updateProfile') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $userController = new UserController();
    $beforeUser = $userController->getUser($_SESSION['user_id']);
    $result = $userController->updateProfile($_SESSION['user_id'], $data);
    
    if ($result['success']) {
        // Update session variables
        $_SESSION['user_name'] = $result['user']['full_name'];
        $_SESSION['user_email'] = $result['user']['email'];

        $logAudit([
            'module' => 'profile_settings',
            'action' => 'update_profile',
            'entity_type' => 'user_profile',
            'entity_id' => $_SESSION['user_id'],
            'description' => 'User profile updated',
            'old_values' => $beforeUser['data'] ?? null,
            'new_values' => $data
        ]);
    }
    
    http_response_code($result['success'] ? 200 : 400);
    echo json_encode($result);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
?>
