<?php
session_start();

// Load PDO connection
require_once __DIR__ . "/../includes/db.php";

$message = "";

// Handle login form submit
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["login"])) {
    
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    // Query user
    $stmt = $pdo->prepare("SELECT id, username, password FROM users WHERE username = :username LIMIT 1");
    $stmt->bindParam(":username", $username);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Validate
    if ($user && password_verify($password, $user["password"])) {

        // Successful login
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["is_admin"] = (bool)$row["is_admin"];

        header("Location: dashboard.php");
        exit;
    }

    // If incorrect
    $message = "Invalid username or password!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login</title>

<style>
    body {
        font-family: Arial, sans-serif;
        background: #f0f0f0;
        height: 100vh;
        margin: 0;
        display:flex;
        justify-content:center;
        align-items:center;
    }
    .login-box {
        background: #fff;
        padding: 25px;
        border-radius: 10px;
        width: 350px;
        box-shadow: 0 0 10px rgba(0,0,0,0.15);
    }
    h2 {
        text-align: center;
        margin-bottom: 15px;
    }
    .message {
        color: red;
        text-align: center;
        margin-bottom: 10px;
    }
    .input-group {
        margin-bottom: 15px;
    }
    .input-group label {
        display: block;
        margin-bottom: 5px;
    }
    .input-group input {
        width: 100%;
        padding: 10px;
        border:1px solid #ccc;
        border-radius:6px;
        font-size:16px;
    }
    .btn {
        width:100%;
        padding:10px;
        border:none;
        border-radius:6px;
        font-size:16px;
        cursor:pointer;
        margin-top:10px;
    }
    .login-btn {
        background:#007bff;
        color:white;
    }
    .login-btn:hover { background:#0056b3; }

    .guest-btn {
        background:#555;
        color:white;
    }
    .guest-btn:hover { background:#333; }

    .register-link {
        text-align:center;
        margin-top:12px;
    }
    .register-link a {
        text-decoration:none;
        color:#007bff;
    }
</style>

</head>
<body>

<div class="login-box">
    <h2>Login</h2>

    <?php if (!empty($message)) : ?>
        <p class="message"><?= $message ?></p>
    <?php endif; ?>

    <form method="POST">
        <div class="input-group">
            <label>Username</label>
            <input type="text" name="username" required>
        </div>

        <div class="input-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>

        <button type="submit" name="login" class="btn login-btn">Login</button>
    </form>

    <form action="guest.php" method="GET">
        <button class="btn guest-btn">Continue as Guest</button>
    </form>

    <p class="register-link">
        Don't have an account? <a href="register.php">Create one</a>
    </p>
</div>

</body>
</html>
