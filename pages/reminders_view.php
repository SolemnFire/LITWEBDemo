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

// Fetch reminder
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
    die("You are not allowed to view this reminder.");
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Reminder - <?= htmlspecialchars($r["title"]) ?></title>

<style>
    body {
        margin: 0;
        font-family: Arial, sans-serif;
        background: #f4f6f8;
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

    h2 {
        margin-top: 0;
        margin-bottom: 8px;
    }

    .section-title {
        font-weight: 700;
        margin-top: 16px;
        margin-bottom: 6px;
    }

    pre.text-block {
        white-space: pre-wrap;
        font-size: 15px;
        margin-top: 4px;
        line-height: 1.5;
    }

    .muted {
        color: #666;
        font-size: 13px;
    }

    .btn {
        display: inline-block;
        padding: 10px 16px;
        border-radius: 8px;
        font-size: 14px;
        color: #fff;
        text-decoration: none;
        background: #007bff;
        margin-right: 8px;
    }

    .btn.gray { background: #6c757d; }
    .btn.red { background: #d9534f; }

</style>
</head>
<body>

<?php include "../includes/header.php"; ?>

<div class="container">

    <div class="card">

        <h2><?= htmlspecialchars($r["title"]) ?></h2>

        <div class="muted">
            Created: <?= htmlspecialchars($r["created_at"]) ?>
        </div>

        <div class="section-title">Reminder Schedule</div>
        <div class="muted">
            <?= htmlspecialchars($r["remind_date"]) ?> at <?= htmlspecialchars($r["remind_time"]) ?>
        </div>

        <?php if (!empty($r["description"])): ?>
            <div class="section-title">Description</div>
            <pre class="text-block"><?= htmlspecialchars($r["description"]) ?></pre>
        <?php endif; ?>

        <div style="margin-top: 18px;">
            <a href="reminders_edit.php?id=<?= $r["id"] ?>" class="btn">Edit</a>

            <a href="reminders_delete.php?id=<?= $r["id"] ?>" 
               class="btn red"
               onclick="return confirm('Delete this reminder permanently?');">
               Delete
            </a>

            <a href="reminders.php" class="btn gray">Back</a>
        </div>

    </div>

</div>

</body>
</html>
