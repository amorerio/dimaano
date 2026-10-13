<?php
// helpers.php  (NEW FILE) - shared code for loans, payroll, attendance, other income/deduction.
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/db.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

// Overtime multiplier applied to the employee's hourly pay. Change here if your school uses another rate.
const OT_RATE = 1.25;

// Show a friendly page instead of a raw PHP fatal error (no file paths / SQL shown to users).
set_exception_handler(function ($e) {
    error_log('[payroll] ' . $e->getMessage());
    http_response_code(500);
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Error</title></head>'
       . '<body style="font-family:sans-serif;padding:40px"><h2>Something went wrong</h2>'
       . '<p>The page could not be loaded. If you just added the new modules, make sure you ran '
       . '<b>migrations/001_payroll_modules.sql</b> in phpMyAdmin. Details were written to the PHP error log.</p>'
       . '<p><a href="dashboard.php">Back to dashboard</a></p></body></html>';
});

function require_login() {
    if (!isset($_SESSION['admin'])) { header('Location: index.php'); exit; }
}
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function redirect($url) { header('Location: ' . $url); exit; }

function csrf_token() {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'; }
function csrf_check() {
    if (!isset($_POST['csrf'], $_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], (string)$_POST['csrf'])) {
        http_response_code(400);
        exit('Invalid request token. Please go back, refresh the page and try again.');
    }
}

function flash($type, $msg) { $_SESSION['flash'] = ['t' => $type, 'm' => $msg]; }
function flash_show() {
    if (empty($_SESSION['flash'])) { return; }
    $f = $_SESSION['flash']; unset($_SESSION['flash']);
    $bg = $f['t'] === 'ok' ? '#d4edda;color:#155724' : '#f8d7da;color:#721c24';
    echo '<div style="padding:12px 16px;margin-bottom:15px;border-radius:6px;background:' . $bg . '">' . h($f['m']) . '</div>';
}

// ---- Database helpers (all prepared statements) ----
function db_all($conn, $sql, $types = '', $params = []) {
    $st = $conn->prepare($sql);
    if ($types !== '') { $st->bind_param($types, ...$params); }
    $st->execute();
    $res = $st->get_result();
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $st->close();
    return $rows;
}
function db_exec($conn, $sql, $types = '', $params = []) {
    $st = $conn->prepare($sql);
    if ($types !== '') { $st->bind_param($types, ...$params); }
    $st->execute();
    $n = $st->affected_rows;
    $st->close();
    return $n;
}

// ---- Validation ----
function valid_date($s) {
    $d = DateTime::createFromFormat('!Y-m-d', (string)$s);
    return $d && $d->format('Y-m-d') === (string)$s;
}
// Returns a float or null. Non-negative, max 2 decimals, optional "must be > 0".
function parse_decimal($s, $max = 99999999.99, $mustBePositive = false) {
    $s = trim((string)$s);
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $s)) { return null; }
    $v = round((float)$s, 2);
    if ($v > $max) { return null; }
    if ($mustBePositive && $v <= 0) { return null; }
    return $v;
}
function parse_int_range($s, $min, $max) {
    $s = trim((string)$s);
    if (!preg_match('/^\d{1,9}$/', $s)) { return null; }
    $v = (int)$s;
    return ($v >= $min && $v <= $max) ? $v : null;
}

// ---- Dropdown / label helpers ----
function employees_all($conn) {
    return db_all($conn, "SELECT id, emp_no, lname, fname, mname, daily_pay, hourly_pay FROM employees ORDER BY lname, fname");
}
function emp_label($r) { return trim($r['lname'] . ', ' . $r['fname']) . ' (' . $r['emp_no'] . ')'; }
function fmt_date($d) { return $d ? date('M d, Y', strtotime($d)) : ''; }
function money($v) { return number_format((float)$v, 2); }
function period_label($p) {
    return fmt_date($p['pay_date']) . ' (' . date('M d', strtotime($p['start_date'])) . ' - ' . fmt_date($p['end_date']) . ')';
}
function options_html($rows, $labelFn, $placeholder = '-- Select --') {
    $o = '<option value="">' . h($placeholder) . '</option>';
    foreach ($rows as $r) { $o .= '<option value="' . h($r['id']) . '">' . h($labelFn($r)) . '</option>'; }
    return $o;
}

// ---- "Show N entries / Search" controls (client-side, works with the .dt tables) ----
function table_controls($id) {
    echo '<div style="display:flex;justify-content:space-between;align-items:center;margin:12px 0;gap:10px;flex-wrap:wrap">'
       . '<div>Show <select data-len="' . h($id) . '" style="width:70px;display:inline-block"><option>10</option><option>25</option><option>50</option><option>100</option></select> entries</div>'
       . '<div>Search: <input type="text" data-search="' . h($id) . '" style="width:200px;display:inline-block"></div></div>';
}
function table_info($id) { echo '<div data-info="' . h($id) . '" style="margin-top:10px;color:#555;font-size:13px"></div>'; }

// ---- Page layout (uses the existing sidebar.php, style.css and top-bar markup) ----
function page_start($title, $heading) {
    ?><!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?php echo h($title); ?> | LCC</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .fld { margin-bottom: 12px; }
        .btn-sm { padding: 4px 8px; border: none; border-radius: 4px; cursor: pointer; color: #fff; background: #FFA500; text-decoration: none; font-size: 13px; display: inline-block; }
        .btn-del { background: #dc3545; }
        .btn-view { background: #003366; }
        .btn-gray { background: #e5e7eb; color: #333; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .badge { padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: bold; }
        .badge-open { background: #fff3cd; color: #856404; }
        .badge-closed { background: #d4edda; color: #155724; }
        .right { text-align: right; }
        .actions-bar { display: flex; gap: 10px; justify-content: center; margin-bottom: 15px; flex-wrap: wrap; }
        a.tool-btn { text-decoration: none; display: inline-block; }
        .modal-content.wide { width: 440px; max-height: 90vh; overflow-y: auto; }
        @media print { .actions-bar { display: none !important; } }
    </style>
</head>
<body>
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="main-content">
        <div class="top-bar">
            <strong><?php echo h(strtoupper($title)); ?></strong>
            <div class="nav-icons">
                <a href="#" class="nav-icon-link">👤</a>
                <a href="logout.php" class="nav-icon-link" style="color:red;">🚪</a>
            </div>
        </div>
        <div class="container">
            <h2 style="text-align:center; color:#003366;"><?php echo h(strtoupper($heading)); ?></h2>
            <?php flash_show(); ?>
<?php
}

function page_end() {
    ?>
        </div>
    </div>
    <script>
    function openM(id){document.getElementById(id).style.display='flex';}
    function closeM(id){document.getElementById(id).style.display='none';}

    // "Add new" buttons: <button data-new="modalId">
    document.addEventListener('click', function(e){
        var b = e.target.closest('[data-new]'); if(!b) return;
        var m = document.getElementById(b.dataset.new); var f = m.querySelector('form'); f.reset();
        if (f.elements['id']) f.elements['id'].value = '';
        var t = m.querySelector('.m-title'); if (t) t.textContent = t.dataset.def;
        openM(b.dataset.new);
    });
    // "Edit" buttons: <button data-edit="modalId" data-title="..." data-<fieldname>="value">
    document.addEventListener('click', function(e){
        var b = e.target.closest('[data-edit]'); if(!b) return;
        var m = document.getElementById(b.dataset.edit); var f = m.querySelector('form'); f.reset();
        Object.keys(b.dataset).forEach(function(k){
            if (k === 'edit' || k === 'title') return;
            var el = f.elements[k]; if (el) el.value = b.dataset[k];
        });
        var t = m.querySelector('.m-title'); if (t && b.dataset.title) t.textContent = b.dataset.title;
        openM(b.dataset.edit);
    });

    // Search + "show N entries" for tables with class "dt"
    function tblApply(id){
        var t = document.getElementById(id); if(!t) return;
        var s = document.querySelector('[data-search="'+id+'"]');
        var l = document.querySelector('[data-len="'+id+'"]');
        var q = s ? s.value.toLowerCase() : '';
        var len = l ? parseInt(l.value,10) : 1000000;
        var shown = 0, total = 0;
        t.querySelectorAll('tbody tr:not(.empty-row)').forEach(function(r){
            var match = r.innerText.toLowerCase().indexOf(q) > -1;
            if (match) total++;
            if (match && shown < len) { r.style.display = ''; shown++; } else { r.style.display = 'none'; }
        });
        var info = document.querySelector('[data-info="'+id+'"]');
        if (info) info.textContent = 'Showing ' + (total ? 1 : 0) + ' to ' + shown + ' of ' + total + ' entries';
    }
    document.querySelectorAll('table.dt').forEach(function(t){
        var id = t.id;
        var s = document.querySelector('[data-search="'+id+'"]'); if (s) s.addEventListener('input', function(){ tblApply(id); });
        var l = document.querySelector('[data-len="'+id+'"]');    if (l) l.addEventListener('change', function(){ tblApply(id); });
        tblApply(id);
    });
    </script>
</body>
</html>
<?php
}

// ---- Payroll computation (shared by payroll_view.php) ----
// Only employees that have an attendance record in the period are included.
//   basic         = daily_pay * days_present
//   tardiness     = hourly_pay / 60 * tardiness_min   (deduction)
//   undertime     = hourly_pay / 60 * undertime_min   (deduction)
//   overtime pay  = hourly_pay * OT_RATE * overtime_hrs
//   gross         = basic + overtime pay + other income
//   total deducts = tardiness + undertime + other deductions + loan deduction
//   net           = gross - total deductions
// Loan deduction: for an Open period this is a preview (min(deduction_per_payroll, balance));
// for a Closed period it is what was actually posted in loan_payments.
function compute_payroll($conn, $period_id, $closed) {
    $att = db_all($conn,
        "SELECT a.*, e.emp_no, e.lname, e.fname, e.mname, e.daily_pay, e.hourly_pay
           FROM attendance a JOIN employees e ON e.id = a.emp_id
          WHERE a.period_id = ? ORDER BY e.lname, e.fname", 'i', [$period_id]);

    $sum = function ($rows) { $m = []; foreach ($rows as $r) { $m[(int)$r['emp_id']] = (float)$r['s']; } return $m; };
    $inc = $sum(db_all($conn, "SELECT emp_id, SUM(amount) s FROM other_income WHERE period_id = ? GROUP BY emp_id", 'i', [$period_id]));
    $ded = $sum(db_all($conn, "SELECT emp_id, SUM(amount) s FROM other_deductions WHERE period_id = ? GROUP BY emp_id", 'i', [$period_id]));
    if ($closed) {
        $loan = $sum(db_all($conn,
            "SELECT l.emp_id, SUM(p.amount) s FROM loan_payments p JOIN employee_loans l ON l.id = p.loan_id
              WHERE p.period_id = ? GROUP BY l.emp_id", 'i', [$period_id]));
    } else {
        $loan = $sum(db_all($conn,
            "SELECT emp_id, SUM(LEAST(deduction_per_payroll, balance)) s FROM employee_loans
              WHERE balance > 0 GROUP BY emp_id"));
    }

    $out = [];
    foreach ($att as $a) {
        $eid = (int)$a['emp_id'];
        $hourly = (float)$a['hourly_pay'];
        $basic = round((float)$a['daily_pay'] * (float)$a['days_present'], 2);
        $tard  = round($hourly / 60 * (int)$a['tardiness_min'], 2);
        $under = round($hourly / 60 * (int)$a['undertime_min'], 2);
        $ot    = round($hourly * OT_RATE * (float)$a['overtime_hrs'], 2);
        $oi    = round($inc[$eid] ?? 0, 2);
        $od    = round($ded[$eid] ?? 0, 2);
        $ln    = round($loan[$eid] ?? 0, 2);
        $gross = round($basic + $ot + $oi, 2);
        $tded  = round($tard + $under + $od + $ln, 2);
        $out[] = [
            'emp_no' => $a['emp_no'], 'name' => trim($a['lname'] . ', ' . $a['fname']),
            'daily_pay' => (float)$a['daily_pay'], 'days' => (float)$a['days_present'],
            'basic' => $basic, 'ot' => $ot, 'other_income' => $oi, 'gross' => $gross,
            'tardiness' => $tard, 'undertime' => $under, 'other_ded' => $od, 'loan' => $ln,
            'total_ded' => $tded, 'net' => round($gross - $tded, 2),
        ];
    }
    return $out;
}