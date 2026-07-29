<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('audit-logs.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Logs - Payroll System</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>Audit Logs</h2>
            </section>

            <section class="filter-section">
                <div class="form-group">
                    <label>Module</label>
                    <select id="audit_module">
                        <option value="">All Modules</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Action</label>
                    <select id="audit_action">
                        <option value="">All Actions</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>User</label>
                    <select id="audit_user_id">
                        <option value="">All Users</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>From Date</label>
                    <input type="date" id="audit_date_from">
                </div>
                <div class="form-group">
                    <label>To Date</label>
                    <input type="date" id="audit_date_to">
                </div>
                <div class="form-group">
                    <label>Search</label>
                    <input type="text" id="audit_search" placeholder="module/action/entity/description">
                </div>
                <div class="filter-buttons">
                    <button class="btn btn-primary" type="button" onclick="loadAuditLogs()">Apply</button>
                    <button class="btn btn-secondary" type="button" onclick="resetAuditFilters()">Reset</button>
                    <button class="btn btn-success" type="button" onclick="exportAuditCsv()">Export CSV</button>
                </div>
                <div class="form-group" style="min-width: 120px;">
                    <label>Page Size</label>
                    <select id="audit_page_size" onchange="changeAuditPageSize()">
                        <option value="25" selected>25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
            </section>

            <section class="employee-list">
                <table class="table" id="auditTable">
                    <thead>
                        <tr>
                            <th>Date Time</th>
                            <th>User</th>
                            <th>Module</th>
                            <th>Action</th>
                            <th>Entity</th>
                            <th>Description</th>
                            <th>IP</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody id="auditBody"></tbody>
                </table>
            </section>

            <section class="report-actions" style="justify-content: space-between; align-items: center;">
                <div id="auditPaginationInfo">Page 1 of 1</div>
                <div style="display:flex; gap:8px;">
                    <button class="btn btn-secondary" type="button" id="auditPrevBtn" onclick="goToAuditPage(-1)">Previous</button>
                    <button class="btn btn-secondary" type="button" id="auditNextBtn" onclick="goToAuditPage(1)">Next</button>
                </div>
            </section>
        </main>
    </div>

    <div id="auditDetailsModal" class="modal">
        <div class="modal-content" style="max-width: 960px;">
            <span class="close" onclick="closeAuditDetailsModal()">&times;</span>
            <h3>Audit Log Details</h3>

            <div class="section" style="margin-bottom: 1rem;">
                <h4 style="margin-bottom: 0.5rem;">Summary</h4>
                <div id="auditDetailsSummary" style="font-size: 0.9rem;"></div>
            </div>

            <div class="form-row">
                <div class="section" style="margin-bottom: 0;">
                    <h4 style="margin-bottom: 0.5rem;">Old Values</h4>
                    <pre id="auditOldValues" style="white-space: pre-wrap; word-break: break-word; background:#fff; border:1px solid #ddd; border-radius:6px; padding:10px; font-size:0.82rem; max-height: 280px; overflow:auto;">-</pre>
                </div>
                <div class="section" style="margin-bottom: 0;">
                    <h4 style="margin-bottom: 0.5rem;">New Values</h4>
                    <pre id="auditNewValues" style="white-space: pre-wrap; word-break: break-word; background:#fff; border:1px solid #ddd; border-radius:6px; padding:10px; font-size:0.82rem; max-height: 280px; overflow:auto;">-</pre>
                </div>
            </div>

            <div class="section" style="margin-top: 1rem;">
                <h4 style="margin-bottom: 0.5rem;">Metadata</h4>
                <pre id="auditMetadata" style="white-space: pre-wrap; word-break: break-word; background:#fff; border:1px solid #ddd; border-radius:6px; padding:10px; font-size:0.82rem; max-height: 280px; overflow:auto;">-</pre>
            </div>
        </div>
    </div>

    <script src="/js/app.js"></script>
    <script>
        let auditCurrentPage = 1;
        let auditTotalPages = 1;
        let auditCurrentRows = [];

        function formatJsonBlock(value) {
            if (value === null || value === undefined || value === '') {
                return 'Not captured for this log entry';
            }

            if (typeof value === 'object') {
                return JSON.stringify(value, null, 2);
            }

            const text = String(value).trim();
            if (!text) return '-';

            try {
                return JSON.stringify(JSON.parse(text), null, 2);
            } catch (error) {
                return text;
            }
        }

        function openAuditDetails(index) {
            const log = auditCurrentRows[index];
            if (!log) return;

            const summary = document.getElementById('auditDetailsSummary');
            const oldValues = document.getElementById('auditOldValues');
            const newValues = document.getElementById('auditNewValues');
            const metadata = document.getElementById('auditMetadata');
            const modal = document.getElementById('auditDetailsModal');

            if (summary) {
                summary.innerHTML = `
                    <div><strong>Date:</strong> ${log.created_at || ''}</div>
                    <div><strong>User:</strong> ${log.user_name || ''}${log.user_role ? ' (' + log.user_role + ')' : ''}</div>
                    <div><strong>Module:</strong> ${log.module || ''}</div>
                    <div><strong>Action:</strong> ${log.action || ''}</div>
                    <div><strong>Entity:</strong> ${log.entity_type || ''}${log.entity_id ? ' #' + log.entity_id : ''}</div>
                    <div><strong>Description:</strong> ${log.description || ''}</div>
                `;
            }

            if (oldValues) oldValues.textContent = formatJsonBlock(log.old_values);
            if (newValues) newValues.textContent = formatJsonBlock(log.new_values);
            if (metadata) metadata.textContent = formatJsonBlock(log.metadata);

            if (modal) modal.style.display = 'block';
        }

        function closeAuditDetailsModal() {
            const modal = document.getElementById('auditDetailsModal');
            if (modal) {
                modal.style.display = 'none';
            }
        }

        function getAuditQuery() {
            const params = new URLSearchParams();
            const module = document.getElementById('audit_module')?.value || '';
            const action = document.getElementById('audit_action')?.value || '';
            const userId = document.getElementById('audit_user_id')?.value || '';
            const dateFrom = document.getElementById('audit_date_from')?.value || '';
            const dateTo = document.getElementById('audit_date_to')?.value || '';
            const search = document.getElementById('audit_search')?.value?.trim() || '';

            if (module) params.set('module', module);
            if (action) params.set('audit_action', action);
            if (userId) params.set('user_id', userId);
            if (dateFrom) params.set('date_from', dateFrom);
            if (dateTo) params.set('date_to', dateTo);
            if (search) params.set('search', search);

            return params;
        }

        function loadAuditFilterOptions() {
            fetch('../ajax/auditLogs.php?action=filterOptions')
                .then(response => response.json())
                .then(result => {
                    if (!result.success) {
                        return;
                    }

                    const data = result.data || {};

                    const moduleSelect = document.getElementById('audit_module');
                    const actionSelect = document.getElementById('audit_action');
                    const userSelect = document.getElementById('audit_user_id');

                    if (moduleSelect) {
                        moduleSelect.innerHTML = '<option value="">All Modules</option>';
                        (data.modules || []).forEach(module => {
                            const option = document.createElement('option');
                            option.value = module;
                            option.textContent = module;
                            moduleSelect.appendChild(option);
                        });
                    }

                    if (actionSelect) {
                        actionSelect.innerHTML = '<option value="">All Actions</option>';
                        (data.actions || []).forEach(action => {
                            const option = document.createElement('option');
                            option.value = action;
                            option.textContent = action;
                            actionSelect.appendChild(option);
                        });
                    }

                    if (userSelect) {
                        userSelect.innerHTML = '<option value="">All Users</option>';
                        (data.users || []).forEach(user => {
                            const option = document.createElement('option');
                            option.value = user.user_id;
                            option.textContent = user.user_name || ('User #' + user.user_id);
                            userSelect.appendChild(option);
                        });
                    }
                })
                .catch(error => {
                    console.error('Error loading filter options:', error);
                });
        }

        function loadAuditLogs(page = 1) {
            auditCurrentPage = Math.max(1, parseInt(page, 10) || 1);
            const query = getAuditQuery();
            query.set('action', 'list');
            query.set('page', String(auditCurrentPage));

            const pageSize = document.getElementById('audit_page_size')?.value || '25';
            query.set('page_size', String(pageSize));

            fetch('../ajax/auditLogs.php?' + query.toString())
                .then(response => response.json())
                .then(result => {
                    const tbody = document.getElementById('auditBody');
                    const info = document.getElementById('auditPaginationInfo');
                    const prevBtn = document.getElementById('auditPrevBtn');
                    const nextBtn = document.getElementById('auditNextBtn');
                    if (!tbody) return;

                    if (!result.success) {
                        tbody.innerHTML = '<tr><td colspan="8">Failed to load logs</td></tr>';
                        return;
                    }

                    const pagination = result.pagination || {};
                    auditTotalPages = Math.max(1, parseInt(pagination.total_pages || 1, 10));
                    auditCurrentPage = Math.max(1, parseInt(pagination.page || 1, 10));
                    const total = parseInt(pagination.total || 0, 10);

                    if (info) {
                        info.textContent = `Page ${auditCurrentPage} of ${auditTotalPages} • Total ${total} logs`;
                    }
                    if (prevBtn) {
                        prevBtn.disabled = auditCurrentPage <= 1;
                    }
                    if (nextBtn) {
                        nextBtn.disabled = auditCurrentPage >= auditTotalPages;
                    }

                    const rows = result.data || [];
                    auditCurrentRows = rows;
                    if (!rows.length) {
                        tbody.innerHTML = '<tr><td colspan="8">No audit logs found</td></tr>';
                        return;
                    }

                    tbody.innerHTML = '';
                    rows.forEach((log, index) => {
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                            <td>${log.created_at || ''}</td>
                            <td>${log.user_name || ''}${log.user_role ? ' (' + log.user_role + ')' : ''}</td>
                            <td>${log.module || ''}</td>
                            <td>${log.action || ''}</td>
                            <td>${log.entity_type || ''}${log.entity_id ? ' #' + log.entity_id : ''}</td>
                            <td>${log.description || ''}</td>
                            <td>${log.ip_address || ''}</td>
                            <td><button class="btn btn-sm btn-info" type="button" onclick="openAuditDetails(${index})">View</button></td>
                        `;
                        tbody.appendChild(tr);
                    });
                })
                .catch(error => {
                    console.error('Error loading logs:', error);
                });
        }

        function goToAuditPage(direction) {
            const nextPage = auditCurrentPage + direction;
            if (nextPage < 1 || nextPage > auditTotalPages) {
                return;
            }
            loadAuditLogs(nextPage);
        }

        function changeAuditPageSize() {
            loadAuditLogs(1);
        }

        function exportAuditCsv() {
            const query = getAuditQuery();
            query.set('action', 'export');
            window.location.href = '../ajax/auditLogs.php?' + query.toString();
        }

        function resetAuditFilters() {
            const fields = ['audit_module', 'audit_action', 'audit_user_id', 'audit_date_from', 'audit_date_to', 'audit_search'];
            fields.forEach(fieldId => {
                const element = document.getElementById(fieldId);
                if (!element) return;
                element.value = '';
            });
            const pageSizeSelect = document.getElementById('audit_page_size');
            if (pageSizeSelect) {
                pageSizeSelect.value = '25';
            }
            loadAuditLogs(1);
        }

        window.addEventListener('load', function () {
            loadAuditFilterOptions();
            loadAuditLogs();
        });
    </script>
</body>
</html>
