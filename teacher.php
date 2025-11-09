<?php
// teacher.php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_role('teacher');

$uid = current_user()['id'];

$stmt = $pdo->prepare("SELECT t.*, s.code as sub_code, s.title as sub_title, c.name as room_name
                       FROM timetable t
                       JOIN subjects s ON s.id=t.subject_id
                       JOIN classrooms c ON c.id=t.classroom_id
                       WHERE t.teacher_id = :tid
                       ORDER BY FIELD(day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), start_time");
$stmt->execute(['tid'=>$uid]);
$slots = $stmt->fetchAll();
function h($v){return htmlspecialchars($v);}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Teacher Dashboard</title>
  <style>
    body{font-family:Inter,Arial,sans-serif;margin:0;background:#f7fbff}
    header{background:#7c3aed;color:white;padding:14px}
    .wrap{padding:20px}
    table{width:100%;border-collapse:collapse;background:white;border-radius:8px;overflow:hidden}
    th,td{padding:10px;border-bottom:1px solid #eef0f3}
  </style>
</head>
<body>
<header>
  <div>Teacher Dashboard — <?=h(current_user()['name'])?> | <a href="logout.php" style="color:white">Logout</a></div>
</header>
<div class="wrap">
  <h3>Your Assigned Timetable</h3>
  <?php if(empty($slots)): ?>
    <p>No classes scheduled yet.</p>
  <?php else: ?>
    <table>
      <thead><tr><th>Day</th><th>Time</th><th>Subject</th><th>Room</th><th>Semester</th></tr></thead>
      <tbody>
        <?php foreach($slots as $s): ?>
          <tr>
            <td><?=h($s['day'])?></td>
            <td><?=h(substr($s['start_time'],0,5).' - '.substr($s['end_time'],0,5))?></td>
            <td><?=h($s['sub_code'].' — '.$s['sub_title'])?></td>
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
