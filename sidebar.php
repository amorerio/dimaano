<?php $__cur = basename($_SERVER['SCRIPT_NAME']); ?>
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
        <li><a href="dashboard.php">DASHBOARD</a></li>
        <li><a href="dep_pos.php">DEPARTMENT & POSITION</a></li>
        <li><a href="employees.php">EMPLOYEE MANAGEMENT</a></li>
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
        <li><a href="#">REPORTS</a></li>
    </ul>
</div>