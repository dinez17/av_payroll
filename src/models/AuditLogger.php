<?php

class AuditLogger {
    private $db;

    public function __construct($database) {
        $this->db = $database;
        $this->ensureTable();
    }

    private function ensureTable() {
        $query = "CREATE TABLE IF NOT EXISTS audit_logs (
            id BIGINT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NULL,
            user_name VARCHAR(120) NULL,
            user_role VARCHAR(40) NULL,
            module VARCHAR(80) NOT NULL,
            action VARCHAR(80) NOT NULL,
            entity_type VARCHAR(80) NOT NULL,
            entity_id VARCHAR(80) NULL,
            description VARCHAR(255) NULL,
            old_values LONGTEXT NULL,
            new_values LONGTEXT NULL,
            metadata LONGTEXT NULL,
            ip_address VARCHAR(45) NULL,
            user_agent VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_audit_user (user_id),
            INDEX idx_audit_module (module),
            INDEX idx_audit_entity (entity_type, entity_id),
            INDEX idx_audit_created (created_at)
        )";

        $this->db->exec($query);
    }

    public function log(array $payload) {
        $stmt = $this->db->prepare("INSERT INTO audit_logs (
            user_id, user_name, user_role,
            module, action, entity_type, entity_id,
            description, old_values, new_values, metadata,
            ip_address, user_agent
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        return $stmt->execute([
            $payload['user_id'] ?? null,
            $payload['user_name'] ?? null,
            $payload['user_role'] ?? null,
            $payload['module'] ?? 'general',
            $payload['action'] ?? 'update',
            $payload['entity_type'] ?? 'unknown',
            isset($payload['entity_id']) ? (string)$payload['entity_id'] : null,
            $payload['description'] ?? null,
            $this->jsonEncode($payload['old_values'] ?? null),
            $this->jsonEncode($payload['new_values'] ?? null),
            $this->jsonEncode($payload['metadata'] ?? null),
            $payload['ip_address'] ?? null,
            $payload['user_agent'] ?? null
        ]);
    }

    public function getLogs(array $filters = []) {
        $whereData = $this->buildWhereClause($filters);

        $sql = "SELECT id, user_id, user_name, user_role, module, action, entity_type, entity_id,
                       description, old_values, new_values, metadata, ip_address, created_at
                FROM audit_logs
                {$whereData['where']}
                ORDER BY created_at DESC, id DESC
                LIMIT 500";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($whereData['params']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getLogsPaginated(array $filters = [], $page = 1, $pageSize = 25) {
        $page = max(1, (int)$page);
        $pageSize = max(1, min(100, (int)$pageSize));
        $offset = ($page - 1) * $pageSize;

        $whereData = $this->buildWhereClause($filters);

        $countSql = "SELECT COUNT(*) AS total FROM audit_logs {$whereData['where']}";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($whereData['params']);
        $total = (int)($countStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

        $sql = "SELECT id, user_id, user_name, user_role, module, action, entity_type, entity_id,
                       description, old_values, new_values, metadata, ip_address, created_at
                FROM audit_logs
                {$whereData['where']}
                ORDER BY created_at DESC, id DESC
                LIMIT {$pageSize} OFFSET {$offset}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($whereData['params']);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'rows' => $rows,
            'pagination' => [
                'page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_pages' => $pageSize > 0 ? (int)ceil($total / $pageSize) : 1
            ]
        ];
    }

    public function getLogsForExport(array $filters = [], $maxRows = 5000) {
        $maxRows = max(1, min(20000, (int)$maxRows));
        $whereData = $this->buildWhereClause($filters);

        $sql = "SELECT id, user_id, user_name, user_role, module, action, entity_type, entity_id,
                       description, old_values, new_values, metadata, ip_address, created_at
                FROM audit_logs
                {$whereData['where']}
                ORDER BY created_at DESC, id DESC
                LIMIT {$maxRows}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($whereData['params']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getFilterOptions() {
        $modules = $this->db->query("SELECT DISTINCT module FROM audit_logs WHERE module IS NOT NULL AND module <> '' ORDER BY module ASC")
            ->fetchAll(PDO::FETCH_COLUMN);
        $actions = $this->db->query("SELECT DISTINCT action FROM audit_logs WHERE action IS NOT NULL AND action <> '' ORDER BY action ASC")
            ->fetchAll(PDO::FETCH_COLUMN);
        $users = $this->db->query("SELECT DISTINCT user_id, user_name FROM audit_logs WHERE user_id IS NOT NULL ORDER BY user_name ASC")
            ->fetchAll(PDO::FETCH_ASSOC);

        return [
            'modules' => $modules,
            'actions' => $actions,
            'users' => $users
        ];
    }

    private function buildWhereClause(array $filters) {
        $conditions = [];
        $params = [];

        $module = trim((string)($filters['module'] ?? ''));
        if ($module !== '') {
            $conditions[] = 'module = ?';
            $params[] = $module;
        }

        $action = trim((string)($filters['action'] ?? ''));
        if ($action !== '') {
            $conditions[] = 'action = ?';
            $params[] = $action;
        }

        $userId = trim((string)($filters['user_id'] ?? ''));
        if ($userId !== '' && ctype_digit($userId)) {
            $conditions[] = 'user_id = ?';
            $params[] = (int)$userId;
        }

        $dateFrom = trim((string)($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $conditions[] = 'created_at >= ?';
            $params[] = $dateFrom . ' 00:00:00';
        }

        $dateTo = trim((string)($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $conditions[] = 'created_at <= ?';
            $params[] = $dateTo . ' 23:59:59';
        }

        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $conditions[] = '(user_name LIKE ? OR module LIKE ? OR action LIKE ? OR entity_type LIKE ? OR entity_id LIKE ? OR description LIKE ?)';
            for ($i = 0; $i < 6; $i++) {
                $params[] = '%' . $search . '%';
            }
        }

        $where = count($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        return [
            'where' => $where,
            'params' => $params
        ];
    }

    private function jsonEncode($value) {
        if ($value === null) {
            return null;
        }

        $sanitized = $this->maskSensitive($value);
        $encoded = json_encode($sanitized, JSON_UNESCAPED_UNICODE);
        return $encoded === false ? null : $encoded;
    }

    private function maskSensitive($value) {
        if (is_array($value)) {
            $output = [];
            foreach ($value as $key => $item) {
                $normalizedKey = strtolower((string)$key);
                if (in_array($normalizedKey, ['password', 'new_password', 'current_password', 'password_hash'], true)) {
                    $output[$key] = '***';
                    continue;
                }
                $output[$key] = $this->maskSensitive($item);
            }
            return $output;
        }

        return $value;
    }
}

?>
