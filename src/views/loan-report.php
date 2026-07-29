<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('loan-report.php');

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

$currentMonth = (int)date('n');
$currentYear = (int)date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Report - Payroll System</title>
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

        .loan-report-page #reportTable {
            font-size: 12px;
        }

        .loan-report-page #reportTable th,
        .loan-report-page #reportTable td {
            padding: 6px 8px;
        }

        .loan-report-page .report-filters {
            overflow-x: auto;
        }

        .loan-report-page .report-filters .form-row {
            display: flex;
            flex-wrap: nowrap;
            gap: 0.6rem;
            align-items: flex-end;
            min-width: 1120px;
        }

        .loan-report-page .report-filters .form-group {
            flex: 1 1 0;
            min-width: 140px;
        }

        .loan-report-page .report-filters .filter-buttons {
            white-space: nowrap;
        }

        @media print {
            .report-title-header {
                display: block !important;
            }
        }
    </style>
</head>
<body class="report-page-compact loan-report-page">
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>Employee Loan Report</h2>
                <div class="report-actions">
                    <button class="btn btn-secondary" onclick="printReport()" id="printBtn" style="display: none;">Print</button>
                    <button class="btn btn-secondary" onclick="exportToCSV()" id="exportBtn" style="display: none;">Export to CSV</button>
                </div>
            </section>

            <section class="report-filters" style="margin-bottom: 0.85rem;">
                <div class="form-row">
                    <div class="form-group">
                        <label>Month</label>
                        <select id="loan_report_month">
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
                        <select id="loan_report_year">
                            <option value="2024" <?php echo $currentYear === 2024 ? 'selected' : ''; ?>>2024</option>
                            <option value="2025" <?php echo $currentYear === 2025 ? 'selected' : ''; ?>>2025</option>
                            <option value="2026" <?php echo $currentYear === 2026 ? 'selected' : ''; ?>>2026</option>
                            <option value="2027" <?php echo $currentYear === 2027 ? 'selected' : ''; ?>>2027</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Branch</label>
                        <select id="loan_report_branch">
                            <option value="">All Branches</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Department</label>
                        <select id="loan_report_department">
                            <option value="">All Departments</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Salary Mode</label>
                        <select id="loan_report_salary_mode">
                            <option value="">All Modes</option>
                            <option value="Bank">Bank</option>
                            <option value="Cash">Cash</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Loan Status</label>
                        <select id="loan_report_status">
                            <option value="">All</option>
                            <option value="Active">Active</option>
                            <option value="Closed">Closed</option>
                        </select>
                    </div>
                    <div class="filter-buttons">
                        <button class="btn btn-primary" type="button" onclick="loadLoanReport()">Generate Report</button>
                    </div>
                </div>
            </section>

            <section class="report-title-header" id="loanReportTitleHeader">
                <h3 id="loanReportCompanyName"><?php echo htmlspecialchars($companyNameForReport); ?></h3>
                <p id="loanReportPeriod">Employee Loan Report</p>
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
        function loadLoanMasterFilters() {
            Promise.all([
                fetchMasterValues('branch'),
                fetchMasterValues('department')
            ]).then(([branches, departments]) => {
                setSelectOptions(document.getElementById('loan_report_branch'), branches, 'All Branches');
                setSelectOptions(document.getElementById('loan_report_department'), departments, 'All Departments');
            }).catch(() => {
                // ignore load errors
            });
        }

        function loadLoanReport() {
            const month = document.getElementById('loan_report_month')?.value || '';
            const year = document.getElementById('loan_report_year')?.value || '';
            const branch = document.getElementById('loan_report_branch')?.value || '';
            const department = document.getElementById('loan_report_department')?.value || '';
            const salaryMode = document.getElementById('loan_report_salary_mode')?.value || '';
            const status = document.getElementById('loan_report_status')?.value || '';

            const params = new URLSearchParams({
                action: 'loanReport',
                month,
                year,
                branch,
                department,
                salary_mode: salaryMode,
                status
            });

            fetch(`../ajax/generateReport.php?${params.toString()}`)
                .then(response => response.json())
                .then(result => {
                    if (!result.success) {
                        alert(result.message || 'Failed to load loan report');
                        return;
                    }
                    displayLoanReport(result.data || [], { month, year, branch, department, salaryMode, status });
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to load loan report');
                });
        }

        function displayLoanReport(rows, filters) {
            const table = document.getElementById('reportTable');
            const thead = document.getElementById('reportTableHead');
            const tbody = document.getElementById('reportTableBody');
            const titleHeader = document.getElementById('loanReportTitleHeader');
            const titlePeriod = document.getElementById('loanReportPeriod');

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
                titlePeriod.textContent = `Loan Report - ${monthLabel} ${filters.year} | Branch: ${branchLabel} | Department: ${departmentLabel}`;
            }

            thead.innerHTML = `
                <tr>
                    <th data-sort-type="text">Code</th>
                    <th data-sort-type="text">Name</th>
                    <th data-sort-type="text">Branch</th>
                    <th data-sort-type="text">Department</th>
                    <th data-sort-type="text">Loan Name</th>
                    <th data-sort-type="text">Status</th>
                    <th data-sort-type="number">Principal</th>
                    <th data-sort-type="number">EMI</th>
                    <th data-sort-type="number">Effective EMI</th>
                    <th data-sort-type="number">Selected Month Deducted</th>
                    <th data-sort-type="number">Total Deducted</th>
                    <th data-sort-type="number">Outstanding</th>
                </tr>
            `;

            tbody.innerHTML = '';
            let totalPrincipal = 0;
            let totalEmi = 0;
            let totalEffective = 0;
            let totalSelectedDeducted = 0;
            let totalDeducted = 0;
            let totalOutstanding = 0;

            rows.forEach(item => {
                const principal = parseFloat(item.principal_amount || 0);
                const emi = parseFloat(item.emi_amount || 0);
                const effective = parseFloat(item.effective_emi || 0);
                const selectedMonthDeducted = parseFloat(item.selected_month_deducted || 0);
                const deducted = parseFloat(item.total_deducted || 0);
                const outstanding = parseFloat(item.outstanding_amount || 0);

                totalPrincipal += principal;
                totalEmi += emi;
                totalEffective += effective;
                totalSelectedDeducted += selectedMonthDeducted;
                totalDeducted += deducted;
                totalOutstanding += outstanding;

                tbody.innerHTML += `
                    <tr>
                        <td>${item.employee_code || ''}</td>
                        <td>${item.name || ''}</td>
                        <td>${item.branch || ''}</td>
                        <td>${item.department || ''}</td>
                        <td>${item.loan_name || 'Employee Loan'}</td>
                        <td>${item.loan_status || ''}</td>
                        <td>${principal.toFixed(2)}</td>
                        <td>${emi.toFixed(2)}</td>
                        <td>${effective.toFixed(2)}</td>
                        <td>${selectedMonthDeducted.toFixed(2)}</td>
                        <td>${deducted.toFixed(2)}</td>
                        <td>${outstanding.toFixed(2)}</td>
                    </tr>
                `;
            });

            tbody.innerHTML += `
                <tr class="report-total-row" style="font-weight: bold; background-color: #f0f0f0;">
                    <td colspan="6">TOTAL</td>
                    <td>${totalPrincipal.toFixed(2)}</td>
                    <td>${totalEmi.toFixed(2)}</td>
                    <td>${totalEffective.toFixed(2)}</td>
                    <td>${totalSelectedDeducted.toFixed(2)}</td>
                    <td>${totalDeducted.toFixed(2)}</td>
                    <td>${totalOutstanding.toFixed(2)}</td>
                </tr>
            `;

            table.style.display = 'table';
            document.getElementById('printBtn').style.display = 'inline-block';
            document.getElementById('exportBtn').style.display = 'inline-block';
            enableReportTableSorting();
        }

        window.addEventListener('load', function() {
            loadLoanMasterFilters();
            setTimeout(loadLoanReport, 250);
        });
    </script>
</body>
</html>
