<?php

require_once __DIR__ . '/../models/MasterData.php';
require_once __DIR__ . '/../config/database.php';

class MasterController {
    private $master;

    public function __construct() {
        $database = new Database();
        $db = $database->connect();
        $this->master = new MasterData($db);
    }

    public function getAll($type) {
        $data = $this->master->getAll($type);
        return ['success' => true, 'data' => $data];
    }

    public function create($type, $payload) {
        $name = trim((string)($payload['name'] ?? ''));
        if ($name === '') {
            return ['success' => false, 'message' => 'Name is required'];
        }

        if ($type === 'branch') {
            $prefix = strtoupper(trim((string)($payload['code_prefix'] ?? '')));
            if ($prefix === '') {
                return ['success' => false, 'message' => 'Branch prefix is required'];
            }
            if (!preg_match('/^[A-Z0-9]{2,20}$/', $prefix)) {
                return ['success' => false, 'message' => 'Branch prefix must be 2-20 letters/numbers'];
            }
            $payload['code_prefix'] = $prefix;
        }

        $this->master->create($type, $payload);
        return ['success' => true, 'message' => ucfirst($type) . ' created successfully'];
    }

    public function update($type, $id, $payload) {
        $name = trim((string)($payload['name'] ?? ''));
        if ($name === '') {
            return ['success' => false, 'message' => 'Name is required'];
        }

        if (!$id) {
            return ['success' => false, 'message' => 'ID is required'];
        }

        if ($type === 'branch') {
            $prefix = strtoupper(trim((string)($payload['code_prefix'] ?? '')));
            if ($prefix === '') {
                return ['success' => false, 'message' => 'Branch prefix is required'];
            }
            if (!preg_match('/^[A-Z0-9]{2,20}$/', $prefix)) {
                return ['success' => false, 'message' => 'Branch prefix must be 2-20 letters/numbers'];
            }
            $payload['code_prefix'] = $prefix;
        }

        $this->master->update($type, (int)$id, $payload);
        return ['success' => true, 'message' => ucfirst($type) . ' updated successfully'];
    }

    public function delete($type, $id) {
        if (!$id) {
            return ['success' => false, 'message' => 'ID is required'];
        }

        $this->master->delete($type, (int)$id);
        return ['success' => true, 'message' => ucfirst($type) . ' deleted successfully'];
    }
}

?>
