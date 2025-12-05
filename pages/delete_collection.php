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

// Verify collection belongs to this user
$stmt = $pdo->prepare("SELECT user_id FROM collections WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $collection_id]);
$owner = $stmt->fetchColumn();

if (!$owner) {
    header("Location: collections.php?error=notfound");
    exit;
}

if ($owner != $user_id) {
    die("You are not allowed to delete this collection.");
}

// Optional: Delete items linked to collection
// Only if you have this table. If not, it will be ignored safely.
try {
    $pdo->prepare("DELETE FROM collection_items WHERE collection_id = :id")
        ->execute([':id' => $collection_id]);
} catch (Exception $e) {
    // table may not exist, ignore
}

// Delete the collection
$stmt = $pdo->prepare("DELETE FROM collections WHERE id = :id");
$stmt->execute([':id' => $collection_id]);

header("Location: collections.php?deleted=1");
exit;
