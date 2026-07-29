<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('day-wise-absentees-report.php');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/CompanyProfile.php';

$companyNameForPrint = 'Company Name';
try {
    $database = new Database();
    $companyProfile = new CompanyProfile($database->connect());
    $companyData = $companyProfile->getProfile();
    if (!empty($companyData['company_name'])) {
        $companyNameForPrint = (string)$companyData['company_name'];
    }
} catch (Throwable $e) {
    // Keep the report usable even if company profile cannot be loaded.
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absentees Report - Payroll System</title>
    <link rel="stylesheet" href="/css/style.css">
    <style>
        .report-title-header {
            text-align: center;
            margin: 0 0 1rem;
        }

        .report-title-header h3 {
            margin: 0;
        }

        .report-title-header p {
            margin: 0.35rem 0 0;
            color: #555;
        }

        @media print {
            .navbar,
            .report-filters,
            .report-actions,
            .page-header {
                display: none !important;
            }
        }
    </style>
</head>
<body class="report-page-compact">
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>Absentees Report</h2>
                <div class="report-actions">
                    <button class="btn btn-secondary" onclick="window.print()">Print</button>
                </div>
            </section>

            <section class="report-filters">
                <div class="form-row">
                    <div class="form-group">
                        <label>Date</label>
                        <input type="date" id="absentee_report_date" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Branch</label>
                        <select id="absentee_report_branch" onchange="loadAbsenteeDepartments()">
                            <option value="ALL">All Branches</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Department</label>
                        <select id="absentee_report_department">
                            <option value="ALL">All Departments</option>
                        </select>
                    </div>
                    <div class="filter-buttons">
                        <button class="btn btn-primary" onclick="loadDayWiseAbsenteesReport()">Generate Report</button>
                    </div>
                </div>
            </section>

            <section class="report-title-header" id="absenteeReportTitleHeader">
                <h3><?php echo htmlspecialchars($companyNameForPrint); ?></h3>
                <p id="absenteeReportPeriod">Absentees Report</p>
            </section>

            <section class="report-summary" id="absenteeReportSummary" style="display:none;">
                <div class="summary-card">
                    <h4>Total Absentees</h4>
                    <p id="absentee_total">0</p>
                </div>
            </section>

            <section class="report-section">
                <table id="absenteeReportTable" class="table" style="display:none;">
                    <thead>
                        <tr>
                            <th>Employee Code</th>
                            <th>Name</th>
                            <th>Branch</th>
                            <th>Department</th>
                            <th>Designation</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody id="absenteeReportBody"></tbody>
                </table>
                <div id="absenteeNoDataMessage" style="text-align:center; padding:2rem; color:#999;">
                    Select filters and click "Generate Report" to view absentees.
                </div>
            </section>
        </main>
    </div>

    <script src="/js/app.js"></script>
    <script>
        function loadAbsenteeBranches() {
            fetch('../ajax/updateAttendance.php?action=branches')
                .then(response => response.json())
                .then(data => {
                    const branchSelect = document.getElementById('absentee_report_branch');
                    branchSelect.innerHTML = '<option value="ALL">All Branches</option>';
                    if (data.success && Array.isArray(data.data)) {
                        data.data.forEach(branch => {
                            const option = document.createElement('option');
                            option.value = branch;
                            option.textContent = branch;
                            branchSelect.appendChild(option);
                        });
                        if (data.data.length === 1) {
                            branchSelect.value = data.data[0];
                        }
                    }
                    loadAbsenteeDepartments();
                })
                .catch(error => console.error('Error loading branches:', error));
        }

        function loadAbsenteeDepartments() {
            const branch = document.getElementById('absentee_report_branch').value || 'ALL';
            fetch(`../ajax/updateAttendance.php?action=departments&branch=${encodeURIComponent(branch)}`)
                .then(response => response.json())
                .then(data => {
                    const deptSelect = document.getElementById('absentee_report_department');
                    deptSelect.innerHTML = '<option value="ALL">All Departments</option>';
                    if (data.success && Array.isArray(data.data)) {
                        data.data.forEach(dept => {
                            const option = document.createElement('option');
                            option.value = dept;
                            option.textContent = dept;
                            deptSelect.appendChild(option);
                        });
                    }
                })
                .catch(error => console.error('Error loading departments:', error));
        }

        function formatReportDate(dateValue) {
            if (!dateValue) return '';
            const parts = dateValue.split('-');
            if (parts.length !== 3) return dateValue;
            return `${parts[2]}/${parts[1]}/${parts[0]}`;
        }

        function loadDayWiseAbsenteesReport() {
            const date = document.getElementById('absentee_report_date').value;
            const branch = document.getElementById('absentee_report_branch').value || 'ALL';
            const department = document.getElementById('absentee_report_department').value || 'ALL';

            if (!date) {
                alert('Please select date');
                return;
            }

            fetch(`../ajax/updateAttendance.php?action=dayAbsentees&date=${encodeURIComponent(date)}&branch=${encodeURIComponent(branch)}&department=${encodeURIComponent(department)}`)
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        alert(data.message || 'Failed to load report');
                        return;
                    }
                    displayDayWiseAbsenteesReport(data.data || {});
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading report');
                });
        }

        function displayDayWiseAbsenteesReport(data) {
            const rows = Array.isArray(data.records) ? data.records : [];
            const tbody = document.getElementById('absenteeReportBody');
            const table = document.getElementById('absenteeReportTable');
            const noData = document.getElementById('absenteeNoDataMessage');
            const summary = document.getElementById('absenteeReportSummary');
            const period = document.getElementById('absenteeReportPeriod');

            document.getElementById('absentee_total').textContent = rows.length;
            summary.style.display = 'grid';

            const branchLabel = data.branch && data.branch !== 'ALL' ? data.branch : 'All Branches';
            const departmentLabel = data.department && data.department !== 'ALL' ? data.department : 'All Departments';
            period.textContent = `Absentees Report - ${formatReportDate(data.date)} | Branch: ${branchLabel} | Department: ${departmentLabel}`;

            if (!rows.length) {
                tbody.innerHTML = '';
                table.style.display = 'none';
                noData.style.display = 'block';
                noData.textContent = 'No absentees found for selected filters.';
                return;
            }

            tbody.innerHTML = rows.map(row => `
                <tr>
                    <td>${row.employee_code || ''}</td>
                    <td>${row.name || ''}</td>
                    <td>${row.branch || ''}</td>
                    <td>${row.department || ''}</td>
                    <td>${row.designation || ''}</td>
                    <td>${row.remarks || ''}</td>
                </tr>
            `).join('');

            table.style.display = 'table';
            noData.style.display = 'none';
        }

        document.addEventListener('DOMContentLoaded', function () {
            loadAbsenteeBranches();
        });
    </script>
</body>
</html>
