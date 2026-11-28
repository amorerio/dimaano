-- Optional helper script for the four employee detail tables.
-- payroll.sql already creates these tables (with keys and constraints), so this file is
-- normally not needed. It is kept for older databases and is safe to run more than once.
-- Foreign keys are added only when the `employees` table exists and the key is missing.

CREATE TABLE IF NOT EXISTS employee_emergency (
    id INT NOT NULL AUTO_INCREMENT,
    emp_id INT NOT NULL,
    name VARCHAR(100) DEFAULT NULL,
    relation VARCHAR(50) DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    contact VARCHAR(20) DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_emergency_emp (emp_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS employee_dependents (
    id INT NOT NULL AUTO_INCREMENT,
    emp_id INT NOT NULL,
    name VARCHAR(100) DEFAULT NULL,
    birthdate DATE DEFAULT NULL,
    relation VARCHAR(50) DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_dependent_emp (emp_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS employee_education (
    id INT NOT NULL AUTO_INCREMENT,
    emp_id INT NOT NULL,
    school_name VARCHAR(150) DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    school_year VARCHAR(20) DEFAULT NULL,
    level VARCHAR(50) DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_education_emp (emp_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS employee_references (
    id INT NOT NULL AUTO_INCREMENT,
    emp_id INT NOT NULL,
    name VARCHAR(100) DEFAULT NULL,
    occupation VARCHAR(100) DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    contact VARCHAR(20) DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_reference_emp (emp_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add each foreign key only if `employees` exists and the key is not already present.
SET @has_employees = (SELECT COUNT(*) FROM information_schema.TABLES
                      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employees');

SET @sql = IF(@has_employees AND NOT EXISTS (
    SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employee_emergency' AND CONSTRAINT_NAME = 'fk_emergency_emp'),
    'ALTER TABLE employee_emergency ADD CONSTRAINT fk_emergency_emp FOREIGN KEY (emp_id) REFERENCES employees (id)',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(@has_employees AND NOT EXISTS (
    SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employee_dependents' AND CONSTRAINT_NAME = 'fk_dependent_emp'),
    'ALTER TABLE employee_dependents ADD CONSTRAINT fk_dependent_emp FOREIGN KEY (emp_id) REFERENCES employees (id)',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(@has_employees AND NOT EXISTS (
    SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employee_education' AND CONSTRAINT_NAME = 'fk_education_emp'),
    'ALTER TABLE employee_education ADD CONSTRAINT fk_education_emp FOREIGN KEY (emp_id) REFERENCES employees (id)',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(@has_employees AND NOT EXISTS (
    SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employee_references' AND CONSTRAINT_NAME = 'fk_reference_emp'),
    'ALTER TABLE employee_references ADD CONSTRAINT fk_reference_emp FOREIGN KEY (emp_id) REFERENCES employees (id)',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
