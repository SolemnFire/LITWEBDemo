<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

// Ensure user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];

// Validate collection ID
if (!isset($_GET["id"])) {
    header("Location: collections.php");
    exit;
}

$id = (int)$_GET["id"];

// Fetch collection
$stmt = $pdo->prepare("
    SELECT *
    FROM collections
    WHERE id = :id AND user_id = :uid
    LIMIT 1
");
$stmt->execute([':id' => $id, ':uid' => $user_id]);
$collection = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$collection) {
    die("Collection not found.");
}

/*
|--------------------------------------------------------------------------
| FIXED PDF PATH (CORRECT!)
|--------------------------------------------------------------------------
| The original path was incorrect:
|     /uploads/collections/file.pdf  ❌
| This points to the root of XAMPP, NOT your project folder.
|
| The correct path must include your project directory:
|     /learnittoday-web/uploads/collections/file.pdf   ✔
|
| And for iframe + downloads, relative paths must be used:
|     ../uploads/collections/file.pdf
|
|--------------------------------------------------------------------------
*/

// Change ONLY this if your folder name is different:
$projectFolder = "learnittoday-web";

// Public URL (correct for XAMPP)
$pdf_url = "/" . $projectFolder . "/uploads/collections/" . $collection["pdf_filename"];

// Local relative path (best for iframe + download)
$pdf_local = "../uploads/collections/" . $collection["pdf_filename"];

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($collection["title"]) ?></title>

<style>
    body { margin:0; font-family:Arial; background:#f4f6f8; }

    .container {
        max-width: 1100px;
        margin: 20px auto;
        padding: 0 16px;
    }

    .card {
        background:white;
        padding:20px;
        border-radius:10px;
        box-shadow:0 4px 12px rgba(0,0,0,0.08);
        margin-bottom:20px;
    }

    .btn {
        padding:9px 14px;
        border-radius:6px;
        text-decoration:none;
        color:white;
        font-size:14px;
        margin-right:6px;
    }
    .btn.blue { background:#007bff; }
    .btn.gray { background:#6c757d; }
    .btn.red { background:#d9534f; }

    iframe {
        width:100%;
        height: 700px;
        border-radius:10px;
        border:1px solid #ddd;
    }

    @media (max-width: 600px) {
        iframe {
            height: 500px;
        }
    }
</style>
</head>
<body>

<?php include "../includes/header.php"; ?>

<div class="container">

    <div class="card">
        <h2><?= htmlspecialchars($collection["title"]) ?></h2>
        <p style="color:#555;">Uploaded: <?= $collection["created_at"] ?></p>

        <div style="margin: 14px 0;">
            <!-- FIXED DOWNLOAD BUTTON -->
            <a href="<?= $pdf_local ?>" class="btn blue" download>Download</a>

            <a href="collections.php" class="btn gray">Back</a>

            <a href="delete_collection.php?id=<?= $collection["id"] ?>" class="btn red"
               onclick="return confirm('Delete this collection?');">Delete</a>
        </div>
    </div>

    <!-- FIXED IFRAME PREVIEW -->
    <div class="card">
        <iframe src="<?= $pdf_local ?>"></iframe>
    </div>

</div>

</body>
</html>
