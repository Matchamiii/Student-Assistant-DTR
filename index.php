<?php
require_once 'config.php'; require_login();
$page_title = 'Dashboard';
if (is_admin()) {
    $students = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status='Active'")->fetchColumn();
    $today = (int)$pdo->query("SELECT COUNT(*) FROM attendance WHERE attendance_date=CURDATE() AND status IN ('Present','Late')")->fetchColumn();
    $late = (int)$pdo->query("SELECT COUNT(*) FROM attendance WHERE attendance_date=CURDATE() AND status='Late'")->fetchColumn();
    $open = (int)$pdo->query("SELECT COUNT(*) FROM attendance WHERE attendance_date=CURDATE() AND check_in_time IS NOT NULL AND check_out_time IS NULL")->fetchColumn();
} else {
    $sid = current_student_id();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE student_id=? AND MONTH(attendance_date)=MONTH(CURDATE()) AND YEAR(attendance_date)=YEAR(CURDATE())");
    $stmt->execute([$sid]); $monthCount = (int)$stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE student_id=? AND attendance_date=CURDATE()");
    $stmt->execute([$sid]); $todayRecord = $stmt->fetch();
}
require 'header.php';
?>
<h1>Welcome, <?= h($_SESSION['full_name'] ?? '') ?>!</h1><p class="muted">Student Assistant Daily Time Record and Attendance Monitoring System</p>
<?php if (is_admin()): ?>
<div class="stats"><div class="stat"><span>Active Students</span><strong><?= $students ?></strong></div><div class="stat"><span>Present Today</span><strong><?= $today ?></strong></div><div class="stat"><span>Late Today</span><strong><?= $late ?></strong></div><div class="stat"><span>Currently Timed In</span><strong><?= $open ?></strong></div></div>
<section class="card"><h2>Administrator Overview</h2><p>Manage student assistant profiles, schedules, attendance records, user accounts, and DTR reports using the navigation menu.</p></section>
<?php else: ?>
<div class="stats"><div class="stat"><span>Attendance Records This Month</span><strong><?= $monthCount ?></strong></div><div class="stat"><span>Today's Status</span><strong><?= h($todayRecord['status'] ?? 'No record') ?></strong></div></div>
<section class="card"><h2>Today's Attendance</h2>
<?php if ($todayRecord): ?>
<p>Time in: <b><?= h($todayRecord['check_in_time'] ?? '—') ?></b></p><p>Time out: <b><?= h($todayRecord['check_out_time'] ?? 'Not yet timed out') ?></b></p>
<?php else: ?><p>You have no attendance record today. Use the attendance page to time in.</p><?php endif; ?>
<a class="btn" href="attendance.php">Open Attendance</a></section>
<?php endif; ?>
<?php require 'footer.php'; ?>
