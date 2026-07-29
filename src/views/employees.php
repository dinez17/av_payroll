<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('employees.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Management - Payroll System</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="employees-page">
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>Employee Management</h2>
                <div class="employee-page-actions">
                    <a class="btn btn-success" href="/ajax/exportEmployees.php">Export Excel</a>
                    <a class="btn btn-secondary" href="/templates/employee_import_sample.csv" download>Download Sample</a>
                    <button class="btn btn-info" type="button" onclick="triggerEmployeeImport()">Bulk Import</button>
                    <button class="btn btn-primary" type="button" onclick="openAddEmployeeModal()">Add New Employee</button>
                    <button class="btn btn-danger" type="button" id="deleteSelectedEmployeesBtn" onclick="deleteSelectedEmployees()" disabled>Delete Selected</button>
                </div>
            </section>

            <input type="file" id="employee_import_file" accept=".csv" style="display:none;">

            <section class="filter-section">
                <div class="form-group">
                    <label>Branch</label>
                    <select id="employee_filter_branch" onchange="updateEmployeeDepartmentFilterOptions()">
                        <option value="">All Branches</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Department</label>
                    <select id="employee_filter_department" onchange="updateEmployeeDesignationFilterOptions()">
                        <option value="">All Departments</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Designation</label>
                    <select id="employee_filter_designation">
                        <option value="">All Designations</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Salary Mode</label>
                    <select id="employee_filter_salary_mode">
                        <option value="">All Modes</option>
                        <option value="Bank">Bank</option>
                        <option value="Cash">Cash</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Search Employee</label>
                    <input type="text" id="employee_search_input" placeholder="Search by code, name, mobile...">
                </div>
                <div class="filter-buttons">
                    <button class="btn btn-primary" type="button" onclick="applyEmployeeFilters()">Apply Filter</button>
                    <button class="btn btn-secondary" type="button" onclick="resetEmployeeFilters()">Reset</button>
                </div>
            </section>

            <!-- Employee List -->
            <section class="employee-list">
                <table id="employeeTable" class="table">
                    <thead>
                        <tr>
                            <th data-sortable="false">
                                <input type="checkbox" id="employee_select_all" onchange="toggleSelectAllEmployees(this.checked)">
                            </th>
                            <th data-sort-type="text">Code</th>
                            <th data-sort-type="text">Name</th>
                            <th data-sort-type="text">Gender</th>
                            <th data-sort-type="text">Mobile</th>
                            <th data-sort-type="date">DOB</th>
                            <th data-sort-type="date">DOJ</th>
                            <th data-sort-type="date">Left Date</th>
                            <th data-sort-type="date">Rejoin Date</th>
                            <th data-sort-type="text">Status</th>
                            <th data-sort-type="text">Department</th>
                            <th data-sort-type="text">Designation</th>
                            <th data-sort-type="text">Salary Mode</th>
                            <th data-sortable="false">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="employeeBody">
                    </tbody>
                </table>
            </section>
        </main>
    </div>

    <!-- Add/Edit Employee Modal -->
    <div id="employeeModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeEmployeeModal()">&times;</span>
            <h3 id="modalTitle">Add Employee</h3>

            <form id="employeeForm">
                <div class="form-row">
                    <div class="form-group">
                        <label>Branch</label>
                        <select id="branch" name="branch" required>
                            <option value="">Select Branch</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Employee Code</label>
                        <input type="text" id="employee_code" name="employee_code" required readonly>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label>Gender</label>
                        <select id="gender" name="gender" required>
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Mobile</label>
                        <input type="text" id="mobile" name="mobile" required>
                    </div>
                    <div class="form-group">
                        <label>Date of Birth</label>
                        <input type="date" id="dob" name="dob" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Date of Joining</label>
                        <input type="date" id="doj" name="doj" required>
                    </div>
                    <div class="form-group">
                        <label>Left Date</label>
                        <input type="date" id="left_date" name="left_date">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Rejoin Date</label>
                        <input type="date" id="rejoin_date" name="rejoin_date">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <input type="text" id="employee_status" name="status" value="Active" readonly>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Department</label>
                        <select id="department" name="department" required>
                            <option value="">Select Department</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Designation</label>
                        <select id="designation" name="designation" required>
                            <option value="">Select Designation</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Salary Receiving Mode</label>
                        <select id="salary_receiving_mode" name="salary_receiving_mode" required>
                            <option value="Bank">Bank</option>
                            <option value="Cash">Cash</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Aadhar No</label>
                        <input type="text" id="aadhar_no" name="aadhar_no">
                    </div>
                </div>

                <div class="form-group">
                    <label>Address</label>
                    <textarea id="address" name="address"></textarea>
                </div>

                <!-- Tabs for Additional Information -->
                <div class="tabs">
                    <button type="button" class="tab-btn active" onclick="openTab(event, 'benefits')">Benefits</button>
                    <button type="button" class="tab-btn" onclick="openTab(event, 'bank')">Bank Details</button>
                    <button type="button" class="tab-btn" onclick="openTab(event, 'salary')">Salary Structure</button>
                    <button type="button" class="tab-btn" onclick="openTab(event, 'deductions')">Salary Deductions</button>
                </div>

                <!-- Benefits Tab -->
                <div id="benefits" class="tab-content active">
                    <div class="form-row">
                        <div class="form-group">
                            <label>PF Eligible</label>
                            <select id="pf_eligible" name="pf_eligible">
                                <option value="N">No</option>
                                <option value="Y">Yes</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>UAN No</label>
                            <input type="text" id="uan_no" name="uan_no">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>ESI Eligible</label>
                            <select id="esi_eligible" name="esi_eligible">
                                <option value="N">No</option>
                                <option value="Y">Yes</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>ESI No</label>
                            <input type="text" id="esi_no" name="esi_no">
                        </div>
                    </div>
                </div>

                <!-- Bank Details Tab -->
                <div id="bank" class="tab-content">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Bank Name</label>
                            <input type="text" id="bank_name" name="bank_name">
                        </div>
                        <div class="form-group">
                            <label>Bank Branch</label>
                            <input type="text" id="bank_branch" name="bank_branch">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Account Number</label>
                            <input type="text" id="account_number" name="account_number">
                        </div>
                        <div class="form-group">
                            <label>Account Holder Name</label>
                            <input type="text" id="account_holder_name" name="account_holder_name">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>IFSC Code</label>
                        <input type="text" id="ifsc_code" name="ifsc_code">
                    </div>
                </div>

                <!-- Salary Structure Tab -->
                <div id="salary" class="tab-content">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Basic Salary</label>
                            <input type="number" id="basic" name="basic" step="0.01">
                        </div>
                        <div class="form-group">
                            <label>DA</label>
                            <input type="number" id="da" name="da" step="0.01">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>HRA</label>
                            <input type="number" id="hra" name="hra" step="0.01">
                        </div>
                        <div class="form-group">
                            <label>W.Allowance</label>
                            <input type="number" id="w_allowance" name="w_allowance" step="0.01">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Incentive</label>
                            <input type="number" id="incentive" name="incentive" step="0.01">
                        </div>
                        <div class="form-group">
                            <label>Bonus</label>
                            <input type="number" id="bonus" name="bonus" step="0.01">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Others</label>
                        <input type="number" id="others" name="others" step="0.01">
                    </div>
                </div>

                <div id="deductions" class="tab-content">
                    <div class="form-row">
                        <div class="form-group">
                            <label>PF</label>
                            <input type="number" id="deduction_pf" name="deduction_pf" step="0.01">
                        </div>
                        <div class="form-group">
                            <label>ESI</label>
                            <input type="number" id="deduction_esi" name="deduction_esi" step="0.01">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Advance</label>
                            <input type="number" id="deduction_advance" name="deduction_advance" step="0.01">
                        </div>
                        <div class="form-group">
                            <label>Others</label>
                            <input type="number" id="deduction_others" name="deduction_others" step="0.01">
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-success">Save</button>
                    <button type="button" class="btn btn-cancel" onclick="closeEmployeeModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script src="/js/app.js"></script>
</body>
</html>
