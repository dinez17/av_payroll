<?php
session_start();

header('Content-Type: application/json');

require_once __DIR__ . '/../helpers/Auth.php';
auth_require_ajax_page('company-profile.php');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/CompanyProfile.php';
require_once __DIR__ . '/../models/AuditLogger.php';

$database = new Database();
$db = $database->connect();
$companyProfile = new CompanyProfile($db);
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
        // Never break primary operation due to audit failure
    }
};

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'get';

if ($method === 'GET' && $action === 'get') {
    $profile = $companyProfile->getProfile();
    echo json_encode(['success' => true, 'data' => $profile]);
    exit;
}

if ($method === 'POST' && $action === 'update') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];

    $beforeProfile = $companyProfile->getProfile();

    $companyName = trim($data['company_name'] ?? '');
    $companyAddress = trim($data['company_address'] ?? '');
    $companyPhone = trim($data['company_phone'] ?? '');
    $companyEmail = trim($data['company_email'] ?? '');
    $companyWebsite = trim($data['company_website'] ?? '');

    if ($companyName === '' || $companyAddress === '') {
        echo json_encode(['success' => false, 'message' => 'Company name and address are required']);
        exit;
    }

    if ($companyEmail !== '' && !filter_var($companyEmail, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid company email']);
        exit;
    }

    $updated = $companyProfile->updateProfile([
        'company_name' => $companyName,
        'company_address' => $companyAddress,
        'company_phone' => $companyPhone,
        'company_email' => $companyEmail,
        'company_website' => $companyWebsite
    ]);

    if ($updated) {
        $profile = $companyProfile->getProfile();

        $logAudit([
            'module' => 'profile_settings',
            'action' => 'update_company_profile',
            'entity_type' => 'company_profile',
            'entity_id' => $profile['id'] ?? null,
            'description' => 'Company profile updated',
            'old_values' => $beforeProfile,
            'new_values' => [
                'company_name' => $companyName,
                'company_address' => $companyAddress,
                'company_phone' => $companyPhone,
                'company_email' => $companyEmail,
                'company_website' => $companyWebsite
            ]
        ]);

        echo json_encode(['success' => true, 'message' => 'Company profile updated successfully', 'data' => $profile]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Failed to update company profile']);
    exit;
}

if ($method === 'POST' && $action === 'uploadLogo') {
    $beforeProfile = $companyProfile->getProfile();

    if (!isset($_FILES['company_logo']) || $_FILES['company_logo']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'Please select a valid logo file']);
        exit;
    }

    $file = $_FILES['company_logo'];

    if ($file['size'] > 2 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'Logo must be 2MB or smaller']);
        exit;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowedMimes = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/jpg' => 'jpg',
        'image/webp' => 'webp'
    ];

    if (!isset($allowedMimes[$mimeType])) {
        echo json_encode(['success' => false, 'message' => 'Only PNG, JPG, or WEBP images are allowed']);
        exit;
    }

    $extension = $allowedMimes[$mimeType];
    $fileName = 'company_logo_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
    $uploadDir = __DIR__ . '/../../public/uploads/company/';

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        echo json_encode(['success' => false, 'message' => 'Failed to create upload directory']);
        exit;
    }

    $destination = $uploadDir . $fileName;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        echo json_encode(['success' => false, 'message' => 'Failed to upload logo']);
        exit;
    }

    $publicPath = '/uploads/company/' . $fileName;
    $updated = $companyProfile->updateLogo($publicPath);

    if (!$updated) {
        echo json_encode(['success' => false, 'message' => 'Failed to save logo path']);
        exit;
    }

    $profile = $companyProfile->getProfile();

    $logAudit([
        'module' => 'profile_settings',
        'action' => 'upload_company_logo',
        'entity_type' => 'company_profile',
        'entity_id' => $profile['id'] ?? null,
        'description' => 'Company logo updated',
        'old_values' => $beforeProfile,
        'new_values' => ['company_logo' => $publicPath]
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Company logo uploaded successfully',
        'data' => $profile
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
