<?php
session_start();
include("db.php");

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$message = "";
$messageType = "";

if(isset($_POST['publish'])){

    $user_id = $_SESSION['user_id'];

    $title    = mysqli_real_escape_string($conn, $_POST['title']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $content  = mysqli_real_escape_string($conn, $_POST['content']);

    $image = "";

    if(!empty($_FILES['image']['name'])){
        $ext        = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed    = ['jpg','jpeg','png','gif','webp'];

       $filename = time() . "_" . basename($_FILES['image']['name']);
if(move_uploaded_file($_FILES['image']['tmp_name'], "uploads/posts/" . $filename)){
    $image = $filename;
}
    }

    $sql = "INSERT INTO posts (user_id, title, category, content, image)
            VALUES ('$user_id','$title','$category','$content','$image')";

    if(mysqli_query($conn, $sql)){
        $message     = "Your creation has been published!";
        $messageType = "success";
    } else {
        $message     = "Something went wrong. Please try again.";
        $messageType = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Post — Sahityakar</title>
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
            <a href="profile.php" class="nav-link">Profile</a>
            <a href="logout.php" class="nav-link nav-link--muted">Logout</a>
        </div>
    </div>
</nav>

<!-- Page Header -->
<div class="page-header">
    <div class="page-header-inner">
        <p class="hero-label">Share your words with the world</p>
        <h1 class="hero-title">Create New Post</h1>
        <div class="hero-rule"></div>
    </div>
</div>

<!-- Form Area -->
<main class="create-container">

    <?php if($message){ ?>
    <div class="alert alert--<?php echo $messageType; ?>">
        <?php if($messageType === 'success'){ ?>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        <?php } else { ?>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <?php } ?>
        <?php echo htmlspecialchars($message); ?>
    </div>
    <?php } ?>

    <div class="create-card">

        <form method="POST" enctype="multipart/form-data" class="create-form" novalidate>

            <!-- Title -->
            <div class="field-group">
                <label class="field-label" for="title">Post Title</label>
                <input
                    type="text"
                    id="title"
                    name="title"
                    class="field-input"
                    placeholder="Give your creation a name…"
                    value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>"
                    required>
            </div>

            <!-- Category -->
            <div class="field-group">
                <label class="field-label" for="category">Category</label>
                <div class="select-wrap">
                    <select id="category" name="category" class="field-input field-select" required>
                        <option value="" disabled <?php echo !isset($_POST['category']) ? 'selected' : ''; ?>>Select a genre…</option>
                        <?php
                        $categories = ['Poetry','Story','Drawing','Quote','Rhyme','Essay'];
                        foreach($categories as $cat){
                            $sel = (isset($_POST['category']) && $_POST['category'] === $cat) ? 'selected' : '';
                            echo "<option value=\"$cat\" $sel>$cat</option>";
                        }
                        ?>
                    </select>
                    <svg class="select-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                </div>
            </div>

            <!-- Content -->
            <div class="field-group field-group--grow">
                <label class="field-label" for="content">Your Creation</label>
                <textarea
                    id="content"
                    name="content"
                    class="field-input field-textarea"
                    placeholder="Write your poetry, story, or thoughts here…"
                    rows="12"
                    required><?php echo isset($_POST['content']) ? htmlspecialchars($_POST['content']) : ''; ?></textarea>
                <span class="field-hint">Let your creativity flow. You can write in Hindi, Urdu, or English.</span>
            </div>

            <!-- Image Upload -->
            <div class="field-group">
                <label class="field-label">Cover Image <span class="field-optional">(optional)</span></label>
                <label class="upload-zone" for="image" id="upload-label">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    <span class="upload-text" id="upload-text">Click to choose an image</span>
                    <span class="upload-sub">JPG, PNG, WEBP · Max 5MB</span>
                    <input type="file" id="image" name="image" class="upload-input" accept="image/*">
                </label>
            </div>

            <!-- Submit -->
            <div class="form-actions">
                <a href="index.php" class="btn-ghost">Cancel</a>
                <button type="submit" name="publish" class="btn-publish">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    Publish Post
                </button>
            </div>

        </form>

    </div>

</main>

<!-- Footer -->
<footer class="site-footer">
    <div class="footer-inner">
        <span class="brand-name">✦ Sahityakar</span>
        <p class="footer-text">© <?php echo date('Y'); ?> Sahityakar. All rights reserved.</p>
    </div>
</footer>

<script>
document.getElementById('image').addEventListener('change', function(){
    const label = document.getElementById('upload-text');
    if(this.files && this.files[0]){
        label.textContent = this.files[0].name;
        document.getElementById('upload-label').classList.add('upload-zone--selected');
    } else {
        label.textContent = 'Click to choose an image';
        document.getElementById('upload-label').classList.remove('upload-zone--selected');
    }
});
</script>

</body>
</html>