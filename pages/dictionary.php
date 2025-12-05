<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

// Get user's dictionary entries
$stmt = $pdo->prepare("
    SELECT id, word, definition, example, created_at
    FROM dictionary
    WHERE user_id = :uid
    ORDER BY word ASC
");
$stmt->execute([':uid' => $user_id]);
$entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Status messages
$added   = isset($_GET["added"]);
$deleted = isset($_GET["deleted"]);
$updated = isset($_GET["updated"]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dictionary</title>

<style>
    body {
        margin: 0;
        font-family: Arial, sans-serif;
        background: #f4f6f8;
    }

    .container {
        max-width: 900px;
        margin: 24px auto;
        padding: 0 16px;
    }

    .card {
        background: #fff;
        padding: 18px;
        border-radius: 12px;
        box-shadow: 0 6px 18px rgba(20,20,40,0.05);
        margin-bottom: 16px;
    }

    h2 {
        margin-top: 0;
        margin-bottom: 16px;
    }

    .top-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 16px;
    }

    .search {
        width: 260px;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 14px;
    }

    .btn {
        padding: 10px 16px;
        background: #007bff;
        color: white;
        border-radius: 8px;
        text-decoration: none;
        font-size: 14px;
        display: inline-block;
    }

    .btn.red { background: #d9534f; }
    .btn.gray { background: #6c757d; }

    .entry-row {
        padding: 12px;
        border-radius: 10px;
        background: #fafafa;
        margin-bottom: 12px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .entry-info {
        flex: 1;
    }

    .entry-title {
        font-size: 17px;
        font-weight: 600;
        margin-bottom: 4px;
    }

    .muted {
        color: #666;
        font-size: 13px;
    }

    .status {
        background: #d4edda;
        color: #155724;
        padding: 8px 14px;
        border-radius: 8px;
        margin-bottom: 12px;
        border-left: 4px solid #28a745;
    }
</style>

<script>
function filterWords() {
    const search = document.getElementById("search").value.toLowerCase();
    const items = document.querySelectorAll(".entry-row");

    items.forEach(row => {
        const text = row.dataset.word.toLowerCase();
        row.style.display = text.includes(search) ? "" : "none";
    });
}
</script>

</head>
<body>

<?php include "../includes/header.php"; ?>

<div class="container">

    <div class="card">

        <h2>Your Dictionary</h2>

        <?php if ($added): ?>
            <div class="status">✔ Word added successfully!</div>
        <?php endif; ?>

        <?php if ($deleted): ?>
            <div class="status">✔ Word removed successfully!</div>
        <?php endif; ?>

        <?php if ($updated): ?>
            <div class="status">✔ Word updated successfully!</div>
        <?php endif; ?>


        <div class="top-actions">
            <input id="search" class="search" placeholder="Search word..." onkeyup="filterWords()">
            <a href="dictionary_add.php" class="btn">+ Add Word</a>
        </div>

        <?php if (count($entries) === 0): ?>
            <p class="muted">Your dictionary is empty. Add your first word!</p>
        <?php endif; ?>

        <?php foreach ($entries as $row): ?>
            <div class="entry-row" data-word="<?= htmlspecialchars($row["word"]) ?>">

                <div class="entry-info">
                    <div class="entry-title"><?= htmlspecialchars($row["word"]) ?></div>
                    <div class="muted">Added: <?= htmlspecialchars($row["created_at"]) ?></div>
                </div>

                <div>
                    <a href="dictionary_view.php?id=<?= $row["id"] ?>" class="btn gray">View</a>
                    <a href="dictionary_edit.php?id=<?= $row["id"] ?>" class="btn">Edit</a>
                    <a href="dictionary_delete.php?id=<?= $row["id"] ?>"
                       class="btn red"
                       onclick="return confirm('Delete this word?');">Delete</a>
                </div>

            </div>
        <?php endforeach; ?>

    </div>

</div>

</body>
</html>
