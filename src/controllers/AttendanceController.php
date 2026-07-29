<?php

require_once __DIR__ . '/../models/Attendance.php';
require_once __DIR__ . '/../config/database.php';

class AttendanceController {
    private $attendance;

    public function __construct() {
        $database = new Database();
        $db = $database->connect();
        $this->attendance = new Attendance($db);
    }

    public function getBranches() {
        return [
            'success' => true,
            'data' => $this->attendance->getBranches()
        ];
    }

    public function getDepartmentsByBranch($branch) {
        $branch = trim((string)$branch);
        if ($branch === '') {
            $branch = 'ALL';
        }

        return [
            'success' => true,
            'data' => $this->attendance->getDepartmentsByBranch($branch)
        ];
    }

    public function getAttendanceByDate($attendanceDate, $branch, $department) {
        if (empty($attendanceDate) || empty($branch)) {
            return ['success' => false, 'message' => 'Date and branch are required'];
        }

        $department = !empty($department) ? $department : 'ALL';

        $records = $this->attendance->getAttendanceByDate($attendanceDate, $branch, $department);
        $summary = $this->attendance->getDailySummary($attendanceDate, $branch, $department);

        return [
            'success' => true,
            'data' => [
                'records' => $records,
                'summary' => $summary
            ]
        ];
    }

    public function saveBulkAttendance($attendanceDate, $records) {
        if (empty($attendanceDate) || !is_array($records) || count($records) === 0) {
            return ['success' => false, 'message' => 'Date and attendance records are required'];
        }

        $this->attendance->saveBulkAttendance($attendanceDate, $records);

        return [
            'success' => true,
            'message' => 'Attendance updated successfully'
        ];
    }

    public function getDailyAbsenteesReport($attendanceDate, $branch, $department) {
        if (empty($attendanceDate)) {
            return ['success' => false, 'message' => 'Date is required'];
        }

        $timestamp = strtotime((string)$attendanceDate);
        if ($timestamp === false) {
            return ['success' => false, 'message' => 'Invalid date'];
        }

        $branch = trim((string)$branch);
        $department = trim((string)$department);
        $branch = $branch !== '' ? $branch : 'ALL';
        $department = $department !== '' ? $department : 'ALL';

        $rows = $this->attendance->getDailyAbsentees(date('Y-m-d', $timestamp), $branch, $department);

        return [
            'success' => true,
            'data' => [
                'date' => date('Y-m-d', $timestamp),
                'branch' => $branch,
                'department' => $department,
                'total_absentees' => count($rows),
                'records' => $rows
            ]
        ];
    }

    public function getMonthlyReport($year, $month, $branch, $department) {
        if (empty($year) || empty($month)) {
            return ['success' => false, 'message' => 'Year and month are required'];
        }

        if (!is_numeric($month) || $month < 1 || $month > 12) {
            return ['success' => false, 'message' => 'Invalid month'];
        }

        if (!is_numeric($year) || $year < 2000 || $year > 2100) {
            return ['success' => false, 'message' => 'Invalid year'];
        }

        $branch = trim((string)$branch);
        $department = trim((string)$department);

        $branch = $branch !== '' ? $branch : 'ALL';
        $department = $department !== '' ? $department : 'ALL';

        $reportData = $this->attendance->getMonthlyAttendanceReport($year, $month, $branch, $department);
        $summary = $this->attendance->getMonthlyAttendanceSummary($year, $month, $branch, $department);

        return [
            'success' => true,
            'data' => [
                'report' => $reportData,
                'summary' => $summary
            ]
        ];
    }
}

?>
