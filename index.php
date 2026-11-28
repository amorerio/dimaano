<?php
require_once __DIR__ . '/helpers.php';

$error = '';
if (isset($_POST['login'])) {
    csrf_check();
    $u = trim((string)($_POST['username'] ?? ''));
    $p = (string)($_POST['password'] ?? '');
    $users = db_all($conn, "SELECT id, username, password FROM users WHERE username = ? LIMIT 1", 's', [$u]);
    if ($users && password_matches($p, $users[0]['password'])) {
        $_SESSION['admin'] = $users[0]['username'];
        if (pw_needs_rehash($users[0]['password'])) {
            db_exec($conn, "UPDATE users SET password = ? WHERE id = ?", 'si',
                    [password_hash($p, PASSWORD_DEFAULT), (int)$users[0]['id']]);
        }
        redirect('dashboard.php');
    }
    $error = 'Invalid Access';
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>LCC Admin Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-body">
    <div class="login-container">
        <h2>ADMIN PORTAL</h2>
        <p>Lipa City Colleges Payroll System</p>
        <?php if ($error !== '') { echo '<p style="color:#b91c1c;font-weight:bold">' . h($error) . '</p>'; } ?>
        <form method="POST">
            <?php echo csrf_field(); ?>
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="login" class="btn-yellow" style="width:100%; margin-top:10px;">SIGN IN</button>
        </form>
    </div>
</body>
</html>
