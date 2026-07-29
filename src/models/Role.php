<?php

class Role {
    private $db;

    public const PAGES = [
        'dashboard.php' => 'Dashboard',
        'employees.php' => 'Employees',
        'employee-details.php' => 'Employee Details',
        'attendance.php' => 'Attendance',
        'payroll.php' => 'Payroll Processing',
        'variable-pay-update.php' => 'Variable Pay',
        'loan-management.php' => 'Loan Management',
        'reports.php' => 'Reports Hub',
        'attendance-report.php' => 'Attendance Report',
        'day-wise-absentees-report.php' => 'Absentees Report',
        'payroll-report.php' => 'Payroll Report',
        'employee-report.php' => 'Employee Report',
        'salary-report.php' => 'Salary Structure Report',
        'esi-pf-report.php' => 'ESI/PF Report',
        'loan-report.php' => 'Loan Report',
        'bank-salary-report.php' => 'Bank Salary Report',
        'company-profile.php' => 'Company Profile',
        'statutory-settings.php' => 'Statutory Settings',
        'whatsapp-settings.php' => 'WhatsApp Settings',
        'database-backup.php' => 'Database Backup',
        'branch-master.php' => 'Branch Master',
        'department-master.php' => 'Department Master',
        'designation-master.php' => 'Designation Master',
        'users.php' => 'Users',
        'role-master.php' => 'Role Master',
        'audit-logs.php' => 'Audit Logs',
        'profile.php' => 'Profile'
    ];

    public function __construct($database) {
        $this->db = $database;
        $this->ensureTable();
    }

    private function ensureTable() {
        $this->db->exec("CREATE TABLE IF NOT EXISTS roles (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(60) NOT NULL UNIQUE,
            permissions TEXT NULL,
            status ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");

        $this->seedDefaults();
    }

    private function seedDefaults() {
        $allPages = array_keys(self::PAGES);
        $limitedPages = [
            'dashboard.php',
            'employees.php',
            'employee-details.php',
            'attendance.php',
            'payroll.php',
            'variable-pay-update.php',
            'reports.php',
            'attendance-report.php',
            'day-wise-absentees-report.php',
            'payroll-report.php',
            'employee-report.php',
            'salary-report.php',
            'esi-pf-report.php',
            'loan-report.php',
            'bank-salary-report.php',
            'profile.php'
        ];

        $defaults = [
            'Admin' => $allPages,
            'HR' => $limitedPages,
            'Manager' => ['dashboard.php', 'reports.php', 'attendance-report.php', 'day-wise-absentees-report.php', 'employee-report.php', 'profile.php']
        ];

        $stmt = $this->db->prepare("INSERT IGNORE INTO roles (name, permissions, status) VALUES (?, ?, 'Active')");
        foreach ($defaults as $name => $permissions) {
            $stmt->execute([$name, json_encode($permissions)]);
        }
    }

    public function getPageOptions() {
        $pages = [];
        foreach (self::PAGES as $key => $label) {
            $pages[] = ['key' => $key, 'label' => $label];
        }
        return $pages;
    }

    public function getAllRoles() {
        $stmt = $this->db->prepare("SELECT * FROM roles ORDER BY name ASC");
        $stmt->execute();
        return array_map([$this, 'normalizeRole'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function getActiveRoles() {
        $stmt = $this->db->prepare("SELECT * FROM roles WHERE status = 'Active' ORDER BY name ASC");
        $stmt->execute();
        return array_map([$this, 'normalizeRole'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function getRoleByName($name) {
        $stmt = $this->db->prepare("SELECT * FROM roles WHERE name = ? LIMIT 1");
        $stmt->execute([trim((string)$name)]);
        $role = $stmt->fetch(PDO::FETCH_ASSOC);
        return $role ? $this->normalizeRole($role) : null;
    }

    public function getRoleById($id) {
        $stmt = $this->db->prepare("SELECT * FROM roles WHERE id = ? LIMIT 1");
        $stmt->execute([(int)$id]);
        $role = $stmt->fetch(PDO::FETCH_ASSOC);
        return $role ? $this->normalizeRole($role) : null;
    }

    public function roleExists($name) {
        return (bool)$this->getRoleByName($name);
    }

    public function createRole($data) {
        $stmt = $this->db->prepare("INSERT INTO roles (name, permissions, status) VALUES (?, ?, ?)");
        return $stmt->execute([
            trim((string)$data['name']),
            json_encode($this->normalizePermissions($data['permissions'] ?? [])),
            $data['status'] ?? 'Active'
        ]);
    }

    public function updateRole($id, $data) {
        $existing = $this->getRoleById($id);
        if (!$existing) {
            return false;
        }

        $newName = trim((string)$data['name']);
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("UPDATE roles SET name = ?, permissions = ?, status = ? WHERE id = ?");
            $updated = $stmt->execute([
                $newName,
                json_encode($this->normalizePermissions($data['permissions'] ?? [])),
                $data['status'] ?? 'Active',
                (int)$id
            ]);

            if ($updated && $existing['name'] !== $newName) {
                $userStmt = $this->db->prepare("UPDATE users SET role = ? WHERE role = ?");
                $userStmt->execute([$newName, $existing['name']]);
            }

            $this->db->commit();
            return $updated;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function deleteRole($id) {
        $role = $this->getRoleById($id);
        if (!$role) {
            return false;
        }

        $userStmt = $this->db->prepare("SELECT COUNT(*) AS total FROM users WHERE role = ?");
        $userStmt->execute([$role['name']]);
        if ((int)($userStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0) > 0) {
            throw new Exception('Cannot delete role. Users are assigned to this role.');
        }

        $stmt = $this->db->prepare("DELETE FROM roles WHERE id = ?");
        return $stmt->execute([(int)$id]);
    }

    public function canAccess($roleName, $pageKey) {
        if ($roleName === 'Admin') {
            return true;
        }

        $role = $this->getRoleByName($roleName);
        if (!$role || $role['status'] !== 'Active') {
            return false;
        }

        return in_array($pageKey, $role['permissions'], true);
    }

    private function normalizeRole($role) {
        $role['permissions'] = $this->normalizePermissions(json_decode($role['permissions'] ?? '[]', true) ?: []);
        return $role;
    }

    private function normalizePermissions($permissions) {
        $allowed = array_keys(self::PAGES);
        return array_values(array_unique(array_filter((array)$permissions, function ($page) use ($allowed) {
            return in_array($page, $allowed, true);
        })));
    }
}

?>
