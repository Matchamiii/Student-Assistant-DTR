<?php
require_once 'config.php'; require_login(); $page_title='DTR Reports';
function valid_date(string $value, string $fallback): string {
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return ($d && $d->format('Y-m-d') === $value) ? $value : $fallback;
}
$from=valid_date(input($_GET,'from'), date('Y-m-01')); $to=valid_date(input($_GET,'to'), date('Y-m-d'));
if ($from > $to) { [$from, $to] = [$to, $from]; }
if(is_admin()) {
    $stmt=$pdo->prepare('SELECT a.*,s.student_no,s.full_name FROM attendance a JOIN students s ON s.student_id=a.student_id WHERE a.attendance_date BETWEEN ? AND ? ORDER BY s.full_name,a.attendance_date');
    $stmt->execute([$from,$to]);
} else {
    $stmt=$pdo->prepare('SELECT a.*,s.student_no,s.full_name FROM attendance a JOIN students s ON s.student_id=a.student_id WHERE a.student_id=? AND a.attendance_date BETWEEN ? AND ? ORDER BY a.attendance_date');
    $stmt->execute([current_student_id(),$from,$to]);
}
$rows=$stmt->fetchAll();
require 'header.php';
?>
<h1>DTR Reports</h1><section class="card"><form method="get" class="form-grid"><div><label>From</label><input type="date" name="from" value="<?= h($from) ?>" required></div><div><label>To</label><input type="date" name="to" value="<?= h($to) ?>" required></div><div class="span-all"><button class="btn">Filter</button> <button type="button" class="btn secondary" onclick="window.print()">Print / Save PDF</button></div></form></section>
<section class="card"><h2>Daily Time Record</h2><p>Period: <?= h($from) ?> to <?= h($to) ?></p><div class="table-wrap"><table><thead><tr><?php if(is_admin()): ?><th>Student</th><?php endif; ?><th>Date</th><th>Time In</th><th>Time Out</th><th>Hours Worked</th><th>Status</th></tr></thead><tbody>
<?php foreach($rows as $r): $hours='—'; if($r['check_in_time'] && $r['check_out_time']) {$seconds=strtotime($r['check_out_time'])-strtotime($r['check_in_time']); $hours=number_format(max(0,$seconds)/3600,2).' hrs';} ?>
<tr><?php if(is_admin()): ?><td><?= h($r['student_no'].' - '.$r['full_name']) ?></td><?php endif; ?><td><?= h($r['attendance_date']) ?></td><td><?= h($r['check_in_time'] ?? '—') ?></td><td><?= h($r['check_out_time'] ?? '—') ?></td><td><?= h($hours) ?></td><td><?= h($r['status']) ?></td></tr>
<?php endforeach; ?><?php if(!$rows): ?><tr><td colspan="<?= is_admin()?6:5 ?>">No records for this period.</td></tr><?php endif; ?></tbody></table></div></section>
<?php require 'footer.php'; ?>
