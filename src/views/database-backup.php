<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('database-backup.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Backup & Restore - Payroll System</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>Database Backup & Restore</h2>
            </section>

            <section class="section" style="margin-bottom: 1rem;">
                <h3 style="margin-bottom: 0.8rem;">Create Backup</h3>
                <p style="margin-top:0; color:#566176;">Create a full SQL backup of the current database.</p>
                <button class="btn btn-primary" type="button" id="createBackupBtn">Create Backup Now</button>
            </section>

            <section class="section" style="margin-bottom: 1rem;">
                <h3 style="margin-bottom: 0.8rem;">Restore Database</h3>
                <p style="margin-top:0; color:#566176;">Upload a .sql file to restore. This will overwrite current data.</p>
                <form id="restoreForm" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                    <input type="file" id="restore_sql_file" name="sql_file" accept=".sql" required>
                    <button class="btn btn-danger" type="submit">Restore From SQL</button>
                </form>
            </section>

            <section class="section">
                <h3 style="margin-bottom: 0.8rem;">Available Backups</h3>
                <table class="table" id="backupTable">
                    <thead>
                        <tr>
                            <th>File Name</th>
                            <th>Size (KB)</th>
                            <th>Created At</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="backupTableBody">
                        <tr><td colspan="4">Loading backups...</td></tr>
                    </tbody>
                </table>
            </section>
        </main>
    </div>

    <script>
        function sizeToKb(value) {
            const bytes = Number(value || 0);
            return (bytes / 1024).toFixed(2);
        }

        async function loadBackups() {
            const tbody = document.getElementById('backupTableBody');
            tbody.innerHTML = '<tr><td colspan="4">Loading backups...</td></tr>';

            try {
                const response = await fetch('/ajax/databaseBackup.php?action=list');
                const result = await response.json();

                if (!result.success) {
                    tbody.innerHTML = `<tr><td colspan="4">${result.message || 'Failed to load backups'}</td></tr>`;
                    return;
                }

                const backups = Array.isArray(result.data) ? result.data : [];
                if (backups.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="4">No backup files found.</td></tr>';
                    return;
                }

                tbody.innerHTML = backups.map(item => `
                    <tr>
                        <td>${item.file_name}</td>
                        <td>${sizeToKb(item.size)}</td>
                        <td>${item.modified_at || ''}</td>
                        <td>
                            <a class="btn btn-sm btn-success" href="/ajax/databaseBackup.php?action=download&file=${encodeURIComponent(item.file_name)}">Download</a>
                        </td>
                    </tr>
                `).join('');
            } catch (error) {
                console.error('Error loading backups:', error);
                tbody.innerHTML = '<tr><td colspan="4">Failed to load backups.</td></tr>';
            }
        }

        document.getElementById('createBackupBtn').addEventListener('click', async function () {
            const btn = this;
            btn.disabled = true;
            const originalText = btn.textContent;
            btn.textContent = 'Creating...';

            try {
                const response = await fetch('/ajax/databaseBackup.php?action=create', {
                    method: 'POST'
                });
                const result = await response.json();

                if (result.success) {
                    alert(result.message || 'Backup created successfully');
                    loadBackups();
                } else {
                    alert(result.message || 'Failed to create backup');
                }
            } catch (error) {
                console.error('Error creating backup:', error);
                alert('Failed to create backup');
            } finally {
                btn.disabled = false;
                btn.textContent = originalText;
            }
        });

        document.getElementById('restoreForm').addEventListener('submit', async function (event) {
            event.preventDefault();

            const fileInput = document.getElementById('restore_sql_file');
            if (!fileInput.files || !fileInput.files[0]) {
                alert('Please choose a .sql file');
                return;
            }

            if (!confirm('This will replace existing data. Do you want to continue?')) {
                return;
            }

            const formData = new FormData();
            formData.append('sql_file', fileInput.files[0]);

            try {
                const response = await fetch('/ajax/databaseBackup.php?action=restore', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (result.success) {
                    alert((result.message || 'Database restored successfully') + '\nExecuted statements: ' + (result.data?.executed_statements ?? 0));
                    fileInput.value = '';
                } else {
                    alert(result.message || 'Failed to restore database');
                }
            } catch (error) {
                console.error('Error restoring database:', error);
                alert('Failed to restore database');
            }
        });

        loadBackups();
    </script>
</body>
</html>
