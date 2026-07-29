<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('statutory-settings.php');

$currentMonth = (int)date('n');
$currentYear = (int)date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statutory Settings - Payroll System</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>Statutory Settings (PF / ESI)</h2>
            </section>

            <section class="filter-section">
                <div class="form-group">
                    <label>Month</label>
                    <select id="statutory_month">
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
                    <select id="statutory_year">
                        <?php for ($year = $currentYear - 2; $year <= $currentYear + 2; $year++): ?>
                            <option value="<?php echo $year; ?>" <?php echo $year === $currentYear ? 'selected' : ''; ?>><?php echo $year; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="filter-buttons">
                    <button class="btn btn-secondary" type="button" onclick="loadStatutoryRule()">Load Period Rule</button>
                </div>
            </section>

            <section class="section">
                <h4>Employee Deduction Rules</h4>
                <form id="statutoryForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label>PF Enabled</label>
                            <select id="pf_enabled" required>
                                <option value="Y">Yes</option>
                                <option value="N">No</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>PF Employee %</label>
                            <input type="number" id="pf_employee_percent" min="0" max="100" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label>PF Wage Limit</label>
                            <input type="number" id="pf_wage_limit" min="0" step="0.01" required>
                        </div>
                    </div>

                    <div class="subsection-header">PF Calculation Components</div>
                    <div class="checkbox-group" data-component-group="pf">
                        <label class="checkbox-label">
                            <input type="checkbox" name="pf_component_config" value="basic">
                            Basic
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="pf_component_config" value="da">
                            DA
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="pf_component_config" value="hra">
                            HRA
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="pf_component_config" value="w_allowance">
                            Washing Allowance
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="pf_component_config" value="incentive">
                            Incentive
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="pf_component_config" value="bonus">
                            Bonus
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="pf_component_config" value="others">
                            Other
                        </label>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>ESI Enabled</label>
                            <select id="esi_enabled" required>
                                <option value="Y">Yes</option>
                                <option value="N">No</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>ESI Employee %</label>
                            <input type="number" id="esi_employee_percent" min="0" max="100" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label>ESI Wage Limit</label>
                            <input type="number" id="esi_wage_limit" min="0" step="0.01" required>
                        </div>
                    </div>

                    <div class="subsection-header">ESI Calculation Components</div>
                    <div class="checkbox-group" data-component-group="esi">
                        <label class="checkbox-label">
                            <input type="checkbox" name="esi_component_config" value="basic">
                            Basic
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="esi_component_config" value="da">
                            DA
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="esi_component_config" value="hra">
                            HRA
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="esi_component_config" value="w_allowance">
                            Washing Allowance
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="esi_component_config" value="incentive">
                            Incentive
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="esi_component_config" value="bonus">
                            Bonus
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="esi_component_config" value="others">
                            Other
                        </label>
                    </div>

                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit">Save Rule</button>
                    </div>
                </form>
            </section>
        </main>
    </div>

    <script src="/js/app.js"></script>
    <script>
        function getStatutoryPeriodParams() {
            const month = document.getElementById('statutory_month')?.value || '';
            const year = document.getElementById('statutory_year')?.value || '';
            return { month, year };
        }

        function getSelectedComponents(inputName) {
            return Array.from(document.querySelectorAll(`input[name="${inputName}"]:checked`))
                .map(input => input.value);
        }

        function setSelectedComponents(inputName, selectedComponents, fallbackComponents) {
            const selected = Array.isArray(selectedComponents) && selectedComponents.length > 0
                ? selectedComponents
                : fallbackComponents;
            const selectedSet = new Set(selected);

            document.querySelectorAll(`input[name="${inputName}"]`).forEach(input => {
                input.checked = selectedSet.has(input.value);
            });
        }

        function loadStatutoryRule() {
            const period = getStatutoryPeriodParams();
            fetch(`../ajax/statutoryRules.php?action=get&month=${encodeURIComponent(period.month)}&year=${encodeURIComponent(period.year)}`)
                .then(response => response.json())
                .then(result => {
                    if (!result.success) {
                        alert(result.message || 'Failed to load statutory rule');
                        return;
                    }

                    const rule = result.data || {};
                    document.getElementById('pf_enabled').value = rule.pf_enabled || 'Y';
                    document.getElementById('pf_employee_percent').value = rule.pf_employee_percent ?? 12;
                    document.getElementById('pf_wage_limit').value = rule.pf_wage_limit ?? 15000;
                    setSelectedComponents('pf_component_config', rule.pf_component_config, ['basic', 'w_allowance', 'incentive']);
                    document.getElementById('esi_enabled').value = rule.esi_enabled || 'Y';
                    document.getElementById('esi_employee_percent').value = rule.esi_employee_percent ?? 0.75;
                    document.getElementById('esi_wage_limit').value = rule.esi_wage_limit ?? 21000;
                    setSelectedComponents('esi_component_config', rule.esi_component_config, ['basic', 'hra', 'da']);
                })
                .catch(error => {
                    console.error('Error loading statutory rule:', error);
                    alert('Failed to load statutory rule');
                });
        }

        function saveStatutoryRule(event) {
            event.preventDefault();

            const period = getStatutoryPeriodParams();
            const payload = {
                pf_enabled: document.getElementById('pf_enabled')?.value || 'Y',
                pf_employee_percent: parseFloat(document.getElementById('pf_employee_percent')?.value || '0'),
                pf_wage_limit: parseFloat(document.getElementById('pf_wage_limit')?.value || '0'),
                pf_component_config: getSelectedComponents('pf_component_config'),
                esi_enabled: document.getElementById('esi_enabled')?.value || 'Y',
                esi_employee_percent: parseFloat(document.getElementById('esi_employee_percent')?.value || '0'),
                esi_wage_limit: parseFloat(document.getElementById('esi_wage_limit')?.value || '0'),
                esi_component_config: getSelectedComponents('esi_component_config')
            };

            fetch(`../ajax/statutoryRules.php?action=upsert&month=${encodeURIComponent(period.month)}&year=${encodeURIComponent(period.year)}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(payload)
            })
                .then(response => response.json())
                .then(result => {
                    if (!result.success) {
                        alert(result.message || 'Failed to save statutory rule');
                        return;
                    }

                    alert(result.message || 'Statutory rule saved successfully');
                    loadStatutoryRule();
                })
                .catch(error => {
                    console.error('Error saving statutory rule:', error);
                    alert('Failed to save statutory rule');
                });
        }

        window.addEventListener('load', function () {
            const form = document.getElementById('statutoryForm');
            if (form) {
                form.addEventListener('submit', saveStatutoryRule);
            }
            loadStatutoryRule();
        });
    </script>
</body>
</html>
