<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('employee-details.php');

$employeeId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Details - Payroll System</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>Employee Details</h2>
                <a href="/employees.php" class="btn btn-secondary">Back to Employees</a>
            </section>

            <section class="section" id="employeeDetailsSection">
                <div id="employeeDetailsLoading">Loading employee details...</div>
                <div id="employeeDetailsError" style="display:none;"></div>
                <div id="employeeDetailsForm" style="display:none;">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Employee Code</label>
                            <input type="text" id="d_employee_code" readonly>
                        </div>
                        <div class="form-group">
                            <label>Name</label>
                            <input type="text" id="d_name" readonly>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Gender</label>
                            <input type="text" id="d_gender" readonly>
                        </div>
                        <div class="form-group">
                            <label>Mobile</label>
                            <input type="text" id="d_mobile" readonly>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Date of Birth</label>
                            <input type="text" id="d_dob" readonly>
                        </div>
                        <div class="form-group">
                            <label>Date of Joining</label>
                            <input type="text" id="d_doj" readonly>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Left Date</label>
                            <input type="text" id="d_left_date" readonly>
                        </div>
                        <div class="form-group">
                            <label>Rejoin Date</label>
                            <input type="text" id="d_rejoin_date" readonly>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Status</label>
                            <input type="text" id="d_status" readonly>
                        </div>
                        <div class="form-group">
                            <label>Branch</label>
                            <input type="text" id="d_branch" readonly>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Department</label>
                            <input type="text" id="d_department" readonly>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Designation</label>
                            <input type="text" id="d_designation" readonly>
                        </div>
                        <div class="form-group">
                            <label>Salary Receiving Mode</label>
                            <input type="text" id="d_salary_receiving_mode" readonly>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Aadhar No</label>
                            <input type="text" id="d_aadhar_no" readonly>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Address</label>
                        <textarea id="d_address" readonly></textarea>
                    </div>

                    <div class="tabs">
                        <button type="button" class="tab-btn active" onclick="openViewTab(event, 'view_benefits')">Benefits</button>
                        <button type="button" class="tab-btn" onclick="openViewTab(event, 'view_bank')">Bank Details</button>
                        <button type="button" class="tab-btn" onclick="openViewTab(event, 'view_salary')">Salary Structure</button>
                        <button type="button" class="tab-btn" onclick="openViewTab(event, 'view_deductions')">Salary Deductions</button>
                    </div>

                    <div id="view_benefits" class="tab-content active">
                        <div class="form-row">
                            <div class="form-group">
                                <label>PF Eligible</label>
                                <input type="text" id="d_pf_eligible" readonly>
                            </div>
                            <div class="form-group">
                                <label>UAN No</label>
                                <input type="text" id="d_uan_no" readonly>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>ESI Eligible</label>
                                <input type="text" id="d_esi_eligible" readonly>
                            </div>
                            <div class="form-group">
                                <label>ESI No</label>
                                <input type="text" id="d_esi_no" readonly>
                            </div>
                        </div>
                    </div>

                    <div id="view_bank" class="tab-content">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Bank Name</label>
                                <input type="text" id="d_bank_name" readonly>
                            </div>
                            <div class="form-group">
                                <label>Bank Branch</label>
                                <input type="text" id="d_bank_branch" readonly>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Account Number</label>
                                <input type="text" id="d_account_number" readonly>
                            </div>
                            <div class="form-group">
                                <label>Account Holder Name</label>
                                <input type="text" id="d_account_holder_name" readonly>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>IFSC Code</label>
                            <input type="text" id="d_ifsc_code" readonly>
                        </div>
                    </div>

                    <div id="view_salary" class="tab-content">
                        <div class="form-row">
                            <div class="form-group"><label>Basic</label><input type="text" id="d_basic" readonly></div>
                            <div class="form-group"><label>DA</label><input type="text" id="d_da" readonly></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>HRA</label><input type="text" id="d_hra" readonly></div>
                            <div class="form-group"><label>W.Allowance</label><input type="text" id="d_w_allowance" readonly></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>Incentive</label><input type="text" id="d_incentive" readonly></div>
                            <div class="form-group"><label>Bonus</label><input type="text" id="d_bonus" readonly></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>Others</label><input type="text" id="d_others" readonly></div>
                            <div class="form-group"><label>Gross Salary</label><input type="text" id="d_gross_salary" readonly class="highlight"></div>
                        </div>
                    </div>

                    <div id="view_deductions" class="tab-content">
                        <div class="form-row">
                            <div class="form-group"><label>PF Deduction</label><input type="text" id="d_pf_deduction" readonly></div>
                            <div class="form-group"><label>ESI Deduction</label><input type="text" id="d_esi_deduction" readonly></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>Advance</label><input type="text" id="d_advance" readonly></div>
                            <div class="form-group"><label>Other Deductions</label><input type="text" id="d_other_deductions" readonly></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>Total Deductions</label><input type="text" id="d_total_deductions" readonly class="highlight"></div>
                            <div class="form-group"><label>Estimated Net Salary</label><input type="text" id="d_net_salary" readonly class="highlight"></div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <script src="/js/app.js"></script>
    <script>
        (function () {
            const employeeId = <?php echo $employeeId; ?>;
            const loading = document.getElementById('employeeDetailsLoading');
            const errorBox = document.getElementById('employeeDetailsError');
            const form = document.getElementById('employeeDetailsForm');

            function showError(message) {
                loading.style.display = 'none';
                form.style.display = 'none';
                errorBox.style.display = 'block';
                errorBox.textContent = message;
            }

            function setValue(id, value) {
                const element = document.getElementById(id);
                if (element) {
                    element.value = value || 'N/A';
                }
            }

            function toMoney(value) {
                const number = parseFloat(value);
                if (Number.isNaN(number)) {
                    return '0.00';
                }
                return number.toFixed(2);
            }

            if (!employeeId) {
                showError('Invalid employee ID.');
                return;
            }

            fetch('/ajax/getEmployees.php?action=getById&id=' + employeeId)
                .then(response => response.json())
                .then(data => {
                    if (!data.success || !data.data) {
                        showError(data.message || 'Employee not found.');
                        return;
                    }

                    const emp = data.data;
                    setValue('d_employee_code', emp.employee_code);
                    setValue('d_name', emp.name);
                    setValue('d_gender', emp.gender);
                    setValue('d_mobile', emp.mobile);
                    setValue('d_dob', emp.dob);
                    setValue('d_doj', emp.doj);
                    setValue('d_left_date', emp.left_date);
                    setValue('d_rejoin_date', emp.rejoin_date);
                    setValue('d_status', emp.status || 'Active');
                    setValue('d_branch', emp.branch);
                    setValue('d_department', emp.department);
                    setValue('d_designation', emp.designation);
                    setValue('d_salary_receiving_mode', emp.salary_receiving_mode || 'Bank');
                    setValue('d_address', emp.address);
                    setValue('d_aadhar_no', emp.aadhar_no);
                    setValue('d_pf_eligible', emp.pf_eligible || 'N');
                    setValue('d_uan_no', emp.uan_no);
                    setValue('d_esi_eligible', emp.esi_eligible || 'N');
                    setValue('d_esi_no', emp.esi_no);
                    setValue('d_bank_name', emp.bank_name);
                    setValue('d_bank_branch', emp.bank_branch);
                    setValue('d_account_number', emp.account_number);
                    setValue('d_account_holder_name', emp.account_holder_name);
                    setValue('d_ifsc_code', emp.ifsc_code);

                    const basic = parseFloat(emp.basic) || 0;
                    const da = parseFloat(emp.da) || 0;
                    const hra = parseFloat(emp.hra) || 0;
                    const wAllowance = parseFloat(emp.w_allowance) || 0;
                    const incentive = parseFloat(emp.incentive) || 0;
                    const bonus = parseFloat(emp.bonus) || 0;
                    const others = parseFloat(emp.others) || 0;
                    const grossSalary = basic + da + hra + wAllowance + incentive + bonus + others;

                    const pfDeduction = parseFloat(emp.pf_deduction) || 0;
                    const esiDeduction = parseFloat(emp.esi_deduction) || 0;
                    const advance = parseFloat(emp.advance) || 0;
                    const otherDeductions = parseFloat(emp.other_deductions) || 0;
                    const totalDeductions = pfDeduction + esiDeduction + advance + otherDeductions;
                    const netSalary = grossSalary - totalDeductions;

                    setValue('d_basic', toMoney(basic));
                    setValue('d_da', toMoney(da));
                    setValue('d_hra', toMoney(hra));
                    setValue('d_w_allowance', toMoney(wAllowance));
                    setValue('d_incentive', toMoney(incentive));
                    setValue('d_bonus', toMoney(bonus));
                    setValue('d_others', toMoney(others));
                    setValue('d_gross_salary', toMoney(grossSalary));

                    setValue('d_pf_deduction', toMoney(pfDeduction));
                    setValue('d_esi_deduction', toMoney(esiDeduction));
                    setValue('d_advance', toMoney(advance));
                    setValue('d_other_deductions', toMoney(otherDeductions));
                    setValue('d_total_deductions', toMoney(totalDeductions));
                    setValue('d_net_salary', toMoney(netSalary));

                    loading.style.display = 'none';
                    errorBox.style.display = 'none';
                    form.style.display = 'block';
                })
                .catch(() => showError('Unable to load employee details.'));
        })();

        function openViewTab(evt, tabName) {
            const tabcontents = document.getElementsByClassName('tab-content');
            for (let i = 0; i < tabcontents.length; i++) {
                tabcontents[i].classList.remove('active');
            }

            const tabs = document.getElementsByClassName('tab-btn');
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove('active');
            }

            const tabElement = document.getElementById(tabName);
            if (tabElement) {
                tabElement.classList.add('active');
            }

            evt.currentTarget.classList.add('active');
        }
    </script>
</body>
</html>
