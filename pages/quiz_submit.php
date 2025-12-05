<?php
session_start();
require_once __DIR__ . "/../includes/db.php";
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$user_id = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: quiz_list.php");
    exit;
}

$quiz_id = (int)($_POST['quiz_id'] ?? 0);
$answers = $_POST['answer'] ?? []; // mapping question_id => answer_id

// Load questions for this quiz
$stmt = $pdo->prepare("SELECT id FROM questions WHERE quiz_id = :qid");
$stmt->execute([':qid'=>$quiz_id]);
$qrows = $stmt->fetchAll(PDO::FETCH_COLUMN);

if (!$qrows) {
    die("Quiz has no questions.");
}

$total = count($qrows);
$correctCount = 0;

// For each selected answer, check if it's marked correct
foreach ($qrows as $qid) {
    $selectedAid = isset($answers[$qid]) ? (int)$answers[$qid] : 0;
    if ($selectedAid === 0) continue;
    $stmt = $pdo->prepare("SELECT is_correct FROM answers WHERE id = :aid AND question_id = :qid LIMIT 1");
    $stmt->execute([':aid'=>$selectedAid, ':qid'=>$qid]);
    $is = $stmt->fetchColumn();
    if ($is && (int)$is === 1) $correctCount++;
}

// Score as integer (e.g., number correct)
$score = $correctCount;

// Store result
$stmt = $pdo->prepare("INSERT INTO quiz_results (user_id, quiz_id, score, taken_at) VALUES (:uid, :qid, :score, NOW())");
$stmt->execute([':uid'=>$user_id, ':qid'=>$quiz_id, ':score'=>$score]);

?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Quiz Result</title>
<style>
body{margin:0;background:#f4f4f4;font-family:Arial}
.container{max-width:700px;margin:40px auto;background:#fff;padding:20px;border-radius:10px;box-shadow:0 0 15px rgba(0,0,0,0.1);text-align:center}
.score{font-size:36px;font-weight:700;color:#007bff}
</style>
</head>
<body>
<?php include "../includes/header.php"; ?>

<div class="container">
    <h2>Quiz Result</h2>
    <div class="score"><?= $score ?> / <?= $total ?></div>
    <p>You answered <?= $score ?> out of <?= $total ?> questions correctly.</p>
    <p><a href="quiz_list.php">Back to quizzes</a> — <a href="quiz_view.php?id=<?= $quiz_id ?>">View quiz</a></p>
</div>
</body>
</html>
