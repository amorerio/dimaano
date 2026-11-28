<?php
require_once __DIR__ . '/helpers.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    $name   = trim((string)($_POST['name'] ?? $_POST['dept_name'] ?? $_POST['pos_name'] ?? ''));
    $id     = parse_int_range($_POST['id'] ?? '', 1, 2147483647);

    try {
        if ($action === 'add_dept' || $action === 'add_pos') {
            if ($name === '' || mb_strlen($name) > 100) {
                flash('err', 'Name is required (maximum 100 characters).');
            } else {
                $table = $action === 'add_dept' ? 'departments' : 'positions';
                // Prevent duplicate rows if Save is clicked more than once or the page is refreshed.
                $dup = (int)db_all($conn, "SELECT COUNT(*) c FROM $table WHERE LOWER(name) = LOWER(?)", 's', [$name])[0]['c'];
                if ($dup > 0) {
                    flash('err', 'That name already exists.');
                } else {
                    db_exec($conn, "INSERT INTO $table (name) VALUES (?)", 's', [$name]);
                    flash('ok', 'Saved.');
                }
            }
        } elseif ($action === 'edit_dept' || $action === 'edit_pos') {
            if ($id === null || $name === '' || mb_strlen($name) > 100) {
                flash('err', 'Invalid request.');
            } else {
                $table = $action === 'edit_dept' ? 'departments' : 'positions';
                db_exec($conn, "UPDATE $table SET name = ? WHERE id = ?", 'si', [$name, $id]);
                flash('ok', 'Updated.');
            }
        } elseif ($action === 'delete_dept' || $action === 'delete_pos') {
            if ($id === null) {
                flash('err', 'Invalid request.');
            } else {
                $col = $action === 'delete_dept' ? 'dept_id' : 'pos_id';
                $used = (int)db_all($conn, "SELECT COUNT(*) c FROM employees WHERE $col = ?", 'i', [$id])[0]['c'];
                if ($used > 0) {
                    flash('err', 'Cannot delete: this record is still assigned to ' . $used . ' employee(s).');
                } else {
                    $table = $action === 'delete_dept' ? 'departments' : 'positions';
                    db_exec($conn, "DELETE FROM $table WHERE id = ?", 'i', [$id]);
                    flash('ok', 'Deleted.');
                }
            }
        } else {
            flash('err', 'Invalid request.');
        }
    } catch (Throwable $e) {
        error_log('[payroll] ' . $e->getMessage());
        flash('err', 'Database error. Please try again.');
    }
    redirect('dep_pos.php');
}

flash('err', 'Invalid request.');
redirect('dep_pos.php');
