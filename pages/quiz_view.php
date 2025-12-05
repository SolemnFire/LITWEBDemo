<?php
session_start();
require_once __DIR__ . "/../includes/db.php";
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$user_id = (int)$_SESSION['user_id'];
$id = (int)($_GET['id'] ?? 0);

// Load quiz
$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = :id AND user_id = :uid LIMIT 1");
$stmt->execute([':id'=>$id, ':uid'=>$user_id]);
$quiz = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$quiz) die("Quiz not found.");

// Load questions and answers
$stmt = $pdo->prepare("SELECT id, question_text FROM questions WHERE quiz_id = :qid");
$stmt->execute([':qid'=>$id]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
$allAnswers = [];
if ($questions) {
    $qids = array_column($questions, 'id');
    $in = str_repeat('?,', count($qids)-1) . '?';
    $stmt = $pdo->prepare("SELECT id, question_id, answer_text, is_correct FROM answers WHERE question_id IN ($in) ORDER BY id ASC");
    $stmt->execute($qids);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) $allAnswers[$r['question_id']][] = $r;
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title><?= htmlspecialchars($quiz['title']) ?></title>
<style>
body{margin:0;background:#f4f4f4;font-family:Arial}
.container{max-width:900px;margin:20px auto;background:#fff;padding:20px;border-radius:10px;box-shadow:0 0 15px rgba(0,0,0,0.1)}
.q{padding:10px;border-radius:8px;background:#fbfcff;margin-bottom:10px}
.small{color:#666;font-size:13px}
.btn{padding:8px 12px;border-radius:6px;background:#007bff;color:#fff;text-decoration:none}
</style>
</head>
<body>
<?php include "../includes/header.php"; ?>
<div class="container">
    <h2><?= htmlspecialchars($quiz['title']) ?></h2>
    <p class="small">Created: <?= htmlspecialchars($quiz['created_at']) ?></p>

    <h3>Questions (<?= count($questions) ?>)</h3>
    <?php foreach ($questions as $q): ?>
        <div class="q">
            <div><?= htmlspecialchars($q['question_text']) ?></div>
            <div class="small" style="margin-top:8px">
                <?php
                $ans = $allAnswers[$q['id']] ?? [];
                foreach ($ans as $a) {
                    echo '<div> - ' . htmlspecialchars($a['answer_text']) . '</div>';
                }
                ?>
            </div>
        </div>
    <?php endforeach; ?>

    <a class="btn" href="quiz_take.php?id=<?= (int)$id ?>">Take Quiz</a>
    <a href="quiz_list.php" style="margin-left:12px">Back</a>
</div>
</body>
</html>
