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

// ----------------------------------------
// Search + Sorting
// ----------------------------------------
$search = trim($_GET["search"] ?? "");
$sort   = $_GET["sort"] ?? "new";

$sql = "
    SELECT id, title, created_at
    FROM quizzes
    WHERE user_id = :uid
";

if ($search !== "") {
    $sql .= " AND title LIKE :s ";
}

$sql .= ($sort === "old")
    ? " ORDER BY created_at ASC"
    : " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);

$params = [':uid'=>$user_id];
if ($search !== "") {
    $params[':s'] = "%$search%";
}

$stmt->execute($params);
$quizzes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_quizzes = count($quizzes);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Quizzes</title>

<style>
    body {
        margin: 0;
        font-family: Arial;
        background: #f4f6f8;
        color: #222;
    }

    .container {
        max-width: 1000px;
        margin: 20px auto;
        padding: 0 16px;
    }

    .card {
        background: white;
        padding: 16px;
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        margin-bottom: 20px;
    }

    input[type="text"] {
        width: 100%;
        padding: 10px;
        border-radius: 6px;
        border: 1px solid #ddd;
        font-size: 15px;
    }

    .btn {
        padding: 9px 14px;
        border-radius: 6px;
        font-size: 14px;
        color: white;
        text-decoration: none;
        margin-right: 6px;
        display: inline-block;
    }

    .btn.blue { background: #007bff; }
    .btn.gray { background: #6c757d; }
    .btn.red { background: #d9534f; }
    .btn.green { background: #28a745; }

    .quiz-item {
        padding: 14px;
        border-bottom: 1px solid #eee;
    }

    .quiz-item:last-child {
        border-bottom: none;
    }

    .title {
        font-weight: bold;
        font-size: 17px;
    }

    .muted {
        color: #666;
        font-size: 13px;
    }
</style>
</head>
<body>

<?php include "../includes/header.php"; ?>

<div class="container">

    <!-- HEADER + ADD BUTTON -->
    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <h2>Your Quizzes</h2>

            <?php if ($is_guest && $total_quizzes >= $QUIZ_LIMIT): ?>
                <button class="btn gray" disabled>Limit Reached</button>
            <?php else: ?>
                <a href="quiz_create.php" class="btn blue">+ Create Quiz</a>
            <?php endif; ?>
        </div>

        <!-- Guest count -->
        <?php if ($is_guest): ?>
            <p style="color:#b36b00;font-size:14px;">
                Guest limit: <?= $total_quizzes ?>/<?= $QUIZ_LIMIT ?>
            </p>
        <?php endif; ?>

        <!-- SEARCH BAR -->
        <form method="GET" style="margin-bottom:12px;">
            <input type="text" name="search" placeholder="Search quizzes..." value="<?= htmlspecialchars($search) ?>">
        </form>

        <!-- SORTING -->
        <a href="quiz_list.php?sort=new" class="btn gray">Newest</a>
        <a href="quiz_list.php?sort=old" class="btn gray">Oldest</a>
        <a href="quiz_results.php" class="btn green">View Results</a>
    </div>

    <!-- QUIZ LIST -->
    <div class="card">
        <?php if (empty($quizzes)): ?>
            <p>No quizzes created yet.</p>
        <?php else: ?>
            <?php foreach ($quizzes as $quiz): ?>
                <div class="quiz-item">

                    <div class="title">
                        <?= htmlspecialchars($quiz["title"]) ?>
                    </div>

                    <div class="muted" style="margin-top:4px;">
                        Created: <?= $quiz["created_at"] ?>
                    </div>

                    <div style="margin-top:10px;">
                        <a href="quiz_take.php?id=<?= $quiz["id"] ?>" class="btn green">Start</a>
                        <a href="quiz_edit.php?id=<?= $quiz["id"] ?>" class="btn blue">Edit</a>
                        <a href="delete_quiz.php?id=<?= $quiz["id"] ?>" class="btn red"
                           onclick="return confirm('Delete this quiz and all its questions?')">
                           Delete
                        </a>
                    </div>

                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>
</body>
</html>
