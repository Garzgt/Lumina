<?php
/* --- Control PHP session cookie lifetime --- */
session_set_cookie_params([
    'lifetime' => 0,                 // 0 = expire when browser closes
    'path'     => '/',
    'domain'   => $_SERVER['HTTP_HOST'],
    'secure'   => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();
require_once "config/db.php";

/* --- Optional clean-up: prevent InfinityFree from restoring stale sessions --- */
if (!isset($_COOKIE[session_name()])) {
    // Browser started new session but host reused old data
    $_SESSION = [];
    session_destroy();
}

/* ✅ 1. Attempt auto-login with "remember_me" cookie if session does not exist */
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_me'])) {
    $token = $_COOKIE['remember_me'];

    $stmt = $conn->prepare("SELECT * FROM remember_tokens WHERE token = ? AND expires_at > NOW()");
    $stmt->execute([$token]);
    $remember = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($remember) {
        $user_id = $remember['user_id'];
        $userStmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
        $userStmt->execute([$user_id]);
        $user = $userStmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $_SESSION["user_id"]   = $user["user_id"];
            $_SESSION["full_name"] = $user["full_name"];
            $_SESSION["role"]      = $user["role"];
        }
    }
}

/* ✅ 2. If logged in (session or cookie), redirect by role */
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['role']) {
        case 'admin':
            header("Location: admin/index.php");
            exit;
        case 'teacher':
            header("Location: teacher/index.php");
            exit;
        case 'student':
            header("Location: student/index.php");
            exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LUMINA</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<!-- Bootstrap Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css">
    <!-- Custom Styles (cache-busting) -->
    <link rel="stylesheet" href="Landing Page/index_style.css?v=<?=time()?>">
    <link rel="stylesheet" href="Landing Page/assets/css/loginModal.css?v=<?=time()?>">
    <link rel="stylesheet" href="Landing Page/assets/css/registerModal.css?v=<?=time()?>">
    <link rel="stylesheet" href="admin/css/top25.css">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="Landing Page/assets/img/logo/lumina_icon.png">

    <!-- Meta -->
    <meta name="description" content="LUMINA - Web-Based Academic Achiever Recognition and Ranking System for Pampanga State University">
</head>

<body>

    <!-- Main Content -->
    <div class="container-fluid p-0">
        <!-- Toggle Button -->
        <button class="nav-toggle" id="toggleBtn">
            <span class="hamburger"></span>
        </button>

        <!-- Fixed Navbar -->
        <nav class="lumina-nav nav-hidden" id="luminaNav">
            <a href="#how">How it Works?</a>
            <a href="#qualifications">Qualifications</a>
            <a href="#stats">Stats</a>
            <a href="#about">About</a>
            <a href="#register">Register</a>
        </nav>

        <!-- Intro Section -->
        <section id="register">
            <?php include("Landing Page/HTML/Layer/intro.php"); ?>
        </section>

        <!-- How It Works -->
        <section id="how">
            <?php include("Landing Page/HTML/Layer/howItWorks.php"); ?>
        </section>

        <!-- Qualifications -->
        <section id="qualifications">
            <?php include("Landing Page/HTML/Layer/qualification.php"); ?>
        </section>
        <!-- System Statistics -->
        <section id="stats">
            <?php include("Landing Page/HTML/Layer/stats.php"); ?>
        </section>
        <!-- About-->
        <section id="about">
            <?php include("Landing Page/HTML/Layer/about.php"); ?>
        </section>
        <section>
            <?php include("Landing Page/HTML/Layer/footer.php"); ?>
        </section>
    </div>

    <?php include("Landing Page/HTML/Layer/loginModal.php"); ?>
    <?php include("Landing Page/HTML/Layer/registerModal.php"); ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- JS (cache-busting) -->
    <script src="Landing Page/index_script.js?v=<?=time()?>"></script>
    <script src="Landing Page/index_animation.js?v=<?=time()?>"></script>
    <script src="admin/script/top25.js"></script>

    <?php if (isset($_SESSION['login_error'])): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                let modalEl = document.getElementById('loginModal');
                if (modalEl) {
                    const loginModal = new bootstrap.Modal(modalEl);
                    loginModal.show();
                } else {
                    console.error("loginModal not found!");
                }
            });
        </script>
        <?php unset($_SESSION['login_error']); ?>
    <?php endif; ?>

</body>

</html>