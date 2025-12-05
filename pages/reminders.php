<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];

// Fetch reminders (soonest first)
$stmt = $pdo->prepare("
    SELECT id, title, description, remind_date, remind_time, created_at
    FROM reminders
    WHERE user_id = :uid
    ORDER BY remind_date ASC, remind_time ASC
");
$stmt->execute([':uid' => $user_id]);
$reminders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Status messages
$added   = isset($_GET["added"]);
$updated = isset($_GET["updated"]);
$deleted = isset($_GET["deleted"]);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reminders - LearnItToday</title>

<style>
    body {
        margin: 0;
        background: #f4f6f8;
        font-family: Arial, sans-serif;
    }

    .container {
        max-width: 900px;
        margin: 24px auto;
        padding: 0 14px;
    }

    .card {
        background: #fff;
        padding: 18px;
        border-radius: 12px;
        box-shadow: 0 6px 18px rgba(20,20,40,0.05);
        margin-bottom: 16px;
    }

    h2 {
        margin-top: 0;
        margin-bottom: 14px;
    }

    .status {
        background: #d4edda;
        border-left: 4px solid #28a745;
        padding: 8px 14px;
        border-radius: 8px;
        margin-bottom: 16px;
        color: #155724;
    }

    .top-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 16px;
    }

    .btn {
        background: #007bff;
        color: white;
        padding: 9px 14px;
        border-radius: 8px;
        text-decoration: none;
        font-size: 14px;
        display: inline-block;
    }

    .btn.gray { background: #6c757d; }
    .btn.red { background: #d9534f; }

    .reminder-row {
        background: #fafafa;
        padding: 14px;
        border-radius: 10px;
        margin-bottom: 12px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .muted { color: #666; font-size: 13px; }

    .title { font-weight: 600; font-size: 17px; }

</style>
</head>
<body>

<?php include "../includes/header.php"; ?>

<div class="container">

    <div class="card">

        <h2>Your Reminders</h2>

        <?php if ($added): ?>
            <div class="status">✔ Reminder added successfully!</div>
        <?php endif; ?>
        <?php if ($updated): ?>
            <div class="status">✔ Reminder updated successfully!</div>
        <?php endif; ?>
        <?php if ($deleted): ?>
            <div class="status">✔ Reminder removed successfully!</div>
        <?php endif; ?>

        <div class="top-actions">
            <div class="muted">Total: <?= count($reminders) ?> reminders</div>
            <a href="reminders_add.php" class="btn">+ Add Reminder</a>
        </div>

        <?php if (count($reminders) === 0): ?>
            <p class="muted">You have no reminders yet. Add one!</p>
        <?php endif; ?>

        <?php foreach ($reminders as $r): ?>
            <div class="reminder-row">

                <div style="flex:1;">
                    <div class="title"><?= htmlspecialchars($r["title"]) ?></div>
                    <div class="muted">
                        <?= htmlspecialchars($r["remind_date"]) ?>
                        at <?= htmlspecialchars($r["remind_time"]) ?>
                    </div>
                </div>

                <div>
                    <a href="reminders_view.php?id=<?= $r["id"] ?>" class="btn gray">View</a>
                    <a href="reminders_edit.php?id=<?= $r["id"] ?>" class="btn">Edit</a>
                    <a href="reminders_delete.php?id=<?= $r["id"] ?>"
                       class="btn red"
                       onclick="return confirm('Delete this reminder?');">
                       Delete
                    </a>
                </div>

            </div>
        <?php endforeach; ?>

    </div>

</div>

</body>
</html>
