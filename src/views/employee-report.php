<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('employee-report.php');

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
    // fallback to default
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Report - Payroll System</title>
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

        @media print {
            .report-title-header {
                display: block !important;
            }
        }
    </style>
</head>
<body class="report-page-compact employee-report-page">
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>Employee Report</h2>
                 <div class="report-actions">
                    <button class="btn btn-secondary" onclick="printReport()" id="printBtn" style="display: none;">Print</button>
                    <button class="btn btn-secondary" onclick="exportToCSV()" id="exportBtn" style="display: none;">Export to CSV</button>
                </div>
            </section>

            <section class="report-section">
                <section class="report-filters" style="margin-bottom: 0.85rem;">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Branch</label>
                            <select id="employee_report_branch">
                                <option value="">All Branches</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Department</label>
                            <select id="employee_report_department">
                                <option value="">All Departments</option>
                            </select>
                        </div>
                        <div class="filter-buttons">
                            <button class="btn btn-primary" type="button" onclick="generateReport('employee')">Generate Report</button>
                        </div>
                    </div>
                </section>

                <section class="report-title-header" id="employeeReportTitleHeader">
                    <h3 id="employeeReportCompanyName"><?php echo htmlspecialchars($companyNameForReport); ?></h3>
                    <p id="employeeReportPeriod">Employee Report</p>
                </section>

               
                <table id="reportTable" class="table" style="display: none;">
                    <thead id="reportTableHead"></thead>
                    <tbody id="reportTableBody"></tbody>
                </table>
            </section>
        </main>
    </div>

    <script src="/js/app.js"></script>
    <script>
        window.addEventListener('load', function() {
            generateReport('employee');
        });
    </script>
</body>
</html>
