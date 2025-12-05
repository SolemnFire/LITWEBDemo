<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];

$quiz_id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
if ($quiz_id <= 0) {
    header("Location: quiz_list.php");
    exit;
}

// Verify quiz belongs to user
$stmt = $pdo->prepare("SELECT user_id FROM quizzes WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $quiz_id]);
$owner = $stmt->fetchColumn();

if (!$owner) {
    die("Quiz not found.");
}

if ($owner != $user_id) {
    die("You are not allowed to delete this quiz.");
}

// ------------------------------
// DELETE QUIZ DATA
// ------------------------------

// Delete results associated with the quiz
$pdo->prepare("DELETE FROM quiz_results WHERE quiz_id = :id")
    ->execute([':id' => $quiz_id]);

// Delete answers
$pdo->prepare("
    DELETE a FROM answers a
    JOIN questions q ON q.id = a.question_id
    WHERE q.quiz_id = :id
")->execute([':id' => $quiz_id]);

// Delete questions
$pdo->prepare("DELETE FROM questions WHERE quiz_id = :id")
    ->execute([':id' => $quiz_id]);

// Delete the quiz
$pdo->prepare("DELETE FROM quizzes WHERE id = :id")
    ->execute([':id' => $quiz_id]);

// Done
header("Location: quiz_list.php?deleted=1");
exit;
