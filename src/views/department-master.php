<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('department-master.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Department Master - Payroll System</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main id="masterPage" data-master-type="department" data-master-label="Department">
            <section class="page-header">
                <h2>Department Master</h2>
                <button class="btn btn-primary" onclick="openMasterModal()">Add Department</button>
            </section>

            <section class="employee-list">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Employees</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="masterBody"></tbody>
                </table>
            </section>
        </main>
    </div>

    <div id="masterModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeMasterModal()">&times;</span>
            <h3 id="masterModalTitle">Add Department</h3>

            <form id="masterForm">
                <div class="form-group">
                    <label id="masterNameLabel">Department Name</label>
                    <input type="text" id="master_name" required>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="masterSubmitBtn">Save</button>
                    <button type="button" class="btn btn-secondary" onclick="closeMasterModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script src="/js/app.js"></script>
</body>
</html>
