<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id  = (int)$_SESSION["user_id"];
$is_guest = $_SESSION["is_guest"] ?? false;

$COLLECTION_LIMIT = 2;

// -------------------------------
// Search and sorting
// -------------------------------
$search = trim($_GET["search"] ?? "");
$sort = $_GET["sort"] ?? "new";

$sql = "
    SELECT id, title, pdf_filename, created_at
    FROM collections
    WHERE user_id = :uid
";

if ($search !== "") {
    $sql .= " AND (title LIKE :s) ";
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
$collections = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count for guest restriction
$total_collections = count($collections);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Collections</title>

<style>
    body {
        margin: 0;
        font-family: Arial;
        background: #f4f6f8;
        color: #222;
    }

    .container {
        max-width: 1000px;
        margin: 20px auto;
        padding: 0 16px;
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
        border-radius: 6px;
        cursor: pointer;
        font-size: 14px;
        color: white;
        text-decoration: none;
        margin-right: 6px;
    }

    .btn.blue { background: #007bff; }
    .btn.gray { background: #6c757d; }

    .collection-item {
        padding: 12px;
        border-bottom: 1px solid #eee;
    }
    .collection-item:last-child { border-bottom: none; }

    .title { font-weight: bold; }
    .muted { color: #666; font-size: 13px; }
</style>
</head>
<body>

<?php include "../includes/header.php"; ?>

<div class="container">

    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <h2>Your Collections</h2>
            <a href="add_collection.php" class="btn blue">+ Add Collection</a>
        </div>

        <?php if ($is_guest): ?>
            <p style="color:#b36b00;font-size:14px;">
                Guest limit: <?= $total_collections ?>/<?= $COLLECTION_LIMIT ?>
            </p>
        <?php endif; ?>

        <form method="GET" style="margin-bottom:12px;">
            <input type="text" name="search" placeholder="Search collections..." value="<?= htmlspecialchars($search) ?>">
        </form>

        <div>
            <a href="collections.php?sort=new" class="btn gray">Newest</a>
            <a href="collections.php?sort=old" class="btn gray">Oldest</a>
        </div>
    </div>

    <div class="card">
        <?php if (empty($collections)): ?>
            <p>No collections found.</p>
        <?php else: ?>
            <?php foreach ($collections as $c): ?>
                <div class="collection-item">
                    <div class="title"><?= htmlspecialchars($c["title"]) ?></div>
                    <div class="muted">Uploaded: <?= $c["created_at"] ?></div>

                    <div style="margin-top:10px;">
                        <a href="collection_view.php?id=<?= $c["id"] ?>" class="btn blue">Open</a>
                        <a href="delete_collection.php?id=<?= $c["id"] ?>" class="btn gray"
                           onclick="return confirm('Delete this collection?')">Delete</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>
</body>
</html>
