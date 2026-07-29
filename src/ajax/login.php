<?php
session_start();

require_once __DIR__ . '/../controllers/UserController.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'POST' && $action === 'login') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    
    $userController = new UserController();
    $result = $userController->login($data);
    
    if ($result['success']) {
        // Set session variables
        $_SESSION['user_id'] = $result['user']['id'];
        $_SESSION['user_name'] = $result['user']['full_name'];
        $_SESSION['user_email'] = $result['user']['email'];
        $_SESSION['user_role'] = $result['user']['role'];
        $_SESSION['user_branch'] = $result['user']['branch'] ?? '';
        $_SESSION['username'] = $result['user']['username'];
    }
    
    http_response_code($result['success'] ? 200 : 401);
    echo json_encode($result);
    exit;
}

if ($method === 'POST' && $action === 'logout') {
    // Clear all session variables
    $_SESSION = [];
    
    // Destroy the session
    session_destroy();
    
    // Clear the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    echo json_encode(['success' => true, 'message' => 'Logged out successfully']);
    exit;
}

if ($method === 'GET' && $action === 'checkAuth') {
    $authenticated = isset($_SESSION['user_id']);
    echo json_encode([
        'authenticated' => $authenticated,
        'user' => $authenticated ? [
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'],
            'email' => $_SESSION['user_email'],
            'role' => $_SESSION['user_role'],
            'branch' => $_SESSION['user_branch'] ?? ''
        ] : null
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
?>
