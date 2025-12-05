<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

$error = "";
$success = "";

// If logged in → go to dashboard
if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? ""); // optional
    $pass = trim($_POST["password"] ?? "");
    $confirm = trim($_POST["confirm_password"] ?? "");

    if ($username === "" || $pass === "") {
        $error = "Username and password are required.";
    } elseif ($pass !== $confirm) {
        $error = "Passwords do not match.";
    } else {

        // Check duplicate username
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :u LIMIT 1");
        $stmt->execute([':u' => $username]);

        if ($stmt->fetch()) {
            $error = "Username already exists.";
        } else {

            // Email is optional → validate only if filled
            if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Invalid email format.";
            } else {
                // Hash password
                $hashed = password_hash($pass, PASSWORD_DEFAULT);

                // Insert user
                $stmt = $pdo->prepare("
                    INSERT INTO users (username, email, password, created_at)
                    VALUES (:u, :e, :p, NOW())
                ");
                $stmt->execute([
                    ':u' => $username,
                    ':e' => ($email !== "" ? $email : null), // store NULL if blank
                    ':p' => $hashed
                ]);

                // Auto-login
                $_SESSION["user_id"] = $pdo->lastInsertId();
                $_SESSION["username"] = $username;
                $_SESSION["is_guest"] = false;

                header("Location: dashboard.php?new=1");
                exit;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Register - LearnItToday</title>
<style>
    body { 
        font-family: Arial, sans-serif;
        background:#f5f7fa;
        margin:0;
        padding:50px 0;
    }
    .container {
        max-width: 420px;
        margin:auto;
        background:white;
        padding:25px;
        border-radius:12px;
        box-shadow:0 4px 18px rgba(0,0,0,0.10);
    }
    h2 { 
        margin-top:0;
        font-size:26px;
        text-align:center;
    }
    label { display:block; margin-bottom:6px; font-weight:bold; }
    input {
        width:100%;
        padding:10px;
        border:1px solid #ddd;
        border-radius:6px;
        margin-bottom:14px;
    }
    button {
        width:100%;
        padding:12px;
        background:#007bff;
        color:white;
        border:none;
        border-radius:6px;
        cursor:pointer;
        font-size:16px;
    }
    button:hover {
        background:#0069d4;
    }
    .error { color:red; margin-bottom:12px; }
    .bottom {
        margin-top:15px; text-align:center;
    }
    a { color:#007bff; text-decoration:none; }
</style>
</head>

<body>

<div class="container">
    <h2>Create Account</h2>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">

        <label>Username *</label>
        <input type="text" name="username" placeholder="Enter username" required>

        <label>Email (optional)</label>
        <input type="email" name="email" placeholder="Enter email (optional)">

        <label>Password *</label>
        <input type="password" name="password" placeholder="Enter password" required>

        <label>Confirm Password *</label>
        <input type="password" name="confirm_password" placeholder="Re-enter password" required>

        <button type="submit">Register</button>
    </form>

    <div class="bottom">
        Already have an account? <a href="login.php">Log in</a>
    </div>
</div>

</body>
</html>
