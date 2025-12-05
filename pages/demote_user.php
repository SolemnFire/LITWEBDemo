<?php
session_start();
require_once __DIR__ . "/../includes/db.php";
require_once __DIR__ . "/../includes/admin_check.php";

$id = (int)($_GET["id"] ?? 0);

// Cannot demote yourself
if ($id === $_SESSION["user_id"]) {
    die("You cannot remove your own admin role.");
}

$stmt = $pdo->prepare("
    UPDATE users
    SET is_admin = 0
    WHERE id = :id
");
$stmt->execute([':id' => $id]);

header("Location: admin_dashboard.php?demoted=1");
exit;
