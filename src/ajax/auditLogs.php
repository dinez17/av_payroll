<?php

session_start();

header('Content-Type: application/json');
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_ajax_page('audit-logs.php');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/AuditLogger.php';

$database = new Database();
$db = $database->connect();
$auditLogger = new AuditLogger($db);

$action = $_GET['action'] ?? 'list';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$pageSize = isset($_GET['page_size']) ? (int)$_GET['page_size'] : 25;

$filters = [
    'module' => $_GET['module'] ?? '',
    'action' => $_GET['audit_action'] ?? '',
    'user_id' => $_GET['user_id'] ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? '',
    'search' => $_GET['search'] ?? ''
];

$decodeJsonField = function ($value) {
    if ($value === null || $value === '') {
        return null;
    }

    $decoded = json_decode((string)$value, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        return $decoded;
    }

    return $value;
};

try {
    if ($action === 'filterOptions') {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => $auditLogger->getFilterOptions()]);
        exit;
    }

    if ($action === 'export') {
        $rows = $auditLogger->getLogsForExport($filters);

        $filename = 'audit_logs_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['Date Time', 'User', 'Role', 'Module', 'Action', 'Entity Type', 'Entity ID', 'Description', 'IP']);

        foreach ($rows as $row) {
            fputcsv($output, [
                $row['created_at'] ?? '',
                $row['user_name'] ?? '',
                $row['user_role'] ?? '',
                $row['module'] ?? '',
                $row['action'] ?? '',
                $row['entity_type'] ?? '',
                $row['entity_id'] ?? '',
                $row['description'] ?? '',
                $row['ip_address'] ?? ''
            ]);
        }

        fclose($output);
        exit;
    }

    $result = $auditLogger->getLogsPaginated($filters, $page, $pageSize);
    $rows = array_map(function ($row) use ($decodeJsonField) {
        $row['old_values'] = $decodeJsonField($row['old_values'] ?? null);
        $row['new_values'] = $decodeJsonField($row['new_values'] ?? null);
        $row['metadata'] = $decodeJsonField($row['metadata'] ?? null);
        return $row;
    }, $result['rows']);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'data' => $rows,
        'pagination' => $result['pagination']
    ]);
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
