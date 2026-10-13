<?php
// loan.php (NEW FILE) - Employee Loans: add / edit / delete.
require_once __DIR__ . '/helpers.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save') {
            $id     = (int)($_POST['id'] ?? 0);
            $emp    = (int)($_POST['emp_id'] ?? 0);
            $type   = (int)($_POST['loan_type_id'] ?? 0);
            $date   = $_POST['loan_date'] ?? '';
            $amount = parse_decimal($_POST['amount'] ?? '', 99999999.99, true);
            $ded    = parse_decimal($_POST['deduction'] ?? '', 99999999.99, true);

            if ($emp <= 0 || $type <= 0 || !valid_date($date) || $amount === null || $ded === null) {
                flash('err', 'Please fill in every field with valid values (amounts must be greater than 0).');
            } elseif ($ded > $amount) {
                flash('err', 'Deduction per payroll cannot be more than the loan amount.');
            } elseif (!db_all($conn, "SELECT id FROM employees WHERE id = ?", 'i', [$emp])
                   || !db_all($conn, "SELECT id FROM loan_types WHERE id = ?", 'i', [$type])) {
                flash('err', 'Selected employee or loan type does not exist.');
            } elseif ($id > 0) {
                $cur = db_all($conn, "SELECT emp_id FROM employee_loans WHERE id = ?", 'i', [$id]);
                $paid = (float)db_all($conn, "SELECT COALESCE(SUM(amount),0) s FROM loan_payments WHERE loan_id = ?", 'i', [$id])[0]['s'];
                if (!$cur) {
                    flash('err', 'Loan not found.');
                } elseif ($paid > 0 && (int)$cur[0]['emp_id'] !== $emp) {
                    flash('err', 'The employee cannot be changed because payments were already deducted.');
                } elseif ($amount < $paid) {
                    flash('err', 'Loan amount cannot be lower than the ₱' . money($paid) . ' already paid.');
                } else {
                    $bal = round($amount - $paid, 2);
                    db_exec($conn,
                        "UPDATE employee_loans SET emp_id=?, loan_type_id=?, loan_date=?, amount=?, deduction_per_payroll=?, balance=? WHERE id=?",
                        'iisdddi', [$emp, $type, $date, $amount, $ded, $bal, $id]);
                    flash('ok', 'Loan updated.');
                }
            } else {
                db_exec($conn,
                    "INSERT INTO employee_loans (emp_id, loan_type_id, loan_date, amount, deduction_per_payroll, balance) VALUES (?,?,?,?,?,?)",
                    'iisddd', [$emp, $type, $date, $amount, $ded, $amount]);
                flash('ok', 'Loan added.');
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $n = (int)db_all($conn, "SELECT COUNT(*) c FROM loan_payments WHERE loan_id = ?", 'i', [$id])[0]['c'];
            if ($n > 0) {
                flash('err', 'Cannot delete a loan that already has payroll deductions.');
            } else {
                db_exec($conn, "DELETE FROM employee_loans WHERE id = ?", 'i', [$id]);
                flash('ok', 'Loan deleted.');
            }
        }
    } catch (mysqli_sql_exception $e) {
        error_log('[payroll] ' . $e->getMessage());
        flash('err', 'Database error. Please try again.');
    }
    redirect('loan.php');
}

$employees = employees_all($conn);
$types     = db_all($conn, "SELECT id, name FROM loan_types ORDER BY name");
$loans = db_all($conn,
    "SELECT l.*, e.emp_no, e.lname, e.fname, t.name AS type_name
       FROM employee_loans l
       JOIN employees e ON e.id = l.emp_id
       JOIN loan_types t ON t.id = l.loan_type_id
      ORDER BY l.loan_date DESC, l.id DESC");

page_start('Employee Loans', 'Employee Loans');
?>
<div class="actions-bar">
    <a href="loan_type.php" class="tool-btn">➕ ADD TYPE OF LOANS</a>
    <button type="button" class="tool-btn" data-new="loanM">➕ Add New Loan</button>
</div>
<div class="content-card"><div class="card-body">
    <?php table_controls('loanT'); ?>
    <table id="loanT" class="dt">
        <thead><tr><th>EMPLOYEE NAME</th><th>LOAN TYPE</th><th>LOAN DATE</th><th class="right">AMOUNT (₱)</th><th class="right">DEDUCTION / PAYROLL (₱)</th><th class="right">BALANCE (₱)</th><th style="width:110px;">ACTION</th></tr></thead>
        <tbody>
        <?php if (!$loans) { echo '<tr class="empty-row"><td colspan="7" style="text-align:center">No data available in table</td></tr>'; } ?>
        <?php foreach ($loans as $l) { ?>
            <tr>
                <td><?php echo h(trim($l['lname'] . ', ' . $l['fname'])); ?></td>
                <td><?php echo h($l['type_name']); ?></td>
                <td><?php echo h(fmt_date($l['loan_date'])); ?></td>
                <td class="right"><?php echo money($l['amount']); ?></td>
                <td class="right"><?php echo money($l['deduction_per_payroll']); ?></td>
                <td class="right"><?php echo money($l['balance']); ?></td>
                <td>
                    <button type="button" class="btn-sm" data-edit="loanM" data-title="EDIT LOAN"
                        data-id="<?php echo (int)$l['id']; ?>" data-emp_id="<?php echo (int)$l['emp_id']; ?>"
                        data-loan_type_id="<?php echo (int)$l['loan_type_id']; ?>" data-loan_date="<?php echo h($l['loan_date']); ?>"
                        data-amount="<?php echo h($l['amount']); ?>" data-deduction="<?php echo h($l['deduction_per_payroll']); ?>">✏️</button>
                    <form method="POST" style="display:inline" onsubmit="return confirm('Delete this loan?')">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo (int)$l['id']; ?>">
                        <button type="submit" class="btn-sm btn-del">🗑️</button>
                    </form>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
    <?php table_info('loanT'); ?>
</div></div>

<div id="loanM" class="modal"><div class="modal-content wide">
    <span class="close-btn" onclick="closeM('loanM')">&times;</span>
    <form method="POST">
        <h3 class="m-title" data-def="EMPLOYEE LOANS">EMPLOYEE LOANS</h3>
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="">
        <div class="fld"><label>Employee:</label><select name="emp_id" required><?php echo options_html($employees, 'emp_label'); ?></select></div>
        <div class="fld"><label>Loan Date:</label><input type="date" name="loan_date" required></div>
        <div class="fld"><label>Loan Type:</label>
            <select name="loan_type_id" required><?php echo options_html($types, function ($r) { return $r['name']; }); ?></select>
            <?php if (!$types) { echo '<small style="color:#b45309">No loan types yet. <a href="loan_type.php">Add one first</a>.</small>'; } ?>
        </div>
        <div class="fld"><label>Loan Amount (₱):</label><input type="text" name="amount" inputmode="decimal" placeholder="0.00" required></div>
        <div class="fld"><label>Deduction per Payroll (₱):</label><input type="text" name="deduction" inputmode="decimal" placeholder="0.00" required></div>
        <button type="submit" class="btn-yellow">Save</button>
        <button type="button" class="btn-gray" onclick="closeM('loanM')">Cancel</button>
    </form>
</div></div>
<?php page_end(); ?>