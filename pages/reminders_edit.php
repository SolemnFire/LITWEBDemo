<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id  = (int)$_SESSION["user_id"];
$reminder_id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($reminder_id <= 0) {
    header("Location: reminders.php");
    exit;
}

// Fetch reminder for editing
$stmt = $pdo->prepare("
    SELECT id, user_id, title, description, remind_date, remind_time, created_at
    FROM reminders
    WHERE id = :id
    LIMIT 1
");
$stmt->execute([':id' => $reminder_id]);
$r = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$r) {
    die("Reminder not found.");
}

if ($r["user_id"] != $user_id) {
    die("You are not allowed to edit this reminder.");
}

$error = "";

// Handle Update
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $title       = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $remind_date = $_POST["remind_date"] ?? "";
    $remind_time = $_POST["remind_time"] ?? "";

    if ($title === "") {
        $error = "Title cannot be empty.";
    } elseif ($remind_date === "" || $remind_time === "") {
        $error = "Date and time are required.";
    } else {

        $stmt = $pdo->prepare("
            UPDATE reminders
            SET title = :t,
                description = :d,
                remind_date = :rd,
                remind_time = :rt
            WHERE id = :id
        ");

        $stmt->execute([
            ':t'  => $title,
            ':d'  => $description,
            ':rd' => $remind_date,
            ':rt' => $remind_time,
            ':id' => $reminder_id
        ]);

        header("Location: reminders_view.php?id={$reminder_id}&updated=1");
        exit;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Reminder - <?= htmlspecialchars($r["title"]) ?></title>

<style>
    body {
        margin: 0;
        background: #f4f6f8;
        font-family: Arial, sans-serif;
        color: #222;
    }

    .container {
        max-width: 900px;
        margin: 24px auto;
        padding: 0 14px;
    }

    .card {
        background: #fff;
        padding: 22px;
        border-radius: 12px;
        box-shadow: 0 6px 18px rgba(20,20,40,0.05);
        margin-bottom: 20px;
    }

    input[type="text"],
    input[type="date"],
    input[type="time"],
    textarea {
        width: 100%;
        padding: 12px;
        margin-bottom: 12px;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 15px;
    }

    textarea {
        height: 140px;
        resize: vertical;
    }

    .btn {
        background: #007bff;
        padding: 10px 16px;
        border-radius: 8px;
        color: white;
        border: none;
        text-decoration: none;
        display: inline-block;
        cursor: pointer;
        font-size: 15px;
        margin-right: 8px;
    }

    .btn.gray { background: #6c757d; }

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

        <h2>Edit Reminder</h2>

        <?php if ($error): ?>
            <div class="error">❗ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">

            <label><strong>Title *</strong></label>
            <input type="text" name="title" value="<?= htmlspecialchars($r["title"]) ?>" required>

            <label><strong>Description</strong></label>
            <textarea name="description"><?= htmlspecialchars($r["description"]) ?></textarea>

            <label><strong>Date *</strong></label>
            <input type="date" name="remind_date" value="<?= htmlspecialchars($r["remind_date"]) ?>" required>

            <label><strong>Time *</strong></label>
            <input type="time" name="remind_time" value="<?= htmlspecialchars($r["remind_time"]) ?>" required>

            <button type="submit" class="btn">Save Changes</button>
            <a href="reminders_view.php?id=<?= $reminder_id ?>" class="btn gray">Cancel</a>

        </form>

    </div>

</div>

</body>
</html>
