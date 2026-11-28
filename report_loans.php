<?php
// report_loans.php (NEW FILE) - Loan report: filter by loan type, employee and status; print; CSV.
require_once __DIR__ . '/helpers.php';
require_login();

$types     = db_all($conn, "SELECT id, name FROM loan_types ORDER BY name");
$employees = employees_all($conn);
$tsel   = (int)($_GET['type'] ?? 0);
$esel   = (int)($_GET['emp'] ?? 0);
$status = $_GET['status'] ?? 'all';
if (!in_array($status, ['all', 'active', 'paid'], true)) { $status = 'all'; }

$where = []; $bt = ''; $bp = [];
if ($tsel > 0)  { $where[] = 'l.loan_type_id = ?'; $bt .= 'i'; $bp[] = $tsel; }
if ($esel > 0)  { $where[] = 'l.emp_id = ?';       $bt .= 'i'; $bp[] = $esel; }
if ($status === 'active') { $where[] = 'l.balance > 0'; }
if ($status === 'paid')   { $where[] = 'l.balance <= 0'; }

$loans = db_all($conn,
    "SELECT l.loan_date, l.amount, l.deduction_per_payroll, l.balance, e.emp_no, e.lname, e.fname, t.name AS type_name,
            COALESCE((SELECT SUM(p.amount) FROM loan_payments p WHERE p.loan_id = l.id), 0) AS paid
       FROM employee_loans l
       JOIN employees e ON e.id = l.emp_id
       JOIN loan_types t ON t.id = l.loan_type_id"
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . " ORDER BY e.lname, e.fname, l.loan_date", $bt, $bp);

if (($_GET['export'] ?? '') === 'csv') {
    $out = [];
    foreach ($loans as $l) {
        $out[] = [$l['emp_no'], trim($l['lname'] . ', ' . $l['fname']), $l['type_name'], $l['loan_date'], (float)$l['amount'],
                  (float)$l['deduction_per_payroll'], (float)$l['paid'], (float)$l['balance'], (float)$l['balance'] > 0 ? 'Active' : 'Fully paid'];
    }
    csv_download('loan_report.csv', ['Emp No', 'Employee', 'Loan Type', 'Loan Date', 'Amount', 'Deduction per Payroll', 'Total Paid', 'Balance', 'Status'], $out);
}

$ta = $tp = $tb = 0.0;
foreach ($loans as $l) { $ta += $l['amount']; $tp += $l['paid']; $tb += $l['balance']; }
$qs = http_build_query(['type' => $tsel, 'emp' => $esel, 'status' => $status, 'export' => 'csv']);

page_start('Loan Report', 'Loan Report');
?>
<form method="GET" class="filters">
    <div><label>Loan Type</label><select name="type"><option value="0">All types</option>
        <?php foreach ($types as $t) { ?><option value="<?php echo (int)$t['id']; ?>" <?php echo $tsel === (int)$t['id'] ? 'selected' : ''; ?>><?php echo h($t['name']); ?></option><?php } ?></select></div>
    <div><label>Employee</label><select name="emp"><option value="0">All employees</option>
        <?php foreach ($employees as $e) { ?><option value="<?php echo (int)$e['id']; ?>" <?php echo $esel === (int)$e['id'] ? 'selected' : ''; ?>><?php echo h(emp_label($e)); ?></option><?php } ?></select></div>
    <div><label>Status</label><select name="status">
        <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All</option>
        <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active (with balance)</option>
        <option value="paid" <?php echo $status === 'paid' ? 'selected' : ''; ?>>Fully paid</option></select></div>
    <button type="submit" class="btn-yellow">Generate</button>
    <a class="btn-gray" style="text-decoration:none" href="?<?php echo h($qs); ?>">⬇ CSV</a>
    <button type="button" class="btn-gray" onclick="window.print()">🖨️ Print</button>
</form>
<div class="content-card" id="printArea"><div class="card-body">
    <h3 style="margin-top:0">Loan Report</h3>
    <div style="overflow-x:auto">
    <table>
        <thead><tr><th>EMP NO</th><th>EMPLOYEE</th><th>LOAN TYPE</th><th>LOAN DATE</th><th class="right">AMOUNT (₱)</th><th class="right">DEDUCTION / PAYROLL (₱)</th><th class="right">PAID (₱)</th><th class="right">BALANCE (₱)</th><th>STATUS</th></tr></thead>
        <tbody>
        <?php if (!$loans) { echo '<tr><td colspan="9" style="text-align:center">No loans match the selected filters.</td></tr>'; } ?>
        <?php foreach ($loans as $l) { ?>
            <tr>
                <td><?php echo h($l['emp_no']); ?></td>
                <td><?php echo h(trim($l['lname'] . ', ' . $l['fname'])); ?></td>
                <td><?php echo h($l['type_name']); ?></td>
                <td><?php echo h(fmt_date($l['loan_date'])); ?></td>
                <td class="right"><?php echo money($l['amount']); ?></td>
                <td class="right"><?php echo money($l['deduction_per_payroll']); ?></td>
                <td class="right"><?php echo money($l['paid']); ?></td>
                <td class="right"><b><?php echo money($l['balance']); ?></b></td>
                <td><?php echo (float)$l['balance'] > 0 ? 'Active' : 'Fully paid'; ?></td>
            </tr>
        <?php } ?>
        </tbody>
        <?php if ($loans) { ?><tfoot><tr><th colspan="4" class="right">TOTAL</th><th class="right"><?php echo money($ta); ?></th><th></th><th class="right"><?php echo money($tp); ?></th><th class="right"><?php echo money($tb); ?></th><th></th></tr></tfoot><?php } ?>
    </table>
    </div>
</div></div>
<?php page_end(); ?>