<?php
// helpers.php  (NEW FILE) - shared code for loans, payroll, attendance, other income/deduction.
// Serverless-safe session: Vercel handles each request in its own instance, so
// PHP's file-based session is not shared between requests. Keep this app's small
// session payload (login, CSRF token, flash message) in a signed cookie instead.
if (session_status() === PHP_SESSION_NONE) {
    if (!headers_sent() && ob_get_level() === 0) { ob_start(); }

    $__session_cookie = 'lcc_session';
    $__session_secret = getenv('SESSION_SECRET') ?: 'lcc-payroll-session-key-2026-change-me';
    $__session_ttl = 8 * 3600;

    $__raw = $_COOKIE[$__session_cookie] ?? '';
    $__parts = $__raw !== '' ? explode('.', $__raw, 2) : [];
    $_SESSION = [];
    if (count($__parts) === 2) {
        $__sig = hash_hmac('sha256', $__parts[0], $__session_secret);
        if (hash_equals($__sig, $__parts[1])) {
            $__data = json_decode(base64_decode($__parts[0], true), true);
            if (is_array($__data)) { $_SESSION = $__data; }
        }
    }
    unset($__raw, $__parts, $__sig, $__data);

    register_shutdown_function(function () use ($__session_cookie, $__session_secret, $__session_ttl) {
        $__secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        if (empty($_SESSION)) {
            if (!headers_sent()) {
                setcookie($__session_cookie, '', time() - 3600, '/', '', $__secure, true);
            }
            return;
        }
        $__payload = base64_encode(json_encode($_SESSION));
        $__value = $__payload . '.' . hash_hmac('sha256', $__payload, $__session_secret);
        if (!headers_sent()) {
            setcookie($__session_cookie, $__value, time() + $__session_ttl, '/', '', $__secure, true);
        }
    });
}
require_once __DIR__ . '/db.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

// Overtime multiplier applied to the employee's hourly pay. Change here if your school uses another rate.
const OT_RATE = 1.25;

// Show a friendly page instead of a raw PHP fatal error (no file paths / SQL shown to users).
set_exception_handler(function ($e) {
    http_response_code(500);
    echo '<div style="font-family:sans-serif; padding:30px; background:#fff0f0; border-left:6px solid red; margin:20px;">'
       . '<h2 style="color:red; margin-top:0;">Database/PHP Error Encountered:</h2>'
       . '<p><b>Error Message:</b> ' . htmlspecialchars($e->getMessage()) . '</p>'
       . '<p><b>File:</b> ' . htmlspecialchars($e->getFile()) . ' on line ' . $e->getLine() . '</p>'
       . '<p><a href="dashboard.php">⬅ Back to dashboard</a></p></div>';
});

function require_login() {
    if (!isset($_SESSION['admin'])) { header('Location: index.php'); exit; }
}
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function photo_url($photo) {
    $photo = (string)$photo;
    if ($photo === '' || $photo === 'default.png') { return 'images/default.png'; }
    if (strpos($photo, 'db:') === 0) { return 'photo.php?ref=' . urlencode($photo); }
    return 'images/' . rawurlencode($photo);
}
function redirect($url) { header('Location: ' . $url); exit; }

// Shared top-right icons: the human icon opens the admin profile, the door logs out.
function nav_icons($current = '') {
    $u = h($_SESSION['admin'] ?? '');
    echo '<div class="nav-icons">'
       . '<a href="profile.php" class="nav-icon-link' . ($current === 'profile' ? ' active' : '') . '" title="Admin profile: ' . $u . '" aria-label="Admin profile">👤</a>'
       . '<a href="logout.php" class="nav-icon-link" style="color:red;" title="Log out" aria-label="Log out">🚪</a>'
       . '</div>';
}

// ---- Password helpers (legacy plaintext rows are upgraded on successful login) ----
function password_matches($plain, $stored) {
    $stored = (string)$stored;
    if ($stored === '') { return false; }
    if (strpos($stored, '$2y$') === 0 || strpos($stored, '$argon2') === 0) {
        return password_verify((string)$plain, $stored);
    }
    return hash_equals($stored, (string)$plain); // legacy plaintext fallback
}
function pw_needs_rehash($stored) {
    return !preg_match('/^\$(2y|argon2)/', (string)$stored);
}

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

// Database errors have different codes on PostgreSQL and MySQL.
function is_duplicate_error($e) {
    $code = (string)$e->getCode();
    if ($code === '23505' || $code === '1062') { return true; }
    return ($e instanceof PDOException && isset($e->errorInfo[1]) && (int)$e->errorInfo[1] === 1062);
}
function is_foreign_key_error($e) {
    $code = (string)$e->getCode();
    if ($code === '23503' || $code === '1451') { return true; }
    return ($e instanceof PDOException && isset($e->errorInfo[1]) && (int)$e->errorInfo[1] === 1451);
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
        .kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .kpi { background: #fff; border-left: 5px solid #FFA500; border-radius: 6px; padding: 14px 16px; box-shadow: 0 2px 6px rgba(0,0,0,.08); }
        .kpi .v { font-size: 22px; font-weight: bold; color: #003366; }
        .kpi .l { font-size: 12px; color: #666; text-transform: uppercase; }
        .charts { display: grid; grid-template-columns: repeat(auto-fit, minmax(420px, 1fr)); gap: 20px; }
        .chart { background: #fff; border-radius: 6px; padding: 15px; box-shadow: 0 2px 6px rgba(0,0,0,.08); }
        .chart-t { font-weight: bold; color: #003366; margin-bottom: 10px; }
        .bar-row { display: flex; align-items: center; gap: 8px; margin: 6px 0; font-size: 13px; }
        .bar-l { width: 130px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .bar-track { flex: 1; background: #eef2f7; border-radius: 4px; height: 16px; }
        .bar-fill { background: #003366; height: 16px; border-radius: 4px; min-width: 2px; }
        .bar-v { width: 110px; text-align: right; }
        .filters { display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap; margin-bottom: 15px; }
        .filters label { display: block; font-size: 13px; }
        .report-links { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; margin: 20px 0; }
        .report-links a { background: #003366; color: #fff; padding: 14px; border-radius: 6px; text-decoration: none; text-align: center; font-weight: bold; }
        .report-links a:hover { background: #FFA500; }
        .payslip { border: 1px solid #333; padding: 16px; margin-bottom: 18px; background: #fff; page-break-inside: avoid; }
        .payslip table { width: 100%; }
        @media print { .actions-bar, .filters, .report-links { display: none !important; } }
    </style>
</head>
<body>
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="main-content">
        <div class="top-bar">
            <strong><?php echo h(strtoupper($title)); ?></strong>
            <?php nav_icons(); ?>
        </div>
        <div class="container">
            <?php if ($heading !== $title) { ?>
                <h2 style="text-align:center; color:#003366;"><?php echo h(strtoupper($heading)); ?></h2>
            <?php } ?>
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
        var shown = 0, total = 0, first = 0, index = 0;
        t.querySelectorAll('tbody tr:not(.empty-row)').forEach(function(r){
            index++;
            var match = r.innerText.toLowerCase().indexOf(q) > -1;
            if (match) total++;
            if (match && shown < len) { if (!shown) first = index; r.style.display = ''; shown++; } else { r.style.display = 'none'; }
        });
        var info = document.querySelector('[data-info="'+id+'"]');
        if (info) info.textContent = total ? ('Showing ' + first + ' to ' + (first + shown - 1) + ' of ' + total + ' entries') : 'No entries';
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

// ---- Reports helpers ----
function dept_map($conn) {
    $m = [];
    foreach (db_all($conn, "SELECT id, name FROM departments") as $d) { $m[(int)$d['id']] = $d['name']; }
    return $m;
}
// Computed rows for several periods; each row gets a 'period' entry. Open periods are previews.
function payroll_rows($conn, $periods) {
    $out = [];
    foreach ($periods as $p) {
        foreach (compute_payroll($conn, (int)$p['id'], $p['status'] === 'Closed') as $r) { $r['period'] = $p; $out[] = $r; }
    }
    return $out;
}
// Pure HTML/CSS bar chart (no internet / external library needed). $items = [label => number].
function bar_chart($title, $items, $prefix = '₱', $decimals = 2) {
    echo '<div class="chart"><div class="chart-t">' . h($title) . '</div>';
    if (!$items) { echo '<div style="color:#777;padding:10px">No data yet.</div></div>'; return; }
    $max = max(array_map('floatval', array_values($items)));
    foreach ($items as $label => $val) {
        $pct = $max > 0 ? round(((float)$val) / $max * 100, 1) : 0;
        echo '<div class="bar-row"><div class="bar-l" title="' . h($label) . '">' . h($label) . '</div>'
           . '<div class="bar-track"><div class="bar-fill" style="width:' . $pct . '%"></div></div>'
           . '<div class="bar-v">' . h($prefix . number_format((float)$val, $decimals)) . '</div></div>';
    }
    echo '</div>';
}
// Sends a CSV file and stops. Formula-like text is prefixed, but ordinary negative numbers stay numeric.
function csv_download($filename, $header, $rows) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename) . '"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    $safe = function ($v) {
        if (!is_string($v) || $v === '') { return $v; }
        if (preg_match('/^-?\d{1,12}(\.\d{1,2})?$/', $v)) { return $v; } // keep real numbers numeric
        return (strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v;
    };
    fputcsv($out, $header, ',', '"', '\\');
    foreach ($rows as $r) { fputcsv($out, array_map($safe, $r), ',', '"', '\\'); }
    fclose($out);
    exit;
}

// Preview loan deductions for an Open period. Open periods are processed in pay-date order and
// share the same loan balance, so two open periods cannot each show the full deduction.
function open_loan_preview_map($conn, $period_id) {
    $opens = db_all($conn, "SELECT id FROM payroll_periods WHERE status = 'Open' ORDER BY pay_date, id");
    $loans = db_all($conn, "SELECT id, emp_id, deduction_per_payroll, balance FROM employee_loans WHERE balance > 0 ORDER BY id");
    $remaining = [];
    foreach ($loans as $l) {
        $remaining[(int)$l['id']] = ['emp' => (int)$l['emp_id'], 'ded' => (float)$l['deduction_per_payroll'], 'bal' => (float)$l['balance']];
    }
    $map = [];
    foreach ($opens as $p) {
        $pid = (int)$p['id'];
        $allowed = [];
        foreach (db_all($conn, "SELECT DISTINCT emp_id FROM attendance WHERE period_id = ?", 'i', [$pid]) as $a) {
            $allowed[(int)$a['emp_id']] = true;
        }
        foreach ($remaining as &$l) {
            if ($l['bal'] <= 0 || !isset($allowed[$l['emp']])) { continue; }
            $pay = round(min($l['ded'], $l['bal']), 2);
            if ($pay <= 0) { continue; }
            $l['bal'] = round($l['bal'] - $pay, 2);
            if ($pid === (int)$period_id) {
                $map[$l['emp']] = ($map[$l['emp']] ?? 0) + $pay;
            }
        }
        unset($l);
    }
    return $map;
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
        "SELECT a.*, e.emp_no, e.lname, e.fname, e.mname, e.dept_id, e.daily_pay, e.hourly_pay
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
        $loan = open_loan_preview_map($conn, $period_id);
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
            'emp_id' => $eid, 'dept_id' => (int)$a['dept_id'], 'emp_no' => $a['emp_no'], 'name' => trim($a['lname'] . ', ' . $a['fname']),
            'daily_pay' => (float)$a['daily_pay'], 'days' => (float)$a['days_present'],
            'basic' => $basic, 'ot' => $ot, 'other_income' => $oi, 'gross' => $gross,
            'tardiness' => $tard, 'undertime' => $under, 'other_ded' => $od, 'loan' => $ln,
            'total_ded' => $tded, 'net' => max(0, round($gross - $tded, 2)),
        ];
    }
    return $out;
}