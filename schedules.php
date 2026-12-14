<?php
require_once 'config.php'; require_login(); $page_title='Schedules'; $error='';
if (is_admin() && $_SERVER['REQUEST_METHOD']==='POST') {
    $studentId = (int)input($_POST, 'student_id');
    $day = input($_POST, 'day_of_week');
    $start = input($_POST, 'start_time');
    $end = input($_POST, 'end_time');
    $timeFormat = '/^([01]\d|2[0-3]):[0-5]\d$/';
    $days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
    $check = $pdo->prepare("SELECT COUNT(*) FROM students WHERE student_id=? AND status='Active'");
    $check->execute([$studentId]);
    if (!$check->fetchColumn() || !in_array($day, $days, true) || !preg_match($timeFormat, $start) || !preg_match($timeFormat, $end)) {
        $error = 'Choose a student, day, and valid times.';
    } elseif ($end <= $start) {
        $error = 'End time must be later than start time.';
    } else {
        $overlap = $pdo->prepare('SELECT COUNT(*) FROM schedules WHERE student_id=? AND day_of_week=? AND start_time < ? AND end_time > ?');
        $overlap->execute([$studentId, $day, $end, $start]);
        if ($overlap->fetchColumn()) {
            $error = 'This schedule overlaps an existing one for that student.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO schedules (student_id,day_of_week,start_time,end_time,location) VALUES (?,?,?,?,?)');
            $stmt->execute([$studentId, $day, $start, $end, input($_POST, 'location')]);
            header('Location: schedules.php?added=1'); exit;
        }
    }
}
if (is_admin()) {
    $students=$pdo->query("SELECT student_id,student_no,full_name FROM students WHERE status='Active' ORDER BY full_name")->fetchAll();
    $schedules=$pdo->query('SELECT sc.*,s.student_no,s.full_name FROM schedules sc JOIN students s ON s.student_id=sc.student_id ORDER BY FIELD(day_of_week,"Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"),sc.start_time')->fetchAll();
} else {
    $stmt=$pdo->prepare('SELECT * FROM schedules WHERE student_id=? ORDER BY FIELD(day_of_week,"Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"),start_time');
    $stmt->execute([current_student_id()]); $schedules=$stmt->fetchAll();
}
require 'header.php';
?>
<h1><?= is_admin()?'Schedule Management':'My Schedule' ?></h1><?php if($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?><?php if(isset($_GET['added'])): ?><div class="success">Schedule saved.</div><?php endif; ?>
<?php if(is_admin()): ?><section class="card"><h2>Assign Schedule</h2><form method="post" class="form-grid"><?= csrf_field() ?><div><label>Student Assistant *</label><select name="student_id" required><option value="">Choose student</option><?php foreach($students as $s): ?><option value="<?= $s['student_id'] ?>"><?= h($s['student_no'].' - '.$s['full_name']) ?></option><?php endforeach; ?></select></div><div><label>Day *</label><select name="day_of_week"><?php foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $d): ?><option><?= $d ?></option><?php endforeach; ?></select></div><div><label>Start Time *</label><input type="time" name="start_time" required></div><div><label>End Time *</label><input type="time" name="end_time" required></div><div><label>Location</label><input name="location"></div><div class="span-all"><button class="btn">Save Schedule</button></div></form></section><?php endif; ?>
<section class="card"><h2>Schedules</h2><div class="table-wrap"><table><thead><tr><?php if(is_admin()): ?><th>Student</th><?php endif; ?><th>Day</th><th>Start</th><th>End</th><th>Location</th></tr></thead><tbody><?php foreach($schedules as $s): ?><tr><?php if(is_admin()): ?><td><?= h($s['student_no'].' - '.$s['full_name']) ?></td><?php endif; ?><td><?= h($s['day_of_week']) ?></td><td><?= h(date('h:i A',strtotime($s['start_time']))) ?></td><td><?= h(date('h:i A',strtotime($s['end_time']))) ?></td><td><?= h($s['location']) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php require 'footer.php'; ?>
