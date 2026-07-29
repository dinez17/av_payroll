<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('reports.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Payroll System</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>Reports</h2>
            </section>

            <!-- Report Type Selection -->
            <section class="report-filters">
                <div class="form-row">
                    <div class="form-group">
                        <label>Report Type</label>
                        <select id="reportType" onchange="loadReportForm()">
                            <option value="">Select Report Type</option>
                            <option value="attendance">Attendance Report</option>
                            <?php if (auth_can_access_page('day-wise-absentees-report.php')): ?>
                            <option value="dayAbsentees">Absentees Report</option>
                            <?php endif; ?>
                            <option value="payroll">Payroll Report</option>
                            <option value="salary">Salary Structure Report</option>
                            <option value="employee">Employee Report</option>
                            <?php if (auth_can_access_page('company-profile.php')): ?>
                            <option value="company">Company Profile</option>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>

                <!-- Attendance Report Link -->
                <div id="attendanceReportBtn" style="display: none;">
                    <p style="margin-bottom: 1rem; color: #666;">View detailed monthly attendance with daily status breakdown.</p>
                    <a href="attendance-report.php" class="btn btn-primary">Go to Attendance Report</a>
                </div>

                <div id="dayAbsenteesReportBtn" style="display: none;">
                    <p style="margin-bottom: 1rem; color: #666;">View employees marked absent for a selected date.</p>
                    <a href="day-wise-absentees-report.php" class="btn btn-primary">Go to Absentees Report</a>
                </div>

                <!-- Payroll Report Filters -->
                <div id="payrollFilters" class="report-filters-section" style="display: none;">
                    <div class="form-row">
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
                            <label>Year</label>
                            <select id="report_year">
                                <option value="">Select Year</option>
                                <option value="2023">2023</option>
                                <option value="2024">2024</option>
                                <option value="2025">2025</option>
                                <option value="2026">2026</option>
                            </select>
                        </div>
                        <button class="btn btn-primary" onclick="generateReport('payroll')">Generate Report</button>
                    </div>
                </div>

                <!-- Employee Report Button -->
                <div id="employeeReportBtn" style="display: none;">
                    <button class="btn btn-primary" onclick="generateReport('employee')">Generate Report</button>
                </div>

                <!-- Salary Structure Report Button -->
                <div id="salaryReportBtn" style="display: none;">
                    <button class="btn btn-primary" onclick="generateReport('salary')">Generate Report</button>
                </div>

                <!-- Company Profile Button -->
                <?php if (auth_can_access_page('company-profile.php')): ?>
                <div id="companyProfileBtn" style="display: none;">
                    <p style="margin-bottom: 1rem; color: #666;">Update company information used in payslip headers and reports.</p>
                    <a href="/company-profile.php" class="btn btn-primary">Open Company Profile</a>
                </div>
                <?php endif; ?>
            </section>

            <!-- Report Summary -->
            <section id="reportSummary" class="report-summary" style="display: none;">
                <div class="summary-card">
                    <h4>Total Employees</h4>
                    <p id="totalEmployees">0</p>
                </div>
                <div class="summary-card">
                    <h4>Total Gross Salary</h4>
                    <p id="totalGross">0</p>
                </div>
                <div class="summary-card">
                    <h4>Total Deductions</h4>
                    <p id="totalDeductions">0</p>
                </div>
                <div class="summary-card">
                    <h4>Total Net Salary</h4>
                    <p id="totalNet">0</p>
                </div>
            </section>

            <!-- Report Table -->
            <section class="report-section">
                <div class="report-actions">
                    <button class="btn btn-secondary" onclick="printReport()" id="printBtn" style="display: none;">Print</button>
                    <button class="btn btn-secondary" onclick="exportToCSV()" id="exportBtn" style="display: none;">Export to CSV</button>
                </div>
                <table id="reportTable" class="table" style="display: none;">
                    <thead id="reportTableHead">
                    </thead>
                    <tbody id="reportTableBody">
                    </tbody>
                </table>
            </section>
        </main>
    </div>

    <script src="/js/app.js"></script>
</body>
</html>
