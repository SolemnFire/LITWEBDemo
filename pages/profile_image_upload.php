<?php
session_start();
require_once __DIR__ . "/../includes/db.php";
require_once __DIR__ . "/../includes/auth_check.php";

$user_id  = $_SESSION["user_id"];
$is_guest = isset($_SESSION["is_guest"]) && $_SESSION["is_guest"] === true;

$success = "";
$error   = "";

// Fetch current image
$stmt = $pdo->prepare("SELECT profile_image FROM users WHERE id = :id");
$stmt->execute([':id' => $user_id]);
$current_image = $stmt->fetchColumn();

$upload_dir = __DIR__ . "/../uploads/";

// Ensure uploads folder exists
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && !$is_guest) {

    if (!isset($_FILES["profile_image"]) || $_FILES["profile_image"]["error"] !== UPLOAD_ERR_OK) {
        $error = "Please select an image.";
    } else {

        $file = $_FILES["profile_image"];
        $name = $file["name"];
        $tmp  = $file["tmp_name"];

        // allowed types
        $allowed = ["image/jpeg", "image/png", "image/jpg"];

        if (!in_array($file["type"], $allowed)) {
            $error = "Only JPG and PNG files allowed.";
        } else {

            $ext = pathinfo($name, PATHINFO_EXTENSION);
            $newName = "profile_" . $user_id . "_" . time() . "." . $ext;
            $target = $upload_dir . $newName;

            if (move_uploaded_file($tmp, $target)) {

                // delete old image
                if ($current_image && file_exists($upload_dir . $current_image)) {
                    unlink($upload_dir . $current_image);
                }

                // save new
                $stmt = $pdo->prepare("UPDATE users SET profile_image = :i WHERE id = :id");
                $stmt->execute([
                    ':i' => $newName,
                    ':id' => $user_id
                ]);

                $_SESSION["profile_image"] = $newName;
                $success = "Profile picture updated!";
                $current_image = $newName;

            } else {
                $error = "Upload failed. Check folder permissions.";
            }
        }
    }
}

include __DIR__ . "/../includes/header.php";

/* FIX PREVIEW PATH */
$previewImage = $current_image 
    ? "/learnittoday-web/uploads/" . htmlspecialchars($current_image)
    : "/learnittoday-web/assets/profile_placeholder.png";
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Upload Profile Picture</title>
<style>
    body { font-family: Arial; background:#f4f6f8; margin:0; }
    .container {
        max-width: 700px;
        margin: 25px auto;
        background: white;
        padding: 25px;
        border-radius: 10px;
        box-shadow:0 4px 16px rgba(0,0,0,0.08);
    }
    .preview {
        display:block;
        width:130px;
        height:130px;
        border-radius:8px;
        object-fit:cover;
        border:1px solid #ddd;
        margin-bottom:18px;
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
    button:hover { background:#0064d4; }
</style>
</head>
<body>

<div class="container">
    <h2>Update Profile Picture</h2>

    <?php if ($success): ?><p style="color:green;"><?= $success ?></p><?php endif; ?>
    <?php if ($error): ?><p style="color:red;"><?= $error ?></p><?php endif; ?>

    <?php if ($is_guest): ?>
        <p style="color:#b36b00;">Guest accounts cannot change profile pictures.</p>
    <?php endif; ?>

    <img src="<?= $previewImage ?>" class="preview">

    <form action="" method="POST" enctype="multipart/form-data">
        <label><strong>Select Image</strong></label><br>
        <input type="file" name="profile_image" accept="image/*" <?= $is_guest ? 'disabled' : '' ?>><br><br>

        <button type="submit" <?= $is_guest ? 'disabled' : '' ?>>Upload</button>
    </form>

</div>

</body>
</html>
