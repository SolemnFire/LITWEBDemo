<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];
$is_guest = $_SESSION["is_guest"] ?? false;

// Guest limit
$COLLECTION_LIMIT = 2;

$stmt = $pdo->prepare("SELECT COUNT(*) FROM collections WHERE user_id = :uid");
$stmt->execute([':uid' => $user_id]);
$current_collections = (int)$stmt->fetchColumn();

if ($is_guest && $current_collections >= $COLLECTION_LIMIT) {
    die("<h2>Guest limit reached</h2><a href='collections.php'>Back</a>");
}

$error = "";
$upload_dir = __DIR__ . "/../uploads/collections/";

// Ensure folder exists
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);

    if (empty($title)) {
        $error = "Title is required.";
    } elseif (!isset($_FILES['pdf']) || $_FILES['pdf']['error'] !== 0) {
        $error = "PDF file is required.";
    } else {
        $file = $_FILES['pdf'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if ($ext !== "pdf") {
            $error = "Only PDF files are allowed.";
        } else {
            $filename = uniqid("collection_") . ".pdf";
            $path = $upload_dir . $filename;

            move_uploaded_file($file['tmp_name'], $path);

            $stmt = $pdo->prepare("
                INSERT INTO collections (user_id, title, description, pdf_filename, created_at)
                VALUES (:uid, :title, :desc, :file, NOW())
            ");
            $stmt->execute([
                ':uid' => $user_id,
                ':title' => $title,
                ':desc' => $description,
                ':file' => $filename
            ]);

            header("Location: collections.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Add Collection</title>
<style>
body { background:#f4f4f4; font-family:Arial; margin:0; }
.container { max-width:700px; margin:20px auto; background:white; padding:20px;
             border-radius:10px; box-shadow:0 0 15px rgba(0,0,0,0.1); }
input, textarea { width:100%; padding:10px; margin-bottom:10px; border:1px solid #ccc; border-radius:6px; }
button { background:#007bff; color:white; border:none; padding:10px 16px; border-radius:6px; cursor:pointer; }
</style>
</head>
<body>

<?php include "../includes/header.php"; ?>

<div class="container">
    <h2>Add Collection</h2>

    <?php if ($error): ?>
        <p style="color:red;"><?= $error ?></p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <input type="text" name="title" placeholder="Collection title" required>
        <textarea name="description" placeholder="Description"></textarea>
        <p><b>PDF File:</b></p>
        <input type="file" name="pdf" accept="application/pdf" required>

        <button type="submit">Save Collection</button>
    </form>

    <br>
    <a href="collections.php">← Back</a>
</div>

</body>
</html>
