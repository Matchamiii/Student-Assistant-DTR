<?php
require_once 'config.php'; require_login();
$page_title = 'Attendance';
$error = $success = '';
$sid = current_student_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !is_admin()) {
    $action = input($_POST, 'action');
    if (!$sid) { $error = 'Your account is not linked to a student profile. Contact the administrator.'; }
    else {
        $today = date('Y-m-d');
        $stmt = $pdo->prepare('SELECT a.*, sc.start_time, sc.schedule_id AS sched_id FROM attendance a LEFT JOIN schedules sc ON sc.schedule_id=a.schedule_id WHERE a.student_id=? AND a.attendance_date=?');
        $stmt->execute([$sid, $today]); $record = $stmt->fetch();
        if ($action === 'time_in' && !$record) {
            $day = date('l');
            $sch = $pdo->prepare('SELECT * FROM schedules WHERE student_id=? AND day_of_week=? ORDER BY start_time LIMIT 1');
            $sch->execute([$sid, $day]); $schedule = $sch->fetch();
            $now = date('Y-m-d H:i:s');
            $status = ($schedule && date('H:i:s') > $schedule['start_time']) ? 'Late' : 'Present';
            try {
                $ins = $pdo->prepare('INSERT INTO attendance (student_id,schedule_id,attendance_date,check_in_time,status) VALUES (?,?,?,?,?)');
                $ins->execute([$sid, $schedule['schedule_id'] ?? null, $today, $now, $status]);
                log_activity($pdo, 'Time In', 'Recorded time-in at '.$now);
                $success = 'Time-in recorded successfully.';
            } catch (PDOException $e) {
                $error = 'Could not record time-in. You may already have a record for today.';
            }
        } elseif ($action === 'time_out' && $record && $record['check_in_time'] && !$record['check_out_time']) {
            $now = date('Y-m-d H:i:s');
            $upd = $pdo->prepare('UPDATE attendance SET check_out_time=? WHERE attendance_id=? AND check_out_time IS NULL');
            $upd->execute([$now, $record['attendance_id']]);
            log_activity($pdo, 'Time Out', 'Recorded time-out at '.$now);
            $success = 'Time-out recorded successfully.';
        } else { $error = 'This action is not available. Check your attendance record for today.'; }
    }
}
if (is_admin()) {
    $records = $pdo->query("SELECT a.*, s.student_no, s.full_name FROM attendance a JOIN students s ON s.student_id=a.student_id ORDER BY a.attendance_date DESC, a.check_in_time DESC LIMIT 200")->fetchAll();
} else {
    $stmt = $pdo->prepare('SELECT * FROM attendance WHERE student_id=? ORDER BY attendance_date DESC LIMIT 100');
    $stmt->execute([$sid]); $records = $stmt->fetchAll();
    $stmt = $pdo->prepare('SELECT * FROM attendance WHERE student_id=? AND attendance_date=CURDATE()');
    $stmt->execute([$sid]); $today = $stmt->fetch();
}
require 'header.php';
?>
<h1><?= is_admin() ? 'Attendance Monitoring' : 'My Attendance' ?></h1>
<?php if ($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?><?php if ($success): ?><div class="success"><?= h($success) ?></div><?php endif; ?>
<?php if (!is_admin()): ?>
<section class="card"><h2>Today's Time Record</h2>
<p>Date: <b><?= date('F d, Y') ?></b></p>
<p>Time in: <b><?= h($today['check_in_time'] ?? 'Not yet recorded') ?></b></p>
<p>Time out: <b><?= h($today['check_out_time'] ?? 'Not yet recorded') ?></b></p>
<div class="actions"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="time_in"><button class="btn" <?= !empty($today) ? 'disabled' : '' ?>>Time In</button></form>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="time_out"><button class="btn secondary" <?= (empty($today['check_in_time']) || !empty($today['check_out_time'])) ? 'disabled' : '' ?>>Time Out</button></form></div>
<p class="small muted">Time is recorded using the server's configured time zone. Confirm your PHP/server time zone before deployment.</p></section>
<?php endif; ?>
<section class="card"><h2>Attendance Records</h2><div class="table-wrap"><table><thead><tr><?php if (is_admin()): ?><th>Student</th><?php endif; ?><th>Date</th><th>Time In</th><th>Time Out</th><th>Status</th><th>Remarks</th></tr></thead><tbody>
<?php foreach ($records as $r): ?><tr><?php if (is_admin()): ?><td><?= h($r['student_no'].' - '.$r['full_name']) ?></td><?php endif; ?><td><?= h($r['attendance_date']) ?></td><td><?= h($r['check_in_time'] ?? '—') ?></td><td><?= h($r['check_out_time'] ?? '—') ?></td><td><span class="pill"><?= h($r['status']) ?></span></td><td><?= h($r['remarks'] ?? '') ?></td></tr><?php endforeach; ?>
<?php if (!$records): ?><tr><td colspan="<?= is_admin()?6:5 ?>">No attendance records found.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php require 'footer.php'; ?>
