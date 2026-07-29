<?php

class Attendance {
    private $db;

    public function __construct($database) {
        $this->db = $database;
    }

    public function getBranches() {
        $query = "SELECT DISTINCT branch FROM employees WHERE status = 'Active' ORDER BY branch";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getDepartmentsByBranch($branch) {
        $branch = trim((string)$branch);
        if ($branch === '' || strtoupper($branch) === 'ALL') {
            $query = "SELECT DISTINCT department FROM employees WHERE status = 'Active' AND department IS NOT NULL AND department <> '' ORDER BY department";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        }

        $query = "SELECT DISTINCT department FROM employees WHERE status = 'Active' AND branch = ? AND department IS NOT NULL AND department <> '' ORDER BY department";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$branch]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getEmployeesByBranchDepartment($branch, $department) {
        $query = "SELECT id, employee_code, name, branch, department, designation
                  FROM employees
                  WHERE status = 'Active' AND branch = ? AND department = ?
                  ORDER BY name";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$branch, $department]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAttendanceByDate($attendanceDate, $branch, $department) {
                $activeCondition = $this->activeOnDateCondition($attendanceDate);
                if ($department === 'ALL' || $department === '' || $department === null) {
                        $query = "SELECT
                                                e.id AS employee_id,
                                                e.employee_code,
                                                e.name,
                                                e.branch,
                                                e.department,
                                                e.designation,
                                                ar.status,
                                                ar.in_time,
                                                ar.out_time,
                                                ar.remarks
                                            FROM employees e
                                            LEFT JOIN attendance_records ar
                                                ON ar.employee_id = e.id AND ar.attendance_date = ?
                                            WHERE {$activeCondition} AND e.branch = ?
                                            ORDER BY e.name";

                        $stmt = $this->db->prepare($query);
                        $stmt->execute([$attendanceDate, $branch]);
                        return $stmt->fetchAll(PDO::FETCH_ASSOC);
                }

                $query = "SELECT
                                        e.id AS employee_id,
                                        e.employee_code,
                                        e.name,
                                        e.branch,
                                        e.department,
                                        e.designation,
                                        ar.status,
                                        ar.in_time,
                                        ar.out_time,
                                        ar.remarks
                                    FROM employees e
                                    LEFT JOIN attendance_records ar
                                        ON ar.employee_id = e.id AND ar.attendance_date = ?
                                    WHERE {$activeCondition} AND e.branch = ? AND e.department = ?
                                    ORDER BY e.name";

                $stmt = $this->db->prepare($query);
                $stmt->execute([$attendanceDate, $branch, $department]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveBulkAttendance($attendanceDate, $records) {
        $query = "INSERT INTO attendance_records (
                    employee_id,
                    attendance_date,
                    status,
                    in_time,
                    out_time,
                    remarks
                  ) VALUES (?, ?, ?, ?, ?, ?)
                  ON DUPLICATE KEY UPDATE
                    status = VALUES(status),
                    in_time = VALUES(in_time),
                    out_time = VALUES(out_time),
                    remarks = VALUES(remarks)";

        $stmt = $this->db->prepare($query);
        $this->db->beginTransaction();

        try {
            foreach ($records as $record) {
                $stmt->execute([
                    $record['employee_id'],
                    $attendanceDate,
                    $record['status'] ?? 'Present',
                    !empty($record['in_time']) ? $record['in_time'] : null,
                    !empty($record['out_time']) ? $record['out_time'] : null,
                    !empty($record['remarks']) ? $record['remarks'] : null
                ]);
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getDailySummary($attendanceDate, $branch, $department) {
                $activeCondition = $this->activeOnDateCondition($attendanceDate);
                if ($department === 'ALL' || $department === '' || $department === null) {
                        $query = "SELECT
                                                COUNT(*) AS total,
                                                SUM(CASE WHEN ar.status = 'Present' THEN 1 ELSE 0 END) AS present_count,
                                                SUM(CASE WHEN COALESCE(ar.status, 'Absent') = 'Absent' THEN 1 ELSE 0 END) AS absent_count,
                                                SUM(CASE WHEN ar.status = 'Half Day' THEN 1 ELSE 0 END) AS half_day_count,
                                                SUM(CASE WHEN ar.status = 'Leave' THEN 1 ELSE 0 END) AS leave_count
                                            FROM employees e
                                            LEFT JOIN attendance_records ar
                                                ON ar.employee_id = e.id AND ar.attendance_date = ?
                                            WHERE {$activeCondition} AND e.branch = ?";

                        $stmt = $this->db->prepare($query);
                        $stmt->execute([$attendanceDate, $branch]);
                        return $stmt->fetch(PDO::FETCH_ASSOC);
                }

                $query = "SELECT
                                        COUNT(*) AS total,
                                        SUM(CASE WHEN ar.status = 'Present' THEN 1 ELSE 0 END) AS present_count,
                                        SUM(CASE WHEN COALESCE(ar.status, 'Absent') = 'Absent' THEN 1 ELSE 0 END) AS absent_count,
                                        SUM(CASE WHEN ar.status = 'Half Day' THEN 1 ELSE 0 END) AS half_day_count,
                                        SUM(CASE WHEN ar.status = 'Leave' THEN 1 ELSE 0 END) AS leave_count
                                    FROM employees e
                                    LEFT JOIN attendance_records ar
                                        ON ar.employee_id = e.id AND ar.attendance_date = ?
                                    WHERE {$activeCondition} AND e.branch = ? AND e.department = ?";

                $stmt = $this->db->prepare($query);
                $stmt->execute([$attendanceDate, $branch, $department]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getDailyAbsentees($attendanceDate, $branch, $department) {
        $branch = trim((string)$branch);
        $department = trim((string)$department);
        $isAllBranch = ($branch === '' || strtoupper($branch) === 'ALL');
        $isAllDepartment = ($department === '' || strtoupper($department) === 'ALL');

        $activeCondition = $this->activeOnDateCondition($attendanceDate);
        $query = "SELECT
                    e.id AS employee_id,
                    e.employee_code,
                    e.name,
                    e.branch,
                    e.department,
                    e.designation,
                    ar.attendance_date,
                    ar.status,
                    ar.remarks
                  FROM employees e
                  LEFT JOIN attendance_records ar
                    ON ar.employee_id = e.id AND ar.attendance_date = ?
                  WHERE {$activeCondition} AND COALESCE(ar.status, 'Absent') = 'Absent'";
        $params = [$attendanceDate];

        if (!$isAllBranch) {
            $query .= " AND e.branch = ?";
            $params[] = $branch;
        }

        if (!$isAllDepartment) {
            $query .= " AND e.department = ?";
            $params[] = $department;
        }

        $query .= " ORDER BY e.branch ASC, e.employee_code ASC";

        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMonthlyAttendanceReport($year, $month, $branch, $department) {
        $firstDay = sprintf("%04d-%02d-01", $year, $month);
        $lastDay = date("Y-m-t", strtotime($firstDay));

        $branch = trim((string)$branch);
        $department = trim((string)$department);
        $isAllBranch = ($branch === '' || strtoupper($branch) === 'ALL');
        $isAllDepartment = ($department === '' || strtoupper($department) === 'ALL');

        $activePeriodCondition = $this->activeDuringPeriodCondition($firstDay, $lastDay);
        $employeeQuery = "SELECT id, employee_code, name, branch, designation, department FROM employees e WHERE {$activePeriodCondition}";
        $employeeParams = [];

        if (!$isAllBranch) {
            $employeeQuery .= " AND branch = ?";
            $employeeParams[] = $branch;
        }

        if (!$isAllDepartment) {
            $employeeQuery .= " AND department = ?";
            $employeeParams[] = $department;
        }

        $employeeQuery .= " ORDER BY name";
        $empStmt = $this->db->prepare($employeeQuery);
        $empStmt->execute($employeeParams);
        
        $employees = $empStmt->fetchAll(PDO::FETCH_ASSOC);

        $attendanceQuery = "SELECT
                                ar.employee_id,
                                ar.attendance_date,
                                ar.status
                            FROM attendance_records ar
                            INNER JOIN employees e ON e.id = ar.employee_id
                            WHERE {$activePeriodCondition} AND ar.attendance_date >= ? AND ar.attendance_date <= ?";
        $attendanceParams = [$firstDay, $lastDay];

        if (!$isAllBranch) {
            $attendanceQuery .= " AND e.branch = ?";
            $attendanceParams[] = $branch;
        }

        if (!$isAllDepartment) {
            $attendanceQuery .= " AND e.department = ?";
            $attendanceParams[] = $department;
        }

        $attStmt = $this->db->prepare($attendanceQuery);
        $attStmt->execute($attendanceParams);
        
        $attendanceData = $attStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Organize attendance by employee and date
        $attendanceByEmpDate = [];
        foreach ($attendanceData as $record) {
            $attendanceByEmpDate[$record['employee_id']][$record['attendance_date']] = $record['status'];
        }
        
        // Number of days in the month
        $daysInMonth = (int)date('d', strtotime($lastDay));
        
        return [
            'employees' => $employees,
            'attendance' => $attendanceByEmpDate,
            'month' => $month,
            'year' => $year,
            'daysInMonth' => $daysInMonth,
            'firstDay' => $firstDay,
            'lastDay' => $lastDay
        ];
    }

    public function getMonthlyAttendanceSummary($year, $month, $branch, $department) {
        $report = $this->getMonthlyAttendanceReport($year, $month, $branch, $department);
        $employees = $report['employees'] ?? [];
        $attendance = $report['attendance'] ?? [];
        $daysInMonth = (int)($report['daysInMonth'] ?? 0);

        $summary = [
            'total_employees' => count($employees),
            'present_count' => 0,
            'absent_count' => 0,
            'half_day_count' => 0,
            'leave_count' => 0
        ];

        foreach ($employees as $employee) {
            $employeeId = $employee['id'] ?? null;
            for ($day = 1; $day <= $daysInMonth; $day++) {
                $date = sprintf('%04d-%02d-%02d', (int)$year, (int)$month, $day);
                $status = $attendance[$employeeId][$date] ?? 'Absent';

                if ($status === 'Present') {
                    $summary['present_count']++;
                } elseif ($status === 'Half Day') {
                    $summary['half_day_count']++;
                } elseif ($status === 'Leave') {
                    $summary['leave_count']++;
                } else {
                    $summary['absent_count']++;
                }
            }
        }

        return $summary;
    }

    private function activeOnDateCondition($date) {
        $date = $this->db->quote(date('Y-m-d', strtotime((string)$date)));
        return "(e.doj <= {$date} AND (e.left_date IS NULL OR e.left_date >= {$date} OR (e.rejoin_date IS NOT NULL AND e.rejoin_date <= {$date})))";
    }

    private function activeDuringPeriodCondition($firstDay, $lastDay) {
        $firstDay = $this->db->quote(date('Y-m-d', strtotime((string)$firstDay)));
        $lastDay = $this->db->quote(date('Y-m-d', strtotime((string)$lastDay)));
        return "(e.doj <= {$lastDay} AND (e.left_date IS NULL OR e.left_date >= {$firstDay} OR (e.rejoin_date IS NOT NULL AND e.rejoin_date <= {$lastDay})))";
    }
}

?>
