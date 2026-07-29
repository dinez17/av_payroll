<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('designation-master.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Designation Master - Payroll System</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main id="masterPage" data-master-type="designation" data-master-label="Designation">
            <section class="page-header">
                <h2>Designation Master</h2>
                <button class="btn btn-primary" onclick="openMasterModal()">Add Designation</button>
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
            <h3 id="masterModalTitle">Add Designation</h3>

            <form id="masterForm">
                <div class="form-group">
                    <label id="masterNameLabel">Designation Name</label>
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
