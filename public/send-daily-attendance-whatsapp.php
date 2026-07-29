<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../src/controllers/WhatsAppController.php';

try {
    $controller = new WhatsAppController();
    $settingsResult = $controller->getSettings();
    $settings = $settingsResult['data'] ?? [];

    $configuredToken = trim((string)($settings['app_token'] ?? ''));
    $requestToken = trim((string)($_GET['token'] ?? ''));

    if ($configuredToken === '' || !hash_equals($configuredToken, $requestToken)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Token Error']);
        exit;
    }

    $date = trim((string)($_GET['date'] ?? ''));
    if ($date === '') {
        $date = date('Y-m-d');
    }

    $timestamp = strtotime($date);
    if ($timestamp === false) {
        echo json_encode(['success' => false, 'message' => 'Invalid date']);
        exit;
    }
    $date = date('Y-m-d', $timestamp);

    $department = trim((string)($_GET['department'] ?? 'ALL'));
    $phone = trim((string)($_GET['phone'] ?? ''));

    $branchesResult = $controller->getBranches();
    $branches = !empty($branchesResult['success']) ? ($branchesResult['data'] ?? []) : [];

    $result = $controller->sendDailyAttendanceAllBranches($date, $branches, $department, $phone);
    echo json_encode(array_merge($result, [
        'date' => $date,
        'department' => $department
    ]));
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

