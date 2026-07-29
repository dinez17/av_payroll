<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('attendance.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - Payroll System</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="report-page-compact attendance-page">
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>Daily Attendance</h2>
            </section>

            <section class="filter-section">
                <div class="form-group">
                    <label>Attendance Date</label>
                    <input type="date" id="attendance_date" onchange="autoLoadAttendanceGrid()" />
                </div>
                <div class="form-group">
                    <label>Branch</label>
                    <select id="attendance_branch" onchange="loadAttendanceDepartments()">
                        <option value="">Select Branch</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Department</label>
                    <select id="attendance_department" onchange="autoLoadAttendanceGrid()">
                        <option value="ALL">All Departments</option>
                    </select>
                </div>
                <div class="filter-buttons">
                    <button class="btn btn-success" id="saveAttendanceBtn" onclick="saveDailyAttendance()">Save</button>
                    <?php if (auth_is_admin()): ?>
                    <button class="btn btn-info" type="button" onclick="sendDailyAttendanceWhatsApp()">Send WhatsApp</button>
                    <button class="btn btn-primary" type="button" onclick="sendAllBranchesDailyAttendanceWhatsApp()">Send All Branches</button>
                    <?php endif; ?>
                </div>
            </section>

            <section class="filter-section attendance-search-section">
                <div class="form-group">
                    <label>Search Employee</label>
                    <input
                        type="text"
                        id="attendance_employee_search"
                        placeholder="Search by code, name, or designation"
                        oninput="applyAttendanceEmployeeSearchFilter()"
                    />
                </div>
            </section>

            <p class="attendance-page-help">Select date, branch, and optional department. Load records, update status, then Save.</p>

            <section id="attendanceSummary" class="report-summary" style="display:none;">
                <div class="summary-card"><h4>Total</h4><p id="attendance_total">0</p></div>
                <div class="summary-card"><h4>Present</h4><p id="attendance_present">0</p></div>
                <div class="summary-card"><h4>Absent</h4><p id="attendance_absent">0</p></div>
                <div class="summary-card"><h4>Half Day</h4><p id="attendance_half_day">0</p></div>
                <div class="summary-card"><h4>Leave</h4><p id="attendance_leave">0</p></div>
            </section>

            <section class="employee-list">
                <table id="attendanceTable" class="table">
                    <thead>
                        <tr>
                            <th data-sort-type="text">Code</th>
                            <th data-sort-type="text">Name</th>
                            <th data-sort-type="text">Designation</th>
                            <th data-sortable="false">
                                <div class="attendance-bulk-status">
                                    <span>Status</span>
                                    <div class="attendance-bulk-status-radios">
                                        <label><input type="radio" name="attendance_status_all" value="Present" onchange="setAllAttendanceStatus(this.value)"> Present</label>
                                        <label><input type="radio" name="attendance_status_all" value="Absent" onchange="setAllAttendanceStatus(this.value)"> Absent</label>
                                        <label><input type="radio" name="attendance_status_all" value="Half Day" onchange="setAllAttendanceStatus(this.value)"> Half Day</label>
                                        <label><input type="radio" name="attendance_status_all" value="Leave" onchange="setAllAttendanceStatus(this.value)"> Leave</label>
                                    </div>
                                </div>
                            </th>
                        </tr>
                    </thead>
                    <tbody id="attendanceBody"></tbody>
                </table>
            </section>
        </main>
    </div>

    <script src="/js/app.js"></script>
    <?php if (auth_is_admin()): ?>
    <script>
        function sendDailyAttendanceWhatsApp() {
            const date = document.getElementById('attendance_date')?.value || '';
            const branch = document.getElementById('attendance_branch')?.value || '';
            const department = document.getElementById('attendance_department')?.value || 'ALL';

            if (!date || !branch) {
                alert('Please select attendance date and branch');
                return;
            }

            fetch('../ajax/whatsapp.php?action=sendDailyAttendanceReport', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({date, branch, department})
            })
                .then(response => response.json())
                .then(result => {
                    if (!result.success) {
                        alert(result.message || 'Failed to send WhatsApp report');
                        return;
                    }

                    alert(result.message || 'Daily attendance report sent successfully');
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to send WhatsApp report');
                });
        }

        function sendAllBranchesDailyAttendanceWhatsApp() {
            const date = document.getElementById('attendance_date')?.value || '';
            const department = document.getElementById('attendance_department')?.value || 'ALL';

            if (!date) {
                alert('Please select attendance date');
                return;
            }

            fetch('../ajax/whatsapp.php?action=sendDailyAttendanceAllBranches', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({date, department})
            })
                .then(response => response.json())
                .then(result => {
                    if (!result.success) {
                        alert(result.message || 'Failed to send all branches WhatsApp report');
                        return;
                    }

                    alert(result.message || 'All branches daily attendance report sent successfully');
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to send all branches WhatsApp report');
                });
        }
    </script>
    <?php endif; ?>
</body>
</html>
