<?php

class MasterData {
    private $db;

    private $typeMap = [
        'branch' => ['table' => 'master_branches', 'employee_field' => 'branch'],
        'department' => ['table' => 'master_departments', 'employee_field' => 'department'],
        'designation' => ['table' => 'master_designations', 'employee_field' => 'designation']
    ];

    public function __construct($database) {
        $this->db = $database;
        $this->ensureTables();
        $this->ensureBranchPrefixColumn();
        $this->seedFromEmployees();
    }

    private function ensureTables() {
        $this->db->exec("CREATE TABLE IF NOT EXISTS master_branches (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL UNIQUE,
            code_prefix VARCHAR(20) NULL UNIQUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");

        $this->db->exec("CREATE TABLE IF NOT EXISTS master_departments (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL UNIQUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");

        $this->db->exec("CREATE TABLE IF NOT EXISTS master_designations (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL UNIQUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
    }

    private function ensureBranchPrefixColumn() {
        try {
            $this->db->exec("ALTER TABLE master_branches ADD COLUMN code_prefix VARCHAR(20) NULL UNIQUE AFTER name");
        } catch (Exception $e) {
            // Ignore duplicate column/index errors for existing databases
        }
    }

    private function seedFromEmployees() {
        try {
            foreach ($this->typeMap as $config) {
                $table = $config['table'];
                $employeeField = $config['employee_field'];

                $query = "INSERT IGNORE INTO {$table} (name)
                          SELECT DISTINCT TRIM({$employeeField})
                          FROM employees
                          WHERE {$employeeField} IS NOT NULL
                            AND TRIM({$employeeField}) <> ''";
                $this->db->exec($query);
            }
        } catch (Exception $e) {
            // Ignore seed issues to avoid breaking master operations
        }
    }

    private function getConfig($type) {
        $type = strtolower(trim((string)$type));
        if (!isset($this->typeMap[$type])) {
            throw new Exception('Invalid master type');
        }
        return $this->typeMap[$type];
    }

    public function getAll($type) {
        $config = $this->getConfig($type);

        $employeeField = $config['employee_field'];
        $prefixSelect = $type === 'branch' ? ', m.code_prefix' : '';
        $prefixGroup = $type === 'branch' ? ', m.code_prefix' : '';
        $stmt = $this->db->prepare("SELECT m.id, m.name{$prefixSelect}, m.created_at, m.updated_at, COUNT(e.id) AS employee_count
            FROM {$config['table']} m
            LEFT JOIN employees e ON e.{$employeeField} = m.name
            GROUP BY m.id, m.name{$prefixGroup}, m.created_at, m.updated_at
            ORDER BY m.name ASC");

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($type, $payload) {
        $config = $this->getConfig($type);
        $name = trim((string)($payload['name'] ?? ''));

        if ($type === 'branch') {
            $codePrefix = trim((string)($payload['code_prefix'] ?? ''));
            $stmt = $this->db->prepare("INSERT INTO {$config['table']} (name, code_prefix) VALUES (?, ?)");
            return $stmt->execute([$name, $codePrefix === '' ? null : strtoupper($codePrefix)]);
        }

        $stmt = $this->db->prepare("INSERT INTO {$config['table']} (name) VALUES (?)");
        return $stmt->execute([$name]);
    }

    public function update($type, $id, $payload) {
        $config = $this->getConfig($type);
        $name = trim((string)($payload['name'] ?? ''));

        $currentStmt = $this->db->prepare("SELECT name, code_prefix FROM {$config['table']} WHERE id = ? LIMIT 1");
        $currentStmt->execute([$id]);
        $current = $currentStmt->fetch(PDO::FETCH_ASSOC);

        if (!$current) {
            throw new Exception(ucfirst($type) . ' not found');
        }

        $oldName = $current['name'];
        $employeeField = $config['employee_field'];

        $this->db->beginTransaction();
        try {
            if ($type === 'branch') {
                $codePrefix = trim((string)($payload['code_prefix'] ?? ''));
                $stmt = $this->db->prepare("UPDATE {$config['table']} SET name = ?, code_prefix = ? WHERE id = ?");
                $stmt->execute([$name, $codePrefix === '' ? null : strtoupper($codePrefix), $id]);
            } else {
                $stmt = $this->db->prepare("UPDATE {$config['table']} SET name = ? WHERE id = ?");
                $stmt->execute([$name, $id]);
            }

            $employeeStmt = $this->db->prepare("UPDATE employees SET {$employeeField} = ? WHERE {$employeeField} = ?");
            $employeeStmt->execute([$name, $oldName]);

            if ($type === 'branch') {
                $userStmt = $this->db->prepare("UPDATE users SET branch = ? WHERE branch = ?");
                $userStmt->execute([$name, $oldName]);
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function delete($type, $id) {
        $config = $this->getConfig($type);

        $itemStmt = $this->db->prepare("SELECT name FROM {$config['table']} WHERE id = ? LIMIT 1");
        $itemStmt->execute([$id]);
        $item = $itemStmt->fetch(PDO::FETCH_ASSOC);

        if (!$item) {
            throw new Exception(ucfirst($type) . ' not found');
        }

        $employeeField = $config['employee_field'];
        $countStmt = $this->db->prepare("SELECT COUNT(*) AS total FROM employees WHERE {$employeeField} = ?");
        $countStmt->execute([$item['name']]);
        $count = (int)($countStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

        if ($count > 0) {
            throw new Exception('Cannot delete ' . strtolower($type) . '. Employees are assigned to this ' . strtolower($type) . '.');
        }

        if ($type === 'branch') {
            $userCountStmt = $this->db->prepare("SELECT COUNT(*) AS total FROM users WHERE branch = ?");
            $userCountStmt->execute([$item['name']]);
            $userCount = (int)($userCountStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

            if ($userCount > 0) {
                throw new Exception('Cannot delete branch. Users are assigned to this branch.');
            }
        }

        $stmt = $this->db->prepare("DELETE FROM {$config['table']} WHERE id = ?");
        return $stmt->execute([$id]);
    }
}

?>
