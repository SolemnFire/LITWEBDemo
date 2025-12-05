<?php
session_start();
require_once __DIR__ . "/../includes/db.php";
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$user_id = (int)$_SESSION['user_id'];
$id = (int)($_GET['id'] ?? 0);

// Verify ownership
$stmt = $pdo->prepare("SELECT id FROM quizzes WHERE id = :id AND user_id = :uid LIMIT 1");
$stmt->execute([':id'=>$id, ':uid'=>$user_id]);
if ($stmt->fetch()) {
    // delete results (if any) and quiz — cascade may handle related rows
    $stmt = $pdo->prepare("DELETE FROM quizzes WHERE id = :id AND user_id = :uid LIMIT 1");
    $stmt->execute([':id'=>$id, ':uid'=>$user_id]);
}

header("Location: quiz_list.php");
exit;
