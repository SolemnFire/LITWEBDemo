<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];
$is_guest = $_SESSION["is_guest"] ?? false;

$error = "";
$success = false;

// Handle form submit
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $word       = trim($_POST["word"] ?? "");
    $definition = trim($_POST["definition"] ?? "");
    $example    = trim($_POST["example"] ?? "");
    $notes      = trim($_POST["notes"] ?? "");

    if ($word === "") {
        $error = "Word cannot be empty.";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO dictionary (user_id, word, definition, example, notes, created_at)
            VALUES (:uid, :w, :d, :e, :n, NOW())
        ");
        $stmt->execute([
            ':uid' => $user_id,
            ':w'   => $word,
            ':d'   => $definition,
            ':e'   => $example,
            ':n'   => $notes
        ]);

        header("Location: dictionary.php?added=1");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Word - Dictionary</title>

<style>
    body {
        margin: 0;
        font-family: Arial, sans-serif;
        background: #f4f6f8;
    }

    .container {
        max-width: 900px;
        margin: 24px auto;
        padding: 0 16px;
    }

    .card {
        background: #fff;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 6px 18px rgba(20,20,40,0.05);
        margin-bottom: 20px;
    }

    input[type="text"], textarea {
        width: 100%;
        padding: 12px;
        border-radius: 8px;
        border: 1px solid #ddd;
        font-size: 15px;
        resize: vertical;
        margin-bottom: 12px;
    }

    textarea {
        height: 140px;
    }

    .btn {
        background: #007bff;
        color: white;
        display: inline-block;
        padding: 10px 16px;
        border-radius: 8px;
        text-decoration: none;
        font-size: 15px;
        cursor: pointer;
        border: none;
    }

    .btn.gray {
        background: #6c757d;
    }

    .error {
        color: red;
        margin-bottom: 12px;
    }

</style>
</head>
<body>

<?php include "../includes/header.php"; ?>

<div class="container">

    <div class="card">
        <h2>Add a Word</h2>
        <p style="color:#555;font-size:14px;">
            Store a new term in your personal dictionary.
        </p>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">

            <label><strong>Word *</strong></label>
            <input type="text" name="word" placeholder="Enter word..." required>

            <label><strong>Definition</strong></label>
            <textarea name="definition" placeholder="Define the word..."></textarea>

            <label><strong>Example Sentence</strong></label>
            <textarea name="example" placeholder="Use it in a sentence..."></textarea>

            <label><strong>Notes</strong></label>
            <textarea name="notes" placeholder="Additional notes..."></textarea>

            <button type="submit" class="btn">Save Word</button>
            <a href="dictionary.php" class="btn gray">Back</a>
        </form>

    </div>

</div>

</body>
</html>
