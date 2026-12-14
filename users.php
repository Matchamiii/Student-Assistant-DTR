<?php
require_once 'config.php'; require_admin(); $page_title='User Accounts'; $error='';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action = input($_POST, 'action');
    if ($action === 'create') {
        $username = input($_POST, 'username');
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $role = $pdo->prepare('SELECT role_id, role_name FROM roles WHERE role_name=?');
        $role->execute([input($_POST, 'role')]); $role = $role->fetch();
        $sid = (int)input($_POST, 'student_id') ?: null;
        if ($role && $role['role_name'] === 'Admin') { $sid = null; }

        if (!$role || $username === '' || strlen($password) < 8) {
            $error = 'Enter a username, a role, and a password of at least 8 characters.';
        } elseif ($role['role_name'] === 'Student Assistant' && !$sid) {
            $error = 'A student assistant account must be linked to a student profile.';
        } else {
            if ($sid) {
                $linked = $pdo->prepare('SELECT COUNT(*) FROM users WHERE student_id=?'); $linked->execute([$sid]);
                if ($linked->fetchColumn()) { $error = 'That student already has an account.'; }
            }
            if (!$error) {
                try {
                    $stmt=$pdo->prepare('INSERT INTO users (student_id,username,password_hash,role_id,email) VALUES (?,?,?,?,?)');
                    $stmt->execute([$sid,$username,password_hash($password,PASSWORD_DEFAULT),$role['role_id'],input($_POST,'email')]);
                    log_activity($pdo, 'Account Created', 'Created account: '.$username);
                    header('Location: users.php?done=created'); exit;
                } catch(PDOException $e) { $error='Could not create account. Username may already exist.'; }
            }
        }
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE user_id=?');
        $stmt->execute([(int)input($_POST, 'user_id')]); $target = $stmt->fetch();

        if (!$target || (int)$target['user_id'] === (int)$_SESSION['user_id']) {
            $error = 'You cannot change that account.';
        } elseif ($action === 'approve' && $target['status'] === 'Pending') {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE users SET status='Active' WHERE user_id=?")->execute([$target['user_id']]);
            $pdo->prepare("UPDATE students SET status='Active' WHERE student_id=?")->execute([$target['student_id']]);
            log_activity($pdo, 'Account Approved', 'Approved account: '.$target['username']);
            $pdo->commit();
            header('Location: users.php?done=approved'); exit;
        } elseif ($action === 'reject' && $target['status'] === 'Pending') {
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM users WHERE user_id=?')->execute([$target['user_id']]);
            // Removes only a profile created by the registration (still Inactive, with no records).
            $pdo->prepare("DELETE FROM students WHERE student_id=? AND status='Inactive'
                AND NOT EXISTS (SELECT 1 FROM attendance a WHERE a.student_id=students.student_id)
                AND NOT EXISTS (SELECT 1 FROM schedules sc WHERE sc.student_id=students.student_id)")->execute([$target['student_id']]);
            log_activity($pdo, 'Account Rejected', 'Rejected registration: '.$target['username']);
            $pdo->commit();
            header('Location: users.php?done=rejected'); exit;
        } elseif (($action === 'deactivate' && $target['status'] === 'Active') || ($action === 'activate' && $target['status'] === 'Inactive')) {
            $status = $action === 'activate' ? 'Active' : 'Inactive';
            $pdo->prepare('UPDATE users SET status=? WHERE user_id=?')->execute([$status,$target['user_id']]);
            log_activity($pdo, 'Account Status', $target['username'].' set to '.$status);
            header('Location: users.php?done=updated'); exit;
        } else {
            $error = 'That action is no longer available for this account.';
        }
    }
}

$messages = ['created'=>'Account created.','approved'=>'Registration approved.','rejected'=>'Registration rejected.','updated'=>'Account updated.'];
$message = $messages[input($_GET,'done')] ?? '';
$roles=$pdo->query('SELECT * FROM roles ORDER BY role_id')->fetchAll();
$students=$pdo->query("SELECT student_id,student_no,full_name FROM students s WHERE status='Active' AND NOT EXISTS (SELECT 1 FROM users u WHERE u.student_id=s.student_id) ORDER BY full_name")->fetchAll();
$users=$pdo->query("SELECT u.user_id,u.username,u.email,u.status,r.role_name,s.full_name,s.student_no FROM users u JOIN roles r ON r.role_id=u.role_id LEFT JOIN students s ON s.student_id=u.student_id ORDER BY (u.status='Pending') DESC, u.user_id DESC")->fetchAll();
require 'header.php';

function action_button(int $id, string $action, string $label, string $class = ''): string {
    return '<form method="post">'.csrf_field().'<input type="hidden" name="user_id" value="'.$id.'"><input type="hidden" name="action" value="'.$action.'"><button class="btn '.$class.'">'.$label.'</button></form>';
}
?>
<h1>User Accounts</h1><?php if($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?><?php if($message): ?><div class="success"><?= h($message) ?></div><?php endif; ?>
<section class="card"><h2>Create Account</h2><form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="create"><div><label>Username *</label><input name="username" maxlength="80" required></div><div><label>Password *</label><input type="password" name="password" minlength="8" required></div><div><label>Email</label><input type="email" name="email"></div><div><label>Role *</label><select name="role"><?php foreach($roles as $r): ?><option><?= h($r['role_name']) ?></option><?php endforeach; ?></select></div><div><label>Link Student Profile (for student assistant)</label><select name="student_id"><option value="">No student profile</option><?php foreach($students as $s): ?><option value="<?= (int)$s['student_id'] ?>"><?= h($s['student_no'].' - '.$s['full_name']) ?></option><?php endforeach; ?></select></div><div class="span-all"><button class="btn">Create Account</button></div></form></section>
<section class="card"><h2>Registered Accounts</h2><div class="table-wrap"><table><thead><tr><th>Username</th><th>Student No.</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($users as $u): $id=(int)$u['user_id']; ?><tr><td><?= h($u['username']) ?></td><td><?= h($u['student_no'] ?? '—') ?></td><td><?= h($u['full_name'] ?? '—') ?></td><td><?= h($u['email']) ?></td><td><?= h($u['role_name']) ?></td><td><span class="pill"><?= h($u['status']) ?></span></td><td><div class="actions"><?php
if ($id === (int)$_SESSION['user_id']) { echo '—'; }
elseif ($u['status'] === 'Pending') { echo action_button($id,'approve','Approve').action_button($id,'reject','Reject','secondary'); }
elseif ($u['status'] === 'Active') { echo action_button($id,'deactivate','Deactivate','secondary'); }
else { echo action_button($id,'activate','Activate'); }
?></div></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php require 'footer.php'; ?>
