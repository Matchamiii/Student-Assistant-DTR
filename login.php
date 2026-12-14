<?php
require_once 'config.php';
if (logged_in()) { header('Location: index.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = input($_POST, 'username');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $stmt = $pdo->prepare("SELECT u.*, r.role_name, s.full_name FROM users u JOIN roles r ON r.role_id=u.role_id LEFT JOIN students s ON s.student_id=u.student_id WHERE u.username=? LIMIT 1");
    $stmt->execute([$username]);
    $account = $stmt->fetch();
    $valid = $account && password_verify($password, $account['password_hash']);
    if ($valid && $account['status'] === 'Active') {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$account['user_id'];
        $_SESSION['username'] = $account['username'];
        $_SESSION['role'] = $account['role_name'];
        $_SESSION['student_id'] = $account['student_id'] ? (int)$account['student_id'] : null;
        $_SESSION['full_name'] = $account['full_name'] ?: $account['username'];
        header('Location: index.php'); exit;
    }
    $error = ($valid && $account['status'] === 'Pending')
        ? 'Your registration is still waiting for administrator approval.'
        : 'Invalid username or password, or the account is inactive.';
}
?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Login | Student Assistant DTR</title><link rel="stylesheet" href="style.css"></head>
<body class="center-page"><main class="login-card"><div class="brand-mark">SA</div><h1>Student Assistant DTR</h1><p class="muted">Attendance Monitoring System</p>
<?php if ($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?><label>Username</label><input name="username" required autofocus>
<label>Password</label><input type="password" name="password" required>
<button class="btn full" type="submit">Log In</button></form>
<p class="small muted">Student assistant without an account? <a href="register.php">Register here</a>.</p></main></body></html>
