<?php
// Run this file ONCE to convert all plaintext passwords into bcrypt hashes.

require_once __DIR__ . "/../includes/db.php";

echo "Starting password hashing...\n";

// Fetch all users
$stmt = $pdo->prepare("SELECT id, username, password FROM users");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($users as $user) {
    $id = $user["id"];
    $password = $user["password"];

    // Detect already hashed passwords
    if (strlen($password) === 60 && preg_match('/^\$2y\$/', $password)) {
        echo "User {$user['username']} already hashed. Skipping.\n";
        continue;
    }

    // Hash plaintext
    $hashed = password_hash($password, PASSWORD_BCRYPT);

    // Update database
    $update = $pdo->prepare("UPDATE users SET password = :pwd WHERE id = :id");
    $update->bindParam(":pwd", $hashed);
    $update->bindParam(":id", $id);
    $update->execute();

    echo "Hashed password for {$user['username']}.\n";
}

echo "\nAll done! Delete this file now.";
