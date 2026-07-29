# Payroll Management System

A comprehensive payroll management system built with PHP, MySQL, AJAX, and Kafka integration for processing employee payrolls efficiently.

## Features

### Employee Management
- Add, edit, delete, and view employee records
- Store comprehensive employee details including:
  - Personal Information (name, gender, DOB, contact details)
  - Professional Information (designation, department, branch)
  - Document Information (Aadhar No)
  - Address

### Benefits Management
- PF (Provident Fund) eligibility and UAN number
- ESI (Employee State Insurance) eligibility and ESI number

### Bank Details
- Bank name, branch, account number
- Account holder name and IFSC code

### Salary Management
- **Salary Components:**
  - Basic salary
  - Dearness Allowance (DA)
  - House Rent Allowance (HRA)
  - Washing Allowance
  - Incentive
  - Bonus
  - Other allowances

- **Salary Deductions:**
  - PF deduction
  - ESI deduction
  - Advance payment
  - Other deductions

### Payroll Processing
- Calculate gross and net salary automatically
- Process payroll for individual employees or monthly batches
- Track payroll status (Draft, Processed, Submitted)
- View complete payroll history

### Reports
- **Payroll Report:** Detailed payroll breakdown by month/year
- **Salary Structure Report:** Current salary structure for all employees
- **Employee Report:** Complete employee directory
- **Monthly Summary:** Total salary statistics
- Export reports to CSV
- Print reports

### Kafka Integration
- Publish payroll events to Kafka topics
- Consume and process payroll events asynchronously
- Event logging and tracking
- Fallback to file-based logging if Kafka unavailable

## Project Structure

```
payroll-management-system/
├── src/
│   ├── ajax/
│   │   ├── getEmployees.php
│   │   ├── processPayroll.php
│   │   └── generateReport.php
│   ├── config/
│   │   └── database.php
│   ├── controllers/
│   │   ├── EmployeeController.php
│   │   ├── PayrollController.php
│   │   └── ReportController.php
│   ├── kafka/
│   │   ├── PayrollProducer.php
│   │   └── PayrollConsumer.php
│   ├── models/
│   │   ├── Database.php
│   │   ├── Employee.php
│   │   └── Payroll.php
│   └── views/
│       ├── employees.php
│       ├── payroll.php
│       └── reports.php
├── public/
│   ├── index.php
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── app.js
├── logs/
│   ├── kafka_events.log
│   └── consumer_events.log
├── setup.php
├── composer.json
└── README.md
```

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Composer (optional)

### Setup Steps

1. **Clone/Download the project**
   ```bash
   cd payroll-management-system
   ```

2. **Create the database and tables**
   ```bash
   php setup.php
   ```

3. **Start the PHP built-in server**
   ```bash
   php -S localhost:8000 -t public
   ```

4. **Access the application**
   Open your browser and navigate to:
   ```
   http://localhost:8000
   ```

## Database Schema

### Tables

1. **employees** - Store employee basic information
2. **employee_benefits** - PF and ESI eligibility details
3. **employee_bank_details** - Bank account information
4. **salary_structures** - Salary components (effective dated)
5. **salary_deductions** - Deduction components (effective dated)
6. **payrolls** - Processed payroll records

## API Endpoints

### Employee AJAX Endpoints (`/ajax/getEmployees.php`)

- `action=getAll` - Get all employees
- `action=getById&id=X` - Get employee by ID
- `action=create` - Create new employee (POST)
- `action=update&id=X` - Update employee (POST)
- `action=delete&id=X` - Delete employee
- `action=setBenefits&employee_id=X` - Set employee benefits (POST)
- `action=setBankDetails&employee_id=X` - Set bank details (POST)

### Payroll AJAX Endpoints (`/ajax/processPayroll.php`)

- `action=setSalaryStructure&employee_id=X` - Set salary structure (POST)
- `action=setSalaryDeductions&employee_id=X` - Set deductions (POST)
- `action=calculate&employee_id=X&month=M&year=Y` - Calculate payroll
- `action=process&employee_id=X&month=M&year=Y` - Process payroll (POST)
- `action=getPayroll&employee_id=X&month=M&year=Y` - Get payroll record
- `action=getByMonth&month=M&year=Y` - Get payroll by month

### Report AJAX Endpoints (`/ajax/generateReport.php`)

- `action=payrollReport&month=M&year=Y` - Generate payroll report
- `action=salaryStructureReport` - Generate salary structure report
- `action=employeeReport` - Generate employee directory report
- `action=payrollSummary&month=M&year=Y` - Generate payroll summary

## Features Overview

### Employee Management Tab
- View all employees in a table
- Add new employees with complete information
- Edit existing employee records
- Delete employees
- Manage employee benefits and bank details
- Set salary structure

### Payroll Tab
- Select employee and month/year
- View calculated salary components
- View calculated deductions
- Confirm and process payroll
- View payroll history filtered by month

### Reports Tab
- Generate comprehensive payroll reports
- Generate salary structure reports
- Generate employee directory reports
- Export data to CSV
- Print reports

## Kafka Integration

### PayrollProducer
Located in `src/kafka/PayrollProducer.php`

Publishes events:
- Employee creation
- Payroll processing
- Salary structure updates

```php
$producer = new PayrollProducer();
$producer->publishPayrollProcessEvent($month, $year, $count);
```

### PayrollConsumer
Located in `src/kafka/PayrollConsumer.php`

Consumes and processes events asynchronously:
- Process monthly payroll for all employees
- Update salary structures
- Log events for audit trail

Run consumer:
```bash
php src/kafka/PayrollConsumer.php
```

## Database Credentials

```
Host: localhost
Port: 3306
Username: payroll
Password: sCnn@UTwf8l9x3!a
Database: payroll
```

## File Uploads
Currently, photo uploads are stored as BLOB in the database. You can modify `Employee.php` to save photos to disk instead.

## Logging
- Kafka events logged to: `logs/kafka_events.log`
- Consumer events logged to: `logs/consumer_events.log`

## Security Considerations

1. Use prepared statements (implemented via PDO)
2. Add authentication/authorization layer
3. Validate and sanitize all inputs
4. Use HTTPS in production
5. Store sensitive data securely
6. Implement CSRF protection
7. Add role-based access control

## Future Enhancements

- User authentication and authorization
- Multiple salary revisions per employee
- Leave management integration
- Tax calculation and compliance
- Salary slip generation and email
- Mobile app integration
- Advanced reporting with filters
- Batch import/export employee data
- Workflow approval system

## Support

For issues or questions, please contact the development team.

## License

MIT License - See LICENSE file for details
