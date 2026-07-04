<?php
session_start();
include("../db.php");

if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

$success = '';
$error   = '';

// Fetch current admin data
$admin_id = $_SESSION['admin_id'];
$admin = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT * FROM admin WHERE id = $admin_id")
);

// Handle form submissions
if($_SERVER['REQUEST_METHOD'] === 'POST'){

    // ── Update profile
    if(isset($_POST['update_profile'])){
        $username = mysqli_real_escape_string($conn, trim($_POST['username']));
        $email    = mysqli_real_escape_string($conn, trim($_POST['email']));

        if(empty($username) || empty($email)){
            $error = 'Username and email cannot be empty.';
        } else {
            mysqli_query($conn, "UPDATE admin SET username='$username', email='$email' WHERE id=$admin_id");
            $success = 'Profile updated successfully.';
            $admin['username'] = $username;
            $admin['email']    = $email;
        }
    }

    // ── Change password
    if(isset($_POST['change_password'])){
        $current  = $_POST['current_password'];
        $new      = $_POST['new_password'];
        $confirm  = $_POST['confirm_password'];

        if(empty($current) || empty($new) || empty($confirm)){
            $error = 'All password fields are required.';
        } elseif($new !== $confirm){
            $error = 'New passwords do not match.';
        } elseif(strlen($new) < 6){
            $error = 'New password must be at least 6 characters.';
        } else {
            // Support both plain-text and hashed passwords
            $valid = password_verify($current, $admin['password'])
                  || ($current === $admin['password']);

            if(!$valid){
                $error = 'Current password is incorrect.';
            } else {
                $hashed = password_hash($new, PASSWORD_DEFAULT);
                mysqli_query($conn, "UPDATE admin SET password='$hashed' WHERE id=$admin_id");
                $success = 'Password changed successfully.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings — Admin</title>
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

        /* ── ALERTS ── */
        .alert {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0.75rem 1.25rem;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 1.5rem;
            letter-spacing: 0.02em;
        }

        .alert i { font-size: 16px; flex-shrink: 0; }

        .alert-success {
            background: var(--green-bg);
            border: 1px solid var(--green-border);
            color: var(--green);
        }

        .alert-error {
            background: var(--red-bg);
            border: 1px solid var(--red-border);
            color: var(--red);
        }

        /* ── SETTINGS GRID ── */
        .settings-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        /* ── PANEL ── */
        .panel {
            background: var(--bg-card);
            border: 1px solid var(--border-dark);
            border-radius: 14px;
            overflow: hidden;
        }

        .panel-head {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 1.1rem 1.5rem;
            border-bottom: 1px solid var(--border-subtle);
        }

        .panel-head-icon {
            width: 32px; height: 32px;
            border-radius: 8px;
            background: var(--gold-faint);
            border: 1px solid var(--gold-border);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gold);
            font-size: 15px;
            flex-shrink: 0;
        }

        .panel-title {
            font-size: 13px;
            font-weight: 500;
            color: var(--text-primary);
            letter-spacing: 0.03em;
        }

        .panel-subtitle {
            font-size: 11px;
            color: var(--text-muted);
            letter-spacing: 0.02em;
            margin-top: 1px;
        }

        .panel-body { padding: 1.5rem; }

        /* ── FORM ── */
        .form-group { margin-bottom: 1.25rem; }
        .form-group:last-of-type { margin-bottom: 0; }

        .form-label {
            display: block;
            font-size: 11px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--text-muted);
            margin-bottom: 6px;
        }

        .form-input {
            width: 100%;
            background: var(--bg-row);
            border: 1px solid var(--border-dark);
            border-radius: 9px;
            padding: 0.6rem 0.9rem;
            font-size: 13px;
            color: var(--text-primary);
            font-family: 'DM Sans', sans-serif;
            outline: none;
            transition: border-color 0.2s;
        }

        .form-input::placeholder { color: var(--text-muted); }
        .form-input:focus { border-color: var(--gold-border); }

        .form-input[readonly] {
            color: var(--text-muted);
            cursor: default;
        }

        .input-wrap { position: relative; }

        .input-wrap .toggle-pw {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            cursor: pointer;
            font-size: 16px;
            transition: color 0.2s;
            background: none;
            border: none;
            padding: 0;
        }

        .toggle-pw:hover { color: var(--gold); }

        .form-hint {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 5px;
            letter-spacing: 0.02em;
        }

        /* ── SUBMIT BTN ── */
        .btn-submit {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-top: 1.5rem;
            padding: 0.6rem 1.4rem;
            background: var(--gold-faint);
            border: 1px solid var(--gold-border);
            border-radius: 9px;
            color: var(--gold);
            font-size: 13px;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            letter-spacing: 0.04em;
            transition: background 0.2s, border-color 0.2s;
        }

        .btn-submit i { font-size: 15px; }

        .btn-submit:hover {
            background: rgba(201,168,76,0.18);
            border-color: rgba(201,168,76,0.45);
        }

        /* ── ADMIN AVATAR BLOCK ── */
        .admin-profile {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-subtle);
        }

        .admin-avatar {
            width: 54px; height: 54px;
            border-radius: 50%;
            background: var(--gold-faint);
            border: 1px solid var(--gold-border);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Cormorant Garamond', serif;
            font-size: 22px;
            font-weight: 600;
            color: var(--gold);
            flex-shrink: 0;
        }

        .admin-name {
            font-size: 15px;
            font-weight: 500;
            color: var(--text-primary);
        }

        .admin-role {
            font-size: 11px;
            color: var(--text-muted);
            letter-spacing: 0.05em;
            text-transform: uppercase;
            margin-top: 2px;
        }

        /* ── DANGER ZONE ── */
        .danger-zone {
            margin-top: 20px;
            background: var(--bg-card);
            border: 1px solid var(--red-border);
            border-radius: 14px;
            overflow: hidden;
        }

        .danger-head {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 1.1rem 1.5rem;
            border-bottom: 1px solid rgba(224,85,85,0.15);
        }

        .danger-head-icon {
            width: 32px; height: 32px;
            border-radius: 8px;
            background: var(--red-bg);
            border: 1px solid var(--red-border);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--red);
            font-size: 15px;
        }

        .danger-title {
            font-size: 13px;
            font-weight: 500;
            color: var(--red);
            letter-spacing: 0.03em;
        }

        .danger-body {
            padding: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }

        .danger-desc {
            font-size: 13px;
            color: var(--text-muted);
            max-width: 480px;
            line-height: 1.6;
        }

        .btn-danger {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 0.6rem 1.4rem;
            background: var(--red-bg);
            border: 1px solid var(--red-border);
            border-radius: 9px;
            color: var(--red);
            font-size: 13px;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            letter-spacing: 0.04em;
            white-space: nowrap;
            transition: background 0.2s;
            text-decoration: none;
        }

        .btn-danger:hover { background: rgba(224,85,85,0.18); }
        .btn-danger i { font-size: 15px; }

        /* ── RESPONSIVE ── */
        @media (max-width: 900px) {
            .settings-grid { grid-template-columns: 1fr; }
            .danger-body { flex-direction: column; align-items: flex-start; }
        }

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

        <a href="settings.php" class="nav-item active">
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
                <div class="page-title">Settings</div>
                <div class="page-sub"><?php echo date('l, j F Y'); ?></div>
            </div>
        </div>

        <!-- ALERTS -->
        <?php if($success): ?>
        <div class="alert alert-success">
            <i class="ti ti-circle-check" aria-hidden="true"></i>
            <?php echo htmlspecialchars($success); ?>
        </div>
        <?php endif; ?>

        <?php if($error): ?>
        <div class="alert alert-error">
            <i class="ti ti-alert-circle" aria-hidden="true"></i>
            <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <!-- SETTINGS GRID -->
        <div class="settings-grid">

            <!-- PROFILE PANEL -->
            <div class="panel">
                <div class="admin-profile">
                    <div class="admin-avatar">
                        <?php echo strtoupper(substr($admin['username'] ?? 'A', 0, 1)); ?>
                    </div>
                    <div>
                        <div class="admin-name"><?php echo htmlspecialchars($admin['username'] ?? 'Admin'); ?></div>
                        <div class="admin-role">Administrator</div>
                    </div>
                </div>
                <div class="panel-head">
                    <div class="panel-head-icon"><i class="ti ti-user" aria-hidden="true"></i></div>
                    <div>
                        <div class="panel-title">Profile Information</div>
                        <div class="panel-subtitle">Update your username and email</div>
                    </div>
                </div>
                <div class="panel-body">
                    <form method="POST">
                        <div class="form-group">
                            <label class="form-label" for="username">Username</label>
                            <input
                                type="text"
                                id="username"
                                name="username"
                                class="form-input"
                                value="<?php echo htmlspecialchars($admin['username'] ?? ''); ?>"
                                required
                            >
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="email">Email Address</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-input"
                                value="<?php echo htmlspecialchars($admin['email'] ?? ''); ?>"
                                required
                            >
                        </div>
                        <div class="form-group">
                            <label class="form-label">Admin ID</label>
                            <input type="text" class="form-input" value="#<?php echo $admin_id; ?>" readonly>
                        </div>
                        <button type="submit" name="update_profile" class="btn-submit">
                            <i class="ti ti-device-floppy" aria-hidden="true"></i> Save Changes
                        </button>
                    </form>
                </div>
            </div>

            <!-- PASSWORD PANEL -->
            <div class="panel">
                <div class="panel-head">
                    <div class="panel-head-icon"><i class="ti ti-lock" aria-hidden="true"></i></div>
                    <div>
                        <div class="panel-title">Change Password</div>
                        <div class="panel-subtitle">Keep your account secure</div>
                    </div>
                </div>
                <div class="panel-body">
                    <form method="POST">
                        <div class="form-group">
                            <label class="form-label" for="current_password">Current Password</label>
                            <div class="input-wrap">
                                <input
                                    type="password"
                                    id="current_password"
                                    name="current_password"
                                    class="form-input"
                                    placeholder="Enter current password"
                                    style="padding-right: 2.5rem;"
                                >
                                <button type="button" class="toggle-pw" onclick="togglePw('current_password', this)" aria-label="Show password">
                                    <i class="ti ti-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="new_password">New Password</label>
                            <div class="input-wrap">
                                <input
                                    type="password"
                                    id="new_password"
                                    name="new_password"
                                    class="form-input"
                                    placeholder="At least 6 characters"
                                    style="padding-right: 2.5rem;"
                                >
                                <button type="button" class="toggle-pw" onclick="togglePw('new_password', this)" aria-label="Show password">
                                    <i class="ti ti-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="confirm_password">Confirm New Password</label>
                            <div class="input-wrap">
                                <input
                                    type="password"
                                    id="confirm_password"
                                    name="confirm_password"
                                    class="form-input"
                                    placeholder="Repeat new password"
                                    style="padding-right: 2.5rem;"
                                >
                                <button type="button" class="toggle-pw" onclick="togglePw('confirm_password', this)" aria-label="Show password">
                                    <i class="ti ti-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="form-hint" id="pw-match-hint"></div>
                        </div>
                        <button type="submit" name="change_password" class="btn-submit">
                            <i class="ti ti-lock-check" aria-hidden="true"></i> Update Password
                        </button>
                    </form>
                </div>
            </div>

        </div>

        <!-- DANGER ZONE -->
        <div class="danger-zone">
            <div class="danger-head">
                <div class="danger-head-icon"><i class="ti ti-alert-triangle" aria-hidden="true"></i></div>
                <div class="danger-title">Danger Zone</div>
            </div>
            <div class="danger-body">
                <div class="danger-desc">
                    Logging out will end your current admin session immediately. You will need to sign in again to access the panel.
                </div>
                <a href="logout.php" class="btn-danger"
                   onclick="return confirm('Sign out of the admin panel?')">
                    <i class="ti ti-logout" aria-hidden="true"></i> Sign Out Now
                </a>
            </div>
        </div>

    </main>
</div>

<script>
function togglePw(fieldId, btn) {
    const input = document.getElementById(fieldId);
    const icon  = btn.querySelector('i');
    if(input.type === 'password'){
        input.type = 'text';
        icon.className = 'ti ti-eye-off';
    } else {
        input.type = 'password';
        icon.className = 'ti ti-eye';
    }
}

// Live password match hint
const newPw  = document.getElementById('new_password');
const conPw  = document.getElementById('confirm_password');
const hint   = document.getElementById('pw-match-hint');

function checkMatch(){
    if(!conPw.value) { hint.textContent = ''; return; }
    if(newPw.value === conPw.value){
        hint.textContent = '✓ Passwords match';
        hint.style.color = '#7ab87a';
    } else {
        hint.textContent = '✗ Passwords do not match';
        hint.style.color = '#e05555';
    }
}

newPw.addEventListener('input', checkMatch);
conPw.addEventListener('input', checkMatch);
</script>

</body>
</html>