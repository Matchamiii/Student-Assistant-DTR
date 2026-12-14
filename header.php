<?php require_once 'config.php'; require_login(); ?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= h($page_title ?? 'Dashboard') ?> | Student Assistant DTR</title><link rel="stylesheet" href="style.css"></head><body>
<header class="topbar"><a class="brand" href="index.php">Student Assistant DTR</a><div class="top-user"><?= h($_SESSION['full_name'] ?? $_SESSION['username']) ?> · <?= h($_SESSION['role']) ?> <a href="account.php">Password</a><a href="logout.php">Logout</a></div></header>
<div class="layout"><aside class="sidebar">
<a href="index.php">Dashboard</a>
<?php if (is_admin()): ?>
<a href="students.php">Students</a><a href="schedules.php">Schedules</a><a href="attendance.php">Attendance</a><a href="reports.php">DTR Reports</a><a href="users.php">User Accounts</a><a href="activity.php">Activity Logs</a>
<?php else: ?>
<a href="attendance.php">My Attendance</a><a href="schedules.php">My Schedule</a><a href="reports.php">My DTR</a>
<?php endif; ?>
</aside><main class="content">
