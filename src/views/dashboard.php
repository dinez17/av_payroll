<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('dashboard.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Payroll System</title>
    <link rel="stylesheet" href="/css/style.css">
    <style>
        .dashboard-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 0.8rem;
            margin-bottom: 1rem;
        }

        .dashboard-summary .summary-card {
            padding: 0.9rem 1rem;
            border-radius: 10px;
        }

        .dashboard-summary .summary-card h4 {
            font-size: 0.85rem;
            margin-bottom: 0.35rem;
        }

        .dashboard-summary .summary-card p {
            font-size: 1.25rem;
            margin: 0;
        }

        #dashboardPayrollTable td,
        #dashboardPayrollTable th {
            padding: 0.5rem 0.6rem;
            font-size: 0.88rem;
        }

        .dashboard-analytics {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 0.9rem;
            margin-bottom: 1rem;
        }

        .dashboard-analytics .analytics-card {
            background: #fff;
            border: 1px solid #e6edf7;
            border-radius: 12px;
            padding: 0.9rem 1rem;
        }

        .analytics-head {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-bottom: 0.6rem;
        }

        .analytics-head h4 {
            margin: 0;
            font-size: 0.95rem;
        }

        .analytics-value {
            font-size: 1.2rem;
            font-weight: 700;
            color: #1d2a41;
        }

        .analytics-meta {
            font-size: 0.82rem;
            color: #5d6a7e;
            margin-bottom: 0.55rem;
        }

        .analytics-meta.positive { color: #127a3e; }
        .analytics-meta.negative { color: #b42318; }

        .line-chart {
            width: 100%;
            height: 130px;
            display: block;
        }

        .line-chart polyline {
            fill: none;
            stroke: #0b7ac9;
            stroke-width: 2.4;
        }

        .line-chart circle {
            fill: #0b7ac9;
        }

        .bar-list {
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
            margin-top: 0.35rem;
        }

        .bar-item {
            display: grid;
            grid-template-columns: 110px 1fr 68px;
            gap: 0.5rem;
            align-items: center;
            font-size: 0.82rem;
        }

        .bar-track {
            background: #eef3f9;
            border-radius: 999px;
            overflow: hidden;
            height: 11px;
        }

        .bar-fill {
            height: 11px;
            background: linear-gradient(90deg, #0b7ac9, #1ca4b8);
        }

        .gauge-wrap {
            position: relative;
            width: 150px;
            height: 150px;
            margin: 0.2rem auto 0.5rem;
        }

        .gauge-center {
            position: absolute;
            inset: 28px;
            border-radius: 50%;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            font-weight: 700;
            color: #1d2a41;
            box-shadow: inset 0 0 0 1px #e6edf7;
        }

        .gauge-ring {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: conic-gradient(#d7e2f0 0deg, #d7e2f0 360deg);
        }

        .gauge-caption {
            text-align: center;
            font-size: 0.82rem;
            color: #5d6a7e;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>Dashboard</h2>
            </section>

            <section class="filter-section" style="justify-content: flex-start;">
                <div class="form-group">
                    <label>Month</label>
                    <select id="dashboardMonth">
                        <option value="1">January</option>
                        <option value="2">February</option>
                        <option value="3">March</option>
                        <option value="4">April</option>
                        <option value="5">May</option>
                        <option value="6">June</option>
                        <option value="7">July</option>
                        <option value="8">August</option>
                        <option value="9">September</option>
                        <option value="10">October</option>
                        <option value="11">November</option>
                        <option value="12">December</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Year</label>
                    <select id="dashboardYear">
                        <option value="2023">2023</option>
                        <option value="2024">2024</option>
                        <option value="2025">2025</option>
                        <option value="2026">2026</option>
                    </select>
                </div>
                <div class="filter-buttons">
                    <button class="btn btn-primary" onclick="loadDashboardData()">Refresh</button>
                </div>
            </section>

            <section class="dashboard-summary">
                <div class="summary-card">
                    <h4>Total Employees</h4>
                    <p id="dashboard_total_employees">0</p>
                </div>
                <div class="summary-card">
                    <h4>Processed Payrolls</h4>
                    <p id="dashboard_processed_payrolls">0</p>
                </div>
                <div class="summary-card">
                    <h4>Total Net Salary</h4>
                    <p id="dashboard_total_net_salary">0.00</p>
                </div>
                <div class="summary-card">
                    <h4>Average Net Salary</h4>
                    <p id="dashboard_avg_net_salary">0.00</p>
                </div>
                <div class="summary-card">
                    <h4>Highest Net Salary</h4>
                    <p id="dashboard_highest_net_salary">0.00</p>
                </div>
                <div class="summary-card">
                    <h4>Draft Payrolls</h4>
                    <p id="dashboard_draft_payrolls">0</p>
                </div>
                <div class="summary-card">
                    <h4>WhatsApp Credits</h4>
                    <p id="dashboard_whatsapp_credits">--</p>
                </div>
            </section>

            <section class="dashboard-analytics">
                <div class="analytics-card">
                    <div class="analytics-head">
                        <h4>Payroll Trend (MoM)</h4>
                        <span id="dashboard_mom_value" class="analytics-value">0.00%</span>
                    </div>
                    <div id="dashboard_mom_meta" class="analytics-meta">No trend data available</div>
                    <svg id="dashboardTrendChart" class="line-chart" viewBox="0 0 100 100" preserveAspectRatio="none">
                        <polyline points=""></polyline>
                    </svg>
                </div>

                <div class="analytics-card">
                    <div class="analytics-head">
                        <h4>Absent Rate</h4>
                        <span id="dashboard_absent_rate_text" class="analytics-value">0.00%</span>
                    </div>
                    <div class="gauge-wrap">
                        <div id="dashboardAbsentGauge" class="gauge-ring"></div>
                        <div id="dashboard_absent_rate_center" class="gauge-center">0%</div>
                    </div>
                    <div id="dashboard_absent_meta" class="gauge-caption">0 absent records</div>
                </div>

                <div class="analytics-card">
                    <div class="analytics-head">
                        <h4>Cost by Department</h4>
                        <span id="dashboard_cost_total" class="analytics-value">0.00</span>
                    </div>
                    <div class="analytics-meta">Net payroll share for selected month</div>
                    <div id="dashboardCostBars" class="bar-list"></div>
                </div>
            </section>

            <section class="section">
                <h3 style="margin-bottom: 1rem;">Quick Actions</h3>
                <div class="form-actions" style="justify-content:flex-start; gap:0.75rem;">
                    <a class="btn btn-primary" href="/employees.php">Manage Employees</a>
                    <a class="btn btn-success" href="/payroll.php">Run Bulk Payroll</a>
                    <a class="btn btn-secondary" href="/reports.php">Open Reports</a>
                </div>
            </section>

            <section class="section">
                <h3 style="margin-bottom: 1rem;">Payroll Snapshot</h3>
                <div class="payroll-list">
                    <table class="table" id="dashboardPayrollTable">
                        <thead>
                            <tr>
                                <th>Employee Code</th>
                                <th>Name</th>
                                <th>Gross Salary</th>
                                <th>Total Deductions</th>
                                <th>Net Salary</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="dashboard_payroll_body">
                            <tr><td colspan="6">Select month/year and click Refresh.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <script src="/js/app.js"></script>
    <script>
        function formatAmount(value) {
            const amount = Number(value || 0);
            return amount.toFixed(2);
        }

        function renderTrendChart(series) {
            const chart = document.getElementById('dashboardTrendChart');
            const polyline = chart?.querySelector('polyline');
            if (!chart || !polyline || !Array.isArray(series) || series.length === 0) {
                return;
            }

            const values = series.map(item => Number(item.total_net || 0));
            const maxValue = Math.max(...values, 1);
            const minValue = Math.min(...values, 0);
            const spread = Math.max(maxValue - minValue, 1);

            const points = values.map((value, index) => {
                const x = series.length === 1 ? 50 : (index * (100 / (series.length - 1)));
                const normalized = (value - minValue) / spread;
                const y = 92 - (normalized * 80);
                return `${x.toFixed(2)},${y.toFixed(2)}`;
            }).join(' ');

            polyline.setAttribute('points', points);

            chart.querySelectorAll('circle').forEach(node => node.remove());
            points.split(' ').forEach(point => {
                const [cx, cy] = point.split(',');
                const dot = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
                dot.setAttribute('cx', cx);
                dot.setAttribute('cy', cy);
                dot.setAttribute('r', '1.8');
                chart.appendChild(dot);
            });
        }

        function renderAbsentGauge(ratePercent, absentCount, totalMarked) {
            const normalizedRate = Math.max(0, Math.min(100, Number(ratePercent || 0)));
            const gauge = document.getElementById('dashboardAbsentGauge');
            const center = document.getElementById('dashboard_absent_rate_center');
            const text = document.getElementById('dashboard_absent_rate_text');
            const meta = document.getElementById('dashboard_absent_meta');

            if (gauge) {
                const degrees = (normalizedRate / 100) * 360;
                gauge.style.background = `conic-gradient(#ef4444 ${degrees}deg, #d7e2f0 ${degrees}deg)`;
            }
            if (center) center.textContent = `${normalizedRate.toFixed(1)}%`;
            if (text) text.textContent = `${normalizedRate.toFixed(2)}%`;
            if (meta) meta.textContent = `${absentCount || 0} absent of ${totalMarked || 0} marked records`;
        }

        function renderCostBars(items, totalNet) {
            const container = document.getElementById('dashboardCostBars');
            const totalText = document.getElementById('dashboard_cost_total');

            if (totalText) {
                totalText.textContent = formatAmount(totalNet || 0);
            }

            if (!container) {
                return;
            }

            if (!Array.isArray(items) || items.length === 0) {
                container.innerHTML = '<div class="analytics-meta">No payroll cost data found.</div>';
                return;
            }

            const topItems = items.slice(0, 6);
            container.innerHTML = topItems.map(item => {
                const share = Math.max(0, Math.min(100, Number(item.share_percent || 0)));
                return `
                    <div class="bar-item">
                        <span title="${item.department}">${item.department}</span>
                        <div class="bar-track"><div class="bar-fill" style="width:${share.toFixed(2)}%"></div></div>
                        <strong>${share.toFixed(1)}%</strong>
                    </div>
                `;
            }).join('');
        }

        async function loadDashboardData() {
            const month = document.getElementById('dashboardMonth').value;
            const year = document.getElementById('dashboardYear').value;

            try {
                const [employeesRes, payrollRes, whatsappRes] = await Promise.all([
                    fetch('/ajax/getEmployees.php?action=getAll&active_only=1'),
                    fetch(`/ajax/processPayroll.php?action=getByMonth&month=${month}&year=${year}`),
                    fetch('/ajax/whatsapp.php?action=account')
                ]);

                const analyticsRes = await fetch(`/ajax/generateReport.php?action=dashboardAnalytics&month=${month}&year=${year}`);

                const employeesData = await employeesRes.json();
                const payrollData = await payrollRes.json();
                const whatsappData = await whatsappRes.json();
                const analyticsData = await analyticsRes.json();

                const employees = employeesData.success ? (employeesData.data || []) : [];
                const payrolls = payrollData.success ? (payrollData.data || []) : [];

                document.getElementById('dashboard_total_employees').textContent = employees.length;
                document.getElementById('dashboard_processed_payrolls').textContent = payrolls.length;

                const totalNet = payrolls.reduce((sum, item) => sum + Number(item.net_salary || 0), 0);
                document.getElementById('dashboard_total_net_salary').textContent = formatAmount(totalNet);

                const averageNet = payrolls.length > 0 ? (totalNet / payrolls.length) : 0;
                document.getElementById('dashboard_avg_net_salary').textContent = formatAmount(averageNet);

                const highestNet = payrolls.reduce((max, item) => Math.max(max, Number(item.net_salary || 0)), 0);
                document.getElementById('dashboard_highest_net_salary').textContent = formatAmount(highestNet);

                const draftCount = payrolls.filter(item => String(item.status || '').toLowerCase() === 'draft').length;
                document.getElementById('dashboard_draft_payrolls').textContent = draftCount;

                const whatsappCreditsEl = document.getElementById('dashboard_whatsapp_credits');
                if (whatsappCreditsEl) {
                    whatsappCreditsEl.textContent = whatsappData.success ? String(whatsappData.data?.credits ?? 0) : '--';
                    whatsappCreditsEl.title = whatsappData.success ? 'WhatsApp credit balance' : (whatsappData.message || 'Unable to load WhatsApp credits');
                }

                if (analyticsData.success && analyticsData.data) {
                    const trend = analyticsData.data.payroll_trend || {};
                    const trendSeries = Array.isArray(trend.series) ? trend.series : [];
                    const mom = Number(trend.mom_change_percent || 0);
                    const momValueEl = document.getElementById('dashboard_mom_value');
                    const momMetaEl = document.getElementById('dashboard_mom_meta');

                    if (momValueEl) {
                        momValueEl.textContent = `${mom >= 0 ? '+' : ''}${mom.toFixed(2)}%`;
                    }
                    if (momMetaEl) {
                        momMetaEl.textContent = `Current ${formatAmount(trend.current_total || 0)} vs Prev ${formatAmount(trend.previous_total || 0)}`;
                        momMetaEl.className = `analytics-meta ${mom >= 0 ? 'positive' : 'negative'}`;
                    }
                    renderTrendChart(trendSeries);

                    const absent = analyticsData.data.absent_rate || {};
                    renderAbsentGauge(absent.rate_percent || 0, absent.absent_count || 0, absent.total_marked || 0);

                    const cost = analyticsData.data.cost_by_department || {};
                    renderCostBars(cost.items || [], cost.total_net || 0);
                } else {
                    renderTrendChart([]);
                    renderAbsentGauge(0, 0, 0);
                    renderCostBars([], 0);
                }

                const tbody = document.getElementById('dashboard_payroll_body');
                if (payrolls.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6">No payroll records found for selected month/year.</td></tr>';
                    return;
                }

                tbody.innerHTML = payrolls.slice(0, 25).map(payroll => `
                    <tr>
                        <td>${payroll.employee_code || ''}</td>
                        <td>${payroll.name || ''}</td>
                        <td>${formatAmount(payroll.gross_salary)}</td>
                        <td>${formatAmount(payroll.total_deductions)}</td>
                        <td>${formatAmount(payroll.net_salary)}</td>
                        <td>${payroll.status || ''}</td>
                    </tr>
                `).join('');
            } catch (error) {
                console.error('Error loading dashboard data:', error);
            }
        }

        (function initializeDashboard() {
            const now = new Date();
            const monthEl = document.getElementById('dashboardMonth');
            const yearEl = document.getElementById('dashboardYear');
            monthEl.value = String(now.getMonth() + 1);
            if ([...yearEl.options].some(opt => opt.value === String(now.getFullYear()))) {
                yearEl.value = String(now.getFullYear());
            }
            loadDashboardData();
        })();
    </script>
</body>
</html>
