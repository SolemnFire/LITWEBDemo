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

// Fetch collection
$stmt = $pdo->prepare("
    SELECT id, user_id, title, description, created_at
    FROM collections
    WHERE id = :id
    LIMIT 1
");
$stmt->execute([':id' => $collection_id]);
$collection = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$collection) {
    die("Collection not found.");
}

if ($collection["user_id"] != $user_id) {
    die("You are not allowed to view this collection.");
}

// Fetch collection items
try {
    $stmt = $pdo->prepare("
        SELECT id, term, definition, created_at
        FROM collection_items
        WHERE collection_id = :cid
        ORDER BY created_at DESC
    ");
    $stmt->execute([':cid' => $collection_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $items = []; // table might not exist
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($collection["title"]) ?> - Collection</title>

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
        padding: 0 16px;
    }

    .card {
        background: #fff;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 6px 18px rgba(20,20,40,0.05);
        margin-bottom: 20px;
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

    .item-box {
        padding: 14px;
        border-radius: 8px;
        background: #fafcff;
        border: 1px solid #dde3f0;
        margin-bottom: 12px;
    }

    .item-title {
        font-weight: bold;
        font-size: 16px;
        margin-bottom: 4px;
    }

    .item-meta {
        color: #777;
        font-size: 12px;
        margin-bottom: 10px;
    }
</style>
</head>
<body>

<?php include "../includes/header.php"; ?>

<div class="container">

    <!-- Collection header -->
    <div class="card">
        <h2><?= htmlspecialchars($collection["title"]) ?></h2>

        <?php if (!empty($collection["description"])): ?>
            <p><?= nl2br(htmlspecialchars($collection["description"])) ?></p>
        <?php endif; ?>

        <div class="item-meta">
            Created: <?= htmlspecialchars($collection["created_at"]) ?>
        </div>

        <div style="margin-top: 10px;">
            <a href="collections_edit.php?id=<?= $collection_id ?>" class="btn">Edit Collection</a>
            <a href="delete_collection.php?id=<?= $collection_id ?>" class="btn red"
               onclick="return confirm('Delete this entire collection and all items?');">
               Delete Collection
            </a>
            <a href="collections.php" class="btn gray">Back</a>
        </div>
    </div>

    <!-- Items Section -->
    <div class="card">
        <h3>Items</h3>

        <a href="collections_item_add.php?collection=<?= $collection_id ?>" class="btn" style="margin-bottom: 12px;">+ Add Item</a>

        <?php if (empty($items)): ?>
            <p class="item-meta">No items in this collection yet.</p>
        <?php else: ?>
            <?php foreach ($items as $item): ?>
                <div class="item-box">
                    <div class="item-title"><?= htmlspecialchars($item["term"]) ?></div>
                    <div><?= nl2br(htmlspecialchars($item["definition"])) ?></div>

                    <div class="item-meta">
                        Added: <?= htmlspecialchars($item["created_at"]) ?>
                    </div>

                    <a href="collections_item_edit.php?id=<?= $item["id"] ?>" class="btn gray">Edit</a>

                    <a href="collections_item_delete.php?id=<?= $item["id"] ?>"
                       class="btn red"
                       onclick="return confirm('Delete this item?');">
                       Delete
                    </a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>

</body>
</html>
