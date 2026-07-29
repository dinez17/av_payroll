<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('esi-pf-report.php');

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
    <title>ESI/PF Report - Payroll System</title>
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

        .report-filters {
            overflow-x: auto;
        }

        .form-row {
            display: flex;
            gap: 1rem;
            flex-wrap: nowrap;
            align-items: flex-end;
        }

        .form-group {
            flex: 0 0 150px;
            min-width: 150px;
        }

        .filter-buttons {
            display: flex;
            gap: 0.5rem;
            flex: 0 0 auto;
            white-space: nowrap;
        }
    </style>
</head>
<body class="report-page-compact esi-pf-report-page">
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>ESI/PF Deduction Report</h2>
                <div class="report-actions">
                    <button class="btn btn-secondary" onclick="printReport()" id="printBtn" style="display: none;">Print</button>
                    <button class="btn btn-secondary" onclick="exportToCSV()" id="exportBtn" style="display: none;">Export to CSV</button>
                </div>
            </section>

            <section class="report-filters" style="margin-bottom: 0.85rem;" id="esi_pf_form">
                <div class="form-row">
                    <div class="form-group">
                        <label>Month</label>
                        <select id="esi_pf_month">
                            <option value="">All Months</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Year</label>
                        <select id="esi_pf_year">
                            <option value="">All Years</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Branch</label>
                        <select id="esi_pf_branch">
                            <option value="">All Branches</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Department</label>
                        <select id="esi_pf_department">
                            <option value="">All Departments</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Designation</label>
                        <select id="esi_pf_designation">
                            <option value="">All Designations</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Salary Mode</label>
                        <select id="esi_pf_salary_mode">
                            <option value="">All Modes</option>
                            <option value="Bank">Bank</option>
                            <option value="Cash">Cash</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Type</label>
                        <select id="esi_pf_type">
                            <option value="">Both</option>
                            <option value="pf">PF Only</option>
                            <option value="esi">ESI Only</option>
                        </select>
                    </div>
                    <div class="filter-buttons">
                        <button class="btn btn-primary" type="button" id="esi_pf_generate_btn" onclick="generateESIPFReport()">Generate Report</button>
                        <button class="btn btn-secondary" type="button" id="esi_pf_reset_btn" onclick="resetESIPFFilters()">Reset</button>
                    </div>
                </div>
            </section>

            <section class="report-title-header" id="esiPfReportTitleHeader">
                <h3 id="esiPfReportCompanyName"><?php echo htmlspecialchars($companyNameForReport); ?></h3>
                <p id="esiPfReportPeriod">ESI/PF Deduction Report</p>
            </section>

            <section class="report-section">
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
            initializeESIPFPage();
        });
    </script>
</body>
</html>
