<?php
session_start();
require_once __DIR__ . "/../includes/db.php";
require_once __DIR__ . "/../includes/admin_check.php";

include __DIR__ . "/../includes/header.php";

require_once "../includes/auth_check.php";
require_admin();

// Fetch all users
$stmt = $pdo->query("
    SELECT id, username, email, is_admin, is_guest, created_at
    FROM users
    ORDER BY created_at DESC
");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>
<style>
    body { margin:0; background:#f5f7fa; font-family:Arial; }
    .container {
        max-width: 1000px;
        margin: 25px auto;
        background:white;
        padding: 20px;
        border-radius:12px;
        box-shadow:0 4px 16px rgba(0,0,0,0.1);
    }
    h2 { margin-top:0; }
    table {
        width:100%;
        border-collapse:collapse;
        margin-top:15px;
    }
    table th, table td {
        border:1px solid #ddd;
        padding:10px;
        text-align:left;
        font-size:14px;
    }
    table th {
        background:#e9f1ff;
    }
    .btn {
        padding:6px 12px;
        border-radius:5px;
        text-decoration:none;
        color:white;
        font-size:13px;
    }
    .btn-promote { background:#28a745; }
    .btn-demote { background:#dc3545; }
</style>
</head>

<body>
<div class="container">
    <h2>Admin Dashboard</h2>
    <p>Manage all user accounts.</p>

    <table>
        <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Email</th>
            <th>Role</th>
            <th>Created</th>
            <th>Action</th>
        </tr>

        <?php foreach ($users as $u): ?>
        <tr>
            <td><?= $u["id"] ?></td>
            <td><?= htmlspecialchars($u["username"]) ?></td>
            <td><?= htmlspecialchars($u["email"]) ?></td>

            <td>
                <?php if ($u["is_guest"]): ?>
                    Guest
                <?php elseif ($u["is_admin"]): ?>
                    <strong>Admin</strong>
                <?php else: ?>
                    User
                <?php endif; ?>
            </td>

            <td><?= htmlspecialchars($u["created_at"]) ?></td>

            <td>
                <?php if ($u["is_guest"]): ?>
                    —
                <?php elseif ($u["is_admin"]): ?>
                    <a class="btn btn-demote" href="demote_user.php?id=<?= $u["id"] ?>">Demote</a>
                <?php else: ?>
                    <a class="btn btn-promote" href="promote_user.php?id=<?= $u["id"] ?>">Promote</a>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
</body>
</html>
