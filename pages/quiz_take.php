<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];

// Validate quiz id
$quiz_id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
if ($quiz_id <= 0) {
    die("Invalid quiz.");
}

// Fetch quiz
$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $quiz_id]);
$quiz = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$quiz) {
    die("Quiz not found.");
}

// Fetch questions + answers
$stmt = $pdo->prepare("
    SELECT q.id AS qid, q.question_text, a.id AS aid, a.answer_text
    FROM questions q
    JOIN answers a ON a.question_id = q.id
    WHERE q.quiz_id = :qid
    ORDER BY q.id, a.id
");
$stmt->execute([':qid' => $quiz_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Organize into structure
$questions = [];
foreach ($rows as $row) {
    $qid = $row["qid"];
    if (!isset($questions[$qid])) {
        $questions[$qid] = [
            "text" => $row["question_text"],
            "answers" => []
        ];
    }
    $questions[$qid]["answers"][] = [
        "aid" => $row["aid"],
        "text" => $row["answer_text"]
    ];
}

// --------------------------------------------------
// Handle submission
// --------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submitted = $_POST["answers"] ?? [];

    // Fetch correct answers for scoring
    $stmt = $pdo->prepare("
        SELECT a.id AS aid, a.question_id, a.is_correct
        FROM answers a
        JOIN questions q ON q.id = a.question_id
        WHERE q.quiz_id = :qid
    ");
    $stmt->execute([':qid' => $quiz_id]);
    $correct_rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $correct_map = [];
    foreach ($correct_rows as $r) {
        if ($r["is_correct"]) {
            $correct_map[$r["question_id"]] = $r["aid"];
        }
    }

    // Score the quiz
    $score = 0;
    $total = count($questions);

    foreach ($questions as $qid => $q) {
        if (isset($submitted[$qid]) && $submitted[$qid] == $correct_map[$qid]) {
            $score++;
        }
    }

    // Save result
    $stmt = $pdo->prepare("
        INSERT INTO quiz_results (quiz_id, user_id, score, total_questions, taken_at)
        VALUES (:qid, :uid, :score, :total, NOW())
    ");
    $stmt->execute([
        ':qid'   => $quiz_id,
        ':uid'   => $user_id,
        ':score' => $score,
        ':total' => $total,
    ]);

    $result_id = $pdo->lastInsertId();

    header("Location: quiz_results.php?id=" . $result_id);
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($quiz["title"]) ?> - Take Quiz</title>

<style>
    body {
        margin: 0;
        background: #f4f6f8;
        font-family: Arial;
    }

    .container {
        max-width: 900px;
        margin: 20px auto;
        padding: 0 16px;
    }

    .card {
        background: #fff;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 6px 16px rgba(0,0,0,0.08);
        margin-bottom: 20px;
    }

    .question {
        margin-bottom: 22px;
        padding: 14px;
        border-radius: 8px;
        background: #f9fbff;
        border: 1px solid #dde3f0;
    }

    .btn {
        background: #007bff;
        color: #fff;
        border: none;
        padding: 12px 16px;
        border-radius: 6px;
        cursor: pointer;
        font-size: 15px;
    }

    .btn:hover {
        background: #0064d0;
    }

    label {
        display: block;
        margin: 4px 0;
        cursor: pointer;
    }
</style>
</head>
<body>

<?php include "../includes/header.php"; ?>

<div class="container">

    <div class="card">
        <h2><?= htmlspecialchars($quiz["title"]) ?></h2>
        <p style="color:#666;">Answer all questions below and submit your quiz.</p>
    </div>

    <form method="POST">
        
        <?php foreach ($questions as $qid => $q): ?>
            <div class="card question">
                <h3><?= htmlspecialchars($q["text"]) ?></h3>

                <?php foreach ($q["answers"] as $ans): ?>
                    <label>
                        <input type="radio" name="answers[<?= $qid ?>]" value="<?= $ans["aid"] ?>" required>
                        <?= htmlspecialchars($ans["text"]) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>

        <button type="submit" class="btn" style="width:200px;">Submit Quiz</button>
    </form>

</div>

</body>
</html>
