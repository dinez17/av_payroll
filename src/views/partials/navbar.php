<?php
require_once __DIR__ . '/../../helpers/Auth.php';

$canShow = function ($page) {
    return auth_can_access_page($page);
};

$renderDropdown = function ($title, array $links) use ($canShow) {
    $visibleLinks = array_filter($links, function ($label, $page) use ($canShow) {
        return $canShow($page);
    }, ARRAY_FILTER_USE_BOTH);

    if (empty($visibleLinks)) {
        return;
    }
    ?>
    <li class="navbar-dropdown" onclick="toggleDropdown(event)">
        <a href="#" class="dropdown-toggle"><?php echo htmlspecialchars($title); ?></a>
        <div class="dropdown-menu">
            <div class="dropdown-section">
                <div class="dropdown-section-title"><?php echo htmlspecialchars($title); ?></div>
                <?php foreach ($visibleLinks as $page => $label): ?>
                    <a href="/<?php echo htmlspecialchars($page); ?>"><?php echo htmlspecialchars($label); ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </li>
    <?php
};
?>
<nav class="navbar">
    <div class="navbar-header">
        <h1>Payroll System</h1>
        <button class="navbar-toggle" type="button" aria-label="Toggle menu" aria-expanded="false" onclick="toggleMobileMenu(event)">
            <span></span>
            <span></span>
            <span></span>
        </button>
    </div>
    <ul class="navbar-menu">
        <?php if ($canShow('dashboard.php')): ?><li><a href="/dashboard.php">Dashboard</a></li><?php endif; ?>

        <?php
        $renderDropdown('Operations', [
            'employees.php' => 'Employees',
            'attendance.php' => 'Attendance',
            'payroll.php' => 'Payroll Processing',
            'variable-pay-update.php' => 'Variable Pay',
            'loan-management.php' => 'Loan Management'
        ]);

        $reportLinks = [
            'attendance-report.php' => 'Attendance Report',
            'day-wise-absentees-report.php' => 'Absentees Report',
            'payroll-report.php' => 'Payroll Report',
            'employee-report.php' => 'Employee Report',
            'salary-report.php' => 'Salary Structure Report',
            'esi-pf-report.php' => 'ESI/PF Report',
            'loan-report.php' => 'Loan Report',
            'bank-salary-report.php' => 'Bank Salary Report'
        ];
        $renderDropdown('Reports', $reportLinks);

        $masterLinks = [
            'company-profile.php' => 'Company Profile',
            'statutory-settings.php' => 'Statutory Settings',
            'whatsapp-settings.php' => 'WhatsApp Settings',
            'branch-master.php' => 'Branch Master',
            'department-master.php' => 'Department Master',
            'designation-master.php' => 'Designation Master'
        ];
        $renderDropdown('Masters', $masterLinks);

        $adminLinks = [
            'users.php' => 'Users',
            'role-master.php' => 'Role Master',
            'audit-logs.php' => 'Audit Logs',
            'database-backup.php' => 'Database Backup & Restore'
        ];
        $renderDropdown('Admin', $adminLinks);
        ?>

        <?php if (isset($_SESSION['user_name'])): ?>
        <li style="margin-left: auto; border-left: 1px solid rgba(255,255,255,0.2); padding-left: 20px; display: flex; align-items: center; gap: 12px;">
            <a href="/profile.php" class="welcome-profile-link" style="color: white; font-size: 14px; text-decoration: none; padding: 0;">
                Welcome, <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong>
            </a>
            <button type="button" aria-label="Logout" title="Logout" onclick="logoutUser(event)" style="background: transparent; border: 1px solid rgba(255,255,255,0.35); color: white; width: 30px; height: 30px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M10 3H6C4.9 3 4 3.9 4 5V19C4 20.1 4.9 21 6 21H10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M14 8L20 12L14 16" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M20 12H9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        </li>
        <?php endif; ?>
    </ul>
</nav>
