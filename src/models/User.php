<?php

class User {
    private $db;
    private $roleModel;

    public function __construct($database) {
        $this->db = $database;
        $this->ensureUsersTable();
        require_once __DIR__ . '/Role.php';
        $this->roleModel = new Role($database);
    }

    private function ensureUsersTable() {
        $query = "CREATE TABLE IF NOT EXISTS users (
            id INT PRIMARY KEY AUTO_INCREMENT,
            full_name VARCHAR(100) NOT NULL,
            username VARCHAR(60) NOT NULL UNIQUE,
            email VARCHAR(120) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            branch VARCHAR(100) NULL,
            role VARCHAR(60) NOT NULL DEFAULT 'HR',
            status ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";

        $this->db->exec($query);

        try {
            $this->db->exec("ALTER TABLE users ADD COLUMN branch VARCHAR(100) NULL AFTER password_hash");
        } catch (Exception $e) {
            // Existing databases may already have the column.
        }

        try {
            $this->db->exec("ALTER TABLE users MODIFY role VARCHAR(60) NOT NULL DEFAULT 'HR'");
        } catch (Exception $e) {
            // Existing databases may already use a flexible role column.
        }
    }

    public function usernameOrEmailExists($username, $email) {
        $query = "SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$username, $email]);
        return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function usernameOrEmailExistsForOtherUser($username, $email, $id) {
        $query = "SELECT id FROM users WHERE (username = ? OR email = ?) AND id <> ? LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$username, $email, $id]);
        return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function authenticate($usernameOrEmail, $password) {
        $query = "SELECT id, full_name, username, email, password_hash, branch, role, status
                  FROM users
                  WHERE (username = ? OR email = ?) AND status = 'Active' LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$usernameOrEmail, $usernameOrEmail]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }

        // Return user without password hash
        unset($user['password_hash']);
        return $user;
    }

    public function createUser($data) {
        $query = "INSERT INTO users (full_name, username, email, password_hash, branch, role, status)
                  VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->db->prepare($query);
        $created = $stmt->execute([
            $data['full_name'],
            $data['username'],
            $data['email'],
            $data['password_hash'],
            $data['branch'],
            $data['role'] ?? 'HR',
            $data['status'] ?? 'Active'
        ]);

        if (!$created) {
            return false;
        }

        return (int)$this->db->lastInsertId();
    }

    public function getAllUsers($branch = '') {
        $query = "SELECT id, full_name, username, email, branch, role, status, created_at
                  FROM users";
        $params = [];

        if (trim((string)$branch) !== '') {
            $query .= " WHERE branch = ?";
            $params[] = trim((string)$branch);
        }

        $query .= " ORDER BY created_at DESC";

        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUserById($id) {
        $query = "SELECT id, full_name, username, email, branch, role, status, created_at
                  FROM users WHERE id = ? LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getFullUser($id) {
        $query = "SELECT id, full_name, username, email, password_hash, branch, role, status, created_at
                  FROM users WHERE id = ? LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getByEmail($email) {
        $query = "SELECT id FROM users WHERE email = ? LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateUser($id, $data) {
        $query = "UPDATE users
                  SET full_name = ?, username = ?, email = ?, branch = ?, role = ?, status = ?
                  WHERE id = ?";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            $data['full_name'],
            $data['username'],
            $data['email'],
            $data['branch'],
            $data['role'],
            $data['status'],
            $id
        ]);
    }

    public function branchExists($branch) {
        $query = "SELECT id FROM master_branches WHERE name = ? LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$branch]);
        return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function roleExists($role) {
        return $this->roleModel->roleExists($role);
    }

    public function updatePassword($id, $passwordHash) {
        $query = "UPDATE users SET password_hash = ? WHERE id = ?";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([$passwordHash, $id]);
    }

    public function deleteUser($id) {
        $query = "DELETE FROM users WHERE id = ?";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([$id]);
    }
}

?>
