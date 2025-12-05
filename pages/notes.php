<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id  = (int)$_SESSION["user_id"];
$is_guest = $_SESSION["is_guest"] ?? false;

$NOTE_LIMIT = 3;

// -------------------------------
// Search + Sorting
// -------------------------------
$search = trim($_GET["search"] ?? "");
$sort = $_GET["sort"] ?? "new";

$sql = "
    SELECT id, title, content, created_at
    FROM notes
    WHERE user_id = :uid
";

if ($search !== "") {
    $sql .= " AND (title LIKE :s OR content LIKE :s) ";
}

$sql .= ($sort === "old")
    ? " ORDER BY created_at ASC"
    : " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);

$params = [':uid'=>$user_id];
if ($search !== "") {
    $params[':s'] = "%$search%";
}

$stmt->execute($params);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count for guest mode
$total_notes = count($notes);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Notes</title>

<style>
    body {
        margin: 0;
        font-family: Arial;
        background: #f4f6f8;
        color: #222;
    }

    .container {
        max-width: 1000px;
        padding: 0 16px;
        margin: 20px auto;
    }

    .card {
        background: white;
        padding: 16px;
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        margin-bottom: 20px;
    }

    input[type="text"] {
        width: 100%;
        padding: 10px;
        border-radius: 6px;
        border: 1px solid #ddd;
        font-size: 15px;
    }

    .btn {
        padding: 9px 14px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 14px;
        color: white;
        text-decoration: none;
    }

    .btn.blue { background: #007bff; }
    .btn.gray { background: #6c757d; }

    .note-item {
        padding: 12px;
        border-bottom: 1px solid #eee;
    }
    .note-item:last-child { border-bottom: none; }

    .note-title { font-weight: bold; }
    .note-content { color: #555; margin-top: 4px; }

    .top-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .actions a {
        margin-left: 6px;
    }
</style>
</head>
<body>

<?php include "../includes/header.php"; ?>

<div class="container">

    <div class="card">
        <div class="top-row">
            <h2>Your Notes</h2>
            <a href="add_note.php" class="btn blue">+ Add Note</a>
        </div>

        <?php if ($is_guest): ?>
            <p style="color:#b36b00;">
                Guest limit: <?= $total_notes ?>/<?= $NOTE_LIMIT ?>
            </p>
        <?php endif; ?>

        <form method="GET" style="margin-bottom:12px;">
            <input type="text" name="search" placeholder="Search notes..." value="<?= htmlspecialchars($search) ?>">
        </form>

        <div style="margin-bottom:10px;">
            <a href="notes.php?sort=new" class="btn gray">Newest</a>
            <a href="notes.php?sort=old" class="btn gray">Oldest</a>
        </div>
    </div>

    <div class="card">
        <?php if (empty($notes)): ?>
            <p>No notes found.</p>
        <?php else: ?>
            <?php foreach ($notes as $note): ?>
                <div class="note-item">
                    <div class="note-title"><?= htmlspecialchars($note["title"]) ?></div>
                    <div class="note-content">
                        <?= nl2br(htmlspecialchars(substr($note["content"], 0, 120))) ?>...
                    </div>

                    <div class="actions" style="margin-top:8px;">
                        <a href="note_view.php?id=<?= $note["id"] ?>" class="btn blue">Open</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>
</body>
</html>
