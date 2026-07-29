<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('payroll-report.php');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/CompanyProfile.php';

$companyNameForReport = 'Company Name';
try {
    $database = new Database();
    $companyProfile = new CompanyProfile($database->connect());
    $profile = $companyProfile->getProfile();
    if (!empty($profile['company_name'])) {
        $companyNameForReport = (string)$profile['company_name'];
    }
} catch (Throwable $e) {
    // fallback to default name
}

$currentMonth = (int)date('n');
$currentYear = (int)date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll Report - Payroll System</title>
    <link rel="stylesheet" href="/css/style.css">
    <style>
        .report-title-header {
            text-align: center;
            margin: 0.25rem 0 1rem;
            display: none;
        }

        .report-title-header h3 {
            margin: 0;
            font-size: 1.2rem;
        }

        .report-title-header p {
            margin: 0.25rem 0 0;
            color: #475467;
            font-size: 0.95rem;
        }

        .payroll-report-page #reportTable {
            font-size: 12px;
        }

        .payroll-report-page #reportTable th,
        .payroll-report-page #reportTable td {
            padding: 6px 8px;
        }

        .payroll-report-page .report-filters {
            overflow-x: auto;
        }

        /* Force a compact single-row layout for filters + button */
        .payroll-report-page .report-filters .form-row {
            display: flex !important;
            flex-wrap: nowrap !important;
            gap: 0.55rem;
            align-items: flex-end;
            min-width: 980px;
        }

        .payroll-report-page .report-filters .form-group {
            flex: 1 1 0;
            min-width: 140px;
        }

        .payroll-report-page .report-filters .form-group label {
            font-size: 0.74rem;
            margin-bottom: 0.2rem;
        }

        .payroll-report-page .report-filters .form-group select,
        .payroll-report-page .report-filters .form-group input {
            font-size: 0.8rem;
            padding: 0.38rem 0.45rem;
            min-height: 34px;
        }

        .payroll-report-page .report-filters .filter-buttons {
            flex: 0 0 auto;
            margin-left: 0 !important;
            align-items: flex-end;
            white-space: nowrap;
        }

        .payroll-report-page .report-filters .filter-buttons .btn {
            font-size: 0.8rem;
            padding: 0.4rem 0.72rem;
            width: auto !important;
            min-height: 34px;
            white-space: nowrap;
        }

        @media print {
            .report-title-header {
                display: block !important;
            }
        }
    </style>
</head>
<body class="report-page-compact payroll-report-page">
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>Payroll Report</h2>
            </section>

            <section class="report-filters">
                <div class="form-row">
                    <div class="form-group">
                        <label>Month</label>
                        <select id="report_month">
                            <option value="">Select Month</option>
                            <option value="1" <?php echo $currentMonth === 1 ? 'selected' : ''; ?>>January</option>
                            <option value="2" <?php echo $currentMonth === 2 ? 'selected' : ''; ?>>February</option>
                            <option value="3" <?php echo $currentMonth === 3 ? 'selected' : ''; ?>>March</option>
                            <option value="4" <?php echo $currentMonth === 4 ? 'selected' : ''; ?>>April</option>
                            <option value="5" <?php echo $currentMonth === 5 ? 'selected' : ''; ?>>May</option>
                            <option value="6" <?php echo $currentMonth === 6 ? 'selected' : ''; ?>>June</option>
                            <option value="7" <?php echo $currentMonth === 7 ? 'selected' : ''; ?>>July</option>
                            <option value="8" <?php echo $currentMonth === 8 ? 'selected' : ''; ?>>August</option>
                            <option value="9" <?php echo $currentMonth === 9 ? 'selected' : ''; ?>>September</option>
                            <option value="10" <?php echo $currentMonth === 10 ? 'selected' : ''; ?>>October</option>
                            <option value="11" <?php echo $currentMonth === 11 ? 'selected' : ''; ?>>November</option>
                            <option value="12" <?php echo $currentMonth === 12 ? 'selected' : ''; ?>>December</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Year</label>
                        <select id="report_year">
                            <option value="">Select Year</option>
                            <option value="2023" <?php echo $currentYear === 2023 ? 'selected' : ''; ?>>2023</option>
                            <option value="2024" <?php echo $currentYear === 2024 ? 'selected' : ''; ?>>2024</option>
                            <option value="2025" <?php echo $currentYear === 2025 ? 'selected' : ''; ?>>2025</option>
                            <option value="2026" <?php echo $currentYear === 2026 ? 'selected' : ''; ?>>2026</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Branch</label>
                        <select id="report_branch">
                            <option value="">All Branches</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Department</label>
                        <select id="report_department">
                            <option value="">All Departments</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Salary Mode</label>
                        <select id="report_salary_mode">
                            <option value="">All Modes</option>
                            <option value="Bank">Bank</option>
                            <option value="Cash">Cash</option>
                        </select>
                    </div>
                    <div class="filter-buttons">
                        <button class="btn btn-primary" onclick="generateReport('payroll')">Generate Report</button>
                    </div>
                </div>
            </section>

            <section class="report-title-header" id="payrollReportTitleHeader">
                <h3 id="payrollReportCompanyName"><?php echo htmlspecialchars($companyNameForReport); ?></h3>
                <p id="payrollReportPeriod">Payroll Report</p>
            </section>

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

            <section class="report-section">
                <div class="report-actions">
                    <button class="btn btn-secondary" onclick="printReport()" id="printBtn" style="display: none;">Print</button>
                    <button class="btn btn-secondary" onclick="exportToCSV()" id="exportBtn" style="display: none;">Export to CSV</button>
                </div>
                <table id="reportTable" class="table" style="display: none;">
                    <thead id="reportTableHead"></thead>
                    <tbody id="reportTableBody"></tbody>
                </table>
            </section>
        </main>
    </div>

    <script src="/js/app.js"></script>
</body>
</html>
