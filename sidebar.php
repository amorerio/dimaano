<?php
// On Vercel all requests go through api/index.php, so use the requested URL
// instead of SCRIPT_NAME to work out which sidebar item is active.
$__path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$__cur = basename((string)$__path);
if ($__cur === '' || $__cur === 'api' || $__cur === 'index.php') { $__cur = 'index.php'; }
?>
<style>
    .sidebar-menu details summary { padding: 15px 25px; color: #cbd5e0; font-size: 14px; font-weight: 500; cursor: pointer; list-style: none; }
    .sidebar-menu details summary::-webkit-details-marker { display: none; }
    .sidebar-menu details summary::after { content: " \25BE"; }
    .sidebar-menu details summary:hover { background: rgba(255,255,255,0.1); color: #FFCC00; }
    .sidebar-menu details a { padding: 12px 25px 12px 45px; font-size: 13px; }
    .sidebar-menu a.current { color: #FFCC00; background: rgba(255,255,255,0.08); }
</style>
<div class="sidebar">
    <div class="sidebar-header">
        <img src="lcc.png" class="sidebar-logo">
        <h2 style="color: #FFCC00; margin: 0; font-size: 18px;">LCC ADMIN</h2>
    </div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php" class="<?php echo $__cur === 'dashboard.php' ? 'current' : ''; ?>">DASHBOARD</a></li>
        <li><a href="dep_pos.php" class="<?php echo in_array($__cur, ['dep_pos.php', 'manage_dep_pos.php']) ? 'current' : ''; ?>">DEPARTMENT & POSITION</a></li>
        <li><a href="employees.php" class="<?php echo in_array($__cur, ['employees.php', 'manage_employees.php', 'fetch_employee.php']) ? 'current' : ''; ?>">EMPLOYEE MANAGEMENT</a></li>
        <li>
            <details <?php echo in_array($__cur, ['loan.php','loan_type.php']) ? 'open' : ''; ?>>
                <summary>LOANS</summary>
                <a href="loan.php" class="<?php echo $__cur === 'loan.php' ? 'current' : ''; ?>">Employee Loans</a>
                <a href="loan_type.php" class="<?php echo $__cur === 'loan_type.php' ? 'current' : ''; ?>">Type of Loans</a>
            </details>
        </li>
        <li>
            <details <?php echo in_array($__cur, ['payroll_period.php','payroll_view.php','attendance.php','inc_dec.php']) ? 'open' : ''; ?>>
                <summary>PAYROLL</summary>
                <a href="payroll_period.php" class="<?php echo in_array($__cur, ['payroll_period.php','payroll_view.php']) ? 'current' : ''; ?>">Employees' Payroll</a>
                <a href="attendance.php" class="<?php echo $__cur === 'attendance.php' ? 'current' : ''; ?>">Attendance</a>
                <a href="inc_dec.php" class="<?php echo $__cur === 'inc_dec.php' ? 'current' : ''; ?>">Other Income & Deduction</a>
            </details>
        </li>
        <li>
            <details <?php echo in_array($__cur, ['reports.php','report_payroll.php','report_payslip.php','report_loans.php','report_attendance.php']) ? 'open' : ''; ?>>
                <summary>REPORTS</summary>
                <a href="reports.php" class="<?php echo $__cur === 'reports.php' ? 'current' : ''; ?>">Analytics Dashboard</a>
                <a href="report_payroll.php" class="<?php echo $__cur === 'report_payroll.php' ? 'current' : ''; ?>">Payroll Register</a>
                <a href="report_payslip.php" class="<?php echo $__cur === 'report_payslip.php' ? 'current' : ''; ?>">Payslips</a>
                <a href="report_loans.php" class="<?php echo $__cur === 'report_loans.php' ? 'current' : ''; ?>">Loan Report</a>
                <a href="report_attendance.php" class="<?php echo $__cur === 'report_attendance.php' ? 'current' : ''; ?>">Attendance Summary</a>
            </details>
        </li>
    </ul>
</div>