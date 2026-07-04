<?php
session_start();
include("db.php");

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Validate post ID
if(!isset($_GET['id']) || !is_numeric($_GET['id'])){
    header("Location: profile.php");
    exit();
}

$post_id = (int)$_GET['id'];

// Fetch the post — ensure it belongs to the logged-in user
$post_query = mysqli_query($conn,
    "SELECT * FROM posts WHERE id='$post_id' AND user_id='$user_id'"
);

if(mysqli_num_rows($post_query) === 0){
    header("Location: profile.php");
    exit();
}

$post = mysqli_fetch_assoc($post_query);

$success = "";
$error   = "";

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $title    = trim($_POST['title'] ?? '');
    $content  = trim($_POST['content'] ?? '');
    $category = trim($_POST['category'] ?? '');

    if(empty($title) || empty($content) || empty($category)){
        $error = "Title, content and category are required.";
    } else {
        $title    = mysqli_real_escape_string($conn, $title);
        $content  = mysqli_real_escape_string($conn, $content);
        $category = mysqli_real_escape_string($conn, $category);

        // Handle optional new image upload
        $image_sql = "";
        if(!empty($_FILES['image']['name'])){
            $allowed = ['jpg','jpeg','png','gif','webp'];
            $ext     = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

            if(!in_array($ext, $allowed)){
                $error = "Only JPG, PNG, GIF and WEBP images are allowed.";
            } elseif($_FILES['image']['size'] > 5 * 1024 * 1024){
                $error = "Image must be under 5 MB.";
            } else {
                $new_name = uniqid('post_', true) . '.' . $ext;
                $dest     = "uploads/posts/" . $new_name;

                if(move_uploaded_file($_FILES['image']['tmp_name'], $dest)){
                    // Delete old image if it exists
                    if(!empty($post['image']) && file_exists("uploads/posts/" . $post['image'])){
                        unlink("uploads/posts/" . $post['image']);
                    }
                    $image_sql = ", image='$new_name'";
                } else {
                    $error = "Failed to upload image. Check folder permissions.";
                }
            }
        }

        // Remove image if user checked the remove box
        if(empty($error) && isset($_POST['remove_image']) && !empty($post['image'])){
            if(file_exists("uploads/posts/" . $post['image'])){
                unlink("uploads/posts/" . $post['image']);
            }
            $image_sql = ", image=''";
        }

        if(empty($error)){
            $update = mysqli_query($conn,
                "UPDATE posts SET title='$title', content='$content', category='$category' $image_sql WHERE id='$post_id' AND user_id='$user_id'"
            );

            if($update){
                $success = "Post updated successfully.";
                // Refresh post data
                $post_query = mysqli_query($conn, "SELECT * FROM posts WHERE id='$post_id'");
                $post = mysqli_fetch_assoc($post_query);
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}

$categories = ['Poetry','Short Story','Essay','Novel Excerpt','Haiku','Flash Fiction','Prose','Other'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Post — Sahityakar</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Lora:ital,wght@0,400;1,400&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        .form-wrap {
            max-width: 760px;
            margin: 60px auto 80px;
            padding: 0 24px;
        }
        .form-heading {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            color: var(--ink, #1a1a1a);
            margin-bottom: 8px;
        }
        .form-subheading {
            font-family: 'DM Sans', sans-serif;
            font-size: 0.9rem;
            color: #888;
            margin-bottom: 36px;
        }
        .form-card {
            background: #fff;
            border: 1px solid #e8e0d4;
            border-radius: 12px;
            padding: 40px;
        }
        .form-group {
            margin-bottom: 24px;
        }
        .form-label {
            display: block;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.8rem;
            font-weight: 500;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #666;
            margin-bottom: 8px;
        }
        .form-input,
        .form-select,
        .form-textarea {
            width: 100%;
            padding: 12px 16px;
            font-family: 'Lora', serif;
            font-size: 1rem;
            color: #1a1a1a;
            background: #faf8f5;
            border: 1px solid #ddd5c8;
            border-radius: 8px;
            box-sizing: border-box;
            transition: border-color .2s, box-shadow .2s;
            outline: none;
        }
        .form-input:focus,
        .form-select:focus,
        .form-textarea:focus {
            border-color: #b5935a;
            box-shadow: 0 0 0 3px rgba(181,147,90,.12);
        }
        .form-textarea {
            min-height: 320px;
            resize: vertical;
            line-height: 1.75;
        }
        .current-image-wrap {
            margin-bottom: 12px;
        }
        .current-image-wrap img {
            max-width: 100%;
            max-height: 220px;
            border-radius: 8px;
            border: 1px solid #e0d8cc;
            object-fit: cover;
        }
        .current-image-label {
            font-family: 'DM Sans', sans-serif;
            font-size: 0.8rem;
            color: #999;
            margin-bottom: 8px;
            display: block;
        }
        .checkbox-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 10px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem;
            color: #c0392b;
            cursor: pointer;
        }
        .checkbox-row input[type=checkbox] {
            accent-color: #c0392b;
            width: 15px;
            height: 15px;
            cursor: pointer;
        }
        .form-actions {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-top: 32px;
            flex-wrap: wrap;
        }
        .btn-save {
            padding: 13px 32px;
            background: #1a1a1a;
            color: #fff;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem;
            font-weight: 500;
            letter-spacing: .04em;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background .2s, transform .15s;
        }
        .btn-save:hover {
            background: #b5935a;
            transform: translateY(-1px);
        }
        .btn-cancel {
            padding: 13px 24px;
            background: transparent;
            color: #888;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            text-decoration: none;
            transition: border-color .2s, color .2s;
        }
        .btn-cancel:hover {
            border-color: #999;
            color: #444;
        }
        .alert {
            padding: 14px 18px;
            border-radius: 8px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.9rem;
            margin-bottom: 24px;
        }
        .alert--success {
            background: #f0faf4;
            border: 1px solid #a8d5b5;
            color: #2d6a4f;
        }
        .alert--error {
            background: #fff5f5;
            border: 1px solid #f5c6c6;
            color: #c0392b;
        }
    </style>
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
            <a href="profile.php" class="nav-link">Profile</a>
            <a href="logout.php" class="nav-link nav-link--muted">Logout</a>
        </div>
    </div>
</nav>

<div class="form-wrap">
    <h1 class="form-heading">Edit Post</h1>
    <p class="form-subheading">Make changes to your creation below.</p>

    <?php if($success): ?>
        <div class="alert alert--success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    <?php if($error): ?>
        <div class="alert alert--error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="form-card">
        <form method="POST" enctype="multipart/form-data">

            <div class="form-group">
                <label class="form-label" for="title">Title</label>
                <input
                    type="text"
                    id="title"
                    name="title"
                    class="form-input"
                    value="<?php echo htmlspecialchars($post['title']); ?>"
                    required>
            </div>

            <div class="form-group">
                <label class="form-label" for="category">Category</label>
                <select id="category" name="category" class="form-select" required>
                    <?php foreach($categories as $cat): ?>
                        <option value="<?php echo $cat; ?>" <?php echo ($post['category'] === $cat) ? 'selected' : ''; ?>>
                            <?php echo $cat; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="content">Content</label>
                <textarea id="content" name="content" class="form-textarea" required><?php echo htmlspecialchars($post['content']); ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Cover Image</label>

                <?php if(!empty($post['image'])): ?>
                    <span class="current-image-label">Current image:</span>
                    <div class="current-image-wrap">
                        <img src="uploads/posts/<?php echo htmlspecialchars($post['image']); ?>"
                             alt="Current cover image">
                    </div>
                    <label class="checkbox-row">
                        <input type="checkbox" name="remove_image" value="1">
                        Remove current image
                    </label>
                <?php endif; ?>

                <div style="margin-top:12px;">
                    <input type="file" name="image" class="form-input" accept="image/*" style="padding:8px;">
                </div>
                <small style="font-family:'DM Sans',sans-serif;font-size:0.78rem;color:#aaa;margin-top:6px;display:block;">
                    Upload a new image to replace the current one (JPG, PNG, WEBP, GIF — max 5 MB).
                </small>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-save">Save Changes</button>
                <a href="profile.php" class="btn-cancel">Cancel</a>
            </div>

        </form>
    </div>
</div>

<!-- Footer -->
<footer class="site-footer">
    <div class="footer-inner">
        <span class="brand-name">✦ Sahityakar</span>
        <p class="footer-text">© <?php echo date('Y'); ?> Sahityakar. All rights reserved.</p>
    </div>
</footer>

</body>
</html>