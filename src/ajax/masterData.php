<?php

header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../controllers/MasterController.php';
require_once __DIR__ . '/../helpers/Auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/AuditLogger.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$controller = new MasterController();
$database = new Database();
$auditLogger = new AuditLogger($database->connect());
$action = $_GET['action'] ?? '';
$type = $_GET['type'] ?? '';

$isAdmin = auth_is_admin();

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

try {
    switch ($action) {
        case 'getAll':
            $result = $controller->getAll($type);
            if ($type === 'branch' && !$isAdmin && !empty($result['success']) && is_array($result['data'] ?? null)) {
                $branch = auth_user_branch();
                $result['data'] = array_values(array_filter($result['data'], function ($row) use ($branch) {
                    return trim((string)($row['name'] ?? '')) === $branch;
                }));
            }
            echo json_encode($result);
            break;

        case 'create':
            if (!auth_can_access_page($type . '-master.php')) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Access denied. Admin only.']);
                break;
            }
            $payload = json_decode(file_get_contents('php://input'), true) ?? [];
            $result = $controller->create($type, $payload);
            echo json_encode($result);

            if (!empty($result['success'])) {
                $logAudit([
                    'module' => 'masters',
                    'action' => 'create',
                    'entity_type' => $type,
                    'description' => ucfirst($type) . ' master created',
                    'new_values' => $payload
                ]);
            }
            break;

        case 'update':
            if (!auth_can_access_page($type . '-master.php')) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Access denied. Admin only.']);
                break;
            }
            $id = $_GET['id'] ?? null;
            $payload = json_decode(file_get_contents('php://input'), true) ?? [];

            $beforeRecord = null;
            if ($id) {
                $all = $controller->getAll($type);
                if (!empty($all['success']) && is_array($all['data'] ?? null)) {
                    foreach ($all['data'] as $row) {
                        if ((string)($row['id'] ?? '') === (string)$id) {
                            $beforeRecord = $row;
                            break;
                        }
                    }
                }
            }

            $result = $controller->update($type, $id, $payload);
            echo json_encode($result);

            if (!empty($result['success'])) {
                $afterRecord = null;
                $allAfter = $controller->getAll($type);
                if (!empty($allAfter['success']) && is_array($allAfter['data'] ?? null)) {
                    foreach ($allAfter['data'] as $row) {
                        if ((string)($row['id'] ?? '') === (string)$id) {
                            $afterRecord = $row;
                            break;
                        }
                    }
                }

                $logAudit([
                    'module' => 'masters',
                    'action' => 'update',
                    'entity_type' => $type,
                    'entity_id' => $id,
                    'description' => ucfirst($type) . ' master updated',
                    'old_values' => $beforeRecord,
                    'new_values' => $afterRecord ?? $payload
                ]);
            }
            break;

        case 'delete':
            if (!auth_can_access_page($type . '-master.php')) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Access denied. Admin only.']);
                break;
            }
            $id = $_GET['id'] ?? null;

            $beforeRecord = null;
            if ($id) {
                $all = $controller->getAll($type);
                if (!empty($all['success']) && is_array($all['data'] ?? null)) {
                    foreach ($all['data'] as $row) {
                        if ((string)($row['id'] ?? '') === (string)$id) {
                            $beforeRecord = $row;
                            break;
                        }
                    }
                }
            }

            $result = $controller->delete($type, $id);
            echo json_encode($result);

            if (!empty($result['success'])) {
                $logAudit([
                    'module' => 'masters',
                    'action' => 'delete',
                    'entity_type' => $type,
                    'entity_id' => $id,
                    'description' => ucfirst($type) . ' master deleted',
                    'old_values' => $beforeRecord
                ]);
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        echo json_encode(['success' => false, 'message' => 'Name already exists']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

?>
