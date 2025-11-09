<?php
// index.php - login
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$err = '';
$show_signup = false;

// check if any admin exists
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'");
    $admin_count = $stmt->fetchColumn();
    if ($admin_count == 0) {
        $show_signup = true;
    }
} catch (Exception $e) {
    $err = "Database error: " . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($email === '' || $password === '') {
        $err = "Please fill both fields.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email'=>$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            login_user($user);
            // redirect by role
            if ($user['role'] === 'admin') header('Location: admin.php');
            elseif ($user['role'] === 'teacher') header('Location: teacher.php');
            else header('Location: student.php');
            exit;
        } else {
            $err = "Invalid email or password.";
        }
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>TimeTable - Login</title>
  <style>
    body{font-family:Inter,Arial,sans-serif;background:#f4f7fb;display:flex;align-items:center;justify-content:center;height:100vh;margin:0}
    .card{background:white;padding:28px;border-radius:12px;box-shadow:0 8px 30px rgba(31,41,55,.08);width:380px;text-align:center}
    h2{margin:0 0 12px;color:#111827}
    input[type=text],input[type=password]{width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #e6e9ef}
    button{width:100%;padding:10px;border-radius:8px;border:none;background:#2563eb;color:white;font-weight:600;cursor:pointer}
    .note{font-size:13px;color:#6b7280;margin-top:12px}
    .error{background:#fee2e2;padding:8px;border-radius:8px;color:#991b1b;margin-bottom:10px}
    .signup{margin-top:15px;font-size:14px}
    .signup a{color:#2563eb;text-decoration:none;font-weight:600}
    .signup a:hover{text-decoration:underline}
  </style>
</head>
<body>
  <div class="card">
    <h2>Time Table System — Login</h2>
    <?php if($err): ?><div class="error"><?=htmlspecialchars($err)?></div><?php endif; ?>
    <form method="post">
      <label>Email</label>
      <input type="text" name="email" required placeholder="you@example.com">
      <label>Password</label>
      <input type="password" name="password" required placeholder="password">
      <button type="submit">Sign in</button>
    </form>

    <?php if ($show_signup): ?>
      <div class="signup">
        <p>No admin account yet? <a href="signup_admin.php">Create Admin Account</a></p>
      </div>
    <?php endif; ?>

    <div class="note">Seed admin: admin@example.com — password: Admin@123</div>
  </div>
</body>
</html>
