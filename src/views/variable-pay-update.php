<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('variable-pay-update.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Variable Pay Update - Payroll System</title>
    <link rel="stylesheet" href="/css/style.css">
    <style>
        body.variable-pay-page main {
            padding: 14px;
        }

        body.variable-pay-page .page-header {
            margin-bottom: 0.7rem;
            padding-bottom: 0.55rem;
        }

        body.variable-pay-page .page-header h2 {
            font-size: 1.28rem;
            line-height: 1.2;
        }

        body.variable-pay-page .report-filters {
            padding: 0.65rem;
            margin-bottom: 0.65rem;
        }

        body.variable-pay-page .report-filters .form-row {
            grid-template-columns: minmax(130px, 1fr) minmax(130px, 1fr) minmax(130px, 1fr) minmax(150px, 1.1fr) auto;
            gap: 0.5rem;
            margin-bottom: 0;
            align-items: end;
        }

        body.variable-pay-page .report-filters .form-group label {
            margin-bottom: 0.25rem;
            font-size: 0.76rem;
        }

        body.variable-pay-page .report-filters .form-group input,
        body.variable-pay-page .report-filters .form-group select {
            height: 32px;
            padding: 0.32rem 0.42rem;
            font-size: 0.8rem;
        }

        body.variable-pay-page .report-filters .filter-buttons {
            display: flex;
            gap: 0.4rem;
            margin-left: 0;
        }

        body.variable-pay-page .report-filters .filter-buttons .btn {
            height: 32px;
            padding: 0.32rem 0.62rem;
            white-space: nowrap;
        }

        body.variable-pay-page .report-section {
            margin-top: 0;
            overflow-x: auto;
        }

        body.variable-pay-page .variable-pay-table {
            min-width: 980px;
            margin-top: 0;
            font-size: 0.78rem;
        }

        body.variable-pay-page .variable-pay-table th,
        body.variable-pay-page .variable-pay-table td {
            padding: 0.38rem 0.45rem;
            white-space: nowrap;
            vertical-align: middle;
        }

        body.variable-pay-page .variable-pay-table th {
            line-height: 1.15;
            border-bottom-width: 1px;
        }

        body.variable-pay-page .variable-pay-table input.variable-pay-input {
            width: 74px;
            min-width: 74px;
            max-width: 74px;
            height: 28px;
            box-sizing: border-box;
            padding: 0.22rem 0.32rem;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 0.78rem;
            line-height: 1;
            text-align: right;
            font-family: inherit;
            background: #fff;
        }

        body.variable-pay-page .variable-pay-table input.variable-pay-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 2px rgba(102, 126, 234, 0.14);
        }

        body.variable-pay-page .variable-pay-table th:nth-child(2),
        body.variable-pay-page .variable-pay-table td:nth-child(2) {
            min-width: 150px;
            max-width: 220px;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .variable-pay-status {
            display: inline-block;
            min-width: 52px;
            font-size: 0.72rem;
            color: #64748b;
        }

        .variable-pay-status.saving {
            color: #b45309;
        }

        .variable-pay-status.saved {
            color: #15803d;
        }

        .variable-pay-status.failed {
            color: #b91c1c;
        }

        @media (max-width: 900px) {
            body.variable-pay-page .report-filters .form-row {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            body.variable-pay-page .report-filters .filter-buttons {
                grid-column: 1 / -1;
            }
        }

        @media (max-width: 560px) {
            body.variable-pay-page .report-filters .form-row {
                grid-template-columns: 1fr;
            }

            body.variable-pay-page .report-filters .filter-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body class="report-page-compact variable-pay-page">
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>Variable Pay Update</h2>
            </section>

            <section class="report-filters">
                <div class="form-row">
                    <div class="form-group">
                        <label>Branch</label>
                        <select id="variable_branch" onchange="populateVariablePayDepartmentFilter()">
                            <option value="">All Branches</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Department</label>
                        <select id="variable_department" onchange="populateVariablePayDesignationFilter()">
                            <option value="">All Departments</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Designation</label>
                        <select id="variable_designation">
                            <option value="">All Designations</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Search</label>
                        <input type="text" id="variable_search" placeholder="Code or name">
                    </div>
                    <div class="filter-buttons">
                        <button class="btn btn-primary" type="button" onclick="applyVariablePayFilters()">Apply Filter</button>
                        <button class="btn btn-secondary" type="button" onclick="resetVariablePayFilters()">Reset</button>
                    </div>
                </div>
            </section>

            <section class="report-section">
                <table class="table variable-pay-table" id="variablePayTable">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Name</th>
                            <th>Branch</th>
                            <th>Department</th>
                            <th>Incentive</th>
                            <th>Bonus</th>
                            <th>Salary Others</th>
                            <th>Advance</th>
                            <th>Deduction Others</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="variablePayBody"></tbody>
                </table>
            </section>
        </main>
    </div>

    <script src="/js/app.js"></script>
    <script>
        let variableEmployees = [];
        let visibleVariableEmployees = [];
        const variablePaySaveTimers = {};

        function moneyValue(value) {
            const parsed = parseFloat(value || 0);
            return Number.isFinite(parsed) ? parsed.toFixed(2) : '0.00';
        }

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, char => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char]));
        }

        function loadVariablePayEmployees() {
            fetch('../ajax/processPayroll.php?action=getVariablePayRows')
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        alert(data.message || 'Failed to load employees');
                        return;
                    }
                    variableEmployees = Array.isArray(data.data) ? data.data : [];
                    populateVariablePayFilters();
                    applyVariablePayFilters();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to load employees');
                });
        }

        function populateVariablePayFilters() {
            const branchSelect = document.getElementById('variable_branch');
            const selectedBranch = branchSelect.value;
            const branches = [...new Set(variableEmployees.map(emp => emp.branch).filter(Boolean))].sort();
            branchSelect.innerHTML = '<option value="">All Branches</option>';
            branches.forEach(branch => {
                const option = document.createElement('option');
                option.value = branch;
                option.textContent = branch;
                branchSelect.appendChild(option);
            });
            branchSelect.value = branches.includes(selectedBranch) ? selectedBranch : '';
            populateVariablePayDepartmentFilter();
        }

        function populateVariablePayDepartmentFilter() {
            const branch = document.getElementById('variable_branch').value;
            const departmentSelect = document.getElementById('variable_department');
            const selectedDepartment = departmentSelect.value;
            const departments = [...new Set(variableEmployees
                .filter(emp => !branch || emp.branch === branch)
                .map(emp => emp.department)
                .filter(Boolean))]
                .sort();

            departmentSelect.innerHTML = '<option value="">All Departments</option>';
            departments.forEach(department => {
                const option = document.createElement('option');
                option.value = department;
                option.textContent = department;
                departmentSelect.appendChild(option);
            });
            departmentSelect.value = departments.includes(selectedDepartment) ? selectedDepartment : '';
            populateVariablePayDesignationFilter();
        }

        function populateVariablePayDesignationFilter() {
            const branch = document.getElementById('variable_branch').value;
            const department = document.getElementById('variable_department').value;
            const designationSelect = document.getElementById('variable_designation');
            const selectedDesignation = designationSelect.value;
            const designations = [...new Set(variableEmployees
                .filter(emp => !branch || emp.branch === branch)
                .filter(emp => !department || emp.department === department)
                .map(emp => emp.designation)
                .filter(Boolean))]
                .sort();

            designationSelect.innerHTML = '<option value="">All Designations</option>';
            designations.forEach(designation => {
                const option = document.createElement('option');
                option.value = designation;
                option.textContent = designation;
                designationSelect.appendChild(option);
            });
            designationSelect.value = designations.includes(selectedDesignation) ? selectedDesignation : '';
        }

        function applyVariablePayFilters() {
            const branch = document.getElementById('variable_branch').value;
            const department = document.getElementById('variable_department').value;
            const designation = document.getElementById('variable_designation').value;
            const search = String(document.getElementById('variable_search').value || '').trim().toLowerCase();

            visibleVariableEmployees = variableEmployees.filter(emp => {
                if (branch && emp.branch !== branch) return false;
                if (department && emp.department !== department) return false;
                if (designation && emp.designation !== designation) return false;
                const haystack = `${emp.employee_code || ''} ${emp.name || ''}`.toLowerCase();
                return !search || haystack.includes(search);
            });

            renderVariablePayRows();
        }

        function resetVariablePayFilters() {
            document.getElementById('variable_branch').value = '';
            populateVariablePayDepartmentFilter();
            document.getElementById('variable_department').value = '';
            populateVariablePayDesignationFilter();
            document.getElementById('variable_designation').value = '';
            document.getElementById('variable_search').value = '';
            applyVariablePayFilters();
        }

        function renderVariablePayRows() {
            const tbody = document.getElementById('variablePayBody');
            if (!tbody) return;

            if (!visibleVariableEmployees.length) {
                tbody.innerHTML = '<tr><td colspan="10" style="text-align:center;">No employees found.</td></tr>';
                return;
            }

            tbody.innerHTML = visibleVariableEmployees.map(emp => `
                <tr data-employee-id="${escapeHtml(emp.employee_id)}">
                    <td>${escapeHtml(emp.employee_code)}</td>
                    <td>${escapeHtml(emp.name)}</td>
                    <td>${escapeHtml(emp.branch)}</td>
                    <td>${escapeHtml(emp.department)}</td>
                    <td><input type="number" step="0.01" class="variable-incentive variable-pay-input" value="${moneyValue(emp.incentive)}"></td>
                    <td><input type="number" step="0.01" class="variable-bonus variable-pay-input" value="${moneyValue(emp.bonus)}"></td>
                    <td><input type="number" step="0.01" class="variable-salary-others variable-pay-input" value="${moneyValue(emp.salary_others)}"></td>
                    <td><input type="number" step="0.01" class="variable-advance variable-pay-input" value="${moneyValue(emp.advance)}"></td>
                    <td><input type="number" step="0.01" class="variable-deduction-others variable-pay-input" value="${moneyValue(emp.deduction_others)}"></td>
                    <td><span class="variable-pay-status">Ready</span></td>
                </tr>
            `).join('');

            tbody.querySelectorAll('.variable-pay-input').forEach(input => {
                input.addEventListener('change', event => saveVariablePayRow(event.target.closest('tr')));
                input.addEventListener('input', event => scheduleVariablePaySave(event.target.closest('tr')));
            });
        }

        function setVariablePayStatus(row, text, className = '') {
            const status = row?.querySelector('.variable-pay-status');
            if (!status) return;
            status.textContent = text;
            status.className = `variable-pay-status ${className}`.trim();
        }

        function getVariablePayRowItem(row) {
            return {
                employee_id: row.dataset.employeeId,
                incentive: parseFloat(row.querySelector('.variable-incentive').value || 0) || 0,
                bonus: parseFloat(row.querySelector('.variable-bonus').value || 0) || 0,
                salary_others: parseFloat(row.querySelector('.variable-salary-others').value || 0) || 0,
                advance: parseFloat(row.querySelector('.variable-advance').value || 0) || 0,
                deduction_others: parseFloat(row.querySelector('.variable-deduction-others').value || 0) || 0
            };
        }

        function scheduleVariablePaySave(row) {
            if (!row) return;
            const employeeId = row.dataset.employeeId;
            clearTimeout(variablePaySaveTimers[employeeId]);
            setVariablePayStatus(row, 'Editing', '');
            variablePaySaveTimers[employeeId] = setTimeout(() => saveVariablePayRow(row), 700);
        }

        function saveVariablePayRow(row) {
            if (!row) {
                return;
            }

            const employeeId = row.dataset.employeeId;
            clearTimeout(variablePaySaveTimers[employeeId]);
            setVariablePayStatus(row, 'Saving', 'saving');
            const item = getVariablePayRowItem(row);

            fetch('../ajax/processPayroll.php?action=updateVariablePay', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({items: [item]})
            })
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        setVariablePayStatus(row, 'Failed', 'failed');
                        return;
                    }

                    setVariablePayStatus(row, 'Saved', 'saved');
                    const sourceRow = variableEmployees.find(emp => String(emp.employee_id) === String(employeeId));
                    if (sourceRow) {
                        sourceRow.incentive = item.incentive;
                        sourceRow.bonus = item.bonus;
                        sourceRow.salary_others = item.salary_others;
                        sourceRow.advance = item.advance;
                        sourceRow.deduction_others = item.deduction_others;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    setVariablePayStatus(row, 'Failed', 'failed');
                });
        }

        document.addEventListener('DOMContentLoaded', loadVariablePayEmployees);
    </script>
</body>
</html>
