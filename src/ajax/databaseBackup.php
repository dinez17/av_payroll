<?php

session_start();

header('Content-Type: application/json');
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_ajax_page('database-backup.php');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/DatabaseBackup.php';
require_once __DIR__ . '/../models/AuditLogger.php';

$database = new Database();
$db = $database->connect();
$backupModel = new DatabaseBackup($db, __DIR__ . '/../../storage/db_backups');
$auditLogger = new AuditLogger($db);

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
        // Do not block primary operation
    }
};

$action = $_GET['action'] ?? 'list';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($action === 'download') {
        $file = $_GET['file'] ?? '';
        $path = $backupModel->getBackupFilePath($file);
        if (!$path) {
            http_response_code(404);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Backup file not found']);
            exit;
        }

        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    header('Content-Type: application/json');

    if ($method === 'GET' && $action === 'list') {
        echo json_encode([
            'success' => true,
            'data' => $backupModel->listBackups()
        ]);
        exit;
    }

    if ($method === 'POST' && $action === 'create') {
        $created = $backupModel->createBackup($_SESSION['user_name'] ?? 'Admin');

        $logAudit([
            'module' => 'database',
            'action' => 'backup_create',
            'entity_type' => 'database_backup',
            'entity_id' => $created['file_name'] ?? null,
            'description' => 'Database backup created',
            'metadata' => [
                'file_name' => $created['file_name'] ?? null,
                'size' => $created['size'] ?? null
            ]
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Database backup created successfully',
            'data' => $created
        ]);
        exit;
    }

    if ($method === 'POST' && $action === 'restore') {
        if (!isset($_FILES['sql_file']) || $_FILES['sql_file']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'message' => 'Please upload a valid SQL file']);
            exit;
        }

        $file = $_FILES['sql_file'];
        $name = (string)($file['name'] ?? '');
        $size = (int)($file['size'] ?? 0);

        if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'sql') {
            echo json_encode(['success' => false, 'message' => 'Only .sql files are allowed']);
            exit;
        }

        if ($size <= 0 || $size > 50 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'SQL file size must be between 1 byte and 50MB']);
            exit;
        }

        $result = $backupModel->restoreFromSqlFile($file['tmp_name']);

        $logAudit([
            'module' => 'database',
            'action' => 'backup_restore',
            'entity_type' => 'database_restore',
            'entity_id' => $name,
            'description' => 'Database restored from SQL file',
            'metadata' => [
                'file_name' => $name,
                'size' => $size,
                'executed_statements' => $result['executed_statements'] ?? 0
            ]
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Database restored successfully',
            'data' => $result
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid request']);
} catch (Throwable $e) {
    if (!headers_sent()) {
        header('Content-Type: application/json');
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

?>
