<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Role.php';

function auth_start_session() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function auth_role_model() {
    static $roleModel = null;
    if ($roleModel === null) {
        $database = new Database();
        $roleModel = new Role($database->connect());
    }
    return $roleModel;
}

function auth_current_page() {
    return basename(parse_url($_SERVER['SCRIPT_NAME'] ?? '', PHP_URL_PATH) ?: '');
}

function auth_is_admin() {
    auth_start_session();
    return ($_SESSION['user_role'] ?? '') === 'Admin';
}

function auth_user_branch() {
    auth_start_session();
    return trim((string)($_SESSION['user_branch'] ?? ''));
}

function auth_can_access_page($pageKey) {
    auth_start_session();
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    if (auth_is_admin()) {
        return true;
    }
    if ($pageKey === 'profile.php') {
        return true;
    }
    return auth_role_model()->canAccess($_SESSION['user_role'] ?? '', $pageKey);
}

function auth_require_page($pageKey = null) {
    auth_start_session();
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        header('Location: /login.php');
        exit;
    }

    $pageKey = $pageKey ?: auth_current_page();
    if (!auth_can_access_page($pageKey)) {
        http_response_code(403);
        echo 'Access denied.';
        exit;
    }
}

function auth_require_ajax_page($pageKey) {
    auth_start_session();
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    if (!auth_can_access_page($pageKey)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied']);
        exit;
    }
}

function auth_scoped_branch($requestedBranch = '') {
    $requestedBranch = trim((string)$requestedBranch);
    if (auth_is_admin()) {
        return $requestedBranch === 'ALL' ? '' : $requestedBranch;
    }
    return auth_user_branch();
}

function auth_filter_branch_rows(array $rows, $branchField = 'branch') {
    if (auth_is_admin()) {
        return $rows;
    }
    $branch = auth_user_branch();
    return array_values(array_filter($rows, function ($row) use ($branch, $branchField) {
        return trim((string)($row[$branchField] ?? '')) === $branch;
    }));
}

function auth_can_access_employee($employeeId) {
    if (auth_is_admin()) {
        return true;
    }
    $employeeId = (int)$employeeId;
    if ($employeeId <= 0) {
        return false;
    }
    $database = new Database();
    $db = $database->connect();
    $stmt = $db->prepare("SELECT branch FROM employees WHERE id = ? LIMIT 1");
    $stmt->execute([$employeeId]);
    $employee = $stmt->fetch(PDO::FETCH_ASSOC);
    return $employee && trim((string)$employee['branch']) === auth_user_branch();
}

function auth_denied_ajax($message = 'Access denied') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

?>
