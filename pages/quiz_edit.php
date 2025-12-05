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
    die("Invalid quiz id.");
}

// ---------------------------------------------
// Load quiz & verify ownership
// ---------------------------------------------
$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $quiz_id]);
$quiz = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$quiz) die("Quiz not found.");
if ($quiz["user_id"] != $user_id) die("Unauthorized.");

// Load questions + answers
$stmt = $pdo->prepare("
    SELECT q.id AS qid, q.question_text, a.id AS aid, a.answer_text, a.is_correct
    FROM questions q
    LEFT JOIN answers a ON a.question_id = q.id
    WHERE q.quiz_id = :qid
    ORDER BY q.id, a.id
");
$stmt->execute([':qid' => $quiz_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$questions = [];
foreach ($rows as $r) {
    $qid = $r["qid"];
    if (!isset($questions[$qid])) {
        $questions[$qid] = [
            "text" => $r["question_text"],
            "answers" => []
        ];
    }
    if ($r["aid"]) {
        $questions[$qid]["answers"][] = [
            "aid" => $r["aid"],
            "text" => $r["answer_text"],
            "correct" => (int)$r["is_correct"]
        ];
    }
}

// ---------------------------------------------
// Saving updates
// ---------------------------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $new_title = trim($_POST["quiz_title"] ?? "");
    
    if ($new_title !== "") {
        $pdo->prepare("UPDATE quizzes SET title = :t WHERE id = :id")
            ->execute([':t'=>$new_title, ':id'=>$quiz_id]);
    }

    // Handle existing questions
    if (isset($_POST["question"]) && is_array($_POST["question"])) {
        foreach ($_POST["question"] as $qid => $qtext) {

            $qtext = trim($qtext);
            if ($qtext === "") continue;

            // Update question text
            $pdo->prepare("UPDATE questions SET question_text = :qt WHERE id = :qid")
                ->execute([':qt'=>$qtext, ':qid'=>$qid]);

            // Delete old answers if removed
            if (isset($_POST["delete_answer"][$qid])) {
                foreach ($_POST["delete_answer"][$qid] as $delAid => $val) {
                    $pdo->prepare("DELETE FROM answers WHERE id = :id")
                        ->execute([':id'=>$delAid]);
                }
            }

            // Update existing answers
            if (isset($_POST["answer"][$qid])) {
                foreach ($_POST["answer"][$qid] as $aid => $text) {
                    $text = trim($text);
                    if ($text === "") continue;

                    $correct = (isset($_POST["correct"][$qid]) && $_POST["correct"][$qid] == $aid) ? 1 : 0;

                    $pdo->prepare("
                        UPDATE answers SET answer_text = :t, is_correct = :c WHERE id = :id
                    ")->execute([
                        ':t'=>$text, 
                        ':c'=>$correct,
                        ':id'=>$aid
                    ]);
                }
            }

            // Add new answers
            if (isset($_POST["new_answer"][$qid])) {
                foreach ($_POST["new_answer"][$qid] as $idx => $t) {
                    $t = trim($t);
                    if ($t === "") continue;

                    $correct = (isset($_POST["new_correct"][$qid]) && $_POST["new_correct"][$qid] == $idx) ? 1 : 0;

                    $pdo->prepare("
                        INSERT INTO answers (question_id, answer_text, is_correct)
                        VALUES (:qid, :text, :c)
                    ")->execute([
                        ':qid'=>$qid,
                        ':text'=>$t,
                        ':c'=>$correct
                    ]);
                }
            }
        }
    }

    // Add new questions
    if (isset($_POST["new_question_text"])) {
        foreach ($_POST["new_question_text"] as $nqIndex => $txt) {
            $txt = trim($txt);
            if ($txt === "") continue;

            // Insert new question
            $pdo->prepare("
                INSERT INTO questions (quiz_id, question_text)
                VALUES (:qid, :t)
            ")->execute([
                ':qid'=>$quiz_id,
                ':t'=>$txt
            ]);

            $newQid = $pdo->lastInsertId();

            // Insert answers for new question
            if (isset($_POST["new_question_answer"][$nqIndex])) {
                foreach ($_POST["new_question_answer"][$nqIndex] as $idx => $ansText) {
                    $ansText = trim($ansText);
                    if ($ansText === "") continue;

                    $correct = (isset($_POST["new_question_correct"][$nqIndex]) && $_POST["new_question_correct"][$nqIndex] == $idx) ? 1 : 0;

                    $pdo->prepare("
                        INSERT INTO answers (question_id, answer_text, is_correct)
                        VALUES (:qid, :text, :c)
                    ")->execute([
                        ':qid'=>$newQid,
                        ':text'=>$ansText,
                        ':c'=>$correct
                    ]);
                }
            }
        }
    }

    header("Location: quiz_list.php?saved=1");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Edit Quiz - <?= htmlspecialchars($quiz["title"]) ?></title>

<style>
    body { margin:0; background:#f4f6f8; font-family:Arial; }
    .container { max-width:900px; margin:20px auto; padding:0 16px; }
    .card {
        background:white; padding:18px; border-radius:12px;
        box-shadow:0 5px 16px rgba(0,0,0,0.08); margin-bottom:20px;
    }
    input[type=text] {
        width:100%; padding:9px; border:1px solid #ccc; border-radius:6px;
        margin-bottom:10px; font-size:15px;
    }
    .btn { padding:9px 14px; background:#007bff; border:none;
           border-radius:6px; color:white; cursor:pointer; font-size:15px; }
    .btn.red { background:#d9534f; }
    .small { font-size:13px; color:#777; }
    .answer-box { margin-left:15px; }
</style>
</head>
<body>

<?php include "../includes/header.php"; ?>

<div class="container">

    <form method="POST">

        <div class="card">
            <h2>Edit Quiz: <?= htmlspecialchars($quiz["title"]) ?></h2>
            <label>Quiz Title</label>
            <input type="text" name="quiz_title" value="<?= htmlspecialchars($quiz["title"]) ?>">
        </div>

        <!-- Existing questions -->
        <?php foreach ($questions as $qid => $q): ?>
            <div class="card">
                <h3>Question</h3>
                <input type="text" name="question[<?= $qid ?>]" value="<?= htmlspecialchars($q["text"]) ?>">

                <div class="answer-box">
                    <?php foreach ($q["answers"] as $ans): ?>
                        <div style="margin-bottom:8px;">
                            <input type="radio" name="correct[<?= $qid ?>]" value="<?= $ans["aid"] ?>" <?= $ans["correct"] ? "checked" : "" ?>>
                            <input type="text" name="answer[<?= $qid ?>][<?= $ans["aid"] ?>]" value="<?= htmlspecialchars($ans["text"]) ?>" style="width:70%;">
                            <label class="small">
                                <input type="checkbox" name="delete_answer[<?= $qid ?>][<?= $ans["aid"] ?>]"> delete
                            </label>
                        </div>
                    <?php endforeach; ?>

                    <h4>Add New Answers</h4>
                    <?php for ($i=0; $i<3; $i++): ?>
                        <div style="margin-bottom:8px;">
                            <input type="radio" name="new_correct[<?= $qid ?>]" value="<?= $i ?>">
                            <input type="text" name="new_answer[<?= $qid ?>][<?= $i ?>]" placeholder="New answer..." style="width:70%;">
                        </div>
                    <?php endfor; ?>
                </div>

            </div>
        <?php endforeach; ?>

        <!-- Add new questions -->
        <div class="card">
            <h3>Add New Questions</h3>

            <?php for ($i=0; $i<2; $i++): ?>
                <div style="margin-bottom:18px;">
                    <input type="text" name="new_question_text[<?= $i ?>]" placeholder="Question text...">
                    
                    <div class="answer-box">
                        <?php for ($j=0; $j<3; $j++): ?>
                            <div style="margin-bottom:6px;">
                                <input type="radio" name="new_question_correct[<?= $i ?>]" value="<?= $j ?>">
                                <input type="text" name="new_question_answer[<?= $i ?>][<?= $j ?>]" placeholder="New answer..." style="width:70%;">
                            </div>
                        <?php endfor; ?>
                    </div>
                    <hr>
                </div>
            <?php endfor; ?>

        </div>

        <button class="btn" type="submit">Save Changes</button>
        <a href="quiz_list.php" class="btn red">Cancel</a>

    </form>

</div>

</body>
</html>
