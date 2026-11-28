<?php
// report_payroll.php (NEW FILE) - Payroll Register: one or all closed payrolls, filter by department, print, CSV.
require_once __DIR__ . '/helpers.php';
require_login();

$depts      = dept_map($conn);
$periodsAll = db_all($conn, "SELECT * FROM payroll_periods ORDER BY pay_date DESC, id DESC");
$sel  = $_GET['period'] ?? 'all';
$dsel = $_GET['dept'] ?? '';

$periods = [];
foreach ($periodsAll as $p) {
    if ($sel === 'all' ? $p['status'] === 'Closed' : (int)$p['id'] === (int)$sel) { $periods[] = $p; }
}

$rows = [];
foreach (payroll_rows($conn, $periods) as $r) {
    $dn = $depts[$r['dept_id']] ?? 'Unassigned';
    if ($dsel === 'none' && $dn !== 'Unassigned') { continue; }
    if ($dsel !== '' && $dsel !== 'none' && (int)$dsel !== $r['dept_id']) { continue; }
    $r['dept'] = $dn;
    $rows[] = $r;
}

if (($_GET['export'] ?? '') === 'csv') {
    $out = [];
    foreach ($rows as $r) {
        $out[] = [$r['period']['start_date'], $r['period']['end_date'], $r['period']['pay_date'], $r['period']['status'],
                  $r['emp_no'], $r['name'], $r['dept'], $r['days'], $r['basic'], $r['ot'], $r['other_income'], $r['gross'],
                  $r['tardiness'], $r['undertime'], $r['other_ded'], $r['loan'], $r['total_ded'], $r['net']];
    }
    csv_download('payroll_register.csv',
        ['Start Date', 'End Date', 'Pay Date', 'Status', 'Emp No', 'Employee', 'Department', 'Days', 'Basic', 'Overtime', 'Other Income', 'Gross',
         'Tardiness', 'Under Time', 'Other Deductions', 'Loan', 'Total Deductions', 'Net Pay'], $out);
}

$tg = $td = $tn = 0.0;
foreach ($rows as $r) { $tg += $r['gross']; $td += $r['total_ded']; $tn += $r['net']; }

page_start('Payroll Register', 'Payroll Register');
$qs = http_build_query(['period' => $sel, 'dept' => $dsel, 'export' => 'csv']);
?>
<form method="GET" class="filters">
    <div><label>Payroll</label>
        <select name="period">
            <option value="all" <?php echo $sel === 'all' ? 'selected' : ''; ?>>All closed payrolls</option>
            <?php foreach ($periodsAll as $p) { ?>
                <option value="<?php echo (int)$p['id']; ?>" <?php echo ($sel !== 'all' && (int)$sel === (int)$p['id']) ? 'selected' : ''; ?>><?php echo h(period_label($p) . ' - ' . $p['status']); ?></option>
            <?php } ?>
        </select></div>
    <div><label>Department</label>
        <select name="dept">
            <option value="">All departments</option>
            <?php foreach ($depts as $did => $dn) { ?>
                <option value="<?php echo (int)$did; ?>" <?php echo ($dsel !== '' && $dsel === (string)$did) ? 'selected' : ''; ?>><?php echo h($dn); ?></option>
            <?php } ?>
            <option value="none" <?php echo $dsel === 'none' ? 'selected' : ''; ?>>Unassigned</option>
        </select></div>
    <button type="submit" class="btn-yellow">Generate</button>
    <a class="btn-gray" style="text-decoration:none" href="?<?php echo h($qs); ?>">⬇ CSV</a>
    <button type="button" class="btn-gray" onclick="window.print()">🖨️ Print</button>
</form>
<div class="content-card" id="printArea"><div class="card-body">
    <h3 style="margin-top:0">Payroll Register</h3>
    <p style="color:#555">Employees: <?php echo count($rows); ?> payslip(s)<?php if ($sel !== 'all') { foreach ($periods as $p) { echo ' | Payroll ' . h(period_label($p)) . ' (' . h($p['status']) . ')'; } } else { echo ' | All closed payrolls'; } ?></p>
    <div style="overflow-x:auto">
    <table>
        <thead><tr><th>PAY DATE</th><th>EMP NO</th><th>EMPLOYEE</th><th>DEPARTMENT</th><th class="right">GROSS (₱)</th><th class="right">DEDUCTIONS (₱)</th><th class="right">NET PAY (₱)</th></tr></thead>
        <tbody>
        <?php if (!$rows) { echo '<tr><td colspan="7" style="text-align:center">No payroll data for the selected filters.</td></tr>'; } ?>
        <?php foreach ($rows as $r) { ?>
            <tr>
                <td><?php echo h(fmt_date($r['period']['pay_date'])); ?></td>
                <td><?php echo h($r['emp_no']); ?></td>
                <td><?php echo h($r['name']); ?></td>
                <td><?php echo h($r['dept']); ?></td>
                <td class="right"><?php echo money($r['gross']); ?></td>
                <td class="right"><?php echo money($r['total_ded']); ?></td>
                <td class="right"><b><?php echo money($r['net']); ?></b></td>
            </tr>
        <?php } ?>
        </tbody>
        <?php if ($rows) { ?><tfoot><tr><th colspan="4" class="right">TOTAL</th><th class="right"><?php echo money($tg); ?></th><th class="right"><?php echo money($td); ?></th><th class="right"><?php echo money($tn); ?></th></tr></tfoot><?php } ?>
    </table>
    </div>
    <p style="color:#777;font-size:12px">Open payrolls are previews: loan deductions are only final once the payroll is closed.</p>
</div></div>
<?php page_end(); ?>