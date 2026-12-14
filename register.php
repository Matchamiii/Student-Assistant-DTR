<?php
require_once 'config.php';
if (logged_in()) { header('Location: index.php'); exit; }

$error = '';
$done = false;
$fields = ['student_no','full_name','course','year_level','contact_no','department_id','username','email'];
$old = [];
foreach ($fields as $f) { $old[$f] = input($_POST, $f); }
$departments = $pdo->query('SELECT * FROM departments ORDER BY department_name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm  = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
    $departmentId = in_array((int)$old['department_id'], array_map('intval', array_column($departments, 'department_id')), true)
        ? (int)$old['department_id'] : null;
    $limits = ['student_no'=>40,'full_name'=>150,'course'=>100,'year_level'=>30,'contact_no'=>30,'email'=>150];

    foreach ($limits as $f => $max) {
        if (mb_strlen($old[$f]) > $max) { $error = 'One of the fields is too long.'; }
    }
    if ($error) {
        // keep the message above
    } elseif ($old['student_no'] === '' || $old['full_name'] === '') {
        $error = 'Student number and full name are required.';
    } elseif (!preg_match('/^[A-Za-z0-9_.-]{4,80}$/', $old['username'])) {
        $error = 'Username must be 4 to 80 characters: letters, numbers, dot, dash, or underscore.';
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT student_id, full_name, status FROM students WHERE student_no=? FOR UPDATE');
            $stmt->execute([$old['student_no']]);
            $student = $stmt->fetch();

            if ($student) {
                // The administrator already added this student: link only if the name matches.
                $linked = $pdo->prepare('SELECT COUNT(*) FROM users WHERE student_id=?');
                $linked->execute([$student['student_id']]);
                if ($student['status'] !== 'Active' || $linked->fetchColumn() || mb_strtolower($student['full_name']) !== mb_strtolower($old['full_name'])) {
                    throw new RuntimeException('We could not register this student number. Please contact the administrator.');
                }
                $studentId = (int)$student['student_id'];
            } else {
                // New profile stays Inactive until the administrator approves it.
                $ins = $pdo->prepare("INSERT INTO students (student_no,full_name,course,year_level,contact_no,department_id,status) VALUES (?,?,?,?,?,?,'Inactive')");
                $ins->execute([$old['student_no'],$old['full_name'],$old['course'],$old['year_level'],$old['contact_no'],$departmentId]);
                $studentId = (int)$pdo->lastInsertId();
            }

            // The role is fixed here, so nobody can register as Admin.
            $roleId = $pdo->query("SELECT role_id FROM roles WHERE role_name='Student Assistant'")->fetchColumn();
            $ins = $pdo->prepare("INSERT INTO users (student_id,username,password_hash,role_id,email,status) VALUES (?,?,?,?,?,'Pending')");
            $ins->execute([$studentId,$old['username'],password_hash($password, PASSWORD_DEFAULT),$roleId,$old['email']]);
            $userId = (int)$pdo->lastInsertId();

            $log = $pdo->prepare('INSERT INTO activity_logs (user_id,student_id,activity_type,description) VALUES (?,?,?,?)');
            $log->execute([$userId,$studentId,'Registration','New account waiting for approval: '.$old['username']]);
            $pdo->commit();
            $done = true;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $error = 'Registration failed. The username may already be taken.';
        } catch (RuntimeException $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}
?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Register | Student Assistant DTR</title><link rel="stylesheet" href="style.css"></head>
<body class="center-page"><main class="login-card wide"><div class="brand-mark">SA</div><h1>Student Assistant Registration</h1>
<?php if ($done): ?>
<div class="success">Registration submitted. You can log in after the administrator approves your account.</div>
<a class="btn full" href="login.php">Back to Login</a>
<?php else: ?>
<?php if ($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?>
<form method="post" class="form-grid"><?= csrf_field() ?>
<div><label>Student Number *</label><input name="student_no" maxlength="40" value="<?= h($old['student_no']) ?>" required></div>
<div><label>Full Name *</label><input name="full_name" maxlength="150" value="<?= h($old['full_name']) ?>" required></div>
<div><label>Course</label><input name="course" maxlength="100" value="<?= h($old['course']) ?>"></div>
<div><label>Year Level</label><input name="year_level" maxlength="30" value="<?= h($old['year_level']) ?>"></div>
<div><label>Contact Number</label><input name="contact_no" maxlength="30" value="<?= h($old['contact_no']) ?>"></div>
<div><label>Department</label><select name="department_id"><option value="">Select department</option><?php foreach ($departments as $d): ?><option value="<?= (int)$d['department_id'] ?>" <?= $old['department_id'] === (string)$d['department_id'] ? 'selected' : '' ?>><?= h($d['department_name']) ?></option><?php endforeach; ?></select></div>
<div><label>Username *</label><input name="username" minlength="4" maxlength="80" value="<?= h($old['username']) ?>" required></div>
<div><label>Email *</label><input type="email" name="email" maxlength="150" value="<?= h($old['email']) ?>" required></div>
<div><label>Password *</label><input type="password" name="password" minlength="8" required></div>
<div><label>Confirm Password *</label><input type="password" name="confirm_password" minlength="8" required></div>
<div class="span-all"><button class="btn full">Register</button></div>
</form>
<p class="small muted">Already registered? <a href="login.php">Log in</a>.</p>
<?php endif; ?>
</main></body></html>
