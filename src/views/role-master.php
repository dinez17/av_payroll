<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('role-master.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Role Master - Payroll System</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>Role Master</h2>
                <button class="btn btn-primary" onclick="openRoleModal()">Add Role</button>
            </section>

            <section class="employee-list">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Page Access</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="roleBody"></tbody>
                </table>
            </section>
        </main>
    </div>

    <div id="roleModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeRoleModal()">&times;</span>
            <h3 id="roleModalTitle">Create Role</h3>

            <form id="roleForm">
                <div class="form-row">
                    <div class="form-group">
                        <label>Role Name</label>
                        <input type="text" id="role_name" required>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select id="role_status" required>
                            <option value="Active" selected>Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Page Access</label>
                    <div id="rolePermissionList" class="checkbox-group"></div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="roleFormSubmitBtn">Create Role</button>
                    <button type="button" class="btn btn-secondary" onclick="closeRoleModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script src="/js/app.js"></script>
</body>
</html>
