<?php
session_start();
require_once __DIR__ . "/../includes/db.php"; // expects $pdo

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];
$username = $_SESSION["username"] ?? 'User';
$is_guest = isset($_SESSION["is_guest"]) && $_SESSION["is_guest"] === true;

// Ensure learning_minutes column exists (non-fatal)
try {
    $check = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'learning_minutes'")->fetch();
    if (!$check) {
        $pdo->exec("ALTER TABLE users ADD COLUMN learning_minutes INT DEFAULT 0");
    }
} catch (Exception $e) {
    // ignore
}

// Guest limits
$limits = [
    'notes' => 3,
    'collections' => 2,
    'quizzes' => 2,
];

// Fetch counts
$getCountsStmt = $pdo->prepare("
    SELECT
        (SELECT COUNT(*) FROM notes WHERE user_id = :uid) AS notes_count,
        (SELECT COUNT(*) FROM collections WHERE user_id = :uid) AS collections_count,
        (SELECT COUNT(*) FROM quizzes WHERE user_id = :uid) AS quizzes_count,
        (SELECT learning_minutes FROM users WHERE id = :uid LIMIT 1) AS learning_minutes,
        (SELECT profile_image FROM users WHERE id = :uid LIMIT 1) AS profile_image
");
$getCountsStmt->execute([':uid' => $user_id]);
$counts = $getCountsStmt->fetch(PDO::FETCH_ASSOC);

$notes_count = (int)($counts['notes_count'] ?? 0);
$collections_count = (int)($counts['collections_count'] ?? 0);
$quizzes_count = (int)($counts['quizzes_count'] ?? 0);
$learning_minutes = (int)($counts['learning_minutes'] ?? 0);
$profile_image = $counts['profile_image'] ?? null;

// 🔥 FIXED ABSOLUTE PATHS
$profileImageUrl = $profile_image
    ? "/learnittoday-web/uploads/" . basename($profile_image)
    : "/learnittoday-web/assets/profile_placeholder.png";

$appLogo = "/learnittoday-web/assets/logo.png";

// Recent items
$recentNote = $pdo->prepare("SELECT id, title, created_at FROM notes WHERE user_id = :uid ORDER BY created_at DESC LIMIT 1");
$recentNote->execute([':uid' => $user_id]);
$recentNote = $recentNote->fetch(PDO::FETCH_ASSOC);

$recentCollection = $pdo->prepare("SELECT id, title, created_at FROM collections WHERE user_id = :uid ORDER BY created_at DESC LIMIT 1");
$recentCollection->execute([':uid' => $user_id]);
$recentCollection = $recentCollection->fetch(PDO::FETCH_ASSOC);

$recentQuiz = $pdo->prepare("SELECT id, title, created_at FROM quizzes WHERE user_id = :uid ORDER BY created_at DESC LIMIT 1");
$recentQuiz->execute([':uid' => $user_id]);
$recentQuiz = $recentQuiz->fetch(PDO::FETCH_ASSOC);

// helper
function format_learning_minutes($mins) {
    $h = floor($mins / 60);
    $m = $mins % 60;
    return sprintf("%02d:%02d", $h, $m);
}

function allowed_or_disabled($is_guest, $current, $limit) {
    if (!$is_guest) return ['disabled' => false, 'label' => ''];
    if ($current < $limit) return ['disabled' => false, 'label' => " ({$current}/{$limit})"];
    return ['disabled' => true, 'label' => " ({$current}/{$limit})"];
}

$notesInfo = allowed_or_disabled($is_guest, $notes_count, $limits['notes']);
$collectionsInfo = allowed_or_disabled($is_guest, $collections_count, $limits['collections']);
$quizzesInfo = allowed_or_disabled($is_guest, $quizzes_count, $limits['quizzes']);

?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<title>Dashboard — LearnItToday</title>
<meta name="viewport" content="width=device-width,initial-scale=1" />
<style>
    :root{
        --accent:#007bff;
        --muted:#6c757d;
        --card:#ffffff;
        --bg:#f4f6f8;
        --glass: rgba(255,255,255,0.9);
    }
    body{ margin:0; font-family: Inter, Arial, sans-serif; background:var(--bg); color:#222; }

    /* page container */
    .container { max-width:1200px; margin:22px auto; padding:0 18px; }

    /* top hero */
    .hero {
        display:flex;
        gap:18px;
        align-items:center;
        justify-content:space-between;
        margin-bottom:18px;
    }

    .brand {
        display:flex;
        gap:14px;
        align-items:center;
    }

    .brand img.logo {
        width:56px; height:56px; border-radius:10px; object-fit:cover; box-shadow:0 6px 22px rgba(0,0,0,0.06);
    }

    .brand h1 { margin:0; font-size:20px; }
    .brand p { margin:0; font-size:13px; color:var(--muted); }

    .hero-right {
        display:flex;
        gap:12px;
        align-items:center;
    }

    .learning {
        background:linear-gradient(180deg, rgba(255,255,255,0.7), rgba(255,255,255,0.85));
        padding:10px 14px; border-radius:10px; box-shadow:0 4px 18px rgba(0,0,0,0.04);
        display:flex; gap:12px; align-items:center;
    }
    .learning .time { font-weight:700; font-size:18px; color:var(--accent); }
    .learning .muted { font-size:12px; color:var(--muted); }

    .profile-mini { display:flex; gap:10px; align-items:center; }
    .profile-mini img { width:44px; height:44px; border-radius:10px; object-fit:cover; border:2px solid #fff; box-shadow:0 4px 12px rgba(0,0,0,0.06); }
    .profile-mini .name { font-weight:700; font-size:14px; }

    /* stats row */
    .stats { display:grid; grid-template-columns:repeat(3, 1fr); gap:14px; margin-bottom:14px; }
    .card { background:var(--card); padding:14px; border-radius:12px; box-shadow:0 6px 18px rgba(20,20,40,0.04); }
    .stat-item { display:flex; gap:12px; align-items:center; }
    .stat-icon { width:48px; height:48px; border-radius:10px; display:flex; align-items:center; justify-content:center; background:linear-gradient(135deg, rgba(255,255,255,0.9), rgba(245,248,255,1)); box-shadow:inset 0 -1px 0 rgba(0,0,0,0.02); }
    .stat-number { font-size:20px; font-weight:800; color:var(--accent); }
    .stat-label { color:var(--muted); font-size:13px; }

    /* quick actions */
    .actions { display:flex; gap:10px; margin-top:10px; flex-wrap:wrap; }
    .btn { background:var(--accent); color:#fff; padding:9px 12px; border-radius:10px; border:none; cursor:pointer; text-decoration:none; display:inline-flex; gap:8px; align-items:center; }
    .btn.ghost { background:#f7f9ff; color:var(--accent); border:1px solid rgba(0,123,255,0.08); }
    .btn.disabled { background:#eee; color:#999; pointer-events:none; cursor:not-allowed; }

    /* grid layout */
    .grid {
        display:grid;
        grid-template-columns: 1fr 320px;
        gap:16px;
    }

    .recent-list .item { padding:12px; border-radius:10px; background:#fbfcff; margin-bottom:10px; display:flex; justify-content:space-between; align-items:center; }
    .muted { color:var(--muted); font-size:13px; }

    @media (max-width: 900px){
        .grid { grid-template-columns: 1fr; }
        .stats { grid-template-columns: 1fr; }
        .hero { flex-direction:column; align-items:flex-start; gap:12px; }
    }
</style>
</head>
<body>

<?php include __DIR__ . "/../includes/header.php"; ?>

<div class="container">

    <!-- HERO -->
    <div class="hero">
        <div class="brand" role="banner">
            <img src="<?= htmlspecialchars($appLogo) ?>" alt="App logo" class="logo" onerror="this.style.display='none'">
            <div>
                <h1>LearnItToday</h1>
                <p class="muted">Study smarter — organized notes, quizzes, and review</p>
            </div>
        </div>

        <div class="hero-right">
            <div class="learning" title="Total active learning time">
                <div style="font-size:12px; color:var(--muted)">Learning time</div>
                <div class="time"><?= htmlspecialchars(format_learning_minutes($learning_minutes)) ?></div>
            </div>

            <div class="profile-mini" title="<?= htmlspecialchars($username) ?>">
                <div style="text-align:right;">
                    <div class="name"><?= htmlspecialchars($username) ?><?= $is_guest ? ' (Guest)' : '' ?></div>
                    <div class="muted" style="font-size:12px;">Member</div>
                </div>
                <img src="<?= htmlspecialchars($profileImageUrl) ?>" alt="profile">
            </div>
        </div>
    </div>

    <!-- STATS -->
    <div class="stats">
        <div class="card stat-item">
            <div class="stat-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M7 7h10M7 11h6" stroke="#007bff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><rect x="3" y="3" width="18" height="18" rx="3" stroke="#e6eefc" stroke-width="1.2" fill="#fff"/></svg>
            </div>
            <div>
                <div class="stat-number"><?= $notes_count ?></div>
                <div class="stat-label">Notes<?= $is_guest ? " ({$notes_count}/{$limits['notes']})" : "" ?></div>
                <div class="actions" style="margin-top:8px;">
                    <a href="add_note.php" class="btn <?= $notesInfo['disabled'] ? 'disabled' : '' ?>">+ New Note<?= $notesInfo['label'] ?></a>
                    <a href="notes.php" class="btn ghost">Open</a>
                </div>
            </div>
        </div>

        <div class="card stat-item">
            <div class="stat-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M4 6h16M4 12h8" stroke="#007bff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <div>
                <div class="stat-number"><?= $collections_count ?></div>
                <div class="stat-label">Collections<?= $is_guest ? " ({$collections_count}/{$limits['collections']})" : "" ?></div>
                <div class="actions" style="margin-top:8px;">
                    <a href="collections.php" class="btn <?= $collectionsInfo['disabled'] ? 'disabled' : '' ?>">Collections<?= $collectionsInfo['label'] ?></a>
                    <a href="collections.php" class="btn ghost">Manage</a>
                </div>
            </div>
        </div>

        <div class="card stat-item">
            <div class="stat-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M12 2v6M7 9h10M7 13h4" stroke="#007bff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <div>
                <div class="stat-number"><?= $quizzes_count ?></div>
                <div class="stat-label">Quizzes<?= $is_guest ? " ({$quizzes_count}/{$limits['quizzes']})" : "" ?></div>
                <div class="actions" style="margin-top:8px;">
                    <a href="quiz_create.php" class="btn <?= $quizzesInfo['disabled'] ? 'disabled' : '' ?>">+ New Quiz<?= $quizzesInfo['label'] ?></a>
                    <a href="quiz_list.php" class="btn ghost">List</a>
                </div>
            </div>
        </div>
    </div>

    <!-- GRID -->
    <div class="grid">
        <div>
            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <div>
                        <h3 style="margin:0;">Recent activity</h3>
                        <div class="muted">Latest notes, collections, and quizzes</div>
                    </div>
                    <div>
                        <a href="notes.php" class="btn ghost">View all</a>
                    </div>
                </div>

                <div style="margin-top:12px;">
                    <div style="display:flex; gap:12px; flex-wrap:wrap;">
                        <div style="min-width:200px; flex:1;">
                            <div style="font-weight:700;">Latest Note</div>
                            <?php if ($recentNote): ?>
                                <div class="recent-list">
                                    <div class="item">
                                        <div>
                                            <div style="font-weight:700;"><?= htmlspecialchars($recentNote['title'] ?: 'Untitled') ?></div>
                                            <div class="muted"><?= htmlspecialchars($recentNote['created_at']) ?></div>
                                        </div>
                                        <div>
                                            <a class="btn ghost" href="notes_view.php?id=<?= (int)$recentNote['id'] ?>">Open</a>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="muted">No notes yet</div>
                            <?php endif; ?>
                        </div>

                        <div style="min-width:200px; flex:1;">
                            <div style="font-weight:700;">Latest Collection</div>
                            <?php if ($recentCollection): ?>
                                <div class="recent-list">
                                    <div class="item">
                                        <div>
                                            <div style="font-weight:700;"><?= htmlspecialchars($recentCollection['title'] ?: 'Untitled') ?></div>
                                            <div class="muted"><?= htmlspecialchars($recentCollection['created_at']) ?></div>
                                        </div>
                                        <div>
                                            <a class="btn ghost" href="collections_view.php?id=<?= (int)$recentCollection['id'] ?>">Open</a>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="muted">No collections yet</div>
                            <?php endif; ?>
                        </div>

                        <div style="min-width:200px; flex:1;">
                            <div style="font-weight:700;">Latest Quiz</div>
                            <?php if ($recentQuiz): ?>
                                <div class="recent-list">
                                    <div class="item">
                                        <div>
                                            <div style="font-weight:700;"><?= htmlspecialchars($recentQuiz['title'] ?: 'Untitled') ?></div>
                                            <div class="muted"><?= htmlspecialchars($recentQuiz['created_at']) ?></div>
                                        </div>
                                        <div>
                                            <a class="btn ghost" href="quiz_list.php?highlight=<?= (int)$recentQuiz['id'] ?>">Open</a>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="muted">No quizzes yet</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- QUICK LINKS -->
            <div class="card" style="margin-top:12px;">
                <h3 style="margin:0 0 8px 0;">Quick Links</h3>
                <div class="actions" style="margin-top:8px;">
                    <a href="notes.php" class="btn ghost">All Notes</a>
                    <a href="collections.php" class="btn ghost">Collections</a>
                    <a href="quiz_list.php" class="btn ghost">Quizzes</a>
                    <a href="dictionary.php" class="btn ghost">Dictionary</a>
                    <a href="reminders.php" class="btn ghost">Reminders</a>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN -->
        <div>
            <div class="card">
                <h4 style="margin:0 0 8px 0;">Profile</h4>
                <div style="display:flex; gap:12px; align-items:center;">
                    <img src="<?= htmlspecialchars($profileImageUrl) ?>" alt="profile" style="width:72px;height:72px;border-radius:10px;object-fit:cover;border:1px solid #eee;">
                    <div>
                        <div style="font-weight:700;"><?= htmlspecialchars($username) ?> <?= $is_guest ? '<span style="color:#b36b00;font-size:12px">(Guest)</span>' : '' ?></div>
                        <div class="muted">Member since:
                            <?php
                                $stmt = $pdo->prepare("SELECT created_at FROM users WHERE id = :id LIMIT 1");
                                $stmt->execute([':id' => $user_id]);
                                echo htmlspecialchars($stmt->fetchColumn() ?: '-');
                            ?>
                        </div>
                        <div style="margin-top:8px;">
                            <a class="btn" href="profile.php">View Profile</a>
                            <a class="btn ghost" href="settings.php">Settings</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card" style="margin-top:12px;">
                <h4 style="margin:0 0 8px 0;">Guest Usage</h4>
                <?php if ($is_guest): ?>
                    <div class="muted">You are on a guest account. Limits:</div>
                    <ul class="muted" style="margin:8px 0 0 18px;">
                        <li>Notes: <?= $notes_count ?>/<?= $limits['notes'] ?></li>
                        <li>Collections: <?= $collections_count ?>/<?= $limits['collections'] ?></li>
                        <li>Quizzes: <?= $quizzes_count ?>/<?= $limits['quizzes'] ?></li>
                    </ul>
                    <div style="margin-top:8px;" class="muted">Register to remove limits and sync data.</div>
                <?php else: ?>
                    <div class="muted">You have full access.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

</body>
</html>
