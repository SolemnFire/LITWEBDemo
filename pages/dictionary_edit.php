<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];
$entry_id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($entry_id <= 0) {
    header("Location: dictionary.php");
    exit;
}

// Fetch entry
$stmt = $pdo->prepare("
    SELECT id, user_id, word, definition, example, notes
    FROM dictionary
    WHERE id = :id
    LIMIT 1
");
$stmt->execute([':id' => $entry_id]);
$entry = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$entry) {
    die("Word not found.");
}

if ($entry["user_id"] != $user_id) {
    die("You are not allowed to edit this entry.");
}

$error = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $word       = trim($_POST["word"] ?? "");
    $definition = trim($_POST["definition"] ?? "");
    $example    = trim($_POST["example"] ?? "");
    $notes      = trim($_POST["notes"] ?? "");

    if ($word === "") {
        $error = "Word cannot be empty.";
    } else {
        $stmt = $pdo->prepare("
            UPDATE dictionary
            SET word = :w, definition = :d, example = :e, notes = :n
            WHERE id = :id
        ");
        $stmt->execute([
            ':w'  => $word,
            ':d'  => $definition,
            ':e'  => $example,
            ':n'  => $notes,
            ':id' => $entry_id
        ]);

        header("Location: dictionary_view.php?id=" . $entry_id . "&updated=1");
        exit;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Word - <?= htmlspecialchars($entry["word"]) ?></title>

<style>
    body {
        margin: 0;
        font-family: Arial, sans-serif;
        background: #f4f6f8;
        color: #222;
    }

    .container {
        max-width: 900px;
        margin: 22px auto;
        padding: 0 14px;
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
        margin-bottom: 12px;
        resize: vertical;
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
        <h2>Edit Word</h2>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">

            <label><strong>Word *</strong></label>
            <input type="text" name="word"
                   value="<?= htmlspecialchars($entry["word"]) ?>" required>

            <label><strong>Definition</strong></label>
            <textarea name="definition"><?= htmlspecialchars($entry["definition"]) ?></textarea>

            <label><strong>Example</strong></label>
            <textarea name="example"><?= htmlspecialchars($entry["example"]) ?></textarea>

            <label><strong>Notes</strong></label>
            <textarea name="notes"><?= htmlspecialchars($entry["notes"]) ?></textarea>

            <button type="submit" class="btn">Save Changes</button>
            <a href="dictionary_view.php?id=<?= $entry_id ?>" class="btn gray">Cancel</a>

        </form>
    </div>

</div>

</body>
</html>
