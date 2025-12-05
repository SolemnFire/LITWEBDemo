<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id   = (int)$_SESSION["user_id"];
$item_id   = isset($_GET["item_id"]) ? (int)$_GET["item_id"] : 0;
$col_id    = isset($_GET["collection_id"]) ? (int)$_GET["collection_id"] : 0;

// Missing IDs → return safely
if ($item_id <= 0 || $col_id <= 0) {
    header("Location: collections.php");
    exit;
}

// ------------------------------------------------------------
// Verify item exists + belongs to the logged-in user's collection
// ------------------------------------------------------------
$stmt = $pdo->prepare("
    SELECT ci.id, c.user_id
    FROM collection_items ci
    JOIN collections c ON c.id = ci.collection_id
    WHERE ci.id = :iid
      AND ci.collection_id = :cid
");
$stmt->execute([
    ':iid' => $item_id,
    ':cid' => $col_id
]);

$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    // Item not found or wrong collection → redirect safely
    header("Location: collections_view.php?id={$col_id}&error=notfound");
    exit;
}

// If user does NOT own the collection → block
if ($row["user_id"] != $user_id) {
    die("You are not allowed to delete this item.");
}

// ------------------------------------------------------------
// DELETE the item
// ------------------------------------------------------------
$stmt = $pdo->prepare("DELETE FROM collection_items WHERE id = :id");
$stmt->execute([':id' => $item_id]);

// Redirect back to the collection page
header("Location: collections_view.php?id={$col_id}&deleted=1");
exit;
