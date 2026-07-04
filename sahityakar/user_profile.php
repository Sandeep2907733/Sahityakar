<?php
session_start();
include("db.php");

$loggedIn = isset($_SESSION['user_id']);

// Get the profile being viewed
$profile_id = intval($_GET['id'] ?? 0);
if($profile_id <= 0){
    header("Location: index.php");
    exit();
}

// If viewing own profile, redirect to profile.php
if($loggedIn && intval($_SESSION['user_id']) === $profile_id){
    header("Location: profile.php");
    exit();
}

$uq = mysqli_query($conn, "SELECT * FROM users WHERE id='$profile_id'");
$profileUser = mysqli_fetch_assoc($uq);
if(!$profileUser){
    header("Location: index.php");
    exit();
}

// Stats
$post_query   = mysqli_query($conn, "SELECT * FROM posts WHERE user_id='$profile_id' ORDER BY created_at DESC");
$total_posts  = mysqli_num_rows($post_query);

$fwr_q = mysqli_query($conn, "SELECT COUNT(*) AS total FROM followers WHERE following_id='$profile_id'");
$followers_count = mysqli_fetch_assoc($fwr_q)['total'];

$fwg_q = mysqli_query($conn, "SELECT COUNT(*) AS total FROM followers WHERE follower_id='$profile_id'");
$following_count = mysqli_fetch_assoc($fwg_q)['total'];

// Is the logged-in user following this profile?
$isFollowing = false;
if($loggedIn){
    $chk = mysqli_query($conn,
        "SELECT id FROM followers WHERE follower_id='" . intval($_SESSION['user_id']) . "' AND following_id='$profile_id'"
    );
    $isFollowing = mysqli_num_rows($chk) > 0;
}

// Logged-in user info for nav avatar
$currentUser = null;
if($loggedIn){
    $cu = mysqli_query($conn,
        "SELECT username, profile_picture FROM users WHERE id='" . intval($_SESSION['user_id']) . "'"
    );
    $currentUser = mysqli_fetch_assoc($cu);
}

$initial = strtoupper(mb_substr($profileUser['username'], 0, 2));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($profileUser['username']); ?> — Sahityakar</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --bg:        #0a0a0a;
            --surface:   #111111;
            --surface2:  #1a1a1a;
            --border:    #222222;
            --accent:    #c9a96e;
            --accent2:   #e8c98a;
            --text:      #e8e4dc;
            --text-muted:#7a7570;
            --text-dim:  #4a4540;
            --danger:    #e05a5a;
            --radius:    12px;
            --nav-h:     60px;
        }
        html { scroll-behavior: smooth; }
        body { background: var(--bg); color: var(--text); font-family: 'DM Sans', sans-serif; font-weight: 300; min-height: 100vh; }

        /* NAV */
        .nav {
            position: fixed; top: 0; left: 0; right: 0; z-index: 100;
            height: var(--nav-h);
            background: rgba(10,10,10,.92);
            backdrop-filter: blur(16px);
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 24px;
        }
        .nav-brand {
            display: flex; align-items: center; gap: 8px;
            text-decoration: none;
            font-family: 'Cormorant Garamond', serif;
            font-size: 22px; color: var(--text); letter-spacing: .04em;
        }
        .nav-brand-dot { width: 7px; height: 7px; background: var(--accent); border-radius: 50%; display: inline-block; }
        .nav-icons { display: flex; align-items: center; gap: 6px; }
        .nav-icon-btn {
            width: 38px; height: 38px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            text-decoration: none; color: var(--text-muted);
            transition: background .2s, color .2s; font-size: 18px;
        }
        .nav-icon-btn:hover { background: var(--surface2); color: var(--text); }
        .nav-create-btn {
            display: flex; align-items: center; gap: 6px;
            padding: 7px 16px; background: var(--accent); color: #0a0a0a;
            border-radius: 20px; text-decoration: none;
            font-size: 13px; font-weight: 600; letter-spacing: .02em;
            transition: background .2s, transform .15s;
        }
        .nav-create-btn:hover { background: var(--accent2); transform: translateY(-1px); }
        .nav-avatar {
            width: 32px; height: 32px; background: var(--surface2);
            border: 1.5px solid var(--border); border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; text-decoration: none; color: var(--text-muted);
            transition: border-color .2s;
        }
        .nav-avatar:hover { border-color: var(--accent); }

        /* PROFILE HERO */
        .profile-hero {
            margin-top: var(--nav-h);
            padding: 48px 24px 36px;
            border-bottom: 1px solid var(--border);
            background: linear-gradient(180deg, #111 0%, var(--bg) 100%);
        }
        .profile-hero-inner {
            max-width: 720px; margin: 0 auto;
            display: flex; align-items: flex-start; gap: 28px;
            flex-wrap: wrap;
        }
        .profile-avatar-wrap { flex-shrink: 0; }
        .profile-avatar {
            width: 88px; height: 88px; border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--border);
        }
        .profile-avatar-initials {
            width: 88px; height: 88px; border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), #8b6b3d);
            display: flex; align-items: center; justify-content: center;
            font-family: 'Cormorant Garamond', serif;
            font-size: 28px; font-weight: 600; color: #0a0a0a;
        }
        .profile-info { flex: 1; min-width: 0; }
        .profile-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 32px; font-weight: 600; color: var(--text);
            line-height: 1.2; margin-bottom: 4px;
        }
        .profile-email { font-size: 13px; color: var(--text-muted); margin-bottom: 10px; }
        .profile-bio {
            font-size: 14px; color: var(--text-muted);
            line-height: 1.7; margin-bottom: 16px;
            max-width: 480px;
        }
        .profile-stats { display: flex; align-items: center; gap: 0; flex-wrap: wrap; }
        .profile-stat { text-align: center; padding: 0 20px 0 0; }
        .profile-stat:first-child { padding-left: 0; }
        .profile-stat-number {
            display: block;
            font-family: 'Cormorant Garamond', serif;
            font-size: 24px; font-weight: 600; color: var(--accent);
            line-height: 1.1;
        }
        .profile-stat-label { font-size: 11px; color: var(--text-muted); text-transform: uppercase; letter-spacing: .08em; }
        .profile-stat-divider { width: 1px; height: 32px; background: var(--border); margin-right: 20px; }

        /* FOLLOW BUTTON on profile hero */
        .hero-follow-btn {
            display: inline-flex; align-items: center; gap: 6px;
            margin-top: 16px;
            padding: 9px 22px;
            border-radius: 22px;
            border: 1px solid var(--accent);
            background: transparent;
            color: var(--accent);
            font-family: 'DM Sans', sans-serif;
            font-size: 13px; font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: background .2s, color .2s, border-color .2s, transform .15s;
        }
        .hero-follow-btn:hover:not(.is-following) {
            background: var(--accent); color: #0a0a0a; transform: translateY(-1px);
        }
        .hero-follow-btn.is-following {
            border-color: var(--border); color: var(--text-muted); background: var(--surface2);
        }
        .hero-follow-btn.is-following:hover {
            border-color: var(--danger); color: var(--danger); background: transparent;
        }
        .hero-follow-btn.is-following .lbl-default { display: inline; }
        .hero-follow-btn.is-following .lbl-hover   { display: none; }
        .hero-follow-btn.is-following:hover .lbl-default { display: none; }
        .hero-follow-btn.is-following:hover .lbl-hover   { display: inline; }

        /* POSTS SECTION */
        .posts-section {
            max-width: 720px; margin: 0 auto;
            padding: 32px 24px 60px;
        }
        .section-header {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 20px;
        }
        .section-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 22px; color: var(--text);
        }
        .section-count { font-size: 12px; color: var(--text-dim); }

        /* CARD */
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
            margin-bottom: 16px;
            transition: border-color .25s;
            animation: fadeUp .4s ease both;
        }
        .card:hover { border-color: #333; }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .card:nth-child(1){animation-delay:.05s} .card:nth-child(2){animation-delay:.10s}
        .card:nth-child(3){animation-delay:.15s} .card:nth-child(4){animation-delay:.20s}

        .card-image { width: 100%; max-height: 400px; object-fit: cover; display: block; border-bottom: 1px solid var(--border); }

        .card-poem-bg {
            padding: 28px 22px;
            background: linear-gradient(145deg, #141210, #0f0d0b);
            border-bottom: 1px solid var(--border);
            font-family: 'Cormorant Garamond', serif;
            font-size: 18px; line-height: 1.8; color: var(--text);
            position: relative;
        }
        .card-poem-bg::before {
            content: '\201C'; position: absolute; top: 10px; left: 14px;
            font-size: 52px; opacity: .1; font-family: Georgia, serif; line-height: 1;
        }

        .card-body { padding: 14px 16px 12px; }
        .card-meta { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; }
        .card-category {
            font-size: 11px; padding: 3px 10px; border-radius: 20px;
            background: var(--surface2); color: var(--accent);
            border: 1px solid #2a2520; letter-spacing: .05em; text-transform: uppercase;
        }
        .card-date { font-size: 11px; color: var(--text-dim); }
        .card-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 21px; font-weight: 600; color: var(--text); line-height: 1.3;
            margin-bottom: 6px;
        }
        .card-title a { text-decoration: none; color: inherit; transition: color .2s; }
        .card-title a:hover { color: var(--accent); }
        .card-excerpt { font-size: 13px; color: var(--text-muted); line-height: 1.7; margin-bottom: 12px; }
        .card-footer { display: flex; align-items: center; justify-content: space-between; }
        .like-count-badge { font-size: 12px; color: var(--text-dim); display: flex; align-items: center; gap: 4px; }
        .read-link {
            display: inline-flex; align-items: center; gap: 4px;
            font-size: 12px; color: var(--text-dim);
            text-decoration: none; padding: 6px 10px;
            border-radius: 8px; transition: background .15s, color .15s;
        }
        .read-link:hover { background: var(--surface2); color: var(--text); }

        /* EMPTY STATE */
        .empty-state {
            text-align: center; padding: 60px 20px;
            color: var(--text-dim);
        }
        .empty-state svg { margin-bottom: 12px; opacity: .4; }
        .empty-state p { font-size: 14px; }

        /* TOAST */
        .toast {
            position: fixed; bottom: 28px; left: 50%; transform: translateX(-50%) translateY(12px);
            background: var(--surface2); border: 1px solid var(--border);
            color: var(--text); padding: 10px 20px; border-radius: 24px;
            font-size: 13px; opacity: 0; pointer-events: none;
            transition: opacity .25s, transform .25s; z-index: 999; white-space: nowrap;
        }
        .toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }

        /* FOOTER */
        .site-footer {
            border-top: 1px solid var(--border); padding: 20px 24px;
            display: flex; justify-content: space-between; align-items: center;
            font-size: 12px; color: var(--text-dim);
        }
        .site-footer a { color: var(--text-dim); text-decoration: none; }
        .site-footer a:hover { color: var(--text-muted); }

        @media(max-width:600px){
            .profile-hero-inner { flex-direction: column; align-items: center; text-align: center; }
            .profile-stats { justify-content: center; }
            .profile-bio { text-align: left; }
        }
    </style>
</head>
<body>

<!-- NAV -->
<nav class="nav">
    <a href="index.php" class="nav-brand">
        <span class="nav-brand-dot"></span>
        Sahityakar
    </a>
    <div class="nav-icons">
        <?php if($loggedIn): ?>
            <a href="index.php" class="nav-icon-btn" title="Home">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" stroke="none"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
            </a>
            <a href="create_post.php" class="nav-create-btn">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Create
            </a>
            <a href="profile.php" class="nav-avatar" title="My Profile">
                <?php if(!empty($currentUser['profile_picture'])): ?>
                    <img src="uploads/profiles/<?php echo htmlspecialchars($currentUser['profile_picture']); ?>"
                         style="width:100%;height:100%;object-fit:cover;border-radius:50%;" alt="Profile">
                <?php else: ?>
                    <?php echo strtoupper(substr($currentUser['username'], 0, 1)); ?>
                <?php endif; ?>
            </a>
            <a href="logout.php" class="nav-icon-btn" title="Logout">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            </a>
        <?php else: ?>
            <a href="login.php" class="nav-icon-btn" style="color:var(--text-muted);font-size:14px;">Login</a>
            <a href="register.php" class="nav-create-btn">Join Us</a>
        <?php endif; ?>
    </div>
</nav>

<!-- PROFILE HERO -->
<div class="profile-hero">
    <div class="profile-hero-inner">

        <div class="profile-avatar-wrap">
            <?php if(!empty($profileUser['profile_picture'])): ?>
                <img src="uploads/profiles/<?php echo htmlspecialchars($profileUser['profile_picture']); ?>"
                     alt="<?php echo htmlspecialchars($profileUser['username']); ?>"
                     class="profile-avatar">
            <?php else: ?>
                <div class="profile-avatar-initials"><?php echo htmlspecialchars($initial); ?></div>
            <?php endif; ?>
        </div>

        <div class="profile-info">
            <h1 class="profile-name"><?php echo htmlspecialchars($profileUser['username']); ?></h1>
            <p class="profile-email"><?php echo htmlspecialchars($profileUser['email']); ?></p>

            <?php if(!empty($profileUser['bio'])): ?>
                <p class="profile-bio"><?php echo nl2br(htmlspecialchars($profileUser['bio'])); ?></p>
            <?php endif; ?>

            <div class="profile-stats">
                <div class="profile-stat">
                    <span class="profile-stat-number"><?php echo $total_posts; ?></span>
                    <span class="profile-stat-label">Posts</span>
                </div>
                <div class="profile-stat-divider"></div>
                <div class="profile-stat">
                    <span class="profile-stat-number"><?php echo $followers_count; ?></span>
                    <span class="profile-stat-label">Followers</span>
                </div>
                <div class="profile-stat-divider"></div>
                <div class="profile-stat">
                    <span class="profile-stat-number"><?php echo $following_count; ?></span>
                    <span class="profile-stat-label">Following</span>
                </div>
                <?php if(!empty($profileUser['favorite_category'])): ?>
                    <div class="profile-stat-divider"></div>
                    <div class="profile-stat">
                        <span class="profile-stat-number"><?php echo htmlspecialchars($profileUser['favorite_category']); ?></span>
                        <span class="profile-stat-label">Favourite Genre</span>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Follow / Login to follow -->
            <?php if($loggedIn): ?>
                <button
                    id="hero-follow-btn"
                    class="hero-follow-btn <?php echo $isFollowing ? 'is-following' : ''; ?>"
                    data-author-id="<?php echo $profile_id; ?>"
                    data-following="<?php echo $isFollowing ? '1' : '0'; ?>">
                    <?php if($isFollowing): ?>
                        <span class="lbl-default">Following</span>
                        <span class="lbl-hover">Unfollow</span>
                    <?php else: ?>
                        + Follow
                    <?php endif; ?>
                </button>
            <?php else: ?>
                <a href="login.php" class="hero-follow-btn">+ Follow</a>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- POSTS -->
<div class="posts-section">
    <div class="section-header">
        <h2 class="section-title">Posts by <?php echo htmlspecialchars($profileUser['username']); ?></h2>
        <span class="section-count"><?php echo $total_posts; ?> post<?php echo $total_posts !== 1 ? 's' : ''; ?></span>
    </div>

    <?php if($total_posts === 0): ?>
        <div class="empty-state">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
            <p>No posts yet.</p>
        </div>
    <?php endif; ?>

    <?php while($post = mysqli_fetch_assoc($post_query)):
        $likes_q = mysqli_query($conn, "SELECT COUNT(*) AS total FROM likes WHERE post_id='" . $post['id'] . "'");
        $likes   = mysqli_fetch_assoc($likes_q);
    ?>
    <article class="card">
        <?php if(!empty($post['image'])): ?>
            <img src="uploads/posts/<?php echo htmlspecialchars($post['image']); ?>"
                 alt="<?php echo htmlspecialchars($post['title']); ?>"
                 class="card-image">
        <?php else: ?>
            <div class="card-poem-bg">
                <?php
                $snip = htmlspecialchars($post['content']);
                $snip = mb_strlen($snip) > 160 ? mb_substr($snip, 0, 160) . '…' : $snip;
                echo nl2br($snip);
                ?>
            </div>
        <?php endif; ?>

        <div class="card-body">
            <div class="card-meta">
                <span class="card-category"><?php echo htmlspecialchars($post['category']); ?></span>
                <span class="card-date"><?php echo date("d M Y", strtotime($post['created_at'])); ?></span>
            </div>
            <h2 class="card-title">
                <a href="post.php?id=<?php echo $post['id']; ?>"><?php echo htmlspecialchars($post['title']); ?></a>
            </h2>
            <?php if(!empty($post['image'])): ?>
            <div class="card-excerpt">
                <?php
                $content = htmlspecialchars($post['content']);
                $excerpt = mb_strlen($content) > 120 ? mb_substr($content, 0, 120) . '…' : $content;
                echo nl2br($excerpt);
                ?>
            </div>
            <?php endif; ?>
            <div class="card-footer">
                <span class="like-count-badge">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                    <?php echo $likes['total']; ?>
                </span>
                <a href="post.php?id=<?php echo $post['id']; ?>" class="read-link">
                    Read
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </a>
            </div>
        </div>
    </article>
    <?php endwhile; ?>
</div>

<div class="toast" id="toast"></div>

<footer class="site-footer">
    <span>✦ Sahityakar</span>
    <span>© <?php echo date('Y'); ?> All rights reserved.</span>
    <span>
        <?php if($loggedIn): ?>
            <a href="profile.php">My Profile</a> · <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a> · <a href="register.php">Register</a>
        <?php endif; ?>
    </span>
</footer>

<script>
function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 2200);
}

function setFollowState(btn, following) {
    if (following) {
        btn.classList.add('is-following');
        btn.dataset.following = '1';
        btn.innerHTML = '<span class="lbl-default">Following</span><span class="lbl-hover">Unfollow</span>';
    } else {
        btn.classList.remove('is-following');
        btn.dataset.following = '0';
        btn.innerHTML = '+ Follow';
    }
}

const heroBtn = document.getElementById('hero-follow-btn');
if (heroBtn) {
    heroBtn.addEventListener('click', async function () {
        const authorId    = this.dataset.authorId;
        const isFollowing = this.dataset.following === '1';
        setFollowState(this, !isFollowing);

        try {
            const fd = new FormData();
            fd.append('author_id', authorId);
            const res  = await fetch('follow.php', { method: 'POST', body: fd });
            const data = await res.json();

            if (data.success) {
                setFollowState(this, data.following);
                // Update follower count on page
                const statEls = document.querySelectorAll('.profile-stat-number');
                // find the followers stat (second one)
                if (statEls[1]) {
                    let count = parseInt(statEls[1].textContent);
                    statEls[1].textContent = data.following ? count + 1 : Math.max(0, count - 1);
                }
                showToast(data.following ? '✦ Now following <?php echo addslashes(htmlspecialchars($profileUser['username'])); ?>' : 'Unfollowed <?php echo addslashes(htmlspecialchars($profileUser['username'])); ?>');
            } else if (data.error === 'not_logged_in') {
                window.location.href = 'login.php';
            } else {
                setFollowState(this, isFollowing);
                showToast('Something went wrong. Try again.');
            }
        } catch(e) {
            setFollowState(this, isFollowing);
            showToast('Something went wrong. Try again.');
        }
    });
}
</script>
</body>
</html>