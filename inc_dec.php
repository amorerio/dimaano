<?php
// inc_dec.php (NEW FILE) - Other Income and Other Deduction per payroll period / employee.
require_once __DIR__ . '/helpers.php';
require_login();

// Whitelisted table/column names (never taken from user input).
$KINDS = [
    'income'    => ['table' => 'other_income',     'col' => 'income_type',    'label' => 'Income'],
    'deduction' => ['table' => 'other_deductions', 'col' => 'deduction_type', 'label' => 'Deduction'],
];

function period_is_open($conn, $pid) {
    $r = db_all($conn, "SELECT status FROM payroll_periods WHERE id = ?", 'i', [$pid]);
    return $r && $r[0]['status'] === 'Open';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $kind = $_POST['kind'] ?? '';
    $action = $_POST['action'] ?? '';
    if (!isset($KINDS[$kind])) { flash('err', 'Invalid request.'); redirect('inc_dec.php'); }
    $T = $KINDS[$kind]['table'];
    $C = $KINDS[$kind]['col'];
    $L = $KINDS[$kind]['label'];
    try {
        if ($action === 'save') {
            $id   = (int)($_POST['id'] ?? 0);
            $pid  = (int)($_POST['period_id'] ?? 0);
            $emp  = (int)($_POST['emp_id'] ?? 0);
            $type = trim($_POST['type'] ?? '');
            $amt  = parse_decimal($_POST['amount'] ?? '', 99999999.99, true);
            if ($pid <= 0 || $emp <= 0 || $type === '' || mb_strlen($type) > 100 || $amt === null) {
                flash('err', "Please complete every field ($L type is required; amount must be greater than 0).");
            } elseif (!period_is_open($conn, $pid)) {
                flash('err', 'The selected payroll is closed or does not exist.');
            } elseif (!db_all($conn, "SELECT id FROM employees WHERE id = ?", 'i', [$emp])) {
                flash('err', 'Selected employee does not exist.');
            } elseif ($id > 0) {
                $old = db_all($conn, "SELECT period_id FROM $T WHERE id = ?", 'i', [$id]);
                if (!$old || !period_is_open($conn, (int)$old[0]['period_id'])) {
                    flash('err', 'This record belongs to a closed payroll and cannot be changed.');
                } else {
                    db_exec($conn, "UPDATE $T SET period_id=?, emp_id=?, $C=?, amount=? WHERE id=?", 'iisdi', [$pid, $emp, $type, $amt, $id]);
                    flash('ok', "Other $L updated.");
                }
            } else {
                db_exec($conn, "INSERT INTO $T (period_id, emp_id, $C, amount) VALUES (?,?,?,?)", 'iisd', [$pid, $emp, $type, $amt]);
                flash('ok', "Other $L saved.");
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $old = db_all($conn, "SELECT period_id FROM $T WHERE id = ?", 'i', [$id]);
            if (!$old) { flash('err', 'Record not found.'); }
            elseif (!period_is_open($conn, (int)$old[0]['period_id'])) { flash('err', 'Records of a closed payroll cannot be deleted.'); }
            else { db_exec($conn, "DELETE FROM $T WHERE id = ?", 'i', [$id]); flash('ok', "Other $L deleted."); }
        }
    } catch (mysqli_sql_exception $e) {
        error_log('[payroll] ' . $e->getMessage());
        flash('err', 'Database error. Please try again.');
    }
    redirect('inc_dec.php');
}

$employees   = employees_all($conn);
$openPeriods = db_all($conn, "SELECT * FROM payroll_periods WHERE status = 'Open' ORDER BY pay_date DESC");
$incomes = db_all($conn,
    "SELECT o.*, e.lname, e.fname, p.pay_date, p.status FROM other_income o
       JOIN employees e ON e.id = o.emp_id JOIN payroll_periods p ON p.id = o.period_id
      ORDER BY p.pay_date DESC, e.lname");
$deductions = db_all($conn,
    "SELECT o.*, e.lname, e.fname, p.pay_date, p.status FROM other_deductions o
       JOIN employees e ON e.id = o.emp_id JOIN payroll_periods p ON p.id = o.period_id
      ORDER BY p.pay_date DESC, e.lname");

// Renders one panel (table + modal). $kind is 'income' or 'deduction'.
function render_panel($kind, $rows, $typeCol, $employees, $openPeriods) {
    $Lab = $kind === 'income' ? 'Income' : 'Deduction';
    $tid = 't_' . $kind; $mid = 'm_' . $kind;
    ?>
    <div class="content-card" style="flex:1; min-width:340px;">
        <div class="card-header" style="text-align:center">OTHER <?php echo strtoupper($Lab); ?></div>
        <div class="card-body">
            <button type="button" class="tool-btn" data-new="<?php echo $mid; ?>">➕ Add Other <?php echo $Lab; ?></button>
            <?php table_controls($tid); ?>
            <table id="<?php echo $tid; ?>" class="dt">
                <thead><tr><th>EMP</th><th>PAY DATE</th><th><?php echo strtoupper($Lab); ?></th><th class="right">AMOUNT</th><th style="width:90px;">ACTION</th></tr></thead>
                <tbody>
                <?php if (!$rows) { echo '<tr class="empty-row"><td colspan="5" style="text-align:center">No data available in table</td></tr>'; } ?>
                <?php foreach ($rows as $r) { $open = $r['status'] === 'Open'; ?>
                    <tr>
                        <td><?php echo h(trim($r['lname'] . ', ' . $r['fname'])); ?></td>
                        <td><?php echo h(fmt_date($r['pay_date'])); ?></td>
                        <td><?php echo h($r[$typeCol]); ?></td>
                        <td class="right"><?php echo money($r['amount']); ?></td>
                        <td>
                            <?php if ($open) { ?>
                            <button type="button" class="btn-sm" data-edit="<?php echo $mid; ?>" data-title="EDIT OTHER <?php echo strtoupper($Lab); ?>"
                                data-id="<?php echo (int)$r['id']; ?>" data-period_id="<?php echo (int)$r['period_id']; ?>" data-emp_id="<?php echo (int)$r['emp_id']; ?>"
                                data-type="<?php echo h($r[$typeCol]); ?>" data-amount="<?php echo h($r['amount']); ?>">✏️</button>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this record?')">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="kind" value="<?php echo $kind; ?>">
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
            <?php table_info($tid); ?>
        </div>
    </div>

    <div id="<?php echo $mid; ?>" class="modal"><div class="modal-content wide">
        <span class="close-btn" onclick="closeM('<?php echo $mid; ?>')">&times;</span>
        <form method="POST">
            <h3 class="m-title" data-def="OTHER <?php echo strtoupper($Lab); ?>">OTHER <?php echo strtoupper($Lab); ?></h3>
            <?php echo csrf_field(); ?>
            <input type="hidden" name="kind" value="<?php echo $kind; ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="">
            <div class="fld"><label>Payroll:</label>
                <select name="period_id" required><?php echo options_html($openPeriods, 'period_label'); ?></select>
                <?php if (!$openPeriods) { echo '<small style="color:#b45309">No open payroll. <a href="payroll_period.php">Add a payroll first</a>.</small>'; } ?>
            </div>
            <div class="fld"><label>Employee:</label><select name="emp_id" required><?php echo options_html($employees, 'emp_label'); ?></select></div>
            <div class="fld"><label><?php echo $Lab; ?> Type:</label><input type="text" name="type" maxlength="100" required></div>
            <div class="fld"><label><?php echo $Lab; ?> Amount (₱):</label><input type="text" name="amount" inputmode="decimal" placeholder="0.00" required></div>
            <button type="submit" class="btn-yellow">New</button>
            <button type="button" class="btn-gray" onclick="closeM('<?php echo $mid; ?>')">Cancel</button>
        </form>
    </div></div>
    <?php
}

page_start('Other Income & Deduction', 'Other Income & Deduction');
?>
<div style="display:flex; gap:20px; align-items:flex-start; flex-wrap:wrap;">
    <?php render_panel('income', $incomes, 'income_type', $employees, $openPeriods); ?>
    <?php render_panel('deduction', $deductions, 'deduction_type', $employees, $openPeriods); ?>
</div>
<?php page_end(); ?>
