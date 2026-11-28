<?php
require_once __DIR__ . '/helpers.php';
require_login();

$d_total = (int)(db_all($conn, "SELECT COUNT(*) c FROM departments")[0]['c'] ?? 0);
$p_total = (int)(db_all($conn, "SELECT COUNT(*) c FROM positions")[0]['c'] ?? 0);

$d_limit = parse_int_range($_GET['d_limit'] ?? '', 1, 100) ?? 10;
$p_limit = parse_int_range($_GET['p_limit'] ?? '', 1, 100) ?? 10;
$d_pages = max(1, (int)ceil($d_total / $d_limit));
$p_pages = max(1, (int)ceil($p_total / $p_limit));
$d_page = parse_int_range($_GET['d_page'] ?? '', 1, $d_pages) ?? 1;
$p_page = parse_int_range($_GET['p_page'] ?? '', 1, $p_pages) ?? 1;

// LIMIT/OFFSET values are validated integers, so they are safe to interpolate.
// This syntax works on both PostgreSQL and MySQL.
$deps = db_all($conn, "SELECT id, name FROM departments ORDER BY id LIMIT $d_limit OFFSET " . (($d_page - 1) * $d_limit));
$pos  = db_all($conn, "SELECT id, name FROM positions ORDER BY id LIMIT $p_limit OFFSET " . (($p_page - 1) * $p_limit));

function page_url($d_page, $p_page, $d_limit, $p_limit) {
    return h('dep_pos.php?d_limit=' . $d_limit . '&p_limit=' . $p_limit . '&d_page=' . $d_page . '&p_page=' . $p_page);
}

function limit_options($total, $current) {
    $options = array_values(array_unique([10, 25, 50, 100, (int)$current]));
    sort($options);
    $html = '';
    foreach ($options as $n) {
        if ($n > max($total, $current)) { continue; }
        $html .= '<option' . ($n === (int)$current ? ' selected' : '') . '>' . $n . '</option>';
    }
    return $html;
}

page_start('Department & Position', 'Department & Position');
?>
            <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                <!-- DEPARTMENT TABLE -->
                <div class="content-card" style="flex: 1; min-width: 320px;">
                    <div class="card-header">DEPARTMENT</div>
                    <div class="card-body">
                        <button type="button" class="btn-yellow" data-new="addD">+ Add Department</button>
                        <div class="table-controls" style="margin-top:15px; display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
                            <div>Show Entries:
                                <select onchange="location.href='dep_pos.php?d_limit='+this.value+'&p_limit=<?php echo (int)$p_limit; ?>&p_page=<?php echo (int)$p_page; ?>&d_page=1'" style="width:70px; padding:5px; display:inline-block;">
                                    <?php echo limit_options($d_total, $d_limit); ?>
                                </select>
                            </div>
                            <div>Search: <input type="text" onkeyup="searchTable(this, 'dT')" style="width:180px; padding:5px; display:inline-block;"></div>
                        </div>
                        <table id="dT">
                            <thead><tr><th>NAME</th><th style="width:80px;">ACTION</th></tr></thead>
                            <tbody>
                                <?php if (!$deps) { echo '<tr><td colspan="2" style="text-align:center">No data available in table</td></tr>'; } ?>
                                <?php foreach ($deps as $r) { ?>
                                    <tr>
                                        <td><?php echo h($r['name']); ?></td>
                                        <td>
                                            <button type="button" class="btn-sm" data-edit="editD" data-title="Edit Department" data-id="<?php echo (int)$r['id']; ?>" data-name="<?php echo h($r['name']); ?>">✏️</button>
                                            <form method="POST" action="manage_dep_pos.php" style="display:inline" onsubmit="return confirm('Delete this department?')">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="delete_dept">
                                                <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                                                <button type="submit" class="btn-sm btn-del">🗑️</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                        <div class="table-footer">
                            <div>Showing <?php echo $d_total ? (($d_page - 1) * $d_limit + 1) : 0; ?> to <?php echo ($d_page - 1) * $d_limit + count($deps); ?> of <?php echo $d_total; ?> entries</div>
                            <div class="pagination">
                                <a href="<?php echo page_url(max(1, $d_page - 1), $p_page, $d_limit, $p_limit); ?>" class="page-link<?php echo $d_page <= 1 ? ' disabled' : ''; ?>">Previous</a>
                                <a href="<?php echo page_url($d_page, $p_page, $d_limit, $p_limit); ?>" class="page-link active"><?php echo $d_page; ?></a>
                                <a href="<?php echo page_url(min($d_pages, $d_page + 1), $p_page, $d_limit, $p_limit); ?>" class="page-link<?php echo $d_page >= $d_pages ? ' disabled' : ''; ?>">Next</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- POSITION TABLE -->
                <div class="content-card" style="flex: 1; min-width: 320px;">
                    <div class="card-header">POSITION</div>
                    <div class="card-body">
                        <button type="button" class="btn-yellow" data-new="addP">+ Add Position</button>
                        <div class="table-controls" style="margin-top:15px; display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
                            <div>Show Entries:
                                <select onchange="location.href='dep_pos.php?p_limit='+this.value+'&d_limit=<?php echo (int)$d_limit; ?>&d_page=<?php echo (int)$d_page; ?>&p_page=1'" style="width:70px; padding:5px; display:inline-block;">
                                    <?php echo limit_options($p_total, $p_limit); ?>
                                </select>
                            </div>
                            <div>Search: <input type="text" onkeyup="searchTable(this, 'pT')" style="width:180px; padding:5px; display:inline-block;"></div>
                        </div>
                        <table id="pT">
                            <thead><tr><th>NAME</th><th style="width:80px;">ACTION</th></tr></thead>
                            <tbody>
                                <?php if (!$pos) { echo '<tr><td colspan="2" style="text-align:center">No data available in table</td></tr>'; } ?>
                                <?php foreach ($pos as $r) { ?>
                                    <tr>
                                        <td><?php echo h($r['name']); ?></td>
                                        <td>
                                            <button type="button" class="btn-sm" data-edit="editP" data-title="Edit Position" data-id="<?php echo (int)$r['id']; ?>" data-name="<?php echo h($r['name']); ?>">✏️</button>
                                            <form method="POST" action="manage_dep_pos.php" style="display:inline" onsubmit="return confirm('Delete this position?')">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="delete_pos">
                                                <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                                                <button type="submit" class="btn-sm btn-del">🗑️</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                        <div class="table-footer">
                            <div>Showing <?php echo $p_total ? (($p_page - 1) * $p_limit + 1) : 0; ?> to <?php echo ($p_page - 1) * $p_limit + count($pos); ?> of <?php echo $p_total; ?> entries</div>
                            <div class="pagination">
                                <a href="<?php echo page_url($d_page, max(1, $p_page - 1), $d_limit, $p_limit); ?>" class="page-link<?php echo $p_page <= 1 ? ' disabled' : ''; ?>">Previous</a>
                                <a href="<?php echo page_url($d_page, $p_page, $d_limit, $p_limit); ?>" class="page-link active"><?php echo $p_page; ?></a>
                                <a href="<?php echo page_url($d_page, min($p_pages, $p_page + 1), $d_limit, $p_limit); ?>" class="page-link<?php echo $p_page >= $p_pages ? ' disabled' : ''; ?>">Next</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- MODALS -->
            <div id="addD" class="modal"><div class="modal-content"><span class="close-btn" onclick="closeM('addD')">&times;</span><form action="manage_dep_pos.php" method="POST"><h3 class="m-title" data-def="Add Department">Add Department</h3><?php echo csrf_field(); ?><input type="hidden" name="action" value="add_dept"><div class="fld"><label>Name</label><input type="text" name="name" maxlength="100" required></div><button type="submit" class="btn-yellow" style="width:100%;">Save</button></form></div></div>
            <div id="addP" class="modal"><div class="modal-content"><span class="close-btn" onclick="closeM('addP')">&times;</span><form action="manage_dep_pos.php" method="POST"><h3 class="m-title" data-def="Add Position">Add Position</h3><?php echo csrf_field(); ?><input type="hidden" name="action" value="add_pos"><div class="fld"><label>Name</label><input type="text" name="name" maxlength="100" required></div><button type="submit" class="btn-yellow" style="width:100%;">Save</button></form></div></div>
            <div id="editD" class="modal"><div class="modal-content"><span class="close-btn" onclick="closeM('editD')">&times;</span><form action="manage_dep_pos.php" method="POST"><h3 class="m-title" data-def="Edit Department">Edit Department</h3><?php echo csrf_field(); ?><input type="hidden" name="action" value="edit_dept"><input type="hidden" name="id" value=""><div class="fld"><label>Name</label><input type="text" name="name" maxlength="100" required></div><button type="submit" class="btn-yellow" style="width:100%;">Update</button></form></div></div>
            <div id="editP" class="modal"><div class="modal-content"><span class="close-btn" onclick="closeM('editP')">&times;</span><form action="manage_dep_pos.php" method="POST"><h3 class="m-title" data-def="Edit Position">Edit Position</h3><?php echo csrf_field(); ?><input type="hidden" name="action" value="edit_pos"><input type="hidden" name="id" value=""><div class="fld"><label>Name</label><input type="text" name="name" maxlength="100" required></div><button type="submit" class="btn-yellow" style="width:100%;">Update</button></form></div></div>

            <script>
                function searchTable(input, tableId) {
                    var q = input.value.toLowerCase();
                    document.querySelectorAll('#' + tableId + ' tbody tr').forEach(function (r) {
                        r.style.display = r.innerText.toLowerCase().indexOf(q) > -1 ? '' : 'none';
                    });
                }
            </script>
<?php
page_end();
