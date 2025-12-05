<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id  = (int)$_SESSION["user_id"];
$is_guest = $_SESSION["is_guest"] ?? false;

$QUIZ_LIMIT = 2;

// Count quizzes for guest limit
$stmt = $pdo->prepare("SELECT COUNT(*) FROM quizzes WHERE user_id = :uid");
$stmt->execute([':uid' => $user_id]);
$total_quizzes = (int)$stmt->fetchColumn();

if ($is_guest && $total_quizzes >= $QUIZ_LIMIT) {
    die("
        <h2>Guest Quiz Limit Reached</h2>
        <p>You have created $total_quizzes / $QUIZ_LIMIT quizzes.</p>
        <p>Register an account to remove limits.</p>
        <a href='quiz_list.php'>Back</a>
    ");
}

// -------------------------------
// Handle form submission
// -------------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $title = trim($_POST["title"] ?? "");
    $questions = $_POST["questions"] ?? [];

    if ($title === "") {
        $error = "Quiz title cannot be empty.";
    } elseif (empty($questions)) {
        $error = "Your quiz must contain at least one question.";
    } else {

        // Insert quiz
        $stmt = $pdo->prepare("INSERT INTO quizzes (user_id, title, created_at) VALUES (:uid, :t, NOW())");
        $stmt->execute([':uid'=>$user_id, ':t'=>$title]);
        $quiz_id = $pdo->lastInsertId();

        // Insert questions + answers
        foreach ($questions as $q) {
            $q_text = trim($q["text"]);
            $choices = $q["choices"];
            $correct = (int)$q["correct"];

            if ($q_text === "" || empty($choices)) continue;

            // Insert question
            $stmt = $pdo->prepare("INSERT INTO questions (quiz_id, question_text) VALUES (:qid, :text)");
            $stmt->execute([':qid'=>$quiz_id, ':text'=>$q_text]);
            $question_id = $pdo->lastInsertId();

            // Insert choices and mark correct
            foreach ($choices as $index => $choice) {
                $choice_text = trim($choice);
                if ($choice_text === "") continue;

                $stmt = $pdo->prepare("
                    INSERT INTO answers (question_id, answer_text, is_correct)
                    VALUES (:qid, :txt, :correct)
                ");
                $stmt->execute([
                    ':qid' => $question_id,
                    ':txt' => $choice_text,
                    ':correct' => ($index == $correct ? 1 : 0)
                ]);
            }
        }

        header("Location: quiz_list.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Create Quiz</title>

<style>
    body {
        margin: 0;
        font-family: Arial;
        background: #f4f6f8;
        color: #222;
    }

    .container {
        max-width: 1000px;
        padding: 0 16px;
        margin: 20px auto;
    }

    .card {
        background: white;
        padding: 18px;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        margin-bottom: 20px;
    }

    input[type="text"] {
        width: 100%;
        padding: 10px;
        border-radius: 6px;
        border: 1px solid #ccc;
        margin-bottom: 10px;
        font-size: 15px;
    }

    .question-block {
        padding: 14px;
        border-radius: 8px;
        background: #f9fbff;
        border: 1px solid #dde3f0;
        margin-bottom: 16px;
    }

    .btn {
        padding: 9px 14px;
        border-radius: 6px;
        cursor: pointer;
        font-size: 14px;
        text-decoration: none;
        color: white;
        display: inline-block;
        border: none;
    }

    .btn.blue { background: #007bff; }
    .btn.red { background: #d9534f; }
    .btn.gray { background: #6c757d; }
    .btn.green { background: #28a745; }
</style>

<script>
function addQuestion() {
    const container = document.getElementById("questions");

    let index = container.children.length;

    const block = document.createElement("div");
    block.className = "question-block";

    block.innerHTML = `
        <h3>Question ${index + 1}</h3>
        <input type="text" name="questions[${index}][text]" placeholder="Question text..." required>

        <div>
            <strong>Choices:</strong>
            <input type="text" name="questions[${index}][choices][]" placeholder="Choice A" required>
            <input type="text" name="questions[${index}][choices][]" placeholder="Choice B" required>
            <input type="text" name="questions[${index}][choices][]" placeholder="Choice C" required>
            <input type="text" name="questions[${index}][choices][]" placeholder="Choice D" required>
        </div>

        <br>
        <label><strong>Correct Answer:</strong></label><br>
        <select name="questions[${index}][correct]">
            <option value="0">Choice A</option>
            <option value="1">Choice B</option>
            <option value="2">Choice C</option>
            <option value="3">Choice D</option>
        </select>

        <br><br>
        <button type="button" onclick="this.parentElement.remove()" class="btn red">
            Remove Question
        </button>
    `;

    container.appendChild(block);
}
</script>

</head>
<body>

<?php include "../includes/header.php"; ?>

<div class="container">

    <div class="card">
        <h2>Create a New Quiz</h2>

        <?php if (!empty($error)): ?>
            <p style="color:red;"><?= $error ?></p>
        <?php endif; ?>

        <form method="POST">

            <h3>Quiz Title</h3>
            <input type="text" name="title" placeholder="Enter quiz title..." required>

            <h3>Questions</h3>

            <div id="questions"></div>

            <button type="button" class="btn gray" onclick="addQuestion()">+ Add Question</button>

            <br><br>
            <button type="submit" class="btn green" style="width:180px;">Save Quiz</button>
            <a href="quiz_list.php" class="btn gray">Cancel</a>
        </form>

    </div>

</div>

</body>
</html>
