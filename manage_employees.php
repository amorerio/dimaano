<?php
require_once __DIR__ . '/helpers.php';
require_login();

function emp_sql_value($v, &$types, &$params) {
    if ($v === null) { return 'NULL'; }
    if (is_int($v)) { $types .= 'i'; }
    elseif (is_float($v)) { $types .= 'd'; }
    else { $types .= 's'; }
    $params[] = $v;
    return '?';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_employee'])) {
    csrf_check();

    $empRaw = $_POST['emp_id'] ?? '';
    $emp_id = ($empRaw === '' || $empRaw === null) ? 0 : parse_int_range($empRaw, 1, 2147483647);
    if ($emp_id === null) { flash('err', 'Invalid employee ID.'); redirect('employees.php'); }

    $txt = function ($key) { return trim((string)($_POST[$key] ?? '')); };
    $emp_no = $txt('emp_no'); $ln = $txt('lname'); $fn = $txt('fname'); $mn = $txt('mname');
    $gn = $txt('gender'); $em = $txt('email'); $st = $txt('status'); $nt = $txt('nat');
    $rl = $txt('rel'); $pa = $txt('p_addr'); $ca = $txt('curr_addr'); $cn = $txt('cont');
    $ss = $txt('sss'); $ph = $txt('phil'); $pg = $txt('pag'); $at = $txt('atm'); $tn = $txt('tin');
    $dept = parse_int_range($_POST['dept'] ?? '', 1, 2147483647);
    $pos  = parse_int_range($_POST['pos'] ?? '', 1, 2147483647);
    $bd   = $txt('bdate'); $sd = $txt('s_date'); $ed = $txt('e_date');
    $mp   = parse_decimal($_POST['m_pay'] ?? '');
    $dy   = parse_decimal($_POST['d_pay'] ?? '');
    $hy   = parse_decimal($_POST['h_pay'] ?? '');
    $pass = (string)($_POST['pass'] ?? '');

    if ($emp_no === '' || $ln === '' || $fn === '' || $gn === '' || $em === '' || $st === '' ||
        $dept === null || $pos === null || !valid_date($sd) || !valid_date($ed) || $mp === null) {
        flash('err', 'Please complete all required fields with valid values.');
        redirect('employees.php');
    }
    if ($bd !== '' && !valid_date($bd)) { flash('err', 'Invalid birth date.'); redirect('employees.php'); }
    if ($dy === null) { $dy = round($mp / 22, 2); }
    if ($hy === null) { $hy = round($dy / 8, 2); }

    $isUpdate = $emp_id > 0;
    $existing = $isUpdate ? db_all($conn, "SELECT photo, portal_password FROM employees WHERE id = ?", 'i', [$emp_id]) : [];
    if ($emp_id > 0 && !$existing) { flash('err', 'Employee not found.'); redirect('employees.php'); }

    // Password: never display a stored hash. Blank on edit means "keep existing".
    $passwordHash = null;
    if ($emp_id > 0 && $pass === '') {
        $passwordHash = null;
    } elseif (mb_strlen($pass) < 4) {
        flash('err', 'Password must be at least 4 characters.');
        redirect('employees.php');
    } else {
        $passwordHash = password_hash($pass, PASSWORD_DEFAULT);
    }

    // Photo: no type, extension or size restrictions. Save whatever file was chosen.
    // Use images/ when writable; on serverless hosts where it is read-only, keep it in the DB.
    $photo = $emp_id > 0 ? $existing[0]['photo'] : 'default.png';
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $tmp = (string)($_FILES['photo']['tmp_name']);
        if ($tmp !== '' && (is_uploaded_file($tmp) || is_readable($tmp))) {
            $orig = basename((string)($_FILES['photo']['name']));
            if ($orig === '') { $orig = 'photo'; }
            $safeName = time() . '_' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $orig);
            $dir = __DIR__ . '/images/';
            if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
            if (@move_uploaded_file($tmp, $dir . $safeName)) {
                $photo = $safeName;
            } else {
                db_exec($conn, "CREATE TABLE IF NOT EXISTS employee_photos (id SERIAL PRIMARY KEY, mime TEXT NOT NULL, data TEXT NOT NULL)");
                $mime = (string)($_FILES['photo']['type'] ?? 'application/octet-stream');
                $saved = db_all($conn, "INSERT INTO employee_photos (mime, data) VALUES (?, ?) RETURNING id", 'ss',
                                [$mime, base64_encode((string)file_get_contents($tmp))]);
                $newId = (int)($saved[0]['id'] ?? 0);
                if ($newId > 0) { $photo = 'db:' . $newId; }
            }
        }
    }

    // Related records from the hidden JSON field.
    $childSpecs = [
        'emergency'  => ['table' => 'employee_emergency',   'cols' => ['name', 'relation', 'address', 'contact'],        'max' => [100, 50, 255, 20],       'date' => -1],
        'dependent'  => ['table' => 'employee_dependents',  'cols' => ['name', 'birthdate', 'relation'],                'max' => [100, null, 50],          'date' => 1],
        'education'  => ['table' => 'employee_education',   'cols' => ['school_name', 'address', 'school_year', 'level'], 'max' => [150, 255, 20, 50],       'date' => -1],
        'reference'  => ['table' => 'employee_references',  'cols' => ['name', 'occupation', 'address', 'contact'],      'max' => [100, 100, 255, 20],      'date' => -1],
    ];
    $subsRaw = json_decode((string)($_POST['subrecords'] ?? '[]'), true);
    $subs = is_array($subsRaw) ? $subsRaw : [];
    $children = [];
    foreach ($childSpecs as $kind => $spec) {
        $rows = $subs[$kind] ?? [];
        if (!is_array($rows)) { $rows = []; }
        foreach ($rows as $row) {
            if (!is_array($row)) { continue; }
            $vals = [];
            $any = false;
            foreach ($spec['cols'] as $i => $col) {
                $v = trim((string)($row[$i] ?? ''));
                if ($spec['date'] === $i) {
                    $v = ($v !== '' && valid_date($v)) ? $v : null;
                } elseif ($spec['max'][$i] !== null && mb_strlen($v) > $spec['max'][$i]) {
                    $v = mb_substr($v, 0, $spec['max'][$i]);
                }
                if ($v !== null && $v !== '') { $any = true; }
                $vals[] = $v;
            }
            if ($any) { $children[] = ['spec' => $spec, 'vals' => $vals]; }
        }
    }

    $fields = [
        'photo' => $photo, 'emp_no' => $emp_no, 'lname' => $ln, 'fname' => $fn, 'mname' => ($mn !== '' ? $mn : null),
        'gender' => $gn, 'email' => $em, 'civil_status' => $st,
        'nationality' => ($nt !== '' ? $nt : null), 'religion' => ($rl !== '' ? $rl : null),
        'bdate' => ($bd !== '' ? $bd : null), 'perm_address' => ($pa !== '' ? $pa : null),
        'pres_address' => ($ca !== '' ? $ca : null), 'contact' => ($cn !== '' ? $cn : null),
        'sss' => ($ss !== '' ? $ss : null), 'philhealth' => ($ph !== '' ? $ph : null),
        'pagibig' => ($pg !== '' ? $pg : null), 'atm' => ($at !== '' ? $at : null),
        'tin' => ($tn !== '' ? $tn : null), 'dept_id' => $dept, 'pos_id' => $pos,
        'start_date' => $sd, 'end_date' => $ed, 'monthly_pay' => $mp, 'daily_pay' => $dy, 'hourly_pay' => $hy,
    ];
    if ($passwordHash !== null) { $fields['portal_password'] = $passwordHash; }

    try {
        $conn->begin_transaction();
        $types = ''; $params = [];
        if ($isUpdate) {
            $sets = [];
            foreach ($fields as $col => $v) { $sets[] = $col . '=' . emp_sql_value($v, $types, $params); }
            $types .= 'i'; $params[] = $emp_id;
            db_exec($conn, "UPDATE employees SET " . implode(',', $sets) . " WHERE id = ?", $types, $params);
        } else {
            $cols = array_keys($fields); $vals = [];
            foreach ($fields as $v) { $vals[] = emp_sql_value($v, $types, $params); }
            $newRow = db_all($conn, "INSERT INTO employees (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ") RETURNING id", $types, $params);
            $emp_id = (int)($newRow[0]['id'] ?? 0);
            if ($emp_id <= 0) { throw new RuntimeException('Could not determine the new employee id.'); }
        }

        foreach ($childSpecs as $spec) {
            db_exec($conn, "DELETE FROM " . $spec['table'] . " WHERE emp_id = ?", 'i', [$emp_id]);
        }
        foreach ($children as $item) {
            $spec = $item['spec']; $vals = $item['vals'];
            $cols = array_merge(['emp_id'], $spec['cols']);
            $t = 'i'; $p = [$emp_id];
            $ph = [];
            foreach ($vals as $v) { $ph[] = emp_sql_value($v, $t, $p); }
            db_exec($conn, "INSERT INTO " . $spec['table'] . " (" . implode(',', $cols) . ") VALUES (?, " . implode(',', $ph) . ")", $t, $p);
        }
        $conn->commit();
        flash('ok', $isUpdate ? 'Employee updated.' : 'Employee saved.');
    } catch (Throwable $e) {
        $conn->rollback();
        error_log('[payroll] ' . $e->getMessage());
        flash('err', 'Could not save the employee. Please try again.');
    }
    redirect('employees.php');
}

flash('err', 'Invalid request.');
redirect('employees.php');
