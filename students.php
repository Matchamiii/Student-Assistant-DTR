<?php
require_once 'config.php'; require_admin();
$page_title='Students'; $error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $no = input($_POST, 'student_no');
    $name = input($_POST, 'full_name');
    if ($no === '' || $name === '') {
        $error = 'Student number and full name are required.';
    } else {
        try {
            $stmt=$pdo->prepare('INSERT INTO students (student_no,full_name,course,year_level,contact_no,department_id) VALUES (?,?,?,?,?,?)');
            $stmt->execute([$no, $name, input($_POST,'course'), input($_POST,'year_level'), input($_POST,'contact_no'), input($_POST,'department_id') ?: null]);
            header('Location: students.php?added=1'); exit;
        } catch (PDOException $e) { $error='Could not add student. Student number may already exist.'; }
    }
}
$students=$pdo->query('SELECT s.*,d.department_name FROM students s LEFT JOIN departments d ON d.department_id=s.department_id ORDER BY s.full_name')->fetchAll();
$departments=$pdo->query('SELECT * FROM departments ORDER BY department_name')->fetchAll();
require 'header.php';
?>
<h1>Student Management</h1><?php if ($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?><?php if (isset($_GET['added'])): ?><div class="success">Student added.</div><?php endif; ?>
<section class="card"><h2>Add Student Assistant</h2><form method="post" class="form-grid"><?= csrf_field() ?>
<div><label>Student Number *</label><input name="student_no" required></div><div><label>Full Name *</label><input name="full_name" required></div><div><label>Course</label><input name="course"></div><div><label>Year Level</label><input name="year_level"></div><div><label>Contact Number</label><input name="contact_no"></div><div><label>Department</label><select name="department_id"><option value="">Select department</option><?php foreach($departments as $d): ?><option value="<?= $d['department_id'] ?>"><?= h($d['department_name']) ?></option><?php endforeach; ?></select></div>
<div class="span-all"><button class="btn">Save Student</button></div></form></section>
<section class="card"><h2>Student Assistants</h2><div class="table-wrap"><table><thead><tr><th>Student No.</th><th>Name</th><th>Course</th><th>Year</th><th>Department</th><th>Status</th></tr></thead><tbody><?php foreach($students as $s): ?><tr><td><?= h($s['student_no']) ?></td><td><?= h($s['full_name']) ?></td><td><?= h($s['course']) ?></td><td><?= h($s['year_level']) ?></td><td><?= h($s['department_name'] ?? '—') ?></td><td><?= h($s['status']) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php require 'footer.php'; ?>
