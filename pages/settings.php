<?php
session_start();
require_once __DIR__ . "/../includes/db.php";
require_once __DIR__ . "/../includes/auth_check.php";

$user_id   = $_SESSION["user_id"];
$username  = $_SESSION["username"];
$is_guest  = isset($_SESSION["is_guest"]) && $_SESSION["is_guest"] === true;

// Fetch user details
$stmt = $pdo->prepare("SELECT username, email, profile_image FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$current_username = $user['username'];
$current_email    = $user['email'];
$profile_image    = $user['profile_image'];

/* --------------------------------------------------------------------------
   FIXED IMAGE PATHS
-------------------------------------------------------------------------- */
if ($profile_image && file_exists($_SERVER["DOCUMENT_ROOT"] . "/learnittoday-web/uploads/" . $profile_image)) {
    $profileImageUrl = "/learnittoday-web/uploads/" . htmlspecialchars($profile_image);
} else {
    $profileImageUrl = "/learnittoday-web/assets/profile_placeholder.png";
}

$success = "";
$error   = "";

// Handle update
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if ($is_guest) {
        $error = "Guest accounts cannot update settings.";
    } else {

        $new_username = trim($_POST["username"]);
        $new_email    = trim($_POST["email"]);
        $new_pass     = trim($_POST["new_password"]);
        $confirm_pass = trim($_POST["confirm_password"]);

        if ($new_username === "") {
            $error = "Username cannot be empty.";
        } else {

            // Update username + email
            $stmt = $pdo->prepare("
                UPDATE users 
                SET username = :u, email = :e
                WHERE id = :id
            ");
            $stmt->execute([
                ':u' => $new_username,
                ':e' => ($new_email !== "" ? $new_email : null),
                ':id' => $user_id
            ]);

            // Update password if provided
            if ($new_pass !== "") {
                if ($new_pass !== $confirm_pass) {
                    $error = "Passwords do not match.";
                } else {
                    $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET password = :p WHERE id = :id");
                    $stmt->execute([':p' => $hashed, ':id' => $user_id]);
                }
            }

            if ($error === "") {
                $_SESSION["username"] = $new_username;
                $success = "Account settings updated successfully.";
            }
        }
    }
}

include __DIR__ . "/../includes/header.php";
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Settings</title>
<style>
    body { font-family: Arial, sans-serif; margin:0; background:#f5f7fa; }
    .container {
        max-width: 650px;
        margin: 30px auto;
        background:white;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0 4px 18px rgba(0,0,0,0.08);
    }
    h2 { margin-top:0; color:#333; }
    label { display:block; margin-bottom:6px; font-weight:bold; }
    input {
        width:100%; padding:10px; margin-bottom:15px;
        border:1px solid #ddd; border-radius:6px; font-size:15px;
    }
    button {
        padding:10px 18px;
        background:#007bff;
        color:white;
        border:none;
        border-radius:6px;
        cursor:pointer;
        font-size:15px;
    }
    button:hover { background:#0066d8; }
    button:disabled {
        background:#ccc;
        cursor:not-allowed;
    }
    .msg-success { color:green; margin-bottom:15px; }
    .msg-error { color:red; margin-bottom:15px; }

    .profile-img-box { text-align:center; margin-bottom:20px; }
    .profile-img-box img {
        width:120px;
        height:120px;
        border-radius:10px;
        object-fit:cover;
        border:1px solid #ddd;
    }
</style>
</head>

<body>

<div class="container">
    <h2>Account Settings</h2>

    <?php if ($success): ?>
        <p class="msg-success"><?= htmlspecialchars($success) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="msg-error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <div class="profile-img-box">
        <img src="<?= $profileImageUrl ?>" alt="Profile Picture">
        <br><br>
        <a href="profile_image_upload.php"><button type="button" <?= $is_guest ? 'disabled' : '' ?>>Change Profile Picture</button></a>
    </div>

    <form action="" method="POST">

        <label>Username *</label>
        <input type="text" name="username" 
               value="<?= htmlspecialchars($current_username) ?>" 
               <?= $is_guest ? 'disabled' : '' ?>>

        <label>Email (optional)</label>
        <input type="email" name="email" 
               value="<?= htmlspecialchars($current_email) ?>"
               placeholder="Enter email (optional)"
               <?= $is_guest ? 'disabled' : '' ?>>

        <label>New Password (optional)</label>
        <input type="password" name="new_password"
               placeholder="Enter new password"
               <?= $is_guest ? 'disabled' : '' ?>>

        <label>Confirm Password</label>
        <input type="password" name="confirm_password"
               placeholder="Confirm new password"
               <?= $is_guest ? 'disabled' : '' ?>>

        <button type="submit" <?= $is_guest ? 'disabled' : '' ?>>Save Changes</button>
    </form>
</div>

</body>
</html>
