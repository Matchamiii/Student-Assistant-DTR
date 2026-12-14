<?php
require_once 'config.php'; require_login(); $page_title='Change Password'; $error=$success='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $get = fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE user_id=?');
    $stmt->execute([$_SESSION['user_id']]);
    if (!password_verify($get('current'), (string)$stmt->fetchColumn())) {
        $error = 'Current password is incorrect.';
    } elseif (strlen($get('new')) < 8) {
        $error = 'New password must be at least 8 characters.';
    } elseif ($get('new') !== $get('confirm')) {
        $error = 'New passwords do not match.';
    } else {
        $pdo->prepare('UPDATE users SET password_hash=? WHERE user_id=?')->execute([password_hash($get('new'), PASSWORD_DEFAULT), $_SESSION['user_id']]);
        session_regenerate_id(true);
        log_activity($pdo, 'Password Changed');
        $success = 'Password changed.';
    }
}
require 'header.php';
?>
<h1>Change Password</h1><?php if($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?><?php if($success): ?><div class="success"><?= h($success) ?></div><?php endif; ?>
<section class="card"><form method="post"><?= csrf_field() ?><label>Current Password</label><input type="password" name="current" required><label>New Password</label><input type="password" name="new" minlength="8" required><label>Confirm New Password</label><input type="password" name="confirm" minlength="8" required><button class="btn">Update Password</button></form></section>
<?php require 'footer.php'; ?>
