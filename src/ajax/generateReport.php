<?php

session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../controllers/ReportController.php';
require_once __DIR__ . '/../controllers/PayrollController.php';
require_once __DIR__ . '/../helpers/Auth.php';

$controller = new ReportController();
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'payrollReport':
            auth_require_ajax_page('payroll-report.php');
            $month = $_GET['month'] ?? null;
            $year = $_GET['year'] ?? null;
            $branch = trim((string)($_GET['branch'] ?? ''));
            $branch = auth_scoped_branch($branch);
            $department = trim((string)($_GET['department'] ?? ''));
            $salaryMode = trim((string)($_GET['salary_mode'] ?? ''));
            $autoProcess = isset($_GET['auto_process']) && (string)$_GET['auto_process'] === '1';
            if (!$month || !$year) {
                echo json_encode(['success' => false, 'message' => 'Month and year are required']);
            } else {
                $reportResult = $controller->generatePayrollReport($month, $year, $branch, $department, $salaryMode);
                $rows = $reportResult['data'] ?? [];

                $autoProcessed = false;
                $processingSummary = null;

                if ($autoProcess && empty($rows)) {
                    $payrollController = new PayrollController();
                    $processedBy = $_SESSION['user_name'] ?? 'System';
                    $bulkResult = $payrollController->processMonthlyPayroll((int)$month, (int)$year, $processedBy, $branch);

                    if (!empty($bulkResult['success'])) {
                        $autoProcessed = true;
                        $processingSummary = $bulkResult['data'] ?? null;
                        $reportResult = $controller->generatePayrollReport($month, $year, $branch, $department, $salaryMode);
                        $rows = $reportResult['data'] ?? [];
                    }
                }

                echo json_encode([
                    'success' => true,
                    'data' => $rows,
                    'auto_processed' => $autoProcessed,
                    'processing_summary' => $processingSummary
                ]);
            }
            break;

        case 'salaryStructureReport':
            auth_require_ajax_page('salary-report.php');
            $branch = trim((string)($_GET['branch'] ?? ''));
            $branch = auth_scoped_branch($branch);
            $department = trim((string)($_GET['department'] ?? ''));
            // month/year are accepted for report context/title on frontend.
            echo json_encode($controller->generateSalaryStructureReport($branch, $department));
            break;

        case 'employeeReport':
            auth_require_ajax_page('employee-report.php');
            $branch = trim((string)($_GET['branch'] ?? ''));
            $branch = auth_scoped_branch($branch);
            $department = trim((string)($_GET['department'] ?? ''));
            echo json_encode($controller->generateEmployeeReport($branch, $department));
            break;

        case 'payrollSummary':
            auth_require_ajax_page('payroll-report.php');
            $month = $_GET['month'] ?? null;
            $year = $_GET['year'] ?? null;
            $branch = auth_scoped_branch($_GET['branch'] ?? '');
            if (!$month || !$year) {
                echo json_encode(['success' => false, 'message' => 'Month and year are required']);
            } else {
                echo json_encode($controller->generateMonthlyPayrollSummary($month, $year, $branch));
            }
            break;

        case 'dashboardAnalytics':
            auth_require_ajax_page('dashboard.php');
            $month = $_GET['month'] ?? null;
            $year = $_GET['year'] ?? null;
            $branch = auth_scoped_branch($_GET['branch'] ?? '');
            if (!$month || !$year) {
                echo json_encode(['success' => false, 'message' => 'Month and year are required']);
            } else {
                echo json_encode($controller->getDashboardAnalytics($month, $year, $branch));
            }
            break;

        case 'esiPfReport':
            auth_require_ajax_page('esi-pf-report.php');
            $month = trim((string)($_GET['month'] ?? ''));
            $year = trim((string)($_GET['year'] ?? ''));
            $branch = trim((string)($_GET['branch'] ?? ''));
            $branch = auth_scoped_branch($branch);
            $department = trim((string)($_GET['department'] ?? ''));
            $designation = trim((string)($_GET['designation'] ?? ''));
            $salaryMode = trim((string)($_GET['salary_mode'] ?? ''));
            $type = trim((string)($_GET['type'] ?? ''));
            echo json_encode($controller->generateESIPFReport($month, $year, $branch, $department, $designation, $salaryMode, $type));
            break;

        case 'loanReport':
            auth_require_ajax_page('loan-report.php');
            $branch = trim((string)($_GET['branch'] ?? ''));
            $branch = auth_scoped_branch($branch);
            $department = trim((string)($_GET['department'] ?? ''));
            $salaryMode = trim((string)($_GET['salary_mode'] ?? ''));
            $status = trim((string)($_GET['status'] ?? ''));
            $month = trim((string)($_GET['month'] ?? ''));
            $year = trim((string)($_GET['year'] ?? ''));
            echo json_encode($controller->generateLoanReport($branch, $department, $salaryMode, $status, $month, $year));
            break;

        case 'bankSalaryReport':
            auth_require_ajax_page('bank-salary-report.php');
            $month = $_GET['month'] ?? null;
            $year = $_GET['year'] ?? null;
            $branch = trim((string)($_GET['branch'] ?? ''));
            $branch = auth_scoped_branch($branch);
            $department = trim((string)($_GET['department'] ?? ''));
            $designation = trim((string)($_GET['designation'] ?? ''));
            $salaryMode = trim((string)($_GET['salary_mode'] ?? ''));
            if (!$month || !$year) {
                echo json_encode(['success' => false, 'message' => 'Month and year are required']);
            } else {
                echo json_encode($controller->generateBankSalaryReport($month, $year, $branch, $department, $designation, $salaryMode));
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

?>
