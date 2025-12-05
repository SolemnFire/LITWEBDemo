<?php
session_start();
require_once __DIR__ . "/../includes/db.php";
require_once __DIR__ . "/../includes/admin_check.php";

$id = (int)($_GET["id"] ?? 0);

// Cannot promote yourself or guests
if ($id === $_SESSION["user_id"]) {
    die("You cannot change your own admin role.");
}

$stmt = $pdo->prepare("
    UPDATE users
    SET is_admin = 1
    WHERE id = :id AND is_guest = 0
");
$stmt->execute([':id' => $id]);

header("Location: admin_dashboard.php?promoted=1");
exit;
