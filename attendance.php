<?php
// attendance.php (NEW FILE) - Employee Attendance per payroll period (add / edit / delete).
require_once __DIR__ . '/helpers.php';
require_login();

function period_is_open($conn, $pid) {
    $r = db_all($conn, "SELECT status FROM payroll_periods WHERE id = ?", 'i', [$pid]);
    return $r && $r[0]['status'] === 'Open';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save') {
            $id   = (int)($_POST['id'] ?? 0);
            $pid  = (int)($_POST['period_id'] ?? 0);
            $emp  = (int)($_POST['emp_id'] ?? 0);
            $days = parse_decimal($_POST['days_present'] ?? '', 366);
            $abs  = parse_decimal($_POST['absences'] ?? '', 366);
            $tard = parse_int_range($_POST['tardiness_min'] ?? '', 0, 100000);
            $und  = parse_int_range($_POST['undertime_min'] ?? '', 0, 100000);
            $ot   = parse_decimal($_POST['overtime_hrs'] ?? '', 10000);

            if ($pid <= 0 || $emp <= 0 || $days === null || $abs === null || $tard === null || $und === null || $ot === null) {
                flash('err', 'Please complete every field with valid, non-negative numbers.');
            } elseif (!period_is_open($conn, $pid)) {
                flash('err', 'The selected payroll is closed or does not exist.');
            } elseif (!db_all($conn, "SELECT id FROM employees WHERE id = ?", 'i', [$emp])) {
                flash('err', 'Selected employee does not exist.');
            } elseif ($id > 0) {
                $old = db_all($conn, "SELECT period_id FROM attendance WHERE id = ?", 'i', [$id]);
                if (!$old || !period_is_open($conn, (int)$old[0]['period_id'])) {
                    flash('err', 'This attendance record belongs to a closed payroll and cannot be changed.');
                } else {
                    db_exec($conn,
                        "UPDATE attendance SET period_id=?, emp_id=?, days_present=?, absences=?, tardiness_min=?, undertime_min=?, overtime_hrs=? WHERE id=?",
                        'iiddiidi', [$pid, $emp, $days, $abs, $tard, $und, $ot, $id]);
                    flash('ok', 'Attendance updated.');
                }
            } else {
                db_exec($conn,
                    "INSERT INTO attendance (period_id, emp_id, days_present, absences, tardiness_min, undertime_min, overtime_hrs) VALUES (?,?,?,?,?,?,?)",
                    'iiddiid', [$pid, $emp, $days, $abs, $tard, $und, $ot]);
                flash('ok', 'Attendance saved.');
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $old = db_all($conn, "SELECT period_id FROM attendance WHERE id = ?", 'i', [$id]);
            if (!$old) { flash('err', 'Record not found.'); }
            elseif (!period_is_open($conn, (int)$old[0]['period_id'])) { flash('err', 'Records of a closed payroll cannot be deleted.'); }
            else { db_exec($conn, "DELETE FROM attendance WHERE id = ?", 'i', [$id]); flash('ok', 'Attendance deleted.'); }
        }
    } catch (mysqli_sql_exception $e) {
        if ((int)$e->getCode() === 1062) { flash('err', 'Attendance for this employee is already recorded for that payroll. Edit the existing record instead.'); }
        else { error_log('[payroll] ' . $e->getMessage()); flash('err', 'Database error. Please try again.'); }
    }
    redirect('attendance.php');
}

$employees   = employees_all($conn);
$openPeriods = db_all($conn, "SELECT * FROM payroll_periods WHERE status = 'Open' ORDER BY pay_date DESC");
$rows = db_all($conn,
    "SELECT a.*, e.lname, e.fname, p.pay_date, p.status
       FROM attendance a
       JOIN employees e ON e.id = a.emp_id
       JOIN payroll_periods p ON p.id = a.period_id
      ORDER BY p.pay_date DESC, e.lname, e.fname");

page_start('Employee Attendance', 'Employee Attendance');
?>
<div class="actions-bar">
    <a href="payroll_period.php" class="tool-btn">➕ ADD PAYROLL</a>
    <button type="button" class="tool-btn" data-new="attM">➕ Add New Attendance</button>
</div>
<div class="content-card"><div class="card-body">
    <?php table_controls('attT'); ?>
    <div style="overflow-x:auto">
    <table id="attT" class="dt">
        <thead><tr><th>EMPLOYEE NAME</th><th>PAY DATE</th><th class="right">DAILY</th><th class="right">ABSENCES</th><th class="right">TARDINESS</th><th class="right">UNDER TIME</th><th class="right">OVER TIME</th><th style="width:100px;">ACTION</th></tr></thead>
        <tbody>
        <?php if (!$rows) { echo '<tr class="empty-row"><td colspan="8" style="text-align:center">No data available in table</td></tr>'; } ?>
        <?php foreach ($rows as $r) { $open = $r['status'] === 'Open'; ?>
            <tr>
                <td><?php echo h(trim($r['lname'] . ', ' . $r['fname'])); ?></td>
                <td><?php echo h(fmt_date($r['pay_date'])); ?></td>
                <td class="right"><?php echo h(rtrim(rtrim(number_format($r['days_present'], 2), '0'), '.')); ?></td>
                <td class="right"><?php echo h(rtrim(rtrim(number_format($r['absences'], 2), '0'), '.')); ?></td>
                <td class="right"><?php echo (int)$r['tardiness_min']; ?></td>
                <td class="right"><?php echo (int)$r['undertime_min']; ?></td>
                <td class="right"><?php echo h(rtrim(rtrim(number_format($r['overtime_hrs'], 2), '0'), '.')); ?></td>
                <td>
                    <?php if ($open) { ?>
                    <button type="button" class="btn-sm" data-edit="attM" data-title="EDIT ATTENDANCE"
                        data-id="<?php echo (int)$r['id']; ?>" data-period_id="<?php echo (int)$r['period_id']; ?>" data-emp_id="<?php echo (int)$r['emp_id']; ?>"
                        data-days_present="<?php echo h($r['days_present']); ?>" data-absences="<?php echo h($r['absences']); ?>"
                        data-tardiness_min="<?php echo (int)$r['tardiness_min']; ?>" data-undertime_min="<?php echo (int)$r['undertime_min']; ?>"
                        data-overtime_hrs="<?php echo h($r['overtime_hrs']); ?>">✏️</button>
                    <form method="POST" style="display:inline" onsubmit="return confirm('Delete this attendance record?')">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                        <button type="submit" class="btn-sm btn-del">🗑️</button>
                    </form>
                    <?php } else { echo '<small>Closed</small>'; } ?>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
    </div>
    <?php table_info('attT'); ?>
</div></div>

<div id="attM" class="modal"><div class="modal-content wide">
    <span class="close-btn" onclick="closeM('attM')">&times;</span>
    <form method="POST">
        <h3 class="m-title" data-def="EMPLOYEE ATTENDANCE">EMPLOYEE ATTENDANCE</h3>
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="">
        <div class="fld"><label>Pay Date:</label>
            <select name="period_id" required><?php echo options_html($openPeriods, 'period_label'); ?></select>
            <?php if (!$openPeriods) { echo '<small style="color:#b45309">No open payroll. <a href="payroll_period.php">Add a payroll first</a>.</small>'; } ?>
        </div>
        <div class="fld"><label>Employee Name:</label><select name="emp_id" required><?php echo options_html($employees, 'emp_label'); ?></select></div>
        <div class="fld"><label>Daily (days present):</label><input type="text" name="days_present" inputmode="decimal" value="0" required></div>
        <div class="fld"><label>Absences (days):</label><input type="text" name="absences" inputmode="decimal" value="0" required></div>
        <div class="fld"><label>Tardiness (minutes):</label><input type="text" name="tardiness_min" inputmode="numeric" value="0" required></div>
        <div class="fld"><label>Under Time (minutes):</label><input type="text" name="undertime_min" inputmode="numeric" value="0" required></div>
        <div class="fld"><label>Over Time (hours):</label><input type="text" name="overtime_hrs" inputmode="decimal" value="0" required></div>
        <button type="submit" class="btn-yellow">Save</button>
        <button type="button" class="btn-gray" onclick="closeM('attM')">Cancel</button>
    </form>
</div></div>
<?php page_end(); ?>
