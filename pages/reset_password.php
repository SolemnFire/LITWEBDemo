<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

$token = $_GET["token"] ?? "";
$error = "";
$success = "";

// Validate token
$stmt = $pdo->prepare("
    SELECT id, reset_expires 
    FROM users 
    WHERE reset_token = :t
    LIMIT 1
");
$stmt->execute([':t' => $token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("Invalid or expired reset link.");
}

if (strtotime($user["reset_expires"]) < time()) {
    die("This reset link has expired.");
}

$user_id = $user["id"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $pass = trim($_POST["password"] ?? "");
    $confirm = trim($_POST["confirm_password"] ?? "");

    if ($pass === "") {
        $error = "Password cannot be empty.";
    } elseif ($pass !== $confirm) {
        $error = "Passwords do not match.";
    } else {

        $hashed = password_hash($pass, PASSWORD_DEFAULT);

        // Save new password + remove token
        $stmt = $pdo->prepare("
            UPDATE users
            SET password = :p, reset_token = NULL, reset_expires = NULL
            WHERE id = :id
        ");
        $stmt->execute([
            ':p' => $hashed,
            ':id' => $user_id
        ]);

        $success = "Password updated successfully! <a href='login.php'>Login now</a>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Reset Password</title>
<style>
    body { background:#f5f7fa; font-family:Arial; padding:50px; }
    .box {
        max-width:420px; margin:auto; background:white;
        padding:20px; border-radius:10px;
        box-shadow:0 3px 14px rgba(0,0,0,0.1);
    }
    input, button {
        width:100%; padding:10px; margin-bottom:12px;
        border-radius:6px; border:1px solid #ddd;
    }
    button {
        background:#007bff; color:white; cursor:pointer;
    }
    .error { color:red; }
    .success { color:green; }
</style>
</head>
<body>

<div class="box">
    <h2>Reset Password</h2>

    <?php if ($error): ?>
        <p class="error"><?= $error ?></p>
    <?php endif; ?>

    <?php if ($success): ?>
        <p class="success"><?= $success ?></p>
    <?php endif; ?>

    <?php if (!$success): ?>
    <form method="POST">
        <label>New Password</label>
        <input type="password" name="password" placeholder="Enter new password">

        <label>Confirm Password</label>
        <input type="password" name="confirm_password" placeholder="Confirm password">

        <button type="submit">Reset Password</button>
    </form>
    <?php endif; ?>
</div>

</body>
</html>
