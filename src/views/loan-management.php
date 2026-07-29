<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('loan-management.php');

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
    <title>Loan Management - Payroll System</title>
    <link rel="stylesheet" href="/css/style.css">
    <style>
        .loan-management-page .card {
            background: #f8f9fa;
            border-radius: 6px;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .loan-management-page .card h3 {
            margin-top: 0;
            margin-bottom: 0.8rem;
            font-size: 1.05rem;
            color: #1f2937;
        }

        .loan-management-page .form-row {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.7rem;
        }

        .loan-management-page .form-group label {
            font-size: 0.82rem;
            margin-bottom: 0.25rem;
        }

        .loan-management-page .form-group input,
        .loan-management-page .form-group select {
            font-size: 0.88rem;
            padding: 0.45rem 0.55rem;
        }

        .loan-management-page .toolbar {
            display: flex;
            gap: 0.6rem;
            flex-wrap: wrap;
            margin-top: 0.8rem;
        }

        .loan-management-page .table {
            font-size: 12px;
        }

        .loan-management-page .table th,
        .loan-management-page .table td {
            padding: 6px 8px;
        }

        @media (max-width: 992px) {
            .loan-management-page .form-row {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .loan-management-page .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="loan-management-page">
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>Loan Management</h2>
            </section>

            <section class="card">
                <h3>Employee Selection</h3>
                <div class="form-row">
                    <div class="form-group" style="grid-column: span 2;">
                        <label>Employee</label>
                        <select id="loan_employee_id">
                            <option value="">Select Employee</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Branch</label>
                        <input type="text" id="loan_employee_branch" readonly>
                    </div>
                    <div class="form-group">
                        <label>Department</label>
                        <input type="text" id="loan_employee_department" readonly>
                    </div>
                </div>
            </section>

            <section class="card">
                <h3>Create / Update Loan</h3>
                <div class="form-row">
                    <div class="form-group" style="grid-column: span 2;">
                        <label>Select Existing Loan</label>
                        <select id="loan_id_select">
                            <option value="">New Loan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Total Deducted</label>
                        <input type="text" id="loan_total_deducted" readonly>
                    </div>
                    <div class="form-group">
                        <label>Outstanding Balance</label>
                        <input type="text" id="loan_outstanding_amount" readonly>
                    </div>
                </div>
                <div class="form-row" style="margin-top:0.6rem;">
                    <div class="form-group">
                        <label>Loan Name</label>
                        <input type="text" id="loan_name" placeholder="Employee Loan">
                    </div>
                    <div class="form-group">
                        <label>Principal Amount</label>
                        <input type="number" id="loan_principal_amount" step="0.01" min="0">
                    </div>
                    <div class="form-group">
                        <label>EMI Amount</label>
                        <input type="number" id="loan_emi_amount" step="0.01" min="0">
                    </div>
                    <div class="form-group">
                        <label>Start Month</label>
                        <select id="loan_start_month"></select>
                    </div>
                </div>
                <div class="form-row" style="margin-top:0.6rem;">
                    <div class="form-group">
                        <label>Start Year</label>
                        <select id="loan_start_year"></select>
                    </div>
                </div>
                <div class="toolbar">
                    <button class="btn btn-secondary" type="button" onclick="prepareNewLoanForm()">New Loan</button>
                    <button class="btn btn-primary" type="button" onclick="saveLoanConfigFromPage()">Save Loan</button>
                    <button class="btn btn-warning" type="button" onclick="closeLoanFromPage()">Close Loan</button>
                </div>
            </section>

            <section class="card">
                <h3>Monthly EMI Adjustment</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Month</label>
                        <select id="loan_adjustment_month"></select>
                    </div>
                    <div class="form-group">
                        <label>Year</label>
                        <select id="loan_adjustment_year"></select>
                    </div>
                    <div class="form-group">
                        <label>Override EMI (optional)</label>
                        <input type="number" id="loan_override_emi" step="0.01" min="0" placeholder="Blank = default EMI">
                    </div>
                    <div class="form-group">
                        <label>Skip Deduction</label>
                        <select id="loan_skip_deduction">
                            <option value="0">No</option>
                            <option value="1">Yes</option>
                        </select>
                    </div>
                </div>
                <div class="form-row" style="margin-top:0.6rem;">
                    <div class="form-group" style="grid-column: span 2;">
                        <label>Remarks</label>
                        <input type="text" id="loan_adjustment_remarks" placeholder="Reason for skip/reduced EMI">
                    </div>
                </div>
                <div class="toolbar">
                    <button class="btn btn-primary" type="button" onclick="saveLoanAdjustmentFromPage()">Save Adjustment</button>
                </div>
            </section>

            <section class="card">
                <h3>Loan Ledger</h3>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Month/Year</th>
                            <th>Scheduled EMI</th>
                            <th>Override EMI</th>
                            <th>Skip</th>
                            <th>Deducted</th>
                            <th>Status</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody id="loan_ledger_body">
                        <tr><td colspan="7">Select employee to view ledger.</td></tr>
                    </tbody>
                </table>
            </section>
        </main>
    </div>

    <script src="/js/app.js"></script>
    <script>
        let loanPageEmployees = [];
        let loanPageLoans = [];

        function initLoanSelectors() {
            const monthIds = ['loan_start_month', 'loan_adjustment_month'];
            const yearIds = ['loan_start_year', 'loan_adjustment_year'];
            const monthNames = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

            monthIds.forEach(id => {
                const select = document.getElementById(id);
                if (!select) return;
                select.innerHTML = '';
                for (let i = 1; i <= 12; i++) {
                    const option = document.createElement('option');
                    option.value = String(i);
                    option.textContent = monthNames[i];
                    select.appendChild(option);
                }
                select.value = String(<?php echo $currentMonth; ?>);
            });

            yearIds.forEach(id => {
                const select = document.getElementById(id);
                if (!select) return;
                select.innerHTML = '';
                for (let y = <?php echo $currentYear; ?> - 1; y <= <?php echo $currentYear; ?> + 5; y++) {
                    const option = document.createElement('option');
                    option.value = String(y);
                    option.textContent = String(y);
                    select.appendChild(option);
                }
                select.value = String(<?php echo $currentYear; ?>);
            });
        }

        function formatLoanAmount(value) {
            const amount = parseFloat(value || 0);
            return Number.isFinite(amount) ? amount.toFixed(2) : '0.00';
        }

        function getSelectedLoanId() {
            return document.getElementById('loan_id_select')?.value || '';
        }

        function getSelectedLoan() {
            const selectedLoanId = getSelectedLoanId();
            if (!selectedLoanId) return null;
            return loanPageLoans.find(item => String(item.id) === String(selectedLoanId)) || null;
        }

        function populateLoanSelector() {
            const selector = document.getElementById('loan_id_select');
            if (!selector) return;

            const currentValue = selector.value || '';
            selector.innerHTML = '<option value="">New Loan</option>';

            loanPageLoans.forEach(loan => {
                const option = document.createElement('option');
                option.value = String(loan.id);
                const status = loan.status || 'Active';
                const outstanding = formatLoanAmount(loan.outstanding_amount || 0);
                option.textContent = `#${loan.id} - ${loan.loan_name || 'Employee Loan'} (${status}) | Bal: ${outstanding}`;
                selector.appendChild(option);
            });

            const hasCurrent = loanPageLoans.some(loan => String(loan.id) === String(currentValue));
            if (hasCurrent) {
                selector.value = currentValue;
            } else {
                const firstActive = loanPageLoans.find(loan => String(loan.status || '') === 'Active');
                selector.value = firstActive ? String(firstActive.id) : '';
            }
        }

        function loadEmployeesForLoanPage() {
            fetch('../ajax/getEmployees.php?action=getAll')
                .then(response => response.json())
                .then(result => {
                    if (!result.success || !Array.isArray(result.data)) {
                        return;
                    }

                    loanPageEmployees = result.data;
                    const select = document.getElementById('loan_employee_id');
                    select.innerHTML = '<option value="">Select Employee</option>';

                    loanPageEmployees.sort((a, b) => {
                        const aCode = String(a.employee_code || '');
                        const bCode = String(b.employee_code || '');
                        return aCode.localeCompare(bCode, undefined, { numeric: true, sensitivity: 'base' });
                    }).forEach(emp => {
                        const option = document.createElement('option');
                        option.value = String(emp.id);
                        option.textContent = `${emp.employee_code} - ${emp.name}`;
                        select.appendChild(option);
                    });
                })
                .catch(error => console.error('Error loading employees:', error));
        }

        function onLoanEmployeeChange() {
            const employeeId = document.getElementById('loan_employee_id').value;
            const branchInput = document.getElementById('loan_employee_branch');
            const departmentInput = document.getElementById('loan_employee_department');

            branchInput.value = '';
            departmentInput.value = '';

            if (!employeeId) {
                resetLoanPageInputs();
                return;
            }

            const emp = loanPageEmployees.find(item => String(item.id) === String(employeeId));
            if (emp) {
                branchInput.value = emp.branch || '';
                departmentInput.value = emp.department || '';
            }

            loadLoanListForPage(employeeId);
        }

        function resetLoanPageInputs() {
            const selector = document.getElementById('loan_id_select');
            if (selector) {
                selector.innerHTML = '<option value="">New Loan</option>';
                selector.value = '';
            }

            document.getElementById('loan_name').value = '';
            document.getElementById('loan_principal_amount').value = '';
            document.getElementById('loan_emi_amount').value = '';
            document.getElementById('loan_total_deducted').value = '0.00';
            document.getElementById('loan_outstanding_amount').value = '0.00';
            document.getElementById('loan_override_emi').value = '';
            document.getElementById('loan_adjustment_remarks').value = '';
            document.getElementById('loan_skip_deduction').value = '0';
            document.getElementById('loan_ledger_body').innerHTML = '<tr><td colspan="7">Select employee to view ledger.</td></tr>';
            initLoanSelectors();
            loanPageLoans = [];
        }

        function prepareNewLoanForm() {
            const selector = document.getElementById('loan_id_select');
            if (selector) {
                selector.value = '';
            }

            document.getElementById('loan_name').value = '';
            document.getElementById('loan_principal_amount').value = '';
            document.getElementById('loan_emi_amount').value = '';
            document.getElementById('loan_total_deducted').value = '0.00';
            document.getElementById('loan_outstanding_amount').value = '0.00';
            initLoanSelectors();
            document.getElementById('loan_ledger_body').innerHTML = '<tr><td colspan="7">No loan ledger entries.</td></tr>';
        }

        function applyLoanToForm(loan) {
            if (!loan) {
                prepareNewLoanForm();
                return;
            }

            document.getElementById('loan_name').value = loan.loan_name || 'Employee Loan';
            document.getElementById('loan_principal_amount').value = loan.principal_amount || '';
            document.getElementById('loan_emi_amount').value = loan.emi_amount || '';
            document.getElementById('loan_total_deducted').value = formatLoanAmount(loan.total_deducted || 0);
            document.getElementById('loan_outstanding_amount').value = formatLoanAmount(loan.outstanding_amount || 0);
            if (loan.start_month) document.getElementById('loan_start_month').value = String(loan.start_month);
            if (loan.start_year) document.getElementById('loan_start_year').value = String(loan.start_year);
        }

        function onLoanSelectionChange() {
            const employeeId = document.getElementById('loan_employee_id').value;
            if (!employeeId) {
                return;
            }

            const selectedLoan = getSelectedLoan();
            applyLoanToForm(selectedLoan);
            loadLoanLedgerForPage(employeeId, selectedLoan ? selectedLoan.id : '');
        }

        function loadLoanListForPage(employeeId, preferredLoanId = '') {
            fetch(`../ajax/getEmployees.php?action=getLoans&employee_id=${encodeURIComponent(employeeId)}`)
                .then(response => response.json())
                .then(result => {
                    if (!result.success || !Array.isArray(result.data)) {
                        loanPageLoans = [];
                        populateLoanSelector();
                        prepareNewLoanForm();
                        return;
                    }

                    loanPageLoans = result.data;
                    populateLoanSelector();

                    if (preferredLoanId) {
                        document.getElementById('loan_id_select').value = String(preferredLoanId);
                    }

                    onLoanSelectionChange();
                })
                .catch(error => console.error('Error loading loan details:', error));
        }

        function loadLoanLedgerForPage(employeeId, loanId = '') {
            const ledgerBody = document.getElementById('loan_ledger_body');
            const params = new URLSearchParams({
                action: 'getLoanLedger',
                employee_id: String(employeeId),
                limit: '36'
            });
            if (loanId) {
                params.set('loan_id', String(loanId));
            }

            fetch(`../ajax/getEmployees.php?${params.toString()}`)
                .then(response => response.json())
                .then(result => {
                    if (!result.success || !Array.isArray(result.data) || result.data.length === 0) {
                        ledgerBody.innerHTML = '<tr><td colspan="7">No loan ledger entries.</td></tr>';
                        return;
                    }

                    const monthNames = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                    ledgerBody.innerHTML = '';
                    result.data.forEach(entry => {
                        if (!entry.month || !entry.year) return;
                        const loanLabel = entry.loan_name ? `${entry.loan_name}` : 'Loan';
                        const monthLabel = `${monthNames[parseInt(entry.month, 10)] || entry.month}-${entry.year}`;
                        ledgerBody.innerHTML += `
                            <tr>
                                <td>${monthLabel} (${loanLabel})</td>
                                <td>${parseFloat(entry.scheduled_emi || 0).toFixed(2)}</td>
                                <td>${entry.override_emi !== null ? parseFloat(entry.override_emi).toFixed(2) : '-'}</td>
                                <td>${String(entry.skip_deduction || '0') === '1' ? 'Yes' : 'No'}</td>
                                <td>${parseFloat(entry.deducted_amount || 0).toFixed(2)}</td>
                                <td>${entry.deduction_status || 'Pending'}</td>
                                <td>${entry.remarks || '-'}</td>
                            </tr>
                        `;
                    });

                    if (!ledgerBody.innerHTML.trim()) {
                        ledgerBody.innerHTML = '<tr><td colspan="7">No loan ledger entries.</td></tr>';
                    }
                })
                .catch(error => {
                    console.error('Error loading ledger:', error);
                    ledgerBody.innerHTML = '<tr><td colspan="7">Failed to load loan ledger.</td></tr>';
                });
        }

        function saveLoanConfigFromPage() {
            const employeeId = document.getElementById('loan_employee_id').value;
            if (!employeeId) {
                alert('Please select employee');
                return;
            }

            const payload = {
                loan_id: getSelectedLoanId() || undefined,
                loan_name: (document.getElementById('loan_name').value || '').trim() || 'Employee Loan',
                principal_amount: parseFloat(document.getElementById('loan_principal_amount').value || '0') || 0,
                emi_amount: parseFloat(document.getElementById('loan_emi_amount').value || '0') || 0,
                start_month: parseInt(document.getElementById('loan_start_month').value || '0', 10) || 0,
                start_year: parseInt(document.getElementById('loan_start_year').value || '0', 10) || 0
            };

            if (!payload.loan_id) {
                delete payload.loan_id;
            }

            fetch(`../ajax/getEmployees.php?action=setLoan&employee_id=${encodeURIComponent(employeeId)}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
                .then(response => response.json())
                .then(result => {
                    if (!result.success) {
                        alert(result.message || 'Failed to save loan');
                        return;
                    }
                    alert(result.message || 'Loan saved');
                    loadLoanListForPage(employeeId, result.loan_id || '');
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to save loan');
                });
        }

        function closeLoanFromPage() {
            const employeeId = document.getElementById('loan_employee_id').value;
            if (!employeeId) {
                alert('Please select employee');
                return;
            }

            const selectedLoan = getSelectedLoan();
            if (!selectedLoan) {
                alert('Please select a loan to close');
                return;
            }

            if (String(selectedLoan.status || '') !== 'Active') {
                alert('Selected loan is already closed');
                return;
            }

            if (!confirm('Close loan for selected employee?')) {
                return;
            }

            fetch(`../ajax/getEmployees.php?action=closeLoan&employee_id=${encodeURIComponent(employeeId)}&loan_id=${encodeURIComponent(selectedLoan.id)}`, {
                method: 'POST'
            })
                .then(response => response.json())
                .then(result => {
                    if (!result.success) {
                        alert(result.message || 'Failed to close loan');
                        return;
                    }
                    alert(result.message || 'Loan closed');
                    loadLoanListForPage(employeeId, selectedLoan.id);
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to close loan');
                });
        }

        function saveLoanAdjustmentFromPage() {
            const employeeId = document.getElementById('loan_employee_id').value;
            if (!employeeId) {
                alert('Please select employee');
                return;
            }

            const selectedLoan = getSelectedLoan();
            if (!selectedLoan) {
                alert('Please select a loan for monthly adjustment');
                return;
            }

            const payload = {
                loan_id: selectedLoan.id,
                month: parseInt(document.getElementById('loan_adjustment_month').value || '0', 10) || 0,
                year: parseInt(document.getElementById('loan_adjustment_year').value || '0', 10) || 0,
                override_emi: document.getElementById('loan_override_emi').value || '',
                skip_deduction: (document.getElementById('loan_skip_deduction').value || '0') === '1' ? 1 : 0,
                remarks: (document.getElementById('loan_adjustment_remarks').value || '').trim()
            };

            fetch(`../ajax/getEmployees.php?action=setLoanAdjustment&employee_id=${encodeURIComponent(employeeId)}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
                .then(response => response.json())
                .then(result => {
                    if (!result.success) {
                        alert(result.message || 'Failed to save loan adjustment');
                        return;
                    }
                    alert(result.message || 'Loan adjustment saved');
                    loadLoanListForPage(employeeId, selectedLoan.id);
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to save loan adjustment');
                });
        }

        window.addEventListener('load', function() {
            initLoanSelectors();
            loadEmployeesForLoanPage();

            const employeeSelect = document.getElementById('loan_employee_id');
            if (employeeSelect) {
                employeeSelect.addEventListener('change', onLoanEmployeeChange);
            }

            const loanSelector = document.getElementById('loan_id_select');
            if (loanSelector) {
                loanSelector.addEventListener('change', onLoanSelectionChange);
            }
        });
    </script>
</body>
</html>
