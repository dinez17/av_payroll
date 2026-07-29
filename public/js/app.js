// Global variables
let currentEmployeeId = null;
let employeeList = [];
let currentEditingEmployeeId = null;
let userList = [];
let currentEditingUserId = null;
let currentPasswordUserId = null;
let roleList = [];
let rolePages = [];
let currentEditingRoleId = null;
let currentMasterItemId = null;
let masterOptions = {
    branch: [],
    department: [],
    designation: []
};
let selectedEmployeeIds = new Set();
let currentDisplayedEmployeeIds = [];
let employeeImportErrorsByKey = new Map();
let employeeSortState = {
    columnIndex: -1,
    direction: 'asc'
};
let payrollSortState = {
    columnIndex: -1,
    direction: 'asc'
};
let attendancePageSortState = {
    columnIndex: -1,
    direction: 'asc'
};

function formatDisplayDate(value) {
    if (!value) return '-';

    const text = String(value).trim();
    const isoMatch = text.match(/^(\d{4})-(\d{2})-(\d{2})$/);
    if (isoMatch) {
        return `${isoMatch[3]}-${isoMatch[2]}-${isoMatch[1]}`;
    }

    const parsed = new Date(text);
    if (!Number.isNaN(parsed.getTime())) {
        const day = String(parsed.getDate()).padStart(2, '0');
        const month = String(parsed.getMonth() + 1).padStart(2, '0');
        const year = parsed.getFullYear();
        return `${day}-${month}-${year}`;
    }

    return text;
}

function normalizeDateInputValue(value) {
    if (!value) return '';

    const text = String(value).trim();
    const isoMatch = text.match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (isoMatch) {
        return `${isoMatch[1]}-${isoMatch[2]}-${isoMatch[3]}`;
    }

    const parsed = new Date(text);
    if (Number.isNaN(parsed.getTime())) {
        return '';
    }

    const year = parsed.getFullYear();
    const month = String(parsed.getMonth() + 1).padStart(2, '0');
    const day = String(parsed.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function roundCurrency(value) {
    const amount = Number(value || 0);
    return Number.isFinite(amount) ? Math.round(amount) : 0;
}

function formatRoundedCurrency(value) {
    return String(roundCurrency(value));
}

function activateEmployeeModalDefaultTab() {
    const tabButtons = document.querySelectorAll('#employeeModal .tab-btn');
    const tabContents = document.querySelectorAll('#employeeModal .tab-content');

    tabButtons.forEach(btn => btn.classList.remove('active'));
    tabContents.forEach(tab => tab.classList.remove('active'));

    const firstButton = tabButtons[0];
    const benefitsTab = document.getElementById('benefits');
    if (firstButton) {
        firstButton.classList.add('active');
    }
    if (benefitsTab) {
        benefitsTab.classList.add('active');
    }
}

function initializeEmployeeLoanSelectors() {
    const monthIds = ['loan_start_month', 'loan_adjustment_month'];
    const yearIds = ['loan_start_year', 'loan_adjustment_year'];
    const now = new Date();
    const currentMonth = now.getMonth() + 1;
    const currentYear = now.getFullYear();
    const monthNames = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

    monthIds.forEach((id) => {
        const select = document.getElementById(id);
        if (!select) return;
        select.innerHTML = '';
        for (let i = 1; i <= 12; i++) {
            const option = document.createElement('option');
            option.value = String(i);
            option.textContent = monthNames[i];
            select.appendChild(option);
        }
        select.value = String(currentMonth);
    });

    yearIds.forEach((id) => {
        const select = document.getElementById(id);
        if (!select) return;
        select.innerHTML = '';
        for (let y = currentYear - 1; y <= currentYear + 5; y++) {
            const option = document.createElement('option');
            option.value = String(y);
            option.textContent = String(y);
            select.appendChild(option);
        }
        select.value = String(currentYear);
    });
}

function resetEmployeeLoanInputs() {
    const loanName = document.getElementById('loan_name');
    const principal = document.getElementById('loan_principal_amount');
    const emi = document.getElementById('loan_emi_amount');
    const overrideEmi = document.getElementById('loan_override_emi');
    const remarks = document.getElementById('loan_adjustment_remarks');
    const skip = document.getElementById('loan_skip_deduction');
    const ledgerBody = document.getElementById('employeeLoanLedgerBody');

    if (loanName) loanName.value = '';
    if (principal) principal.value = '';
    if (emi) emi.value = '';
    if (overrideEmi) overrideEmi.value = '';
    if (remarks) remarks.value = '';
    if (skip) skip.value = '0';
    if (ledgerBody) ledgerBody.innerHTML = '<tr><td colspan="7">No loan ledger entries.</td></tr>';

    initializeEmployeeLoanSelectors();
}

function loadEmployeeLoanDetails(employeeId) {
    if (!employeeId) return;

    fetch(`../ajax/getEmployees.php?action=getLoan&employee_id=${encodeURIComponent(employeeId)}`)
        .then(response => response.json())
        .then(result => {
            if (!result.success) return;

            const loan = result.data || null;
            if (!loan) return;

            const loanName = document.getElementById('loan_name');
            const principal = document.getElementById('loan_principal_amount');
            const emi = document.getElementById('loan_emi_amount');
            const startMonth = document.getElementById('loan_start_month');
            const startYear = document.getElementById('loan_start_year');

            if (loanName) loanName.value = loan.loan_name || 'Employee Loan';
            if (principal) principal.value = loan.principal_amount || '';
            if (emi) emi.value = loan.emi_amount || '';
            if (startMonth && loan.start_month) startMonth.value = String(loan.start_month);
            if (startYear && loan.start_year) startYear.value = String(loan.start_year);
        })
        .catch(error => {
            console.error('Error loading employee loan details:', error);
        });
}

function loadEmployeeLoanLedger(employeeId) {
    const ledgerBody = document.getElementById('employeeLoanLedgerBody');
    if (!ledgerBody || !employeeId) return;

    fetch(`../ajax/getEmployees.php?action=getLoanLedger&employee_id=${encodeURIComponent(employeeId)}&limit=24`)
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

                const monthLabel = `${monthNames[parseInt(entry.month, 10)] || entry.month}-${entry.year}`;
                ledgerBody.innerHTML += `
                    <tr>
                        <td>${monthLabel}</td>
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
            console.error('Error loading employee loan ledger:', error);
            ledgerBody.innerHTML = '<tr><td colspan="7">Failed to load loan ledger.</td></tr>';
        });
}

function saveEmployeeLoanConfig() {
    if (!currentEditingEmployeeId) {
        alert('Please save employee first, then configure loan.');
        return;
    }

    const payload = {
        loan_name: (document.getElementById('loan_name')?.value || '').trim() || 'Employee Loan',
        principal_amount: parseFloat(document.getElementById('loan_principal_amount')?.value || '0') || 0,
        emi_amount: parseFloat(document.getElementById('loan_emi_amount')?.value || '0') || 0,
        start_month: parseInt(document.getElementById('loan_start_month')?.value || '0', 10) || 0,
        start_year: parseInt(document.getElementById('loan_start_year')?.value || '0', 10) || 0
    };

    fetch(`../ajax/getEmployees.php?action=setLoan&employee_id=${encodeURIComponent(currentEditingEmployeeId)}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(payload)
    })
        .then(response => response.json())
        .then(result => {
            if (!result.success) {
                alert(result.message || 'Failed to save loan');
                return;
            }

            alert(result.message || 'Loan saved successfully');
            loadEmployeeLoanDetails(currentEditingEmployeeId);
            loadEmployeeLoanLedger(currentEditingEmployeeId);
        })
        .catch(error => {
            console.error('Error saving loan:', error);
            alert('Failed to save loan');
        });
}

function closeEmployeeLoanConfig() {
    if (!currentEditingEmployeeId) {
        alert('Please select an employee first.');
        return;
    }

    if (!confirm('Close this employee loan?')) {
        return;
    }

    fetch(`../ajax/getEmployees.php?action=closeLoan&employee_id=${encodeURIComponent(currentEditingEmployeeId)}`, {
        method: 'POST'
    })
        .then(response => response.json())
        .then(result => {
            if (!result.success) {
                alert(result.message || 'Failed to close loan');
                return;
            }

            alert(result.message || 'Loan closed successfully');
            resetEmployeeLoanInputs();
            loadEmployeeLoanLedger(currentEditingEmployeeId);
        })
        .catch(error => {
            console.error('Error closing loan:', error);
            alert('Failed to close loan');
        });
}

function saveEmployeeLoanAdjustment() {
    if (!currentEditingEmployeeId) {
        alert('Please save employee first, then add loan adjustment.');
        return;
    }

    const payload = {
        month: parseInt(document.getElementById('loan_adjustment_month')?.value || '0', 10) || 0,
        year: parseInt(document.getElementById('loan_adjustment_year')?.value || '0', 10) || 0,
        override_emi: document.getElementById('loan_override_emi')?.value || '',
        skip_deduction: (document.getElementById('loan_skip_deduction')?.value || '0') === '1' ? 1 : 0,
        remarks: (document.getElementById('loan_adjustment_remarks')?.value || '').trim()
    };

    fetch(`../ajax/getEmployees.php?action=setLoanAdjustment&employee_id=${encodeURIComponent(currentEditingEmployeeId)}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(payload)
    })
        .then(response => response.json())
        .then(result => {
            if (!result.success) {
                alert(result.message || 'Failed to save loan adjustment');
                return;
            }

            alert(result.message || 'Loan adjustment saved');
            loadEmployeeLoanLedger(currentEditingEmployeeId);
        })
        .catch(error => {
            console.error('Error saving loan adjustment:', error);
            alert('Failed to save loan adjustment');
        });
}

function compareByEmployeeCodeAsc(a, b) {
    const codeA = String(a?.employee_code || '').trim();
    const codeB = String(b?.employee_code || '').trim();
    return codeA.localeCompare(codeB, undefined, { numeric: true, sensitivity: 'base' });
}

function escapeHtmlAttribute(value) {
    return String(value || '')
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function appendEmployeeImportIssue(map, key, issueText) {
    if (!key) return;

    const existing = map.get(key) || [];
    if (!existing.includes(issueText)) {
        existing.push(issueText);
        map.set(key, existing);
    }
}

function resetEmployeeImportErrorIndicator() {
    employeeImportErrorsByKey = new Map();
}

function showEmployeeImportErrorIndicator(summary) {
    const failedRows = Array.isArray(summary?.failed_rows) ? summary.failed_rows : [];
    const nextMap = new Map();

    failedRows.forEach((row) => {
        const employeeCode = String(row?.employee_code || '').trim().toLowerCase();
        const mobile = String(row?.mobile || '').trim();
        const name = String(row?.name || '').trim().toLowerCase();
        const line = Number(row?.line || 0);
        const message = String(row?.error || 'Invalid row data').trim();
        const issueText = `${line > 0 ? `Line ${line}` : 'Line ?'}: ${message}`;

        appendEmployeeImportIssue(nextMap, employeeCode ? `code:${employeeCode}` : '', issueText);
        appendEmployeeImportIssue(nextMap, mobile ? `mobile:${mobile}` : '', issueText);
        appendEmployeeImportIssue(nextMap, (name && mobile) ? `name_mobile:${name}|${mobile}` : '', issueText);
    });

    employeeImportErrorsByKey = nextMap;
}

function getEmployeeImportIssueForEmployee(emp) {
    if (!emp) return '';

    const keys = [];
    const employeeCode = String(emp.employee_code || '').trim().toLowerCase();
    const mobile = String(emp.mobile || '').trim();
    const name = String(emp.name || '').trim().toLowerCase();

    if (employeeCode) keys.push(`code:${employeeCode}`);
    if (mobile) keys.push(`mobile:${mobile}`);
    if (name && mobile) keys.push(`name_mobile:${name}|${mobile}`);

    const issues = [];
    keys.forEach((key) => {
        const hits = employeeImportErrorsByKey.get(key);
        if (Array.isArray(hits)) {
            hits.forEach((text) => {
                if (!issues.includes(text)) {
                    issues.push(text);
                }
            });
        }
    });

    return issues.join('\n');
}

// ============ EMPLOYEE MANAGEMENT ============

// Load all employees
function loadEmployees() {
    fetch('../ajax/getEmployees.php?action=getAll')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                employeeList = data.data;
                const availableIds = new Set(employeeList.map(emp => String(emp.id)));
                selectedEmployeeIds = new Set([...selectedEmployeeIds].filter(id => availableIds.has(String(id))));
                displayEmployees(data.data);
                loadEmployeeSelect();
                populateEmployeeFilterOptions();
            }
        })
        .catch(error => console.error('Error:', error));
}

// Display employees in table
function displayEmployees(employees) {
    const tbody = document.getElementById('employeeBody');
    if (!tbody) return;

    const sortedEmployees = [...employees].sort(compareByEmployeeCodeAsc);

    currentDisplayedEmployeeIds = sortedEmployees.map(emp => String(emp.id));
    
    tbody.innerHTML = '';
    if (sortedEmployees.length === 0) {
        tbody.innerHTML = '<tr><td colspan="14">No employees found for selected filters.</td></tr>';
        updateSelectAllEmployeeCheckbox();
        updateDeleteSelectedEmployeesButton();
        return;
    }

    sortedEmployees.forEach(emp => {
        const employeeId = String(emp.id);
        const checked = selectedEmployeeIds.has(employeeId) ? 'checked' : '';
        const rowImportIssue = getEmployeeImportIssueForEmployee(emp);
        const row = `
            <tr>
                <td><input type="checkbox" class="employee-row-checkbox" value="${emp.id}" ${checked} onchange="toggleEmployeeSelection(${emp.id}, this.checked)"></td>
                <td>${emp.employee_code}</td>
                <td>${emp.name}</td>
                <td>${emp.gender}</td>
                <td>${emp.mobile}</td>
                <td>${formatDisplayDate(emp.dob)}</td>
                <td>${formatDisplayDate(emp.doj)}</td>
                <td>${formatDisplayDate(emp.left_date)}</td>
                <td>${formatDisplayDate(emp.rejoin_date)}</td>
                <td>${emp.status || 'Active'}</td>
                <td>${emp.department}</td>
                <td>${emp.designation}</td>
                <td>${emp.salary_receiving_mode || 'Bank'}</td>
                <td>
                    <div class="employee-action-group">
                        <button class="btn btn-sm btn-info icon-only-btn" onclick="editEmployee(${emp.id})" title="Edit" aria-label="Edit employee">${getActionIcon('edit')}</button>
                        <button class="btn btn-sm btn-danger icon-only-btn" onclick="deleteEmployee(${emp.id})" title="Delete" aria-label="Delete employee">${getActionIcon('delete')}</button>
                        <button class="btn btn-sm btn-warning icon-only-btn" onclick="viewEmployeeDetails(${emp.id})" title="View" aria-label="View employee">${getActionIcon('view')}</button>
                        ${rowImportIssue ? `<span class="row-import-error-indicator" title="${escapeHtmlAttribute(rowImportIssue)}" aria-label="Import issues present">!</span>` : ''}
                    </div>
                </td>
            </tr>
        `;
        tbody.innerHTML += row;
    });

    updateSelectAllEmployeeCheckbox();
    updateDeleteSelectedEmployeesButton();
    enableEmployeeTableSorting();
}

function getActionIcon(iconName) {
    const icons = {
        edit: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>',
        delete: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M6 6l1 15h10l1-15"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>',
        view: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>'
    };

    return icons[iconName] || '';
}

function normalizeEmployeeSortValue(rawValue, type) {
    const value = String(rawValue || '').trim();

    if (type === 'date') {
        const ddmmyyyy = value.match(/^(\d{2})-(\d{2})-(\d{4})$/);
        if (ddmmyyyy) {
            return Number(`${ddmmyyyy[3]}${ddmmyyyy[2]}${ddmmyyyy[1]}`);
        }

        const yyyymmdd = value.match(/^(\d{4})-(\d{2})-(\d{2})$/);
        if (yyyymmdd) {
            return Number(`${yyyymmdd[1]}${yyyymmdd[2]}${yyyymmdd[3]}`);
        }

        const parsed = new Date(value);
        return Number.isNaN(parsed.getTime()) ? 0 : parsed.getTime();
    }

    return value.toLowerCase();
}

function updateEmployeeSortIndicators(activeIndex, direction) {
    const headers = document.querySelectorAll('#employeeTable thead th');
    headers.forEach((header, index) => {
        if (header.getAttribute('data-sortable') === 'false') {
            return;
        }

        const base = header.getAttribute('data-label') || header.textContent.replace(/[\u25B2\u25BC]/g, '').trim();
        header.setAttribute('data-label', base);

        if (index === activeIndex) {
            header.textContent = `${base} ${direction === 'asc' ? '▲' : '▼'}`;
        } else {
            header.textContent = base;
        }
    });
}

function sortEmployeeTableByColumn(columnIndex, valueType) {
    const tbody = document.getElementById('employeeBody');
    if (!tbody) return;

    const rows = Array.from(tbody.querySelectorAll('tr')).filter(row => row.cells.length > 1);
    if (rows.length <= 1) return;

    let direction = 'asc';
    if (employeeSortState.columnIndex === columnIndex) {
        direction = employeeSortState.direction === 'asc' ? 'desc' : 'asc';
    }

    rows.sort((rowA, rowB) => {
        const cellA = rowA.cells[columnIndex] ? rowA.cells[columnIndex].textContent : '';
        const cellB = rowB.cells[columnIndex] ? rowB.cells[columnIndex].textContent : '';

        const valA = normalizeEmployeeSortValue(cellA, valueType);
        const valB = normalizeEmployeeSortValue(cellB, valueType);

        if (valA < valB) return direction === 'asc' ? -1 : 1;
        if (valA > valB) return direction === 'asc' ? 1 : -1;
        return 0;
    });

    tbody.innerHTML = '';
    rows.forEach(row => tbody.appendChild(row));

    employeeSortState = {
        columnIndex,
        direction
    };

    updateEmployeeSortIndicators(columnIndex, direction);
}

function enableEmployeeTableSorting() {
    const headers = Array.from(document.querySelectorAll('#employeeTable thead th'));
    if (headers.length === 0) {
        return;
    }

    employeeSortState = {
        columnIndex: -1,
        direction: 'asc'
    };

    headers.forEach((header, index) => {
        if (header.getAttribute('data-sortable') === 'false') {
            header.style.cursor = 'default';
            header.onclick = null;
            return;
        }

        const type = header.getAttribute('data-sort-type') || 'text';
        const label = header.textContent.replace(/[\u25B2\u25BC]/g, '').trim();
        header.setAttribute('data-label', label);
        header.style.cursor = 'pointer';
        header.onclick = () => sortEmployeeTableByColumn(index, type);
    });
}

function toggleEmployeeSelection(id, isChecked) {
    const employeeId = String(id);
    if (isChecked) {
        selectedEmployeeIds.add(employeeId);
    } else {
        selectedEmployeeIds.delete(employeeId);
    }

    updateSelectAllEmployeeCheckbox();
    updateDeleteSelectedEmployeesButton();
}

function toggleSelectAllEmployees(isChecked) {
    currentDisplayedEmployeeIds.forEach(employeeId => {
        if (isChecked) {
            selectedEmployeeIds.add(String(employeeId));
        } else {
            selectedEmployeeIds.delete(String(employeeId));
        }
    });

    document.querySelectorAll('.employee-row-checkbox').forEach(checkbox => {
        checkbox.checked = isChecked;
    });

    updateSelectAllEmployeeCheckbox();
    updateDeleteSelectedEmployeesButton();
}

function updateSelectAllEmployeeCheckbox() {
    const selectAllCheckbox = document.getElementById('employee_select_all');
    if (!selectAllCheckbox) {
        return;
    }

    const totalVisible = currentDisplayedEmployeeIds.length;
    if (totalVisible === 0) {
        selectAllCheckbox.checked = false;
        selectAllCheckbox.indeterminate = false;
        selectAllCheckbox.disabled = true;
        return;
    }

    selectAllCheckbox.disabled = false;
    const selectedVisibleCount = currentDisplayedEmployeeIds.filter(id => selectedEmployeeIds.has(String(id))).length;
    selectAllCheckbox.checked = selectedVisibleCount === totalVisible;
    selectAllCheckbox.indeterminate = selectedVisibleCount > 0 && selectedVisibleCount < totalVisible;
}

function updateDeleteSelectedEmployeesButton() {
    const deleteBtn = document.getElementById('deleteSelectedEmployeesBtn');
    if (!deleteBtn) {
        return;
    }

    const selectedCount = selectedEmployeeIds.size;
    deleteBtn.disabled = selectedCount === 0;
    deleteBtn.textContent = selectedCount > 0
        ? `Delete Selected (${selectedCount})`
        : 'Delete Selected';
}

function fetchMasterValues(masterType) {
    return fetch(`../ajax/masterData.php?action=getAll&type=${encodeURIComponent(masterType)}`)
        .then(response => response.json())
        .then(data => {
            if (!data.success || !Array.isArray(data.data)) {
                return [];
            }

            return data.data
                .map(item => (item.name || '').trim())
                .filter(Boolean)
                .sort((a, b) => a.localeCompare(b));
        })
        .catch(() => []);
}

function loadMasterOptionsForEmployees() {
    const hasEmployeeFilters = document.getElementById('employee_filter_branch')
        || document.getElementById('branch')
        || document.getElementById('employee_filter_department')
        || document.getElementById('department')
        || document.getElementById('employee_filter_designation')
        || document.getElementById('designation');

    if (!hasEmployeeFilters) {
        return Promise.resolve();
    }

    return Promise.all([
        fetchMasterValues('branch'),
        fetchMasterValues('department'),
        fetchMasterValues('designation')
    ]).then(([branches, departments, designations]) => {
        masterOptions.branch = branches;
        masterOptions.department = departments;
        masterOptions.designation = designations;

        populateEmployeeFilterOptions();
    });
}

function populateEmployeeFilterOptions() {
    const branchSelect = document.getElementById('employee_filter_branch');
    const departmentSelect = document.getElementById('employee_filter_department');
    const designationSelect = document.getElementById('employee_filter_designation');

    if (!branchSelect || !departmentSelect || !designationSelect) {
        return;
    }

    const selectedBranch = branchSelect.value;
    const selectedDepartment = departmentSelect.value;
    const selectedDesignation = designationSelect.value;

    const branches = masterOptions.branch.length ? masterOptions.branch : getUniqueEmployeeValues('branch');
    const departments = masterOptions.department.length ? masterOptions.department : getUniqueEmployeeValues('department');
    const designations = masterOptions.designation.length ? masterOptions.designation : getUniqueEmployeeValues('designation');

    setSelectOptions(branchSelect, branches, 'All Branches', selectedBranch);
    setSelectOptions(departmentSelect, departments, 'All Departments', selectedDepartment);
    setSelectOptions(designationSelect, designations, 'All Designations', selectedDesignation);

    updateEmployeeDepartmentFilterOptions(false);
}

function updateEmployeeDepartmentFilterOptions(resetDesignation = true) {
    const departmentSelect = document.getElementById('employee_filter_department');
    const designationSelect = document.getElementById('employee_filter_designation');

    if (!departmentSelect || !designationSelect) {
        return;
    }

    const previousDepartment = departmentSelect.value;
    const departments = masterOptions.department.length ? masterOptions.department : getUniqueEmployeeValues('department');
    setSelectOptions(departmentSelect, departments, 'All Departments', previousDepartment);

    if (resetDesignation) {
        designationSelect.value = '';
    }

    updateEmployeeDesignationFilterOptions();
}

function updateEmployeeDesignationFilterOptions() {
    const designationSelect = document.getElementById('employee_filter_designation');

    if (!designationSelect) {
        return;
    }

    const previousDesignation = designationSelect.value;
    const designations = masterOptions.designation.length ? masterOptions.designation : getUniqueEmployeeValues('designation');
    setSelectOptions(designationSelect, designations, 'All Designations', previousDesignation);
}

function applyEmployeeFilters() {
    const selectedBranch = document.getElementById('employee_filter_branch')?.value || '';
    const selectedDepartment = document.getElementById('employee_filter_department')?.value || '';
    const selectedDesignation = document.getElementById('employee_filter_designation')?.value || '';
    const selectedSalaryMode = document.getElementById('employee_filter_salary_mode')?.value || '';
    const searchTerm = (document.getElementById('employee_search_input')?.value || '').trim().toLowerCase();

    const filteredEmployees = employeeList.filter(emp => {
        const branchMatch = !selectedBranch || emp.branch === selectedBranch;
        const departmentMatch = !selectedDepartment || emp.department === selectedDepartment;
        const designationMatch = !selectedDesignation || emp.designation === selectedDesignation;
        const salaryMode = emp.salary_receiving_mode || 'Bank';
        const salaryModeMatch = !selectedSalaryMode || salaryMode === selectedSalaryMode;
        const searchableText = [
            emp.employee_code,
            emp.name,
            emp.mobile,
            emp.branch,
            emp.department,
            emp.designation,
            salaryMode
        ]
            .filter(Boolean)
            .join(' ')
            .toLowerCase();
        const searchMatch = !searchTerm || searchableText.includes(searchTerm);

        return branchMatch && departmentMatch && designationMatch && salaryModeMatch && searchMatch;
    });

    displayEmployees(filteredEmployees);
}

function resetEmployeeFilters() {
    const branchSelect = document.getElementById('employee_filter_branch');
    const departmentSelect = document.getElementById('employee_filter_department');
    const designationSelect = document.getElementById('employee_filter_designation');
    const salaryModeSelect = document.getElementById('employee_filter_salary_mode');

    if (branchSelect) branchSelect.value = '';
    if (departmentSelect) departmentSelect.value = '';
    if (designationSelect) designationSelect.value = '';
    if (salaryModeSelect) salaryModeSelect.value = '';
    const searchInput = document.getElementById('employee_search_input');
    if (searchInput) searchInput.value = '';

    populateEmployeeFilterOptions();
    displayEmployees(employeeList);
}

function setupEmployeeSearch() {
    const searchInput = document.getElementById('employee_search_input');
    if (!searchInput) return;

    searchInput.addEventListener('input', applyEmployeeFilters);
}

function getUniqueEmployeeValues(field, filters = {}) {
    return [...new Set(employeeList
        .filter(emp => {
            if (filters.branch && emp.branch !== filters.branch) return false;
            if (filters.department && emp.department !== filters.department) return false;
            return true;
        })
        .map(emp => emp[field])
        .filter(Boolean))]
        .sort();
}

function setSelectOptions(selectElement, values, placeholder, selectedValue = '') {
    if (!selectElement) return;

    selectElement.innerHTML = `<option value="">${placeholder}</option>`;
    values.forEach(value => {
        const option = document.createElement('option');
        option.value = value;
        option.textContent = value;
        selectElement.appendChild(option);
    });

    if (selectedValue && !values.includes(selectedValue)) {
        const option = document.createElement('option');
        option.value = selectedValue;
        option.textContent = selectedValue;
        selectElement.appendChild(option);
    }

    selectElement.value = selectedValue || '';
}

function updateEmployeeFormDepartmentOptions(selectedDepartment = '', selectedDesignation = '') {
    const departmentSelect = document.getElementById('department');

    const departments = masterOptions.department.length ? masterOptions.department : getUniqueEmployeeValues('department');
    setSelectOptions(departmentSelect, departments, 'Select Department', selectedDepartment);

    updateEmployeeFormDesignationOptions(selectedDesignation);
}

function updateEmployeeFormDesignationOptions(selectedDesignation = '') {
    const designationSelect = document.getElementById('designation');

    const designations = masterOptions.designation.length ? masterOptions.designation : getUniqueEmployeeValues('designation');
    setSelectOptions(designationSelect, designations, 'Select Designation', selectedDesignation);
}

function populateEmployeeFormSelectOptions(selectedValues = {}) {
    const branchSelect = document.getElementById('branch');
    const branches = masterOptions.branch.length ? masterOptions.branch : getUniqueEmployeeValues('branch');
    setSelectOptions(branchSelect, branches, 'Select Branch', selectedValues.branch || '');

    updateEmployeeFormDepartmentOptions(selectedValues.department || '', selectedValues.designation || '');
}

function triggerEmployeeImport() {
    const fileInput = document.getElementById('employee_import_file');
    if (!fileInput) return;

    resetEmployeeImportErrorIndicator();
    fileInput.value = '';
    fileInput.click();
}

function importEmployeesFromFile(event) {
    const file = event.target.files && event.target.files[0];
    if (!file) return;

    const formData = new FormData();
    formData.append('file', file);

    fetch('../ajax/getEmployees.php?action=bulkImport', {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                resetEmployeeImportErrorIndicator();
                alert('Error: ' + (data.message || 'Bulk import failed'));
                return;
            }

            const summary = data.data || {};
            const errors = (summary.errors || []).slice(0, 5);
            showEmployeeImportErrorIndicator(summary);
            const message = [
                data.message || 'Bulk import completed',
                `Created: ${summary.created || 0}`,
                `Updated: ${summary.updated || 0}`,
                `Failed: ${summary.failed || 0}`,
                errors.length ? '\nHover the red icon near View button in affected employee rows for details.' : ''
            ].join('\n');

            alert(message);
            loadEmployees();
        })
        .catch(error => {
            resetEmployeeImportErrorIndicator();
            console.error('Error:', error);
            alert('Error importing employees');
        });
}

// ============ MASTER DATA MANAGEMENT ============
function getCurrentMasterConfig() {
    const masterPage = document.getElementById('masterPage');
    if (!masterPage) return null;

    const type = (masterPage.dataset.masterType || '').trim();
    const label = (masterPage.dataset.masterLabel || '').trim();
    if (!type || !label) return null;

    return { type, label };
}

function getMasterIdInput() {
    const form = document.getElementById('masterForm');
    if (!form) return null;

    let input = document.getElementById('master_item_id');
    if (!input) {
        input = document.createElement('input');
        input.type = 'hidden';
        input.id = 'master_item_id';
        input.name = 'master_item_id';
        form.appendChild(input);
    }

    return input;
}

function loadMasterItems() {
    const config = getCurrentMasterConfig();
    const tbody = document.getElementById('masterBody');
    if (!config || !tbody) return;

    const mastersWithCount = ['branch', 'department', 'designation'];
    const hasEmployeeCountColumn = mastersWithCount.includes(config.type);
    const isBranchMaster = config.type === 'branch';

    fetch(`../ajax/masterData.php?action=getAll&type=${encodeURIComponent(config.type)}`)
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                alert(data.message || `Failed to load ${config.label}`);
                return;
            }

            const items = Array.isArray(data.data) ? data.data : [];
            tbody.innerHTML = '';

            if (items.length === 0) {
                const colSpan = isBranchMaster ? 5 : (hasEmployeeCountColumn ? 4 : 3);
                tbody.innerHTML = `<tr><td colspan="${colSpan}">No ${config.label.toLowerCase()} records found.</td></tr>`;
                return;
            }

            items.forEach(item => {
                const safeName = (item.name || '')
                    .replace(/&/g, '&amp;')
                    .replace(/"/g, '&quot;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;');
                const codePrefix = (item.code_prefix || '').toString();
                const safePrefix = codePrefix
                    .replace(/&/g, '&amp;')
                    .replace(/"/g, '&quot;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;');
                const employeeCount = parseInt(item.employee_count || 0, 10);
                const deleteDisabled = hasEmployeeCountColumn && employeeCount > 0;
                const row = `
                    <tr>
                        <td>${item.name || ''}</td>
                        ${isBranchMaster ? `<td>${codePrefix || '-'}</td>` : ''}
                        ${hasEmployeeCountColumn ? `<td>${employeeCount}</td>` : ''}
                        <td>${item.created_at ? new Date(item.created_at).toLocaleDateString() : '-'}</td>
                        <td>
                            <button class="btn btn-sm btn-info" data-id="${item.id}" data-name="${safeName}" data-prefix="${safePrefix}" onclick="editMasterItem(this)">Edit</button>
                            <button class="btn btn-sm btn-danger" onclick="deleteMasterItem(${item.id})" ${deleteDisabled ? `disabled title="Cannot delete ${config.label.toLowerCase()} with assigned employees"` : ''}>Delete</button>
                        </td>
                    </tr>
                `;
                tbody.innerHTML += row;
            });
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to load master data');
        });
}

function openMasterModal() {
    const config = getCurrentMasterConfig();
    const modal = document.getElementById('masterModal');
    const form = document.getElementById('masterForm');
    if (!config || !modal || !form) return;

    currentMasterItemId = null;
    form.reset();

    const idInput = getMasterIdInput();
    if (idInput) {
        idInput.value = '';
    }

    const title = document.getElementById('masterModalTitle');
    if (title) title.textContent = `Add ${config.label}`;

    const label = document.getElementById('masterNameLabel');
    if (label) label.textContent = `${config.label} Name`;

    const submitBtn = document.getElementById('masterSubmitBtn');
    if (submitBtn) submitBtn.textContent = `Save ${config.label}`;

    const prefixInput = document.getElementById('master_code_prefix');
    const prefixGroup = document.getElementById('masterPrefixGroup');
    if (prefixGroup) {
        prefixGroup.style.display = config.type === 'branch' ? 'block' : 'none';
    }
    if (prefixInput) {
        prefixInput.value = '';
    }

    modal.style.display = 'block';
}

function editMasterItem(buttonElement) {
    const config = getCurrentMasterConfig();
    const modal = document.getElementById('masterModal');
    if (!config || !modal || !buttonElement) return;

    const id = parseInt(buttonElement.getAttribute('data-id') || '', 10);
    const name = buttonElement.getAttribute('data-name') || '';
    const prefix = buttonElement.getAttribute('data-prefix') || '';
    if (!id) {
        alert('Invalid record selected for edit');
        return;
    }

    currentMasterItemId = id;
    const idInput = getMasterIdInput();
    if (idInput) {
        idInput.value = String(id);
    }

    const nameInput = document.getElementById('master_name');
    if (nameInput) nameInput.value = name || '';

    const prefixInput = document.getElementById('master_code_prefix');
    const prefixGroup = document.getElementById('masterPrefixGroup');
    if (prefixGroup) {
        prefixGroup.style.display = config.type === 'branch' ? 'block' : 'none';
    }
    if (prefixInput) {
        prefixInput.value = config.type === 'branch' ? (prefix || '') : '';
    }

    const title = document.getElementById('masterModalTitle');
    if (title) title.textContent = `Edit ${config.label}`;

    const label = document.getElementById('masterNameLabel');
    if (label) label.textContent = `${config.label} Name`;

    const submitBtn = document.getElementById('masterSubmitBtn');
    if (submitBtn) submitBtn.textContent = `Update ${config.label}`;

    modal.style.display = 'block';
}

function closeMasterModal() {
    const modal = document.getElementById('masterModal');
    if (modal) {
        modal.style.display = 'none';
    }

    const idInput = getMasterIdInput();
    if (idInput) {
        idInput.value = '';
    }

    const prefixInput = document.getElementById('master_code_prefix');
    if (prefixInput) {
        prefixInput.value = '';
    }

    currentMasterItemId = null;
}

function saveMasterItem(event) {
    event.preventDefault();

    const config = getCurrentMasterConfig();
    if (!config) return;

    const name = (document.getElementById('master_name')?.value || '').trim();
    if (!name) {
        alert(`${config.label} name is required`);
        return;
    }

    const payload = { name };
    if (config.type === 'branch') {
        const prefixInput = document.getElementById('master_code_prefix');
        const prefix = (prefixInput?.value || '').trim().toUpperCase();
        if (!prefix) {
            alert('Branch prefix is required');
            return;
        }

        if (!/^[A-Z0-9]{2,20}$/.test(prefix)) {
            alert('Branch prefix must be 2-20 letters/numbers');
            return;
        }

        payload.code_prefix = prefix;
    }

    const idInput = getMasterIdInput();
    const editId = parseInt((idInput?.value || '').trim(), 10);
    const isEditMode = Number.isInteger(editId) && editId > 0;
    const params = new URLSearchParams({
        action: isEditMode ? 'update' : 'create',
        type: config.type
    });
    if (isEditMode) {
        params.set('id', String(editId));
    }

    fetch(`../ajax/masterData.php?${params.toString()}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(payload)
    })
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                alert(data.message || `Failed to save ${config.label}`);
                return;
            }

            closeMasterModal();
            loadMasterItems();
        })
        .catch(error => {
            console.error('Error:', error);
            alert(`Failed to save ${config.label}`);
        });
}

function deleteMasterItem(id) {
    const config = getCurrentMasterConfig();
    if (!config) return;

    if (!confirm(`Are you sure you want to delete this ${config.label.toLowerCase()}?`)) {
        return;
    }

    fetch(`../ajax/masterData.php?action=delete&type=${encodeURIComponent(config.type)}&id=${id}`, {
        method: 'POST'
    })
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                alert(data.message || `Failed to delete ${config.label}`);
                return;
            }

            loadMasterItems();
        })
        .catch(error => {
            console.error('Error:', error);
            alert(`Failed to delete ${config.label}`);
        });
}

function initializeMasterPage() {
    const config = getCurrentMasterConfig();
    if (!config) return;

    const form = document.getElementById('masterForm');
    if (form) {
        form.addEventListener('submit', saveMasterItem);
    }

    loadMasterItems();
}

// ============ USER MANAGEMENT ============
function loadUsers() {
    const tbody = document.getElementById('userBody');
    if (!tbody) return;

    fetch('../ajax/users.php?action=getAll')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                userList = data.data || [];
                displayUsers(userList);
            } else {
                alert(data.message || 'Failed to load users');
            }
        })
        .catch(error => console.error('Error:', error));
}

function displayUsers(users) {
    const tbody = document.getElementById('userBody');
    if (!tbody) return;

    tbody.innerHTML = '';

    if (!users.length) {
        tbody.innerHTML = '<tr><td colspan="8">No users found.</td></tr>';
        return;
    }

    users.forEach(user => {
        const row = `
            <tr>
                <td>${user.full_name}</td>
                <td>${user.username}</td>
                <td>${user.email}</td>
                <td>${user.branch || '-'}</td>
                <td>${user.role}</td>
                <td>${user.status}</td>
                <td>${new Date(user.created_at).toLocaleDateString()}</td>
                <td>
                    <button class="btn btn-sm btn-info" onclick="editUser(${user.id})">Edit</button>
                    <button class="btn btn-sm btn-warning" onclick="openPasswordModal(${user.id})">Password</button>
                    <button class="btn btn-sm btn-danger" onclick="deleteUser(${user.id})">Delete</button>
                </td>
            </tr>
        `;
        tbody.innerHTML += row;
    });
}

function loadUserBranchOptions(selectedBranch = '') {
    const branchSelect = document.getElementById('user_branch');
    if (!branchSelect) return Promise.resolve();

    return fetchMasterValues('branch').then(branches => {
        masterOptions.branch = branches;
        setSelectOptions(branchSelect, branches, 'Select Branch', selectedBranch);
    });
}

function loadUserRoleOptions(selectedRole = '') {
    const roleSelect = document.getElementById('user_role');
    if (!roleSelect) return Promise.resolve();

    return fetch('../ajax/roles.php?action=active')
        .then(response => response.json())
        .then(data => {
            const roles = data.success && Array.isArray(data.data)
                ? data.data.map(role => role.name).filter(Boolean)
                : ['Admin', 'HR', 'Manager'];
            setSelectOptions(roleSelect, roles, 'Select Role', selectedRole || 'HR');
        })
        .catch(() => {
            setSelectOptions(roleSelect, ['Admin', 'HR', 'Manager'], 'Select Role', selectedRole || 'HR');
        });
}

// ============ ROLE MASTER ============
function loadRoles() {
    const tbody = document.getElementById('roleBody');
    if (!tbody) return;

    fetch('../ajax/roles.php?action=getAll')
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                alert(data.message || 'Failed to load roles');
                return;
            }
            roleList = data.data || [];
            rolePages = data.pages || [];
            displayRoles();
        })
        .catch(error => console.error('Error:', error));
}

function displayRoles() {
    const tbody = document.getElementById('roleBody');
    if (!tbody) return;

    if (!roleList.length) {
        tbody.innerHTML = '<tr><td colspan="4">No roles found.</td></tr>';
        return;
    }

    tbody.innerHTML = roleList.map(role => {
        const permissionCount = Array.isArray(role.permissions) ? role.permissions.length : 0;
        const deleteButton = role.name === 'Admin'
            ? ''
            : `<button class="btn btn-sm btn-danger" onclick="deleteRole(${role.id})">Delete</button>`;
        return `
            <tr>
                <td>${role.name}</td>
                <td>${role.status}</td>
                <td>${permissionCount} page(s)</td>
                <td>
                    <button class="btn btn-sm btn-info" onclick="editRole(${role.id})">Edit</button>
                    ${deleteButton}
                </td>
            </tr>
        `;
    }).join('');
}

function renderRolePermissions(selectedPermissions = []) {
    const list = document.getElementById('rolePermissionList');
    if (!list) return;

    list.innerHTML = rolePages.map(page => {
        const checked = selectedPermissions.includes(page.key) ? 'checked' : '';
        return `
            <label class="checkbox-label">
                <input type="checkbox" class="role-permission-checkbox" value="${page.key}" ${checked}>
                ${page.label}
            </label>
        `;
    }).join('');
}

function openRoleModal() {
    currentEditingRoleId = null;
    const form = document.getElementById('roleForm');
    if (form) form.reset();
    document.getElementById('roleModalTitle').textContent = 'Create Role';
    document.getElementById('roleFormSubmitBtn').textContent = 'Create Role';
    document.getElementById('role_name').readOnly = false;
    document.getElementById('role_status').disabled = false;
    renderRolePermissions([]);
    document.getElementById('roleModal').style.display = 'block';
}

function closeRoleModal() {
    const modal = document.getElementById('roleModal');
    if (modal) modal.style.display = 'none';
}

function saveRole(event) {
    event.preventDefault();

    const permissions = Array.from(document.querySelectorAll('.role-permission-checkbox:checked'))
        .map(input => input.value);

    const payload = {
        name: document.getElementById('role_name')?.value?.trim() || '',
        status: document.getElementById('role_status')?.value || 'Active',
        permissions
    };

    const action = currentEditingRoleId ? `update&id=${currentEditingRoleId}` : 'create';
    fetch(`../ajax/roles.php?action=${action}`, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                closeRoleModal();
                loadRoles();
                return;
            }
            alert(data.message || 'Failed to save role');
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to save role');
        });
}

function editRole(id) {
    fetch('../ajax/roles.php?action=getById&id=' + id)
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                alert(data.message || 'Failed to load role');
                return;
            }
            rolePages = data.pages || rolePages;
            currentEditingRoleId = id;
            const role = data.data;
            document.getElementById('role_name').value = role.name || '';
            document.getElementById('role_status').value = role.status || 'Active';
            document.getElementById('role_name').readOnly = role.name === 'Admin';
            document.getElementById('role_status').disabled = role.name === 'Admin';
            renderRolePermissions(role.permissions || []);
            document.getElementById('roleModalTitle').textContent = 'Edit Role';
            document.getElementById('roleFormSubmitBtn').textContent = 'Update Role';
            document.getElementById('roleModal').style.display = 'block';
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to load role');
        });
}

function deleteRole(id) {
    if (!confirm('Are you sure you want to delete this role?')) {
        return;
    }

    fetch('../ajax/roles.php?action=delete&id=' + id, {method: 'POST'})
        .then(response => response.json())
        .then(data => {
            alert(data.message || (data.success ? 'Role deleted' : 'Failed to delete role'));
            if (data.success) loadRoles();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to delete role');
        });
}

function openUserModal() {
    currentEditingUserId = null;
    const form = document.getElementById('userForm');
    if (form) form.reset();
    loadUserBranchOptions();
    loadUserRoleOptions('HR');

    const modalTitle = document.getElementById('userModalTitle');
    if (modalTitle) modalTitle.textContent = 'Create User';

    const submitBtn = document.getElementById('userFormSubmitBtn');
    if (submitBtn) submitBtn.textContent = 'Create User';

    const passwordInput = document.getElementById('user_password');
    if (passwordInput) {
        passwordInput.required = true;
        passwordInput.value = '';
    }

    const modal = document.getElementById('userModal');
    if (modal) modal.style.display = 'block';
}

function closeUserModal() {
    const modal = document.getElementById('userModal');
    if (modal) modal.style.display = 'none';
}

function saveUser(event) {
    event.preventDefault();

    const payload = {
        full_name: document.getElementById('user_full_name')?.value?.trim() || '',
        username: document.getElementById('user_username')?.value?.trim() || '',
        email: document.getElementById('user_email')?.value?.trim() || '',
        password: document.getElementById('user_password')?.value || '',
        branch: document.getElementById('user_branch')?.value || '',
        role: document.getElementById('user_role')?.value || 'HR',
        status: document.getElementById('user_status')?.value || 'Active'
    };

    const action = currentEditingUserId ? `update&id=${currentEditingUserId}` : 'create';

    if (currentEditingUserId) {
        delete payload.password;
    }

    fetch(`../ajax/users.php?action=${action}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(payload)
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                closeUserModal();
                loadUsers();
                return;
            }

            alert(data.message || 'Failed to save user');
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to save user');
        });
}

function editUser(id) {
    fetch('../ajax/users.php?action=getById&id=' + id)
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                alert(data.message || 'Failed to load user');
                return;
            }

            const user = data.data;
            currentEditingUserId = id;

            document.getElementById('user_full_name').value = user.full_name || '';
            document.getElementById('user_username').value = user.username || '';
            document.getElementById('user_email').value = user.email || '';
            loadUserBranchOptions(user.branch || '');
            loadUserRoleOptions(user.role || 'HR');
            document.getElementById('user_role').value = user.role || 'HR';
            document.getElementById('user_status').value = user.status || 'Active';

            const passwordInput = document.getElementById('user_password');
            if (passwordInput) {
                passwordInput.required = false;
                passwordInput.value = '';
            }

            const modalTitle = document.getElementById('userModalTitle');
            if (modalTitle) modalTitle.textContent = 'Edit User';

            const submitBtn = document.getElementById('userFormSubmitBtn');
            if (submitBtn) submitBtn.textContent = 'Update User';

            const modal = document.getElementById('userModal');
            if (modal) modal.style.display = 'block';
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to load user');
        });
}

function deleteUser(id) {
    if (!confirm('Are you sure you want to delete this user?')) {
        return;
    }

    fetch('../ajax/users.php?action=delete&id=' + id, {
        method: 'POST'
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message || 'User deleted');
                loadUsers();
                return;
            }

            alert(data.message || 'Failed to delete user');
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to delete user');
        });
}

function openPasswordModal(id) {
    currentPasswordUserId = id;
    const form = document.getElementById('passwordForm');
    if (form) form.reset();

    const modal = document.getElementById('passwordModal');
    if (modal) modal.style.display = 'block';
}

function closePasswordModal() {
    const modal = document.getElementById('passwordModal');
    if (modal) modal.style.display = 'none';
    currentPasswordUserId = null;
}

function saveUserPassword(event) {
    event.preventDefault();

    if (!currentPasswordUserId) {
        alert('Invalid user selected');
        return;
    }

    const password = document.getElementById('new_password')?.value || '';
    const confirmPassword = document.getElementById('confirm_password')?.value || '';

    if (password.length < 6) {
        alert('Password must be at least 6 characters');
        return;
    }

    if (password !== confirmPassword) {
        alert('Passwords do not match');
        return;
    }

    fetch(`../ajax/users.php?action=changePassword&id=${currentPasswordUserId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ password })
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message || 'Password changed');
                closePasswordModal();
                return;
            }

            alert(data.message || 'Failed to change password');
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to change password');
        });
}

// Load employees in select dropdown
function loadEmployeeSelect() {
    const select = document.getElementById('payroll_employee_id');
    if (!select) return;
    
    select.innerHTML = '<option value="">Select Employee</option>';
    employeeList.forEach(emp => {
        const option = document.createElement('option');
        option.value = emp.id;
        option.textContent = emp.name + ' (' + emp.employee_code + ')';
        select.appendChild(option);
    });
}

let employeeModalStatutoryRule = null;

function getStatutoryPeriodFromEmployeeModal() {
    const dojValue = document.getElementById('doj')?.value || '';
    if (dojValue) {
        const dojDate = new Date(dojValue);
        if (!isNaN(dojDate.getTime())) {
            return {
                month: dojDate.getMonth() + 1,
                year: dojDate.getFullYear()
            };
        }
    }

    const now = new Date();
    return {
        month: now.getMonth() + 1,
        year: now.getFullYear()
    };
}

function normalizeStatutoryComponents(components, fallback) {
    if (typeof components === 'string') {
        try {
            const parsed = JSON.parse(components);
            if (Array.isArray(parsed) && parsed.length) {
                return parsed;
            }
        } catch (error) {
            // Ignore parse errors and use fallback
        }
    }

    if (Array.isArray(components) && components.length) {
        return components;
    }
    return fallback;
}

function getEmployeeSalaryComponentValue(componentName) {
    const input = document.getElementById(componentName);
    if (!input) {
        return 0;
    }
    return parseFloat(input.value || '0') || 0;
}

function getComponentTotal(componentList) {
    return (componentList || []).reduce((total, componentName) => {
        return total + getEmployeeSalaryComponentValue(componentName);
    }, 0);
}

function calculateEmployeeModalStatutoryDeductions() {
    const pfField = document.getElementById('deduction_pf');
    const esiField = document.getElementById('deduction_esi');
    if (!pfField || !esiField) {
        return;
    }

    const rule = employeeModalStatutoryRule || {};
    const pfEligible = (document.getElementById('pf_eligible')?.value || 'N') === 'Y';
    const esiEligible = (document.getElementById('esi_eligible')?.value || 'N') === 'Y';

    const pfEnabled = (rule.pf_enabled || 'Y') === 'Y';
    const esiEnabled = (rule.esi_enabled || 'Y') === 'Y';

    const pfPercent = parseFloat(rule.pf_employee_percent ?? '12') || 12;
    const esiPercent = parseFloat(rule.esi_employee_percent ?? '0.75') || 0.75;
    const pfWageLimit = parseFloat(rule.pf_wage_limit ?? '15000') || 15000;
    const esiWageLimit = parseFloat(rule.esi_wage_limit ?? '21000') || 21000;

    const pfComponents = normalizeStatutoryComponents(
        rule.pf_component_config,
        ['basic', 'w_allowance', 'incentive']
    );
    const esiComponents = normalizeStatutoryComponents(
        rule.esi_component_config,
        ['basic', 'hra', 'da']
    );

    const pfBase = Math.min(getComponentTotal(pfComponents), pfWageLimit);
    const esiBase = getComponentTotal(esiComponents);

    const pfDeduction = (pfEnabled && pfEligible) ? (pfBase * pfPercent / 100) : 0;
    const esiDeduction = (esiEnabled && esiEligible && esiBase <= esiWageLimit) ? (esiBase * esiPercent / 100) : 0;

    pfField.value = pfDeduction.toFixed(2);
    esiField.value = esiDeduction.toFixed(2);
}

function loadEmployeeModalStatutoryRule() {
    const period = getStatutoryPeriodFromEmployeeModal();
    return fetch(`../ajax/statutoryRules.php?action=get&month=${encodeURIComponent(period.month)}&year=${encodeURIComponent(period.year)}`)
        .then(response => response.json())
        .then(result => {
            if (result.success && result.data) {
                employeeModalStatutoryRule = result.data;
            } else {
                employeeModalStatutoryRule = null;
            }
            calculateEmployeeModalStatutoryDeductions();
        })
        .catch(error => {
            console.error('Error loading statutory rule for employee modal:', error);
            employeeModalStatutoryRule = null;
            calculateEmployeeModalStatutoryDeductions();
        });
}

function updateEmployeeLifecycleStatus() {
    const statusInput = document.getElementById('employee_status');
    if (!statusInput) return;

    const leftDate = document.getElementById('left_date')?.value || '';
    const rejoinDate = document.getElementById('rejoin_date')?.value || '';
    statusInput.value = leftDate && rejoinDate
        ? (new Date(rejoinDate) >= new Date(leftDate) ? 'Active' : 'Inactive')
        : (leftDate ? 'Inactive' : 'Active');
}

function attachEmployeeModalStatutoryAutoCalculation() {
    const salaryInputs = ['basic', 'da', 'hra', 'w_allowance', 'incentive', 'bonus', 'others'];
    salaryInputs.forEach((fieldId) => {
        const input = document.getElementById(fieldId);
        if (input) {
            input.addEventListener('input', calculateEmployeeModalStatutoryDeductions);
            input.addEventListener('change', calculateEmployeeModalStatutoryDeductions);
        }
    });

    const pfEligibleSelect = document.getElementById('pf_eligible');
    if (pfEligibleSelect) {
        pfEligibleSelect.addEventListener('change', calculateEmployeeModalStatutoryDeductions);
    }

    const esiEligibleSelect = document.getElementById('esi_eligible');
    if (esiEligibleSelect) {
        esiEligibleSelect.addEventListener('change', calculateEmployeeModalStatutoryDeductions);
    }

    const dojInput = document.getElementById('doj');
    if (dojInput) {
        dojInput.addEventListener('change', loadEmployeeModalStatutoryRule);
    }

    const leftDateInput = document.getElementById('left_date');
    if (leftDateInput) {
        leftDateInput.addEventListener('change', updateEmployeeLifecycleStatus);
    }

    const rejoinDateInput = document.getElementById('rejoin_date');
    if (rejoinDateInput) {
        rejoinDateInput.addEventListener('change', updateEmployeeLifecycleStatus);
    }
}

// Open add employee modal
function openAddEmployeeModal() {
    currentEditingEmployeeId = null;
    document.getElementById('modalTitle').textContent = 'Add Employee';
    document.getElementById('employeeForm').reset();
    populateEmployeeFormSelectOptions();
    const employeeCodeInput = document.getElementById('employee_code');
    if (employeeCodeInput) {
        employeeCodeInput.value = '';
        employeeCodeInput.readOnly = true;
    }
    activateEmployeeModalDefaultTab();
    document.getElementById('employeeModal').style.display = 'block';
    loadEmployeeModalStatutoryRule();

    const salaryReceivingMode = document.getElementById('salary_receiving_mode');
    if (salaryReceivingMode) {
        salaryReceivingMode.value = 'Bank';
    }
    updateEmployeeLifecycleStatus();

    const branchSelect = document.getElementById('branch');
    if (branchSelect) {
        branchSelect.focus();
    }
}

// Open edit employee modal
function editEmployee(id) {
    if (!Number.isFinite(Number(id)) || Number(id) <= 0) {
        alert('Invalid employee selected for edit');
        return;
    }

    currentEditingEmployeeId = id;
    
    fetch('../ajax/getEmployees.php?action=getById&id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const emp = data.data;
                document.getElementById('modalTitle').textContent = 'Edit Employee';
                populateEmployeeFormSelectOptions({
                    branch: emp.branch || '',
                    department: emp.department || '',
                    designation: emp.designation || ''
                });
                document.getElementById('employee_code').value = emp.employee_code;
                document.getElementById('employee_code').readOnly = true;
                document.getElementById('name').value = emp.name;
                document.getElementById('gender').value = emp.gender;
                document.getElementById('mobile').value = emp.mobile;
                document.getElementById('dob').value = normalizeDateInputValue(emp.dob);
                document.getElementById('doj').value = normalizeDateInputValue(emp.doj);
                document.getElementById('left_date').value = normalizeDateInputValue(emp.left_date);
                document.getElementById('rejoin_date').value = normalizeDateInputValue(emp.rejoin_date);
                document.getElementById('employee_status').value = emp.status || 'Active';
                updateEmployeeLifecycleStatus();
                document.getElementById('branch').value = emp.branch;
                document.getElementById('department').value = emp.department;
                document.getElementById('designation').value = emp.designation;
                document.getElementById('salary_receiving_mode').value = emp.salary_receiving_mode || 'Bank';
                document.getElementById('address').value = emp.address;
                document.getElementById('aadhar_no').value = emp.aadhar_no;
                
                // Benefits
                document.getElementById('pf_eligible').value = emp.pf_eligible || 'N';
                document.getElementById('uan_no').value = emp.uan_no || '';
                document.getElementById('esi_eligible').value = emp.esi_eligible || 'N';
                document.getElementById('esi_no').value = emp.esi_no || '';
                
                // Bank Details
                document.getElementById('bank_name').value = emp.bank_name || '';
                document.getElementById('bank_branch').value = emp.bank_branch || '';
                document.getElementById('account_number').value = emp.account_number || '';
                document.getElementById('account_holder_name').value = emp.account_holder_name || '';
                document.getElementById('ifsc_code').value = emp.ifsc_code || '';
                
                // Salary Structure
                document.getElementById('basic').value = emp.basic || '';
                document.getElementById('da').value = emp.da || '';
                document.getElementById('hra').value = emp.hra || '';
                document.getElementById('w_allowance').value = emp.w_allowance || '';
                document.getElementById('incentive').value = emp.incentive || '';
                document.getElementById('bonus').value = emp.bonus || '';
                document.getElementById('others').value = emp.others || '';

                // Salary Deductions
                document.getElementById('deduction_pf').value = emp.pf_deduction || '';
                document.getElementById('deduction_esi').value = emp.esi_deduction || '';
                document.getElementById('deduction_advance').value = emp.advance || '';
                document.getElementById('deduction_others').value = emp.other_deductions || '';

                activateEmployeeModalDefaultTab();
                document.getElementById('employeeModal').style.display = 'block';
                loadEmployeeModalStatutoryRule();
                return;
            }

            currentEditingEmployeeId = null;
            alert(data.message || 'Unable to load employee details for editing');
        })
        .catch(error => {
            currentEditingEmployeeId = null;
            console.error('Error:', error);
            alert('Failed to load employee details');
        });
}

// Close employee modal
function closeEmployeeModal() {
    document.getElementById('employeeModal').style.display = 'none';
}

function generateEmployeeCodeByBranch(branchName) {
    if (!branchName) {
        return Promise.resolve('');
    }

    return fetch(`../ajax/getEmployees.php?action=generateEmployeeCode&branch=${encodeURIComponent(branchName)}`)
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                throw new Error(data.message || 'Unable to generate employee code');
            }
            return data.employee_code || '';
        });
}

function onEmployeeBranchChanged() {
    updateEmployeeFormDepartmentOptions();

    if (currentEditingEmployeeId) {
        return;
    }

    const branch = document.getElementById('branch')?.value || '';
    const employeeCodeInput = document.getElementById('employee_code');
    if (!employeeCodeInput) {
        return;
    }

    if (!branch) {
        employeeCodeInput.value = '';
        return;
    }

    generateEmployeeCodeByBranch(branch)
        .then(code => {
            employeeCodeInput.value = code;
        })
        .catch(error => {
            console.error('Error:', error);
            employeeCodeInput.value = '';
            alert(error.message || 'Unable to generate employee code for selected branch');
        });
}

// Save employee
function saveEmployee(e) {
    e.preventDefault();

    const submitButton = e.target?.querySelector('button[type="submit"]');
    if (submitButton) {
        submitButton.disabled = true;
    }
    
    const formData = {
        employee_code: document.getElementById('employee_code').value.trim(),
        name: document.getElementById('name').value,
        gender: document.getElementById('gender').value,
        mobile: document.getElementById('mobile').value,
        dob: document.getElementById('dob').value,
        doj: document.getElementById('doj').value,
        left_date: document.getElementById('left_date')?.value || '',
        rejoin_date: document.getElementById('rejoin_date')?.value || '',
        branch: document.getElementById('branch').value,
        department: document.getElementById('department').value,
        designation: document.getElementById('designation').value,
        salary_receiving_mode: document.getElementById('salary_receiving_mode').value || 'Bank',
        address: document.getElementById('address').value,
        aadhar_no: document.getElementById('aadhar_no').value
    };

    if (!currentEditingEmployeeId && !formData.branch) {
        alert('Please select branch first');
        if (submitButton) submitButton.disabled = false;
        return;
    }

    if (!currentEditingEmployeeId && !formData.employee_code) {
        alert('Please select branch to generate employee code');
        if (submitButton) submitButton.disabled = false;
        return;
    }

    updateEmployeeLifecycleStatus();

    let url = '../ajax/getEmployees.php?action=create';

    if (currentEditingEmployeeId) {
        url = '../ajax/getEmployees.php?action=update&id=' + currentEditingEmployeeId;
    }

    fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(formData)
    })
    .then(response => response.json())
    .then(async data => {
        if (data.success) {
            const employeeId = currentEditingEmployeeId || data.employee_id;

            if (employeeId) {
                const sectionResults = await Promise.allSettled([
                    saveBenefits(employeeId),
                    saveBankDetails(employeeId),
                    saveSalaryStructure(employeeId),
                    saveSalaryDeductions(employeeId)
                ]);

                const failedSections = [];
                if (sectionResults[0]?.status === 'rejected') failedSections.push('Benefits');
                if (sectionResults[1]?.status === 'rejected') failedSections.push('Bank Details');
                if (sectionResults[2]?.status === 'rejected') failedSections.push('Salary Structure');
                if (sectionResults[3]?.status === 'rejected') failedSections.push('Salary Deductions');

                if (failedSections.length > 0) {
                    alert(`${data.message}\n\nBut failed to save: ${failedSections.join(', ')}`);
                } else {
                    alert(data.message);
                }
            } else {
                alert(data.message);
            }

            closeEmployeeModal();
            loadEmployees();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Failed to save employee details');
    })
    .finally(() => {
        if (submitButton) {
            submitButton.disabled = false;
        }
    });
}

// Save benefits
function saveBenefits(employeeId) {
    const benefitsData = {
        pf_eligible: document.getElementById('pf_eligible').value,
        uan_no: document.getElementById('uan_no').value,
        esi_eligible: document.getElementById('esi_eligible').value,
        esi_no: document.getElementById('esi_no').value
    };

    return fetch('../ajax/getEmployees.php?action=setBenefits&employee_id=' + employeeId, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(benefitsData)
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success) {
            throw new Error(data.message || 'Error saving benefits');
        }

        return data;
    })
    .catch(error => {
        console.error('Error:', error);
        throw error;
    });
}

// Save bank details
function saveBankDetails(employeeId) {
    const bankData = {
        bank_name: document.getElementById('bank_name').value,
        bank_branch: document.getElementById('bank_branch').value,
        account_number: document.getElementById('account_number').value,
        account_holder_name: document.getElementById('account_holder_name').value,
        ifsc_code: document.getElementById('ifsc_code').value
    };

    if (!bankData.account_number) return Promise.resolve(); // Skip if no account number

    return fetch('../ajax/getEmployees.php?action=setBankDetails&employee_id=' + employeeId, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(bankData)
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success) {
            throw new Error(data.message || 'Error saving bank details');
        }

        return data;
    })
    .catch(error => {
        console.error('Error:', error);
        throw error;
    });
}

// Save salary structure
function saveSalaryStructure(employeeId) {
    const salaryData = {
        basic: parseFloat(document.getElementById('basic').value) || 0,
        da: parseFloat(document.getElementById('da').value) || 0,
        hra: parseFloat(document.getElementById('hra').value) || 0,
        w_allowance: parseFloat(document.getElementById('w_allowance').value) || 0,
        incentive: parseFloat(document.getElementById('incentive').value) || 0,
        bonus: parseFloat(document.getElementById('bonus').value) || 0,
        others: parseFloat(document.getElementById('others').value) || 0
    };

    if (salaryData.basic === 0) return Promise.resolve(); // Skip if no basic salary

    return fetch('../ajax/processPayroll.php?action=setSalaryStructure&employee_id=' + employeeId, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(salaryData)
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success) {
            throw new Error(data.message || 'Error saving salary structure');
        }

        return data;
    })
    .catch(error => {
        console.error('Error:', error);
        throw error;
    });
}

function saveSalaryDeductions(employeeId) {
    const deductionData = {
        pf: parseFloat(document.getElementById('deduction_pf').value) || 0,
        esi: parseFloat(document.getElementById('deduction_esi').value) || 0,
        advance: parseFloat(document.getElementById('deduction_advance').value) || 0,
        others: parseFloat(document.getElementById('deduction_others').value) || 0
    };

    const hasAnyDeduction = deductionData.pf > 0 || deductionData.esi > 0 || deductionData.advance > 0 || deductionData.others > 0;
    // During edit, persist explicit zeros so existing deduction rows can be cleared.
    const isEditMode = Number.isFinite(Number(currentEditingEmployeeId)) && Number(currentEditingEmployeeId) > 0;
    if (!hasAnyDeduction && !isEditMode) return Promise.resolve();

    return fetch('../ajax/processPayroll.php?action=setSalaryDeductions&employee_id=' + employeeId, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(deductionData)
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success) {
            throw new Error(data.message || 'Error saving salary deductions');
        }

        return data;
    })
    .catch(error => {
        console.error('Error:', error);
        throw error;
    });
}

// Delete employee
function deleteEmployee(id) {
    if (confirm('Are you sure you want to delete this employee?')) {
        fetch('../ajax/getEmployees.php?action=delete&id=' + id, {
            method: 'GET'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                selectedEmployeeIds.delete(String(id));
                updateDeleteSelectedEmployeesButton();
                alert(data.message);
                loadEmployees();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => console.error('Error:', error));
    }
}

function deleteSelectedEmployees() {
    const ids = Array.from(selectedEmployeeIds).map(id => parseInt(id, 10)).filter(Number.isFinite);
    if (ids.length === 0) {
        alert('Please select at least one employee to delete');
        return;
    }

    if (!confirm(`Are you sure you want to delete ${ids.length} selected employee(s)?`)) {
        return;
    }

    fetch('../ajax/getEmployees.php?action=deleteBulk', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ ids })
    })
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                alert('Error: ' + (data.message || 'Failed to delete selected employees'));
                return;
            }

            const deletedCount = parseInt(data.deleted, 10) || 0;
            const failedCount = Array.isArray(data.failed_ids) ? data.failed_ids.length : 0;

            selectedEmployeeIds.clear();
            updateDeleteSelectedEmployeesButton();
            loadEmployees();

            if (failedCount > 0) {
                alert(`Deleted ${deletedCount} employee(s). ${failedCount} could not be deleted.`);
            } else {
                alert(data.message || `Deleted ${deletedCount} employee(s) successfully`);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to delete selected employees');
        });
}

// View employee details
function viewEmployeeDetails(id) {
    window.location.href = '/employee-details.php?id=' + encodeURIComponent(id);
}

// ============ PAYROLL MANAGEMENT ============

// Open payroll modal
function openPayrollModal() {
    document.getElementById('payrollModal').style.display = 'block';
}

// Close payroll modal
function closePayrollModal() {
    document.getElementById('payrollModal').style.display = 'none';
}

// Load employee payroll
function loadEmployeePayroll() {
    const employeeId = document.getElementById('payroll_employee_id').value;
    if (!employeeId) return;
    
    const employee = employeeList.find(e => e.id == employeeId);
    if (employee) {
        calculatePayroll();
    }
}

// Calculate payroll
function calculatePayroll() {
    const employeeId = document.getElementById('payroll_employee_id').value;
    const month = document.getElementById('payroll_month').value;
    const year = document.getElementById('payroll_year').value;

    if (!employeeId || !month || !year) return;

    fetch(`../ajax/processPayroll.php?action=calculate&employee_id=${employeeId}&month=${month}&year=${year}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const calc = data.data;
                
                // Fetch salary details and update fields
                fetch(`../ajax/getEmployees.php?action=getById&id=${employeeId}`)
                    .then(response => response.json())
                    .then(empData => {
                        if (empData.success) {
                            const emp = empData.data;
                            document.getElementById('payroll_basic').value = emp.basic || 0;
                            document.getElementById('payroll_da').value = emp.da || 0;
                            document.getElementById('payroll_hra').value = emp.hra || 0;
                            document.getElementById('payroll_w_allowance').value = emp.w_allowance || 0;
                            document.getElementById('payroll_incentive').value = emp.incentive || 0;
                            document.getElementById('payroll_bonus').value = emp.bonus || 0;
                            document.getElementById('payroll_gross_salary').value = calc.gross_salary.toFixed(2);
                            
                            document.getElementById('payroll_advance').value = emp.advance || 0;
                            document.getElementById('payroll_other_deductions').value = emp.other_deductions || 0;
                            document.getElementById('payroll_pf').value = (calc.pf_deduction || 0).toFixed(2);
                            document.getElementById('payroll_esi').value = (calc.esi_deduction || 0).toFixed(2);
                            document.getElementById('payroll_total_deductions').value = calc.total_deductions.toFixed(2);
                            document.getElementById('payroll_net_salary').value = formatRoundedCurrency(calc.net_salary);
                        }
                    })
                    .catch(error => console.error('Error:', error));
            }
        })
        .catch(error => console.error('Error:', error));
}

// Process payroll
function processPayroll(e) {
    e.preventDefault();
    
    const payrollData = {
        gross_salary: parseFloat(document.getElementById('payroll_gross_salary').value),
        total_deductions: parseFloat(document.getElementById('payroll_total_deductions').value),
        net_salary: roundCurrency(document.getElementById('payroll_net_salary').value),
        processed_by: 'Admin'
    };

    const employeeId = document.getElementById('payroll_employee_id').value;
    const month = document.getElementById('payroll_month').value;
    const year = document.getElementById('payroll_year').value;

    fetch(`../ajax/processPayroll.php?action=process&employee_id=${employeeId}&month=${month}&year=${year}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(payrollData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            closePayrollModal();
            filterPayroll();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => console.error('Error:', error));
}

// Filter payroll by month/year
function filterPayroll() {
    const month = document.getElementById('filterMonth').value;
    const year = document.getElementById('filterYear').value;
    const branch = document.getElementById('filterPayrollBranch')?.value || '';
    const department = document.getElementById('filterPayrollDepartment')?.value || '';
    const designation = document.getElementById('filterPayrollDesignation')?.value || '';

    if (!month || !year) {
        alert('Please select both month and year');
        return;
    }

    fetch(`../ajax/processPayroll.php?action=getByMonth&month=${encodeURIComponent(month)}&year=${encodeURIComponent(year)}&branch=${encodeURIComponent(branch)}&department=${encodeURIComponent(department)}&designation=${encodeURIComponent(designation)}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayPayroll(data.data);
            }
        })
        .catch(error => console.error('Error:', error));
}

function bulkProcessPayroll() {
    const month = document.getElementById('filterMonth').value;
    const year = document.getElementById('filterYear').value;
    const branch = document.getElementById('filterPayrollBranch')?.value || '';
    const department = document.getElementById('filterPayrollDepartment')?.value || '';
    const designation = document.getElementById('filterPayrollDesignation')?.value || '';

    if (!month || !year) {
        alert('Please select both month and year for bulk payroll processing');
        return;
    }

    const confirmProcess = confirm('Process payroll for all employees for selected month and year?');
    if (!confirmProcess) {
        return;
    }

    fetch(`../ajax/processPayroll.php?action=bulkProcess&month=${month}&year=${year}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            processed_by: 'Admin',
            branch,
            department,
            designation
        })
    })
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                alert('Error: ' + (data.message || 'Bulk payroll failed'));
                return;
            }

            const result = data.data || {};
            const messageLines = [
                data.message || 'Bulk payroll completed',
                `Total Employees: ${result.total_employees ?? 0}`,
                `Processed: ${result.processed_count ?? 0}`,
                `Skipped: ${result.skipped_count ?? 0}`,
                `Errors: ${result.error_count ?? 0}`
            ];

            const issueRows = Array.isArray(result.skipped_employees) ? result.skipped_employees : [];
            if (issueRows.length > 0) {
                messageLines.push('');
                messageLines.push('Sample issues:');
                issueRows.slice(0, 3).forEach((item, index) => {
                    const code = item.employee_code || item.employee_id || 'Employee';
                    const reason = item.reason || 'Unknown reason';
                    messageLines.push(`${index + 1}. ${code} - ${reason}`);
                });
            }

            const message = messageLines.join('\n');

            alert(message);
            filterPayroll();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error processing bulk payroll');
        });
}

function initializePayrollProcessFilters() {
    const branchSelect = document.getElementById('filterPayrollBranch');
    const departmentSelect = document.getElementById('filterPayrollDepartment');
    const designationSelect = document.getElementById('filterPayrollDesignation');

    if (!branchSelect || !departmentSelect || !designationSelect) {
        return;
    }

    Promise.all([
        fetchMasterValues('branch'),
        fetchMasterValues('department'),
        fetchMasterValues('designation')
    ]).then(([branches, departments, designations]) => {
        setSelectOptions(branchSelect, branches, 'All Branches');
        setSelectOptions(departmentSelect, departments, 'All Departments');
        setSelectOptions(designationSelect, designations, 'All Designations');
    });
}

let selectedPayrollSlip = null;

// Display payroll
function displayPayroll(payrolls) {
    const tbody = document.getElementById('payrollBody');
    if (!tbody) return;
    
    tbody.innerHTML = '';
    payrolls.forEach(payroll => {
        const row = `
            <tr>
                <td>${payroll.employee_code}</td>
                <td>${payroll.name}</td>
                <td>${parseFloat(payroll.gross_salary).toFixed(2)}</td>
                <td>${parseFloat(payroll.total_deductions).toFixed(2)}</td>
                <td>${formatRoundedCurrency(payroll.net_salary)}</td>
                <td><span class="badge badge-${payroll.status.toLowerCase()}">${payroll.status}</span></td>
                <td>
                    <button class="btn btn-sm btn-info" onclick="viewPayrollDetails(${payroll.employee_id})">View</button>
                    <button class="btn btn-sm btn-success" onclick="downloadPayrollSlip(${payroll.employee_id})">Download PDF</button>
                </td>
            </tr>
        `;
        tbody.innerHTML += row;
    });

    enablePayrollTableSorting();
}

function normalizePayrollSortValue(rawValue, type) {
    const value = String(rawValue || '').trim();

    if (type === 'number') {
        const parsed = parseFloat(value.replace(/,/g, ''));
        return Number.isFinite(parsed) ? parsed : 0;
    }

    return value.toLowerCase();
}

function updatePayrollSortIndicators(activeIndex, direction) {
    const headers = document.querySelectorAll('#payrollTable thead th');
    headers.forEach((header, index) => {
        if (header.getAttribute('data-sortable') === 'false') {
            return;
        }

        const base = header.getAttribute('data-label') || header.textContent.replace(/[\u25B2\u25BC]/g, '').trim();
        header.setAttribute('data-label', base);

        if (index === activeIndex) {
            header.textContent = `${base} ${direction === 'asc' ? '▲' : '▼'}`;
        } else {
            header.textContent = base;
        }
    });
}

function sortPayrollTableByColumn(columnIndex, valueType) {
    const tbody = document.getElementById('payrollBody');
    if (!tbody) return;

    const rows = Array.from(tbody.querySelectorAll('tr')).filter(row => row.cells.length > 1);
    if (rows.length <= 1) return;

    let direction = 'asc';
    if (payrollSortState.columnIndex === columnIndex) {
        direction = payrollSortState.direction === 'asc' ? 'desc' : 'asc';
    }

    rows.sort((rowA, rowB) => {
        const cellA = rowA.cells[columnIndex] ? rowA.cells[columnIndex].textContent : '';
        const cellB = rowB.cells[columnIndex] ? rowB.cells[columnIndex].textContent : '';

        const valA = normalizePayrollSortValue(cellA, valueType);
        const valB = normalizePayrollSortValue(cellB, valueType);

        if (valA < valB) return direction === 'asc' ? -1 : 1;
        if (valA > valB) return direction === 'asc' ? 1 : -1;
        return 0;
    });

    tbody.innerHTML = '';
    rows.forEach(row => tbody.appendChild(row));

    payrollSortState = {
        columnIndex,
        direction
    };

    updatePayrollSortIndicators(columnIndex, direction);
}

function enablePayrollTableSorting() {
    const headers = Array.from(document.querySelectorAll('#payrollTable thead th'));
    if (headers.length === 0) {
        return;
    }

    payrollSortState = {
        columnIndex: -1,
        direction: 'asc'
    };

    headers.forEach((header, index) => {
        if (header.getAttribute('data-sortable') === 'false') {
            header.style.cursor = 'default';
            header.onclick = null;
            return;
        }

        const type = header.getAttribute('data-sort-type') || 'text';
        const label = header.textContent.replace(/[\u25B2\u25BC]/g, '').trim();
        header.setAttribute('data-label', label);
        header.style.cursor = 'pointer';
        header.onclick = () => sortPayrollTableByColumn(index, type);
    });
}

// View payroll details
function viewPayrollDetails(employeeId) {
    const month = document.getElementById('filterMonth').value;
    const year = document.getElementById('filterYear').value;

    fetch(`../ajax/processPayroll.php?action=getPayroll&employee_id=${employeeId}&month=${month}&year=${year}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const payroll = data.data;
                selectedPayrollSlip = payroll;
                document.getElementById('payrollDetails').innerHTML = `
                    <table class="details-table">
                        <tr><td>Employee:</td><td>${payroll.name}</td></tr>
                        <tr><td>Code:</td><td>${payroll.employee_code}</td></tr>
                        <tr><td>Month/Year:</td><td>${payroll.month}/${payroll.year}</td></tr>
                        <tr><td>Gross Salary:</td><td>${parseFloat(payroll.gross_salary).toFixed(2)}</td></tr>
                        <tr><td>Total Deductions:</td><td>${parseFloat(payroll.total_deductions).toFixed(2)}</td></tr>
                        <tr><td>Net Salary:</td><td><strong>${formatRoundedCurrency(payroll.net_salary)}</strong></td></tr>
                        <tr><td>Status:</td><td>${payroll.status}</td></tr>
                    </table>
                `;
                document.getElementById('payrollDetailsModal').style.display = 'block';
            }
        })
        .catch(error => console.error('Error:', error));
}

// Close payroll details modal
function closePayrollDetailsModal() {
    document.getElementById('payrollDetailsModal').style.display = 'none';
}

// Print payroll
function printPayroll() {
    window.print();
}

function downloadPayrollSlip(employeeId) {
    const month = document.getElementById('filterMonth').value;
    const year = document.getElementById('filterYear').value;

    if (!month || !year) {
        alert('Please select month and year');
        return;
    }

    fetch(`../ajax/processPayroll.php?action=getPayroll&employee_id=${employeeId}&month=${month}&year=${year}`)
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                alert(data.message || 'Payroll not found');
                return;
            }

            selectedPayrollSlip = data.data;
            downloadSalarySlipPDF();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Unable to download salary slip');
        });
}

async function downloadSalarySlipPDF() {
    if (!selectedPayrollSlip) {
        alert('Please open payroll details first');
        return;
    }

    if (!window.html2canvas || !window.jspdf || !window.jspdf.jsPDF) {
        alert('PDF library not loaded. Please refresh and try again.');
        return;
    }

    const slip = selectedPayrollSlip;
    const formatMoney = (value) => Number(value || 0).toFixed(2);
    const formatDateDDMMYYYY = (value) => {
        if (!value) return '-';

        const text = String(value).trim();
        const isoMatch = text.match(/^(\d{4})-(\d{2})-(\d{2})$/);
        if (isoMatch) {
            return `${isoMatch[3]}-${isoMatch[2]}-${isoMatch[1]}`;
        }

        const parsed = new Date(text);
        if (!Number.isNaN(parsed.getTime())) {
            const day = String(parsed.getDate()).padStart(2, '0');
            const month = String(parsed.getMonth() + 1).padStart(2, '0');
            const year = parsed.getFullYear();
            return `${day}-${month}-${year}`;
        }

        return text;
    };
    const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

    try {
        const [employeeResponse, calcResponse, companyResponse] = await Promise.all([
            fetch(`../ajax/getEmployees.php?action=getById&id=${encodeURIComponent(slip.employee_id)}`),
            fetch(`../ajax/processPayroll.php?action=calculate&employee_id=${encodeURIComponent(slip.employee_id)}&month=${encodeURIComponent(slip.month)}&year=${encodeURIComponent(slip.year)}`),
            fetch('/ajax/companyProfile.php?action=get')
        ]);

        const employeeData = await employeeResponse.json();
        const calcData = await calcResponse.json();
        const companyData = await companyResponse.json();

        const employee = employeeData.success ? employeeData.data : {};
        const calc = calcData.success ? calcData.data : {};
        const company = companyData.success ? (companyData.data || {}) : {};

        const companyName = company.company_name || 'Company Name';
        const companyAddress = company.company_address || 'Company Address';
        const companyLogo = company.company_logo || '';
        const companyLogoUrl = companyLogo ? `${window.location.origin}${companyLogo}` : '';
        const companyContact = [company.company_phone, company.company_email, company.company_website]
            .filter(Boolean)
            .join(' | ');
        const salaryMode = String(employee.salary_receiving_mode || 'Bank').trim();
        const paymentMethodLabel = salaryMode === 'Cash' ? 'Cash' : 'Bank Transfer';

        const payableRatio = Number(calc.payable_ratio || 1);

        const basicFull = Number(employee.basic || 0);
        const daFull = Number(employee.da || 0);
        const hraFull = Number(employee.hra || 0);
        const wAllowanceFull = Number(employee.w_allowance || 0);
        const incentiveFull = Number(employee.incentive || 0);
        const bonusFull = Number(employee.bonus || 0);
        const othersFull = Number(employee.others || 0);

        const basic = basicFull * payableRatio;
        const da = daFull * payableRatio;
        const hra = hraFull * payableRatio;
        const wAllowance = wAllowanceFull * payableRatio;
        const incentive = incentiveFull;
        const bonus = bonusFull;
        const othersAllowance = othersFull;

        const payDays = Number(calc.days_in_month || 0);
        const workedDays = Number(calc.worked_days || 0);
        const leaves = Number(calc.leave_days || 0);

        const firstDay = new Date(Number(slip.year), Number(slip.month) - 1, 1);
        const lastDay = new Date(Number(slip.year), Number(slip.month), 0);
        const slipDate = `${String(lastDay.getDate()).padStart(2, '0')}/${String(lastDay.getMonth() + 1).padStart(2, '0')}/${lastDay.getFullYear()}`;
        const monthLabel = `${monthNames[firstDay.getMonth()]}, ${slip.year}`;

        const slipContainer = document.createElement('div');
        slipContainer.style.width = '760px';
        slipContainer.style.background = '#ffffff';
        slipContainer.style.color = '#111';
        slipContainer.style.fontFamily = 'Arial, sans-serif';
        slipContainer.style.position = 'fixed';
        slipContainer.style.left = '-99999px';
        slipContainer.style.top = '0';
        slipContainer.style.padding = '8px';

        slipContainer.innerHTML = `
            <div style="border:1px solid #333;">
                <div style="position:relative; border-bottom:1px solid #333; padding:12px 14px 10px; min-height:102px;">
                    ${companyLogoUrl ? `<img src="${companyLogoUrl}" alt="Company Logo" style="position:absolute; left:14px; top:10px; width:82px; height:82px; object-fit:contain;" />` : ''}
                    <div style="text-align:center; width:100%;">
                        <h1 style="margin:0; font-size:42px; font-family:Georgia, serif; line-height:1.05;">${companyName}</h1>
                        <div style="margin-top:6px; font-size:14px; line-height:1.3;">${companyAddress}</div>
                        <div style="margin-top:2px; font-size:12px; line-height:1.3;">${companyContact}</div>
                        <div style="margin-top:10px; font-size:24px; font-weight:700; line-height:1.2;">Pay Slip for the Month of ${monthLabel}</div>
                    </div>
                </div>

                <div style="padding:8px 12px; border-bottom:1px solid #333; font-size:18px; font-weight:700;">Date: ${slipDate}</div>

                <table style="width:100%; border-collapse:collapse; font-size:12px; table-layout:fixed; border-bottom:1px solid #333;">
                    <tr>
                        <td style="padding:6px 10px; width:22%; font-weight:700; white-space:nowrap;">Employee Name</td>
                        <td style="padding:6px 8px; width:28%;">: ${slip.name || '-'}</td>
                        <td style="padding:6px 10px; width:22%; font-weight:700; white-space:nowrap;">Employee Code</td>
                        <td style="padding:6px 8px; width:28%;">: ${slip.employee_code || employee.employee_code || '-'}</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 10px; font-weight:700; white-space:nowrap;">Designation</td>
                        <td style="padding:6px 8px;">: ${employee.designation || '-'}</td>
                        <td style="padding:6px 10px; font-weight:700; white-space:nowrap;">Department</td>
                        <td style="padding:6px 8px;">: ${employee.department || '-'}</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 10px; font-weight:700; white-space:nowrap;">Branch</td>
                        <td style="padding:6px 8px;">: ${employee.branch || '-'}</td>
                        <td style="padding:6px 10px; font-weight:700; white-space:nowrap;">Date of Joining</td>
                        <td style="padding:6px 8px;">: ${formatDateDDMMYYYY(employee.doj)}</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 10px; font-weight:700; white-space:nowrap;">Total Working Days</td>
                        <td style="padding:6px 8px;">: ${payDays}</td>
                        <td style="padding:6px 10px; font-weight:700; white-space:nowrap;">Days Worked</td>
                        <td style="padding:6px 8px;">: ${workedDays}</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 10px; font-weight:700; white-space:nowrap;">Leaves</td>
                        <td style="padding:6px 8px;">: ${leaves}</td>
                        <td style="padding:6px 10px; font-weight:700; white-space:nowrap;">Payment Method</td>
                        <td style="padding:6px 8px;">: ${paymentMethodLabel}</td>
                    </tr>
                </table>

                <table style="width:100%; border-collapse:collapse; font-size:12px; table-layout:fixed;">
                    <tr>
                        <th style="padding:7px 10px; text-align:left; width:24%; border:1px solid #333; border-left:none;">Earnings</th>
                        <th style="padding:7px 10px; text-align:right; width:14%; border:1px solid #333;">Actual</th>
                        <th style="padding:7px 10px; text-align:right; width:14%; border:1px solid #333;">Earned</th>
                        <th style="padding:7px 10px; text-align:left; width:30%; border:1px solid #333;">Deductions</th>
                        <th style="padding:7px 10px; text-align:right; width:18%; border:1px solid #333; border-right:none;">Amount</th>
                    </tr>
                    <tr>
                        <td style="padding:6px 10px; border-left:none; border-right:1px solid #333;">Basic Salary</td>
                        <td style="padding:6px 10px; text-align:right; border-right:1px solid #333;">${formatMoney(basicFull)}</td>
                        <td style="padding:6px 10px; text-align:right; border-right:1px solid #333;">${formatMoney(basic)}</td>
                        <td style="padding:6px 10px; border-right:1px solid #333;">PF</td>
                        <td style="padding:6px 10px; text-align:right; border-right:none;">${formatMoney(calc.pf_deduction)}</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 10px; border-left:none; border-right:1px solid #333;">DA</td>
                        <td style="padding:6px 10px; text-align:right; border-right:1px solid #333;">${formatMoney(daFull)}</td>
                        <td style="padding:6px 10px; text-align:right; border-right:1px solid #333;">${formatMoney(da)}</td>
                        <td style="padding:6px 10px; border-right:1px solid #333;">ESI</td>
                        <td style="padding:6px 10px; text-align:right; border-right:none;">${formatMoney(calc.esi_deduction)}</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 10px; border-left:none; border-right:1px solid #333;">HRA</td>
                        <td style="padding:6px 10px; text-align:right; border-right:1px solid #333;">${formatMoney(hraFull)}</td>
                        <td style="padding:6px 10px; text-align:right; border-right:1px solid #333;">${formatMoney(hra)}</td>
                        <td style="padding:6px 10px; border-right:1px solid #333;">Advance</td>
                        <td style="padding:6px 10px; text-align:right; border-right:none;">${formatMoney(calc.advance_deduction)}</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 10px; border-left:none; border-right:1px solid #333;">W Allowance</td>
                        <td style="padding:6px 10px; text-align:right; border-right:1px solid #333;">${formatMoney(wAllowanceFull)}</td>
                        <td style="padding:6px 10px; text-align:right; border-right:1px solid #333;">${formatMoney(wAllowance)}</td>
                        <td style="padding:6px 10px; border-right:1px solid #333;">Others</td>
                        <td style="padding:6px 10px; text-align:right; border-right:none;">${formatMoney(calc.other_deduction)}</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 10px; border-left:none; border-right:1px solid #333;">Incentive</td>
                        <td style="padding:6px 10px; text-align:right; border-right:1px solid #333;">${formatMoney(incentiveFull)}</td>
                        <td style="padding:6px 10px; text-align:right; border-right:1px solid #333;">${formatMoney(incentive)}</td>
                        <td style="padding:6px 10px; border-right:1px solid #333;"></td>
                        <td style="padding:6px 10px; text-align:right; border-right:none;"></td>
                    </tr>
                    <tr>
                        <td style="padding:6px 10px; border-left:none; border-right:1px solid #333;">Bonus</td>
                        <td style="padding:6px 10px; text-align:right; border-right:1px solid #333;">${formatMoney(bonusFull)}</td>
                        <td style="padding:6px 10px; text-align:right; border-right:1px solid #333;">${formatMoney(bonus)}</td>
                        <td style="padding:6px 10px; border-right:1px solid #333;"></td>
                        <td style="padding:6px 10px; text-align:right; border-right:none;"></td>
                    </tr>
                    <tr>
                        <td style="padding:6px 10px; border-left:none; border-right:1px solid #333;">Others</td>
                        <td style="padding:6px 10px; text-align:right; border-right:1px solid #333;">${formatMoney(othersFull)}</td>
                        <td style="padding:6px 10px; text-align:right; border-right:1px solid #333;">${formatMoney(othersAllowance)}</td>
                        <td style="padding:6px 10px; border-right:1px solid #333;"></td>
                        <td style="padding:6px 10px; text-align:right; border-right:none;"></td>
                    </tr>
                    <tr style="font-weight:700; border-top:1px solid #333; border-bottom:1px solid #333;">
                        <td style="padding:7px 10px; border-left:none; border-right:1px solid #333;">Total Earnings</td>
                        <td style="padding:7px 10px; text-align:right; border-right:1px solid #333;">${formatMoney(calc.base_gross_salary || 0)}</td>
                        <td style="padding:7px 10px; text-align:right; border-right:1px solid #333;">${formatMoney(slip.gross_salary)}</td>
                        <td style="padding:7px 10px; border-right:1px solid #333;">Total Deductions</td>
                        <td style="padding:7px 10px; text-align:right; border-right:none;">${formatMoney(slip.total_deductions)}</td>
                    </tr>
                </table>

                <div style="display:flex; justify-content:flex-end; padding:10px; border-bottom:1px solid #333;">
                    <div style="width:48%; border:1px solid #333; font-size:14px; font-weight:700; display:flex; justify-content:space-between; padding:8px 10px; box-sizing:border-box;">
                        <span>Net Salary</span>
                        <span>${formatRoundedCurrency(slip.net_salary)}</span>
                    </div>
                </div>

                <table style="width:100%; margin-top:24px; border-collapse:collapse; font-size:12px;">
                    <tr>
                        <td style="width:50%; text-align:center; padding:26px 0 16px;">
                            ____________________________<br>
                            Director’s Signatures
                        </td>
                        <td style="width:50%; text-align:center; padding:26px 0 16px;">
                            ____________________________<br>
                            Payee’s Signatures
                        </td>
                    </tr>
                </table>
            </div>
        `;

        document.body.appendChild(slipContainer);

        const canvas = await html2canvas(slipContainer, {
            scale: 2,
            useCORS: true,
            backgroundColor: '#ffffff'
        });

        const { jsPDF } = window.jspdf;
        const pdf = new jsPDF('p', 'mm', 'a4');
        const pageWidth = pdf.internal.pageSize.getWidth();
        const pageHeight = pdf.internal.pageSize.getHeight();
        const margin = 8;
        const imgWidth = pageWidth - (margin * 2);
        const originalImgHeight = (canvas.height * imgWidth) / canvas.width;
        const maxImgHeight = pageHeight - (margin * 2);
        const imgHeight = Math.min(originalImgHeight, maxImgHeight);

        const imageData = canvas.toDataURL('image/png');
        pdf.addImage(imageData, 'PNG', margin, margin, imgWidth, imgHeight);

        const fileName = `SalarySlip_${slip.employee_code}_${slip.month}_${slip.year}.pdf`;
        pdf.save(fileName);
        document.body.removeChild(slipContainer);
    } catch (error) {
        console.error('Error generating PDF:', error);
        alert('Failed to generate PDF');
    }
}

// ============ REPORTS ============

// Load report form
function loadReportForm() {
    const reportType = document.getElementById('reportType').value;
    
    document.getElementById('attendanceReportBtn').style.display = 'none';
    const dayAbsenteesReportBtn = document.getElementById('dayAbsenteesReportBtn');
    if (dayAbsenteesReportBtn) {
        dayAbsenteesReportBtn.style.display = 'none';
    }
    document.getElementById('payrollFilters').style.display = 'none';
    document.getElementById('employeeReportBtn').style.display = 'none';
    document.getElementById('salaryReportBtn').style.display = 'none';
    const companyProfileBtn = document.getElementById('companyProfileBtn');
    if (companyProfileBtn) {
        companyProfileBtn.style.display = 'none';
    }

    if (reportType === 'attendance') {
        document.getElementById('attendanceReportBtn').style.display = 'block';
    } else if (reportType === 'dayAbsentees' && dayAbsenteesReportBtn) {
        dayAbsenteesReportBtn.style.display = 'block';
    } else if (reportType === 'payroll') {
        document.getElementById('payrollFilters').style.display = 'block';
    } else if (reportType === 'employee') {
        document.getElementById('employeeReportBtn').style.display = 'block';
    } else if (reportType === 'salary') {
        document.getElementById('salaryReportBtn').style.display = 'block';
    } else if (reportType === 'company' && companyProfileBtn) {
        companyProfileBtn.style.display = 'block';
    }
}

function initializePayrollReportFilters() {
    const branchSelect = document.getElementById('report_branch');
    const departmentSelect = document.getElementById('report_department');
    const salaryModeSelect = document.getElementById('report_salary_mode');

    if (!branchSelect || !departmentSelect) {
        return;
    }

    Promise.all([
        fetchMasterValues('branch'),
        fetchMasterValues('department')
    ]).then(([branches, departments]) => {
        setSelectOptions(branchSelect, branches, 'All Branches', branchSelect.value || '');
        setSelectOptions(departmentSelect, departments, 'All Departments', departmentSelect.value || '');
        if (salaryModeSelect && !salaryModeSelect.value) {
            salaryModeSelect.value = '';
        }
    }).catch(() => {
        // Keep default options when master fetch fails.
    });

    branchSelect.addEventListener('change', onPayrollReportBranchChange);
}

function onPayrollReportBranchChange() {
    const branchSelect = document.getElementById('report_branch');
    const departmentSelect = document.getElementById('report_department');

    if (!branchSelect || !departmentSelect) {
        return;
    }

    const selectedBranch = branchSelect.value;
    if (!selectedBranch) {
        fetchMasterValues('department').then(departments => {
            setSelectOptions(departmentSelect, departments, 'All Departments', '');
        });
        return;
    }

    fetch('../ajax/getEmployees.php?action=getAll&active_only=1')
        .then(response => response.json())
        .then(data => {
            if (!data.success || !Array.isArray(data.data)) {
                setSelectOptions(departmentSelect, [], 'All Departments', '');
                return;
            }

            const branchDepartments = [...new Set(
                data.data
                    .filter(emp => emp.branch === selectedBranch)
                    .map(emp => (emp.department || '').trim())
                    .filter(Boolean)
            )].sort((a, b) => a.localeCompare(b));

            setSelectOptions(departmentSelect, branchDepartments, 'All Departments', '');
        })
        .catch(() => {
            setSelectOptions(departmentSelect, [], 'All Departments', '');
        });
}

function initializeEmployeeReportFilters() {
    const branchSelect = document.getElementById('employee_report_branch');
    const departmentSelect = document.getElementById('employee_report_department');

    if (!branchSelect || !departmentSelect) {
        return;
    }

    Promise.all([
        fetchMasterValues('branch'),
        fetchMasterValues('department')
    ]).then(([branches, departments]) => {
        setSelectOptions(branchSelect, branches, 'All Branches', branchSelect.value || '');
        setSelectOptions(departmentSelect, departments, 'All Departments', departmentSelect.value || '');
    }).catch(() => {
        // Keep default options when master fetch fails.
    });

    branchSelect.addEventListener('change', onEmployeeReportBranchChange);
}

function onEmployeeReportBranchChange() {
    const branchSelect = document.getElementById('employee_report_branch');
    const departmentSelect = document.getElementById('employee_report_department');

    if (!branchSelect || !departmentSelect) {
        return;
    }

    const selectedBranch = branchSelect.value;
    if (!selectedBranch) {
        fetchMasterValues('department').then(departments => {
            setSelectOptions(departmentSelect, departments, 'All Departments', '');
        });
        return;
    }

    fetch('../ajax/getEmployees.php?action=getAll&active_only=1')
        .then(response => response.json())
        .then(data => {
            if (!data.success || !Array.isArray(data.data)) {
                setSelectOptions(departmentSelect, [], 'All Departments', '');
                return;
            }

            const branchDepartments = [...new Set(
                data.data
                    .filter(emp => emp.branch === selectedBranch)
                    .map(emp => (emp.department || '').trim())
                    .filter(Boolean)
            )].sort((a, b) => a.localeCompare(b));

            setSelectOptions(departmentSelect, branchDepartments, 'All Departments', '');
        })
        .catch(() => {
            setSelectOptions(departmentSelect, [], 'All Departments', '');
        });
}

function initializeSalaryReportFilters() {
    const branchSelect = document.getElementById('salary_report_branch');
    const departmentSelect = document.getElementById('salary_report_department');

    if (!branchSelect || !departmentSelect) {
        return;
    }

    Promise.all([
        fetchMasterValues('branch'),
        fetchMasterValues('department')
    ]).then(([branches, departments]) => {
        setSelectOptions(branchSelect, branches, 'All Branches', branchSelect.value || '');
        setSelectOptions(departmentSelect, departments, 'All Departments', departmentSelect.value || '');
    }).catch(() => {
        // Keep defaults when master fetch fails.
    });

    branchSelect.addEventListener('change', onSalaryReportBranchChange);
}

function onSalaryReportBranchChange() {
    const branchSelect = document.getElementById('salary_report_branch');
    const departmentSelect = document.getElementById('salary_report_department');

    if (!branchSelect || !departmentSelect) {
        return;
    }

    const selectedBranch = branchSelect.value;
    if (!selectedBranch) {
        fetchMasterValues('department').then(departments => {
            setSelectOptions(departmentSelect, departments, 'All Departments', '');
        });
        return;
    }

    fetch('../ajax/getEmployees.php?action=getAll&active_only=1')
        .then(response => response.json())
        .then(data => {
            if (!data.success || !Array.isArray(data.data)) {
                setSelectOptions(departmentSelect, [], 'All Departments', '');
                return;
            }

            const branchDepartments = [...new Set(
                data.data
                    .filter(emp => emp.branch === selectedBranch)
                    .map(emp => (emp.department || '').trim())
                    .filter(Boolean)
            )].sort((a, b) => a.localeCompare(b));

            setSelectOptions(departmentSelect, branchDepartments, 'All Departments', '');
        })
        .catch(() => {
            setSelectOptions(departmentSelect, [], 'All Departments', '');
        });
}

// Generate report
function generateReport(reportType) {
    if (reportType === 'payroll') {
        const month = document.getElementById('report_month').value;
        const year = document.getElementById('report_year').value;
        const branch = document.getElementById('report_branch')?.value || '';
        const department = document.getElementById('report_department')?.value || '';
        const salaryMode = document.getElementById('report_salary_mode')?.value || '';

        if (!month || !year) {
            alert('Please select month and year');
            return;
        }

        const params = new URLSearchParams({
            action: 'payrollReport',
            month: String(month),
            year: String(year),
            auto_process: '1',
            branch: branch,
            department: department,
            salary_mode: salaryMode
        });

        fetch(`../ajax/generateReport.php?${params.toString()}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (data.auto_processed) {
                        const summary = data.processing_summary || {};
                        const processedCount = summary.processed_count || 0;
                        alert(`Payroll auto-processed for selected period. Processed: ${processedCount}`);
                    }
                    displayPayrollReport(data.data, month, year);
                }
            })
            .catch(error => console.error('Error:', error));

    } else if (reportType === 'employee') {
        const branch = document.getElementById('employee_report_branch')?.value || '';
        const department = document.getElementById('employee_report_department')?.value || '';
        const params = new URLSearchParams({
            action: 'employeeReport',
            branch: branch,
            department: department
        });

        fetch(`../ajax/generateReport.php?${params.toString()}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayEmployeeReport(data.data);
                }
            })
            .catch(error => console.error('Error:', error));

    } else if (reportType === 'salary') {
        const branch = document.getElementById('salary_report_branch')?.value || '';
        const department = document.getElementById('salary_report_department')?.value || '';

        const params = new URLSearchParams({
            action: 'salaryStructureReport',
            branch: branch,
            department: department
        });

        fetch(`../ajax/generateReport.php?${params.toString()}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displaySalaryReport(data.data, {
                        branch,
                        department
                    });
                }
            })
            .catch(error => console.error('Error:', error));
    }
}

let reportSortState = {
    columnIndex: -1,
    direction: 'asc'
};

function normalizeSortableValue(rawValue, type) {
    const value = (rawValue || '').trim();

    if (type === 'number') {
        const parsed = parseFloat(value.replace(/,/g, ''));
        return Number.isFinite(parsed) ? parsed : 0;
    }

    return value.toLowerCase();
}

function updateReportSortIndicators(activeIndex, direction) {
    const headers = document.querySelectorAll('#reportTableHead th');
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

function sortReportTableByColumn(columnIndex, valueType) {
    const tbody = document.getElementById('reportTableBody');
    if (!tbody) return;

    const allRows = Array.from(tbody.querySelectorAll('tr'));
    const totalRows = allRows.filter(row => row.classList.contains('report-total-row'));
    const dataRows = allRows.filter(row => !row.classList.contains('report-total-row'));

    if (dataRows.length <= 1) {
        return;
    }

    let direction = 'asc';
    if (reportSortState.columnIndex === columnIndex) {
        direction = reportSortState.direction === 'asc' ? 'desc' : 'asc';
    }

    dataRows.sort((rowA, rowB) => {
        const cellA = rowA.cells[columnIndex] ? rowA.cells[columnIndex].textContent : '';
        const cellB = rowB.cells[columnIndex] ? rowB.cells[columnIndex].textContent : '';

        const valA = normalizeSortableValue(cellA, valueType);
        const valB = normalizeSortableValue(cellB, valueType);

        if (valA < valB) return direction === 'asc' ? -1 : 1;
        if (valA > valB) return direction === 'asc' ? 1 : -1;
        return 0;
    });

    tbody.innerHTML = '';
    dataRows.forEach(row => tbody.appendChild(row));
    totalRows.forEach(row => tbody.appendChild(row));

    reportSortState = {
        columnIndex,
        direction
    };

    updateReportSortIndicators(columnIndex, direction);
}

function enableReportTableSorting() {
    const headers = Array.from(document.querySelectorAll('#reportTableHead th'));
    if (headers.length === 0) {
        return;
    }

    reportSortState = {
        columnIndex: -1,
        direction: 'asc'
    };

    headers.forEach((header, index) => {
        const type = header.getAttribute('data-sort-type') || 'text';
        const label = header.textContent.trim();
        header.setAttribute('data-label', label);
        header.style.cursor = 'pointer';
        header.onclick = () => sortReportTableByColumn(index, type);
    });
}

// Display payroll report
function displayPayrollReport(data, month, year) {
    const table = document.getElementById('reportTable');
    const thead = document.getElementById('reportTableHead');
    const tbody = document.getElementById('reportTableBody');
    const reportTitleHeader = document.getElementById('payrollReportTitleHeader');
    const reportPeriod = document.getElementById('payrollReportPeriod');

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

    if (reportPeriod) {
        const monthLabel = monthNames[String(month)] || String(month);
        const selectedBranch = document.getElementById('report_branch')?.value || '';
        const selectedDepartment = document.getElementById('report_department')?.value || '';
        const selectedSalaryMode = document.getElementById('report_salary_mode')?.value || '';
        const branchLabel = selectedBranch || 'All Branches';
        const departmentLabel = selectedDepartment || 'All Departments';
        const salaryModeLabel = selectedSalaryMode || 'All Modes';
        reportPeriod.textContent = `Payroll Report - ${monthLabel} ${year} | Branch: ${branchLabel} | Department: ${departmentLabel} | Salary Mode: ${salaryModeLabel}`;
    }

    if (reportTitleHeader) {
        reportTitleHeader.style.display = 'block';
    }

    thead.innerHTML = `
        <tr>
            <th data-sort-type="text">Code</th>
            <th data-sort-type="text">Name</th>
            <th data-sort-type="text">Designation</th>
            <th data-sort-type="number">Working Days</th>
            <th data-sort-type="number">Basic</th>
            <th data-sort-type="number">DA</th>
            <th data-sort-type="number">HRA</th>
            <th data-sort-type="number">W.Allow</th>
            <th data-sort-type="number">Incentive</th>
            <th data-sort-type="number">Bonus</th>
            <th data-sort-type="number">Others</th>
            <th data-sort-type="number">Total Earnings</th>
            <th data-sort-type="number">PF</th>
            <th data-sort-type="number">ESI</th>
            <th data-sort-type="number">Advance</th>
            <th data-sort-type="number">Other Deductions</th>
            <th data-sort-type="number">Total Deductions</th>
            <th data-sort-type="number">Net Salary</th>
        </tr>
    `;

    const sortedData = [...data].sort(compareByEmployeeCodeAsc);

    tbody.innerHTML = '';
    let totalBasic = 0;
    let totalDa = 0;
    let totalHra = 0;
    let totalWAllowance = 0;
    let totalIncentive = 0;
    let totalBonus = 0;
    let totalOthers = 0;
    let totalGross = 0;
    let totalWorkedDays = 0;
    let totalPf = 0;
    let totalEsi = 0;
    let totalAdvance = 0;
    let totalOtherDeductions = 0;
    let totalDeductions = 0;
    let totalNet = 0;

    sortedData.forEach(item => {
        const basic = parseFloat(item.basic || 0);
        const da = parseFloat(item.da || 0);
        const hra = parseFloat(item.hra || 0);
        const wAllowance = parseFloat(item.w_allowance || 0);
        const incentive = parseFloat(item.incentive || 0);
        const bonus = parseFloat(item.bonus || 0);
        const others = parseFloat(item.others || 0);
        const gross = parseFloat(item.gross_salary || 0);
        const workedDays = parseFloat(item.worked_days || 0);

        const pf = parseFloat(item.pf || 0);
        const esi = parseFloat(item.esi || 0);
        const advance = parseFloat(item.advance || 0);
        const otherDeductions = parseFloat(item.other_deductions || 0);
        const deductions = parseFloat(item.total_deductions || 0);
        const net = roundCurrency(item.net_salary);

        totalBasic += basic;
        totalDa += da;
        totalHra += hra;
        totalWAllowance += wAllowance;
        totalIncentive += incentive;
        totalBonus += bonus;
        totalOthers += others;
        totalGross += gross;
        totalWorkedDays += workedDays;
        totalPf += pf;
        totalEsi += esi;
        totalAdvance += advance;
        totalOtherDeductions += otherDeductions;
        totalDeductions += deductions;
        totalNet += net;

        const row = `
            <tr>
                <td>${item.employee_code}</td>
                <td>${item.name}</td>
                <td>${item.designation}</td>
                <td>${workedDays.toFixed(1)}</td>
                <td>${basic.toFixed(2)}</td>
                <td>${da.toFixed(2)}</td>
                <td>${hra.toFixed(2)}</td>
                <td>${wAllowance.toFixed(2)}</td>
                <td>${incentive.toFixed(2)}</td>
                <td>${bonus.toFixed(2)}</td>
                <td>${others.toFixed(2)}</td>
                <td>${gross.toFixed(2)}</td>
                <td>${pf.toFixed(2)}</td>
                <td>${esi.toFixed(2)}</td>
                <td>${advance.toFixed(2)}</td>
                <td>${otherDeductions.toFixed(2)}</td>
                <td>${deductions.toFixed(2)}</td>
                <td>${formatRoundedCurrency(net)}</td>
            </tr>
        `;
        tbody.innerHTML += row;
    });

    // Add totals row
    tbody.innerHTML += `
        <tr class="report-total-row" style="font-weight: bold; background-color: #f0f0f0;">
            <td colspan="3">TOTAL</td>
            <td>${totalWorkedDays.toFixed(1)}</td>
            <td>${totalBasic.toFixed(2)}</td>
            <td>${totalDa.toFixed(2)}</td>
            <td>${totalHra.toFixed(2)}</td>
            <td>${totalWAllowance.toFixed(2)}</td>
            <td>${totalIncentive.toFixed(2)}</td>
            <td>${totalBonus.toFixed(2)}</td>
            <td>${totalOthers.toFixed(2)}</td>
            <td>${totalGross.toFixed(2)}</td>
            <td>${totalPf.toFixed(2)}</td>
            <td>${totalEsi.toFixed(2)}</td>
            <td>${totalAdvance.toFixed(2)}</td>
            <td>${totalOtherDeductions.toFixed(2)}</td>
            <td>${totalDeductions.toFixed(2)}</td>
            <td>${formatRoundedCurrency(totalNet)}</td>
        </tr>
    `;

    const reportSummary = document.getElementById('reportSummary');
    const totalEmployeesEl = document.getElementById('totalEmployees');
    const totalGrossEl = document.getElementById('totalGross');
    const totalDeductionsEl = document.getElementById('totalDeductions');
    const totalNetEl = document.getElementById('totalNet');

    if (reportSummary) {
        reportSummary.style.display = 'grid';
    }
    if (totalEmployeesEl) {
        totalEmployeesEl.textContent = String(sortedData.length);
    }
    if (totalGrossEl) {
        totalGrossEl.textContent = totalGross.toFixed(2);
    }
    if (totalDeductionsEl) {
        totalDeductionsEl.textContent = totalDeductions.toFixed(2);
    }
    if (totalNetEl) {
        totalNetEl.textContent = formatRoundedCurrency(totalNet);
    }

    table.style.display = 'table';
    document.getElementById('printBtn').style.display = 'inline-block';
    document.getElementById('exportBtn').style.display = 'inline-block';
    enableReportTableSorting();
}

// Display employee report
function displayEmployeeReport(data) {
    const table = document.getElementById('reportTable');
    const thead = document.getElementById('reportTableHead');
    const tbody = document.getElementById('reportTableBody');
    const reportTitleHeader = document.getElementById('employeeReportTitleHeader');
    const reportPeriod = document.getElementById('employeeReportPeriod');

    if (reportPeriod) {
        const now = new Date();
        const monthLabel = now.toLocaleString('en-US', { month: 'long' });
        const selectedBranch = document.getElementById('employee_report_branch')?.value || '';
        const selectedDepartment = document.getElementById('employee_report_department')?.value || '';
        const branchLabel = selectedBranch || 'All Branches';
        const departmentLabel = selectedDepartment || 'All Departments';
        reportPeriod.textContent = `Employee Report - ${monthLabel} ${now.getFullYear()} | Branch: ${branchLabel} | Department: ${departmentLabel}`;
    }

    if (reportTitleHeader) {
        reportTitleHeader.style.display = 'block';
    }

    thead.innerHTML = `
        <tr>
            <th data-sort-type="text">Code</th>
            <th data-sort-type="text">Name</th>
            <th data-sort-type="text">Gender</th>
            <th data-sort-type="text">Department</th>
            <th data-sort-type="text">Designation</th>
            <th data-sort-type="text">Mobile</th>
            <th data-sort-type="text">PF</th>
            <th data-sort-type="text">ESI</th>
            <th data-sort-type="text">Payment Mode</th>
            <th data-sort-type="text">Bank Account</th>
            <th data-sort-type="text">IFSC Code</th>
        </tr>
    `;

    const sortedData = [...data].sort(compareByEmployeeCodeAsc);

    tbody.innerHTML = '';
    sortedData.forEach(emp => {
        const pfValue = (emp.pf_eligible === null || emp.pf_eligible === undefined || emp.pf_eligible === '') ? 'N' : emp.pf_eligible;
        const esiValue = (emp.esi_eligible === null || emp.esi_eligible === undefined || emp.esi_eligible === '') ? 'N' : emp.esi_eligible;
        const paymentMode = emp.salary_receiving_mode || 'Bank';

        const row = `
            <tr>
                <td>${emp.employee_code}</td>
                <td>${emp.name}</td>
                <td>${emp.gender}</td>
                <td>${emp.department}</td>
                <td>${emp.designation}</td>
                <td>${emp.mobile}</td>
                <td>${pfValue}</td>
                <td>${esiValue}</td>
                <td>${paymentMode}</td>
                <td>${emp.account_number || 'N/A'}</td>
                <td>${emp.ifsc_code || 'N/A'}</td>
            </tr>
        `;
        tbody.innerHTML += row;
    });

    table.style.display = 'table';
    document.getElementById('printBtn').style.display = 'inline-block';
    document.getElementById('exportBtn').style.display = 'inline-block';
    enableReportTableSorting();
}

// Display salary report
function displaySalaryReport(data, filters = {}) {
    const table = document.getElementById('reportTable');
    const thead = document.getElementById('reportTableHead');
    const tbody = document.getElementById('reportTableBody');
    const reportTitleHeader = document.getElementById('salaryReportTitleHeader');
    const reportPeriod = document.getElementById('salaryReportPeriod');

    if (reportPeriod) {
        const branchLabel = filters.branch || 'All Branches';
        const departmentLabel = filters.department || 'All Departments';
        reportPeriod.textContent = `Salary Structure Report | Branch: ${branchLabel} | Department: ${departmentLabel}`;
    }

    if (reportTitleHeader) {
        reportTitleHeader.style.display = 'block';
    }

    thead.innerHTML = `
        <tr>
            <th data-sort-type="text">Code</th>
            <th data-sort-type="text">Name</th>
            <th data-sort-type="text">Branch</th>
            <th data-sort-type="text">Designation</th>
            <th colspan="8" style="text-align: center; font-weight: bold;">Earnings</th>
            <th colspan="6" style="text-align: center; font-weight: bold;">Deductions</th>
        </tr>
        <tr>
            <th data-sort-type="text">Code</th>
            <th data-sort-type="text">Name</th>
            <th data-sort-type="text">Branch</th>
            <th data-sort-type="text">Designation</th>
            <th data-sort-type="number">Basic</th>
            <th data-sort-type="number">DA</th>
            <th data-sort-type="number">HRA</th>
            <th data-sort-type="number">W.Allow</th>
            <th data-sort-type="number">Incentive</th>
            <th data-sort-type="number">Bonus</th>
            <th data-sort-type="number">Others</th>
            <th data-sort-type="number">Gross Salary</th>
            <th data-sort-type="number">PF</th>
            <th data-sort-type="number">ESI</th>
            <th data-sort-type="number">Advance</th>
            <th data-sort-type="number">Other Ded.</th>
            <th data-sort-type="number">Total Deduction</th>
            <th data-sort-type="number">Net Salary</th>
        </tr>
    `;

    const sortedData = [...data].sort(compareByEmployeeCodeAsc);

    tbody.innerHTML = '';
    let totalBasic = 0, totalDA = 0, totalHRA = 0, totalWAllow = 0, totalIncentive = 0, totalBonus = 0, totalOthers = 0;
    let totalPF = 0, totalESI = 0, totalAdvance = 0, totalOtherDed = 0;
    let totalGrossSalary = 0, grandTotalDeduction = 0, grandNetSalary = 0;

    sortedData.forEach(item => {
        totalBasic += parseFloat(item.basic || 0);
        totalDA += parseFloat(item.da || 0);
        totalHRA += parseFloat(item.hra || 0);
        totalWAllow += parseFloat(item.w_allowance || 0);
        totalIncentive += parseFloat(item.incentive || 0);
        totalBonus += parseFloat(item.bonus || 0);
        totalOthers += parseFloat(item.others || 0);
        totalPF += parseFloat(item.pf || 0);
        totalESI += parseFloat(item.esi || 0);
        totalAdvance += parseFloat(item.advance || 0);
        totalOtherDed += parseFloat(item.other_deductions || 0);

        const totalSalary = parseFloat(item.total_salary || 0);
        const grossSalary = parseFloat(item.gross_salary || item.total_salary || 0);
        const totalDeduction = parseFloat(item.total_deduction || 0);
        const netSalary = parseFloat(item.net_salary || 0);

        totalGrossSalary += grossSalary;
        grandTotalDeduction += totalDeduction;
        grandNetSalary += netSalary;

        const row = `
            <tr>
                <td>${item.employee_code}</td>
                <td>${item.name}</td>
                <td>${item.branch || ''}</td>
                <td>${item.designation}</td>
                <td>${parseFloat(item.basic || 0).toFixed(2)}</td>
                <td>${parseFloat(item.da || 0).toFixed(2)}</td>
                <td>${parseFloat(item.hra || 0).toFixed(2)}</td>
                <td>${parseFloat(item.w_allowance || 0).toFixed(2)}</td>
                <td>${parseFloat(item.incentive || 0).toFixed(2)}</td>
                <td>${parseFloat(item.bonus || 0).toFixed(2)}</td>
                <td>${parseFloat(item.others || 0).toFixed(2)}</td>
                <td>${grossSalary.toFixed(2)}</td>
                <td>${parseFloat(item.pf || 0).toFixed(2)}</td>
                <td>${parseFloat(item.esi || 0).toFixed(2)}</td>
                <td>${parseFloat(item.advance || 0).toFixed(2)}</td>
                <td>${parseFloat(item.other_deductions || 0).toFixed(2)}</td>
                <td>${totalDeduction.toFixed(2)}</td>
                <td>${netSalary.toFixed(2)}</td>
            </tr>
        `;
        tbody.innerHTML += row;
    });

    // Add total row
    tbody.innerHTML += `
        <tr class="report-total-row" style="font-weight: bold; background-color: #f0f0f0;">
            <td colspan="4">TOTAL</td>
            <td>${totalBasic.toFixed(2)}</td>
            <td>${totalDA.toFixed(2)}</td>
            <td>${totalHRA.toFixed(2)}</td>
            <td>${totalWAllow.toFixed(2)}</td>
            <td>${totalIncentive.toFixed(2)}</td>
            <td>${totalBonus.toFixed(2)}</td>
            <td>${totalOthers.toFixed(2)}</td>
            <td>${totalGrossSalary.toFixed(2)}</td>
            <td>${totalPF.toFixed(2)}</td>
            <td>${totalESI.toFixed(2)}</td>
            <td>${totalAdvance.toFixed(2)}</td>
            <td>${totalOtherDed.toFixed(2)}</td>
            <td>${grandTotalDeduction.toFixed(2)}</td>
            <td>${grandNetSalary.toFixed(2)}</td>
        </tr>
    `;

    table.style.display = 'table';
    document.getElementById('printBtn').style.display = 'inline-block';
    document.getElementById('exportBtn').style.display = 'inline-block';
    enableReportTableSorting();
}

// Print report
function printReport() {
    window.print();
}

// Export to CSV
function exportToCSV() {
    const table = document.getElementById('reportTable');
    let csv = '';
    
    for (let row of table.rows) {
        for (let cell of row.cells) {
            csv += '"' + cell.textContent.trim() + '",';
        }
        csv += '\n';
    }

    const link = document.createElement('a');
    link.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv);
    link.download = 'report_' + new Date().getTime() + '.csv';
    link.click();
}

// ============ ATTENDANCE ============

function initializeAttendancePage() {
    const dateInput = document.getElementById('attendance_date');
    if (!dateInput) return;

    const today = new Date().toISOString().split('T')[0];
    dateInput.value = today;
    loadAttendanceBranches();
}

function loadAttendanceBranches() {
    const branchSelect = document.getElementById('attendance_branch');
    if (!branchSelect) return;

    fetch('../ajax/updateAttendance.php?action=branches')
        .then(response => response.json())
        .then(data => {
            if (!data.success) return;

            branchSelect.innerHTML = '<option value="">Select Branch</option>';
            data.data.forEach(branch => {
                const option = document.createElement('option');
                option.value = branch;
                option.textContent = branch;
                branchSelect.appendChild(option);
            });
        })
        .catch(error => console.error('Error:', error));
}

function loadAttendanceDepartments() {
    const branch = document.getElementById('attendance_branch')?.value;
    const departmentSelect = document.getElementById('attendance_department');
    if (!departmentSelect) return;

    departmentSelect.innerHTML = '<option value="ALL">All Departments</option>';
    if (!branch) return;

    fetch(`../ajax/updateAttendance.php?action=departments&branch=${encodeURIComponent(branch)}`)
        .then(response => response.json())
        .then(data => {
            if (!data.success) return;

            data.data.forEach(department => {
                const option = document.createElement('option');
                option.value = department;
                option.textContent = department;
                departmentSelect.appendChild(option);
            });

            autoLoadAttendanceGrid();
        })
        .catch(error => console.error('Error:', error));
}

function autoLoadAttendanceGrid() {
    const date = document.getElementById('attendance_date')?.value;
    const branch = document.getElementById('attendance_branch')?.value;

    if (!date || !branch) {
        return;
    }

    loadAttendanceGrid();
}

function setAllAttendanceStatus(status) {
    if (!status) {
        return;
    }

    const rows = document.querySelectorAll('#attendanceBody tr[data-employee-id]');
    rows.forEach(row => {
        const radio = row.querySelector(`input.attendance-status-radio[value="${status}"]`);
        if (radio) {
            radio.checked = true;
        }
    });
}

function applyAttendanceEmployeeSearchFilter() {
    const tbody = document.getElementById('attendanceBody');
    const searchInput = document.getElementById('attendance_employee_search');
    if (!tbody || !searchInput) {
        return;
    }

    const searchText = String(searchInput.value || '').trim().toLowerCase();
    const rows = Array.from(tbody.querySelectorAll('tr[data-employee-id]'));

    rows.forEach((row) => {
        const code = (row.cells[0]?.textContent || '').toLowerCase();
        const name = (row.cells[1]?.textContent || '').toLowerCase();
        const designation = (row.cells[2]?.textContent || '').toLowerCase();
        const combined = `${code} ${name} ${designation}`;

        const matches = !searchText || combined.includes(searchText);
        row.style.display = matches ? '' : 'none';
    });
}

function loadAttendanceGrid() {
    const date = document.getElementById('attendance_date')?.value;
    const branch = document.getElementById('attendance_branch')?.value;
    const department = document.getElementById('attendance_department')?.value || 'ALL';
    const tbody = document.getElementById('attendanceBody');

    if (!tbody) return;

    if (!date || !branch) {
        alert('Please select attendance date and branch');
        return;
    }

    fetch(`../ajax/updateAttendance.php?action=list&date=${encodeURIComponent(date)}&branch=${encodeURIComponent(branch)}&department=${encodeURIComponent(department)}`)
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                alert(data.message || 'Failed to load attendance records');
                return;
            }

            const records = (data.data.records || []).sort(compareByEmployeeCodeAsc);
            tbody.innerHTML = '';

            if (records.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4">No employees found for selected branch and department.</td></tr>';
                updateAttendanceSummary(null);
                return;
            }

            records.forEach(record => {
                const status = record.status || 'Absent';
                const row = `
                    <tr data-employee-id="${record.employee_id}">
                        <td>${record.employee_code}</td>
                        <td>${record.name}</td>
                        <td>${record.designation || ''}</td>
                        <td>
                            <div class="attendance-status-group">
                                <label><input type="radio" class="attendance-status-radio" name="attendance_status_${record.employee_id}" value="Present" ${status === 'Present' ? 'checked' : ''}> Present</label>
                                <label><input type="radio" class="attendance-status-radio" name="attendance_status_${record.employee_id}" value="Absent" ${status === 'Absent' ? 'checked' : ''}> Absent</label>
                                <label><input type="radio" class="attendance-status-radio" name="attendance_status_${record.employee_id}" value="Half Day" ${status === 'Half Day' ? 'checked' : ''}> Half Day</label>
                                <label><input type="radio" class="attendance-status-radio" name="attendance_status_${record.employee_id}" value="Leave" ${status === 'Leave' ? 'checked' : ''}> Leave</label>
                            </div>
                        </td>
                    </tr>
                `;
                tbody.innerHTML += row;
            });

            updateAttendanceSummary(data.data.summary || null);
            enableAttendancePageTableSorting();
            applyAttendanceEmployeeSearchFilter();
        })
        .catch(error => console.error('Error:', error));
}

function normalizeAttendancePageSortValue(rawValue, type) {
    const value = String(rawValue || '').trim();
    return value.toLowerCase();
}

function getAttendancePageCellValue(cell, type) {
    if (!cell) return '';

    if (type === 'status') {
        const checkedStatus = cell.querySelector('input.attendance-status-radio:checked');
        return checkedStatus ? checkedStatus.value : cell.textContent;
    }

    return cell.textContent;
}

function updateAttendancePageSortIndicators(activeIndex, direction) {
    const headers = document.querySelectorAll('#attendanceTable thead th');
    headers.forEach((header, index) => {
        if (header.getAttribute('data-sortable') === 'false') {
            return;
        }

        const base = header.getAttribute('data-label') || header.textContent.replace(/[\u25B2\u25BC]/g, '').trim();
        header.setAttribute('data-label', base);

        if (index === activeIndex) {
            header.textContent = `${base} ${direction === 'asc' ? '▲' : '▼'}`;
        } else {
            header.textContent = base;
        }
    });
}

function sortAttendancePageTableByColumn(columnIndex, valueType) {
    const tbody = document.getElementById('attendanceBody');
    if (!tbody) return;

    const rows = Array.from(tbody.querySelectorAll('tr[data-employee-id]'));
    if (rows.length <= 1) return;

    let direction = 'asc';
    if (attendancePageSortState.columnIndex === columnIndex) {
        direction = attendancePageSortState.direction === 'asc' ? 'desc' : 'asc';
    }

    rows.sort((rowA, rowB) => {
        const cellA = rowA.cells[columnIndex] || null;
        const cellB = rowB.cells[columnIndex] || null;

        const rawA = getAttendancePageCellValue(cellA, valueType);
        const rawB = getAttendancePageCellValue(cellB, valueType);

        const valA = normalizeAttendancePageSortValue(rawA, valueType);
        const valB = normalizeAttendancePageSortValue(rawB, valueType);

        if (valA < valB) return direction === 'asc' ? -1 : 1;
        if (valA > valB) return direction === 'asc' ? 1 : -1;
        return 0;
    });

    tbody.innerHTML = '';
    rows.forEach(row => tbody.appendChild(row));

    attendancePageSortState = {
        columnIndex,
        direction
    };

    updateAttendancePageSortIndicators(columnIndex, direction);
}

function enableAttendancePageTableSorting() {
    const headers = Array.from(document.querySelectorAll('#attendanceTable thead th'));
    if (headers.length === 0) {
        return;
    }

    attendancePageSortState = {
        columnIndex: -1,
        direction: 'asc'
    };

    headers.forEach((header, index) => {
        if (header.getAttribute('data-sortable') === 'false') {
            header.style.cursor = 'default';
            header.onclick = null;
            return;
        }

        const type = header.getAttribute('data-sort-type') || 'text';
        const label = header.textContent.replace(/[\u25B2\u25BC]/g, '').trim();
        header.setAttribute('data-label', label);
        header.style.cursor = 'pointer';
        header.onclick = () => sortAttendancePageTableByColumn(index, type);
    });
}

function saveDailyAttendance() {
    const date = document.getElementById('attendance_date')?.value;
    const tbody = document.getElementById('attendanceBody');
    if (!date || !tbody) return;

    const rows = tbody.querySelectorAll('tr[data-employee-id]');
    if (rows.length === 0) {
        alert('No attendance rows available to save');
        return;
    }

    const records = Array.from(rows).map(row => {
        const checkedStatus = row.querySelector('input.attendance-status-radio:checked');
        return {
            employee_id: parseInt(row.getAttribute('data-employee-id'), 10),
            status: checkedStatus ? checkedStatus.value : 'Present'
        };
    });

    fetch('../ajax/updateAttendance.php?action=save', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            attendance_date: date,
            records: records
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            loadAttendanceGrid();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => console.error('Error:', error));
}

function updateAttendanceSummary(summary) {
    const section = document.getElementById('attendanceSummary');
    if (!section) return;

    if (!summary) {
        section.style.display = 'none';
        return;
    }

    section.style.display = 'grid';
    document.getElementById('attendance_total').textContent = summary.total || 0;
    document.getElementById('attendance_present').textContent = summary.present_count || 0;
    document.getElementById('attendance_absent').textContent = summary.absent_count || 0;
    document.getElementById('attendance_half_day').textContent = summary.half_day_count || 0;
    document.getElementById('attendance_leave').textContent = summary.leave_count || 0;
}

// ============ UTILITIES ============

// Tab management
function openTab(evt, tabName) {
    const tabcontents = document.getElementsByClassName('tab-content');
    for (let i = 0; i < tabcontents.length; i++) {
        tabcontents[i].classList.remove('active');
    }

    const tabs = document.getElementsByClassName('tab-btn');
    for (let i = 0; i < tabs.length; i++) {
        tabs[i].classList.remove('active');
    }

    if (document.getElementById(tabName)) {
        document.getElementById(tabName).classList.add('active');
    }
    evt.currentTarget.classList.add('active');
}

// Close modal by clicking outside
window.onclick = function(event) {
    const modals = document.getElementsByClassName('modal');
    for (let modal of modals) {
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    loadMasterOptionsForEmployees().finally(() => {
        loadEmployees();
    });
    loadUsers();
    loadRoles();
    initializeMasterPage();
    initializeAttendancePage();
    initializePayrollProcessFilters();
    setupEmployeeSearch();
    initializePayrollReportFilters();
    initializeEmployeeReportFilters();
    initializeSalaryReportFilters();

    const reportTypeSelect = document.getElementById('reportType');
    if (reportTypeSelect) {
        const params = new URLSearchParams(window.location.search);
        const selectedType = params.get('type');
        if (selectedType && ['attendance', 'dayAbsentees', 'payroll', 'employee', 'salary'].includes(selectedType)) {
            reportTypeSelect.value = selectedType;
            loadReportForm();
        }
    }

    // Attach form submission
    const employeeForm = document.getElementById('employeeForm');
    if (employeeForm) {
        employeeForm.addEventListener('submit', saveEmployee);
    }

    const importFileInput = document.getElementById('employee_import_file');
    if (importFileInput) {
        importFileInput.addEventListener('change', importEmployeesFromFile);
    }

    const branchSelect = document.getElementById('branch');
    if (branchSelect) {
        branchSelect.addEventListener('change', onEmployeeBranchChanged);
    }

    const departmentSelect = document.getElementById('department');
    if (departmentSelect) {
        departmentSelect.addEventListener('change', () => updateEmployeeFormDesignationOptions());
    }

    const payrollForm = document.getElementById('payrollForm');
    if (payrollForm) {
        payrollForm.addEventListener('submit', processPayroll);
    }

    const userForm = document.getElementById('userForm');
    if (userForm) {
        userForm.addEventListener('submit', saveUser);
    }

    const passwordForm = document.getElementById('passwordForm');
    if (passwordForm) {
        passwordForm.addEventListener('submit', saveUserPassword);
    }

    const roleForm = document.getElementById('roleForm');
    if (roleForm) {
        roleForm.addEventListener('submit', saveRole);
    }

    attachEmployeeModalStatutoryAutoCalculation();
});
// Navbar Dropdown Toggle
function toggleDropdown(event) {
    event.preventDefault();
    event.stopPropagation();
    const dropdown = event.currentTarget;
    
    // Close all other dropdowns
    document.querySelectorAll('.navbar-dropdown').forEach(el => {
        if (el !== dropdown && el.classList.contains('active')) {
            el.classList.remove('active');
        }
    });
    
    // Toggle current dropdown
    dropdown.classList.toggle('active');
}

function toggleMobileMenu(event) {
    event.preventDefault();
    event.stopPropagation();

    const navbar = event.currentTarget.closest('.navbar');
    if (!navbar) return;

    navbar.classList.toggle('menu-open');

    const isOpen = navbar.classList.contains('menu-open');
    event.currentTarget.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
}

function logoutUser(event) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }

    if (!confirm('Are you sure you want to logout?')) {
        return;
    }

    const logoutBtn = event && event.currentTarget ? event.currentTarget : null;
    if (logoutBtn) {
        logoutBtn.style.opacity = '0.6';
        logoutBtn.style.pointerEvents = 'none';
    }

    fetch('/ajax/login.php?action=logout', {
        method: 'POST',
        credentials: 'same-origin'
    })
        .then(response => {
            if (!response.ok) {
                throw new Error('Logout failed');
            }
            window.location.href = '/login.php';
        })
        .catch(error => {
            console.error('Logout error:', error);
            window.location.href = '/login.php';
        });
}

// Close dropdown when clicking on a dropdown link
document.addEventListener('click', function(event) {
    // If clicked on a dropdown link (not the toggle), close the dropdown
    if (event.target.matches('.dropdown-menu a:not(.dropdown-toggle)')) {
        const dropdown = event.target.closest('.navbar-dropdown');
        if (dropdown) {
            dropdown.classList.remove('active');
        }
    }
    
    // Close all dropdowns when clicking outside navbar-dropdown
    if (!event.target.closest('.navbar-dropdown')) {
        document.querySelectorAll('.navbar-dropdown.active').forEach(el => {
            el.classList.remove('active');
        });
    }

    if (!event.target.closest('.navbar')) {
        document.querySelectorAll('.navbar.menu-open').forEach(el => {
            el.classList.remove('menu-open');
            const toggleButton = el.querySelector('.navbar-toggle');
            if (toggleButton) {
                toggleButton.setAttribute('aria-expanded', 'false');
            }
        });
    }
});

// Prevent closing dropdown when clicking inside it
document.addEventListener('click', function(event) {
    if (event.target.closest('.dropdown-menu')) {
        event.stopPropagation();
    }
}, true);

document.addEventListener('click', function(event) {
    const navLink = event.target.closest('.navbar-menu a');
    if (!navLink) return;

    const navbar = navLink.closest('.navbar');
    if (!navbar || window.innerWidth > 768) return;

    navbar.classList.remove('menu-open');
    const toggleButton = navbar.querySelector('.navbar-toggle');
    if (toggleButton) {
        toggleButton.setAttribute('aria-expanded', 'false');
    }
});

window.addEventListener('resize', function() {
    if (window.innerWidth > 768) {
        document.querySelectorAll('.navbar.menu-open').forEach(el => {
            el.classList.remove('menu-open');
            const toggleButton = el.querySelector('.navbar-toggle');
            if (toggleButton) {
                toggleButton.setAttribute('aria-expanded', 'false');
            }
        });
    }
});

// ============ ESI/PF REPORT ============

function initializeESIPFPage() {
    const monthSelect = document.getElementById('esi_pf_month');
    const yearSelect = document.getElementById('esi_pf_year');
    const branchSelect = document.getElementById('esi_pf_branch');
    const departmentSelect = document.getElementById('esi_pf_department');
    const designationSelect = document.getElementById('esi_pf_designation');
    const salaryModeSelect = document.getElementById('esi_pf_salary_mode');
    const reportForm = document.getElementById('esi_pf_form');
    const generateBtn = document.getElementById('esi_pf_generate_btn');

    if (!monthSelect || !yearSelect || !branchSelect || !departmentSelect || !designationSelect || !salaryModeSelect) {
        console.error('ESI/PF form elements not found');
        return;
    }

    // Get current month and year
    const now = new Date();
    const currentMonth = now.getMonth() + 1; // getMonth() returns 0-11
    const currentYear = now.getFullYear();

    // Load months (1-12)
    monthSelect.innerHTML = '<option value="">Select Month</option>';
    for (let i = 1; i <= 12; i++) {
        const option = document.createElement('option');
        option.value = i;
        const monthNames = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
        option.textContent = monthNames[i];
        monthSelect.appendChild(option);
    }
    // Set current month as default
    monthSelect.value = currentMonth;

    // Load years (current year and 2 previous years)
    yearSelect.innerHTML = '<option value="">Select Year</option>';
    for (let i = 0; i < 3; i++) {
        const year = currentYear - i;
        const option = document.createElement('option');
        option.value = year;
        option.textContent = year;
        yearSelect.appendChild(option);
    }
    // Set current year as default
    yearSelect.value = currentYear;

    // Load branches
    loadESIPFBranches();

    // Setup event listeners
    branchSelect.addEventListener('change', () => {
        loadESIPFDepartments();
        loadESIPFDesignations();
        generateESIPFReport(); // Auto-regenerate on filter change
    });

    departmentSelect.addEventListener('change', () => {
        loadESIPFDesignations();
        generateESIPFReport(); // Auto-regenerate on filter change
    });

    salaryModeSelect?.addEventListener('change', () => {
        generateESIPFReport(); // Auto-regenerate on filter change
    });

    const typeSelect = document.getElementById('esi_pf_type');
    typeSelect?.addEventListener('change', () => {
        generateESIPFReport(); // Auto-regenerate on filter change
    });

    if (generateBtn) {
        generateBtn.addEventListener('click', generateESIPFReport);
    }

    if (reportForm) {
        const resetBtn = document.getElementById('esi_pf_reset_btn');
        if (resetBtn) {
            resetBtn.addEventListener('click', resetESIPFFilters);
        }
    }

    // Auto-generate report with default month/year on page load
    setTimeout(() => {
        generateESIPFReport();
    }, 500);
}

function loadESIPFBranches() {
    const branchSelect = document.getElementById('esi_pf_branch');
    if (!branchSelect) return;

    fetchMasterValues('branch').then(branches => {
        const savedValue = branchSelect.value;
        setSelectOptions(branchSelect, branches, 'All Branches', savedValue);
    }).catch(() => {
        // Keep default if fetch fails
    });
}

function loadESIPFDepartments() {
    const branchSelect = document.getElementById('esi_pf_branch');
    const departmentSelect = document.getElementById('esi_pf_department');
    if (!departmentSelect) return;

    const selectedBranch = branchSelect?.value || '';
    const savedValue = departmentSelect.value;

    if (!selectedBranch) {
        fetchMasterValues('department').then(departments => {
            setSelectOptions(departmentSelect, departments, 'All Departments', '');
        }).catch(() => {
            setSelectOptions(departmentSelect, [], 'All Departments', '');
        });
        return;
    }

    fetch('../ajax/getEmployees.php?action=getAll&active_only=1')
        .then(response => response.json())
        .then(data => {
            if (!data.success || !Array.isArray(data.data)) {
                setSelectOptions(departmentSelect, [], 'All Departments', '');
                return;
            }

            const branchDepartments = [...new Set(
                data.data
                    .filter(emp => emp.branch === selectedBranch)
                    .map(emp => (emp.department || '').trim())
                    .filter(Boolean)
            )].sort((a, b) => a.localeCompare(b));

            setSelectOptions(departmentSelect, branchDepartments, 'All Departments', '');
        })
        .catch(() => {
            setSelectOptions(departmentSelect, [], 'All Departments', '');
        });
}

function loadESIPFDesignations() {
    const branchSelect = document.getElementById('esi_pf_branch');
    const departmentSelect = document.getElementById('esi_pf_department');
    const designationSelect = document.getElementById('esi_pf_designation');
    if (!designationSelect) return;

    const selectedBranch = branchSelect?.value || '';
    const selectedDepartment = departmentSelect?.value || '';

    if (!selectedBranch && !selectedDepartment) {
        fetchMasterValues('designation').then(designations => {
            setSelectOptions(designationSelect, designations, 'All Designations', '');
        }).catch(() => {
            setSelectOptions(designationSelect, [], 'All Designations', '');
        });
        return;
    }

    fetch('../ajax/getEmployees.php?action=getAll')
        .then(response => response.json())
        .then(data => {
            if (!data.success || !Array.isArray(data.data)) {
                setSelectOptions(designationSelect, [], 'All Designations', '');
                return;
            }

            const designations = [...new Set(
                data.data
                    .filter(emp => 
                        (!selectedBranch || emp.branch === selectedBranch) &&
                        (!selectedDepartment || emp.department === selectedDepartment)
                    )
                    .map(emp => (emp.designation || '').trim())
                    .filter(Boolean)
            )].sort((a, b) => a.localeCompare(b));

            setSelectOptions(designationSelect, designations, 'All Designations', '');
        })
        .catch(() => {
            setSelectOptions(designationSelect, [], 'All Designations', '');
        });
}

function generateESIPFReport() {
    const month = document.getElementById('esi_pf_month')?.value || '';
    const year = document.getElementById('esi_pf_year')?.value || '';
    const branch = document.getElementById('esi_pf_branch')?.value || '';
    const department = document.getElementById('esi_pf_department')?.value || '';
    const designation = document.getElementById('esi_pf_designation')?.value || '';
    const salaryMode = document.getElementById('esi_pf_salary_mode')?.value || '';
    const type = document.getElementById('esi_pf_type')?.value || '';

    // Month and year are optional - report can work with just deduction data
    const params = new URLSearchParams({
        action: 'esiPfReport',
        month: month || '',
        year: year || '',
        branch: branch,
        department: department,
        designation: designation,
        salary_mode: salaryMode,
        type: type
    });

    fetch(`../ajax/generateReport.php?${params.toString()}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayESIPFReport(data.data, {
                    month,
                    year,
                    branch,
                    department,
                    designation,
                    salary_mode: salaryMode,
                    type
                });
            } else {
                alert(data.message || 'Failed to generate ESI/PF report');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error generating ESI/PF report');
        });
}

function displayESIPFReport(data, filters = {}) {
    const table = document.getElementById('reportTable');
    const thead = document.getElementById('reportTableHead');
    const tbody = document.getElementById('reportTableBody');
    const reportTitleHeader = document.getElementById('esiPfReportTitleHeader');
    const reportPeriod = document.getElementById('esiPfReportPeriod');

    if (reportTitleHeader) {
        reportTitleHeader.style.display = 'block';
    }

    const monthNames = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    const monthLabel = filters.month ? (monthNames[parseInt(filters.month)] || filters.month) : 'All Months';
    const yearLabel = filters.year || 'All Years';
    const branchLabel = filters.branch || 'All Branches';
    const departmentLabel = filters.department || 'All Departments';
    const designationLabel = filters.designation || 'All Designations';
    const salaryModeLabel = filters.salary_mode || 'All Modes';
    const typeFilter = filters.type || '';

    if (reportPeriod) {
        reportPeriod.textContent = `ESI/PF Report | Period: ${monthLabel} ${yearLabel} | Branch: ${branchLabel} | Department: ${departmentLabel} | Designation: ${designationLabel} | Pay Mode: ${salaryModeLabel}`;
    }

    // Build headers based on type filter
    let headerHTML = `
        <tr>
            <th data-sort-type="text">Code</th>
            <th data-sort-type="text">Name</th>
            <th data-sort-type="text">Branch</th>
            <th data-sort-type="text">Department</th>
            <th data-sort-type="text">Designation</th>
            <th data-sort-type="text">Pay Mode</th>
    `;

    if (typeFilter === 'pf') {
        headerHTML += `
            <th data-sort-type="text">PF Eligible</th>
            <th data-sort-type="text">UAN No</th>
            <th data-sort-type="number">PF Amount</th>
        </tr>`;
    } else if (typeFilter === 'esi') {
        headerHTML += `
            <th data-sort-type="text">ESI Eligible</th>
            <th data-sort-type="text">ESI No</th>
            <th data-sort-type="number">ESI Amount</th>
        </tr>`;
    } else {
        // Both (empty string or not specified)
        headerHTML += `
            <th data-sort-type="text">PF Eligible</th>
            <th data-sort-type="text">ESI Eligible</th>
            <th data-sort-type="text">UAN No</th>
            <th data-sort-type="text">ESI No</th>
            <th data-sort-type="number">PF Amount</th>
            <th data-sort-type="number">ESI Amount</th>
            <th data-sort-type="number">Total Deduction</th>
        </tr>`;
    }

    thead.innerHTML = headerHTML;

    const sortedData = [...data].sort(compareByEmployeeCodeAsc);

    tbody.innerHTML = '';
    let totalPF = 0, totalESI = 0, totalDeduction = 0;

    sortedData.forEach(item => {
        const pfAmount = parseFloat(item.pf_amount || 0);
        const esiAmount = parseFloat(item.esi_amount || 0);
        const totalAmount = pfAmount + esiAmount;

        totalPF += pfAmount;
        totalESI += esiAmount;
        totalDeduction += totalAmount;

        let rowHTML = `
            <tr>
                <td>${item.employee_code || '-'}</td>
                <td>${item.name || '-'}</td>
                <td>${item.branch || '-'}</td>
                <td>${item.department || '-'}</td>
                <td>${item.designation || '-'}</td>
                <td>${item.salary_receiving_mode || 'Bank'}</td>
        `;

        if (typeFilter === 'pf') {
            rowHTML += `
                <td>${item.pf_eligible === 'Y' ? 'Yes' : 'No'}</td>
                <td>${item.uan_no || '-'}</td>
                <td>${pfAmount.toFixed(2)}</td>
            </tr>`;
        } else if (typeFilter === 'esi') {
            rowHTML += `
                <td>${item.esi_eligible === 'Y' ? 'Yes' : 'No'}</td>
                <td>${item.esi_no || '-'}</td>
                <td>${esiAmount.toFixed(2)}</td>
            </tr>`;
        } else {
            // Both
            rowHTML += `
                <td>${item.pf_eligible === 'Y' ? 'Yes' : 'No'}</td>
                <td>${item.esi_eligible === 'Y' ? 'Yes' : 'No'}</td>
                <td>${item.uan_no || '-'}</td>
                <td>${item.esi_no || '-'}</td>
                <td>${pfAmount.toFixed(2)}</td>
                <td>${esiAmount.toFixed(2)}</td>
                <td>${totalAmount.toFixed(2)}</td>
            </tr>`;
        }

        tbody.innerHTML += rowHTML;
    });

    // Add totals row based on type filter
    let totalsHTML = `<tr class="report-total-row" style="font-weight: bold; background-color: #f0f0f0;">`;
    
    if (typeFilter === 'pf') {
        totalsHTML += `<td colspan="8">TOTAL</td><td>${totalPF.toFixed(2)}</td></tr>`;
    } else if (typeFilter === 'esi') {
        totalsHTML += `<td colspan="8">TOTAL</td><td>${totalESI.toFixed(2)}</td></tr>`;
    } else {
        // Both
        totalsHTML += `<td colspan="10">TOTAL</td><td>${totalPF.toFixed(2)}</td><td>${totalESI.toFixed(2)}</td><td>${totalDeduction.toFixed(2)}</td></tr>`;
    }

    tbody.innerHTML += totalsHTML;

    table.style.display = 'table';
    document.getElementById('printBtn').style.display = 'inline-block';
    document.getElementById('exportBtn').style.display = 'inline-block';
    enableReportTableSorting();
}

function resetESIPFFilters() {
    const monthSelect = document.getElementById('esi_pf_month');
    const yearSelect = document.getElementById('esi_pf_year');
    const branchSelect = document.getElementById('esi_pf_branch');
    const departmentSelect = document.getElementById('esi_pf_department');
    const designationSelect = document.getElementById('esi_pf_designation');
    const salaryModeSelect = document.getElementById('esi_pf_salary_mode');
    const typeSelect = document.getElementById('esi_pf_type');

    if (monthSelect) monthSelect.value = '';
    if (yearSelect) yearSelect.value = '';
    if (branchSelect) branchSelect.value = '';
    if (departmentSelect) departmentSelect.value = '';
    if (designationSelect) designationSelect.value = '';
    if (salaryModeSelect) salaryModeSelect.value = '';
    if (typeSelect) typeSelect.value = '';

    // Clear report display
    const table = document.getElementById('reportTable');
    const thead = document.getElementById('reportTableHead');
    const tbody = document.getElementById('reportTableBody');

    if (table) table.style.display = 'none';
    if (thead) thead.innerHTML = '';
    if (tbody) tbody.innerHTML = '';

    document.getElementById('printBtn').style.display = 'none';
    document.getElementById('exportBtn').style.display = 'none';
}
