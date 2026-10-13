<?php
// loan_type.php (NEW FILE) - Type of Loans: add / edit / delete.
require_once __DIR__ . '/helpers.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            if ($name === '' || mb_strlen($name) > 100) {
                flash('err', 'Loan type is required (maximum 100 characters).');
            } elseif ($id > 0) {
                db_exec($conn, "UPDATE loan_types SET name = ? WHERE id = ?", 'si', [$name, $id]);
                flash('ok', 'Loan type updated.');
            } else {
                db_exec($conn, "INSERT INTO loan_types (name) VALUES (?)", 's', [$name]);
                flash('ok', 'Loan type added.');
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            db_exec($conn, "DELETE FROM loan_types WHERE id = ?", 'i', [$id]);
            flash('ok', 'Loan type deleted.');
        }
    } catch (mysqli_sql_exception $e) {
        if ((int)$e->getCode() === 1062) { flash('err', 'That loan type already exists.'); }
        elseif ((int)$e->getCode() === 1451) { flash('err', 'Cannot delete: this loan type is used by an employee loan.'); }
        else { error_log('[payroll] ' . $e->getMessage()); flash('err', 'Database error. Please try again.'); }
    }
    redirect('loan_type.php');
}

$types = db_all($conn, "SELECT id, name FROM loan_types ORDER BY name");
page_start('Type of Loans', 'Type of Loans');
?>
<div class="actions-bar"><a href="loan.php" class="tool-btn">➕ ADD EMPLOYEE LOANS</a></div>
<div style="display:flex; gap:20px; align-items:flex-start; flex-wrap:wrap;">
    <div class="content-card" style="flex:1; min-width:280px;">
        <div class="card-header" id="ltTitle">LOAN TYPE</div>
        <div class="card-body">
            <form method="POST" id="ltForm">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" id="ltId" value="">
                <div class="fld"><label>Loan Type:</label><input type="text" name="name" id="ltName" maxlength="100" required></div>
                <button type="submit" class="btn-yellow" id="ltBtn">New</button>
                <button type="button" class="btn-gray" onclick="ltReset()">Cancel</button>
            </form>
        </div>
    </div>
    <div class="content-card" style="flex:2; min-width:320px;">
        <div class="card-body">
            <?php table_controls('ltT'); ?>
            <table id="ltT" class="dt">
                <thead><tr><th>LOAN TYPE</th><th style="width:110px;">ACTION</th></tr></thead>
                <tbody>
                <?php if (!$types) { echo '<tr class="empty-row"><td colspan="2" style="text-align:center">No data available in table</td></tr>'; } ?>
                <?php foreach ($types as $t) { ?>
                    <tr>
                        <td><?php echo h($t['name']); ?></td>
                        <td>
                            <button type="button" class="btn-sm" onclick="ltEdit(<?php echo (int)$t['id']; ?>, this.dataset.n)" data-n="<?php echo h($t['name']); ?>">✏️</button>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this loan type?')">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo (int)$t['id']; ?>">
                                <button type="submit" class="btn-sm btn-del">🗑️</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
            <?php table_info('ltT'); ?>
        </div>
    </div>
</div>
<script>
function ltEdit(id, name){
    document.getElementById('ltId').value = id;
    document.getElementById('ltName').value = name;
    document.getElementById('ltBtn').textContent = 'Update';
    document.getElementById('ltTitle').textContent = 'EDIT LOAN TYPE';
    document.getElementById('ltName').focus();
}
function ltReset(){
    document.getElementById('ltForm').reset();
    document.getElementById('ltId').value = '';
    document.getElementById('ltBtn').textContent = 'New';
    document.getElementById('ltTitle').textContent = 'LOAN TYPE';
}
</script>
<?php page_end(); ?>