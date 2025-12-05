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

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $title = trim($_POST["title"]);
    $content = trim($_POST["content"]);

    if ($title === "") {
        $error = "Title cannot be empty.";
    } else {
        $stmt = $pdo->prepare("
            UPDATE notes
            SET title = :t, content = :c
            WHERE id = :id AND user_id = :uid
        ");
        $stmt->execute([
            ':t'=>$title,
            ':c'=>$content,
            ':id'=>$id,
            ':uid'=>$user_id
        ]);

        header("Location: note_view.php?id=".$id);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Note</title>

<style>
    body { margin:0; font-family:Arial; background:#f4f6f8; }

    .container {
        max-width: 900px;
        margin:20px auto;
        padding:0 16px;
    }

    .card {
        background:white;
        padding:20px;
        border-radius:10px;
        box-shadow:0 4px 12px rgba(0,0,0,0.08);
    }

    input[type="text"], textarea {
        width:100%;
        padding:10px;
        border-radius:6px;
        border:1px solid #ccc;
        margin-bottom:10px;
    }

    textarea { height: 250px; }

    .btn {
        padding:9px 14px;
        border-radius:6px;
        text-decoration:none;
        color:white;
    }
    .btn.blue { background:#007bff; }
    .btn.gray { background:#6c757d; }
</style>
</head>
<body>

<?php include "../includes/header.php"; ?>

<div class="container">

    <div class="card">
        <h2>Edit Note</h2>

        <?php if ($error): ?>
            <p style="color:red;"><?= $error ?></p>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="title" value="<?= htmlspecialchars($note["title"]) ?>" required>
            <textarea name="content"><?= htmlspecialchars($note["content"]) ?></textarea>

            <button class="btn blue">Save Changes</button>
            <a href="note_view.php?id=<?= $id ?>" class="btn gray">Cancel</a>
        </form>
    </div>

</div>
</body>
</html>
