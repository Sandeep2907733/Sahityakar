<?php
session_start();
include("db.php");

$loggedIn = isset($_SESSION['user_id']);

// Fetch logged-in user's profile
$currentUser = null;
if($loggedIn){
    $cu = mysqli_query($conn,
        "SELECT username, profile_picture FROM users WHERE id='" . intval($_SESSION['user_id']) . "'"
    );
    $currentUser = mysqli_fetch_assoc($cu);
}

$sql = "SELECT posts.*, users.username, users.id AS author_id
        FROM posts
        JOIN users ON posts.user_id = users.id
        ORDER BY posts.created_at DESC";

$result = mysqli_query($conn, $sql);

// Pre-fetch all accounts the logged-in user is following
$followingIds = [];
if($loggedIn){
    $fq = mysqli_query($conn,
        "SELECT following_id FROM followers WHERE follower_id='" . intval($_SESSION['user_id']) . "'"
    );
    while($fr = mysqli_fetch_assoc($fq)){
        $followingIds[] = $fr['following_id'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sahityakar</title>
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

        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            font-weight: 300;
            min-height: 100vh;
        }

        /* ── NAV ── */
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
            font-size: 22px;
            color: var(--text);
            letter-spacing: .04em;
        }
        .nav-brand-dot {
            width: 7px; height: 7px;
            background: var(--accent);
            border-radius: 50%;
            display: inline-block;
        }

        .nav-icons {
            display: flex; align-items: center; gap: 6px;
        }
        .nav-icon-btn {
            width: 38px; height: 38px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            text-decoration: none; color: var(--text-muted);
            transition: background .2s, color .2s;
            font-size: 18px;
            position: relative;
        }
        .nav-icon-btn:hover { background: var(--surface2); color: var(--text); }
        .nav-icon-btn.active { color: var(--accent); }

        .nav-create-btn {
            display: flex; align-items: center; gap: 6px;
            padding: 7px 16px;
            background: var(--accent);
            color: #0a0a0a;
            border-radius: 20px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: .02em;
            transition: background .2s, transform .15s;
        }
        .nav-create-btn:hover { background: var(--accent2); transform: translateY(-1px); }

        .nav-avatar {
            width: 32px; height: 32px;
            background: var(--surface2);
            border: 1.5px solid var(--border);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 14px;
            text-decoration: none;
            color: var(--text-muted);
            transition: border-color .2s;
        }
        .nav-avatar:hover { border-color: var(--accent); }

        /* ── STORIES-STYLE CATEGORY BAR ── */
        .categories-bar {
            position: fixed; top: var(--nav-h); left: 0; right: 0; z-index: 90;
            background: rgba(10,10,10,.88);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
            height: 48px;
            display: flex; align-items: center;
            gap: 8px;
            padding: 0 20px;
            overflow-x: auto;
            scrollbar-width: none;
        }
        .categories-bar::-webkit-scrollbar { display: none; }

        .cat-pill {
            flex-shrink: 0;
            padding: 5px 16px;
            border-radius: 20px;
            border: 1px solid var(--border);
            background: transparent;
            color: var(--text-muted);
            font-size: 12px;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            transition: all .2s;
            white-space: nowrap;
        }
        .cat-pill:hover, .cat-pill.active {
            background: var(--accent);
            border-color: var(--accent);
            color: #0a0a0a;
            font-weight: 600;
        }

        /* ── LAYOUT ── */
        .page-wrap {
            max-width: 980px;
            margin: 0 auto;
            padding: calc(var(--nav-h) + 48px + 28px) 20px 60px;
            display: grid;
            grid-template-columns: 1fr 300px;
            gap: 32px;
            align-items: start;
        }

        /* ── FEED ── */
        .feed { display: flex; flex-direction: column; gap: 1px; }

        /* ── CARD ── */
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
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .card:nth-child(1) { animation-delay: .05s; }
        .card:nth-child(2) { animation-delay: .10s; }
        .card:nth-child(3) { animation-delay: .15s; }
        .card:nth-child(4) { animation-delay: .20s; }
        .card:nth-child(5) { animation-delay: .25s; }

        /* card header */
        .card-head {
            display: flex; align-items: center; justify-content: space-between;
            padding: 12px 16px;
            gap: 10px;
        }
        .card-author {
            display: flex; align-items: center; gap: 10px;
            flex: 1; min-width: 0;
        }
        .author-avatar {
            width: 36px; height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), #8b6b3d);
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; font-weight: 600; color: #0a0a0a;
            flex-shrink: 0;
        }
        .author-info { min-width: 0; }
        .author-name-link { text-decoration: none; }
        .author-name-link:hover .author-name { color: var(--accent); }
        .author-avatar {
            width: 36px; height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), #8b6b3d);
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; font-weight: 600; color: #0a0a0a;
            flex-shrink: 0;
            text-decoration: none;
            transition: opacity .2s, box-shadow .2s;
        }
        .author-avatar:hover { opacity: .85; box-shadow: 0 0 0 2px var(--accent); }
        .author-name {
            font-size: 13px; font-weight: 500; color: var(--text);
            line-height: 1.2;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
            transition: color .2s;
        }
        .author-date {
            font-size: 11px; color: var(--text-muted);
            margin-top: 1px;
        }

        /* ── FOLLOW BUTTON ── */
        .follow-btn {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 5px 13px;
            border-radius: 20px;
            border: 1px solid var(--accent);
            background: transparent;
            color: var(--accent);
            font-family: 'DM Sans', sans-serif;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            transition: background .2s, color .2s, border-color .2s, transform .15s;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .follow-btn:hover:not(.is-following) {
            background: var(--accent);
            color: #0a0a0a;
            transform: translateY(-1px);
        }
        .follow-btn.is-following {
            border-color: var(--border);
            color: var(--text-muted);
            background: var(--surface2);
        }
        .follow-btn.is-following:hover {
            border-color: var(--danger);
            color: var(--danger);
            background: transparent;
        }
        /* Show "Unfollow" text on hover when already following */
        .follow-btn.is-following .btn-label-default { display: inline; }
        .follow-btn.is-following .btn-label-hover   { display: none; }
        .follow-btn.is-following:hover .btn-label-default { display: none; }
        .follow-btn.is-following:hover .btn-label-hover   { display: inline; }

        .card-category {
            font-size: 11px;
            padding: 3px 10px;
            border-radius: 20px;
            background: var(--surface2);
            color: var(--accent);
            border: 1px solid #2a2520;
            letter-spacing: .05em;
            text-transform: uppercase;
            flex-shrink: 0;
        }

        /* post image */
        .card-image {
            width: 100%;
            max-height: 460px;
            object-fit: cover;
            display: block;
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
        }

        /* no-image poetry card style */
        .card-poem-bg {
            padding: 32px 24px;
            background: linear-gradient(145deg, #141210, #0f0d0b);
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
            font-family: 'Cormorant Garamond', serif;
            font-size: 19px;
            line-height: 1.8;
            color: var(--text);
            position: relative;
        }
        .card-poem-bg::before {
            content: '\201C';
            position: absolute; top: 12px; left: 16px;
            font-size: 60px; color: var(--dim); opacity: .12;
            font-family: Georgia, serif;
            line-height: 1;
        }

        /* card title */
        .card-title-row {
            padding: 14px 16px 0;
        }
        .card-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 22px;
            font-weight: 600;
            color: var(--text);
            line-height: 1.3;
        }
        .card-title a {
            text-decoration: none; color: inherit;
            transition: color .2s;
        }
        .card-title a:hover { color: var(--accent); }

        /* excerpt */
        .card-excerpt {
            padding: 8px 16px 4px;
            font-size: 14px;
            color: var(--text-muted);
            line-height: 1.7;
        }

        /* ── ACTION BAR ── */
        .card-actions {
            display: flex; align-items: center;
            padding: 10px 16px;
            gap: 4px;
        }
        .action-btn {
            display: flex; align-items: center; gap: 5px;
            background: none; border: none;
            padding: 7px 10px;
            border-radius: 8px;
            color: var(--text-muted);
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            cursor: pointer;
            text-decoration: none;
            transition: background .15s, color .15s;
            -webkit-tap-highlight-color: transparent;
        }
        .action-btn:hover { background: var(--surface2); color: var(--text); }
        .action-btn svg { flex-shrink: 0; transition: transform .18s cubic-bezier(.36,.07,.19,.97), fill .15s; }

        .action-btn.liked { color: var(--danger); }
        .action-btn.liked svg { fill: var(--danger); stroke: var(--danger); }

        .action-btn.saved { color: var(--accent); }
        .action-btn.saved svg { fill: var(--accent); stroke: var(--accent); }

        .like-count { font-size: 12px; color: var(--text-muted); }
        .action-spacer { flex: 1; }

        .read-more-link {
            display: inline-flex; align-items: center; gap: 4px;
            font-size: 12px; color: var(--text-dim);
            text-decoration: none;
            padding: 7px 10px;
            border-radius: 8px;
            transition: background .15s, color .15s;
        }
        .read-more-link:hover { background: var(--surface2); color: var(--text); }

        /* toast */
        .toast {
            position: fixed; bottom: 28px; left: 50%; transform: translateX(-50%) translateY(12px);
            background: var(--surface2);
            border: 1px solid var(--border);
            color: var(--text);
            padding: 10px 20px;
            border-radius: 24px;
            font-size: 13px;
            opacity: 0;
            pointer-events: none;
            transition: opacity .25s, transform .25s;
            z-index: 999;
            white-space: nowrap;
        }
        .toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }

        /* ── SIDEBAR ── */
        .sidebar { position: sticky; top: calc(var(--nav-h) + 48px + 20px); }

        .sidebar-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 16px;
        }
        .sidebar-brand {
            font-family: 'Cormorant Garamond', serif;
            font-size: 20px; color: var(--text);
            margin-bottom: 8px;
        }
        .sidebar-brand span { color: var(--accent); }
        .sidebar-text {
            font-size: 13px; color: var(--text-muted);
            line-height: 1.65;
        }

        .sidebar-cta {
            display: block; text-align: center;
            margin-top: 16px;
            padding: 10px;
            background: var(--accent);
            color: #0a0a0a;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px; font-weight: 600;
            transition: background .2s;
        }
        .sidebar-cta:hover { background: var(--accent2); }

        .sidebar-section-title {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .1em;
            color: var(--text-dim);
            margin-bottom: 12px;
        }

        .sidebar-stat {
            display: flex; justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid var(--border);
            font-size: 13px;
        }
        .sidebar-stat:last-child { border-bottom: none; }
        .sidebar-stat-val { color: var(--accent); font-weight: 600; }
        .sidebar-filter:hover { background: var(--surface2); border-radius: 6px; padding-left: 6px; }
        .sidebar-filter:hover .sidebar-stat-val { letter-spacing: .1em; }

        /* ── FOOTER ── */
        .site-footer {
            border-top: 1px solid var(--border);
            padding: 20px 24px;
            display: flex; justify-content: space-between; align-items: center;
            font-size: 12px; color: var(--text-dim);
        }
        .site-footer a { color: var(--text-dim); text-decoration: none; }
        .site-footer a:hover { color: var(--text-muted); }

        /* ── RESPONSIVE ── */
        @media (max-width: 720px) {
            .page-wrap { grid-template-columns: 1fr; }
            .sidebar { display: none; }
            .nav { padding: 0 16px; }
        }
    </style>
</head>
<body>

<!-- ── NAV ── -->
<nav class="nav">
    <a href="index.php" class="nav-brand">
        <span class="nav-brand-dot"></span>
        Sahityakar
    </a>

    <div class="nav-icons">
        <?php if($loggedIn){ ?>
            <a href="index.php" class="nav-icon-btn active" title="Home">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" stroke="none"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
            </a>
            <a href="create_post.php" class="nav-create-btn">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Create
            </a>
            <a href="profile.php" class="nav-avatar" title="Profile">
                <?php if(!empty($currentUser['profile_picture'])): ?>
                    <img src="uploads/profiles/<?php echo htmlspecialchars($currentUser['profile_picture']); ?>"
                         alt="Profile"
                         style="width:100%;height:100%;object-fit:cover;border-radius:50%;">
                <?php else: ?>
                    <?php echo strtoupper(substr($currentUser['username'], 0, 1)); ?>
                <?php endif; ?>
            </a>
            <a href="logout.php" class="nav-icon-btn" title="Logout" style="font-size:14px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            </a>
        <?php } else { ?>
            <a href="login.php" class="nav-icon-btn" title="Login" style="font-size:14px; color: var(--text-muted);">Login</a>
            <a href="register.php" class="nav-create-btn">Join Us</a>
        <?php } ?>
    </div>
</nav>

<!-- ── CATEGORY BAR ── -->
<div class="categories-bar">
    <button class="cat-pill active" onclick="filterCat(this,'all')">All</button>
    <button class="cat-pill" onclick="filterCat(this,'poetry')">Poetry</button>
    <button class="cat-pill" onclick="filterCat(this,'story')">Story</button>
    <button class="cat-pill" onclick="filterCat(this,'ghazal')">Ghazal</button>
    <button class="cat-pill" onclick="filterCat(this,'shayari')">Shayari</button>
    <button class="cat-pill" onclick="filterCat(this,'drawing')">Drawing</button>
    <button class="cat-pill" onclick="filterCat(this,'essay')">Essay</button>
</div>

<!-- ── MAIN ── -->
<div class="page-wrap">

    <!-- Feed -->
    <main class="feed" id="feed">

        <?php
        $index = 0;
        while($post = mysqli_fetch_assoc($result)):

            $likes_query = mysqli_query($conn,
                "SELECT COUNT(*) AS total FROM likes WHERE post_id='" . $post['id'] . "'"
            );
            $likes = mysqli_fetch_assoc($likes_query);

            $user_liked = false;
            if(isset($_SESSION['user_id'])){
                $check_like = mysqli_query($conn,
                    "SELECT * FROM likes WHERE user_id='" . $_SESSION['user_id'] . "' AND post_id='" . $post['id'] . "'"
                );
                $user_liked = mysqli_num_rows($check_like) > 0;
            }

            $initial = strtoupper(substr($post['username'], 0, 1));
            $cat_lc  = strtolower($post['category']);

            // Is this post by the logged-in user themselves?
            $isOwnPost = $loggedIn && (intval($_SESSION['user_id']) === intval($post['author_id']));

            // Is the logged-in user already following this post's author?
            $isFollowing = $loggedIn && in_array($post['author_id'], $followingIds);
        ?>

        <article class="card" data-category="<?php echo htmlspecialchars($cat_lc); ?>">

            <!-- Card Header -->
            <div class="card-head">
                <div class="card-author">
                    <a href="user_profile.php?id=<?php echo intval($post['author_id']); ?>" class="author-avatar" title="View profile">
                        <?php echo htmlspecialchars($initial); ?>
                    </a>
                    <div class="author-info">
                        <a href="user_profile.php?id=<?php echo intval($post['author_id']); ?>" class="author-name-link">
                            <div class="author-name"><?php echo htmlspecialchars($post['username']); ?></div>
                        </a>
                        <div class="author-date"><?php echo date("d M Y", strtotime($post['created_at'])); ?></div>
                    </div>
                </div>

                <!-- Follow button: only shown for other users' posts when logged in -->
                <?php if($loggedIn && !$isOwnPost): ?>
                    <button
                        class="follow-btn <?php echo $isFollowing ? 'is-following' : ''; ?>"
                        data-author-id="<?php echo intval($post['author_id']); ?>"
                        data-following="<?php echo $isFollowing ? '1' : '0'; ?>"
                        title="<?php echo $isFollowing ? 'Unfollow ' : 'Follow '; ?><?php echo htmlspecialchars($post['username']); ?>">
                        <?php if($isFollowing): ?>
                            <span class="btn-label-default">Following</span>
                            <span class="btn-label-hover">Unfollow</span>
                        <?php else: ?>
                            + Follow
                        <?php endif; ?>
                    </button>
                <?php elseif(!$loggedIn): ?>
                    <!-- Guest: clicking sends to login -->
                    <a href="login.php" class="follow-btn">+ Follow</a>
                <?php endif; ?>

                <span class="card-category"><?php echo htmlspecialchars($post['category']); ?></span>
            </div>

            <!-- Image or poetry bg -->
            <?php if(!empty($post['image'])): ?>
                <img
                    src="uploads/posts/<?php echo htmlspecialchars($post['image']); ?>"
                    alt="<?php echo htmlspecialchars($post['title']); ?>"
                    class="card-image">
            <?php else: ?>
                <div class="card-poem-bg">
                    <?php
                    $snip = htmlspecialchars($post['content']);
                    $snip = mb_strlen($snip) > 180 ? mb_substr($snip, 0, 180) . '…' : $snip;
                    echo nl2br($snip);
                    ?>
                </div>
            <?php endif; ?>

            <!-- Title -->
            <div class="card-title-row">
                <h2 class="card-title">
                    <a href="post.php?id=<?php echo $post['id']; ?>">
                        <?php echo htmlspecialchars($post['title']); ?>
                    </a>
                </h2>
            </div>

            <!-- Excerpt (only if image present) -->
            <?php if(!empty($post['image'])): ?>
            <div class="card-excerpt">
                <?php
                $content = htmlspecialchars($post['content']);
                $excerpt = mb_strlen($content) > 120 ? mb_substr($content, 0, 120) . '…' : $content;
                echo nl2br($excerpt);
                ?>
            </div>
            <?php endif; ?>

            <!-- Action Bar -->
            <div class="card-actions">

                <!-- Like -->
                <?php if(isset($_SESSION['user_id'])): ?>
                    <button
                        class="action-btn like-btn <?php echo $user_liked ? 'liked' : ''; ?>"
                        data-post-id="<?php echo $post['id']; ?>"
                        data-liked="<?php echo $user_liked ? '1' : '0'; ?>"
                        title="<?php echo $user_liked ? 'Unlike' : 'Like'; ?>">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="<?php echo $user_liked ? 'currentColor' : 'none'; ?>" stroke="currentColor" stroke-width="1.8">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                        </svg>
                        <span class="like-count"><?php echo $likes['total']; ?></span>
                    </button>
                <?php else: ?>
                    <a href="login.php" class="action-btn" title="Like">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                        </svg>
                        <span><?php echo $likes['total']; ?></span>
                    </a>
                <?php endif; ?>

                <!-- Comment / Read -->
                <a href="post.php?id=<?php echo $post['id']; ?>" class="action-btn" title="Comment">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    </svg>
                </a>

                <!-- Share -->
                <button
                    class="action-btn"
                    title="Share"
                    onclick="sharePost(
                        '<?php echo addslashes(htmlspecialchars($post['title'])); ?>',
                        '<?php echo addslashes(htmlspecialchars($post['username'])); ?>',
                        'post.php?id=<?php echo $post['id']; ?>'
                    )">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/>
                        <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/>
                        <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>
                    </svg>
                </button>

                <div class="action-spacer"></div>

                <!-- Save (bookmark) -->
                <button
                    class="action-btn save-btn"
                    title="Save"
                    data-post-id="<?php echo $post['id']; ?>"
                    onclick="toggleSave(this, '<?php echo $post['id']; ?>', '<?php echo addslashes(htmlspecialchars($post['title'])); ?>')">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>
                    </svg>
                </button>

                <!-- Read more -->
                <a href="post.php?id=<?php echo $post['id']; ?>" class="read-more-link">
                    Read
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </a>

            </div>
        </article>

        <?php $index++; endwhile; ?>

    </main>

    <!-- Sidebar -->
    <aside class="sidebar">

        <div class="sidebar-card">
            <div class="sidebar-brand">✦ <span>Sahityakar</span></div>
            <p class="sidebar-text">A home for Hindi and Urdu literature, poetry, shayari & storytelling. Share your words with the world.</p>
            <?php if(!$loggedIn): ?>
                <a href="register.php" class="sidebar-cta">Join the Community</a>
            <?php else: ?>
                <a href="create_post.php" class="sidebar-cta">+ New Post</a>
            <?php endif; ?>
        </div>

        <div class="sidebar-card">
            <div class="sidebar-section-title">Explore</div>
            <div class="sidebar-stat sidebar-filter" onclick="sidebarFilter('poetry')" style="cursor:pointer;">
                <span>Poetry</span><span class="sidebar-stat-val">→</span>
            </div>
            <div class="sidebar-stat sidebar-filter" onclick="sidebarFilter('ghazal')" style="cursor:pointer;">
                <span>Ghazal</span><span class="sidebar-stat-val">→</span>
            </div>
            <div class="sidebar-stat sidebar-filter" onclick="sidebarFilter('shayari')" style="cursor:pointer;">
                <span>Shayari</span><span class="sidebar-stat-val">→</span>
            </div>
            <div class="sidebar-stat sidebar-filter" onclick="sidebarFilter('story')" style="cursor:pointer;">
                <span>Stories</span><span class="sidebar-stat-val">→</span>
            </div>
        </div>

        <div class="sidebar-card">
            <div class="sidebar-section-title">Your Saved Posts</div>
            <div id="saved-list" style="font-size:13px; color:var(--text-muted);">
                <span style="color:var(--text-dim);">Nothing saved yet.</span>
            </div>
        </div>

    </aside>

</div>

<!-- Toast -->
<div class="toast" id="toast"></div>

<!-- Footer -->
<footer class="site-footer">
    <span>✦ Sahityakar</span>
    <span>© <?php echo date('Y'); ?> All rights reserved.</span>
    <span>
        <?php if($loggedIn): ?>
            <a href="settings.php">Settings</a> · <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a> · <a href="register.php">Register</a>
        <?php endif; ?>
    </span>
</footer>

<script>
/* ── AJAX LIKE ── */
document.querySelectorAll('.like-btn').forEach(btn => {
    btn.addEventListener('click', async function () {
        const postId = this.dataset.postId;
        const isLiked = this.dataset.liked === '1';
        const svg = this.querySelector('svg');
        const countEl = this.querySelector('.like-count');

        if (isLiked) {
            this.classList.remove('liked');
            this.dataset.liked = '0';
            svg.setAttribute('fill', 'none');
            countEl.textContent = Math.max(0, parseInt(countEl.textContent) - 1);
        } else {
            this.classList.add('liked');
            this.dataset.liked = '1';
            svg.setAttribute('fill', 'currentColor');
            countEl.textContent = parseInt(countEl.textContent) + 1;
        }

        svg.style.transition = 'transform .18s cubic-bezier(.36,.07,.19,.97)';
        svg.style.transform = 'scale(1.45)';
        setTimeout(() => svg.style.transform = 'scale(1)', 180);

        try {
            const formData = new FormData();
            formData.append('post_id', postId);
            const res  = await fetch('like.php', { method: 'POST', body: formData });
            const data = await res.json();

            if (data.success) {
                countEl.textContent = data.count;
                this.dataset.liked  = data.liked ? '1' : '0';
                if (data.liked) {
                    this.classList.add('liked');
                    svg.setAttribute('fill', 'currentColor');
                } else {
                    this.classList.remove('liked');
                    svg.setAttribute('fill', 'none');
                }
            } else if (data.error === 'not_logged_in') {
                window.location.href = 'login.php';
            }
        } catch (err) {
            if (isLiked) {
                this.classList.add('liked');
                this.dataset.liked = '1';
                svg.setAttribute('fill', 'currentColor');
                countEl.textContent = parseInt(countEl.textContent) + 1;
            } else {
                this.classList.remove('liked');
                this.dataset.liked = '0';
                svg.setAttribute('fill', 'none');
                countEl.textContent = Math.max(0, parseInt(countEl.textContent) - 1);
            }
            showToast('Something went wrong. Try again.');
        }
    });
});

/* ── HELPERS: set follow button state without touching data-* attrs ── */
function setFollowState(btn, following) {
    if (following) {
        btn.classList.add('is-following');
        btn.dataset.following = '1';
        btn.innerHTML = '<span class="btn-label-default">Following</span><span class="btn-label-hover">Unfollow</span>';
    } else {
        btn.classList.remove('is-following');
        btn.dataset.following = '0';
        btn.innerHTML = '+ Follow';
    }
}

/* ── AJAX FOLLOW / UNFOLLOW ── */
document.querySelectorAll('.follow-btn[data-author-id]').forEach(btn => {
    btn.addEventListener('click', async function () {
        const authorId    = this.dataset.authorId;
        const isFollowing = this.dataset.following === '1';
        const newState    = !isFollowing;

        // Optimistic UI — update ALL buttons for this author at once
        document.querySelectorAll(`.follow-btn[data-author-id="${authorId}"]`).forEach(b => {
            setFollowState(b, newState);
        });

        try {
            const formData = new FormData();
            formData.append('author_id', authorId);
            const res  = await fetch('follow.php', { method: 'POST', body: formData });
            const data = await res.json();

            if (data.success) {
                // Sync with real server state (in case it diverged)
                document.querySelectorAll(`.follow-btn[data-author-id="${authorId}"]`).forEach(b => {
                    setFollowState(b, data.following);
                });
                showToast(data.following ? '✦ Now following ' + data.username : 'Unfollowed ' + data.username);
            } else if (data.error === 'not_logged_in') {
                window.location.href = 'login.php';
            } else {
                // Revert on server error
                document.querySelectorAll(`.follow-btn[data-author-id="${authorId}"]`).forEach(b => {
                    setFollowState(b, isFollowing);
                });
                showToast('Something went wrong. Try again.');
            }
        } catch (err) {
            // Revert on network error
            document.querySelectorAll(`.follow-btn[data-author-id="${authorId}"]`).forEach(b => {
                setFollowState(b, isFollowing);
            });
            showToast('Something went wrong. Try again.');
        }
    });
});

/* ── SIDEBAR EXPLORE FILTER ── */
function sidebarFilter(cat) {
    const pill = [...document.querySelectorAll('.cat-pill')]
        .find(p => p.getAttribute('onclick').includes("'" + cat + "'"));
    if (pill) {
        document.querySelectorAll('.cat-pill').forEach(p => p.classList.remove('active'));
        pill.classList.add('active');
    }
    document.querySelectorAll('.card').forEach(card => {
        card.style.display = (card.dataset.category === cat) ? '' : 'none';
    });
    document.getElementById('feed').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

/* ── CATEGORY FILTER ── */
function filterCat(btn, cat) {
    document.querySelectorAll('.cat-pill').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.card').forEach(card => {
        if (cat === 'all' || card.dataset.category === cat) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
}

/* ── TOAST ── */
function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 2200);
}

/* ── SAVE / BOOKMARK ── */
function getSaved() {
    try { return JSON.parse(localStorage.getItem('sahityakar_saved') || '[]'); }
    catch(e) { return []; }
}
function setSaved(arr) {
    localStorage.setItem('sahityakar_saved', JSON.stringify(arr));
}

function toggleSave(btn, postId, title) {
    let saved = getSaved();
    const idx = saved.findIndex(p => p.id === postId);
    if (idx === -1) {
        saved.push({ id: postId, title });
        setSaved(saved);
        btn.classList.add('saved');
        btn.querySelector('svg').setAttribute('fill', 'currentColor');
        showToast('✦ Saved to your collection');
    } else {
        saved.splice(idx, 1);
        setSaved(saved);
        btn.classList.remove('saved');
        btn.querySelector('svg').setAttribute('fill', 'none');
        showToast('Removed from saved');
    }
    renderSavedList();
}

function renderSavedList() {
    const saved = getSaved();
    const el = document.getElementById('saved-list');
    if (!el) return;
    if (saved.length === 0) {
        el.innerHTML = '<span style="color:var(--text-dim);">Nothing saved yet.</span>';
        return;
    }
    el.innerHTML = saved.map(p =>
        `<div style="padding:6px 0; border-bottom:1px solid var(--border);">
            <a href="post.php?id=${encodeURIComponent(p.id)}"
               style="color:var(--text-muted);text-decoration:none;font-size:12px;line-height:1.4;"
               onmouseover="this.style.color='var(--accent)'"
               onmouseout="this.style.color='var(--text-muted)'"
            >${p.title}</a>
        </div>`
    ).join('') + `<button onclick="clearSaved()" style="margin-top:10px;background:none;border:none;color:var(--text-dim);font-size:11px;cursor:pointer;font-family:'DM Sans',sans-serif;">Clear all</button>`;
}

function clearSaved() {
    setSaved([]);
    document.querySelectorAll('.save-btn').forEach(btn => {
        btn.classList.remove('saved');
        btn.querySelector('svg').setAttribute('fill','none');
    });
    renderSavedList();
    showToast('Cleared all saved posts');
}

(function initSaveState() {
    const saved = getSaved();
    const ids = saved.map(p => p.id);
    document.querySelectorAll('.save-btn').forEach(btn => {
        if (ids.includes(btn.dataset.postId)) {
            btn.classList.add('saved');
            btn.querySelector('svg').setAttribute('fill','currentColor');
        }
    });
    renderSavedList();
})();

/* ── SHARE ── */
async function sharePost(title, author, path) {
    const url = window.location.origin + '/' + path;
    const text = `"${title}" by ${author} — Sahityakar`;

    if (navigator.share) {
        try {
            await navigator.share({ title, text, url });
        } catch(e) { /* cancelled */ }
        return;
    }
    try {
        await navigator.clipboard.writeText(url);
        showToast('🔗 Link copied to clipboard');
    } catch(e) {
        showToast('Copy this link: ' + url);
    }
}
</script>

</body>
</html>