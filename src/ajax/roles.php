<?php

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../helpers/Auth.php';
require_once __DIR__ . '/../controllers/RoleController.php';

$action = $_GET['action'] ?? '';

if ($action === 'active') {
    auth_require_ajax_page('users.php');
} else {
    auth_require_ajax_page('role-master.php');
}

$controller = new RoleController();

try {
    switch ($action) {
        case 'getAll':
            echo json_encode($controller->getAllRoles());
            break;

        case 'active':
            echo json_encode($controller->getActiveRoles());
            break;

        case 'getById':
            echo json_encode($controller->getRole($_GET['id'] ?? 0));
            break;

        case 'create':
            $data = json_decode(file_get_contents('php://input'), true) ?? [];
            echo json_encode($controller->createRole($data));
            break;

        case 'update':
            $data = json_decode(file_get_contents('php://input'), true) ?? [];
            echo json_encode($controller->updateRole($_GET['id'] ?? 0, $data));
            break;

        case 'delete':
            echo json_encode($controller->deleteRole($_GET['id'] ?? 0));
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

?>
