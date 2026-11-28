<?php
// report_payslip.php (NEW FILE) - printable payslips for one payroll (one employee or all).
require_once __DIR__ . '/helpers.php';
require_login();

$periodsAll = db_all($conn, "SELECT * FROM payroll_periods ORDER BY pay_date DESC, id DESC");
$pid = isset($_GET['period']) ? (int)$_GET['period'] : ($periodsAll ? (int)$periodsAll[0]['id'] : 0);
$esel = (int)($_GET['emp'] ?? 0);

$period = null;
foreach ($periodsAll as $p) { if ((int)$p['id'] === $pid) { $period = $p; } }

$calc = []; $empOpts = []; $incItems = []; $dedItems = [];
if ($period) {
    $closed = $period['status'] === 'Closed';
    $calc = compute_payroll($conn, $pid, $closed);
    foreach ($calc as $c) { $empOpts[$c['emp_id']] = $c['name'] . ' (' . $c['emp_no'] . ')'; }
    foreach (db_all($conn, "SELECT emp_id, income_type t, amount FROM other_income WHERE period_id = ? ORDER BY id", 'i', [$pid]) as $r) { $incItems[(int)$r['emp_id']][] = $r; }
    foreach (db_all($conn, "SELECT emp_id, deduction_type t, amount FROM other_deductions WHERE period_id = ? ORDER BY id", 'i', [$pid]) as $r) { $dedItems[(int)$r['emp_id']][] = $r; }
    if ($esel > 0) { $calc = array_values(array_filter($calc, function ($c) use ($esel) { return $c['emp_id'] === $esel; })); }
}

page_start('Payslips', 'Payslips');
?>
<form method="GET" class="filters">
    <div><label>Payroll</label>
        <select name="period" onchange="this.form.emp.value='';this.form.submit()">
            <?php foreach ($periodsAll as $p) { ?>
                <option value="<?php echo (int)$p['id']; ?>" <?php echo (int)$p['id'] === $pid ? 'selected' : ''; ?>><?php echo h(period_label($p) . ' - ' . $p['status']); ?></option>
            <?php } ?>
        </select></div>
    <div><label>Employee</label>
        <select name="emp">
            <option value="0">All employees in this payroll</option>
            <?php foreach ($empOpts as $eid => $lbl) { ?>
                <option value="<?php echo (int)$eid; ?>" <?php echo $eid === $esel ? 'selected' : ''; ?>><?php echo h($lbl); ?></option>
            <?php } ?>
        </select></div>
    <button type="submit" class="btn-yellow">Generate</button>
    <button type="button" class="btn-gray" onclick="window.print()">🖨️ Print</button>
</form>
<?php if (!$period) { echo '<p>No payroll found. <a href="payroll_period.php">Add a payroll first</a>.</p>'; } ?>
<?php if ($period && !$calc) { echo '<p>No attendance recorded for this payroll yet, so there are no payslips.</p>'; } ?>
<div id="printArea">
<?php foreach ($calc as $c) { $eid = $c['emp_id']; ?>
    <div class="payslip">
        <div style="text-align:center"><b>LCC PAYROLL - PAYSLIP</b><br>
            Payroll period: <?php echo h(fmt_date($period['start_date']) . ' - ' . fmt_date($period['end_date'])); ?> &nbsp;|&nbsp; Pay date: <?php echo h(fmt_date($period['pay_date'])); ?>
            <?php if ($period['status'] !== 'Closed') { echo '<br><small style="color:#b45309">PREVIEW - payroll not yet closed</small>'; } ?></div>
        <p>Employee: <b><?php echo h($c['name']); ?></b> &nbsp; (No. <?php echo h($c['emp_no']); ?>)</p>
        <table>
            <thead><tr><th style="width:50%">EARNINGS</th><th class="right">AMOUNT (₱)</th><th style="width:50%">DEDUCTIONS</th><th class="right">AMOUNT (₱)</th></tr></thead>
            <?php
            $earn = [['Basic pay (' . rtrim(rtrim(number_format($c['days'], 2), '0'), '.') . ' day(s) × ' . money($c['daily_pay']) . ')', $c['basic']], ['Overtime', $c['ot']]];
            foreach ($incItems[$eid] ?? [] as $i) { $earn[] = [$i['t'], (float)$i['amount']]; }
            $ded = [['Tardiness', $c['tardiness']], ['Under time', $c['undertime']]];
            foreach ($dedItems[$eid] ?? [] as $i) { $ded[] = [$i['t'], (float)$i['amount']]; }
            $ded[] = ['Loan', $c['loan']];
            $n = max(count($earn), count($ded));
            ?>
            <tbody>
            <?php for ($i = 0; $i < $n; $i++) { ?>
                <tr>
                    <td><?php echo isset($earn[$i]) ? h($earn[$i][0]) : ''; ?></td>
                    <td class="right"><?php echo isset($earn[$i]) ? money($earn[$i][1]) : ''; ?></td>
                    <td><?php echo isset($ded[$i]) ? h($ded[$i][0]) : ''; ?></td>
                    <td class="right"><?php echo isset($ded[$i]) ? money($ded[$i][1]) : ''; ?></td>
                </tr>
            <?php } ?>
            </tbody>
            <tfoot><tr><th>GROSS PAY</th><th class="right"><?php echo money($c['gross']); ?></th><th>TOTAL DEDUCTIONS</th><th class="right"><?php echo money($c['total_ded']); ?></th></tr>
                   <tr><th colspan="3" class="right">NET PAY</th><th class="right">₱<?php echo money($c['net']); ?></th></tr></tfoot>
        </table>
        <p style="margin-top:30px">Received by: ______________________________ &nbsp;&nbsp; Date: ______________</p>
    </div>
<?php } ?>
</div>
<?php page_end(); ?>