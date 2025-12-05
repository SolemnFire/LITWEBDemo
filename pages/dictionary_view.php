<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];
$entry_id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($entry_id <= 0) {
    header("Location: dictionary.php");
    exit;
}

// Fetch dictionary entry
$stmt = $pdo->prepare("
    SELECT id, user_id, word, definition, example, created_at
    FROM dictionary
    WHERE id = :id
    LIMIT 1
");
$stmt->execute([':id' => $entry_id]);
$entry = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$entry) {
    die("Word not found.");
}

if ($entry["user_id"] != $user_id) {
    die("You are not allowed to view this entry.");
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Word - <?= htmlspecialchars($entry["word"]) ?></title>

<style>
    body {
        margin: 0;
        font-family: Arial, sans-serif;
        background: #f4f6f8;
        color: #222;
    }

    .container {
        max-width: 900px;
        margin: 22px auto;
        padding: 0 14px;
    }

    .card {
        background: #fff;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 6px 18px rgba(20,20,40,0.05);
        margin-bottom: 20px;
    }

    h2 {
        margin: 0 0 10px 0;
    }

    .muted {
        color: #666;
        font-size: 13px;
    }

    .section-title {
        font-weight: 600;
        margin-top: 14px;
    }

    pre.text-block {
        white-space: pre-wrap;
        font-size: 15px;
        margin-top: 6px;
        line-height: 1.5;
    }

    .btn {
        padding: 10px 16px;
        background: #007bff;
        color: #fff;
        border-radius: 6px;
        text-decoration: none;
        display: inline-block;
        font-size: 14px;
        margin-right: 8px;
    }

    .btn.red { background: #d9534f; }
    .btn.gray { background: #6c757d; }

</style>
</head>
<body>

<?php include "../includes/header.php"; ?>

<div class="container">

    <div class="card">
        <h2><?= htmlspecialchars($entry["word"]) ?></h2>

        <div class="muted">
            Added: <?= htmlspecialchars($entry["created_at"]) ?>
        </div>

        <div class="section-title">Definition</div>
        <pre class="text-block"><?= htmlspecialchars($entry["definition"]) ?></pre>

        <?php if (!empty($entry["example"])): ?>
            <div class="section-title">Example</div>
            <pre class="text-block"><?= htmlspecialchars($entry["example"]) ?></pre>
        <?php endif; ?>

        <div style="margin-top: 18px;">
            <a href="dictionary_edit.php?id=<?= $entry_id ?>" class="btn">Edit</a>

            <a href="dictionary_delete.php?id=<?= $entry_id ?>"
               onclick="return confirm('Delete this word from your dictionary?');"
               class="btn red">
               Delete
            </a>

            <a href="dictionary.php" class="btn gray">Back</a>
        </div>
    </div>

</div>

</body>
</html>
