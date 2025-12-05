<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id     = (int)$_SESSION["user_id"];
$item_id     = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($item_id <= 0) {
    header("Location: collections.php");
    exit;
}

// -----------------------------------------------------------
// Fetch item + verify ownership through collection
// -----------------------------------------------------------
$stmt = $pdo->prepare("
    SELECT ci.id, ci.collection_id, ci.title, ci.content, c.user_id
    FROM collection_items ci
    JOIN collections c ON c.id = ci.collection_id
    WHERE ci.id = :id
    LIMIT 1
");
$stmt->execute([':id' => $item_id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    die("Item not found.");
}

if ((int)$item["user_id"] !== $user_id) {
    die("You are not allowed to edit this item.");
}

$collection_id = (int)$item["collection_id"];

// -----------------------------------------------------------
// Handle form submit
// -----------------------------------------------------------
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $title   = trim($_POST["title"] ?? "");
    $content = trim($_POST["content"] ?? "");

    if ($title === "") {
        $error = "Title cannot be empty.";
    } else {
        $stmt = $pdo->prepare("
            UPDATE collection_items
            SET title = :t, content = :c
            WHERE id = :id
        ");
        $stmt->execute([
            ':t' => $title,
            ':c' => $content,
            ':id' => $item_id
        ]);

        header("Location: collections_view.php?id=" . $collection_id . "&updated=1");
        exit;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Collection Item</title>

<style>
    body {
        margin: 0;
        background: #f4f6f8;
        font-family: Arial;
    }

    .container {
        max-width: 900px;
        margin: 22px auto;
        padding: 0 16px;
    }

    .card {
        background: white;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 6px 18px rgba(20,20,40,0.05);
        margin-bottom: 20px;
    }

    input[type=text], textarea {
        width: 100%;
        padding: 10px;
        margin-top: 6px;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 15px;
    }

    textarea {
        height: 200px;
        resize: vertical;
    }

    .btn {
        display: inline-block;
        padding: 10px 16px;
        background: #007bff;
        color: #fff;
        border-radius: 6px;
        text-decoration: none;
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
        <h2>Edit Item</h2>

        <?php if ($error): ?>
            <p style="color:red;">❗ <?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST">

            <label>Title</label>
            <input type="text" name="title" value="<?= htmlspecialchars($item["title"]) ?>" required>

            <label style="margin-top:12px;">Content</label>
            <textarea name="content"><?= htmlspecialchars($item["content"]) ?></textarea>

            <div style="margin-top:18px;">
                <button type="submit" class="btn">Save</button>

                <a href="collections_view.php?id=<?= $collection_id ?>" class="btn gray">
                    Cancel
                </a>

                <a href="collections_item_delete.php?id=<?= $item_id ?>"
                   class="btn red"
                   onclick="return confirm('Delete this item permanently?');">
                    Delete
                </a>
            </div>

        </form>
    </div>

</div>

</body>
</html>
