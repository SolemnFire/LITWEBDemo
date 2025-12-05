<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/db.php";

$user_id = $_SESSION["user_id"] ?? null;
$username = $_SESSION["username"] ?? "Guest";
$is_guest = $_SESSION["is_guest"] ?? false;

/*
|--------------------------------------------------------------------------
| LOGO (always absolute to app root)
|--------------------------------------------------------------------------
*/
$logo_path = "/learnittoday-web/assets/logo.png";

/*
|--------------------------------------------------------------------------
| PROFILE IMAGE
|--------------------------------------------------------------------------
| Check DB → load upload → else placeholder
| And ALWAYS use absolute paths starting with /learnittoday-web/
|--------------------------------------------------------------------------
*/

$profile_image = "/learnittoday-web/assets/profile_placeholder.png";

if ($user_id) {
    $stmt = $pdo->prepare("SELECT profile_image FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $user_id]);
    $img = $stmt->fetchColumn();

    if ($img && file_exists($_SERVER["DOCUMENT_ROOT"] . "/learnittoday-web/uploads/" . basename($img))) {
        $profile_image = "/learnittoday-web/uploads/" . basename($img);
    }
}
?>

<style>
    .topbar {
        width: 100%;
        background: #007bff;
        color: white;
        padding: 12px 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-sizing: border-box;
        position: sticky;
        top: 0;
        z-index: 50;
    }

    .topbar-left {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .topbar-left img.logo {
        height: 42px;
        width: 42px;
        border-radius: 8px;
        object-fit: cover;
        background: white;
        padding: 2px;
        box-shadow: 0 0 6px rgba(0,0,0,0.2);
    }

    .app-title {
        font-size: 20px;
        font-weight: bold;
        letter-spacing: 0.4px;
    }

    .nav-links a {
        color: white;
        text-decoration: none;
        margin: 0 10px;
        font-weight: 500;
        transition: 0.2s;
    }

    .nav-links a:hover {
        opacity: 0.75;
    }

    .topbar-right {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .topbar-right img {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        border: 2px solid white;
        object-fit: cover;
    }

    .logout-btn {
        background: #ff4b4b;
        border: none;
        padding: 7px 14px;
        color: white;
        border-radius: 6px;
        cursor: pointer;
        font-size: 14px;
    }

    .logout-btn:hover { background: #e63a3a; }

    @media(max-width: 700px) {
        .nav-links { display: none; }
        .app-title { font-size: 18px; }
    }
</style>

<div class="topbar">

    <div class="topbar-left">
        <a href="/learnittoday-web/pages/dashboard.php" style="display:flex;align-items:center;gap:14px;text-decoration:none;color:white;">
            <img 
                src="<?= $logo_path ?>" 
                class="logo" 
                alt="App Logo"
                onerror="this.src='/learnittoday-web/assets/logo_default.png';"
            >
            <div class="app-title">LearnItToday</div>
        </a>

        <div class="nav-links">
            <a href="/learnittoday-web/pages/dashboard.php">Home</a>
            <a href="/learnittoday-web/pages/notes.php">Notes</a>
            <a href="/learnittoday-web/pages/collections.php">Collections</a>
            <a href="/learnittoday-web/pages/quiz_list.php">Quizzes</a>
            <a href="/learnittoday-web/pages/dictionary.php">Dictionary</a>
            <a href="/learnittoday-web/pages/reminders.php">Reminders</a>
            <a href="/learnittoday-web/pages/settings.php">Settings</a>
        </div>
    </div>

    <div class="topbar-right">
        <span><?= htmlspecialchars($username) ?><?= $is_guest ? " (Guest)" : "" ?></span>

        <img 
            src="<?= htmlspecialchars($profile_image) ?>" 
            alt="PFP"
            onerror="this.src='/learnittoday-web/assets/profile_placeholder.png';"
        >

        <form method="POST" action="/learnittoday-web/pages/logout.php">
            <button class="logout-btn">Logout</button>
        </form>
    </div>

</div>
