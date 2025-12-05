<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];

if (!isset($_GET["id"])) {
    header("Location: notes.php");
    exit;
}

$id = (int)$_GET["id"];

// Fetch note
$stmt = $pdo->prepare("SELECT * FROM notes WHERE id = :id AND user_id = :uid");
$stmt->execute([':id'=>$id, ':uid'=>$user_id]);
$note = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$note) {
    die("Note not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($note["title"]) ?></title>

<style>
    body { margin:0; font-family:Arial; background:#f4f6f8; color:#222; }

    .container {
        max-width: 900px;
        margin: 20px auto;
        padding: 0 16px;
    }

    .card {
        background:white;
        padding:20px;
        border-radius:10px;
        box-shadow:0 4px 12px rgba(0,0,0,0.08);
    }

    .btn {
        padding: 9px 14px;
        border-radius: 6px;
        font-size:14px;
        color:white;
        text-decoration:none;
        margin-right:8px;
    }
    .btn.blue { background:#007bff; }
    .btn.red { background:#d9534f; }
    .btn.gray { background:#6c757d; }
</style>
</head>
<body>

<?php include "../includes/header.php"; ?>

<div class="container">

    <div class="card">
        <h2><?= htmlspecialchars($note["title"]) ?></h2>
        <p style="color:#888">Created: <?= $note["created_at"] ?></p>

        <div style="margin-top:16px; white-space:pre-wrap;">
            <?= nl2br(htmlspecialchars($note["content"])) ?>
        </div>

        <div style="margin-top:20px;">
            <a href="note_edit.php?id=<?= $note["id"] ?>" class="btn blue">Edit</a>
            <a href="notes.php" class="btn gray">Back</a>
            <a href="delete_note.php?id=<?= $note["id"] ?>" class="btn red"
               onclick="return confirm('Delete this note?')">Delete</a>
        </div>
    </div>

</div>
</body>
</html>
