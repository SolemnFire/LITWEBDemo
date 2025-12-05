<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];
$error = "";

// Handle form submission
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
        // Insert reminder into DB
        $stmt = $pdo->prepare("
            INSERT INTO reminders (user_id, title, description, remind_date, remind_time, created_at)
            VALUES (:uid, :t, :d, :rd, :rt, NOW())
        ");

        $stmt->execute([
            ':uid' => $user_id,
            ':t'   => $title,
            ':d'   => $description,
            ':rd'  => $remind_date,
            ':rt'  => $remind_time
        ]);

        header("Location: reminders.php?added=1");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Reminder</title>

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
        padding: 0 16px;
    }

    .card {
        background: #fff;
        padding: 22px;
        border-radius: 12px;
        box-shadow: 0 6px 18px rgba(20,20,40,0.05);
        margin-bottom: 20px;
    }

    h2 {
        margin-top: 0;
        margin-bottom: 14px;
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
        color: white;
        padding: 10px 16px;
        border-radius: 8px;
        font-size: 15px;
        cursor: pointer;
        border: none;
        text-decoration: none;
        display: inline-block;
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
        <h2>Add New Reminder</h2>

        <?php if ($error): ?>
            <div class="error">❗ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">

            <label><strong>Title *</strong></label>
            <input type="text" name="title" placeholder="Reminder title..." required>

            <label><strong>Description</strong></label>
            <textarea name="description" placeholder="Details..."></textarea>

            <label><strong>Date *</strong></label>
            <input type="date" name="remind_date" required>

            <label><strong>Time *</strong></label>
            <input type="time" name="remind_time" required>

            <button type="submit" class="btn">Add Reminder</button>
            <a href="reminders.php" class="btn gray">Cancel</a>
        </form>
    </div>

</div>

</body>
</html>
