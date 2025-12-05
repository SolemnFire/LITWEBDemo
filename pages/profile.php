<?php
session_start();
require_once __DIR__ . "/../includes/db.php";
require_once __DIR__ . "/../includes/auth_check.php";

$user_id = $_SESSION["user_id"];
$is_guest = isset($_SESSION["is_guest"]) && $_SESSION["is_guest"] === true;

/*
|--------------------------------------------------------------------------
| Fetch user details
|--------------------------------------------------------------------------
*/
$stmt = $pdo->prepare("
    SELECT username, email, profile_image, created_at
    FROM users
    WHERE id = :id
    LIMIT 1
");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$username      = $user["username"];
$email         = $user["email"];     // may be NULL
$profile_image = $user["profile_image"];
$created_at    = $user["created_at"];

/*
|--------------------------------------------------------------------------
| FIXED IMAGE PATHS
| All converted to absolute paths from app root:
| /learnittoday-web/uploads/
| /learnittoday-web/assets/
|--------------------------------------------------------------------------
*/
if ($profile_image && file_exists($_SERVER["DOCUMENT_ROOT"] . "/learnittoday-web/uploads/" . basename($profile_image))) {
    $profileImageUrl = "/learnittoday-web/uploads/" . basename($profile_image);
} else {
    $profileImageUrl = "/learnittoday-web/assets/profile_placeholder.png";
}

/*
|--------------------------------------------------------------------------
| Include the fixed header
|--------------------------------------------------------------------------
*/
include __DIR__ . "/../includes/header.php";
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>My Profile</title>

<style>
    body {
        margin:0;
        font-family: Arial, sans-serif;
        background:#f4f6f8;
    }

    .container {
        max-width: 850px;
        margin: 30px auto;
        background:white;
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 6px 20px rgba(0,0,0,0.08);
    }

    .profile-header {
        display:flex;
        align-items:center;
        gap:20px;
    }

    .profile-header img {
        width:120px;
        height:120px;
        border-radius:12px;
        object-fit:cover;
        border:2px solid #e0e0e0;
    }

    .info h2 {
        margin:0;
        font-size:28px;
    }

    .info p {
        margin:4px 0;
        color:#666;
        font-size:14px;
    }

    .actions {
        margin-top:20px;
        display:flex;
        gap:14px;
    }

    .btn {
        padding:10px 16px;
        background:#007bff;
        color:white;
        border:none;
        border-radius:6px;
        text-decoration:none;
        font-size:15px;
        display:inline-block;
    }

    .btn:hover { background:#0067d0; }
    .btn.secondary { background:#555; }
</style>

</head>
<body>

<div class="container">

    <div class="profile-header">
        <img 
            src="<?= htmlspecialchars($profileImageUrl) ?>" 
            alt="Profile Picture"
            onerror="this.src='/learnittoday-web/assets/profile_placeholder.png';"
        >

        <div class="info">
            <h2><?= htmlspecialchars($username) ?></h2>

            <?php if ($email): ?>
                <p>Email: <?= htmlspecialchars($email) ?></p>
            <?php endif; ?>

            <p>Role: <?= $is_guest ? "Guest Account" : "Registered User" ?></p>
            <p>Member since: <?= htmlspecialchars($created_at) ?></p>
        </div>
    </div>

    <div class="actions">
        <a class="btn" href="profile_image_upload.php">Change Profile Picture</a>
        <a class="btn secondary" href="settings.php">Edit Account Settings</a>
    </div>

</div>

</body>
</html>
