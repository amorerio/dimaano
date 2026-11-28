<?php
// payroll_period.php (NEW FILE) - Employees' Payroll: payroll periods (add / edit / delete / open).
require_once __DIR__ . '/helpers.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save') {
            $id    = (int)($_POST['id'] ?? 0);
            $start = $_POST['start_date'] ?? '';
            $end   = $_POST['end_date'] ?? '';
            $pay   = $_POST['pay_date'] ?? '';
            if (!valid_date($start) || !valid_date($end) || !valid_date($pay)) {
                flash('err', 'Date Start, Date End and Pay Date are all required.');
            } elseif ($end < $start) {
                flash('err', 'Date End cannot be earlier than Date Start.');
            } elseif ($pay < $end) {
                flash('err', 'Pay Date cannot be earlier than Date End.');
            } elseif ($id > 0) {
                $cur = db_all($conn, "SELECT status FROM payroll_periods WHERE id = ?", 'i', [$id]);
                if (!$cur) { flash('err', 'Payroll period not found.'); }
                elseif ($cur[0]['status'] !== 'Open') { flash('err', 'A closed payroll cannot be edited.'); }
                else {
                    db_exec($conn, "UPDATE payroll_periods SET start_date=?, end_date=?, pay_date=? WHERE id=?", 'sssi', [$start, $end, $pay, $id]);
                    flash('ok', 'Payroll period updated.');
                }
            } else {
                db_exec($conn, "INSERT INTO payroll_periods (start_date, end_date, pay_date) VALUES (?,?,?)", 'sss', [$start, $end, $pay]);
                flash('ok', 'Payroll period added.');
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $cur = db_all($conn, "SELECT status FROM payroll_periods WHERE id = ?", 'i', [$id]);
            if (!$cur) { flash('err', 'Payroll period not found.'); }
            elseif ($cur[0]['status'] !== 'Open') { flash('err', 'A closed payroll cannot be deleted.'); }
            else {
                db_exec($conn, "DELETE FROM payroll_periods WHERE id = ?", 'i', [$id]);
                flash('ok', 'Payroll period deleted.');
            }
        }
    } catch (mysqli_sql_exception $e) {
        if ((int)$e->getCode() === 1062) { flash('err', 'A payroll with the same start and end date already exists.'); }
        elseif ((int)$e->getCode() === 1451) { flash('err', 'Cannot delete: this payroll already has attendance, income or deduction records. Delete those first.'); }
        else { error_log('[payroll] ' . $e->getMessage()); flash('err', 'Database error. Please try again.'); }
    }
    redirect('payroll_period.php');
}

$periods = db_all($conn, "SELECT * FROM payroll_periods ORDER BY pay_date DESC, id DESC");
page_start("Employees' Payroll", "Employees' Payroll");
?>
<div class="actions-bar">
    <a href="attendance.php" class="tool-btn">📅 ADD ATTENDANCE</a>
    <button type="button" class="tool-btn" data-new="perM">➕ Add New Payroll</button>
</div>
<div class="content-card"><div class="card-body">
    <?php table_controls('perT'); ?>
    <table id="perT" class="dt">
        <thead><tr><th>START DATE</th><th>END DATE</th><th>PAY DATE</th><th>STATUS</th><th style="width:170px;">ACTION</th></tr></thead>
        <tbody>
        <?php if (!$periods) { echo '<tr class="empty-row"><td colspan="5" style="text-align:center">No data available in table</td></tr>'; } ?>
        <?php foreach ($periods as $p) { $open = $p['status'] === 'Open'; ?>
            <tr>
                <td><?php echo h(fmt_date($p['start_date'])); ?></td>
                <td><?php echo h(fmt_date($p['end_date'])); ?></td>
                <td><?php echo h(fmt_date($p['pay_date'])); ?></td>
                <td><span class="badge <?php echo $open ? 'badge-open' : 'badge-closed'; ?>"><?php echo h($p['status']); ?></span></td>
                <td>
                    <a class="btn-sm btn-view" href="payroll_view.php?id=<?php echo (int)$p['id']; ?>">View</a>
                    <?php if ($open) { ?>
                        <button type="button" class="btn-sm" data-edit="perM" data-title="EDIT PAYROLL PERIOD"
                            data-id="<?php echo (int)$p['id']; ?>" data-start_date="<?php echo h($p['start_date']); ?>"
                            data-end_date="<?php echo h($p['end_date']); ?>" data-pay_date="<?php echo h($p['pay_date']); ?>">✏️</button>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Delete this payroll period?')">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
                            <button type="submit" class="btn-sm btn-del">🗑️</button>
                        </form>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
    <?php table_info('perT'); ?>
</div></div>

<div id="perM" class="modal"><div class="modal-content">
    <span class="close-btn" onclick="closeM('perM')">&times;</span>
    <form method="POST">
        <h3 class="m-title" data-def="PAYROLL PERIOD">PAYROLL PERIOD</h3>
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="">
        <div class="fld"><label>Date Start:</label><input type="date" name="start_date" required></div>
        <div class="fld"><label>Date End:</label><input type="date" name="end_date" required></div>
        <div class="fld"><label>Pay Date:</label><input type="date" name="pay_date" required></div>
        <button type="submit" class="btn-yellow">Save</button>
        <button type="button" class="btn-gray" onclick="closeM('perM')">Cancel</button>
    </form>
</div></div>
<?php page_end(); ?>
