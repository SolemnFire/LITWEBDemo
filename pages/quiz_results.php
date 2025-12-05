<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];

// Fetch results for this user
$stmt = $pdo->prepare("
    SELECT r.id, r.quiz_id, r.score, r.taken_at,
           q.title AS quiz_title
    FROM quiz_results r
    JOIN quizzes q ON r.quiz_id = q.id
    WHERE r.user_id = :uid
    ORDER BY r.taken_at DESC
");
$stmt->execute([':uid' => $user_id]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Quiz Results</title>
<style>
    body {
        margin: 0;
        background: #f4f4f4;
        font-family: Arial, sans-serif;
    }

    .container {
        max-width: 900px;
        margin: 20px auto;
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 0 15px rgba(0,0,0,0.1);
    }

    h2 {
        margin-top: 0;
    }

    .result-item {
        background: #fbfcff;
        padding: 14px;
        border-radius: 8px;
        margin-bottom: 12px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .title {
        font-size: 18px;
        font-weight: 600;
    }

    .muted {
        color: #777;
        font-size: 13px;
    }

    .btn {
        padding: 7px 12px;
        background: #007bff;
        color: white;
        border-radius: 6px;
        text-decoration: none;
        margin-left: 6px;
    }

    .btn.green {
        background: #28a745;
    }

    .empty {
        text-align: center;
        padding: 40px;
        color: #777;
        font-size: 18px;
    }
</style>
</head>
<body>

<?php include "../includes/header.php"; ?>

<div class="container">
    <h2>Your Quiz Results</h2>
    <p class="muted">See your performance on quizzes you've taken.</p>

    <?php if (count($results) === 0): ?>
        <div class="empty">No quiz results yet.</div>

    <?php else: ?>
        <?php foreach ($results as $r): ?>
            <div class="result-item">

                <div>
                    <div class="title"><?= htmlspecialchars($r['quiz_title']) ?></div>
                    <div class="muted">
                        Score: <?= (int)$r['score'] ?>  
                        <br>
                        Taken: <?= htmlspecialchars($r['taken_at']) ?>
                    </div>
                </div>

                <div>
                    <a class="btn" href="quiz_view.php?id=<?= (int)$r['quiz_id'] ?>">View Quiz</a>
                    <a class="btn green" href="quiz_take.php?id=<?= (int)$r['quiz_id'] ?>">Retake</a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <br>
    <a href="quiz_list.php">← Back to Quizzes</a>
</div>

</body>
</html>
