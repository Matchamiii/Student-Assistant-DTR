<?php
require_once 'config.php'; require_admin(); $page_title='Activity Logs';
$logs=$pdo->query('SELECT l.*,u.username,s.full_name FROM activity_logs l LEFT JOIN users u ON u.user_id=l.user_id LEFT JOIN students s ON s.student_id=l.student_id ORDER BY l.date_time DESC LIMIT 300')->fetchAll();
require 'header.php';
?>
<h1>Activity Logs</h1><section class="card"><div class="table-wrap"><table><thead><tr><th>Date & Time</th><th>User</th><th>Student</th><th>Activity</th><th>Description</th></tr></thead><tbody><?php foreach($logs as $l): ?><tr><td><?= h($l['date_time']) ?></td><td><?= h($l['username'] ?? '—') ?></td><td><?= h($l['full_name'] ?? '—') ?></td><td><?= h($l['activity_type']) ?></td><td><?= h($l['description']) ?></td></tr><?php endforeach; ?><?php if(!$logs): ?><tr><td colspan="5">No activity yet.</td></tr><?php endif; ?></tbody></table></div></section>
<?php require 'footer.php'; ?>
