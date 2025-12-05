<?php
session_start();
require_once __DIR__ . "/../includes/db.php"; // $pdo instance

// Redirect if not logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];
$is_guest = isset($_SESSION["is_guest"]) && $_SESSION["is_guest"] === true;

// Guest limits
$NOTE_LIMIT = 3;

// Count existing notes for limit enforcement
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notes WHERE user_id = :uid");
$stmt->execute([':uid' => $user_id]);
$current_notes = (int) $stmt->fetchColumn();

// If guest and at limit → block
if ($is_guest && $current_notes >= $NOTE_LIMIT) {
    die("
        <h2>Guest Note Limit Reached</h2>
        <p>You have created $current_notes / $NOTE_LIMIT notes.</p>
        <p>Register an account to remove limits.</p>
        <a href='notes.php'>Back to Notes</a>
    ");
}

// If form submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST["title"] ?? "");
    $content = trim($_POST["content"] ?? "");

    // Basic validation
    if ($title === "") {
        $error = "Title cannot be empty.";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO notes (user_id, title, content, created_at)
            VALUES (:uid, :title, :content, NOW())
        ");
        $stmt->execute([
            ':uid' => $user_id,
            ':title' => $title,
            ':content' => $content
        ]);

        header("Location: notes.php");
        exit;
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Note</title>

<style>
    body {
        font-family: Arial, sans-serif;
        margin: 0;
        background: #f4f4f4;
        padding: 20px;
    }

    .container {
        max-width: 700px;
        margin: auto;
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 0 15px rgba(0,0,0,0.1);
    }

    h1 {
        margin-top: 0;
    }

    input[type="text"],
    textarea {
        width: 100%;
        padding: 12px;
        margin-bottom: 12px;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 16px;
    }

    textarea {
        height: 200px;
        resize: vertical;
    }

    button {
        background: #007bff;
        color: white;
        padding: 10px 16px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 15px;
    }

    button:hover {
        background: #0064d0;
    }

    .back {
        display: inline-block;
        margin-top: 10px;
        color: #555;
        text-decoration: none;
    }
</style>
</head>

<body>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container">
    <h1>Create a Note</h1>

    <?php if (!empty($error)): ?>
        <p style="color:red;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <?php if ($is_guest): ?>
        <p style="color:#c27b00;">
            Guest limit: <?= $current_notes ?>/<?= $NOTE_LIMIT ?> notes
        </p>
    <?php endif; ?>

    <form method="POST">
        <input type="text" name="title" placeholder="Note title..." required>

        <textarea name="content" placeholder="Write your note here..."></textarea>

        <button type="submit">Save Note</button>
    </form>

    <a class="back" href="notes.php">← Back to Notes</a>
</div>

</body>
</html>
