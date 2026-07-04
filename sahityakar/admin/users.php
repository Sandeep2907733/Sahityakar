<?php
session_start();
include("../db.php");

if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

$result = mysqli_query(
    $conn,
    "SELECT * FROM users ORDER BY created_at DESC"
);

$total = mysqli_num_rows($result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users — Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;1,9..40,300&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --gold: #c9a84c;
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
            --red: #e05555;
            --red-bg: rgba(224,85,85,0.1);
            --red-border: rgba(224,85,85,0.25);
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
            color: var(--text-muted);
            cursor: pointer;
            border-left: 2px solid transparent;
            transition: color 0.2s, background 0.2s, border-color 0.2s;
            letter-spacing: 0.02em;
        }

        .nav-item i { font-size: 16px; }
        .nav-item:hover { color: var(--gold); background: var(--gold-faint); }
        .nav-item.active {
            color: var(--gold);
            background: rgba(201,168,76,0.07);
            border-left-color: var(--gold);
        }

        .nav-sep { height: 1px; background: var(--border-subtle); margin: 0.75rem 1.5rem; }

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
            letter-spacing: 0.04em;
            transition: color 0.2s;
        }

        .logout-btn:hover { color: var(--red); }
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

        .total-badge {
            background: var(--gold-faint);
            border: 1px solid var(--gold-border);
            color: var(--gold);
            font-size: 11px;
            padding: 5px 14px;
            border-radius: 20px;
            letter-spacing: 0.06em;
        }

        /* ── TOOLBAR ── */
        .toolbar {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 1.25rem;
        }

        .search-wrap {
            position: relative;
            flex: 1;
            max-width: 340px;
        }

        .search-wrap i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 15px;
            pointer-events: none;
        }

        .search-input {
            width: 100%;
            background: var(--bg-card);
            border: 1px solid var(--border-dark);
            border-radius: 9px;
            padding: 0.55rem 1rem 0.55rem 2.25rem;
            font-size: 13px;
            color: var(--text-primary);
            font-family: 'DM Sans', sans-serif;
            outline: none;
            transition: border-color 0.2s;
        }

        .search-input::placeholder { color: var(--text-muted); }
        .search-input:focus { border-color: var(--gold-border); }

        /* ── PANEL ── */
        .panel {
            background: var(--bg-card);
            border: 1px solid var(--border-dark);
            border-radius: 14px;
            overflow: hidden;
        }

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

        /* ── TABLE ── */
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
            padding: 0.85rem 1.5rem;
            color: var(--text-secondary);
            border-bottom: 1px solid #131310;
            vertical-align: middle;
        }

        .data-table tr:last-child td { border-bottom: none; }
        .data-table tbody tr { transition: background 0.15s; }
        .data-table tbody tr:hover td {
            background: rgba(201,168,76,0.03);
            color: #c0b898;
        }

        /* ── ID CHIP ── */
        .id-chip {
            display: inline-block;
            background: var(--bg-row);
            border: 1px solid var(--border-subtle);
            color: var(--text-muted);
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 6px;
            font-family: monospace;
        }

        /* ── PROFILE PICTURE ── */
        .profile-cell { display: flex; align-items: center; gap: 10px; }

        .profile-pic {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid var(--gold-border);
            background: var(--bg-row);
            display: block;
            flex-shrink: 0;
        }

        .avatar-fallback {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--gold-faint);
            border: 1px solid var(--gold-border);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            color: var(--gold);
            font-weight: 500;
            flex-shrink: 0;
        }

        .user-info { display: flex; flex-direction: column; }
        .user-name { color: var(--text-primary); font-size: 13px; font-weight: 500; }
        .user-joined { color: var(--text-muted); font-size: 11px; letter-spacing: 0.02em; }

        /* ── DELETE BTN ── */
        .btn-delete {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11px;
            color: var(--text-muted);
            background: transparent;
            border: 1px solid var(--border-subtle);
            border-radius: 7px;
            padding: 4px 10px;
            cursor: pointer;
            transition: color 0.2s, border-color 0.2s, background 0.2s;
            letter-spacing: 0.03em;
            text-decoration: none;
        }

        .btn-delete i { font-size: 13px; }
        .btn-delete:hover {
            color: var(--red);
            border-color: var(--red-border);
            background: var(--red-bg);
        }

        /* ── EMPTY STATE ── */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text-muted);
        }

        .empty-state i { font-size: 36px; display: block; margin-bottom: 0.75rem; opacity: 0.4; }
        .empty-state p { font-size: 13px; letter-spacing: 0.04em; }

        /* ── RESPONSIVE ── */
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .main { margin-left: 0; padding: 1.5rem; max-width: 100vw; }
        }
    </style>
</head>
<body>
<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-logo">ADMIN<span> Panel</span></div>

        <div class="sidebar-section-label">Main</div>
        <a href="index.php" class="nav-item">
            <i class="ti ti-layout-dashboard" aria-hidden="true"></i> Dashboard
        </a>

        <div class="sidebar-section-label">Manage</div>
        <a href="users.php" class="nav-item active">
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
                <div class="page-title">Manage Users</div>
                <div class="page-sub"><?php echo date('l, j F Y'); ?></div>
            </div>
            <div class="total-badge"><?php echo number_format($total); ?> Users</div>
        </div>

        <!-- TOOLBAR -->
        <div class="toolbar">
            <div class="search-wrap">
                <i class="ti ti-search" aria-hidden="true"></i>
                <input
                    type="text"
                    class="search-input"
                    id="searchInput"
                    placeholder="Search by username or email…"
                    oninput="filterTable()"
                >
            </div>
        </div>

        <!-- USERS TABLE -->
        <div class="panel">
            <div class="panel-head">
                <span class="panel-title">All Users</span>
            </div>

            <?php if($total > 0): ?>
            <table class="data-table" id="usersTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Email</th>
                        <th>Joined</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                // Reset pointer since num_rows already consumed nothing, but just in case
                mysqli_data_seek($result, 0);
                while($user = mysqli_fetch_assoc($result)):
                    $pic = !empty($user['profile_picture']) ? '../uploads/profiles/' . htmlspecialchars($user['profile_picture']) : '';
                    $initials = strtoupper(substr($user['username'], 0, 2));
                    $joined = isset($user['created_at']) ? date('d M Y', strtotime($user['created_at'])) : '—';
                ?>
                <tr>
                    <td><span class="id-chip">#<?php echo $user['id']; ?></span></td>
                    <td>
                        <div class="profile-cell">
                            <?php if($pic): ?>
                                <img
                                    src="<?php echo $pic; ?>"
                                    alt="<?php echo htmlspecialchars($user['username']); ?>"
                                    class="profile-pic"
                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';"
                                >
                                <span class="avatar-fallback" style="display:none"><?php echo $initials; ?></span>
                            <?php else: ?>
                                <span class="avatar-fallback"><?php echo $initials; ?></span>
                            <?php endif; ?>
                            <div class="user-info">
                                <span class="user-name"><?php echo htmlspecialchars($user['username']); ?></span>
                                <span class="user-joined">Joined <?php echo $joined; ?></span>
                            </div>
                        </div>
                    </td>
                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                    <td><?php echo $joined; ?></td>
                    <td>
                        <a href="delete_user.php?id=<?php echo $user['id']; ?>"
                           class="btn-delete"
                           onclick="return confirm('Delete this user? This cannot be undone.')">
                            <i class="ti ti-trash" aria-hidden="true"></i> Delete
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
                <i class="ti ti-users-off" aria-hidden="true"></i>
                <p>No users found.</p>
            </div>
            <?php endif; ?>
        </div>

    </main>
</div>

<script>
function filterTable() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    const rows = document.querySelectorAll('#usersTable tbody tr');
    rows.forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}
</script>

</body>
</html>