<?php
session_start();
include("db.php");

if(!isset($_GET['id'])){
    header("Location: index.php");
    exit();
}

$post_id = (int)$_GET['id'];

$post_query = mysqli_query($conn,
    "SELECT posts.*, users.username, users.profile_picture, users.bio
     FROM posts
     JOIN users ON posts.user_id = users.id
     WHERE posts.id = '$post_id'"
);

if(mysqli_num_rows($post_query) == 0){
    header("Location: index.php");
    exit();
}

$post = mysqli_fetch_assoc($post_query);

// Handle comment submission
if(isset($_POST['add_comment']) && isset($_SESSION['user_id'])){
    $user_id = $_SESSION['user_id'];
    $comment = mysqli_real_escape_string($conn, trim($_POST['comment']));
    if(!empty($comment)){
        mysqli_query($conn,
            "INSERT INTO comments (user_id, post_id, comment)
             VALUES ('$user_id', '$post_id', '$comment')"
        );
        header("Location: post.php?id=" . $post_id . "#comments");
        exit();
    }
}

// Like counts
$likes_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM likes WHERE post_id='$post_id'");
$likes = mysqli_fetch_assoc($likes_query);

$user_liked = false;
if(isset($_SESSION['user_id'])){
    $check_like = mysqli_query($conn,
        "SELECT id FROM likes WHERE user_id='{$_SESSION['user_id']}' AND post_id='$post_id'"
    );
    $user_liked = mysqli_num_rows($check_like) > 0;
}

// Comments
$comments_query = mysqli_query($conn,
    "SELECT comments.*, users.username, users.profile_picture
     FROM comments
     JOIN users ON comments.user_id = users.id
     WHERE comments.post_id='$post_id'
     ORDER BY comments.created_at DESC"
);
$comment_count = mysqli_num_rows($comments_query);

// Current user info for comment form
$me = null;
if(isset($_SESSION['user_id'])){
    $me = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT username, profile_picture FROM users WHERE id='{$_SESSION['user_id']}'"
    ));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($post['title']); ?> — Sahityakar</title>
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
        .nav-icons { display: flex; align-items: center; gap: 6px; }
        .nav-icon-btn {
            width: 38px; height: 38px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            text-decoration: none; color: var(--text-muted);
            transition: background .2s, color .2s;
            font-size: 18px;
        }
        .nav-icon-btn:hover { background: var(--surface2); color: var(--text); }
        .nav-create-btn {
            display: flex; align-items: center; gap: 6px;
            padding: 7px 16px;
            background: var(--accent);
            color: #0a0a0a;
            border-radius: 20px;
            text-decoration: none;
            font-size: 13px; font-weight: 600;
            transition: background .2s, transform .15s;
        }
        .nav-create-btn:hover { background: var(--accent2); transform: translateY(-1px); }
        .nav-avatar {
            width: 32px; height: 32px;
            background: var(--surface2);
            border: 1.5px solid var(--border);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; text-decoration: none; color: var(--text-muted);
            transition: border-color .2s;
        }
        .nav-avatar:hover { border-color: var(--accent); }

        /* ── PAGE WRAP ── */
        .page-wrap {
            max-width: 980px;
            margin: 0 auto;
            padding: calc(var(--nav-h) + 36px) 20px 60px;
            display: grid;
            grid-template-columns: 1fr 280px;
            gap: 32px;
            align-items: start;
        }

        /* ── POST CARD (single big card) ── */
        .post-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
            animation: fadeUp .4s ease both;
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* Card header — author row */
        .card-head {
            display: flex; align-items: center; justify-content: space-between;
            padding: 14px 18px;
        }
        .card-author { display: flex; align-items: center; gap: 10px; }
        .author-avatar {
            width: 40px; height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), #8b6b3d);
            display: flex; align-items: center; justify-content: center;
            font-size: 15px; font-weight: 600; color: #0a0a0a;
            flex-shrink: 0; overflow: hidden;
            border: 2px solid #2a2520;
        }
        .author-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .author-name { font-size: 13px; font-weight: 500; color: var(--text); line-height: 1.2; }
        .author-date { font-size: 11px; color: var(--text-muted); margin-top: 2px; }
        .card-category {
            font-size: 11px; padding: 3px 10px;
            border-radius: 20px;
            background: var(--surface2);
            color: var(--accent);
            border: 1px solid #2a2520;
            letter-spacing: .05em;
            text-transform: uppercase;
        }

        /* Cover image */
        .post-cover {
            width: 100%; max-height: 480px;
            object-fit: cover; display: block;
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
        }

        /* No-image poetry background */
        .post-poem-bg {
            padding: 40px 28px;
            background: linear-gradient(145deg, #141210, #0f0d0b);
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
            font-family: 'Cormorant Garamond', serif;
            font-size: 21px; line-height: 1.9;
            color: var(--text);
            position: relative;
            text-align: center;
        }
        .post-poem-bg::before {
            content: '\201C';
            position: absolute; top: 10px; left: 18px;
            font-size: 72px; opacity: .08;
            font-family: Georgia, serif; line-height: 1;
            color: var(--accent);
        }

        /* Title block */
        .post-title-block { padding: 20px 20px 4px; }
        .post-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: clamp(26px, 4vw, 36px);
            font-weight: 600; line-height: 1.25;
            color: var(--text);
        }

        /* Full content */
        .post-content {
            padding: 16px 20px 8px;
            font-family: 'Cormorant Garamond', serif;
            font-size: 18px; line-height: 1.95;
            color: #b8b0a4;
        }

        /* ── ACTION BAR ── */
        .card-actions {
            display: flex; align-items: center;
            padding: 10px 16px; gap: 4px;
            border-top: 1px solid var(--border);
            margin-top: 12px;
        }
        .action-btn {
            display: flex; align-items: center; gap: 5px;
            background: none; border: none;
            padding: 7px 10px; border-radius: 8px;
            color: var(--text-muted);
            font-family: 'DM Sans', sans-serif;
            font-size: 13px; cursor: pointer;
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
        .action-spacer { flex: 1; }

        /* ── DIVIDER ── */
        .ornament-divider {
            display: flex; align-items: center; gap: 14px;
            margin: 28px 20px;
            color: var(--text-dim); font-size: 16px;
        }
        .ornament-divider::before, .ornament-divider::after {
            content: ''; flex: 1; height: 1px;
            background: var(--border);
        }

        /* ── COMMENTS ── */
        .comments-wrap { padding: 0 20px 28px; }
        .comments-heading {
            font-family: 'Cormorant Garamond', serif;
            font-size: 20px; font-weight: 600;
            color: var(--text); margin-bottom: 20px;
        }

        /* Comment form */
        .comment-form-row {
            display: flex; gap: 12px; align-items: flex-start;
            margin-bottom: 28px;
        }
        .comment-avatar {
            width: 36px; height: 36px; border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), #8b6b3d);
            display: flex; align-items: center; justify-content: center;
            font-size: 13px; font-weight: 600; color: #0a0a0a;
            flex-shrink: 0; overflow: hidden;
            border: 1.5px solid #2a2520;
        }
        .comment-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .comment-form { flex: 1; display: flex; flex-direction: column; gap: 10px; }
        .comment-textarea {
            width: 100%; min-height: 90px;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 10px;
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            font-size: 14px; font-weight: 300;
            padding: 12px 14px;
            resize: vertical;
            outline: none;
            transition: border-color .2s;
        }
        .comment-textarea::placeholder { color: var(--text-dim); }
        .comment-textarea:focus { border-color: var(--accent); }
        .comment-submit {
            align-self: flex-end;
            display: flex; align-items: center; gap: 6px;
            padding: 8px 18px;
            background: var(--accent);
            color: #0a0a0a;
            border: none; border-radius: 20px;
            font-family: 'DM Sans', sans-serif;
            font-size: 13px; font-weight: 600;
            cursor: pointer;
            transition: background .2s, transform .15s;
        }
        .comment-submit:hover { background: var(--accent2); transform: translateY(-1px); }

        /* Login nudge */
        .login-nudge {
            display: flex; align-items: center; gap: 12px;
            padding: 16px 18px; margin-bottom: 24px;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 13px; color: var(--text-muted);
        }
        .login-nudge a { color: var(--accent); text-decoration: none; }
        .login-nudge a:hover { color: var(--accent2); }

        /* Comment list */
        .comment-list { display: flex; flex-direction: column; }
        .comment-item {
            display: flex; gap: 12px;
            padding: 16px 0;
            border-bottom: 1px solid var(--border);
            animation: fadeUp .3s ease both;
        }
        .comment-item:first-child { border-top: 1px solid var(--border); }
        .comment-body { flex: 1; min-width: 0; }
        .comment-meta {
            display: flex; align-items: center; gap: 8px;
            margin-bottom: 6px;
        }
        .comment-author { font-size: 13px; font-weight: 500; color: var(--text); }
        .comment-date { font-size: 11px; color: var(--text-dim); }
        .comment-text {
            font-size: 14px; line-height: 1.7;
            color: var(--text-muted);
        }

        /* ── SIDEBAR ── */
        .sidebar { position: sticky; top: calc(var(--nav-h) + 24px); }
        .sidebar-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 16px;
        }
        .sidebar-label {
            font-size: 11px; text-transform: uppercase;
            letter-spacing: .1em; color: var(--text-dim);
            margin-bottom: 14px;
        }

        /* Author card */
        .author-card-center {
            display: flex; flex-direction: column;
            align-items: center; text-align: center; gap: 10px;
        }
        .author-avatar-lg {
            width: 60px; height: 60px; border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), #8b6b3d);
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; font-weight: 600; color: #0a0a0a;
            overflow: hidden; border: 2px solid #2a2520;
        }
        .author-avatar-lg img { width: 100%; height: 100%; object-fit: cover; }
        .author-card-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 18px; font-weight: 600; color: var(--text);
        }
        .author-card-bio {
            font-size: 12px; color: var(--text-muted);
            line-height: 1.6; font-style: italic;
        }

        .sidebar-cta {
            display: block; text-align: center;
            margin-top: 14px; padding: 9px;
            background: var(--accent); color: #0a0a0a;
            border-radius: 8px; text-decoration: none;
            font-size: 13px; font-weight: 600;
            transition: background .2s;
        }
        .sidebar-cta:hover { background: var(--accent2); }

        .sidebar-text { font-size: 13px; color: var(--text-muted); line-height: 1.65; }

        /* ── TOAST ── */
        .toast {
            position: fixed; bottom: 28px; left: 50%;
            transform: translateX(-50%) translateY(12px);
            background: var(--surface2);
            border: 1px solid var(--border);
            color: var(--text); padding: 10px 20px;
            border-radius: 24px; font-size: 13px;
            opacity: 0; pointer-events: none;
            transition: opacity .25s, transform .25s;
            z-index: 999; white-space: nowrap;
        }
        .toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }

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
            .page-wrap { grid-template-columns: 1fr; padding-top: calc(var(--nav-h) + 20px); }
            .sidebar { display: none; }
            .nav { padding: 0 16px; }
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
        <?php if(isset($_SESSION['user_id'])): ?>
            <a href="index.php" class="nav-icon-btn" title="Feed">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polyline points="15 18 9 12 15 6"/></svg>
            </a>
            <a href="create_post.php" class="nav-create-btn">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Create
            </a>
            <a href="profile.php" class="nav-avatar" title="Profile">
                <?php echo strtoupper(substr($me['username'] ?? 'U', 0, 1)); ?>
            </a>
            <a href="logout.php" class="nav-icon-btn" title="Logout">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            </a>
        <?php else: ?>
            <a href="login.php" class="nav-icon-btn" style="font-size:14px;color:var(--text-muted);">Login</a>
            <a href="register.php" class="nav-create-btn">Join Us</a>
        <?php endif; ?>
    </div>
</nav>

<!-- PAGE -->
<div class="page-wrap">

    <!-- Main post card -->
    <main>
        <article class="post-card">

            <!-- Author header -->
            <div class="card-head">
                <div class="card-author">
                    <div class="author-avatar">
                        <?php if(!empty($post['profile_picture'])): ?>
                            <img src="uploads/profiles/<?php echo htmlspecialchars($post['profile_picture']); ?>" alt="">
                        <?php else: ?>
                            <?php echo strtoupper(mb_substr($post['username'], 0, 1)); ?>
                        <?php endif; ?>
                    </div>
                    <div>
                        <div class="author-name"><?php echo htmlspecialchars($post['username']); ?></div>
                        <div class="author-date"><?php echo date("d M Y", strtotime($post['created_at'])); ?></div>
                    </div>
                </div>
                <span class="card-category"><?php echo htmlspecialchars($post['category']); ?></span>
            </div>

            <!-- Cover image or poetry bg -->
            <?php if(!empty($post['image'])): ?>
                <img src="uploads/posts/<?php echo htmlspecialchars($post['image']); ?>"
                     alt="<?php echo htmlspecialchars($post['title']); ?>"
                     class="post-cover">
            <?php else: ?>
                <div class="post-poem-bg">
                    <?php
                    $snip = htmlspecialchars($post['content']);
                    $snip = mb_strlen($snip) > 200 ? mb_substr($snip, 0, 200) . '…' : $snip;
                    echo nl2br($snip);
                    ?>
                </div>
            <?php endif; ?>

            <!-- Title -->
            <div class="post-title-block">
                <h1 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h1>
            </div>

            <!-- Full content -->
            <div class="post-content">
                <?php echo nl2br(htmlspecialchars($post['content'])); ?>
            </div>

            <!-- Action bar -->
            <div class="card-actions">

                <!-- Like -->
                <?php if(isset($_SESSION['user_id'])): ?>
                    <button
                        class="action-btn like-btn <?php echo $user_liked ? 'liked' : ''; ?>"
                        data-post-id="<?php echo $post['id']; ?>"
                        data-liked="<?php echo $user_liked ? '1' : '0'; ?>"
                        title="<?php echo $user_liked ? 'Unlike' : 'Like'; ?>">
                        <svg width="20" height="20" viewBox="0 0 24 24"
                             fill="<?php echo $user_liked ? 'currentColor' : 'none'; ?>"
                             stroke="currentColor" stroke-width="1.8">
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

                <!-- Comments scroll -->
                <button class="action-btn" onclick="document.getElementById('comments').scrollIntoView({behavior:'smooth'})" title="Comments">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    </svg>
                    <span><?php echo $comment_count; ?></span>
                </button>

                <!-- Share -->
                <button class="action-btn" title="Share"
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

                <!-- Save -->
                <button class="action-btn save-btn"
                    data-post-id="<?php echo $post['id']; ?>"
                    title="Save"
                    onclick="toggleSave(this, '<?php echo $post['id']; ?>', '<?php echo addslashes(htmlspecialchars($post['title'])); ?>')">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>
                    </svg>
                </button>

            </div>

            <!-- Divider -->
            <div class="ornament-divider"><span>✦</span></div>

            <!-- Comments -->
            <div class="comments-wrap" id="comments">
                <h2 class="comments-heading">
                    <?php echo $comment_count > 0
                        ? $comment_count . ' Response' . ($comment_count !== 1 ? 's' : '')
                        : 'Be the first to respond'; ?>
                </h2>

                <?php if(isset($_SESSION['user_id']) && $me): ?>
                    <div class="comment-form-row">
                        <div class="comment-avatar">
                            <?php if(!empty($me['profile_picture'])): ?>
                                <img src="uploads/profiles/<?php echo htmlspecialchars($me['profile_picture']); ?>" alt="">
                            <?php else: ?>
                                <?php echo strtoupper(mb_substr($me['username'], 0, 1)); ?>
                            <?php endif; ?>
                        </div>
                        <form method="POST" class="comment-form">
                            <textarea
                                name="comment"
                                class="comment-textarea"
                                placeholder="Share your thoughts on this piece…"
                                rows="3"
                                required></textarea>
                            <button type="submit" name="add_comment" class="comment-submit">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                    <line x1="22" y1="2" x2="11" y2="13"/>
                                    <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                                </svg>
                                Post
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="login-nudge">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                        </svg>
                        Join the conversation — <a href="login.php">log in</a> or <a href="register.php">create an account</a> to respond.
                    </div>
                <?php endif; ?>

                <?php if($comment_count > 0): ?>
                <div class="comment-list">
                    <?php while($comment = mysqli_fetch_assoc($comments_query)): ?>
                    <div class="comment-item">
                        <div class="comment-avatar">
                            <?php if(!empty($comment['profile_picture'])): ?>
                                <img src="uploads/profiles/<?php echo htmlspecialchars($comment['profile_picture']); ?>" alt="">
                            <?php else: ?>
                                <?php echo strtoupper(mb_substr($comment['username'], 0, 1)); ?>
                            <?php endif; ?>
                        </div>
                        <div class="comment-body">
                            <div class="comment-meta">
                                <span class="comment-author"><?php echo htmlspecialchars($comment['username']); ?></span>
                                <span class="comment-date"><?php echo date("d M Y", strtotime($comment['created_at'])); ?></span>
                            </div>
                            <div class="comment-text">
                                <?php echo nl2br(htmlspecialchars($comment['comment'])); ?>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php endif; ?>
            </div>

        </article>
    </main>

    <!-- Sidebar -->
    <aside class="sidebar">

        <div class="sidebar-card">
            <div class="sidebar-label">About the Author</div>
            <div class="author-card-center">
                <div class="author-avatar-lg">
                    <?php if(!empty($post['profile_picture'])): ?>
                        <img src="uploads/profiles/<?php echo htmlspecialchars($post['profile_picture']); ?>" alt="">
                    <?php else: ?>
                        <?php echo strtoupper(mb_substr($post['username'], 0, 1)); ?>
                    <?php endif; ?>
                </div>
                <div class="author-card-name"><?php echo htmlspecialchars($post['username']); ?></div>
                <?php if(!empty($post['bio'])): ?>
                    <div class="author-card-bio"><?php echo htmlspecialchars($post['bio']); ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="sidebar-card">
            <div class="sidebar-label">Saved</div>
            <div id="saved-list" style="font-size:13px;color:var(--text-muted);">
                <span style="color:var(--text-dim);">Nothing saved yet.</span>
            </div>
        </div>

        <div class="sidebar-card">
            <div class="sidebar-label">Loved this piece?</div>
            <p class="sidebar-text">Discover more poetry, stories and essays on Sahityakar.</p>
            <a href="index.php" class="sidebar-cta">← Back to Feed</a>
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
        <?php if(isset($_SESSION['user_id'])): ?>
            <a href="settings.php">Settings</a> · <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a> · <a href="register.php">Register</a>
        <?php endif; ?>
    </span>
</footer>

<script>
/* ── TOAST ── */
function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 2200);
}

/* ── AJAX LIKE ── */
document.querySelectorAll('.like-btn').forEach(btn => {
    btn.addEventListener('click', async function () {
        const postId  = this.dataset.postId;
        const isLiked = this.dataset.liked === '1';
        const svg     = this.querySelector('svg');
        const countEl = this.querySelector('.like-count');

        // Optimistic update
        if (isLiked) {
            this.classList.remove('liked'); this.dataset.liked = '0';
            svg.setAttribute('fill', 'none');
            countEl.textContent = Math.max(0, parseInt(countEl.textContent) - 1);
        } else {
            this.classList.add('liked'); this.dataset.liked = '1';
            svg.setAttribute('fill', 'currentColor');
            countEl.textContent = parseInt(countEl.textContent) + 1;
        }
        svg.style.transform = 'scale(1.45)';
        setTimeout(() => svg.style.transform = 'scale(1)', 180);

        try {
            const fd = new FormData();
            fd.append('post_id', postId);
            const res  = await fetch('like.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                countEl.textContent = data.count;
                this.dataset.liked  = data.liked ? '1' : '0';
                if (data.liked) { this.classList.add('liked'); svg.setAttribute('fill', 'currentColor'); }
                else            { this.classList.remove('liked'); svg.setAttribute('fill', 'none'); }
            } else if (data.error === 'not_logged_in') {
                window.location.href = 'login.php';
            }
        } catch (err) {
            // Revert on error
            if (isLiked) { this.classList.add('liked'); this.dataset.liked='1'; svg.setAttribute('fill','currentColor'); countEl.textContent=parseInt(countEl.textContent)+1; }
            else         { this.classList.remove('liked'); this.dataset.liked='0'; svg.setAttribute('fill','none'); countEl.textContent=Math.max(0,parseInt(countEl.textContent)-1); }
            showToast('Something went wrong. Try again.');
        }
    });
});

/* ── SAVE (localStorage) ── */
function getSaved() { try { return JSON.parse(localStorage.getItem('sahityakar_saved') || '[]'); } catch(e) { return []; } }
function setSaved(arr) { localStorage.setItem('sahityakar_saved', JSON.stringify(arr)); }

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
        `<div style="padding:6px 0;border-bottom:1px solid var(--border);">
            <a href="post.php?id=${encodeURIComponent(p.id)}"
               style="color:var(--text-muted);text-decoration:none;font-size:12px;line-height:1.4;"
               onmouseover="this.style.color='var(--accent)'"
               onmouseout="this.style.color='var(--text-muted)'">${p.title}</a>
        </div>`
    ).join('') + `<button onclick="clearSaved()" style="margin-top:10px;background:none;border:none;color:var(--text-dim);font-size:11px;cursor:pointer;font-family:'DM Sans',sans-serif;">Clear all</button>`;
}
function clearSaved() {
    setSaved([]);
    document.querySelectorAll('.save-btn').forEach(btn => { btn.classList.remove('saved'); btn.querySelector('svg').setAttribute('fill','none'); });
    renderSavedList();
    showToast('Cleared all saved posts');
}

// Init save state
(function() {
    const ids = getSaved().map(p => p.id);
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
    const url  = window.location.origin + '/' + path;
    const text = `"${title}" by ${author} — Sahityakar`;
    if (navigator.share) { try { await navigator.share({ title, text, url }); } catch(e) {} return; }
    try { await navigator.clipboard.writeText(url); showToast('🔗 Link copied to clipboard'); }
    catch(e) { showToast('Copy: ' + url); }
}
</script>

</body>
</html>