<?php

$host = 'localhost';
$port = 3306;
$username = 'payroll';
$password = 'sCnn@UTwf8l9x3!a';
$dbname = 'payroll';

try {
    $conn = new PDO("mysql:host=$host;port=$port", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create database
    $conn->exec("CREATE DATABASE IF NOT EXISTS $dbname");
    echo "✓ Database '$dbname' created successfully.\n";

    // Select the database
    $conn->exec("USE $dbname");

    // Create tables
    $sql = "
    CREATE TABLE IF NOT EXISTS employees (
        id INT PRIMARY KEY AUTO_INCREMENT,
        employee_code VARCHAR(50) UNIQUE NOT NULL,
        name VARCHAR(100) NOT NULL,
        gender ENUM('Male', 'Female', 'Other') NOT NULL,
        mobile VARCHAR(15) NOT NULL,
        dob DATE NOT NULL,
        doj DATE NOT NULL,
        branch VARCHAR(100) NOT NULL,
        department VARCHAR(100) NOT NULL,
        designation VARCHAR(100) NOT NULL,
        salary_receiving_mode ENUM('Bank', 'Cash') NOT NULL DEFAULT 'Bank',
        photo LONGBLOB,
        address TEXT,
        aadhar_no VARCHAR(20) UNIQUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS employee_benefits (
        id INT PRIMARY KEY AUTO_INCREMENT,
        employee_id INT NOT NULL,
        pf_eligible VARCHAR(1) DEFAULT 'N',
        esi_eligible VARCHAR(1) DEFAULT 'N',
        uan_no VARCHAR(20),
        esi_no VARCHAR(20),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS employee_bank_details (
        id INT PRIMARY KEY AUTO_INCREMENT,
        employee_id INT NOT NULL,
        bank_name VARCHAR(100) NOT NULL,
        bank_branch VARCHAR(100) NOT NULL,
        account_number VARCHAR(30) UNIQUE NOT NULL,
        account_holder_name VARCHAR(100) NOT NULL,
        ifsc_code VARCHAR(15) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS salary_structures (
        id INT PRIMARY KEY AUTO_INCREMENT,
        employee_id INT NOT NULL,
        basic DECIMAL(10, 2) NOT NULL DEFAULT 0,
        da DECIMAL(10, 2) DEFAULT 0,
        hra DECIMAL(10, 2) DEFAULT 0,
        w_allowance DECIMAL(10, 2) DEFAULT 0,
        incentive DECIMAL(10, 2) DEFAULT 0,
        bonus DECIMAL(10, 2) DEFAULT 0,
        others DECIMAL(10, 2) DEFAULT 0,
        effective_from DATE NOT NULL,
        effective_to DATE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS salary_deductions (
        id INT PRIMARY KEY AUTO_INCREMENT,
        employee_id INT NOT NULL,
        pf DECIMAL(10, 2) DEFAULT 0,
        esi DECIMAL(10, 2) DEFAULT 0,
        advance DECIMAL(10, 2) DEFAULT 0,
        others DECIMAL(10, 2) DEFAULT 0,
        effective_from DATE NOT NULL,
        effective_to DATE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS employee_loans (
        id INT PRIMARY KEY AUTO_INCREMENT,
        employee_id INT NOT NULL,
        loan_name VARCHAR(120) NOT NULL DEFAULT 'Employee Loan',
        principal_amount DECIMAL(12, 2) NOT NULL DEFAULT 0,
        emi_amount DECIMAL(10, 2) NOT NULL DEFAULT 0,
        start_month TINYINT NOT NULL,
        start_year SMALLINT NOT NULL,
        status ENUM('Active', 'Closed') NOT NULL DEFAULT 'Active',
        closed_at DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_employee_loan (employee_id, status),
        FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS employee_loan_ledger (
        id INT PRIMARY KEY AUTO_INCREMENT,
        loan_id INT NOT NULL,
        employee_id INT NOT NULL,
        month TINYINT NOT NULL,
        year SMALLINT NOT NULL,
        scheduled_emi DECIMAL(10, 2) NOT NULL DEFAULT 0,
        override_emi DECIMAL(10, 2) NULL,
        skip_deduction TINYINT(1) NOT NULL DEFAULT 0,
        deducted_amount DECIMAL(10, 2) NOT NULL DEFAULT 0,
        deduction_status ENUM('Pending', 'Deducted', 'Skipped') NOT NULL DEFAULT 'Pending',
        remarks VARCHAR(255) NULL,
        payroll_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_loan_period (loan_id, month, year),
        INDEX idx_employee_period (employee_id, year, month),
        FOREIGN KEY (loan_id) REFERENCES employee_loans(id) ON DELETE CASCADE,
        FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS payrolls (
        id INT PRIMARY KEY AUTO_INCREMENT,
        employee_id INT NOT NULL,
        month INT NOT NULL,
        year INT NOT NULL,
        gross_salary DECIMAL(10, 2),
        total_deductions DECIMAL(10, 2),
        net_salary DECIMAL(10, 2),
        status ENUM('Draft', 'Processed', 'Submitted') DEFAULT 'Draft',
        processed_by VARCHAR(100),
        processed_at TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY (employee_id, month, year),
        FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS attendance_records (
        id INT PRIMARY KEY AUTO_INCREMENT,
        employee_id INT NOT NULL,
        attendance_date DATE NOT NULL,
        status ENUM('Present', 'Absent', 'Half Day', 'Leave') NOT NULL DEFAULT 'Present',
        in_time TIME NULL,
        out_time TIME NULL,
        remarks VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_employee_date (employee_id, attendance_date),
        FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS users (
        id INT PRIMARY KEY AUTO_INCREMENT,
        full_name VARCHAR(100) NOT NULL,
        username VARCHAR(60) NOT NULL UNIQUE,
        email VARCHAR(120) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('Admin', 'HR', 'Manager') NOT NULL DEFAULT 'HR',
        status ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS master_branches (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL UNIQUE,
        code_prefix VARCHAR(20) NULL UNIQUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS master_departments (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL UNIQUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS master_designations (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL UNIQUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS statutory_rules (
        id INT PRIMARY KEY AUTO_INCREMENT,
        period_month TINYINT NOT NULL,
        period_year SMALLINT NOT NULL,
        pf_enabled ENUM('Y', 'N') NOT NULL DEFAULT 'Y',
        pf_employee_percent DECIMAL(5,2) NOT NULL DEFAULT 12.00,
        pf_wage_limit DECIMAL(10,2) NOT NULL DEFAULT 15000.00,
        pf_component_config JSON,
        esi_enabled ENUM('Y', 'N') NOT NULL DEFAULT 'Y',
        esi_employee_percent DECIMAL(5,2) NOT NULL DEFAULT 0.75,
        esi_wage_limit DECIMAL(10,2) NOT NULL DEFAULT 21000.00,
        esi_component_config JSON,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_statutory_period (period_month, period_year),
        INDEX idx_statutory_period (period_year, period_month)
    );

    CREATE TABLE IF NOT EXISTS audit_logs (
        id BIGINT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NULL,
        user_name VARCHAR(120) NULL,
        user_role VARCHAR(40) NULL,
        module VARCHAR(80) NOT NULL,
        action VARCHAR(80) NOT NULL,
        entity_type VARCHAR(80) NOT NULL,
        entity_id VARCHAR(80) NULL,
        description VARCHAR(255) NULL,
        old_values LONGTEXT NULL,
        new_values LONGTEXT NULL,
        metadata LONGTEXT NULL,
        ip_address VARCHAR(45) NULL,
        user_agent VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_audit_user (user_id),
        INDEX idx_audit_module (module),
        INDEX idx_audit_entity (entity_type, entity_id),
        INDEX idx_audit_created (created_at)
    );

    CREATE TABLE IF NOT EXISTS company_profile (
        id INT PRIMARY KEY AUTO_INCREMENT,
        company_name VARCHAR(150) NOT NULL DEFAULT 'Company Name',
        company_address TEXT NOT NULL,
        company_phone VARCHAR(30) NULL,
        company_email VARCHAR(120) NULL,
        company_website VARCHAR(120) NULL,
        company_logo VARCHAR(255) NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    );
    ";

    $conn->exec($sql);
    echo "✓ All tables created successfully.\n";

    // Insert test admin user if not exists
    $testUser = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $testUser->execute(['admin']);
    
    if (!$testUser->fetch()) {
        $defaultPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $insert = $conn->prepare("
            INSERT INTO users (full_name, username, email, password_hash, role, status)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $insert->execute([
            'System Admin',
            'admin',
            'admin@payroll.local',
            $defaultPassword,
            'Admin',
            'Active'
        ]);
        echo "✓ Test admin user created (username: admin, password: admin123)\n";
    }

    // Insert default company profile row if not exists
    $companyProfileCheck = $conn->query("SELECT id FROM company_profile ORDER BY id ASC LIMIT 1");
    if (!$companyProfileCheck->fetch(PDO::FETCH_ASSOC)) {
        $insertCompany = $conn->prepare("
            INSERT INTO company_profile (company_name, company_address, company_phone, company_email, company_website, company_logo)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $insertCompany->execute([
            'First idea infotech',
            'chinnalapatti dindigul',
            '9894477819',
            'dinesh.v@fiitech.in',
            '',
            null
        ]);
        echo "✓ Default company profile created.\n";
    }

    echo "✓ Database setup completed!\n";

} catch(PDOException $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}

?>