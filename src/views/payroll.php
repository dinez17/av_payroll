<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('payroll.php');

$currentMonth = (int)date('n');
$currentYear = (int)date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll Processing - Payroll System</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>Payroll Processing</h2>
            </section>

            <!-- Month/Year Filter -->
            <section class="filter-section">
                <div class="form-group">
                    <label>Month</label>
                    <select id="filterMonth">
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
                    <select id="filterYear">
                        <option value="">Select Year</option>
                        <option value="2023" <?php echo $currentYear === 2023 ? 'selected' : ''; ?>>2023</option>
                        <option value="2024" <?php echo $currentYear === 2024 ? 'selected' : ''; ?>>2024</option>
                        <option value="2025" <?php echo $currentYear === 2025 ? 'selected' : ''; ?>>2025</option>
                        <option value="2026" <?php echo $currentYear === 2026 ? 'selected' : ''; ?>>2026</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Branch</label>
                    <select id="filterPayrollBranch">
                        <option value="">All Branches</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Department</label>
                    <select id="filterPayrollDepartment">
                        <option value="">All Departments</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Designation</label>
                    <select id="filterPayrollDesignation">
                        <option value="">All Designations</option>
                    </select>
                </div>
                <div class="filter-buttons">
                    <button class="btn btn-secondary" onclick="filterPayroll()">Filter</button>
                    <?php if (auth_is_admin()): ?>
                    <button class="btn btn-success" onclick="bulkProcessPayroll()">Bulk Process Payroll</button>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Payroll List -->
            <section class="payroll-list">
                <table id="payrollTable" class="table">
                    <thead>
                        <tr>
                            <th data-sort-type="text">Employee Code</th>
                            <th data-sort-type="text">Name</th>
                            <th data-sort-type="number">Gross Salary</th>
                            <th data-sort-type="number">Total Deductions</th>
                            <th data-sort-type="number">Net Salary</th>
                            <th data-sort-type="text">Status</th>
                            <th data-sortable="false">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="payrollBody">
                    </tbody>
                </table>
            </section>
        </main>
    </div>

    <!-- View Payroll Details Modal -->
    <div id="payrollDetailsModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closePayrollDetailsModal()">&times;</span>
            <h3>Payroll Details</h3>
            <div id="payrollDetails"></div>
            <div class="form-actions" style="justify-content: flex-start; margin-top: 1rem;">
                <button class="btn btn-primary" onclick="printPayroll()">Print</button>
                <button class="btn btn-success" onclick="downloadSalarySlipPDF()">Download PDF</button>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="/js/app.js"></script>
</body>
</html>
