<?php
// student.php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_role('student');

$semester = $_GET['semester'] ?? '';

$q = "SELECT t.*, s.code as sub_code, s.title as sub_title, u.name as teacher_name, c.name as room_name
      FROM timetable t
      JOIN subjects s ON s.id=t.subject_id
      JOIN users u ON u.id=t.teacher_id
      JOIN classrooms c ON c.id=t.classroom_id";
$params = [];
if ($semester) {
    $q .= " WHERE t.semester = :sem";
    $params['sem'] = $semester;
}
$q .= " ORDER BY FIELD(day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), start_time";
$stmt = $pdo->prepare($q);
$stmt->execute($params);
$slots = $stmt->fetchAll();

$semesters = $pdo->query("SELECT DISTINCT semester FROM timetable WHERE semester IS NOT NULL AND semester<>''")->fetchAll(PDO::FETCH_COLUMN);
function h($v){return htmlspecialchars($v);}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Student Dashboard</title>
  <style>
    body{font-family:Inter,Arial,sans-serif;margin:0;background:#fffaf0}
    header{background:#2563eb;color:white;padding:14px}
    .wrap{padding:20px}
    table{width:100%;border-collapse:collapse;background:white;border-radius:8px;overflow:hidden}
    th,td{padding:10px;border-bottom:1px solid #eef0f3}
    form select{padding:8px;border-radius:6px;border:1px solid #e6e9ef}
  </style>
</head>
<body>
<header>
  <div>Student Dashboard — <?=h(current_user()['name'])?> | <a href="logout.php" style="color:white">Logout</a></div>
</header>
<div class="wrap">
  <h3>Class Timetable</h3>
  <form method="get" style="margin-bottom:12px">
    <label>Filter by semester:</label>
    <select name="semester" onchange="this.form.submit()">
      <option value="">All</option>
      <?php foreach($semesters as $s): ?>
        <option value="<?=h($s)?>" <?= $s===$semester ? 'selected':''?>><?=h($s)?></option>
      <?php endforeach; ?>
    </select>
  </form>

  <?php if(empty($slots)): ?>
    <p>No timetable available.</p>
  <?php else: ?>
    <table>
      <thead><tr><th>Day</th><th>Time</th><th>Subject</th><th>Teacher</th><th>Room</th><th>Semester</th></tr></thead>
      <tbody>
        <?php foreach($slots as $s): ?>
          <tr>
            <td><?=h($s['day'])?></td>
            <td><?=h(substr($s['start_time'],0,5).' - '.substr($s['end_time'],0,5))?></td>
            <td><?=h($s['sub_code'].' — '.$s['sub_title'])?></td>
            <td><?=h($s['teacher_name'])?></td>
            <td><?=h($s['room_name'])?></td>
            <td><?=h($s['semester'])?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
</body>
</html>
