<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/WhatsAppSettings.php';
require_once __DIR__ . '/AttendanceController.php';

class WhatsAppController {
    private $settingsModel;
    private $attendanceController;

    public function __construct() {
        $database = new Database();
        $db = $database->connect();
        $this->settingsModel = new WhatsAppSettings($db);
        $this->attendanceController = new AttendanceController();
    }

    public function getSettings() {
        $settings = $this->settingsModel->getSettings();
        return ['success' => true, 'data' => $settings];
    }

    public function updateSettings($data) {
        $apiUrl = trim((string)($data['api_url'] ?? ''));
        $appToken = trim((string)($data['app_token'] ?? ''));
        $authToken = trim((string)($data['authorization_token'] ?? ''));

        if ($apiUrl === '' || $appToken === '' || $authToken === '') {
            return ['success' => false, 'message' => 'API URL, app token, and authorization token are required'];
        }

        if (!filter_var($apiUrl, FILTER_VALIDATE_URL)) {
            return ['success' => false, 'message' => 'Invalid API URL'];
        }

        $updated = $this->settingsModel->updateSettings([
            'enabled' => $data['enabled'] ?? 'Y',
            'api_url' => $apiUrl,
            'app_token' => $appToken,
            'authorization_token' => $authToken,
            'device_id' => max(1, (int)($data['device_id'] ?? 9)),
            'delay_between_messages' => max(0, (int)($data['delay_between_messages'] ?? 2)),
            'campaign_name' => trim((string)($data['campaign_name'] ?? 'Attendance Report')),
            'default_phone' => trim((string)($data['default_phone'] ?? ''))
        ]);

        return $updated
            ? ['success' => true, 'message' => 'WhatsApp settings saved successfully', 'data' => $this->settingsModel->getSettings()]
            : ['success' => false, 'message' => 'Failed to save WhatsApp settings'];
    }

    public function getBranches() {
        return $this->attendanceController->getBranches();
    }

    public function getAccountDetails() {
        $settings = $this->settingsModel->getSettings();
        if (!$settings) {
            return ['success' => false, 'message' => 'WhatsApp settings not found'];
        }

        if (!function_exists('curl_init')) {
            return ['success' => false, 'message' => 'PHP cURL extension is not enabled'];
        }

        $accountUrl = $this->buildAccountUrl($settings['api_url'] ?? '');
        if ($accountUrl === '') {
            return ['success' => false, 'message' => 'Invalid WhatsApp API URL'];
        }

        $ch = curl_init($accountUrl);
        curl_setopt($ch, CURLOPT_HTTPGET, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . ($settings['authorization_token'] ?? '')
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($error !== '') {
            return ['success' => false, 'message' => 'Curl error: ' . $error];
        }

        $data = json_decode((string)$response, true);
        if (!is_array($data)) {
            return ['success' => false, 'message' => 'Invalid WhatsApp account response'];
        }

        if ($httpCode < 200 || $httpCode >= 300 || empty($data['success'])) {
            return [
                'success' => false,
                'message' => 'WhatsApp account API returned HTTP ' . $httpCode,
                'data' => $data
            ];
        }

        return [
            'success' => true,
            'data' => [
                'credits' => (int)($data['credits'] ?? 0),
                'username' => $data['username'] ?? '',
                'email' => $data['email'] ?? '',
                'isActive' => !empty($data['isActive']),
                'raw' => $data
            ]
        ];
    }

    public function sendAttendanceReport($year, $month, $branch, $department, $phone = '') {
        $settings = $this->settingsModel->getSettings();
        if (!$settings || ($settings['enabled'] ?? 'N') !== 'Y') {
            return ['success' => false, 'message' => 'WhatsApp sending is disabled'];
        }

        $recipients = $this->normalizePhones($phone !== '' ? $phone : ($settings['default_phone'] ?? ''));
        if (empty($recipients)) {
            return ['success' => false, 'message' => 'Recipient phone number is required'];
        }

        $reportResult = $this->attendanceController->getMonthlyReport($year, $month, $branch, $department);
        if (empty($reportResult['success'])) {
            return $reportResult;
        }

        $message = $this->buildAttendanceMessage($reportResult['data'] ?? [], $year, $month, $branch, $department);
        return $this->sendTextMessage($settings, $recipients, $message);
    }

    public function sendDailyAttendanceReport($date, $branch, $department, $phone = '') {
        $settings = $this->settingsModel->getSettings();
        if (!$settings || ($settings['enabled'] ?? 'N') !== 'Y') {
            return ['success' => false, 'message' => 'WhatsApp sending is disabled'];
        }

        $recipients = $this->normalizePhones($phone !== '' ? $phone : ($settings['default_phone'] ?? ''));
        if (empty($recipients)) {
            return ['success' => false, 'message' => 'Recipient phone number is required'];
        }

        $timestamp = strtotime((string)$date);
        if ($timestamp === false) {
            return ['success' => false, 'message' => 'Invalid attendance date'];
        }

        $reportResult = $this->attendanceController->getAttendanceByDate(date('Y-m-d', $timestamp), $branch, $department);
        if (empty($reportResult['success'])) {
            return $reportResult;
        }

        $message = $this->buildDailyAttendanceMessage($reportResult['data'] ?? [], date('Y-m-d', $timestamp), $branch, $department);
        return $this->sendTextMessage($settings, $recipients, $message);
    }

    public function sendDailyAttendanceAllBranches($date, $branches, $department = 'ALL', $phone = '') {
        $settings = $this->settingsModel->getSettings();
        if (!$settings || ($settings['enabled'] ?? 'N') !== 'Y') {
            return ['success' => false, 'message' => 'WhatsApp sending is disabled'];
        }

        $recipients = $this->normalizePhones($phone !== '' ? $phone : ($settings['default_phone'] ?? ''));
        if (empty($recipients)) {
            return ['success' => false, 'message' => 'Recipient phone number is required'];
        }

        $timestamp = strtotime((string)$date);
        if ($timestamp === false) {
            return ['success' => false, 'message' => 'Invalid attendance date'];
        }

        $branches = array_values(array_filter(array_unique(array_map('trim', (array)$branches))));
        if (empty($branches)) {
            return ['success' => false, 'message' => 'No branches found'];
        }

        $reports = [];
        foreach ($branches as $branch) {
            $reportResult = $this->attendanceController->getAttendanceByDate(date('Y-m-d', $timestamp), $branch, $department);
            if (!empty($reportResult['success'])) {
                $reports[] = [
                    'branch' => $branch,
                    'data' => $reportResult['data'] ?? []
                ];
            }
        }

        $message = $this->buildAllBranchesDailyAttendanceMessage($reports, date('Y-m-d', $timestamp), $department);
        return $this->sendTextMessage($settings, $recipients, $message);
    }

    private function buildAttendanceMessage($data, $year, $month, $branch, $department) {
        $report = $data['report'] ?? [];
        $summary = $data['summary'] ?? [];
        $employees = $report['employees'] ?? [];
        $attendance = $report['attendance'] ?? [];
        $daysInMonth = (int)($report['daysInMonth'] ?? 0);
        $monthName = date('F', strtotime(sprintf('%04d-%02d-01', (int)$year, (int)$month)));
        $branchLabel = trim((string)$branch) !== '' && strtoupper((string)$branch) !== 'ALL' ? $branch : 'All Branches';
        $departmentLabel = trim((string)$department) !== '' && strtoupper((string)$department) !== 'ALL' ? $department : 'All Departments';

        $lines = [
            "Attendance Report - {$monthName} {$year}",
            "Branch: {$branchLabel}",
            "Department: {$departmentLabel}",
            "Employees: " . (int)($summary['total_employees'] ?? count($employees)),
            "Present: " . (int)($summary['present_count'] ?? 0) .
                " | Absent: " . (int)($summary['absent_count'] ?? 0) .
                " | Half: " . (int)($summary['half_day_count'] ?? 0) .
                " | Leave: " . (int)($summary['leave_count'] ?? 0),
            "",
            "Employee Summary:"
        ];

        foreach ($employees as $employee) {
            $employeeId = $employee['id'] ?? null;
            $workingDays = 0;
            $halfDays = 0;
            $absentDays = 0;
            $leaveDays = 0;

            for ($day = 1; $day <= $daysInMonth; $day++) {
                $date = sprintf('%04d-%02d-%02d', (int)$year, (int)$month, $day);
                $status = $attendance[$employeeId][$date] ?? 'Absent';
                if ($status === 'Present') {
                    $workingDays += 1;
                } elseif ($status === 'Half Day') {
                    $workingDays += 0.5;
                    $halfDays++;
                } elseif ($status === 'Leave') {
                    $leaveDays++;
                } else {
                    $absentDays++;
                }
            }

            $code = trim((string)($employee['employee_code'] ?? ''));
            $name = trim((string)($employee['name'] ?? ''));
            $empBranch = trim((string)($employee['branch'] ?? ''));
            $prefix = strtoupper((string)$branch) === 'ALL' ? "{$empBranch} - " : '';
            $lines[] = "{$prefix}{$code} {$name}: WD {$workingDays}, H {$halfDays}, A {$absentDays}, L {$leaveDays}";
        }

        if (empty($employees)) {
            $lines[] = 'No employees found for selected filters.';
        }

        return implode("\n", $lines);
    }

    private function buildDailyAttendanceMessage($data, $date, $branch, $department) {
        $records = $data['records'] ?? [];
        $summary = $data['summary'] ?? [];
        $branchLabel = trim((string)$branch) !== '' && strtoupper((string)$branch) !== 'ALL' ? $branch : 'All Branches';
        $departmentLabel = trim((string)$department) !== '' && strtoupper((string)$department) !== 'ALL' ? $department : 'All Departments';
        $dateLabel = date('d-M-Y', strtotime((string)$date));
        $total = (int)($summary['total'] ?? count($records));
        $present = (int)($summary['present_count'] ?? 0);
        $absent = (int)($summary['absent_count'] ?? 0);
        $halfDay = (int)($summary['half_day_count'] ?? 0);
        $leave = (int)($summary['leave_count'] ?? 0);
        $separator = "━━━━━━━━━━━━━━";
        $departmentGroups = [];

        foreach ($records as $record) {
            $name = trim((string)($record['name'] ?? ''));
            $dept = trim((string)($record['department'] ?? ''));
            $dept = $dept !== '' ? $dept : 'Unassigned Department';
            $status = trim((string)($record['status'] ?? ''));
            $status = $status !== '' ? $status : 'Absent';
            $remarks = trim((string)($record['remarks'] ?? ''));

            if (!isset($departmentGroups[$dept])) {
                $departmentGroups[$dept] = [
                    'total' => 0,
                    'present' => 0,
                    'absent' => 0,
                    'half_day' => 0,
                    'leave' => 0,
                    'absent_names' => [],
                    'leave_names' => [],
                    'half_day_names' => []
                ];
            }

            $departmentGroups[$dept]['total']++;
            if ($status === 'Present') {
                $departmentGroups[$dept]['present']++;
            } elseif ($status === 'Half Day') {
                $departmentGroups[$dept]['half_day']++;
                $departmentGroups[$dept]['half_day_names'][] = $remarks !== '' ? "{$name} – {$remarks}" : $name;
            } elseif ($status === 'Leave') {
                $departmentGroups[$dept]['leave']++;
                $departmentGroups[$dept]['leave_names'][] = $remarks !== '' ? "{$name} – {$remarks}" : $name;
            } else {
                $departmentGroups[$dept]['absent']++;
                $departmentGroups[$dept]['absent_names'][] = $name . ' – ' . ($remarks !== '' ? $remarks : 'Uninformed');
            }
        }

        $lines = [
            "📋 *Daily Attendance Report*",
            "",
            "📅 *Date:* {$dateLabel}",
            "🏢 *Branch:* {$branchLabel}",
            "👥 *Department:* {$departmentLabel}",
            "",
            $separator,
            "",
            "📊 *Summary*",
            "• Total Employees: *{$total}*",
            "• Present: *{$present}*",
            "• Absent: *{$absent}*",
            "• Half Day: *{$halfDay}*",
            "• Leave: *{$leave}*"
        ];

        if (empty($records)) {
            $lines[] = "";
            $lines[] = $separator;
            $lines[] = "";
            $lines[] = "No employees found for selected filters.";
            return implode("\n", $lines);
        }

        foreach ($departmentGroups as $deptName => $dept) {
            $lines[] = "";
            $lines[] = $separator;
            $lines[] = "";
            $lines[] = "💼 *{$deptName}* — {$dept['total']} Nos";
            $lines[] = "• Present: {$dept['present']}";
            $lines[] = "• Absent: {$dept['absent']}";
            if ($dept['half_day'] > 0) {
                $lines[] = "• Half Day: {$dept['half_day']}";
            }
            if ($dept['leave'] > 0) {
                $lines[] = "• Leave: {$dept['leave']}";
            }

            if (!empty($dept['absent_names'])) {
                $lines[] = "• Name(s) & Reason:";
                $lines[] = "";
                foreach ($dept['absent_names'] as $item) {
                    $lines[] = "* {$item}";
                }
            }

            if (!empty($dept['leave_names'])) {
                $lines[] = "";
                $lines[] = "• On Leave:";
                $lines[] = "";
                foreach ($dept['leave_names'] as $item) {
                    $lines[] = "* {$item}";
                }
            }

            if (!empty($dept['half_day_names'])) {
                $lines[] = "";
                $lines[] = "• Half Day:";
                $lines[] = "";
                foreach ($dept['half_day_names'] as $item) {
                    $lines[] = "* {$item}";
                }
            }
        }

        return implode("\n", $lines);
    }

    private function buildAllBranchesDailyAttendanceMessage($reports, $date, $department) {
        $dateLabel = date('d-M-Y', strtotime((string)$date));
        $departmentLabel = trim((string)$department) !== '' && strtoupper((string)$department) !== 'ALL' ? $department : 'All Departments';
        $separator = "━━━━━━━━━━━━━━";
        $grand = [
            'total' => 0,
            'present' => 0,
            'absent' => 0,
            'half_day' => 0,
            'leave' => 0
        ];
        $branchSections = [];

        foreach ((array)$reports as $report) {
            $branch = $report['branch'] ?? '';
            $summary = $report['data']['summary'] ?? [];
            $records = $report['data']['records'] ?? [];
            $total = (int)($summary['total'] ?? 0);
            $present = (int)($summary['present_count'] ?? 0);
            $absent = (int)($summary['absent_count'] ?? 0);
            $halfDay = (int)($summary['half_day_count'] ?? 0);
            $leave = (int)($summary['leave_count'] ?? 0);

            $grand['total'] += $total;
            $grand['present'] += $present;
            $grand['absent'] += $absent;
            $grand['half_day'] += $halfDay;
            $grand['leave'] += $leave;

            $departmentGroups = [];
            foreach ($records as $record) {
                $name = trim((string)($record['name'] ?? ''));
                $dept = trim((string)($record['department'] ?? ''));
                $dept = $dept !== '' ? $dept : 'Unassigned Department';
                $status = trim((string)($record['status'] ?? ''));
                $status = $status !== '' ? $status : 'Absent';
                $remarks = trim((string)($record['remarks'] ?? ''));

                if (!isset($departmentGroups[$dept])) {
                    $departmentGroups[$dept] = [
                        'total' => 0,
                        'present' => 0,
                        'absent' => 0,
                        'half_day' => 0,
                        'leave' => 0,
                        'absent_names' => [],
                        'leave_names' => [],
                        'half_day_names' => []
                    ];
                }

                $departmentGroups[$dept]['total']++;
                if ($status === 'Present') {
                    $departmentGroups[$dept]['present']++;
                } elseif ($status === 'Half Day') {
                    $departmentGroups[$dept]['half_day']++;
                    $departmentGroups[$dept]['half_day_names'][] = $remarks !== '' ? "{$name} – {$remarks}" : $name;
                } elseif ($status === 'Leave') {
                    $departmentGroups[$dept]['leave']++;
                    $departmentGroups[$dept]['leave_names'][] = $remarks !== '' ? "{$name} – {$remarks}" : $name;
                } else {
                    $departmentGroups[$dept]['absent']++;
                    $departmentGroups[$dept]['absent_names'][] = $name . ' – ' . ($remarks !== '' ? $remarks : 'Uninformed');
                }
            }

            $section = [
                $separator,
                "",
                "🏢 *{$branch}*",
                "• Total Employees: *{$total}*",
                "• Present: *{$present}*",
                "• Absent: *{$absent}*",
                "• Half Day: *{$halfDay}*",
                "• Leave: *{$leave}*"
            ];

            foreach ($departmentGroups as $deptName => $dept) {
                $section[] = "";
                $section[] = "💼 *{$deptName}* — {$dept['total']} Nos";
                $section[] = "• Present: {$dept['present']}";
                $section[] = "• Absent: {$dept['absent']}";
                if ($dept['half_day'] > 0) {
                    $section[] = "• Half Day: {$dept['half_day']}";
                }
                if ($dept['leave'] > 0) {
                    $section[] = "• Leave: {$dept['leave']}";
                }

                if (!empty($dept['absent_names'])) {
                    $section[] = "• Name(s) & Reason:";
                    $section[] = "";
                    foreach ($dept['absent_names'] as $item) {
                        $section[] = "* {$item}";
                    }
                }

                if (!empty($dept['leave_names'])) {
                    $section[] = "";
                    $section[] = "• On Leave:";
                    $section[] = "";
                    foreach ($dept['leave_names'] as $item) {
                        $section[] = "* {$item}";
                    }
                }

                if (!empty($dept['half_day_names'])) {
                    $section[] = "";
                    $section[] = "• Half Day:";
                    $section[] = "";
                    foreach ($dept['half_day_names'] as $item) {
                        $section[] = "* {$item}";
                    }
                }
            }

            $branchSections = array_merge($branchSections, $section, [""]);
        }

        $lines = [
            "📋 *Daily Attendance Report*",
            "",
            "📅 *Date:* {$dateLabel}",
            "🏢 *Branch:* All Branches",
            "👥 *Department:* {$departmentLabel}",
            "",
            $separator,
            "",
            "📊 *Consolidated Summary*",
            "• Total Employees: *{$grand['total']}*",
            "• Present: *{$grand['present']}*",
            "• Absent: *{$grand['absent']}*",
            "• Half Day: *{$grand['half_day']}*",
            "• Leave: *{$grand['leave']}*"
        ];

        if (empty($branchSections)) {
            $lines[] = "";
            $lines[] = $separator;
            $lines[] = "";
            $lines[] = "No attendance data found.";
        } else {
            $lines = array_merge($lines, $branchSections);
        }

        return trim(implode("\n", $lines));
    }

    private function sendTextMessage($settings, $phones, $message) {
        if (!function_exists('curl_init')) {
            return ['success' => false, 'message' => 'PHP cURL extension is not enabled'];
        }

        $recipients = array_map(function ($phone) {
            return '+' . $phone;
        }, (array)$phones);

        $payload = json_encode([
            'message' => $message,
            'recipients' => $recipients,
            'deviceId' => (int)($settings['device_id'] ?? 9),
            'delayBetweenMessages' => (int)($settings['delay_between_messages'] ?? 2),
            'campaignName' => $settings['campaign_name'] ?? 'Attendance Report'
        ]);

        $ch = curl_init($settings['api_url']);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . ($settings['authorization_token'] ?? '')
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($error !== '') {
            return ['success' => false, 'message' => 'Curl error: ' . $error];
        }

        return [
            'success' => $httpCode >= 200 && $httpCode < 300,
            'message' => $httpCode >= 200 && $httpCode < 300 ? 'Attendance report sent successfully' : 'WhatsApp API returned HTTP ' . $httpCode,
            'data' => [
                'http_code' => $httpCode,
                'response' => $response,
                'recipients' => $recipients
            ]
        ];
    }

    private function buildAccountUrl($apiUrl) {
        $apiUrl = trim((string)$apiUrl);
        if ($apiUrl === '') {
            return '';
        }

        if (preg_match('#/send/text/?$#', $apiUrl)) {
            return preg_replace('#/send/text/?$#', '/account', $apiUrl);
        }

        return rtrim($apiUrl, '/') . '/account';
    }

    private function normalizePhones($phones) {
        $parts = preg_split('/[,\n;]+/', (string)$phones);
        $normalized = [];

        foreach ($parts as $phone) {
            $phone = preg_replace('/\D+/', '', (string)$phone);
            $phone = ltrim($phone, '0');
            if ($phone !== '') {
                $normalized[] = $phone;
            }
        }

        return array_values(array_unique($normalized));
    }
}

?>
