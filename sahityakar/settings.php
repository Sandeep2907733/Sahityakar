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

$message = "";
$messageType = "";

if(isset($_POST['update'])){

    $username          = mysqli_real_escape_string($conn, $_POST['username']);
    $email             = mysqli_real_escape_string($conn, $_POST['email']);
    $bio               = mysqli_real_escape_string($conn, $_POST['bio']);
    $favorite_category = mysqli_real_escape_string($conn, $_POST['favorite_category']);
    $profile_picture   = $user['profile_picture'];

    if(!empty($_FILES['profile_picture']['name'])){
        $ext     = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp'];
        if(in_array($ext, $allowed)){
            $profile_picture = time() . "_" . basename($_FILES['profile_picture']['name']);
            move_uploaded_file($_FILES['profile_picture']['tmp_name'], "uploads/profiles/" . $profile_picture);
        }
    }

    $update = mysqli_query($conn,
        "UPDATE users SET
         username='$username',
         email='$email',
         bio='$bio',
         favorite_category='$favorite_category',
         profile_picture='$profile_picture'
         WHERE id='$user_id'"
    );

    if($update){
        $_SESSION['username'] = $username;
        $message     = "Your profile has been updated successfully.";
        $messageType = "success";
        $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'"));
    } else {
        $message     = "Something went wrong. Please try again.";
        $messageType = "error";
    }
}

$categories = ['Poetry','Story','Drawing','Quote','Rhyme','Essay'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings — Sahityakar</title>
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
            <a href="create_post.php" class="nav-link nav-link--highlight">+ Create</a>
            <a href="logout.php" class="nav-link nav-link--muted">Logout</a>
        </div>
    </div>
</nav>

<!-- Page Header -->
<div class="page-header">
    <div class="page-header-inner">
        <p class="hero-label">Manage your account</p>
        <h1 class="hero-title">Settings</h1>
        <div class="hero-rule"></div>
    </div>
</div>

<!-- Settings Layout -->
<main class="settings-container">

    <!-- Left: Nav -->
    <aside class="settings-nav">
        <a href="#profile-section" class="settings-nav-item settings-nav-item--active">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Profile
        </a>
        <a href="#preferences-section" class="settings-nav-item">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            Preferences
        </a>
    </aside>

    <!-- Right: Form -->
    <div class="settings-content">

        <?php if($message){ ?>
        <div class="alert alert--<?php echo $messageType; ?>">
            <?php if($messageType === 'success'){ ?>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            <?php } else { ?>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <?php } ?>
            <?php echo htmlspecialchars($message); ?>
        </div>
        <?php } ?>

        <form method="POST" enctype="multipart/form-data" class="settings-form" novalidate>

            <!-- Profile Section -->
            <section class="settings-card" id="profile-section">
                <div class="settings-card-header">
                    <h2 class="settings-card-title">Profile Information</h2>
                    <p class="settings-card-desc">How you appear to other readers and writers.</p>
                </div>

                <!-- Avatar -->
                <div class="avatar-row">
                    <div class="avatar-preview-wrap">
                        <?php if(!empty($user['profile_picture'])){ ?>
                            <img
                                src="uploads/profiles/<?php echo htmlspecialchars($user['profile_picture']); ?>"
                                alt="Profile picture"
                                class="avatar-preview"
                                id="avatar-preview">
                        <?php } else { ?>
                            <div class="avatar-preview avatar-preview--initials" id="avatar-initials">
                                <?php echo strtoupper(mb_substr($user['username'], 0, 2)); ?>
                            </div>
                        <?php } ?>
                    </div>
                    <div class="avatar-upload-info">
                        <label for="profile_picture" class="avatar-upload-btn">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            Change Photo
                        </label>
                        <input type="file" id="profile_picture" name="profile_picture" class="upload-input" accept="image/*">
                        <p class="avatar-upload-hint">JPG, PNG or WEBP · Recommended 200×200px</p>
                        <p class="avatar-filename" id="avatar-filename"></p>
                    </div>
                </div>

                <div class="settings-fields">
                    <!-- Username -->
                    <div class="field-group">
                        <label class="field-label" for="username">Username</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            class="field-input"
                            value="<?php echo htmlspecialchars($user['username']); ?>"
                            required>
                    </div>

                    <!-- Email -->
                    <div class="field-group">
                        <label class="field-label" for="email">Email Address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="field-input"
                            value="<?php echo htmlspecialchars($user['email']); ?>"
                            required>
                    </div>

                    <!-- Bio -->
                    <div class="field-group">
                        <label class="field-label" for="bio">Bio <span class="field-optional">(optional)</span></label>
                        <textarea
                            id="bio"
                            name="bio"
                            class="field-input field-textarea"
                            rows="4"
                            placeholder="Tell readers a little about yourself…"><?php echo htmlspecialchars($user['bio']); ?></textarea>
                        <span class="field-hint">A short note about your writing, city, or inspirations.</span>
                    </div>
                </div>
            </section>

            <!-- Preferences Section -->
            <section class="settings-card" id="preferences-section">
                <div class="settings-card-header">
                    <h2 class="settings-card-title">Preferences</h2>
                    <p class="settings-card-desc">Personalise your Sahityakar experience.</p>
                </div>

                <div class="settings-fields">
                    <div class="field-group">
                        <label class="field-label" for="favorite_category">Favourite Genre</label>
                        <div class="select-wrap">
                            <select id="favorite_category" name="favorite_category" class="field-input field-select">
                                <?php foreach($categories as $cat){ ?>
                                <option value="<?php echo $cat; ?>" <?php echo ($user['favorite_category'] === $cat) ? 'selected' : ''; ?>>
                                    <?php echo $cat; ?>
                                </option>
                                <?php } ?>
                            </select>
                            <svg class="select-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                        </div>
                        <span class="field-hint">Used to personalise your feed and profile badge.</span>
                    </div>
                </div>
            </section>

            <!-- Actions -->
            <div class="form-actions">
                <a href="profile.php" class="btn-ghost">Cancel</a>
                <button type="submit" name="update" class="btn-publish">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                    Save Changes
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
document.getElementById('profile_picture').addEventListener('change', function(){
    const file = this.files[0];
    if(!file) return;
    document.getElementById('avatar-filename').textContent = file.name;
    const reader = new FileReader();
    reader.onload = function(e){
        const existing = document.getElementById('avatar-preview');
        const initials = document.getElementById('avatar-initials');
        if(existing){
            existing.src = e.target.result;
        } else if(initials){
            const img = document.createElement('img');
            img.src = e.target.result;
            img.className = 'avatar-preview';
            img.id = 'avatar-preview';
            img.alt = 'Profile picture';
            initials.replaceWith(img);
        }
    };
    reader.readAsDataURL(file);
});

document.querySelectorAll('.settings-nav-item').forEach(link => {
    link.addEventListener('click', function(){
        document.querySelectorAll('.settings-nav-item').forEach(l => l.classList.remove('settings-nav-item--active'));
        this.classList.add('settings-nav-item--active');
    });
});
</script>

</body>
</html>