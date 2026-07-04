<?php
session_start();
include("db.php");

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$user_query = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'");
$user = mysqli_fetch_assoc($user_query);

$post_query = mysqli_query($conn,
    "SELECT * FROM posts WHERE user_id='$user_id' ORDER BY created_at DESC"
);
$total_posts = mysqli_num_rows($post_query);

// Follower / following counts
$followers_query  = mysqli_query($conn, "SELECT COUNT(*) AS total FROM followers WHERE following_id='$user_id'");
$followers_count  = mysqli_fetch_assoc($followers_query)['total'];

$following_query  = mysqli_query($conn, "SELECT COUNT(*) AS total FROM followers WHERE follower_id='$user_id'");
$following_count  = mysqli_fetch_assoc($following_query)['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($user['username']); ?> — Sahityakar</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Lora:ital,wght@0,400;1,400&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <div class="navbar-inner">
        <a href="index.php" class="brand">
            <span class="brand-symbol">✦</span>
            <span class="brand-name">Sahityakar</span>
        </a>
        <div class="nav-links">
            <a href="index.php" class="nav-link">Home</a>
            <a href="create_post.php" class="nav-link nav-link--highlight">+ Create</a>
            <a href="settings.php" class="nav-link">Settings</a>
            <a href="logout.php" class="nav-link nav-link--muted">Logout</a>
        </div>
    </div>
</nav>

<!-- Profile Hero -->
<div class="profile-hero">
    <div class="profile-hero-inner">

        <div class="profile-avatar-wrap">
            <?php if(!empty($user['profile_picture'])){ ?>
                <img
                    src="uploads/profiles/<?php echo htmlspecialchars($user['profile_picture']); ?>"
                    alt="<?php echo htmlspecialchars($user['username']); ?>"
                    class="profile-avatar">
            <?php } else { ?>
                <div class="profile-avatar-initials">
                    <?php echo strtoupper(mb_substr($user['username'], 0, 2)); ?>
                </div>
            <?php } ?>
        </div>

        <div class="profile-info-block">
            <h1 class="profile-name"><?php echo htmlspecialchars($user['username']); ?></h1>
            <p class="profile-email"><?php echo htmlspecialchars($user['email']); ?></p>

            <?php if(!empty($user['bio'])){ ?>
            <p class="profile-bio"><?php echo nl2br(htmlspecialchars($user['bio'])); ?></p>
            <?php } ?>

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

                <?php if(!empty($user['favorite_category'])){ ?>
                <div class="profile-stat-divider"></div>
                <div class="profile-stat">
                    <span class="profile-stat-number"><?php echo htmlspecialchars($user['favorite_category']); ?></span>
                    <span class="profile-stat-label">Favourite Genre</span>
                </div>
                <?php } ?>

            </div>
        </div>

        <a href="settings.php" class="profile-edit-btn">Edit Profile</a>

    </div>
</div>

<!-- Posts Feed -->
<main class="feed-container">
    <div class="feed">

        <div class="feed-section-header">
            <h2 class="feed-section-title">My Creations</h2>
            <span class="feed-section-count"><?php echo $total_posts; ?> post<?php echo $total_posts !== 1 ? 's' : ''; ?></span>
        </div>

        <?php if($total_posts === 0){ ?>
        <div class="empty-state">
            <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
            <p class="empty-state-text">You haven't published anything yet.</p>
            <a href="create_post.php" class="btn-publish" style="text-decoration:none;">Write your first post</a>
        </div>
        <?php } ?>

        <?php
        $index = 0;
        while($post = mysqli_fetch_assoc($post_query)){
        ?>

        <article class="post <?php echo $index === 0 ? 'post--featured' : ''; ?>">

            <?php if(!empty($post['image'])){ ?>
            <div class="post-image-wrap">
                <img
                    src="uploads/posts/<?php echo htmlspecialchars($post['image']); ?>"
                    alt="<?php echo htmlspecialchars($post['title']); ?>"
                    class="post-image">
            </div>
            <?php } ?>

            <div class="post-body">

                <div class="post-meta-top">
                    <span class="category-tag"><?php echo htmlspecialchars($post['category']); ?></span>
                    <span class="post-date"><?php echo date("d M Y", strtotime($post['created_at'])); ?></span>
                </div>

                <h2 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h2>

                <div class="post-excerpt">
                    <?php
                    $content = htmlspecialchars($post['content']);
                    $excerpt = mb_strlen($content) > 280 ? mb_substr($content, 0, 280) . '…' : $content;
                    echo nl2br($excerpt);
                    ?>
                </div>

                <div class="post-footer">
                    <div class="post-actions">
                        <a href="edit_post.php?id=<?php echo $post['id']; ?>" class="action-btn">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            Edit
                        </a>
                        <a href="delete_post.php?id=<?php echo $post['id']; ?>"
                           class="action-btn action-btn--danger"
                           onclick="return confirm('Delete this post?')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                            Delete
                        </a>
                    </div>
                    <a href="post.php?id=<?php echo $post['id']; ?>" class="read-more">
                        Read more
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                    </a>
                </div>

            </div>
        </article>

        <?php $index++; } ?>

    </div>

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-block">
            <h3 class="sidebar-heading">Quick Links</h3>
            <div style="display:flex;flex-direction:column;gap:8px;margin-top:4px;">
                <a href="create_post.php" class="sidebar-nav-link">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    New Post
                </a>
                <a href="settings.php" class="sidebar-nav-link">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    Settings
                </a>
                <a href="index.php" class="sidebar-nav-link">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    Home Feed
                </a>
            </div>
        </div>

        <?php if($total_posts > 0){ ?>
        <div class="sidebar-block sidebar-block--dark">
            <h3 class="sidebar-heading sidebar-heading--light">Your Writing</h3>
            <p class="sidebar-text sidebar-text--light">You've published <strong style="color:var(--gold-light);"><?php echo $total_posts; ?></strong> piece<?php echo $total_posts !== 1 ? 's' : ''; ?>. Keep going.</p>
        </div>
        <?php } ?>
    </aside>

</main>

<!-- Footer -->
<footer class="site-footer">
    <div class="footer-inner">
        <span class="brand-name">✦ Sahityakar</span>
        <p class="footer-text">© <?php echo date('Y'); ?> Sahityakar. All rights reserved.</p>
    </div>
</footer>

</body>
</html>