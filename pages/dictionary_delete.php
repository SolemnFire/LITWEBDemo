<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

// Must be logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id  = (int)$_SESSION["user_id"];
$entry_id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

// Missing ID → safe redirect
if ($entry_id <= 0) {
    header("Location: dictionary.php");
    exit;
}

// Verify ownership
$stmt = $pdo->prepare("
    SELECT user_id
    FROM dictionary
    WHERE id = :id
    LIMIT 1
");
$stmt->execute([':id' => $entry_id]);
$owner = $stmt->fetchColumn();

if (!$owner) {
    header("Location: dictionary.php?error=notfound");
    exit;
}

if ((int)$owner !== $user_id) {
    die("You are not allowed to delete this dictionary entry.");
}

// Delete entry
$stmt = $pdo->prepare("DELETE FROM dictionary WHERE id = :id");
$stmt->execute([':id' => $entry_id]);

// Redirect back to dictionary list
header("Location: dictionary.php?deleted=1");
exit;
