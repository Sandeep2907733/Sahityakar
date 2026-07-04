<?php
session_start();
include("../db.php");

if(!isset($_SESSION['admin_id'])){
    header("Location:login.php");
    exit();
}

$users = mysqli_fetch_assoc(
    mysqli_query($conn,"SELECT COUNT(*) AS total FROM users")
);
$posts = mysqli_fetch_assoc(
    mysqli_query($conn,"SELECT COUNT(*) AS total FROM posts")
);
$comments = mysqli_fetch_assoc(
    mysqli_query($conn,"SELECT COUNT(*) AS total FROM comments")
);
$likes = mysqli_fetch_assoc(
    mysqli_query($conn,"SELECT COUNT(*) AS total FROM likes")
);

// Fetch recent users
$recent_users = mysqli_query($conn,"SELECT username, email, created_at FROM users ORDER BY created_at DESC LIMIT 5");

// Fetch recent posts
$recent_posts = mysqli_query($conn,"SELECT title FROM posts ORDER BY created_at DESC LIMIT 4");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;1,9..40,300&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --gold: #c9a84c;
            --gold-dim: #8a6e2a;
            --gold-faint: rgba(201,168,76,0.1);
            --gold-border: rgba(201,168,76,0.25);
            --bg-base: #0a0a0a;
            --bg-panel: #0d0d0d;
            --bg-card: #111111;
            --bg-row: #0e0e0e;
            --text-primary: #f5f0e8;
            --text-secondary: #9a9080;
            --text-muted: #5a5040;
            --border-dark: #1e1a10;
            --border-subtle: #1a1a1a;
            --green: #7ab87a;
            --green-bg: rgba(90,138,90,0.15);
            --green-border: rgba(90,138,90,0.3);
            --sidebar-width: 230px;
        }

        html, body {
            height: 100%;
            background: var(--bg-base);
            color: var(--text-primary);
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            line-height: 1.5;
        }

        a { text-decoration: none; color: inherit; }

        /* ── LAYOUT ── */
        .layout { display: flex; min-height: 100vh; }

        /* ── SIDEBAR ── */
        .sidebar {
            width: var(--sidebar-width);
            background: var(--bg-panel);
            border-right: 1px solid var(--border-dark);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; left: 0; bottom: 0;
            z-index: 100;
        }

        .sidebar-logo {
            font-family: 'Cormorant Garamond', serif;
            font-size: 20px;
            font-weight: 600;
            letter-spacing: 0.1em;
            color: var(--gold);
            padding: 1.75rem 1.5rem 1.5rem;
            border-bottom: 1px solid var(--border-dark);
        }

        .sidebar-logo span { color: var(--text-primary); }

        .sidebar-section-label {
            font-size: 9px;
            letter-spacing: 0.15em;
            text-transform: uppercase;
            color: var(--text-muted);
            padding: 1.25rem 1.5rem 0.5rem;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0.6rem 1.5rem;
            font-size: 13px;
            font-weight: 400;
            color: var(--text-muted);
            cursor: pointer;
            border-left: 2px solid transparent;
            transition: color 0.2s, background 0.2s, border-color 0.2s;
            letter-spacing: 0.02em;
        }

        .nav-item i { font-size: 16px; transition: color 0.2s; }

        .nav-item:hover {
            color: var(--gold);
            background: var(--gold-faint);
        }

        .nav-item.active {
            color: var(--gold);
            background: rgba(201,168,76,0.07);
            border-left-color: var(--gold);
        }

        .nav-sep {
            height: 1px;
            background: var(--border-subtle);
            margin: 0.75rem 1.5rem;
        }

        .sidebar-footer {
            margin-top: auto;
            padding: 1.25rem 1.5rem;
            border-top: 1px solid var(--border-dark);
        }

        .logout-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: var(--text-muted);
            cursor: pointer;
            letter-spacing: 0.04em;
            transition: color 0.2s;
        }

        .logout-btn:hover { color: #e05555; }
        .logout-btn i { font-size: 15px; }

        /* ── MAIN ── */
        .main {
            margin-left: var(--sidebar-width);
            flex: 1;
            padding: 2rem 2.5rem 3rem;
            max-width: calc(100vw - var(--sidebar-width));
        }

        /* ── TOPBAR ── */
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 2.5rem;
        }

        .page-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 30px;
            font-weight: 500;
            color: var(--text-primary);
            letter-spacing: 0.02em;
            line-height: 1;
        }

        .page-sub {
            font-size: 11px;
            color: var(--text-muted);
            letter-spacing: 0.07em;
            text-transform: uppercase;
            margin-top: 5px;
        }

        .status-badge {
            background: rgba(90,138,90,0.12);
            border: 1px solid var(--green-border);
            color: var(--green);
            font-size: 11px;
            padding: 5px 14px;
            border-radius: 20px;
            letter-spacing: 0.06em;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .status-badge::before {
            content: '';
            width: 6px; height: 6px;
            background: var(--green);
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.4; }
        }

        /* ── STAT CARDS ── */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-dark);
            border-radius: 14px;
            padding: 1.4rem 1.5rem 1.25rem;
            position: relative;
            overflow: hidden;
            transition: border-color 0.25s, transform 0.2s;
        }

        .stat-card::after {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--gold), transparent);
            opacity: 0;
            transition: opacity 0.3s;
        }

        .stat-card:hover {
            border-color: var(--gold-border);
            transform: translateY(-3px);
        }

        .stat-card:hover::after { opacity: 1; }

        .stat-icon {
            width: 38px; height: 38px;
            border-radius: 9px;
            background: var(--gold-faint);
            border: 1px solid var(--gold-border);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gold);
            font-size: 17px;
            margin-bottom: 1rem;
        }

        .stat-trend {
            position: absolute;
            top: 1.25rem; right: 1.25rem;
            font-size: 10px;
            color: var(--green);
            background: var(--green-bg);
            border: 1px solid var(--green-border);
            padding: 2px 9px;
            border-radius: 20px;
            letter-spacing: 0.04em;
        }

        .stat-number {
            font-family: 'Cormorant Garamond', serif;
            font-size: 40px;
            font-weight: 600;
            color: var(--text-primary);
            line-height: 1;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 10px;
            color: var(--text-muted);
            letter-spacing: 0.1em;
            text-transform: uppercase;
        }

        /* ── BOTTOM GRID ── */
        .bottom-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 16px;
            margin-top: 1.5rem;
        }

        /* ── TABLE PANELS ── */
        .panel {
            background: var(--bg-card);
            border: 1px solid var(--border-dark);
            border-radius: 14px;
            overflow: hidden;
            margin-bottom: 16px;
        }

        .panel:last-child { margin-bottom: 0; }

        .panel-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--border-subtle);
        }

        .panel-title {
            font-size: 12px;
            font-weight: 500;
            color: var(--gold);
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .panel-link {
            font-size: 11px;
            color: var(--text-muted);
            letter-spacing: 0.04em;
            transition: color 0.2s;
        }

        .panel-link:hover { color: var(--gold); }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .data-table th {
            text-align: left;
            padding: 0.65rem 1.5rem;
            font-size: 10px;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--text-muted);
            font-weight: 400;
            background: var(--bg-row);
            border-bottom: 1px solid var(--border-subtle);
        }

        .data-table td {
            padding: 0.8rem 1.5rem;
            color: var(--text-secondary);
            border-bottom: 1px solid #131310;
        }

        .data-table tr:last-child td { border-bottom: none; }

        .data-table tbody tr {
            transition: background 0.15s;
        }

        .data-table tbody tr:hover td {
            background: rgba(201,168,76,0.03);
            color: #c0b898;
        }

        /* ── AVATAR ── */
        .avatar {
            width: 28px; height: 28px;
            border-radius: 50%;
            background: var(--gold-faint);
            border: 1px solid var(--gold-border);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            color: var(--gold);
            font-weight: 500;
            margin-right: 8px;
            vertical-align: middle;
            flex-shrink: 0;
        }

        .user-cell {
            display: flex;
            align-items: center;
        }

        /* ── PILLS ── */
        .pill {
            display: inline-block;
            font-size: 10px;
            padding: 2px 10px;
            border-radius: 20px;
            letter-spacing: 0.04em;
        }

        .pill-active {
            background: var(--green-bg);
            border: 1px solid var(--green-border);
            color: var(--green);
        }

        .pill-pending {
            background: var(--gold-faint);
            border: 1px solid var(--gold-border);
            color: var(--gold);
        }

        .pill-inactive {
            background: rgba(90,80,60,0.15);
            border: 1px solid rgba(90,80,60,0.3);
            color: #7a6a5a;
        }

        /* ── QUICK ACTIONS ── */
        .quick-actions { padding: 1rem 1.25rem; display: flex; flex-direction: column; gap: 8px; }

        .action-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0.7rem 1rem;
            background: var(--bg-row);
            border: 1px solid var(--border-dark);
            border-radius: 9px;
            font-size: 12px;
            color: var(--text-secondary);
            cursor: pointer;
            transition: border-color 0.2s, color 0.2s, background 0.2s;
            letter-spacing: 0.02em;
            text-decoration: none;
        }

        .action-btn i { font-size: 15px; color: var(--text-muted); transition: color 0.2s; }

        .action-btn:hover {
            border-color: var(--gold-border);
            color: var(--gold);
            background: var(--gold-faint);
        }

        .action-btn:hover i { color: var(--gold); }

        /* ── RESPONSIVE ── */
        @media (max-width: 1100px) {
            .cards-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .main { margin-left: 0; padding: 1.5rem; max-width: 100vw; }
            .cards-grid { grid-template-columns: repeat(2, 1fr); }
            .bottom-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-logo">ADMIN<span> Panel</span></div>

        <div class="sidebar-section-label">Main</div>
        <a href="index.php" class="nav-item active">
            <i class="ti ti-layout-dashboard" aria-hidden="true"></i> Dashboard
        </a>

        <div class="sidebar-section-label">Manage</div>
        <a href="users.php" class="nav-item">
            <i class="ti ti-users" aria-hidden="true"></i> Users
        </a>
        <a href="posts.php" class="nav-item">
            <i class="ti ti-file-text" aria-hidden="true"></i> Posts
        </a>
        <a href="comments.php" class="nav-item">
            <i class="ti ti-message-circle" aria-hidden="true"></i> Comments
        </a>

        <div class="nav-sep"></div>

        <a href="settings.php" class="nav-item">
            <i class="ti ti-settings" aria-hidden="true"></i> Settings
        </a>

        <div class="sidebar-footer">
            <a href="logout.php" class="logout-btn">
                <i class="ti ti-logout" aria-hidden="true"></i> Sign Out
            </a>
        </div>
    </aside>

    <!-- MAIN -->
    <main class="main">

        <!-- TOPBAR -->
        <div class="topbar">
            <div>
                <div class="page-title">Overview</div>
                <div class="page-sub"><?php echo date('l, j F Y'); ?></div>
            </div>
            <div class="status-badge">System Online</div>
        </div>

        <!-- STAT CARDS -->
        <div class="cards-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="ti ti-users" aria-hidden="true"></i></div>
                <div class="stat-trend">↑ 12%</div>
                <div class="stat-number"><?php echo number_format($users['total']); ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="ti ti-file-text" aria-hidden="true"></i></div>
                <div class="stat-trend">↑ 8%</div>
                <div class="stat-number"><?php echo number_format($posts['total']); ?></div>
                <div class="stat-label">Total Posts</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="ti ti-message-circle" aria-hidden="true"></i></div>
                <div class="stat-trend">↑ 21%</div>
                <div class="stat-number"><?php echo number_format($comments['total']); ?></div>
                <div class="stat-label">Comments</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="ti ti-heart" aria-hidden="true"></i></div>
                <div class="stat-trend">↑ 5%</div>
                <div class="stat-number"><?php echo number_format($likes['total']); ?></div>
                <div class="stat-label">Total Likes</div>
            </div>
        </div>

        <!-- RECENT USERS TABLE -->
        <div class="panel">
            <div class="panel-head">
                <span class="panel-title">Recent Users</span>
                <a href="users.php" class="panel-link">View all →</a>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Email</th>
                        <th>Joined</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if($recent_users && mysqli_num_rows($recent_users) > 0): ?>
                    <?php while($u = mysqli_fetch_assoc($recent_users)): ?>
                    <tr>
                        <td>
                            <div class="user-cell">
                                <span class="avatar"><?php echo strtoupper(substr($u['username'], 0, 2)); ?></span>
                                <?php echo htmlspecialchars($u['username']); ?>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td><?php echo date('d M Y', strtotime($u['created_at'])); ?></td>
                        <td>
                            <?php
                                $s = isset($u['status']) ? $u['status'] : 'active';
                                $cls = ($s === 'active') ? 'pill-active' : (($s === 'pending') ? 'pill-pending' : 'pill-inactive');
                                echo '<span class="pill ' . $cls . '">' . ucfirst(htmlspecialchars($s)) . '</span>';
                            ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="text-align:center; padding: 2rem; color: var(--text-muted);">No users found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- BOTTOM GRID -->
        <div class="bottom-grid">

            <!-- RECENT POSTS -->
            <div class="panel">
                <div class="panel-head">
                    <span class="panel-title">Recent Posts</span>
                    <a href="posts.php" class="panel-link">View all →</a>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Likes</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if($recent_posts && mysqli_num_rows($recent_posts) > 0): ?>
                        <?php while($p = mysqli_fetch_assoc($recent_posts)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($p['title']); ?></td>
                            <td><?php echo isset($p['likes_count']) ? number_format($p['likes_count']) : '—'; ?></td>
                            <td>
                                <?php
                                    $s = isset($p['status']) ? $p['status'] : 'published';
                                    $cls = ($s === 'published' || $s === 'live') ? 'pill-active' : 'pill-pending';
                                    echo '<span class="pill ' . $cls . '">' . ucfirst(htmlspecialchars($s)) . '</span>';
                                ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="3" style="text-align:center; padding: 1.5rem; color: var(--text-muted);">No posts yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- QUICK ACTIONS -->
            <div class="panel">
                <div class="panel-head">
                    <span class="panel-title">Quick Actions</span>
                </div>
                <div class="quick-actions">
                    <a href="users.php?action=add" class="action-btn">
                        <i class="ti ti-user-plus" aria-hidden="true"></i> Add New User
                    </a>
                    <a href="posts.php?action=create" class="action-btn">
                        <i class="ti ti-file-plus" aria-hidden="true"></i> Create Post
                    </a>
                    <a href="comments.php?filter=flagged" class="action-btn">
                        <i class="ti ti-message-report" aria-hidden="true"></i> Moderate Comments
                    </a>
                    <a href="export.php" class="action-btn">
                        <i class="ti ti-download" aria-hidden="true"></i> Export Data
                    </a>
                    <a href="security.php" class="action-btn">
                        <i class="ti ti-shield-check" aria-hidden="true"></i> Security Audit
                    </a>
                </div>
            </div>

        </div>
    </main>

</div>
</body>
</html>