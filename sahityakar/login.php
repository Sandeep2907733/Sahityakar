<?php
session_start();
include("db.php");

$message = "";
$message_type = "";

if(isset($_POST['login'])){
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email='$email'";
    $result = mysqli_query($conn, $sql);

    if(mysqli_num_rows($result) == 1){
        $user = mysqli_fetch_assoc($result);
        if(password_verify($password, $user['password'])){
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            header("Location: index.php");
            exit();
        } else {
            $message = "Invalid password. Please try again.";
            $message_type = "error";
        }
    } else {
        $message = "No account found with that email address.";
        $message_type = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In · Sahityakar</title>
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
            <a href="register.php" class="nav-link nav-link--highlight">Register</a>
        </div>
    </div>
</nav>

<!-- ── Page Header ── -->
<div class="page-header">
    <div class="page-header-inner">
        <p class="hero-label">Welcome back</p>
        <h1 class="hero-title" style="font-size: clamp(30px, 4vw, 48px);">Sign in to your account</h1>
        <div class="hero-rule"></div>
    </div>
</div>

<!-- ── Login Form ── -->
<div class="create-container">

    <?php if($message): ?>
    <div class="alert alert--<?php echo $message_type === 'error' ? 'error' : 'success'; ?>">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
        <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>

    <div class="create-card">
        <form class="create-form" method="POST" action="">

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

            <div class="field-group">
                <label class="field-label" for="password">Password</label>
                <input
                    class="field-input"
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Your password"
                    required>
            </div>

            <div class="form-actions">
                <span style="font-family: var(--font-ui); font-size: 13px; color: var(--muted);">
                    Don't have an account?
                    <a href="register.php" style="color: var(--gold); font-weight: 500; text-decoration: none;">Register</a>
                </span>
                <button type="submit" name="login" class="btn-publish">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/>
                    </svg>
                    Sign in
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

</body>
</html>