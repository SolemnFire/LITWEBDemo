<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];
$note_id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($note_id <= 0) {
    header("Location: notes.php");
    exit;
}

// Verify note belongs to this user
$stmt = $pdo->prepare("SELECT user_id FROM notes WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $note_id]);
$owner = $stmt->fetchColumn();

if (!$owner) {
    header("Location: notes.php?error=notfound");
    exit;
}

if ($owner != $user_id) {
    die("You are not allowed to delete this note.");
}

// Delete the note
$stmt = $pdo->prepare("DELETE FROM notes WHERE id = :id");
$stmt->execute([':id' => $note_id]);

header("Location: notes.php?deleted=1");
exit;
