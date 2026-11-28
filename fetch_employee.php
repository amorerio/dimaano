<?php
require_once __DIR__ . '/helpers.php';
require_login();

header('Content-Type: application/json; charset=utf-8');

$emp_id = parse_int_range($_GET['id'] ?? '', 1, 2147483647);
if ($emp_id === null) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$emps = db_all($conn, "SELECT * FROM employees WHERE id = ?", 'i', [$emp_id]);
if (!$emps) {
    echo json_encode(['success' => false, 'message' => 'Employee not found']);
    exit;
}

$employee = $emps[0];
unset($employee['portal_password']); // never expose stored credentials
$employee['photo_url'] = photo_url($employee['photo'] ?? 'default.png');

$emergency   = db_all($conn, "SELECT name, relation, address, contact FROM employee_emergency WHERE emp_id = ? ORDER BY id", 'i', [$emp_id]);
$dependents  = db_all($conn, "SELECT name, birthdate, relation FROM employee_dependents WHERE emp_id = ? ORDER BY id", 'i', [$emp_id]);
$education   = db_all($conn, "SELECT school_name, address, school_year, level FROM employee_education WHERE emp_id = ? ORDER BY id", 'i', [$emp_id]);
$references  = db_all($conn, "SELECT name, occupation, address, contact FROM employee_references WHERE emp_id = ? ORDER BY id", 'i', [$emp_id]);

echo json_encode([
    'success'    => true,
    'employee'   => $employee,
    'emergency'  => $emergency,
    'dependents' => $dependents,
    'education'  => $education,
    'references' => $references
]);
