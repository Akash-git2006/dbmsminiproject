<?php
// admin.php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_role('admin');

$page = $_GET['page'] ?? 'home';
$action = $_REQUEST['action'] ?? '';
$messages = [];

/* ---------------------------
   Helper functions
   --------------------------- */
function h($v){ return htmlspecialchars($v); }

/* ---------------------------
   CRUD: teachers / students
   --------------------------- */
if ($page === 'users') {
    // add user (teacher/student)
    if ($action === 'add' && $_SERVER['REQUEST_METHOD']==='POST') {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $role = $_POST['role'] === 'teacher' ? 'teacher' : 'student';
        $pass = $_POST['password'] ?: 'password123';
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $phone = $_POST['phone'] ?? '';
        $stmt = $pdo->prepare("INSERT INTO users (name,email,password,role,phone) VALUES (?,?,?,?,?)");
        try {
            $stmt->execute([$name,$email,$hash,$role,$phone]);
            $messages[] = "User added.";
        } catch (Exception $e) {
            $messages[] = "Error: " . $e->getMessage();
        }
    }
    // delete user
    if ($action === 'delete' && !empty($_GET['id'])) {
        $id = (int)$_GET['id'];
        $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
        $messages[] = "User removed.";
    }
    // fetch
    $users = $pdo->query("SELECT id,name,email,role,phone FROM users ORDER BY role DESC, name")->fetchAll();
}

/* ---------------------------
   CRUD: subjects
   --------------------------- */
if ($page === 'subjects') {
    if ($action === 'add' && $_SERVER['REQUEST_METHOD']==='POST') {
        $code = trim($_POST['code']);
        $title = trim($_POST['title']);
        try {
            $pdo->prepare("INSERT INTO subjects (code,title) VALUES (?,?)")->execute([$code,$title]);
            $messages[] = "Subject added.";
        } catch (Exception $e){
            $messages[] = "Error: ".$e->getMessage();
        }
    }
    if ($action === 'delete' && !empty($_GET['id'])) {
        $pdo->prepare("DELETE FROM subjects WHERE id=?")->execute([(int)$_GET['id']]);
        $messages[] = "Deleted.";
    }
    $subjects = $pdo->query("SELECT * FROM subjects ORDER BY code")->fetchAll();
}

/* ---------------------------
   CRUD: classrooms
   --------------------------- */
if ($page === 'rooms') {
    if ($action === 'add' && $_SERVER['REQUEST_METHOD']==='POST') {
        $name = trim($_POST['name']);
        $cap = (int)$_POST['capacity'];
        try {
            $pdo->prepare("INSERT INTO classrooms (name,capacity) VALUES (?,?)")->execute([$name,$cap]);
            $messages[] = "Room added.";
        } catch (Exception $e) { $messages[] = "Error: ".$e->getMessage(); }
    }
    if ($action === 'delete' && !empty($_GET['id'])) {
        $pdo->prepare("DELETE FROM classrooms WHERE id=?")->execute([(int)$_GET['id']]);
        $messages[] = "Deleted.";
    }
    $rooms = $pdo->query("SELECT * FROM classrooms ORDER BY name")->fetchAll();
}

/* ---------------------------
   CRUD: timetable
   --------------------------- */
if ($page === 'timetable') {
    // add entry with conflict checks
    if ($action === 'add' && $_SERVER['REQUEST_METHOD']==='POST') {
        $subject_id = (int)$_POST['subject_id'];
        $teacher_id = (int)$_POST['teacher_id'];
        $classroom_id = (int)$_POST['classroom_id'];
        $day = $_POST['day'];
        $start = $_POST['start_time'];
        $end = $_POST['end_time'];
        $semester = $_POST['semester'] ?? null;

        // basic validation: start < end
        if ($start >= $end) {
            $messages[] = "Start time must be before end time.";
        } else {
            // conflict check: same teacher overlapping, same classroom overlapping, same subject+slot
            $conflictSql = "SELECT * FROM timetable WHERE day=:day AND (
                (teacher_id=:teacher AND NOT (end_time<=:start OR start_time>=:end))
                OR (classroom_id=:room AND NOT (end_time<=:start OR start_time>=:end))
            )";
            $stmt = $pdo->prepare($conflictSql);
            $stmt->execute([
                'day'=>$day,'teacher'=>$teacher_id,'room'=>$classroom_id,
                'start'=>$start,'end'=>$end
            ]);
            $conf = $stmt->fetch();
            if ($conf) {
                $messages[] = "Scheduling conflict detected (teacher or classroom busy).";
            } else {
                $pdo->prepare("INSERT INTO timetable (subject_id,teacher_id,classroom_id,day,start_time,end_time,semester)
                               VALUES (?,?,?,?,?,?,?)")
                    ->execute([$subject_id,$teacher_id,$classroom_id,$day,$start,$end,$semester]);
                $messages[] = "Scheduled successfully.";
            }
        }
    }

    if ($action === 'delete' && !empty($_GET['id'])) {
        $pdo->prepare("DELETE FROM timetable WHERE id=?")->execute([(int)$_GET['id']]);
        $messages[] = "Timeslot deleted.";
    }

    // fetch joins
    $stmt = $pdo->query("SELECT t.*, s.code as sub_code, s.title as sub_title, u.name as teacher_name, c.name as room_name
                         FROM timetable t
                         JOIN subjects s ON s.id = t.subject_id
                         JOIN users u ON u.id = t.teacher_id
                         JOIN classrooms c ON c.id = t.classroom_id
                         ORDER BY FIELD(day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), start_time");
    $timetable = $stmt->fetchAll();

    $allSubjects = $pdo->query("SELECT * FROM subjects")->fetchAll();
    $allTeachers = $pdo->query("SELECT id,name FROM users WHERE role='teacher'")->fetchAll();
    $allRooms = $pdo->query("SELECT * FROM classrooms")->fetchAll();
}

/* ---------------------------
   Render page below
   --------------------------- */
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Admin Dashboard — TimeTable</title>
  <style>
    /* page layout */
    body{font-family:Inter,Arial,sans-serif;margin:0;background:#f6f8fb;color:#111827}
    header{background:linear-gradient(90deg,#2563eb,#7c3aed);color:white;padding:18px 24px;display:flex;justify-content:space-between;align-items:center}
    .container{display:flex;gap:20px;padding:24px}
    nav{width:260px;background:white;border-radius:12px;padding:18px;box-shadow:0 8px 30px rgba(2,6,23,.06)}
    main{flex:1;background:white;border-radius:12px;padding:18px;box-shadow:0 8px 30px rgba(2,6,23,.06)}
    a.navlink{display:block;padding:10px;border-radius:8px;color:#374151;text-decoration:none;margin-bottom:6px}
    a.navlink.active{background:#eef2ff;color:#3730a3;font-weight:600}
    table{width:100%;border-collapse:collapse}
    th,td{padding:8px;border-bottom:1px solid #eef0f3;text-align:left}
    .msg{background:#eef2ff;padding:8px;border-radius:8px;margin-bottom:10px;color:#3730a3}
    form input, form select{padding:8px;border-radius:8px;border:1px solid #e6e9ef;width:100%;box-sizing:border-box;margin:6px 0}
    button{background:#2563eb;color:white;padding:8px 12px;border:none;border-radius:8px;cursor:pointer}
    .small{font-size:13px;color:#6b7280}
  </style>
</head>
<body>
<header>
  <div><strong>Time Table — Admin</strong></div>
  <div>
    Logged in as <?=h(current_user()['name'])?> (admin) |
    <a href="logout.php" style="color:white;text-decoration:underline">Logout</a>
  </div>
</header>

<div class="container">
  <nav>
    <a class="navlink <?= $page==='home'?'active':''?>" href="admin.php?page=home">Home</a>
    <a class="navlink <?= $page==='users'?'active':''?>" href="admin.php?page=users">Users (Teachers/Students)</a>
    <a class="navlink <?= $page==='subjects'?'active':''?>" href="admin.php?page=subjects">Subjects</a>
    <a class="navlink <?= $page==='rooms'?'active':''?>" href="admin.php?page=rooms">Classrooms</a>
    <a class="navlink <?= $page==='timetable'?'active':''?>" href="admin.php?page=timetable">Timetable</a>
  </nav>

  <main>
    <?php foreach($messages as $m): ?><div class="msg"><?=h($m)?></div><?php endforeach; ?>

    <?php if($page==='home'): ?>
      <h3>Admin Home</h3>
      <p class="small">Use the left menu to manage users, subjects, classrooms and schedule lectures. The system prevents teacher/classroom conflicts when scheduling overlapping times.</p>

      <section style="margin-top:18px">
        <h4>Quick stats</h4>
        <?php
            $totUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
            $totTeachers = $pdo->query("SELECT COUNT(*) FROM users WHERE role='teacher'")->fetchColumn();
            $totStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
            $totSubjects = $pdo->query("SELECT COUNT(*) FROM subjects")->fetchColumn();
            $totRooms = $pdo->query("SELECT COUNT(*) FROM classrooms")->fetchColumn();
            $totSlots = $pdo->query("SELECT COUNT(*) FROM timetable")->fetchColumn();
        ?>
        <div style="display:flex;gap:12px;margin-top:10px">
          <div style="padding:12px;background:#f8fafc;border-radius:8px">Users: <strong><?=h($totUsers)?></strong></div>
          <div style="padding:12px;background:#f8fafc;border-radius:8px">Teachers: <strong><?=h($totTeachers)?></strong></div>
          <div style="padding:12px;background:#f8fafc;border-radius:8px">Students: <strong><?=h($totStudents)?></strong></div>
          <div style="padding:12px;background:#f8fafc;border-radius:8px">Subjects: <strong><?=h($totSubjects)?></strong></div>
          <div style="padding:12px;background:#f8fafc;border-radius:8px">Rooms: <strong><?=h($totRooms)?></strong></div>
          <div style="padding:12px;background:#f8fafc;border-radius:8px">Slots: <strong><?=h($totSlots)?></strong></div>
        </div>
      </section>

    <?php elseif($page==='users'): ?>
      <h3>Manage Users</h3>
      <form method="post" action="?page=users&action=add" style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
        <input name="name" placeholder="Full name" required>
        <input name="email" placeholder="email@example.com" required>
        <input name="phone" placeholder="Phone">
        <select name="role"><option value="teacher">Teacher</option><option value="student">Student</option></select>
        <input name="password" placeholder="password (optional)">
        <div><button type="submit">Add user</button></div>
      </form>

      <h4 style="margin-top:16px">All users</h4>
      <table>
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Phone</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($users as $u): ?>
            <tr>
              <td><?=h($u['name'])?></td>
              <td><?=h($u['email'])?></td>
              <td><?=h($u['role'])?></td>
              <td><?=h($u['phone'])?></td>
              <td><a href="?page=users&action=delete&id=<?=h($u['id'])?>" onclick="return confirm('Delete user?')">Delete</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

    <?php elseif($page==='subjects'): ?>
      <h3>Subjects</h3>
      <form method="post" action="?page=subjects&action=add" style="display:flex;gap:8px">
        <input name="code" placeholder="Code e.g. CS101" required>
        <input name="title" placeholder="Subject title" required>
        <button type="submit">Add</button>
      </form>

      <table style="margin-top:12px">
        <thead><tr><th>Code</th><th>Title</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($subjects as $s): ?>
            <tr>
              <td><?=h($s['code'])?></td>
              <td><?=h($s['title'])?></td>
              <td><a href="?page=subjects&action=delete&id=<?=h($s['id'])?>" onclick="return confirm('Delete?')">Delete</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

    <?php elseif($page==='rooms'): ?>
      <h3>Classrooms</h3>
      <form method="post" action="?page=rooms&action=add" style="display:flex;gap:8px">
        <input name="name" placeholder="Room name e.g. Room A" required>
        <input name="capacity" type="number" placeholder="Capacity" value="30">
        <button type="submit">Add</button>
      </form>

      <table style="margin-top:12px">
        <thead><tr><th>Name</th><th>Capacity</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($rooms as $r): ?>
            <tr>
              <td><?=h($r['name'])?></td>
              <td><?=h($r['capacity'])?></td>
              <td><a href="?page=rooms&action=delete&id=<?=h($r['id'])?>" onclick="return confirm('Delete?')">Delete</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

    <?php elseif($page==='timetable'): ?>
      <h3>Timetable — Schedule a Lecture</h3>
      <form method="post" action="?page=timetable&action=add" style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px">
        <select name="subject_id" required>
          <option value="">Select Subject</option>
          <?php foreach($allSubjects as $s): ?><option value="<?=h($s['id'])?>"><?=h($s['code'].' — '.$s['title'])?></option><?php endforeach; ?>
        </select>
        <select name="teacher_id" required>
          <option value="">Select Teacher</option>
          <?php foreach($allTeachers as $t): ?><option value="<?=h($t['id'])?>"><?=h($t['name'])?></option><?php endforeach; ?>
        </select>
        <select name="classroom_id" required>
          <option value="">Select Room</option>
          <?php foreach($allRooms as $r): ?><option value="<?=h($r['id'])?>"><?=h($r['name'])?></option><?php endforeach; ?>
        </select>
        <select name="day" required>
          <option>Monday</option><option>Tuesday</option><option>Wednesday</option><option>Thursday</option><option>Friday</option><option>Saturday</option>
        </select>
        <input type="time" name="start_time" required>
        <input type="time" name="end_time" required>
        <input placeholder="Semester / batch" name="semester">
        <div></div>
        <div></div>
        <div><button type="submit">Schedule</button></div>
      </form>

      <h4 style="margin-top:18px">All Scheduled Slots</h4>
      <table>
        <thead><tr><th>Day</th><th>Time</th><th>Subject</th><th>Teacher</th><th>Room</th><th>Semester</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($timetable as $t): ?>
            <tr>
              <td><?=h($t['day'])?></td>
              <td><?=h(substr($t['start_time'],0,5) . ' - ' . substr($t['end_time'],0,5))?></td>
              <td><?=h($t['sub_code'].' — '.$t['sub_title'])?></td>
              <td><?=h($t['teacher_name'])?></td>
              <td><?=h($t['room_name'])?></td>
              <td><?=h($t['semester'])?></td>
              <td><a href="?page=timetable&action=delete&id=<?=h($t['id'])?>" onclick="return confirm('Delete this slot?')">Delete</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

    <?php else: ?>
      <h3>Unknown page</h3>
    <?php endif; ?>

  </main>
</div>
</body>
</html>
