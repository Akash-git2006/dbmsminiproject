<?php
// signup_admin.php
require_once "includes/db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);
    $confirm = trim($_POST["confirm"]);
    $phone = trim($_POST["phone"]);

    if (empty($name) || empty($email) || empty($password) || empty($confirm)) {
        $message = "<span style='color:red;'>⚠️ All fields are required.</span>";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "<span style='color:red;'>⚠️ Invalid email format.</span>";
    } elseif ($password !== $confirm) {
        $message = "<span style='color:red;'>⚠️ Passwords do not match.</span>";
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $message = "<span style='color:red;'>⚠️ User with this email already exists.</span>";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $role = 'admin';
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, phone) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $name, $email, $hashed, $role, $phone);

            if ($stmt->execute()) {
                $message = "<span style='color:green;'>✅ Admin account created successfully! 
                <a href='login.php' style='color:#5563DE;text-decoration:none;'>Login here</a></span>";
            } else {
                $message = "<span style='color:red;'>❌ Error creating account. Try again.</span>";
            }
        }
        $stmt->close();
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Registration</title>
    <style>
        body {
            font-family: Poppins, sans-serif;
            background: linear-gradient(135deg, #74ABE2, #5563DE);
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
        }
        form {
            background: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            width: 380px;
            text-align: center;
        }
        h2 {
            color: #5563DE;
            margin-bottom: 20px;
        }
        input {
            width: 100%;
            padding: 12px;
            margin: 8px 0;
            border: 1px solid #ccc;
            border-radius: 8px;
        }
        button {
            background-color: #5563DE;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            width: 100%;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }
        button:hover {
            background-color: #4150b5;
        }
        p {
            margin-top: 15px;
        }
        a {
            color: #5563DE;
            text-decoration: none;
        }
        .message {
            margin-bottom: 15px;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <form method="POST">
        <h2>🧑‍💼 Admin Sign Up</h2>
        <div class="message"><?= $message ?></div>
        <input type="text" name="name" placeholder="Full Name" required>
        <input type="email" name="email" placeholder="Admin Email" required>
        <input type="text" name="phone" placeholder="Phone (optional)">
        <input type="password" name="password" placeholder="Password" required>
        <input type="password" name="confirm" placeholder="Confirm Password" required>
        <button type="submit">Create Admin Account</button>
        <p>Already registered? <a href="login.php">Login here</a></p>
    </form>
</body>
</html>
