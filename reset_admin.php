<?php
// reset_admin.php
require_once "includes/db.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = $_POST["email"];
    $newPassword = $_POST["new_password"];

    if (!empty($email) && !empty($newPassword)) {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE admin SET password=? WHERE email=?");
        $stmt->bind_param("ss", $hashedPassword, $email);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            echo "<h2 style='color:green;text-align:center;margin-top:100px;'>✅ Password reset successfully for $email!</h2>";
        } else {
            echo "<h2 style='color:red;text-align:center;margin-top:100px;'>⚠️ Failed! Check if the email exists in the admin table.</h2>";
        }
        $stmt->close();
    } else {
        echo "<h2 style='color:red;text-align:center;margin-top:100px;'>⚠️ Please enter both fields.</h2>";
    }
    $conn->close();
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Admin Password</title>
    <style>
        body {
            font-family: Poppins, sans-serif;
            background: linear-gradient(135deg, #74ABE2, #5563DE);
            color: #333;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        form {
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            width: 350px;
            text-align: center;
        }
        input[type="email"], input[type="password"] {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        button {
            background-color: #5563DE;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.3s;
        }
        button:hover {
            background-color: #4150b5;
        }
    </style>
</head>
<body>
    <form method="POST">
        <h2>🔒 Reset Admin Password</h2>
        <input type="email" name="email" placeholder="Admin Email" required>
        <input type="password" name="new_password" placeholder="New Password" required>
        <button type="submit">Reset Password</button>
    </form>
</body>
</html>
