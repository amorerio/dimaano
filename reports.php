<?php
// reports.php (NEW FILE) - Reports & Analytics dashboard (KPIs + charts). Reads data only.
require_once __DIR__ . '/helpers.php';
require_login();

$depts  = dept_map($conn);
$closed = db_all($conn, "SELECT * FROM payroll_periods WHERE status = 'Closed' ORDER BY pay_date ASC, id ASC");
$rows   = payroll_rows($conn, $closed);

$tGross = $tNet = $tDed = 0.0;
$perPeriod = []; $byDept = [];
$dedBreak = ['Tardiness' => 0.0, 'Under time' => 0.0, 'Other deductions' => 0.0, 'Loans' => 0.0];
foreach ($rows as $r) {
    $tGross += $r['gross']; $tNet += $r['net']; $tDed += $r['total_ded'];
    $p = $r['period'];
    $pl = date('M d', strtotime($p['start_date'])) . ' - ' . date('M d, Y', strtotime($p['end_date']));
    $perPeriod[$pl] = ($perPeriod[$pl] ?? 0) + $r['net'];
    $dn = $depts[$r['dept_id']] ?? 'Unassigned';
    $byDept[$dn] = ($byDept[$dn] ?? 0) + $r['net'];
    $dedBreak['Tardiness'] += $r['tardiness']; $dedBreak['Under time'] += $r['undertime'];
    $dedBreak['Other deductions'] += $r['other_ded']; $dedBreak['Loans'] += $r['loan'];
}
$perPeriod = array_slice($perPeriod, -12, null, true);
arsort($byDept);

$empCount   = (int)db_all($conn, "SELECT COUNT(*) c FROM employees")[0]['c'];
$openCount  = (int)db_all($conn, "SELECT COUNT(*) c FROM payroll_periods WHERE status = 'Open'")[0]['c'];
$loanKpi    = db_all($conn, "SELECT COUNT(*) c, COALESCE(SUM(balance),0) s FROM employee_loans WHERE balance > 0")[0];

$headcount = [];
foreach (db_all($conn, "SELECT dept_id, COUNT(*) c FROM employees GROUP BY dept_id") as $d) {
    $headcount[$depts[(int)$d['dept_id']] ?? 'Unassigned'] = (int)$d['c'];
}
arsort($headcount);

$loanByType = [];
foreach (db_all($conn, "SELECT t.name, SUM(l.balance) s FROM employee_loans l JOIN loan_types t ON t.id = l.loan_type_id WHERE l.balance > 0 GROUP BY t.id, t.name ORDER BY s DESC") as $r) {
    $loanByType[$r['name']] = (float)$r['s'];
}

function top5($conn, $col, $label) {
    $out = [];
    $sql = "SELECT e.id, e.lname, e.fname, SUM(a.$col) s
              FROM attendance a
              JOIN employees e ON e.id = a.emp_id
              JOIN payroll_periods p ON p.id = a.period_id
             WHERE p.status = 'Closed'
             GROUP BY e.id, e.lname, e.fname HAVING s > 0 ORDER BY s DESC LIMIT 5";
    // Include the employee id so two people with the same name are not merged into one bar.
    foreach (db_all($conn, $sql) as $r) {
        $out[trim($r['lname'] . ', ' . $r['fname']) . ' (#' . (int)$r['id'] . ')'] = (float)$r['s'];
    }
    return $out;
}
// $col is one of three fixed column names chosen in this file, never user input.
$topTardy = top5($conn, 'tardiness_min', 'Tardiness');
$topAbs   = top5($conn, 'absences', 'Absences');
$topOt    = top5($conn, 'overtime_hrs', 'Overtime');

$slips   = count($rows);
$avgNet  = $slips ? $tNet / $slips : 0;
$dedRate = $tGross > 0 ? $tDed / $tGross * 100 : 0;

page_start('Reports & Analytics', 'Reports & Analytics');
?>
<div class="report-links">
    <a href="report_payroll.php">📊 Payroll Register</a>
    <a href="report_payslip.php">🧾 Payslips</a>
    <a href="report_loans.php">💳 Loan Report</a>
    <a href="report_attendance.php">📅 Attendance Summary</a>
</div>

<div class="kpis">
    <div class="kpi"><div class="v"><?php echo $empCount; ?></div><div class="l">Employees</div></div>
    <div class="kpi"><div class="v"><?php echo count($closed); ?> closed / <?php echo $openCount; ?> open</div><div class="l">Payrolls</div></div>
    <div class="kpi"><div class="v">₱<?php echo money($tGross); ?></div><div class="l">Total gross (closed payrolls)</div></div>
    <div class="kpi"><div class="v">₱<?php echo money($tNet); ?></div><div class="l">Total net pay released</div></div>
    <div class="kpi"><div class="v">₱<?php echo money($avgNet); ?></div><div class="l">Average net pay per payslip</div></div>
    <div class="kpi"><div class="v"><?php echo number_format($dedRate, 1); ?>%</div><div class="l">Deductions as % of gross</div></div>
    <div class="kpi"><div class="v"><?php echo (int)$loanKpi['c']; ?> loans</div><div class="l">Active loans</div></div>
    <div class="kpi"><div class="v">₱<?php echo money($loanKpi['s']); ?></div><div class="l">Outstanding loan balance</div></div>
</div>
<?php if (!$closed) { echo '<p style="color:#856404;background:#fff3cd;padding:10px;border-radius:6px">Payroll charts fill in once at least one payroll is <b>closed</b> (Payroll → View → Close Payroll).</p>'; } ?>

<div class="charts">
    <?php
    bar_chart('Net pay per payroll (last 12 closed)', $perPeriod);
    bar_chart('Net pay by department (closed payrolls)', $byDept);
    bar_chart('Deductions breakdown (closed payrolls)', $dedBreak);
    bar_chart('Outstanding loan balance by loan type', $loanByType);
    bar_chart('Employees per department', $headcount, '', 0);
    bar_chart('Top 5 - tardiness (minutes)', $topTardy, '', 0);
    bar_chart('Top 5 - absences (days)', $topAbs, '', 2);
    bar_chart('Top 5 - overtime (hours)', $topOt, '', 2);
    ?>
</div>
<?php page_end(); ?>