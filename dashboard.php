<?php
require_once __DIR__ . '/helpers.php';
require_login();

$recent = db_all($conn, "SELECT lname, fname, emp_no FROM employees ORDER BY id DESC LIMIT 5");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="main-content">
        <div class="top-bar">
            <h2 style="margin:0; color:#003366; font-size:18px;">LCC ADMIN DASHBOARD</h2>
            <?php nav_icons(); ?>
        </div>
        <div class="container">
            <div class="content-card" style="padding:40px; border-left: 8px solid #FFCC00;">
                <h1 style="margin:0; color:#003366;">Welcome Back, <?php echo h($_SESSION['admin']); ?>!</h1>
                <p>All payroll modules are currently operational.</p>
            </div>
            <div class="content-card">
                <div class="card-header">RECENTLY ADDED EMPLOYEES</div>
                <div class="card-body">
                    <?php if (!$recent) { echo '<p style="color:#777">No employees yet.</p>'; } ?>
                    <?php foreach ($recent as $r) { ?>
                        <div style="padding:10px; border-bottom:1px solid #eee;">
                            <b><?php echo h($r['fname'] . ' ' . $r['lname']); ?></b> (ID: <?php echo h($r['emp_no']); ?>)
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
