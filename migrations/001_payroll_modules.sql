-- 001_payroll_modules.sql
-- Creates the tables used by the Loans, Payroll, Attendance and Reports modules.
-- Import this AFTER payroll.sql (employees/departments must already exist).
-- Safe to run more than once: every CREATE uses IF NOT EXISTS.

SET FOREIGN_KEY_CHECKS = 0;

-- Payroll periods -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS payroll_periods (
    id INT NOT NULL AUTO_INCREMENT,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    pay_date DATE NOT NULL,
    status ENUM('Open', 'Closed') NOT NULL DEFAULT 'Open',
    closed_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payroll_period_dates (start_date, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Loan types ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS loan_types (
    id INT NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_loan_type_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Employee loans ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS employee_loans (
    id INT NOT NULL AUTO_INCREMENT,
    emp_id INT NOT NULL,
    loan_type_id INT NOT NULL,
    loan_date DATE NOT NULL,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    deduction_per_payroll DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    balance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    PRIMARY KEY (id),
    KEY idx_loan_employee (emp_id),
    KEY idx_loan_type (loan_type_id),
    CONSTRAINT fk_loan_employee FOREIGN KEY (emp_id) REFERENCES employees (id),
    CONSTRAINT fk_loan_type FOREIGN KEY (loan_type_id) REFERENCES loan_types (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Loan payments posted when a payroll is closed -----------------------------
CREATE TABLE IF NOT EXISTS loan_payments (
    id INT NOT NULL AUTO_INCREMENT,
    loan_id INT NOT NULL,
    period_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    paid_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_loan_payment (loan_id, period_id),
    KEY idx_payment_period (period_id),
    CONSTRAINT fk_payment_loan FOREIGN KEY (loan_id) REFERENCES employee_loans (id),
    CONSTRAINT fk_payment_period FOREIGN KEY (period_id) REFERENCES payroll_periods (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Attendance ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS attendance (
    id INT NOT NULL AUTO_INCREMENT,
    period_id INT NOT NULL,
    emp_id INT NOT NULL,
    days_present DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    absences DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    tardiness_min INT NOT NULL DEFAULT 0,
    undertime_min INT NOT NULL DEFAULT 0,
    overtime_hrs DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    PRIMARY KEY (id),
    UNIQUE KEY uq_attendance_period_employee (period_id, emp_id),
    KEY idx_attendance_employee (emp_id),
    CONSTRAINT fk_attendance_period FOREIGN KEY (period_id) REFERENCES payroll_periods (id),
    CONSTRAINT fk_attendance_employee FOREIGN KEY (emp_id) REFERENCES employees (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Other income --------------------------------------------------------------
CREATE TABLE IF NOT EXISTS other_income (
    id INT NOT NULL AUTO_INCREMENT,
    period_id INT NOT NULL,
    emp_id INT NOT NULL,
    income_type VARCHAR(100) NOT NULL,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    PRIMARY KEY (id),
    KEY idx_income_period (period_id),
    KEY idx_income_employee (emp_id),
    CONSTRAINT fk_income_period FOREIGN KEY (period_id) REFERENCES payroll_periods (id),
    CONSTRAINT fk_income_employee FOREIGN KEY (emp_id) REFERENCES employees (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Other deductions ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS other_deductions (
    id INT NOT NULL AUTO_INCREMENT,
    period_id INT NOT NULL,
    emp_id INT NOT NULL,
    deduction_type VARCHAR(100) NOT NULL,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    PRIMARY KEY (id),
    KEY idx_deduction_period (period_id),
    KEY idx_deduction_employee (emp_id),
    CONSTRAINT fk_deduction_period FOREIGN KEY (period_id) REFERENCES payroll_periods (id),
    CONSTRAINT fk_deduction_employee FOREIGN KEY (emp_id) REFERENCES employees (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET FOREIGN_KEY_CHECKS = 1;
