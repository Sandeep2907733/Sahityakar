<?php
include("db.php");

$message = "";
$message_type = "";

if(isset($_POST['register'])){

    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $bio      = mysqli_real_escape_string($conn, $_POST['bio']);
    $favorite_category = mysqli_real_escape_string($conn, $_POST['favorite_category']);

    $profile_picture = "default.png";

    if(!empty($_FILES['profile_picture']['name'])){
        $filename = time() . "_" . basename($_FILES['profile_picture']['name']);
        $target   = "uploads/profiles/" . $filename;
        if(move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target)){
            $profile_picture = $filename;
        }
    }

    $check = mysqli_query($conn, "SELECT id FROM users WHERE email='$email'");

    if(mysqli_num_rows($check) > 0){
        $message      = "An account with that email already exists.";
        $message_type = "error";
    } else {
        $sql = "INSERT INTO users
                    (username, email, password, profile_picture, bio, favorite_category)
                VALUES
                    ('$username','$email','$password','$profile_picture','$bio','$favorite_category')";

        if(mysqli_query($conn, $sql)){
            $message      = "Account created! You can now sign in.";
            $message_type = "success";
        } else {
            $message      = "Something went wrong. Please try again.";
            $message_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account · Sahityakar</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Lora:ital@0;1&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<!-- ── Navbar ── -->
<nav class="navbar">
    <div class="navbar-inner">
        <a class="brand" href="index.php">
            <span class="brand-symbol">✒</span>
            <span class="brand-name">Sahityakar</span>
        </a>
        <div class="nav-links">
            <a href="login.php" class="nav-link nav-link--highlight">Sign in</a>
        </div>
    </div>
</nav>

<!-- ── Page Header ── -->
<div class="page-header">
    <div class="page-header-inner">
        <p class="hero-label">Join the community</p>
        <h1 class="hero-title" style="font-size: clamp(28px, 4vw, 44px);">Create your account</h1>
        <div class="hero-rule"></div>
    </div>
</div>

<!-- ── Register Form ── -->
<div class="create-container">

    <?php if($message): ?>
    <div class="alert alert--<?php echo $message_type; ?>">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="12" cy="12" r="10"/>
            <line x1="12" y1="8" x2="12" y2="12"/>
            <line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
        <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>

    <div class="create-card">
        <form class="create-form" method="POST" enctype="multipart/form-data">

            <!-- Username + Email -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div class="field-group">
                    <label class="field-label" for="username">Username</label>
                    <input
                        class="field-input"
                        type="text"
                        id="username"
                        name="username"
                        placeholder="e.g. kaviraj_42"
                        value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                        required>
                </div>
                <div class="field-group">
                    <label class="field-label" for="email">Email address</label>
                    <input
                        class="field-input"
                        type="email"
                        id="email"
                        name="email"
                        placeholder="you@example.com"
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                        required>
                </div>
            </div>

            <!-- Password -->
            <div class="field-group">
                <label class="field-label" for="password">Password</label>
                <input
                    class="field-input"
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Choose a strong password"
                    required>
                <span class="field-hint">At least 8 characters recommended.</span>
            </div>

            <!-- Bio -->
            <div class="field-group">
                <label class="field-label" for="bio">
                    Bio <span class="field-optional">(optional)</span>
                </label>
                <textarea
                    class="field-input field-textarea"
                    id="bio"
                    name="bio"
                    placeholder="Write something about yourself…"
                ><?php echo isset($_POST['bio']) ? htmlspecialchars($_POST['bio']) : ''; ?></textarea>
            </div>

            <!-- Genre + Profile Picture -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">

                <div class="field-group">
                    <label class="field-label" for="favorite_category">Favourite genre</label>
                    <div class="select-wrap">
                        <select class="field-input field-select" id="favorite_category" name="favorite_category">
                            <?php
                            $categories = ['Poetry','Story','Drawing','Quote','Rhyme','Essay'];
                            foreach($categories as $cat):
                                $sel = (isset($_POST['favorite_category']) && $_POST['favorite_category'] === $cat) ? 'selected' : '';
                            ?>
                            <option value="<?php echo $cat; ?>" <?php echo $sel; ?>><?php echo $cat; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <svg class="select-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </div>
                </div>

                <div class="field-group">
                    <label class="field-label">
                        Profile picture <span class="field-optional">(optional)</span>
                    </label>
                    <label class="upload-zone" id="uploadZone" for="profile_picture">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/>
                        </svg>
                        <span class="upload-text">Click to upload a photo</span>
                        <span class="upload-sub">JPG, PNG or WebP · max 2 MB</span>
                        <span class="upload-filename" id="uploadFilename"></span>
                        <input
                            type="file"
                            class="upload-input"
                            id="profile_picture"
                            name="profile_picture"
                            accept="image/*">
                    </label>
                </div>

            </div>

            <!-- Actions -->
            <div class="form-actions">
                <span style="font-family: var(--font-ui); font-size: 13px; color: var(--muted);">
                    Already have an account?
                    <a href="login.php" style="color: var(--gold); font-weight: 500; text-decoration: none;">Sign in</a>
                </span>
                <button type="submit" name="register" class="btn-publish">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                    </svg>
                    Create account
                </button>
            </div>

        </form>
    </div>

</div>

<!-- ── Footer ── -->
<footer class="site-footer">
    <div class="footer-inner">
        <span class="footer-text">© <?php echo date('Y'); ?> Sahityakar · All rights reserved</span>
        <span class="footer-text">A literary community</span>
    </div>
</footer>

<script>
document.getElementById('profile_picture').addEventListener('change', function () {
    const zone     = document.getElementById('uploadZone');
    const filename = document.getElementById('uploadFilename');
    if (this.files.length) {
        zone.classList.add('upload-zone--selected');
        filename.textContent = this.files[0].name;
    } else {
        zone.classList.remove('upload-zone--selected');
        filename.textContent = '';
    }
});

/* Collapse the two-column grid to one column on narrow screens */
(function () {
    const rows = document.querySelectorAll('[style*="grid-template-columns: 1fr 1fr"]');
    function check () {
        rows.forEach(r => {
            r.style.gridTemplateColumns = window.innerWidth < 600 ? '1fr' : '1fr 1fr';
        });
    }
    window.addEventListener('resize', check);
    check();
})();
</script>

</body>
</html>