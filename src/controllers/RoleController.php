<?php

require_once __DIR__ . '/../models/Role.php';
require_once __DIR__ . '/../config/database.php';

class RoleController {
    private $role;

    public function __construct() {
        $database = new Database();
        $this->role = new Role($database->connect());
    }

    public function getAllRoles() {
        return [
            'success' => true,
            'data' => $this->role->getAllRoles(),
            'pages' => $this->role->getPageOptions()
        ];
    }

    public function getActiveRoles() {
        return ['success' => true, 'data' => $this->role->getActiveRoles()];
    }

    public function getRole($id) {
        $role = $this->role->getRoleById((int)$id);
        if (!$role) {
            return ['success' => false, 'message' => 'Role not found'];
        }
        return ['success' => true, 'data' => $role, 'pages' => $this->role->getPageOptions()];
    }

    public function createRole($data) {
        $name = trim((string)($data['name'] ?? ''));
        $status = $data['status'] ?? 'Active';
        $permissions = $data['permissions'] ?? [];

        if ($name === '') {
            return ['success' => false, 'message' => 'Role name is required'];
        }
        if (!in_array($status, ['Active', 'Inactive'], true)) {
            return ['success' => false, 'message' => 'Invalid status selected'];
        }
        if ($this->role->roleExists($name)) {
            return ['success' => false, 'message' => 'Role already exists'];
        }

        return $this->role->createRole([
            'name' => $name,
            'permissions' => $permissions,
            'status' => $status
        ])
            ? ['success' => true, 'message' => 'Role created successfully']
            : ['success' => false, 'message' => 'Failed to create role'];
    }

    public function updateRole($id, $data) {
        $id = (int)$id;
        $existing = $this->role->getRoleById($id);
        if (!$existing) {
            return ['success' => false, 'message' => 'Role not found'];
        }

        $name = trim((string)($data['name'] ?? ''));
        $status = $data['status'] ?? 'Active';
        $permissions = $data['permissions'] ?? [];

        if ($name === '') {
            return ['success' => false, 'message' => 'Role name is required'];
        }
        if ($existing['name'] === 'Admin' && $name !== 'Admin') {
            return ['success' => false, 'message' => 'Admin role name cannot be changed'];
        }
        if (!in_array($status, ['Active', 'Inactive'], true)) {
            return ['success' => false, 'message' => 'Invalid status selected'];
        }

        $other = $this->role->getRoleByName($name);
        if ($other && (int)$other['id'] !== $id) {
            return ['success' => false, 'message' => 'Role already exists'];
        }

        return $this->role->updateRole($id, [
            'name' => $name,
            'permissions' => $permissions,
            'status' => $existing['name'] === 'Admin' ? 'Active' : $status
        ])
            ? ['success' => true, 'message' => 'Role updated successfully']
            : ['success' => false, 'message' => 'Failed to update role'];
    }

    public function deleteRole($id) {
        $role = $this->role->getRoleById((int)$id);
        if (!$role) {
            return ['success' => false, 'message' => 'Role not found'];
        }
        if ($role['name'] === 'Admin') {
            return ['success' => false, 'message' => 'Admin role cannot be deleted'];
        }

        return $this->role->deleteRole((int)$id)
            ? ['success' => true, 'message' => 'Role deleted successfully']
            : ['success' => false, 'message' => 'Failed to delete role'];
    }
}

?>
