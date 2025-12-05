<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'not_logged_in']);
    exit;
}

$user_id = (int) $_SESSION['user_id'];

// Make sure the column exists (defensive)
try {
    $check = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'learning_minutes'")->fetch();
    if (!$check) {
        $pdo->exec("ALTER TABLE users ADD COLUMN learning_minutes INT DEFAULT 0");
    }
} catch (PDOException $e) {
    // If alter fails, return current value if exists, or 0
}

// Increment by 1 minute
try {
    $pdo->beginTransaction();

    // Update
    $update = $pdo->prepare("UPDATE users SET learning_minutes = learning_minutes + 1 WHERE id = :uid");
    $update->execute([':uid' => $user_id]);

    // Fetch the new value
    $stmt = $pdo->prepare("SELECT learning_minutes FROM users WHERE id = :uid LIMIT 1");
    $stmt->execute([':uid' => $user_id]);
    $mins = (int) $stmt->fetchColumn();

    $pdo->commit();

    echo json_encode(['success' => true, 'learning_minutes' => $mins]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['error' => 'db_error', 'message' => $e->getMessage()]);
}
