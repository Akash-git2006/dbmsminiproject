<?php
require_once __DIR__ . '/includes/db.php';

$email = 'admin@example.com';
$plainPass = 'Admin@123';
$hash = password_hash($plainPass, PASSWORD_DEFAULT);

// delete old admin
$pdo->prepare("DELETE FROM users WHERE email = ?")->execute([$email]);

// insert new hashed admin
$pdo->prepare("INSERT INTO users (name,email,password,role,phone) VALUES (?,?,?,?,?)")
    ->execute(['Super Admin', $email, $hash, 'admin', '9999999999']);

echo "<h3>✅ Admin reset successful!</h3>";
echo "<p>Email: <b>$email</b><br>Password: <b>$plainPass</b></p>";
?>
