<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id  = (int)$_SESSION["user_id"];
$reminder_id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($reminder_id <= 0) {
    header("Location: reminders.php");
    exit;
}

// Verify reminder exists and belongs to this user
$stmt = $pdo->prepare("
    SELECT user_id
    FROM reminders
    WHERE id = :id
    LIMIT 1
");
$stmt->execute([':id' => $reminder_id]);
$owner = $stmt->fetchColumn();

if (!$owner) {
    header("Location: reminders.php?error=notfound");
    exit;
}

if ((int)$owner !== $user_id) {
    die("You are not allowed to delete this reminder.");
}

// Delete reminder
$stmt = $pdo->prepare("DELETE FROM reminders WHERE id = :id");
$stmt->execute([':id' => $reminder_id]);

// Redirect back with success flag
header("Location: reminders.php?deleted=1");
exit;
