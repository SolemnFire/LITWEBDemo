<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["user_id"])) {
    header("Location: /learnittoday-web/pages/login.php");
    exit;
}

// DO NOT block admin here.
// DO NOT check role here.
// Admin routing will happen inside dashboard.php only.
