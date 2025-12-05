<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];
$collection_id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($collection_id <= 0) {
    header("Location: collections.php");
    exit;
}

// Verify collection ownership
$stmt = $pdo->prepare("SELECT user_id, title FROM collections WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $collection_id]);
$collection = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$collection) {
    die("Collection not found.");
}

if ($collection["user_id"] != $user_id) {
    die("You are not allowed to add items to this collection.");
}

// Handle submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $item_title = trim($_POST["title"] ?? "");
    $item_body  = trim($_POST["content"] ?? "");

    if ($item_title === "") {
        $error = "Title cannot be empty.";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO collection_items (collection_id, title, content, created_at)
            VALUES (:cid, :t, :c, NOW())
        ");
        $stmt->execute([
            ':cid' => $collection_id,
            ':t'   => $item_title,
            ':c'   => $item_body
        ]);

        header("Location: collections_view.php?id=" . $collection_id . "&added=1");
        exit;
    }
}

?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Add Item - <?= htmlspecialchars($collection["title"]) ?></title>

<style>
    body {
        margin: 0;
        font-family: Arial;
        background: #f4f6f8;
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
        box-shadow: 0 6px 18px rgba(0,0,0,0.07);
        margin-bottom: 22px;
    }

    input[type="text"], textarea {
        width: 100%;
        padding: 12px;
        font-size: 15px;
        border: 1px solid #ddd;
        border-radius: 8px;
        margin-bottom: 12px;
    }

    textarea {
        height: 180px;
        resize: vertical;
    }

    .btn {
        background: #007bff;
        color: white;
        padding: 10px 16px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 15px;
        text-decoration: none;
        display: inline-block;
    }

    .btn.gray {
        background: #6c757d;
    }

    .error {
        color: red;
        margin-bottom: 10px;
    }

</style>
</head>
<body>

<?php include "../includes/header.php"; ?>

<div class="container">

    <div class="card">
        <h2>Add Item to: <?= htmlspecialchars($collection["title"]) ?></h2>

        <?php if (!empty($error)): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST">

            <input type="text" name="title" placeholder="Item title..." required>

            <textarea name="content" placeholder="Item description or content..."></textarea>

            <button type="submit" class="btn">Add Item</button>
            <a href="collections_view.php?id=<?= $collection_id ?>" class="btn gray">Cancel</a>
        </form>

    </div>

</div>

</body>
</html>
