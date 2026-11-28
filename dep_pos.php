<?php
require_once __DIR__ . '/helpers.php';
require_login();

$d_total = (int)db_all($conn, "SELECT COUNT(*) c FROM departments")[0]['c'];
$p_total = (int)db_all($conn, "SELECT COUNT(*) c FROM positions")[0]['c'];

$d_limit = parse_int_range($_GET['d_limit'] ?? '', 1, 100) ?? 10;
$p_limit = parse_int_range($_GET['p_limit'] ?? '', 1, 100) ?? 10;
$d_pages = max(1, (int)ceil($d_total / $d_limit));
$p_pages = max(1, (int)ceil($p_total / $p_limit));
$d_page  = parse_int_range($_GET['d_page'] ?? '', 1, $d_pages) ?? 1;
$p_page  = parse_int_range($_GET['p_page'] ?? '', 1, $p_pages) ?? 1;

$deps = db_all($conn, "SELECT id, name FROM departments ORDER BY id LIMIT ?, ?", 'ii', [($d_page - 1) * $d_limit, $d_limit]);
$pos  = db_all($conn, "SELECT id, name FROM positions ORDER BY id LIMIT ?, ?", 'ii', [($p_page - 1) * $p_limit, $p_limit]);

function page_url($d_page, $p_page, $d_limit, $p_limit) {
    return h('dep_pos.php?d_limit=' . $d_limit . '&p_limit=' . $p_limit . '&d_page=' . $d_page . '&p_page=' . $p_page);
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Dept & Pos | LCC</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="main-content">
        <div class="top-bar">
            <strong>DEPARTMENT &amp; POSITION</strong>
            <?php nav_icons(); ?>
        </div>

        <div class="container">
            <?php flash_show(); ?>
            <div style="display: flex; gap: 20px;">
                <!-- DEPT TABLE -->
                <div class="content-card" style="flex: 1;">
                    <div class="card-header">DEPARTMENT</div>
                    <div class="card-body">
                        <button class="btn-yellow" onclick="openM('addD')">+ Add Department</button>
                        <div class="table-controls" style="margin-top:15px; flex-direction: column; gap: 20px; align-items: flex-start;">
                            <div>Show Entries:
                                <select onchange="location.href='dep_pos.php?d_limit='+this.value+'&p_limit=<?php echo $p_limit; ?>&d_page=1&p_page=<?php echo $p_page; ?>'" style="width: 70px; padding: 5px;">
                                    <?php for ($i = 1; $i <= min($d_total, 100); $i++) echo '<option' . ($i === $d_limit ? ' selected' : '') . '>' . $i . '</option>'; ?>
                                </select>
                            </div>
                            <div>Search: <input type="text" onkeyup="search(this, 'dT')" style="width: 180px; padding: 5px;"></div>
                        </div>
                        <table id="dT">
                            <thead><tr><th>NAME</th><th style="width:80px;">ACTION</th></tr></thead>
                            <tbody>
                                <?php if (!$deps) { echo '<tr><td colspan="2" style="text-align:center">No data available in table</td></tr>'; } ?>
                                <?php foreach ($deps as $r) { ?>
                                    <tr>
                                        <td><?php echo h($r['name']); ?></td>
                                        <td>
                                            <button type="button" onclick="editRow(this, 'editD', 'did', 'dn')" data-id="<?php echo (int)$r['id']; ?>" data-name="<?php echo h($r['name']); ?>">✏️</button>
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
                <div class="content-card" style="flex: 1;">
                    <div class="card-header">POSITION</div>
                    <div class="card-body">
                        <button class="btn-yellow" onclick="openM('addP')">+ Add Position</button>
                        <div class="table-controls" style="margin-top:15px; flex-direction: column; gap: 20px; align-items: flex-start;">
                            <div>Show Entries:
                                <select onchange="location.href='dep_pos.php?p_limit='+this.value+'&d_limit=<?php echo $d_limit; ?>&p_page=1&d_page=<?php echo $d_page; ?>'" style="width: 70px; padding: 5px;">
                                    <?php for ($i = 1; $i <= min($p_total, 100); $i++) echo '<option' . ($i === $p_limit ? ' selected' : '') . '>' . $i . '</option>'; ?>
                                </select>
                            </div>
                            <div>Search: <input type="text" onkeyup="search(this, 'pT')" style="width: 180px; padding: 5px;"></div>
                        </div>
                        <table id="pT">
                            <thead><tr><th>NAME</th><th style="width:80px;">ACTION</th></tr></thead>
                            <tbody>
                                <?php if (!$pos) { echo '<tr><td colspan="2" style="text-align:center">No data available in table</td></tr>'; } ?>
                                <?php foreach ($pos as $r) { ?>
                                    <tr>
                                        <td><?php echo h($r['name']); ?></td>
                                        <td>
                                            <button type="button" onclick="editRow(this, 'editP', 'pid', 'pn')" data-id="<?php echo (int)$r['id']; ?>" data-name="<?php echo h($r['name']); ?>">✏️</button>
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
        </div>
    </div>

    <!-- MODALS -->
    <div id="addD" class="modal"><div class="modal-content"><span class="close-btn" onclick="closeM('addD')">&times;</span><form action="manage_dep_pos.php" method="POST"><h3>Add Dept</h3><?php echo csrf_field(); ?><input type="hidden" name="action" value="add_dept"><input type="text" name="dept_name" required><br><br><button type="submit" class="btn-yellow" style="width:100%;">Save</button></form></div></div>
    <div id="addP" class="modal"><div class="modal-content"><span class="close-btn" onclick="closeM('addP')">&times;</span><form action="manage_dep_pos.php" method="POST"><h3>Add Pos</h3><?php echo csrf_field(); ?><input type="hidden" name="action" value="add_pos"><input type="text" name="pos_name" required><br><br><button type="submit" class="btn-yellow" style="width:100%;">Save</button></form></div></div>
    <div id="editD" class="modal"><div class="modal-content"><span class="close-btn" onclick="closeM('editD')">&times;</span><form action="manage_dep_pos.php" method="POST"><h3>Edit Dept</h3><?php echo csrf_field(); ?><input type="hidden" name="action" value="edit_dept"><input type="hidden" name="id" id="did"><input type="text" name="dept_name" id="dn" required><br><br><button type="submit" class="btn-yellow" style="width:100%;">Update</button></form></div></div>
    <div id="editP" class="modal"><div class="modal-content"><span class="close-btn" onclick="closeM('editP')">&times;</span><form action="manage_dep_pos.php" method="POST"><h3>Edit Pos</h3><?php echo csrf_field(); ?><input type="hidden" name="action" value="edit_pos"><input type="hidden" name="id" id="pid"><input type="text" name="pos_name" id="pn" required><br><br><button type="submit" class="btn-yellow" style="width:100%;">Update</button></form></div></div>

    <script>
        function openM(id){document.getElementById(id).style.display='flex';}
        function closeM(id){document.getElementById(id).style.display='none';}
        function editRow(btn, modal, idField, nameField){
            document.getElementById(idField).value = btn.dataset.id;
            document.getElementById(nameField).value = btn.dataset.name;
            openM(modal);
        }
        function search(i,t){let f=i.value.toLowerCase();let tr=document.querySelectorAll("#"+t+" tbody tr");tr.forEach(r=>{r.style.display=r.innerText.toLowerCase().includes(f)?"":"none";});}
    </script>
</body>
</html>
