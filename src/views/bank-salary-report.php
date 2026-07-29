<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('bank-salary-report.php');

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
    // fallback
}

$currentMonth = (int)date('n');
$currentYear = (int)date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bank Salary Report - Payroll System</title>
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

        .bank-salary-report-page #reportTable {
            font-size: 12px;
        }

        .bank-salary-report-page #reportTable th,
        .bank-salary-report-page #reportTable td {
            padding: 6px 8px;
        }

        .bank-salary-report-page .report-filters {
            overflow-x: auto;
        }

        .bank-salary-report-page .report-filters .form-row {
            display: flex;
            flex-wrap: nowrap;
            gap: 0.6rem;
            align-items: flex-end;
            min-width: 1160px;
        }

        .bank-salary-report-page .report-filters .form-group {
            flex: 1 1 0;
            min-width: 140px;
        }

        .bank-salary-report-page .report-filters .filter-buttons {
            white-space: nowrap;
        }

        @media print {
            .report-title-header {
                display: block !important;
            }
        }
    </style>
</head>
<body class="report-page-compact bank-salary-report-page">
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>Bank Salary Report</h2>
                <div class="report-actions">
                    <button class="btn btn-secondary" onclick="printReport()" id="printBtn" style="display: none;">Print</button>
                    <button class="btn btn-secondary" onclick="exportToCSV()" id="exportBtn" style="display: none;">Export to CSV</button>
                </div>
            </section>

            <section class="report-filters" style="margin-bottom: 0.85rem;">
                <div class="form-row">
                    <div class="form-group">
                        <label>Month</label>
                        <select id="bank_report_month">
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
                        <select id="bank_report_year">
                            <option value="2024" <?php echo $currentYear === 2024 ? 'selected' : ''; ?>>2024</option>
                            <option value="2025" <?php echo $currentYear === 2025 ? 'selected' : ''; ?>>2025</option>
                            <option value="2026" <?php echo $currentYear === 2026 ? 'selected' : ''; ?>>2026</option>
                            <option value="2027" <?php echo $currentYear === 2027 ? 'selected' : ''; ?>>2027</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Branch</label>
                        <select id="bank_report_branch">
                            <option value="">All Branches</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Department</label>
                        <select id="bank_report_department">
                            <option value="">All Departments</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Designation</label>
                        <select id="bank_report_designation">
                            <option value="">All Designations</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Salary Mode</label>
                        <select id="bank_report_salary_mode">
                            <option value="">All Modes</option>
                            <option value="Bank">Bank</option>
                            <option value="Cash">Cash</option>
                        </select>
                    </div>
                    <div class="filter-buttons">
                        <button class="btn btn-primary" type="button" onclick="loadBankSalaryReport()">Generate Report</button>
                    </div>
                </div>
            </section>

            <section class="report-title-header" id="bankReportTitleHeader">
                <h3 id="bankReportCompanyName"><?php echo htmlspecialchars($companyNameForReport); ?></h3>
                <p id="bankReportPeriod">Bank Salary Report</p>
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
        function loadBankSalaryFilters() {
            Promise.all([
                fetchMasterValues('branch'),
                fetchMasterValues('department'),
                fetchMasterValues('designation')
            ]).then(([branches, departments, designations]) => {
                setSelectOptions(document.getElementById('bank_report_branch'), branches, 'All Branches');
                setSelectOptions(document.getElementById('bank_report_department'), departments, 'All Departments');
                setSelectOptions(document.getElementById('bank_report_designation'), designations, 'All Designations');
            }).catch(() => {
                // ignore filter load errors
            });
        }

        function loadBankSalaryReport() {
            const month = document.getElementById('bank_report_month')?.value || '';
            const year = document.getElementById('bank_report_year')?.value || '';
            const branch = document.getElementById('bank_report_branch')?.value || '';
            const department = document.getElementById('bank_report_department')?.value || '';
            const designation = document.getElementById('bank_report_designation')?.value || '';
            const salaryMode = document.getElementById('bank_report_salary_mode')?.value || '';

            const params = new URLSearchParams({
                action: 'bankSalaryReport',
                month,
                year,
                branch,
                department,
                designation,
                salary_mode: salaryMode
            });

            fetch(`../ajax/generateReport.php?${params.toString()}`)
                .then(response => response.json())
                .then(result => {
                    if (!result.success) {
                        alert(result.message || 'Failed to load report');
                        return;
                    }

                    displayBankSalaryReport(result.data || [], {
                        month,
                        year,
                        branch,
                        department,
                        designation,
                        salaryMode
                    });
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to load report');
                });
        }

        function displayBankSalaryReport(rows, filters) {
            const table = document.getElementById('reportTable');
            const thead = document.getElementById('reportTableHead');
            const tbody = document.getElementById('reportTableBody');
            const titleHeader = document.getElementById('bankReportTitleHeader');
            const titlePeriod = document.getElementById('bankReportPeriod');

            const monthNames = {
                '1': 'January', '2': 'February', '3': 'March', '4': 'April',
                '5': 'May', '6': 'June', '7': 'July', '8': 'August',
                '9': 'September', '10': 'October', '11': 'November', '12': 'December'
            };

            if (titleHeader) titleHeader.style.display = 'block';
            if (titlePeriod) {
                const monthLabel = monthNames[String(filters.month)] || filters.month;
                const branchLabel = filters.branch || 'All Branches';
                const departmentLabel = filters.department || 'All Departments';
                const designationLabel = filters.designation || 'All Designations';
                const salaryModeLabel = filters.salaryMode || 'All Modes';
                titlePeriod.textContent = `Bank Salary Report - ${monthLabel} ${filters.year} | Branch: ${branchLabel} | Department: ${departmentLabel} | Designation: ${designationLabel} | Salary Mode: ${salaryModeLabel}`;
            }

            thead.innerHTML = `
                <tr>
                    <th data-sort-type="text">Employee Code</th>
                    <th data-sort-type="text">Name</th>
                    <th data-sort-type="text">Account Number</th>
                    <th data-sort-type="text">IFSC Code</th>
                    <th data-sort-type="number">Net Salary</th>
                </tr>
            `;

            tbody.innerHTML = '';
            let totalNetSalary = 0;

            rows.forEach(item => {
                const netSalary = Math.round(parseFloat(item.net_salary || 0));
                totalNetSalary += netSalary;

                tbody.innerHTML += `
                    <tr>
                        <td>${item.employee_code || ''}</td>
                        <td>${item.name || ''}</td>
                        <td>${item.account_number || '-'}</td>
                        <td>${item.ifsc_code || '-'}</td>
                        <td>${netSalary}</td>
                    </tr>
                `;
            });

            tbody.innerHTML += `
                <tr class="report-total-row" style="font-weight: bold; background-color: #f0f0f0;">
                    <td colspan="4">TOTAL</td>
                    <td>${totalNetSalary}</td>
                </tr>
            `;

            if (rows.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5">No records found for selected filters.</td></tr>';
            }

            table.style.display = 'table';
            document.getElementById('printBtn').style.display = 'inline-block';
            document.getElementById('exportBtn').style.display = 'inline-block';
            enableReportTableSorting();
        }

        window.addEventListener('load', function() {
            loadBankSalaryFilters();
            setTimeout(loadBankSalaryReport, 200);
        });
    </script>
</body>
</html>
