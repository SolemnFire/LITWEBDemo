<?php
session_start();
require_once __DIR__ . "/../includes/db.php";

// Check if a guest user already exists
$stmt = $pdo->prepare("SELECT id, username FROM users WHERE is_guest = 1 LIMIT 1");
$stmt->execute();
$guest = $stmt->fetch(PDO::FETCH_ASSOC);

// If no guest user exists, create one
if (!$guest) {
    $username = "guest";
    $password = password_hash("guest", PASSWORD_BCRYPT);

    $insert = $pdo->prepare("
        INSERT INTO users (username, email, password, is_guest)
        VALUES (:u, NULL, :p, 1)
    ");
    $insert->bindParam(":u", $username);
    $insert->bindParam(":p", $password);
    $insert->execute();

    $guest_id = $pdo->lastInsertId();
} else {
    $guest_id = $guest["id"];
}

// Log in guest user
$_SESSION["user_id"] = $guest_id;
$_SESSION["username"] = "Guest User";
$_SESSION["is_guest"] = true;

// Redirect to dashboard
header("Location: dashboard.php");
exit;
