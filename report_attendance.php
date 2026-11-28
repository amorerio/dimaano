<?php
// report_attendance.php (NEW FILE) - Attendance summary per employee over a pay-date range; print; CSV.
require_once __DIR__ . '/helpers.php';
require_login();

$depts = dept_map($conn);
$from  = valid_date($_GET['from'] ?? '') ? $_GET['from'] : '';
$to    = valid_date($_GET['to'] ?? '') ? $_GET['to'] : '';
$dselRaw = $_GET['dept'] ?? '';
$dsel  = is_scalar($dselRaw) ? (string)$dselRaw : '';

$where = []; $bt = ''; $bp = [];
if ($from !== '') { $where[] = 'p.pay_date >= ?'; $bt .= 's'; $bp[] = $from; }
if ($to !== '')   { $where[] = 'p.pay_date <= ?'; $bt .= 's'; $bp[] = $to; }
if ($dsel === 'none') {
    $where[] = '(e.dept_id IS NULL OR e.dept_id NOT IN (SELECT id FROM departments))';
} elseif ($dsel !== '' && ctype_digit($dsel)) {
    $where[] = 'e.dept_id = ?'; $bt .= 'i'; $bp[] = (int)$dsel;
}

$rows = db_all($conn,
    "SELECT e.emp_no, e.lname, e.fname, e.dept_id, COUNT(*) AS periods,
            SUM(a.days_present) AS days, SUM(a.absences) AS abs_days, SUM(a.tardiness_min) AS tard,
            SUM(a.undertime_min) AS und, SUM(a.overtime_hrs) AS ot
       FROM attendance a
       JOIN employees e ON e.id = a.emp_id
       JOIN payroll_periods p ON p.id = a.period_id"
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . " GROUP BY e.id, e.emp_no, e.lname, e.fname, e.dept_id ORDER BY e.lname, e.fname", $bt, $bp);

function att_rate($days, $abs) { $t = (float)$days + (float)$abs; return $t > 0 ? round((float)$days / $t * 100, 1) : null; }

if (($_GET['export'] ?? '') === 'csv') {
    $out = [];
    foreach ($rows as $r) {
        $out[] = [$r['emp_no'], trim($r['lname'] . ', ' . $r['fname']), $depts[(int)$r['dept_id']] ?? 'Unassigned', (int)$r['periods'],
                  (float)$r['days'], (float)$r['abs_days'], (int)$r['tard'], (int)$r['und'], (float)$r['ot'], att_rate($r['days'], $r['abs_days'])];
    }
    csv_download('attendance_summary.csv', ['Emp No', 'Employee', 'Department', 'Payrolls', 'Days Present', 'Absences (days)', 'Tardiness (min)', 'Under Time (min)', 'Overtime (hrs)', 'Attendance %'], $out);
}

$qs = http_build_query(['from' => $from, 'to' => $to, 'dept' => $dsel, 'export' => 'csv']);
page_start('Attendance Summary', 'Attendance Summary');
?>
<form method="GET" class="filters">
    <div><label>Pay date from</label><input type="date" name="from" value="<?php echo h($from); ?>"></div>
    <div><label>Pay date to</label><input type="date" name="to" value="<?php echo h($to); ?>"></div>
    <div><label>Department</label><select name="dept"><option value="">All departments</option>
        <?php foreach ($depts as $did => $dn) { ?><option value="<?php echo (int)$did; ?>" <?php echo $dsel === (string)$did ? 'selected' : ''; ?>><?php echo h($dn); ?></option><?php } ?>
        <option value="none" <?php echo $dsel === 'none' ? 'selected' : ''; ?>>Unassigned</option></select></div>
    <button type="submit" class="btn-yellow">Generate</button>
    <a class="btn-gray" style="text-decoration:none" href="?<?php echo h($qs); ?>">⬇ CSV</a>
    <button type="button" class="btn-gray" onclick="window.print()">🖨️ Print</button>
</form>
<div class="content-card" id="printArea"><div class="card-body">
    <h3 style="margin-top:0">Attendance Summary<?php if ($from || $to) { echo ' (pay dates ' . h($from ?: 'start') . ' to ' . h($to ?: 'latest') . ')'; } ?></h3>
    <div style="overflow-x:auto">
    <table>
        <thead><tr><th>EMP NO</th><th>EMPLOYEE</th><th>DEPARTMENT</th><th class="right">PAYROLLS</th><th class="right">DAYS PRESENT</th><th class="right">ABSENCES</th><th class="right">TARDINESS (MIN)</th><th class="right">UNDER TIME (MIN)</th><th class="right">OVERTIME (HRS)</th><th class="right">ATTENDANCE %</th></tr></thead>
        <tbody>
        <?php if (!$rows) { echo '<tr><td colspan="10" style="text-align:center">No attendance records match the selected filters.</td></tr>'; } ?>
        <?php foreach ($rows as $r) { $rate = att_rate($r['days'], $r['abs_days']); ?>
            <tr>
                <td><?php echo h($r['emp_no']); ?></td>
                <td><?php echo h(trim($r['lname'] . ', ' . $r['fname'])); ?></td>
                <td><?php echo h($depts[(int)$r['dept_id']] ?? 'Unassigned'); ?></td>
                <td class="right"><?php echo (int)$r['periods']; ?></td>
                <td class="right"><?php echo h(rtrim(rtrim(number_format($r['days'], 2), '0'), '.')); ?></td>
                <td class="right"><?php echo h(rtrim(rtrim(number_format($r['abs_days'], 2), '0'), '.')); ?></td>
                <td class="right"><?php echo (int)$r['tard']; ?></td>
                <td class="right"><?php echo (int)$r['und']; ?></td>
                <td class="right"><?php echo h(rtrim(rtrim(number_format($r['ot'], 2), '0'), '.')); ?></td>
                <td class="right"><?php echo $rate === null ? '-' : h($rate . '%'); ?></td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
    </div>
</div></div>
<?php page_end(); ?>