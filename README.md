# LCC Payroll System — setup

## Files in this folder
- Core: `index.php`, `dashboard.php`, `db.php`, `helpers.php`, `sidebar.php`, `style.css`
- Employee records: `employees.php`, `manage_employees.php`, `fetch_employee.php`
- Departments/positions: `dep_pos.php`, `manage_dep_pos.php`
- Loans: `loan_type.php`, `loan.php`
- Payroll: `payroll_period.php`, `attendance.php`, `inc_dec.php`, `payroll_view.php`
- Reports: `reports.php`, `report_payroll.php`, `report_payslip.php`, `report_loans.php`, `report_attendance.php`
- SQL: `payroll.sql` (base database + sample data), `create_tables.sql` (optional legacy helper), `migrations/001_payroll_modules.sql` (required for the new modules)

## First-time setup (XAMPP)
1. Start Apache and MySQL in XAMPP.
2. Back up your existing database: phpMyAdmin → `payroll` → Export → Quick → SQL.
3. phpMyAdmin → SQL tab → import **`payroll.sql`**. It creates the database and the base tables.
   - If you already have a database, skip this and keep your existing tables.
4. Import **`migrations/001_payroll_modules.sql`**. It creates the 7 tables used by Loans, Payroll, Attendance and Reports. It is safe to run more than once.
   - `create_tables.sql` is only needed for very old databases; `payroll.sql` already creates those four tables. It is also safe to re-run.
5. Open `index.php` and log in with `admin` / `admin123`. **Change this password** in the `users` table (or create a hash with `password_hash()`) before exposing the app to anyone.
6. In Employee Management, make sure each employee has a department, position, and monthly/daily/hourly rates. Payroll rows with a zero rate will produce zero values.

## Suggested workflow
1. Type of Loans → Employee Loans (optional).
2. Employees' Payroll → add a payroll period (start ≤ end ≤ pay date).
3. Attendance → record days, tardiness, undertime and overtime for that period.
4. Other Income & Deduction → add any extra earnings/deductions.
5. View payroll → review the preview → Close Payroll.
   - Closing posts loan deductions (capped at net pay), reduces loan balances and locks the period.
6. Reports → Analytics, Payroll Register, Payslips, Loan Report, Attendance Summary. Reports support print and CSV export.

## Notes
- Passwords are stored as bcrypt hashes. Plaintext rows from older installs are upgraded automatically on the next successful login.
- Employee portal passwords are never shown in the admin UI; leaving the password field blank while editing keeps the current password.
- Photo uploads accept JPG/PNG/GIF/WEBP up to 2 MB. Uploaded files in `images/` are not tracked by git.
- All write actions require a logged-in admin and a valid CSRF token.
