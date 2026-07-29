-- Payroll database backup
-- Generated: 2026-03-25 03:45:01
-- Requested by: admin
SET FOREIGN_KEY_CHECKS=0;

-- Table: attendance_records
DROP TABLE IF EXISTS `attendance_records`;
CREATE TABLE `attendance_records` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('Present','Absent','Half Day','Leave') NOT NULL DEFAULT 'Present',
  `in_time` time DEFAULT NULL,
  `out_time` time DEFAULT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_employee_date` (`employee_id`,`attendance_date`)
) ENGINE=MyISAM AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('1', '1', '2026-03-24', 'Present', NULL, NULL, NULL, '2026-03-24 08:31:47', '2026-03-24 09:44:20');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('2', '1', '2026-03-23', 'Present', NULL, NULL, NULL, '2026-03-24 08:31:59', '2026-03-24 08:31:59');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('3', '17', '2026-03-24', 'Absent', NULL, NULL, NULL, '2026-03-24 09:44:03', '2026-03-24 09:44:20');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('4', '10', '2026-03-24', 'Present', NULL, NULL, NULL, '2026-03-24 09:44:03', '2026-03-24 09:44:42');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('5', '2', '2026-03-24', 'Present', NULL, NULL, NULL, '2026-03-24 09:44:20', '2026-03-24 09:44:20');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('6', '14', '2026-03-24', 'Leave', NULL, NULL, NULL, '2026-03-24 09:44:20', '2026-03-24 09:44:20');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('7', '3', '2026-03-24', 'Present', NULL, NULL, NULL, '2026-03-24 09:44:20', '2026-03-24 10:26:16');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('8', '11', '2026-03-24', 'Present', NULL, NULL, NULL, '2026-03-24 09:45:35', '2026-03-24 09:45:35');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('9', '15', '2026-03-24', 'Present', NULL, NULL, NULL, '2026-03-24 09:45:35', '2026-03-24 09:45:35');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('10', '4', '2026-03-24', 'Present', NULL, NULL, NULL, '2026-03-24 09:45:35', '2026-03-24 09:45:35');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('11', '5', '2026-03-24', 'Present', NULL, NULL, NULL, '2026-03-24 09:45:35', '2026-03-24 09:45:35');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('12', '9', '2026-03-24', 'Present', NULL, NULL, NULL, '2026-03-24 09:45:48', '2026-03-24 09:45:48');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('13', '13', '2026-03-24', 'Present', NULL, NULL, NULL, '2026-03-24 09:45:48', '2026-03-24 09:45:48');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('14', '8', '2026-03-24', 'Present', NULL, NULL, NULL, '2026-03-24 09:45:48', '2026-03-24 09:45:48');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('15', '2', '2026-03-21', 'Present', NULL, NULL, NULL, '2026-03-24 10:28:37', '2026-03-24 10:28:37');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('16', '17', '2026-03-21', 'Present', NULL, NULL, NULL, '2026-03-24 10:28:37', '2026-03-24 10:28:37');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('17', '1', '2026-03-21', 'Present', NULL, NULL, NULL, '2026-03-24 10:28:37', '2026-03-24 10:28:37');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('18', '10', '2026-03-21', 'Present', NULL, NULL, NULL, '2026-03-24 10:28:37', '2026-03-24 10:28:37');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('19', '14', '2026-03-21', 'Absent', NULL, NULL, NULL, '2026-03-24 10:28:37', '2026-03-24 10:28:37');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('20', '3', '2026-03-21', 'Present', NULL, NULL, NULL, '2026-03-24 10:28:37', '2026-03-24 10:28:37');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('21', '2', '2026-03-20', 'Present', NULL, NULL, NULL, '2026-03-24 17:10:48', '2026-03-24 17:10:48');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('22', '17', '2026-03-20', 'Present', NULL, NULL, NULL, '2026-03-24 17:10:48', '2026-03-24 17:10:48');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('23', '1', '2026-03-20', 'Present', NULL, NULL, NULL, '2026-03-24 17:10:48', '2026-03-24 17:10:48');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('24', '10', '2026-03-20', 'Present', NULL, NULL, NULL, '2026-03-24 17:10:48', '2026-03-24 17:10:48');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('25', '14', '2026-03-20', 'Present', NULL, NULL, NULL, '2026-03-24 17:10:48', '2026-03-24 17:10:48');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('26', '3', '2026-03-20', 'Present', NULL, NULL, NULL, '2026-03-24 17:10:48', '2026-03-24 17:10:48');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('27', '2', '2026-03-19', 'Present', NULL, NULL, NULL, '2026-03-24 17:11:02', '2026-03-24 17:11:02');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('28', '17', '2026-03-19', 'Present', NULL, NULL, NULL, '2026-03-24 17:11:02', '2026-03-24 17:11:02');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('29', '1', '2026-03-19', 'Present', NULL, NULL, NULL, '2026-03-24 17:11:02', '2026-03-24 17:11:02');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('30', '10', '2026-03-19', 'Present', NULL, NULL, NULL, '2026-03-24 17:11:02', '2026-03-24 17:11:02');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('31', '14', '2026-03-19', 'Absent', NULL, NULL, NULL, '2026-03-24 17:11:02', '2026-03-24 17:11:02');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('32', '3', '2026-03-19', 'Present', NULL, NULL, NULL, '2026-03-24 17:11:02', '2026-03-24 17:11:02');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('33', '2', '2026-03-18', 'Present', NULL, NULL, NULL, '2026-03-24 17:11:22', '2026-03-24 17:11:22');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('34', '17', '2026-03-18', 'Present', NULL, NULL, NULL, '2026-03-24 17:11:22', '2026-03-24 17:11:22');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('35', '1', '2026-03-18', 'Present', NULL, NULL, NULL, '2026-03-24 17:11:22', '2026-03-24 17:11:22');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('36', '10', '2026-03-18', 'Present', NULL, NULL, NULL, '2026-03-24 17:11:22', '2026-03-24 17:11:22');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('37', '14', '2026-03-18', 'Absent', NULL, NULL, NULL, '2026-03-24 17:11:22', '2026-03-24 17:11:22');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('38', '3', '2026-03-18', 'Present', NULL, NULL, NULL, '2026-03-24 17:11:22', '2026-03-24 17:11:22');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('39', '18', '2026-03-25', 'Present', NULL, NULL, NULL, '2026-03-25 08:21:03', '2026-03-25 08:21:03');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('40', '9', '2026-03-25', 'Present', NULL, NULL, NULL, '2026-03-25 08:21:14', '2026-03-25 08:21:14');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('41', '13', '2026-03-25', 'Present', NULL, NULL, NULL, '2026-03-25 08:21:14', '2026-03-25 08:21:14');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('42', '8', '2026-03-25', 'Present', NULL, NULL, NULL, '2026-03-25 08:21:14', '2026-03-25 08:21:14');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('43', '15', '2026-03-25', 'Present', NULL, NULL, NULL, '2026-03-25 08:21:21', '2026-03-25 08:21:21');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('44', '4', '2026-03-25', 'Present', NULL, NULL, NULL, '2026-03-25 08:21:21', '2026-03-25 08:21:21');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('45', '5', '2026-03-25', 'Present', NULL, NULL, NULL, '2026-03-25 08:21:21', '2026-03-25 08:21:21');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('46', '7', '2026-03-25', 'Present', NULL, NULL, NULL, '2026-03-25 08:21:28', '2026-03-25 08:21:28');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('47', '12', '2026-03-25', 'Absent', NULL, NULL, NULL, '2026-03-25 08:21:28', '2026-03-25 08:21:28');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('48', '16', '2026-03-25', 'Present', NULL, NULL, NULL, '2026-03-25 08:21:28', '2026-03-25 08:21:28');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('49', '1', '2026-03-25', 'Present', NULL, NULL, NULL, '2026-03-25 08:21:39', '2026-03-25 08:21:39');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('50', '10', '2026-03-25', 'Present', NULL, NULL, NULL, '2026-03-25 08:21:39', '2026-03-25 08:21:39');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('51', '14', '2026-03-25', 'Present', NULL, NULL, NULL, '2026-03-25 08:21:39', '2026-03-25 08:21:39');
INSERT INTO `attendance_records` (`id`, `employee_id`, `attendance_date`, `status`, `in_time`, `out_time`, `remarks`, `created_at`, `updated_at`) VALUES ('52', '3', '2026-03-25', 'Absent', NULL, NULL, NULL, '2026-03-25 08:21:39', '2026-03-25 08:21:39');

-- Table: audit_logs
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `user_name` varchar(120) DEFAULT NULL,
  `user_role` varchar(40) DEFAULT NULL,
  `module` varchar(80) NOT NULL,
  `action` varchar(80) NOT NULL,
  `entity_type` varchar(80) NOT NULL,
  `entity_id` varchar(80) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `old_values` longtext,
  `new_values` longtext,
  `metadata` longtext,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_user` (`user_id`),
  KEY `idx_audit_module` (`module`),
  KEY `idx_audit_entity` (`entity_type`,`entity_id`),
  KEY `idx_audit_created` (`created_at`)
) ENGINE=MyISAM AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('1', '4', 'admin', 'Admin', 'masters', 'update', 'branch', '10', 'Branch master updated', NULL, '{\"name\":\"CNPT\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 21:01:32');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('2', '4', 'admin', 'Admin', 'masters', 'update', 'department', '5', 'Department master updated', NULL, '{\"name\":\"Operations\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 21:04:52');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('3', '4', 'admin', 'Admin', 'masters', 'update', 'designation', '1', 'Designation master updated', '{\"id\":\"1\",\"name\":\"SM\",\"created_at\":\"2026-03-24 20:06:51\",\"updated_at\":\"2026-03-24 20:19:12\",\"employee_count\":\"1\"}', '{\"id\":\"1\",\"name\":\"SMs\",\"created_at\":\"2026-03-24 20:06:51\",\"updated_at\":\"2026-03-24 21:08:45\",\"employee_count\":\"1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 21:08:45');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('4', '4', 'admin', 'Admin', 'payroll', 'update_statutory_rule', 'statutory_rule', '4-2026', 'PF/ESI statutory rule updated for period', '{\"id\":\"1\",\"period_month\":\"3\",\"period_year\":\"2026\",\"pf_enabled\":\"Y\",\"pf_employee_percent\":\"12.00\",\"pf_wage_limit\":\"15000.00\",\"esi_enabled\":\"Y\",\"esi_employee_percent\":\"0.75\",\"esi_wage_limit\":\"21000.00\",\"created_at\":\"2026-03-24 21:12:38\",\"updated_at\":\"2026-03-24 21:12:38\"}', '{\"id\":\"2\",\"period_month\":\"4\",\"period_year\":\"2026\",\"pf_enabled\":\"Y\",\"pf_employee_percent\":\"12.00\",\"pf_wage_limit\":\"15000.00\",\"esi_enabled\":\"Y\",\"esi_employee_percent\":\"0.75\",\"esi_wage_limit\":\"21000.00\",\"created_at\":\"2026-03-24 21:13:04\",\"updated_at\":\"2026-03-24 21:13:04\"}', '{\"month\":4,\"year\":2026}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 21:13:04');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('5', '4', 'admin', 'Admin', 'payroll', 'update_statutory_rule', 'statutory_rule', '3-2026', 'PF/ESI statutory rule updated for period', '{\"id\":\"1\",\"period_month\":\"3\",\"period_year\":\"2026\",\"pf_enabled\":\"Y\",\"pf_employee_percent\":\"12.00\",\"pf_wage_limit\":\"15000.00\",\"esi_enabled\":\"Y\",\"esi_employee_percent\":\"0.75\",\"esi_wage_limit\":\"21000.00\",\"created_at\":\"2026-03-24 21:12:38\",\"updated_at\":\"2026-03-24 21:12:38\"}', '{\"id\":\"1\",\"period_month\":\"3\",\"period_year\":\"2026\",\"pf_enabled\":\"Y\",\"pf_employee_percent\":\"12.00\",\"pf_wage_limit\":\"15000.00\",\"esi_enabled\":\"Y\",\"esi_employee_percent\":\"0.75\",\"esi_wage_limit\":\"21000.00\",\"created_at\":\"2026-03-24 21:12:38\",\"updated_at\":\"2026-03-24 21:12:38\"}', '{\"month\":3,\"year\":2026}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 21:13:14');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('6', '4', 'admin', 'Admin', 'payroll', 'bulk_process', 'payroll_month', '3-2026', 'Monthly payroll processed in bulk', NULL, NULL, '{\"month\":\"3\",\"year\":\"2026\",\"processed_by\":\"Admin\",\"summary\":{\"total_employees\":17,\"processed_count\":2,\"skipped_count\":15,\"error_count\":0,\"skipped_employees\":[{\"employee_id\":11,\"employee_code\":\"EMP210\",\"name\":\"Anitha V\",\"reason\":\"Salary structure not found\"},{\"employee_id\":17,\"employee_code\":\"EMP299\",\"name\":\"Deduction Test\",\"reason\":\"Salary structure not found\"},{\"employee_id\":9,\"employee_code\":\"EMP208\",\"name\":\"Divya R\",\"reason\":\"Salary structure not found\"},{\"employee_id\":15,\"employee_code\":\"EMP214\",\"name\":\"Harini G\",\"reason\":\"Salary structure not found\"},{\"employee_id\":18,\"employee_code\":\"EMP1001\",\"name\":\"John Kumar\",\"reason\":\"Salary structure not found\"},{\"employee_id\":4,\"employee_code\":\"EMP203\",\"name\":\"Karthik Raj\",\"reason\":\"Salary structure not found\"},{\"employee_id\":7,\"employee_code\":\"EMP206\",\"name\":\"Lakshmi Devi\",\"reason\":\"Salary structure not found\"},{\"employee_id\":10,\"employee_code\":\"EMP209\",\"name\":\"Manoj K\",\"reason\":\"Salary structure not found\"},{\"employee_id\":5,\"employee_code\":\"EMP204\",\"name\":\"Meena S\",\"reason\":\"Salary structure not found\"},{\"employee_id\":13,\"employee_code\":\"EMP212\",\"name\":\"Nandhini M\",\"reason\":\"Salary structure not found\"},{\"employee_id\":14,\"employee_code\":\"EMP213\",\"name\":\"Prakash L\",\"reason\":\"Salary structure not found\"},{\"employee_id\":3,\"employee_code\":\"EMP202\",\"name\":\"Priya Nair\",\"reason\":\"Salary structure not found\"},{\"employee_id\":12,\"employee_code\":\"EMP211\",\"name\":\"Ravi Teja\",\"reason\":\"Salary structure not found\"},{\"employee_id\":16,\"employee_code\":\"EMP215\",\"name\":\"Senthil A\",\"reason\":\"Salary structure not found\"},{\"employee_id\":8,\"employee_code\":\"EMP207\",\"name\":\"Suresh B\",\"reason\":\"Salary structure not found\"}]}}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 21:19:55');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('7', '4', 'admin', 'Admin', 'masters', 'update', 'branch', '3', 'Branch master updated', '{\"id\":\"3\",\"name\":\"Head Office\",\"code_prefix\":null,\"created_at\":\"2026-03-24 20:06:51\",\"updated_at\":\"2026-03-24 20:06:51\",\"employee_count\":\"1\"}', '{\"id\":\"3\",\"name\":\"Head Office\",\"code_prefix\":\"HO\",\"created_at\":\"2026-03-24 20:06:51\",\"updated_at\":\"2026-03-25 07:34:51\",\"employee_count\":\"1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 07:34:51');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('8', '4', 'admin', 'Admin', 'masters', 'update', 'branch', '5', 'Branch master updated', '{\"id\":\"5\",\"name\":\"Madurai\",\"code_prefix\":null,\"created_at\":\"2026-03-24 20:06:51\",\"updated_at\":\"2026-03-24 20:06:51\",\"employee_count\":\"3\"}', '{\"id\":\"5\",\"name\":\"Madurai\",\"code_prefix\":\"MDU\",\"created_at\":\"2026-03-24 20:06:51\",\"updated_at\":\"2026-03-25 07:35:03\",\"employee_count\":\"3\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 07:35:03');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('9', '4', 'admin', 'Admin', 'masters', 'update', 'branch', '4', 'Branch master updated', '{\"id\":\"4\",\"name\":\"Coimbatore\",\"code_prefix\":null,\"created_at\":\"2026-03-24 20:06:51\",\"updated_at\":\"2026-03-24 20:06:51\",\"employee_count\":\"3\"}', '{\"id\":\"4\",\"name\":\"TRICHY\",\"code_prefix\":\"TRY\",\"created_at\":\"2026-03-24 20:06:51\",\"updated_at\":\"2026-03-25 07:35:24\",\"employee_count\":\"3\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 07:35:24');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('10', '4', 'admin', 'Admin', 'masters', 'update', 'branch', '10', 'Branch master updated', '{\"id\":\"10\",\"name\":\"CNPT\",\"code_prefix\":null,\"created_at\":\"2026-03-24 20:15:06\",\"updated_at\":\"2026-03-24 21:01:32\",\"employee_count\":\"6\"}', '{\"id\":\"10\",\"name\":\"VARICHUR\",\"code_prefix\":\"VRCR\",\"created_at\":\"2026-03-24 20:15:06\",\"updated_at\":\"2026-03-25 07:35:39\",\"employee_count\":\"6\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 07:35:39');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('11', '4', 'admin', 'Admin', 'masters', 'update', 'branch', '2', 'Branch master updated', '{\"id\":\"2\",\"name\":\"Chennai\",\"code_prefix\":null,\"created_at\":\"2026-03-24 20:06:51\",\"updated_at\":\"2026-03-24 20:06:51\",\"employee_count\":\"4\"}', '{\"id\":\"2\",\"name\":\"PALLADAM\",\"code_prefix\":\"PDM\",\"created_at\":\"2026-03-24 20:06:51\",\"updated_at\":\"2026-03-25 07:38:44\",\"employee_count\":\"4\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 07:38:44');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('12', '4', 'admin', 'Admin', 'masters', 'update', 'branch', '5', 'Branch master updated', '{\"id\":\"5\",\"name\":\"Madurai\",\"code_prefix\":\"MDU\",\"created_at\":\"2026-03-24 20:06:51\",\"updated_at\":\"2026-03-25 07:35:03\",\"employee_count\":\"3\"}', '{\"id\":\"5\",\"name\":\"MADURAI\",\"code_prefix\":\"MDU\",\"created_at\":\"2026-03-24 20:06:51\",\"updated_at\":\"2026-03-25 07:38:58\",\"employee_count\":\"3\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 07:38:58');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('13', '4', 'admin', 'Admin', 'employee', 'delete', 'employee', '11', 'Employee deleted (bulk)', '{\"id\":\"11\",\"employee_code\":\"EMP210\",\"name\":\"Anitha V\",\"gender\":\"Female\",\"mobile\":\"9000000010\",\"dob\":\"1996-01-25\",\"doj\":\"2024-01-08\",\"branch\":\"PALLADAM\",\"department\":\"Operations\",\"designation\":\"Operations Executive\",\"photo\":null,\"address\":\"Chennai\",\"aadhar_no\":\"100000000210\",\"created_at\":\"2026-03-24 08:52:18\",\"updated_at\":\"2026-03-25 07:38:44\",\"pf_eligible\":null,\"esi_eligible\":null,\"uan_no\":null,\"esi_no\":null,\"bank_name\":null,\"bank_branch\":null,\"account_number\":null,\"account_holder_name\":null,\"ifsc_code\":null,\"basic\":null,\"da\":null,\"hra\":null,\"w_allowance\":null,\"incentive\":null,\"bonus\":null,\"others\":null,\"pf_deduction\":null,\"esi_deduction\":null,\"advance\":null,\"other_deductions\":null}', NULL, '{\"mode\":\"bulk\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 08:10:51');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('14', '4', 'admin', 'Admin', 'employee', 'delete', 'employee', '2', 'Employee deleted (bulk)', '{\"id\":\"2\",\"employee_code\":\"EMP201\",\"name\":\"Arun Kumar\",\"gender\":\"Male\",\"mobile\":\"9000000001\",\"dob\":\"1990-01-15\",\"doj\":\"2021-06-01\",\"branch\":\"VARICHUR\",\"department\":\"Sales\",\"designation\":\"Sales Executive\",\"photo\":null,\"address\":\"Chennai\",\"aadhar_no\":\"100000000201\",\"created_at\":\"2026-03-24 08:52:18\",\"updated_at\":\"2026-03-25 07:35:39\",\"pf_eligible\":\"N\",\"esi_eligible\":\"N\",\"uan_no\":\"\",\"esi_no\":\"\",\"bank_name\":null,\"bank_branch\":null,\"account_number\":null,\"account_holder_name\":null,\"ifsc_code\":null,\"basic\":\"11000.00\",\"da\":\"1000.00\",\"hra\":\"1000.00\",\"w_allowance\":\"1000.00\",\"incentive\":\"0.00\",\"bonus\":\"0.00\",\"others\":\"0.00\",\"pf_deduction\":\"2000.00\",\"esi_deduction\":\"500.00\",\"advance\":\"0.00\",\"other_deductions\":\"0.00\"}', NULL, '{\"mode\":\"bulk\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 08:10:51');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('15', '4', 'admin', 'Admin', 'employee', 'delete', 'employee', '17', 'Employee deleted (bulk)', '{\"id\":\"17\",\"employee_code\":\"EMP299\",\"name\":\"Deduction Test\",\"gender\":\"Male\",\"mobile\":\"9000000299\",\"dob\":\"1991-01-01\",\"doj\":\"2024-01-01\",\"branch\":\"VARICHUR\",\"department\":\"Finance\",\"designation\":\"Analyst\",\"photo\":null,\"address\":\"Test\",\"aadhar_no\":\"100000000299\",\"created_at\":\"2026-03-24 09:00:15\",\"updated_at\":\"2026-03-25 07:35:39\",\"pf_eligible\":null,\"esi_eligible\":null,\"uan_no\":null,\"esi_no\":null,\"bank_name\":null,\"bank_branch\":null,\"account_number\":null,\"account_holder_name\":null,\"ifsc_code\":null,\"basic\":null,\"da\":null,\"hra\":null,\"w_allowance\":null,\"incentive\":null,\"bonus\":null,\"others\":null,\"pf_deduction\":\"1200.00\",\"esi_deduction\":\"450.00\",\"advance\":\"500.00\",\"other_deductions\":\"100.00\"}', NULL, '{\"mode\":\"bulk\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 08:11:11');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('16', '4', 'admin', 'Admin', 'attendance', 'bulk_save', 'attendance', '2026-03-25', 'Attendance updated for date', NULL, NULL, '{\"attendance_date\":\"2026-03-25\",\"records_count\":1}', '157.51.124.103', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 08:21:03');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('17', '4', 'admin', 'Admin', 'attendance', 'bulk_save', 'attendance', '2026-03-25', 'Attendance updated for date', NULL, NULL, '{\"attendance_date\":\"2026-03-25\",\"records_count\":3}', '157.51.124.103', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 08:21:14');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('18', '4', 'admin', 'Admin', 'attendance', 'bulk_save', 'attendance', '2026-03-25', 'Attendance updated for date', NULL, NULL, '{\"attendance_date\":\"2026-03-25\",\"records_count\":3}', '157.51.124.103', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 08:21:21');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('19', '4', 'admin', 'Admin', 'attendance', 'bulk_save', 'attendance', '2026-03-25', 'Attendance updated for date', NULL, NULL, '{\"attendance_date\":\"2026-03-25\",\"records_count\":3}', '157.51.124.103', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 08:21:28');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('20', '4', 'admin', 'Admin', 'attendance', 'bulk_save', 'attendance', '2026-03-25', 'Attendance updated for date', NULL, NULL, '{\"attendance_date\":\"2026-03-25\",\"records_count\":4}', '157.51.124.103', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 08:21:39');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `user_role`, `module`, `action`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `metadata`, `ip_address`, `user_agent`, `created_at`) VALUES ('21', '4', 'admin', 'Admin', 'payroll', 'bulk_process', 'payroll_month', '2-2026', 'Monthly payroll processed in bulk', NULL, NULL, '{\"month\":\"2\",\"year\":\"2026\",\"processed_by\":\"Admin\",\"summary\":{\"total_employees\":14,\"processed_count\":1,\"skipped_count\":13,\"error_count\":0,\"skipped_employees\":[{\"employee_id\":9,\"employee_code\":\"EMP208\",\"name\":\"Divya R\",\"reason\":\"Salary structure not found\"},{\"employee_id\":15,\"employee_code\":\"EMP214\",\"name\":\"Harini G\",\"reason\":\"Salary structure not found\"},{\"employee_id\":18,\"employee_code\":\"EMP1001\",\"name\":\"John Kumar\",\"reason\":\"Salary structure not found\"},{\"employee_id\":4,\"employee_code\":\"EMP203\",\"name\":\"Karthik Raj\",\"reason\":\"Salary structure not found\"},{\"employee_id\":7,\"employee_code\":\"EMP206\",\"name\":\"Lakshmi Devi\",\"reason\":\"Salary structure not found\"},{\"employee_id\":10,\"employee_code\":\"EMP209\",\"name\":\"Manoj K\",\"reason\":\"Salary structure not found\"},{\"employee_id\":5,\"employee_code\":\"EMP204\",\"name\":\"Meena S\",\"reason\":\"Salary structure not found\"},{\"employee_id\":13,\"employee_code\":\"EMP212\",\"name\":\"Nandhini M\",\"reason\":\"Salary structure not found\"},{\"employee_id\":14,\"employee_code\":\"EMP213\",\"name\":\"Prakash L\",\"reason\":\"Salary structure not found\"},{\"employee_id\":3,\"employee_code\":\"EMP202\",\"name\":\"Priya Nair\",\"reason\":\"Salary structure not found\"},{\"employee_id\":12,\"employee_code\":\"EMP211\",\"name\":\"Ravi Teja\",\"reason\":\"Salary structure not found\"},{\"employee_id\":16,\"employee_code\":\"EMP215\",\"name\":\"Senthil A\",\"reason\":\"Salary structure not found\"},{\"employee_id\":8,\"employee_code\":\"EMP207\",\"name\":\"Suresh B\",\"reason\":\"Salary structure not found\"}]}}', '172.16.10.180', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 08:32:16');

-- Table: company_profile
DROP TABLE IF EXISTS `company_profile`;
CREATE TABLE `company_profile` (
  `id` int NOT NULL AUTO_INCREMENT,
  `company_name` varchar(150) NOT NULL DEFAULT 'Company Name',
  `company_address` text NOT NULL,
  `company_phone` varchar(30) DEFAULT NULL,
  `company_email` varchar(120) DEFAULT NULL,
  `company_website` varchar(120) DEFAULT NULL,
  `company_logo` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `company_profile` (`id`, `company_name`, `company_address`, `company_phone`, `company_email`, `company_website`, `company_logo`, `updated_at`) VALUES ('1', 'Avthar Ceramics', 'Dindigul, Tamilnadu, India', '9000000000', 'info@avtharceramics.co.in', 'avtharceramics.co.in', '/uploads/company/company_logo_1774352177_c2abeb24.jpg', '2026-03-24 17:06:17');

-- Table: employee_bank_details
DROP TABLE IF EXISTS `employee_bank_details`;
CREATE TABLE `employee_bank_details` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `bank_name` varchar(100) NOT NULL,
  `bank_branch` varchar(100) NOT NULL,
  `account_number` varchar(30) NOT NULL,
  `account_holder_name` varchar(100) NOT NULL,
  `ifsc_code` varchar(15) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `account_number` (`account_number`),
  KEY `employee_id` (`employee_id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `employee_bank_details` (`id`, `employee_id`, `bank_name`, `bank_branch`, `account_number`, `account_holder_name`, `ifsc_code`, `created_at`) VALUES ('1', '1', 'SBI', 'CNPT', '123456789012', 'Dinesh Kumar', 'SBIN0001234', '2026-03-24 08:40:57');

-- Table: employee_benefits
DROP TABLE IF EXISTS `employee_benefits`;
CREATE TABLE `employee_benefits` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `pf_eligible` varchar(1) DEFAULT 'N',
  `esi_eligible` varchar(1) DEFAULT 'N',
  `uan_no` varchar(20) DEFAULT NULL,
  `esi_no` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `employee_id` (`employee_id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `employee_benefits` (`id`, `employee_id`, `pf_eligible`, `esi_eligible`, `uan_no`, `esi_no`, `created_at`) VALUES ('1', '1', 'Y', 'Y', 'UAN12345', 'tets', '2026-03-24 08:40:57');
INSERT INTO `employee_benefits` (`id`, `employee_id`, `pf_eligible`, `esi_eligible`, `uan_no`, `esi_no`, `created_at`) VALUES ('2', '2', 'N', 'N', '', '', '2026-03-24 17:23:44');
INSERT INTO `employee_benefits` (`id`, `employee_id`, `pf_eligible`, `esi_eligible`, `uan_no`, `esi_no`, `created_at`) VALUES ('3', '18', 'Y', 'Y', 'UAN1001', 'ESI1001', '2026-03-24 19:28:09');

-- Table: employees
DROP TABLE IF EXISTS `employees`;
CREATE TABLE `employees` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_code` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `gender` enum('Male','Female','Other') NOT NULL,
  `mobile` varchar(15) NOT NULL,
  `dob` date NOT NULL,
  `doj` date NOT NULL,
  `branch` varchar(100) NOT NULL,
  `department` varchar(100) NOT NULL,
  `designation` varchar(100) NOT NULL,
  `photo` longblob,
  `address` text,
  `aadhar_no` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employee_code` (`employee_code`),
  UNIQUE KEY `aadhar_no` (`aadhar_no`)
) ENGINE=MyISAM AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `employees` (`id`, `employee_code`, `name`, `gender`, `mobile`, `dob`, `doj`, `branch`, `department`, `designation`, `photo`, `address`, `aadhar_no`, `created_at`, `updated_at`) VALUES ('1', 'EMP1', 'Dinesh Kumar', 'Male', '9894477819', '2026-03-17', '2026-03-24', 'VARICHUR', 'SALES', 'SMs', NULL, 'Updated address', '123456781234', '2026-03-24 08:31:16', '2026-03-25 07:35:39');
INSERT INTO `employees` (`id`, `employee_code`, `name`, `gender`, `mobile`, `dob`, `doj`, `branch`, `department`, `designation`, `photo`, `address`, `aadhar_no`, `created_at`, `updated_at`) VALUES ('3', 'EMP202', 'Priya Nair', 'Female', '9000000002', '1992-03-10', '2022-04-12', 'VARICHUR', 'HR', 'HR Executive', NULL, 'Coimbatore', '100000000202', '2026-03-24 08:52:18', '2026-03-25 07:35:39');
INSERT INTO `employees` (`id`, `employee_code`, `name`, `gender`, `mobile`, `dob`, `doj`, `branch`, `department`, `designation`, `photo`, `address`, `aadhar_no`, `created_at`, `updated_at`) VALUES ('4', 'EMP203', 'Karthik Raj', 'Male', '9000000003', '1989-07-22', '2020-01-20', 'PALLADAM', 'IT', 'Software Engineer', NULL, 'Chennai', '100000000203', '2026-03-24 08:52:18', '2026-03-25 07:38:44');
INSERT INTO `employees` (`id`, `employee_code`, `name`, `gender`, `mobile`, `dob`, `doj`, `branch`, `department`, `designation`, `photo`, `address`, `aadhar_no`, `created_at`, `updated_at`) VALUES ('5', 'EMP204', 'Meena S', 'Female', '9000000004', '1994-11-05', '2023-02-01', 'PALLADAM', 'Finance', 'Accountant', NULL, 'Madurai', '100000000204', '2026-03-24 08:52:18', '2026-03-25 07:38:44');
INSERT INTO `employees` (`id`, `employee_code`, `name`, `gender`, `mobile`, `dob`, `doj`, `branch`, `department`, `designation`, `photo`, `address`, `aadhar_no`, `created_at`, `updated_at`) VALUES ('18', 'EMP1001', 'John Kumar', 'Male', '9876543210', '1995-08-10', '2024-01-15', 'Head Office', 'Sales', 'Sales Executive', NULL, '12 Main Street Chennai', '123412341234', '2026-03-24 19:28:09', '2026-03-24 19:28:09');
INSERT INTO `employees` (`id`, `employee_code`, `name`, `gender`, `mobile`, `dob`, `doj`, `branch`, `department`, `designation`, `photo`, `address`, `aadhar_no`, `created_at`, `updated_at`) VALUES ('7', 'EMP206', 'Lakshmi Devi', 'Female', '9000000006', '1993-02-14', '2019-12-10', 'TRICHY', 'Sales', 'Sales Manager', NULL, 'Erode', '100000000206', '2026-03-24 08:52:18', '2026-03-25 07:35:24');
INSERT INTO `employees` (`id`, `employee_code`, `name`, `gender`, `mobile`, `dob`, `doj`, `branch`, `department`, `designation`, `photo`, `address`, `aadhar_no`, `created_at`, `updated_at`) VALUES ('8', 'EMP207', 'Suresh B', 'Male', '9000000007', '1988-05-30', '2018-10-11', 'MADURAI', 'HR', 'HR Manager', NULL, 'Madurai', '100000000207', '2026-03-24 08:52:18', '2026-03-25 07:38:58');
INSERT INTO `employees` (`id`, `employee_code`, `name`, `gender`, `mobile`, `dob`, `doj`, `branch`, `department`, `designation`, `photo`, `address`, `aadhar_no`, `created_at`, `updated_at`) VALUES ('9', 'EMP208', 'Divya R', 'Female', '9000000008', '1995-09-09', '2022-07-05', 'MADURAI', 'IT', 'QA Engineer', NULL, 'Trichy', '100000000208', '2026-03-24 08:52:18', '2026-03-25 07:38:58');
INSERT INTO `employees` (`id`, `employee_code`, `name`, `gender`, `mobile`, `dob`, `doj`, `branch`, `department`, `designation`, `photo`, `address`, `aadhar_no`, `created_at`, `updated_at`) VALUES ('10', 'EMP209', 'Manoj K', 'Male', '9000000009', '1990-12-01', '2020-03-18', 'VARICHUR', 'Finance', 'Finance Analyst', NULL, 'Salem', '100000000209', '2026-03-24 08:52:18', '2026-03-25 07:35:39');
INSERT INTO `employees` (`id`, `employee_code`, `name`, `gender`, `mobile`, `dob`, `doj`, `branch`, `department`, `designation`, `photo`, `address`, `aadhar_no`, `created_at`, `updated_at`) VALUES ('12', 'EMP211', 'Ravi Teja', 'Male', '9000000011', '1987-04-17', '2017-08-16', 'TRICHY', 'IT', 'Tech Lead', NULL, 'Coimbatore', '100000000211', '2026-03-24 08:52:18', '2026-03-25 07:35:24');
INSERT INTO `employees` (`id`, `employee_code`, `name`, `gender`, `mobile`, `dob`, `doj`, `branch`, `department`, `designation`, `photo`, `address`, `aadhar_no`, `created_at`, `updated_at`) VALUES ('13', 'EMP212', 'Nandhini M', 'Female', '9000000012', '1993-06-28', '2021-11-22', 'MADURAI', 'Sales', 'Sales Executive', NULL, 'Madurai', '100000000212', '2026-03-24 08:52:18', '2026-03-25 07:38:58');
INSERT INTO `employees` (`id`, `employee_code`, `name`, `gender`, `mobile`, `dob`, `doj`, `branch`, `department`, `designation`, `photo`, `address`, `aadhar_no`, `created_at`, `updated_at`) VALUES ('14', 'EMP213', 'Prakash L', 'Male', '9000000013', '1992-10-03', '2019-05-13', 'VARICHUR', 'Operations', 'Shift Supervisor', NULL, 'Pondicherry', '100000000213', '2026-03-24 08:52:18', '2026-03-25 07:35:39');
INSERT INTO `employees` (`id`, `employee_code`, `name`, `gender`, `mobile`, `dob`, `doj`, `branch`, `department`, `designation`, `photo`, `address`, `aadhar_no`, `created_at`, `updated_at`) VALUES ('15', 'EMP214', 'Harini G', 'Female', '9000000014', '1997-02-07', '2024-02-14', 'PALLADAM', 'HR', 'Recruiter', NULL, 'Chennai', '100000000214', '2026-03-24 08:52:18', '2026-03-25 07:38:44');
INSERT INTO `employees` (`id`, `employee_code`, `name`, `gender`, `mobile`, `dob`, `doj`, `branch`, `department`, `designation`, `photo`, `address`, `aadhar_no`, `created_at`, `updated_at`) VALUES ('16', 'EMP215', 'Senthil A', 'Male', '9000000015', '1989-09-21', '2018-06-30', 'TRICHY', 'Finance', 'Senior Accountant', NULL, 'Coimbatore', '100000000215', '2026-03-24 08:52:18', '2026-03-25 07:35:24');

-- Table: master_branches
DROP TABLE IF EXISTS `master_branches`;
CREATE TABLE `master_branches` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `code_prefix` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `code_prefix` (`code_prefix`)
) ENGINE=MyISAM AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `master_branches` (`id`, `name`, `code_prefix`, `created_at`, `updated_at`) VALUES ('2', 'PALLADAM', 'PDM', '2026-03-24 20:06:51', '2026-03-25 07:38:44');
INSERT INTO `master_branches` (`id`, `name`, `code_prefix`, `created_at`, `updated_at`) VALUES ('3', 'Head Office', 'HO', '2026-03-24 20:06:51', '2026-03-25 07:34:51');
INSERT INTO `master_branches` (`id`, `name`, `code_prefix`, `created_at`, `updated_at`) VALUES ('4', 'TRICHY', 'TRY', '2026-03-24 20:06:51', '2026-03-25 07:35:24');
INSERT INTO `master_branches` (`id`, `name`, `code_prefix`, `created_at`, `updated_at`) VALUES ('5', 'MADURAI', 'MDU', '2026-03-24 20:06:51', '2026-03-25 07:38:58');
INSERT INTO `master_branches` (`id`, `name`, `code_prefix`, `created_at`, `updated_at`) VALUES ('10', 'VARICHUR', 'VRCR', '2026-03-24 20:15:06', '2026-03-25 07:35:39');

-- Table: master_departments
DROP TABLE IF EXISTS `master_departments`;
CREATE TABLE `master_departments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `master_departments` (`id`, `name`, `created_at`, `updated_at`) VALUES ('1', 'SALES', '2026-03-24 20:06:51', '2026-03-24 20:06:51');
INSERT INTO `master_departments` (`id`, `name`, `created_at`, `updated_at`) VALUES ('2', 'HR', '2026-03-24 20:06:51', '2026-03-24 20:06:51');
INSERT INTO `master_departments` (`id`, `name`, `created_at`, `updated_at`) VALUES ('3', 'IT', '2026-03-24 20:06:51', '2026-03-24 20:06:51');
INSERT INTO `master_departments` (`id`, `name`, `created_at`, `updated_at`) VALUES ('4', 'Finance', '2026-03-24 20:06:51', '2026-03-24 20:06:51');
INSERT INTO `master_departments` (`id`, `name`, `created_at`, `updated_at`) VALUES ('5', 'Operations', '2026-03-24 20:06:51', '2026-03-24 21:04:52');

-- Table: master_designations
DROP TABLE IF EXISTS `master_designations`;
CREATE TABLE `master_designations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=MyISAM AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `master_designations` (`id`, `name`, `created_at`, `updated_at`) VALUES ('1', 'SMs', '2026-03-24 20:06:51', '2026-03-24 21:08:45');
INSERT INTO `master_designations` (`id`, `name`, `created_at`, `updated_at`) VALUES ('2', 'Sales Executive', '2026-03-24 20:06:51', '2026-03-24 20:06:51');
INSERT INTO `master_designations` (`id`, `name`, `created_at`, `updated_at`) VALUES ('3', 'HR Executive', '2026-03-24 20:06:51', '2026-03-24 20:06:51');
INSERT INTO `master_designations` (`id`, `name`, `created_at`, `updated_at`) VALUES ('4', 'Software Engineer', '2026-03-24 20:06:51', '2026-03-24 20:06:51');
INSERT INTO `master_designations` (`id`, `name`, `created_at`, `updated_at`) VALUES ('5', 'Accountant', '2026-03-24 20:06:51', '2026-03-24 20:06:51');
INSERT INTO `master_designations` (`id`, `name`, `created_at`, `updated_at`) VALUES ('6', 'Sales Manager', '2026-03-24 20:06:51', '2026-03-24 20:06:51');
INSERT INTO `master_designations` (`id`, `name`, `created_at`, `updated_at`) VALUES ('7', 'HR Manager', '2026-03-24 20:06:51', '2026-03-24 20:06:51');
INSERT INTO `master_designations` (`id`, `name`, `created_at`, `updated_at`) VALUES ('8', 'QA Engineer', '2026-03-24 20:06:51', '2026-03-24 20:06:51');
INSERT INTO `master_designations` (`id`, `name`, `created_at`, `updated_at`) VALUES ('9', 'Finance Analyst', '2026-03-24 20:06:51', '2026-03-24 20:06:51');
INSERT INTO `master_designations` (`id`, `name`, `created_at`, `updated_at`) VALUES ('10', 'Operations Executive', '2026-03-24 20:06:51', '2026-03-24 20:06:51');
INSERT INTO `master_designations` (`id`, `name`, `created_at`, `updated_at`) VALUES ('11', 'Tech Lead', '2026-03-24 20:06:51', '2026-03-24 20:06:51');
INSERT INTO `master_designations` (`id`, `name`, `created_at`, `updated_at`) VALUES ('12', 'Shift Supervisor', '2026-03-24 20:06:51', '2026-03-24 20:06:51');
INSERT INTO `master_designations` (`id`, `name`, `created_at`, `updated_at`) VALUES ('13', 'Recruiter', '2026-03-24 20:06:51', '2026-03-24 20:06:51');
INSERT INTO `master_designations` (`id`, `name`, `created_at`, `updated_at`) VALUES ('14', 'Senior Accountant', '2026-03-24 20:06:51', '2026-03-24 20:06:51');
INSERT INTO `master_designations` (`id`, `name`, `created_at`, `updated_at`) VALUES ('15', 'Analyst', '2026-03-24 20:06:51', '2026-03-24 20:06:51');

-- Table: payrolls
DROP TABLE IF EXISTS `payrolls`;
CREATE TABLE `payrolls` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `month` int NOT NULL,
  `year` int NOT NULL,
  `gross_salary` decimal(10,2) DEFAULT NULL,
  `total_deductions` decimal(10,2) DEFAULT NULL,
  `net_salary` decimal(10,2) DEFAULT NULL,
  `status` enum('Draft','Processed','Submitted') DEFAULT 'Draft',
  `processed_by` varchar(100) DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employee_id` (`employee_id`,`month`,`year`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `payrolls` (`id`, `employee_id`, `month`, `year`, `gross_salary`, `total_deductions`, `net_salary`, `status`, `processed_by`, `processed_at`, `created_at`) VALUES ('1', '1', '3', '2026', '2769.23', '1470.00', '1299.23', 'Processed', 'Admin', NULL, '2026-03-24 10:12:16');
INSERT INTO `payrolls` (`id`, `employee_id`, `month`, `year`, `gross_salary`, `total_deductions`, `net_salary`, `status`, `processed_by`, `processed_at`, `created_at`) VALUES ('2', '2', '3', '2026', '2692.31', '0.00', '2692.31', 'Processed', 'Admin', NULL, '2026-03-24 17:24:13');
INSERT INTO `payrolls` (`id`, `employee_id`, `month`, `year`, `gross_salary`, `total_deductions`, `net_salary`, `status`, `processed_by`, `processed_at`, `created_at`) VALUES ('3', '1', '2', '2026', '12000.00', '2370.00', '9630.00', 'Processed', 'Admin', NULL, '2026-03-25 08:32:16');

-- Table: salary_deductions
DROP TABLE IF EXISTS `salary_deductions`;
CREATE TABLE `salary_deductions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `pf` decimal(10,2) DEFAULT '0.00',
  `esi` decimal(10,2) DEFAULT '0.00',
  `advance` decimal(10,2) DEFAULT '0.00',
  `others` decimal(10,2) DEFAULT '0.00',
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `employee_id` (`employee_id`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `salary_deductions` (`id`, `employee_id`, `pf`, `esi`, `advance`, `others`, `effective_from`, `effective_to`, `created_at`) VALUES ('1', '17', '1200.00', '450.00', '500.00', '100.00', '2026-03-24', NULL, '2026-03-24 09:00:20');
INSERT INTO `salary_deductions` (`id`, `employee_id`, `pf`, `esi`, `advance`, `others`, `effective_from`, `effective_to`, `created_at`) VALUES ('2', '1', '1200.00', '250.00', '1000.00', '200.00', '2026-03-24', '2026-03-24', '2026-03-24 09:10:11');
INSERT INTO `salary_deductions` (`id`, `employee_id`, `pf`, `esi`, `advance`, `others`, `effective_from`, `effective_to`, `created_at`) VALUES ('3', '1', '1200.00', '250.00', '1000.00', '200.00', '2026-03-24', NULL, '2026-03-24 10:25:37');
INSERT INTO `salary_deductions` (`id`, `employee_id`, `pf`, `esi`, `advance`, `others`, `effective_from`, `effective_to`, `created_at`) VALUES ('4', '2', '2000.00', '500.00', '0.00', '0.00', '2026-03-24', NULL, '2026-03-24 17:23:44');

-- Table: salary_structures
DROP TABLE IF EXISTS `salary_structures`;
CREATE TABLE `salary_structures` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `basic` decimal(10,2) NOT NULL DEFAULT '0.00',
  `da` decimal(10,2) DEFAULT '0.00',
  `hra` decimal(10,2) DEFAULT '0.00',
  `w_allowance` decimal(10,2) DEFAULT '0.00',
  `incentive` decimal(10,2) DEFAULT '0.00',
  `bonus` decimal(10,2) DEFAULT '0.00',
  `others` decimal(10,2) DEFAULT '0.00',
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `employee_id` (`employee_id`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `salary_structures` (`id`, `employee_id`, `basic`, `da`, `hra`, `w_allowance`, `incentive`, `bonus`, `others`, `effective_from`, `effective_to`, `created_at`) VALUES ('1', '1', '8000.00', '1000.00', '1000.00', '500.00', '1000.00', '500.00', '0.00', '2026-03-24', '2026-03-24', '2026-03-24 08:41:40');
INSERT INTO `salary_structures` (`id`, `employee_id`, `basic`, `da`, `hra`, `w_allowance`, `incentive`, `bonus`, `others`, `effective_from`, `effective_to`, `created_at`) VALUES ('2', '1', '8000.00', '1000.00', '1000.00', '500.00', '1000.00', '500.00', '0.00', '2026-03-24', '2026-03-24', '2026-03-24 08:41:54');
INSERT INTO `salary_structures` (`id`, `employee_id`, `basic`, `da`, `hra`, `w_allowance`, `incentive`, `bonus`, `others`, `effective_from`, `effective_to`, `created_at`) VALUES ('3', '1', '8000.00', '1000.00', '1000.00', '500.00', '1000.00', '500.00', '0.00', '2026-03-24', '2026-03-24', '2026-03-24 09:10:11');
INSERT INTO `salary_structures` (`id`, `employee_id`, `basic`, `da`, `hra`, `w_allowance`, `incentive`, `bonus`, `others`, `effective_from`, `effective_to`, `created_at`) VALUES ('4', '1', '8000.00', '1000.00', '1000.00', '500.00', '1000.00', '500.00', '0.00', '2026-03-24', NULL, '2026-03-24 10:25:37');
INSERT INTO `salary_structures` (`id`, `employee_id`, `basic`, `da`, `hra`, `w_allowance`, `incentive`, `bonus`, `others`, `effective_from`, `effective_to`, `created_at`) VALUES ('5', '2', '11000.00', '1000.00', '1000.00', '1000.00', '0.00', '0.00', '0.00', '2026-03-24', NULL, '2026-03-24 17:23:44');

-- Table: statutory_rules
DROP TABLE IF EXISTS `statutory_rules`;
CREATE TABLE `statutory_rules` (
  `id` int NOT NULL AUTO_INCREMENT,
  `period_month` tinyint NOT NULL,
  `period_year` smallint NOT NULL,
  `pf_enabled` enum('Y','N') NOT NULL DEFAULT 'Y',
  `pf_employee_percent` decimal(5,2) NOT NULL DEFAULT '12.00',
  `pf_wage_limit` decimal(10,2) NOT NULL DEFAULT '15000.00',
  `esi_enabled` enum('Y','N') NOT NULL DEFAULT 'Y',
  `esi_employee_percent` decimal(5,2) NOT NULL DEFAULT '0.75',
  `esi_wage_limit` decimal(10,2) NOT NULL DEFAULT '21000.00',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_statutory_period` (`period_month`,`period_year`),
  KEY `idx_statutory_period` (`period_year`,`period_month`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `statutory_rules` (`id`, `period_month`, `period_year`, `pf_enabled`, `pf_employee_percent`, `pf_wage_limit`, `esi_enabled`, `esi_employee_percent`, `esi_wage_limit`, `created_at`, `updated_at`) VALUES ('1', '3', '2026', 'Y', '12.00', '15000.00', 'Y', '0.75', '21000.00', '2026-03-24 21:12:38', '2026-03-24 21:12:38');
INSERT INTO `statutory_rules` (`id`, `period_month`, `period_year`, `pf_enabled`, `pf_employee_percent`, `pf_wage_limit`, `esi_enabled`, `esi_employee_percent`, `esi_wage_limit`, `created_at`, `updated_at`) VALUES ('2', '4', '2026', 'Y', '12.00', '15000.00', 'Y', '0.75', '21000.00', '2026-03-24 21:13:04', '2026-03-24 21:13:04');

-- Table: users
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(60) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('Admin','HR','Manager') NOT NULL DEFAULT 'HR',
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `users` (`id`, `full_name`, `username`, `email`, `password_hash`, `role`, `status`, `created_at`, `updated_at`) VALUES ('4', 'admin', 'admin', 'admin@fiitech.in', '$2y$10$7IDxEo4KKMQUdCDTSYoOeecU8/pBpdpcTIs0DJimRMgwznDKyGas.', 'Admin', 'Active', '2026-03-24 16:18:14', '2026-03-24 16:39:38');

SET FOREIGN_KEY_CHECKS=1;
