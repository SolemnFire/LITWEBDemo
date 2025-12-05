<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");

    if ($username === "") {
        $error = "Please enter your username.";
    } else {

        // Check if user exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :u LIMIT 1");
        $stmt->execute([':u' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $error = "No account found with that username.";
        } else {

            // Prevent guest accounts from resetting
            $uid = (int)$user['id'];
            $guestCheck = $pdo->prepare("SELECT is_guest FROM users WHERE id = :id");
            $guestCheck->execute([':id' => $uid]);

            if ($guestCheck->fetchColumn()) {
                $error = "Guest accounts cannot reset passwords.";
            } else {

                // Create temporary reset token
                $token = bin2hex(random_bytes(16));
                $expires = date("Y-m-d H:i:s", time() + 600); // valid 10 minutes

                // Store token
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET reset_token = :t, reset_expires = :e
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':t' => $token,
                    ':e' => $expires,
                    ':id' => $uid
                ]);

                $resetLink = "reset_password.php?token=$token";

                $success = "Reset link generated!  
                            <br><br>
                            <a href='$resetLink'>Click here to reset password</a>  
                            <br><br>
                            This link will expire in 10 minutes.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Forgot Password</title>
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
    <h2>Forgot Password</h2>

    <?php if ($error): ?>
        <p class="error"><?= $error ?></p>
    <?php endif; ?>

    <?php if ($success): ?>
        <p class="success"><?= $success ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Username</label>
        <input type="text" name="username" placeholder="Enter your username">

        <button type="submit">Generate Reset Link</button>
    </form>

    <p><a href="login.php">Back to login</a></p>
</div>

</body>
</html>
