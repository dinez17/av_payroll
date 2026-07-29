<?php

header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../controllers/UserController.php';
require_once __DIR__ . '/../helpers/Auth.php';

auth_require_ajax_page('users.php');

$controller = new UserController();
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'getAll':
            echo json_encode($controller->getAllUsers(auth_scoped_branch('')));
            break;

        case 'getById':
            $id = $_GET['id'] ?? null;
            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'ID is required']);
            } else {
                $result = $controller->getUser($id);
                if (!auth_is_admin() && trim((string)($result['data']['branch'] ?? '')) !== auth_user_branch()) {
                    auth_denied_ajax('You can access users only within your branch');
                }
                echo json_encode($result);
            }
            break;

        case 'create':
            $data = json_decode(file_get_contents('php://input'), true);
            if (!auth_is_admin()) {
                $data['branch'] = auth_user_branch();
            }
            echo json_encode($controller->createUser($data ?? []));
            break;

        case 'update':
            $id = $_GET['id'] ?? null;
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'ID is required']);
            } else {
                $existing = $controller->getUser($id);
                if (!auth_is_admin() && trim((string)($existing['data']['branch'] ?? '')) !== auth_user_branch()) {
                    auth_denied_ajax('You can update users only within your branch');
                }
                if (!auth_is_admin()) {
                    $data['branch'] = auth_user_branch();
                }
                echo json_encode($controller->updateUser($id, $data ?? []));
            }
            break;

        case 'changePassword':
            $id = $_GET['id'] ?? null;
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'ID is required']);
            } else {
                $existing = $controller->getUser($id);
                if (!auth_is_admin() && trim((string)($existing['data']['branch'] ?? '')) !== auth_user_branch()) {
                    auth_denied_ajax('You can update users only within your branch');
                }
                echo json_encode($controller->changePassword($id, $data ?? []));
            }
            break;

        case 'delete':
            $id = $_GET['id'] ?? null;
            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'ID is required']);
            } else {
                $existing = $controller->getUser($id);
                if (!auth_is_admin() && trim((string)($existing['data']['branch'] ?? '')) !== auth_user_branch()) {
                    auth_denied_ajax('You can delete users only within your branch');
                }
                echo json_encode($controller->deleteUser($id));
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

?>
