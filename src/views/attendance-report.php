<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('attendance-report.php');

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
    // Fallback to default title when profile cannot be loaded.
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Report - Payroll System</title>
    <link rel="stylesheet" href="/css/style.css">
    <style>
        .report-table {
            font-size: 0.85rem;
            overflow-x: auto;
            max-width: 100%;
        }

        .report-table table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .report-table th, 
        .report-table td {
            padding: 0.5rem;
            border: 1px solid #ddd;
            text-align: center;
        }

        .report-table th {
            background-color: #667eea;
            color: white;
            font-weight: 600;
        }

        .report-table tbody tr:hover {
            background-color: #f8f9fa;
        }

        .status-cell {
            font-weight: 600;
            border-radius: 4px;
            padding: 0.4rem 0.6rem;
        }

        .status-present {
            background-color: #d4edda;
            color: #155724;
        }

        .status-absent {
            background-color: #f8d7da;
            color: #721c24;
        }

        .status-half-day {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-leave {
            background-color: #e2e3e5;
            color: #383d41;
        }

        .status-no-record {
            background-color: #e9ecef;
            color: #666;
            font-size: 0.8rem;
        }

        .employee-info {
            text-align: left;
            font-weight: 500;
        }

        .date-header {
            writing-mode: vertical-rl;
            transform: rotate(180deg);
            white-space: nowrap;
            max-width: 40px;
        }

        .report-container {
            overflow-x: auto;
        }

        .month-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .summary-stat {
            background-color: #f8f9fa;
            padding: 1rem;
            border-radius: 6px;
            border-left: 4px solid #667eea;
        }

        .summary-stat h5 {
            margin: 0 0 0.5rem 0;
            color: #666;
            font-size: 0.9rem;
        }

        .summary-stat p {
            margin: 0;
            font-size: 1.8rem;
            font-weight: 600;
            color: #667eea;
        }

        .print-btn {
            margin-top: 1.5rem;
        }

        .print-report-header {
            display: none;
            text-align: center;
            margin: 0 0 1rem;
        }

        .print-report-header h1 {
            margin: 0;
            font-size: 1.3rem;
        }

        .print-report-header p {
            margin: 0.25rem 0 0;
            font-size: 0.95rem;
            color: #333;
        }

        @media print {
            .navbar,
            .filter-section,
            .btn,
            .report-actions,
            .print-btn,
            #noDataMessage {
                display: none !important;
            }

            body {
                background-color: white !important;
            }

            .container {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            main {
                display: block !important;
                box-shadow: none !important;
                margin: 0 !important;
                padding: 0 !important;
                background: white !important;
            }

            .print-report-header {
                display: block !important;
                margin-bottom: 0.75rem;
            }

            #reportSummary {
                display: grid !important;
            }

            #reportContent {
                display: block !important;
            }

            .report-container {
                overflow-x: visible !important;
            }

            #reportTable {
                display: table !important;
                width: 100% !important;
            }

            #reportTable th,
            #reportTable td {
                font-size: 11px;
                padding: 4px;
            }

            .date-header {
                writing-mode: horizontal-tb;
                transform: none;
                max-width: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>Attendance Report</h2>
            </section>

            <section class="print-report-header" id="printReportHeader">
                <h1><?php echo htmlspecialchars($companyNameForPrint); ?></h1>
                <p id="printReportPeriod">Attendance Report</p>
            </section>

            <section class="filter-section">
                <div class="form-group">
                    <label>Year</label>
                    <select id="report_year">
                        <option value="">Select Year</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Month</label>
                    <select id="report_month">
                        <option value="">Select Month</option>
                        <option value="1">January</option>
                        <option value="2">February</option>
                        <option value="3">March</option>
                        <option value="4">April</option>
                        <option value="5">May</option>
                        <option value="6">June</option>
                        <option value="7">July</option>
                        <option value="8">August</option>
                        <option value="9">September</option>
                        <option value="10">October</option>
                        <option value="11">November</option>
                        <option value="12">December</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Branch</label>
                    <select id="report_branch" onchange="loadReportDepartments()">
                        <option value="ALL">All Branches</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Department</label>
                    <select id="report_department">
                        <option value="ALL">All Departments</option>
                    </select>
                </div>
                <div class="filter-buttons">
                    <button class="btn btn-primary" onclick="loadAttendanceReport()">Generate Report</button>
                </div>
            </section>

            <section id="reportSummary" class="month-summary" style="display:none;">
                <div class="summary-stat">
                    <h5>Total Employees</h5>
                    <p id="report_total">0</p>
                </div>
                <div class="summary-stat" style="border-left-color: #28a745;">
                    <h5>Present Days</h5>
                    <p id="report_present">0</p>
                </div>
                <div class="summary-stat" style="border-left-color: #dc3545;">
                    <h5>Absent Days</h5>
                    <p id="report_absent">0</p>
                </div>
                <div class="summary-stat" style="border-left-color: #ffc107;">
                    <h5>Half Days</h5>
                    <p id="report_half_day">0</p>
                </div>
                <div class="summary-stat" style="border-left-color: #6f42c1;">
                    <h5>Leave Days</h5>
                    <p id="report_leave">0</p>
                </div>
            </section>

            <section class="report-container">
                <div id="reportContent" style="display:none;">
                    <table id="reportTable" class="table">
                        <thead>
                            <tr id="headerRow">
                                <th>Employee Code</th>
                                <th>Name</th>
                                <th>Department</th>
                            </tr>
                        </thead>
                        <tbody id="reportTableBody"></tbody>
                    </table>
                </div>
                <div id="noDataMessage" style="text-align: center; padding: 2rem; color: #999;">
                    Select filters and click "Generate Report" to view attendance data.
                </div>
            </section>

            <div class="print-btn" style="display:none;" id="printSection">
                <button class="btn btn-info" onclick="window.print()">🖨 Print Report</button>
            </div>
        </main>
    </div>

    <script src="/js/app.js"></script>
    <script>
        // Initialize year dropdown
        function initializeYearDropdown() {
            const currentYear = new Date().getFullYear();
            const yearSelect = document.getElementById('report_year');
            for (let i = currentYear; i >= currentYear - 5; i--) {
                const option = document.createElement('option');
                option.value = i;
                option.text = i;
                yearSelect.appendChild(option);
            }
            yearSelect.value = currentYear;
        }

        function initializeMonthDropdown() {
            const currentMonth = new Date().getMonth() + 1;
            const monthSelect = document.getElementById('report_month');
            if (monthSelect) {
                monthSelect.value = String(currentMonth);
            }
        }

        // Load report branches on page load
        function loadReportBranches() {
            fetch('../ajax/updateAttendance.php?action=branches')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const branchSelect = document.getElementById('report_branch');
                        branchSelect.innerHTML = '<option value="ALL">All Branches</option>';
                        data.data.forEach(branch => {
                            const option = document.createElement('option');
                            option.value = branch;
                            option.text = branch;
                            branchSelect.appendChild(option);
                        });

                        branchSelect.value = 'ALL';
                        loadReportDepartments();
                    }
                })
                .catch(error => console.error('Error loading branches:', error));
        }

        // Load report departments
        function loadReportDepartments() {
            const branch = document.getElementById('report_branch').value;
            if (!branch || branch === 'ALL') {
                fetch(`../ajax/updateAttendance.php?action=departments&branch=ALL`)
                    .then(response => response.json())
                    .then(data => {
                        const deptSelect = document.getElementById('report_department');
                        deptSelect.innerHTML = '<option value="ALL">All Departments</option>';

                        if (data.success && Array.isArray(data.data)) {
                            data.data.forEach(dept => {
                                const option = document.createElement('option');
                                option.value = dept;
                                option.text = dept;
                                deptSelect.appendChild(option);
                            });
                        }
                    })
                    .catch(error => console.error('Error loading departments:', error));

                document.getElementById('report_department').innerHTML = '<option value="ALL">All Departments</option>';
                return;
            }

            fetch(`../ajax/updateAttendance.php?action=departments&branch=${encodeURIComponent(branch)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const deptSelect = document.getElementById('report_department');
                        deptSelect.innerHTML = '<option value="ALL">All Departments</option>';
                        data.data.forEach(dept => {
                            const option = document.createElement('option');
                            option.value = dept;
                            option.text = dept;
                            deptSelect.appendChild(option);
                        });
                    }
                })
                .catch(error => console.error('Error loading departments:', error));
        }

        // Load attendance report
        function loadAttendanceReport() {
            const year = document.getElementById('report_year').value;
            const month = document.getElementById('report_month').value;
            const branch = document.getElementById('report_branch').value;
            const department = document.getElementById('report_department').value || 'ALL';

            if (!year || !month) {
                alert('Please select year and month');
                return;
            }

            fetch(`../ajax/updateAttendance.php?action=monthlyReport&year=${year}&month=${month}&branch=${encodeURIComponent(branch)}&department=${encodeURIComponent(department)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updatePrintReportPeriod(month, year, branch, department);
                        displayAttendanceReport(data.data);
                    } else {
                        alert(data.message || 'Failed to load report');
                        document.getElementById('reportContent').style.display = 'none';
                        document.getElementById('noDataMessage').style.display = 'block';
                        document.getElementById('reportSummary').style.display = 'none';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading report');
                });
        }

        function updatePrintReportPeriod(month, year, branch = 'ALL', department = 'ALL') {
            const periodEl = document.getElementById('printReportPeriod');
            if (!periodEl) {
                return;
            }

            const monthNames = {
                '1': 'January',
                '2': 'February',
                '3': 'March',
                '4': 'April',
                '5': 'May',
                '6': 'June',
                '7': 'July',
                '8': 'August',
                '9': 'September',
                '10': 'October',
                '11': 'November',
                '12': 'December'
            };

            const monthName = monthNames[String(month)] || String(month);
            const branchLabel = branch && branch !== 'ALL' ? branch : 'All Branches';
            const departmentLabel = department && department !== 'ALL' ? department : 'All Departments';
            periodEl.textContent = `Attendance Report - ${monthName} ${year} | Branch: ${branchLabel} | Department: ${departmentLabel}`;
        }

        let attendanceSortState = {
            columnIndex: -1,
            direction: 'asc'
        };

        function normalizeAttendanceSortValue(value, type) {
            const text = (value || '').trim();
            if (type === 'number') {
                const parsed = parseFloat(text.replace(/,/g, ''));
                return Number.isFinite(parsed) ? parsed : 0;
            }
            return text.toLowerCase();
        }

        function updateAttendanceSortIndicators(activeIndex, direction) {
            const headers = document.querySelectorAll('#headerRow th');
            headers.forEach((header, index) => {
                const base = header.getAttribute('data-label') || header.textContent.replace(/[\u25B2\u25BC]/g, '').trim();
                header.setAttribute('data-label', base);
                if (index === activeIndex) {
                    header.textContent = `${base} ${direction === 'asc' ? '▲' : '▼'}`;
                } else {
                    header.textContent = base;
                }
            });
        }

        function sortAttendanceTableByColumn(columnIndex, valueType) {
            const tbody = document.getElementById('reportTableBody');
            if (!tbody) return;

            const rows = Array.from(tbody.querySelectorAll('tr'));
            if (rows.length <= 1) return;

            let direction = 'asc';
            if (attendanceSortState.columnIndex === columnIndex) {
                direction = attendanceSortState.direction === 'asc' ? 'desc' : 'asc';
            }

            rows.sort((rowA, rowB) => {
                const cellA = rowA.cells[columnIndex] ? rowA.cells[columnIndex].textContent : '';
                const cellB = rowB.cells[columnIndex] ? rowB.cells[columnIndex].textContent : '';

                const valA = normalizeAttendanceSortValue(cellA, valueType);
                const valB = normalizeAttendanceSortValue(cellB, valueType);

                if (valA < valB) return direction === 'asc' ? -1 : 1;
                if (valA > valB) return direction === 'asc' ? 1 : -1;
                return 0;
            });

            tbody.innerHTML = '';
            rows.forEach(row => tbody.appendChild(row));

            attendanceSortState = { columnIndex, direction };
            updateAttendanceSortIndicators(columnIndex, direction);
        }

        function enableAttendanceTableSorting() {
            const headers = Array.from(document.querySelectorAll('#headerRow th'));
            attendanceSortState = { columnIndex: -1, direction: 'asc' };

            headers.forEach((header, index) => {
                const type = header.getAttribute('data-sort-type') || 'text';
                const label = header.textContent.trim();
                header.setAttribute('data-label', label);
                header.style.cursor = 'pointer';
                header.onclick = () => sortAttendanceTableByColumn(index, type);
            });
        }

        // Display attendance report
        function displayAttendanceReport(data) {
            const report = data.report;
            const summary = data.summary;
            const employees = report.employees;
            const attendance = report.attendance;
            const daysInMonth = report.daysInMonth;

            if (employees.length === 0) {
                document.getElementById('reportContent').style.display = 'none';
                document.getElementById('noDataMessage').style.display = 'block';
                document.getElementById('reportSummary').style.display = 'none';
                return;
            }

            // Build date headers
            const headerRow = document.getElementById('headerRow');
            headerRow.innerHTML = '<th data-sort-type="text">Employee Code</th><th data-sort-type="text">Name</th><th data-sort-type="text">Branch</th><th data-sort-type="text">Department</th>';
            for (let day = 1; day <= daysInMonth; day++) {
                const th = document.createElement('th');
                th.className = 'date-header';
                th.setAttribute('data-sort-type', 'text');
                th.innerHTML = day;
                headerRow.appendChild(th);
            }
            headerRow.innerHTML += '<th data-sort-type="number">Total Working Days</th><th data-sort-type="number">Half Day</th><th data-sort-type="number">Absent</th><th data-sort-type="number">Leave</th>';

            // Build table rows
            const tbody = document.getElementById('reportTableBody');
            tbody.innerHTML = '';

            employees.forEach(emp => {
                const row = document.createElement('tr');
                let workingDaysCount = 0;
                let halfDayCount = 0;
                let absentCount = 0;
                let leaveCount = 0;

                row.innerHTML = `
                    <td class="employee-info">${emp.employee_code}</td>
                    <td class="employee-info">${emp.name}</td>
                    <td class="employee-info">${emp.branch || ''}</td>
                    <td class="employee-info">${emp.department}</td>
                `;

                for (let day = 1; day <= daysInMonth; day++) {
                    const dateStr = `${report.year}-${String(report.month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                    const empAttendance = attendance[emp.id] || {};
                    const status = empAttendance[dateStr] || 'Absent';

                    const td = document.createElement('td');
                    if (status) {
                        let statusClass = 'status-cell';
                        let statusText = status;
                        
                        if (status === 'Present') {
                            workingDaysCount += 1;
                            statusClass += ' status-present';
                            statusText = '✓';
                        } else if (status === 'Absent') {
                            absentCount++;
                            statusClass += ' status-absent';
                            statusText = '✕';
                        } else if (status === 'Half Day') {
                            halfDayCount++;
                            workingDaysCount += 0.5;
                            statusClass += ' status-half-day';
                            statusText = 'H';
                        } else if (status === 'Leave') {
                            leaveCount++;
                            statusClass += ' status-leave';
                            statusText = 'L';
                        }
                        
                        td.className = statusClass;
                        td.innerHTML = statusText;
                    } else {
                        td.className = 'status-cell status-no-record';
                        td.innerHTML = '-';
                    }

                    row.appendChild(td);
                }

                row.innerHTML += `
                    <td class="status-cell">${workingDaysCount.toFixed(1)}</td>
                    <td class="status-cell status-half-day">${halfDayCount}</td>
                    <td class="status-cell status-absent">${absentCount}</td>
                    <td class="status-cell status-leave">${leaveCount}</td>
                `;

                tbody.appendChild(row);
            });

            // Update summary
            document.getElementById('report_total').textContent = summary.total_employees || 0;
            document.getElementById('report_present').textContent = summary.present_count || 0;
            document.getElementById('report_absent').textContent = summary.absent_count || 0;
            document.getElementById('report_half_day').textContent = summary.half_day_count || 0;
            document.getElementById('report_leave').textContent = summary.leave_count || 0;

            // Show report and hide no data message
            document.getElementById('reportContent').style.display = 'block';
            document.getElementById('noDataMessage').style.display = 'none';
            document.getElementById('reportSummary').style.display = 'grid';
            document.getElementById('printSection').style.display = 'block';

            enableAttendanceTableSorting();
        }

        // Initialize on page load
        window.addEventListener('load', function() {
            initializeYearDropdown();
            initializeMonthDropdown();
            loadReportBranches();
            const currentMonth = document.getElementById('report_month').value;
            const currentYear = document.getElementById('report_year').value;
            updatePrintReportPeriod(currentMonth, currentYear, 'ALL', 'ALL');
        });
    </script>
</body>
</html>
