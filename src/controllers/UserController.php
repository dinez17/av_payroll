<?php

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../config/database.php';

class UserController {
    private $user;

    public function __construct() {
        $database = new Database();
        $db = $database->connect();
        $this->user = new User($db);
    }

    public function createUser($data) {
        $fullName = trim($data['full_name'] ?? '');
        $username = trim($data['username'] ?? '');
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';
        $branch = trim($data['branch'] ?? '');
        $role = $data['role'] ?? 'HR';
        $status = $data['status'] ?? 'Active';

        if ($fullName === '' || $username === '' || $email === '' || $password === '' || ($role !== 'Admin' && $branch === '')) {
            return ['success' => false, 'message' => 'All required fields must be filled'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email address'];
        }

        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'Password must be at least 6 characters'];
        }

        if (!$this->user->roleExists($role)) {
            return ['success' => false, 'message' => 'Invalid role selected'];
        }

        if (!in_array($status, ['Active', 'Inactive'], true)) {
            return ['success' => false, 'message' => 'Invalid status selected'];
        }

        if ($branch !== '' && !$this->user->branchExists($branch)) {
            return ['success' => false, 'message' => 'Invalid branch selected'];
        }

        if ($this->user->usernameOrEmailExists($username, $email)) {
            return ['success' => false, 'message' => 'Username or email already exists'];
        }

        $userId = $this->user->createUser([
            'full_name' => $fullName,
            'username' => $username,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'branch' => $branch,
            'role' => $role,
            'status' => $status
        ]);

        if ($userId) {
            return ['success' => true, 'message' => 'User created successfully', 'user_id' => $userId];
        }

        return ['success' => false, 'message' => 'Failed to create user'];
    }

    public function getAllUsers($branch = '') {
        $users = $this->user->getAllUsers($branch);
        return ['success' => true, 'data' => $users];
    }

    public function getUser($id) {
        $id = (int)$id;
        if ($id <= 0) {
            return ['success' => false, 'message' => 'Invalid user id'];
        }

        $user = $this->user->getUserById($id);
        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }

        return ['success' => true, 'data' => $user];
    }

    public function updateUser($id, $data) {
        $id = (int)$id;
        if ($id <= 0) {
            return ['success' => false, 'message' => 'Invalid user id'];
        }

        $existing = $this->user->getUserById($id);
        if (!$existing) {
            return ['success' => false, 'message' => 'User not found'];
        }

        $fullName = trim($data['full_name'] ?? '');
        $username = trim($data['username'] ?? '');
        $email = trim($data['email'] ?? '');
        $branch = trim($data['branch'] ?? '');
        $role = $data['role'] ?? 'HR';
        $status = $data['status'] ?? 'Active';

        if ($fullName === '' || $username === '' || $email === '' || ($role !== 'Admin' && $branch === '')) {
            return ['success' => false, 'message' => 'All required fields must be filled'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email address'];
        }

        if (!$this->user->roleExists($role)) {
            return ['success' => false, 'message' => 'Invalid role selected'];
        }

        if (!in_array($status, ['Active', 'Inactive'], true)) {
            return ['success' => false, 'message' => 'Invalid status selected'];
        }

        if ($branch !== '' && !$this->user->branchExists($branch)) {
            return ['success' => false, 'message' => 'Invalid branch selected'];
        }

        if ($this->user->usernameOrEmailExistsForOtherUser($username, $email, $id)) {
            return ['success' => false, 'message' => 'Username or email already exists'];
        }

        $updated = $this->user->updateUser($id, [
            'full_name' => $fullName,
            'username' => $username,
            'email' => $email,
            'branch' => $branch,
            'role' => $role,
            'status' => $status
        ]);

        if ($updated) {
            return ['success' => true, 'message' => 'User updated successfully'];
        }

        return ['success' => false, 'message' => 'Failed to update user'];
    }

    public function changePassword($id, $data) {
        $id = (int)$id;
        if ($id <= 0) {
            return ['success' => false, 'message' => 'Invalid user id'];
        }

        $existing = $this->user->getUserById($id);
        if (!$existing) {
            return ['success' => false, 'message' => 'User not found'];
        }

        $password = $data['password'] ?? '';
        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'Password must be at least 6 characters'];
        }

        $updated = $this->user->updatePassword($id, password_hash($password, PASSWORD_DEFAULT));
        if ($updated) {
            return ['success' => true, 'message' => 'Password changed successfully'];
        }

        return ['success' => false, 'message' => 'Failed to change password'];
    }

    public function deleteUser($id) {
        $id = (int)$id;
        if ($id <= 0) {
            return ['success' => false, 'message' => 'Invalid user id'];
        }

        $existing = $this->user->getUserById($id);
        if (!$existing) {
            return ['success' => false, 'message' => 'User not found'];
        }

        if ($this->user->deleteUser($id)) {
            return ['success' => true, 'message' => 'User deleted successfully'];
        }

        return ['success' => false, 'message' => 'Failed to delete user'];
    }

    public function login($data) {
        $usernameOrEmail = trim($data['username'] ?? '');
        $password = $data['password'] ?? '';

        if ($usernameOrEmail === '' || $password === '') {
            return ['success' => false, 'message' => 'Username/Email and password are required'];
        }

        $user = $this->user->authenticate($usernameOrEmail, $password);

        if (!$user) {
            return ['success' => false, 'message' => 'Invalid username, email, or password'];
        }

        return ['success' => true, 'message' => 'Login successful', 'user' => $user];
    }

    public function updateProfile($userId, $data) {
        $userId = (int)$userId;
        if ($userId <= 0) {
            return ['success' => false, 'message' => 'Invalid user id'];
        }

        $existing = $this->user->getUserById($userId);
        if (!$existing) {
            return ['success' => false, 'message' => 'User not found'];
        }

        $fullName = trim($data['full_name'] ?? '');
        $email = trim($data['email'] ?? '');
        $currentPassword = $data['current_password'] ?? '';
        $newPassword = $data['new_password'] ?? '';

        if ($fullName === '' || $email === '') {
            return ['success' => false, 'message' => 'All required fields must be filled'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email address'];
        }

        // If changing password, verify current password
        if (!empty($newPassword)) {
            if (strlen($newPassword) < 6) {
                return ['success' => false, 'message' => 'New password must be at least 6 characters'];
            }

            $fullUserData = $this->user->getUserById($userId);
            $userWithPassword = $this->user->getFullUser($userId);
            
            if (!$userWithPassword || !password_verify($currentPassword, $userWithPassword['password_hash'])) {
                return ['success' => false, 'message' => 'Current password is incorrect'];
            }
        }

        // Check if email is being changed to an existing one
        if ($email !== $existing['email']) {
            $checkEmail = $this->user->getByEmail($email);
            if ($checkEmail) {
                return ['success' => false, 'message' => 'Email already in use'];
            }
        }

        // Update user
        $updateData = [
            'full_name' => $fullName,
            'username' => $existing['username'], // Keep username unchanged
            'email' => $email,
            'branch' => $existing['branch'] ?? '',
            'role' => $existing['role'],
            'status' => $existing['status']
        ];

        $updated = $this->user->updateUser($userId, $updateData);

        // Update password if provided
        if (!empty($newPassword)) {
            $this->user->updatePassword($userId, password_hash($newPassword, PASSWORD_DEFAULT));
        }

        if ($updated) {
            // Return updated user data
            $updatedUser = $this->user->getUserById($userId);
            return ['success' => true, 'message' => 'Profile updated successfully', 'user' => $updatedUser];
        }

        return ['success' => false, 'message' => 'Failed to update profile'];
    }
}

?>
