<?php
require_once 'language.php'; 
// No session_start() - removed completely

$error = "";
$success = "";

// Handle Master Login - Direct redirect without session
if (isset($_POST['master_login'])) {
    $u = $_POST['username'];
    $p = $_POST['password'];

    if ($u === 'YVES' && $p === '2830yves2006') {
        // Direct redirect to update_picturesofleader.php without session
        header("Location: update_picturesofleader.php");
        exit();
    } else {
        $error = t('access_denied');
    }
}

// Fetch social settings for footer
$conn = new mysqli("localhost", "root", "", "asessment");
$social_settings = [];
if (!$conn->connect_error) {
    $social_result = $conn->query("SELECT setting_key, setting_value FROM site_settings");
    if ($social_result) {
        while($row = $social_result->fetch_assoc()) {
            $social_settings[$row['setting_key']] = $row['setting_value'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="<?php echo get_html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title><?php echo t('master_admin_login'); ?> | New Creation</title>
    <?php echo language_switcher_css(); ?> 
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --main-blue: #0d47a1;
            --dark-bg: #051937;
            --accent-yellow: #ffeb3b;
            --pure-white: #ffffff;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, var(--dark-bg) 0%, #0a2a4a 100%);
            color: var(--pure-white);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            overflow-x: hidden;
        }

        .header-main {
            text-align: center;
            padding: clamp(30px, 8vw, 60px) 20px;
            background: linear-gradient(135deg, var(--main-blue), var(--dark-bg));
        }

        .header-main h1 {
            font-size: clamp(24px, 6vw, 55px);
            color: var(--accent-yellow);
            text-transform: uppercase;
            letter-spacing: clamp(2px, 1vw, 4px);
            text-shadow: 2px 2px 10px rgba(0,0,0,0.5);
        }

        .nav-bar {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: clamp(10px, 3vw, 25px);
            background: rgba(13, 71, 161, 0.95);
            padding: clamp(12px, 4vw, 18px);
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(15px);
            border-bottom: 2px solid var(--accent-yellow);
        }

        .nav-bar a {
            text-decoration: none;
            color: white;
            font-weight: bold;
            font-size: clamp(12px, 3.5vw, 15px);
            transition: var(--transition);
            padding: 5px 10px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .nav-bar a:hover {
            color: var(--accent-yellow);
            transform: translateY(-2px);
            background: rgba(255,235,59,0.1);
        }

        .container {
            max-width: 500px;
            margin: 0 auto;
            padding: clamp(20px, 5vw, 40px);
        }

        .login-card {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(10px);
            border: 2px solid var(--accent-yellow);
            border-radius: 20px;
            padding: clamp(25px, 6vw, 40px);
            transition: var(--transition);
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }

        .login-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.6);
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-header i {
            font-size: clamp(50px, 12vw, 70px);
            color: var(--accent-yellow);
            margin-bottom: 15px;
        }

        .login-header h2 {
            font-size: clamp(22px, 5vw, 28px);
            color: var(--accent-yellow);
        }

        .login-header p {
            font-size: clamp(12px, 3vw, 14px);
            color: rgba(255,255,255,0.7);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: clamp(13px, 3.5vw, 14px);
        }

        .form-group label i {
            margin-right: 8px;
            color: var(--accent-yellow);
        }

        .form-control {
            background: rgba(255,255,255,0.1) !important;
            border: 1px solid rgba(255,255,255,0.2) !important;
            color: white !important;
            border-radius: 12px !important;
            padding: clamp(12px, 3.5vw, 15px) clamp(15px, 4vw, 18px) !important;
            font-size: clamp(14px, 3.5vw, 16px) !important;
            width: 100%;
        }

        .form-control:focus {
            background: rgba(255,255,255,0.15) !important;
            border-color: var(--accent-yellow) !important;
            box-shadow: 0 0 0 3px rgba(255,235,59,0.2);
            outline: none;
        }

        .btn-login {
            background: linear-gradient(105deg, var(--accent-yellow), #fdd835);
            color: #000;
            font-weight: bold;
            border: none;
            border-radius: 12px;
            padding: clamp(12px, 3.5vw, 15px);
            font-size: clamp(14px, 3.5vw, 16px);
            cursor: pointer;
            width: 100%;
            transition: var(--transition);
            margin-top: 10px;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(255,235,59,0.4);
        }

        .alert-error {
            background: rgba(239,68,68,0.2);
            border-left: 4px solid #ef4444;
            border-radius: 12px;
            padding: 12px 18px;
            margin-bottom: 20px;
            color: #ffe4e4;
            font-size: clamp(12px, 3vw, 14px);
        }

        .alert-error i {
            margin-right: 8px;
        }

        .info-text {
            text-align: center;
            margin-top: 20px;
            font-size: clamp(11px, 3vw, 12px);
            color: rgba(255,255,255,0.5);
        }

        .footer-last {
            background: #000;
            padding: clamp(40px, 8vw, 60px) clamp(15px, 4vw, 20px);
            text-align: center;
            border-top: 5px solid var(--accent-yellow);
            margin-top: clamp(60px, 10vw, 100px);
        }

        .footer-last h2 {
            color: var(--accent-yellow);
            font-size: clamp(18px, 5vw, 24px);
            margin-bottom: clamp(20px, 5vw, 30px);
        }

        .social-media-container {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: clamp(20px, 6vw, 40px);
            margin: 30px 0;
        }

        .media-icon-card {
            text-decoration: none;
            display: flex;
            flex-direction: column;
            align-items: center;
            transition: var(--transition);
        }

        .media-icon-card:hover {
            transform: translateY(-8px);
        }

        .media-icon-card img {
            width: clamp(40px, 10vw, 50px);
            height: clamp(40px, 10vw, 50px);
            background: white;
            padding: 8px;
            border-radius: 12px;
            margin-bottom: 8px;
            object-fit: contain;
        }

        .media-icon-card span {
            color: var(--accent-yellow);
            font-size: clamp(10px, 2.5vw, 12px);
            font-weight: bold;
        }

        @media (max-width: 768px) {
            .nav-bar a span {
                display: none;
            }
            .nav-bar a i {
                font-size: 18px;
            }
            .login-card {
                margin: 0 15px;
            }
        }

        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--accent-yellow);
            border-radius: 10px;
        }

        ::selection {
            background: var(--accent-yellow);
            color: #000;
        }
    </style>
</head>
<body>

<header class="header-main">
    <h1>NEW CREATION & AGAPE</h1>
</header>

<nav class="nav-bar">
    <a href="Bhome.php"><i class="fas fa-home"></i> <span><?php echo t('nav_home'); ?></span></a>
    <a href="Babout.php"><i class="fas fa-info-circle"></i> <span><?php echo t('nav_about'); ?></span></a>
    <a href="Bfirst.php"><i class="fas fa-user-check"></i> <span><?php echo t('nav_checking'); ?></span></a>
    <a href="report.php"><i class="fas fa-file-invoice"></i> <span><?php echo t('nav_reports'); ?></span></a>
    <a href="login_yves.php" style="color: var(--accent-yellow);"><i class="fas fa-lock"></i> <span><?php echo t('nav_admin'); ?></span></a>
    <?php echo language_switcher(); ?>
</nav>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-12">
            <div class="login-card">
                <div class="login-header">
                    <i class="fas fa-crown"></i>
                    <h2><?php echo t('master_admin_login'); ?></h2>
                    <p><?php echo t('master_admin_desc'); ?></p>
                </div>

                <?php if($error): ?>
                    <div class="alert-error">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> <?php echo t('username'); ?></label>
                        <input type="text" name="username" class="form-control" placeholder="<?php echo t('enter_username'); ?>" required autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> <?php echo t('master_password'); ?></label>
                        <input type="password" name="password" class="form-control" placeholder="<?php echo t('enter_password'); ?>" required>
                    </div>
                    <button type="submit" name="master_login" class="btn-login">
                        <i class="fas fa-unlock-alt"></i> <?php echo t('unlock_access'); ?>
                    </button>
                </form>

                <div class="info-text">
                    <i class="fas fa-shield-alt"></i> <?php echo t('authorized_access'); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="footer-last">
    <h2><i class="fas fa-link"></i> <?php echo t('official_media_links'); ?></h2>
    <div class="social-media-container">
        <a href="<?php echo htmlspecialchars(isset($social_settings['instagram']) ? $social_settings['instagram'] : '#'); ?>" class="media-icon-card" target="_blank">
            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/a/a5/Instagram_icon.png/600px-Instagram_icon.png" alt="Instagram">
            <span>INSTAGRAM</span>
        </a>
        <a href="<?php echo htmlspecialchars(isset($social_settings['facebook']) ? $social_settings['facebook'] : '#'); ?>" class="media-icon-card" target="_blank">
            <img src="https://upload.wikimedia.org/wikipedia/commons/0/05/Facebook_Logo_2023.png" alt="Facebook">
            <span>FACEBOOK</span>
        </a>
        <a href="<?php echo htmlspecialchars(isset($social_settings['youtube']) ? $social_settings['youtube'] : 'https://www.youtube.com/hashtag/peace_tv_rwanda0789027003'); ?>" class="media-icon-card" target="_blank">
            <img src="https://upload.wikimedia.org/wikipedia/commons/e/ef/Youtube_logo.png" alt="YouTube">
            <span>YOUTUBE CHANNEL</span>
        </a>
    </div>
    <div>
        &copy; <?php echo date("Y"); ?> <strong>H.Yves Productions</strong>. <?php echo t('all_rights_reserved'); ?><br>
        <span style="color: var(--accent-yellow); opacity: 0.7; font-size: 11px;"><?php echo t('designed_for_excellence'); ?></span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    console.log("Master Admin Login Page Ready - No Session Required");
</script>
</body>
</html>