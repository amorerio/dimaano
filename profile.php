<?php
require_once __DIR__ . '/helpers.php';
require_login();

$username = (string)$_SESSION['admin'];
$users = db_all($conn, "SELECT id, username, password FROM users WHERE username = ? LIMIT 1", 's', [$username]);
if (!$users) {
    // Session no longer matches a user (e.g. account was removed) — force a fresh login.
    session_destroy();
    redirect('index.php');
}
$user = $users[0];
$isHashed = !pw_needs_rehash($user['password']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $current = (string)($_POST['current_password'] ?? '');
    $new     = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (!password_matches($current, $user['password'])) {
        flash('err', 'Current password is incorrect.');
    } elseif (mb_strlen($new) < 6) {
        flash('err', 'New password must be at least 6 characters.');
    } elseif ($new !== $confirm) {
        flash('err', 'New passwords do not match.');
    } elseif (password_matches($new, $user['password'])) {
        flash('err', 'New password must be different from the current one.');
    } else {
        db_exec($conn, "UPDATE users SET password = ? WHERE id = ?", 'si',
                [password_hash($new, PASSWORD_DEFAULT), (int)$user['id']]);
        flash('ok', 'Password changed successfully.');
    }
    redirect('profile.php');
}

page_start('Admin Profile', 'ADMIN PROFILE');
?>
<div class="content-card" style="max-width:600px;">
    <div class="card-header">ACCOUNT DETAILS</div>
    <div class="card-body">
        <div class="profile-row"><span>Username</span><strong><?php echo h($user['username']); ?></strong></div>
        <div class="profile-row"><span>Role</span><strong>Administrator</strong></div>
        <div class="profile-row"><span>Account ID</span><strong>#<?php echo (int)$user['id']; ?></strong></div>
        <div class="profile-row"><span>Password storage</span>
            <strong style="color:<?php echo $isHashed ? '#28a745' : '#b91c1c'; ?>">
                <?php echo $isHashed ? 'Secure hash (bcrypt/Argon2)' : 'Legacy plaintext — change it below'; ?>
            </strong>
        </div>
    </div>
</div>

<div class="content-card" style="max-width:600px;">
    <div class="card-header">CHANGE PASSWORD</div>
    <div class="card-body">
        <form method="POST" class="profile-form">
            <?php echo csrf_field(); ?>
            <div class="fld"><label>Current password</label><input type="password" name="current_password" autocomplete="current-password" required></div>
            <div class="fld"><label>New password</label><input type="password" name="new_password" autocomplete="new-password" minlength="6" required></div>
            <div class="fld"><label>Confirm new password</label><input type="password" name="confirm_password" autocomplete="new-password" minlength="6" required></div>
            <button type="submit" class="btn-yellow">UPDATE PASSWORD</button>
        </form>
    </div>
</div>
<?php page_end(); ?>
