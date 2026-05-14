<?php
require_once 'language.php'; 
// session_start(); // REMOVED - language.php already starts the session
$conn = new mysqli("localhost", "root", "", "asessment");

// Fetch social links from site_settings table (same as ab.php)
$social_settings = [];
$social_result = $conn->query("SELECT setting_key, setting_value FROM site_settings");
if ($social_result) {
    while($row = $social_result->fetch_assoc()) {
        $social_settings[$row['setting_key']] = $row['setting_value'];
    }
}

$error = "";
if($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = isset($_POST['user_id']) ? $_POST['user_id'] : '';
    $full_name = isset($_POST['full_name']) ? $_POST['full_name'] : '';

    $stmt = $conn->prepare("SELECT id, first_name FROM people WHERE id = ?");
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user_data = $result->fetch_assoc()) {
        if (strtolower($user_data['first_name']) == strtolower($full_name)) {
            $_SESSION['user_id'] = $user_data['id'];
            $_SESSION['full_name'] = $user_data['first_name'];
            header("Location: Bhome.php");
            exit();
        } else {
            $error = t('name_mismatch');
        }
    } else {
        $error = t('id_not_found');
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo get_html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title><?php echo t('member_login'); ?> | Agape & New Creation Worship</title>
    <?php echo language_switcher_css(); ?> 
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        /* ========================================
           CSS VARIABLES & RESET
           ======================================== */
        :root {
            --main-blue: #0d47a1;
            --dark-bg: #051937;
            --accent-yellow: #ffeb3b;
            --pure-white: #ffffff;
            --card-shadow: 0 10px 30px rgba(0,0,0,0.5);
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

        /* ========================================
           HEADER & NAVIGATION - RESPONSIVE
           ======================================== */
        .header-main {
            text-align: center;
            padding: clamp(30px, 8vw, 60px) 20px;
            background: linear-gradient(135deg, var(--main-blue), var(--dark-bg));
            position: relative;
        }

        .header-main h1 {
            font-size: clamp(24px, 6vw, 55px);
            color: var(--accent-yellow);
            text-transform: uppercase;
            letter-spacing: clamp(2px, 1vw, 4px);
            margin: 0;
            text-shadow: 2px 2px 10px rgba(0,0,0,0.5);
        }

        .nav-bar {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: clamp(8px, 3vw, 25px);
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
            font-size: clamp(11px, 3.5vw, 15px);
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

        /* Login Button in Nav */
        .contact-top-btn {
            background: var(--accent-yellow);
            color: #000 !important;
            padding: clamp(6px, 2vw, 8px) clamp(12px, 4vw, 20px);
            border-radius: 25px;
            text-decoration: none;
            font-weight: bold;
            font-size: clamp(11px, 3vw, 14px);
            transition: var(--transition);
            border: 2px solid transparent;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }

        .contact-top-btn:hover {
            background: transparent;
            color: var(--accent-yellow) !important;
            border-color: var(--accent-yellow);
            transform: translateY(-2px);
        }

        /* ========================================
           LOGIN SECTION - FULLY RESPONSIVE
           ======================================== */
        .login-section {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: clamp(40px, 10vw, 80px) clamp(15px, 5vw, 20px);
            min-height: 50vh;
        }

        .login-card {
            background: rgba(5, 25, 55, 0.9);
            backdrop-filter: blur(10px);
            border: 2px solid var(--accent-yellow);
            border-radius: clamp(20px, 5vw, 30px);
            padding: clamp(25px, 6vw, 40px);
            width: 100%;
            max-width: 450px;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
            animation: fadeInUp 0.6s ease forwards;
        }

        .login-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.6);
        }

        .login-card h2 {
            color: var(--accent-yellow);
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 10px;
            font-size: clamp(22px, 5vw, 28px);
        }

        .login-card p {
            text-align: center;
            font-size: clamp(12px, 3vw, 14px);
            opacity: 0.8;
            margin-bottom: clamp(20px, 5vw, 30px);
        }

        /* Error message */
        .error-message {
            background: rgba(231, 76, 60, 0.9);
            color: white;
            padding: clamp(10px, 3vw, 12px);
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
            font-size: clamp(12px, 3vw, 14px);
            animation: shake 0.5s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        /* ========================================
           FORM ELEMENTS - RESPONSIVE
           ======================================== */
        .form-group {
            display: flex;
            flex-direction: column;
            margin-bottom: clamp(15px, 4vw, 20px);
        }

        .form-group label {
            color: var(--accent-yellow);
            font-weight: bold;
            text-transform: uppercase;
            font-size: clamp(11px, 3vw, 13px);
            margin-bottom: 8px;
            letter-spacing: 1px;
        }

        .form-group input {
            padding: clamp(12px, 3.5vw, 15px) clamp(15px, 4vw, 18px);
            border-radius: 12px;
            border: none;
            background-color: #e8f0fe;
            font-size: clamp(14px, 3.5vw, 16px);
            outline: none;
            transition: var(--transition);
            width: 100%;
            color: #333;
        }

        .form-group input:focus {
            box-shadow: 0 0 0 3px rgba(255,235,59,0.3);
            transform: scale(1.01);
        }

        .form-group input::placeholder {
            color: #999;
        }

        /* ========================================
           BUTTON STYLES
           ======================================== */
        .login-btn {
            width: 100%;
            background: var(--accent-yellow);
            color: #000;
            border: none;
            padding: clamp(12px, 3.5vw, 15px);
            border-radius: 12px;
            font-weight: bold;
            font-size: clamp(14px, 3.5vw, 16px);
            text-transform: uppercase;
            cursor: pointer;
            margin-top: 15px;
            transition: var(--transition);
        }

        .login-btn:hover {
            transform: scale(1.02);
            background: #fdd835;
            box-shadow: 0 5px 15px rgba(255, 235, 59, 0.3);
        }

        .login-btn:active {
            transform: scale(0.98);
        }

        /* Return to Home link */
        .return-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: rgba(255,255,255,0.6);
            text-decoration: none;
            font-size: clamp(12px, 3vw, 14px);
            transition: var(--transition);
        }

        .return-link:hover {
            color: var(--accent-yellow);
            transform: translateX(-5px);
        }

        .info-note {
            font-size: 11px;
            text-align: center;
            margin-top: 20px;
            opacity: 0.6;
        }

        /* ========================================
           FOOTER - FULLY RESPONSIVE (SOCIAL LINKS)
           ======================================== */
        .footer-last {
            background: #000;
            padding: clamp(40px, 8vw, 60px) clamp(15px, 4vw, 20px);
            text-align: center;
            border-top: 5px solid var(--accent-yellow);
            margin-top: clamp(60px, 10vw, 100px);
        }

        .footer-last h2 {
            color: var(--accent-yellow);
            letter-spacing: clamp(1px, 2vw, 3px);
            margin-bottom: clamp(20px, 5vw, 30px);
            font-size: clamp(18px, 5vw, 24px);
        }

        .social-media-container {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: clamp(20px, 6vw, 40px);
            margin: 20px 0;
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
            width: clamp(40px, 10vw, 55px);
            height: clamp(40px, 10vw, 55px);
            background: white;
            padding: 8px;
            border-radius: 15px;
            margin-bottom: 8px;
            object-fit: contain;
            transition: var(--transition);
        }

        .media-icon-card img:hover {
            transform: scale(1.1);
        }

        .media-icon-card span {
            color: var(--accent-yellow);
            font-size: clamp(10px, 2.5vw, 12px);
            font-weight: bold;
        }

        .footer-last div:last-child {
            margin-top: clamp(30px, 6vw, 40px);
            color: #777;
            font-size: clamp(11px, 3vw, 13px);
        }

        /* ========================================
           RESPONSIVE BREAKPOINTS
           ======================================== */
        
        /* Mobile Devices (up to 480px) */
        @media (max-width: 480px) {
            .nav-bar {
                gap: 5px;
                padding: 10px;
            }
            
            .nav-bar a {
                font-size: 10px;
                padding: 4px 6px;
            }
            
            .nav-bar a span {
                display: none;
            }
            
            .nav-bar a i {
                font-size: 16px;
            }
            
            .login-card {
                padding: 25px;
            }
            
            .form-group {
                margin-bottom: 15px;
            }
        }
        
        /* Mobile Landscape (481px to 768px) */
        @media (min-width: 481px) and (max-width: 768px) {
            .nav-bar {
                gap: 10px;
                padding: 12px;
            }
            
            .nav-bar a {
                font-size: 12px;
            }
        }
        
        /* Tablets (769px to 1024px) */
        @media (min-width: 769px) and (max-width: 1024px) {
            .login-card {
                max-width: 450px;
            }
        }

        /* ========================================
           UTILITY CLASSES
           ======================================== */
        .text-center {
            text-align: center;
        }
        
        .mt-2 {
            margin-top: 0.5rem;
        }
        
        .mb-3 {
            margin-bottom: 1rem;
        }

        /* ========================================
           SCROLLBAR STYLING
           ======================================== */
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

        ::-webkit-scrollbar-thumb:hover {
            background: #fdd835;
        }

        /* ========================================
           SELECTION STYLING
           ======================================== */
        ::selection {
            background: var(--accent-yellow);
            color: #000;
        }

        /* ========================================
           ANIMATIONS
           ======================================== */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* ========================================
           PRINT STYLES
           ======================================== */
        @media print {
            .nav-bar, .footer-last, .login-btn, .return-link {
                display: none;
            }
            
            .login-card {
                border: 1px solid #ddd;
                background: white;
                color: black;
            }
        }

        /* ========================================
           TOUCH-FRIENDLY (Mobile)
           ======================================== */
        @media (max-width: 768px) {
            button, 
            .nav-bar a,
            .login-btn,
            .media-icon-card,
            .contact-top-btn {
                min-height: 44px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
            
            input {
                font-size: 16px !important;
            }
        }
    </style>
</head>
<body>

    <header class="header-main">
        <h1>NEW CREATION & AGAPE</h1>
    </header>

    <nav class="nav-bar">
        <a href="home.php"><i class="fas fa-home"></i> <span><?php echo t('nav_home'); ?></span></a>
        <a href="about.php"><i class="fas fa-info-circle"></i> <span><?php echo t('nav_about'); ?></span></a>
        <a href="first.php"><i class="fas fa-user-check"></i> <span><?php echo t('nav_checking'); ?></span></a>
        <a href="login.php" class="contact-top-btn"><i class="fas fa-sign-in-alt"></i> <span><?php echo t('nav_login'); ?></span></a>
        <?php echo language_switcher(); ?>
    </nav>

    <div class="login-section">
        <div class="login-card">
            <h2><i class="fas fa-user-lock"></i> <?php echo t('member_login'); ?></h2>
            <p><?php echo t('access_account'); ?></p>
            
            <?php if(isset($error) && !empty($error)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label><i class="fas fa-id-card"></i> <?php echo t('id_number'); ?></label>
                    <input type="text" name="user_id" placeholder="<?php echo t('enter_id'); ?>" required autocomplete="off">
                </div>

                <div class="form-group">
                    <label><i class="fas fa-user"></i> <?php echo t('full_name'); ?></label>
                    <input type="text" name="full_name" placeholder="<?php echo t('enter_full_name'); ?>" required autocomplete="off">
                </div>

                <button type="submit" name="login" class="login-btn">
                    <i class="fas fa-sign-in-alt"></i> <?php echo t('login_to_chat'); ?>
                </button>
            </form>

            <a href="home.php" class="return-link">
                <i class="fas fa-arrow-left"></i> <?php echo t('return_home'); ?>
            </a>
            
            <p class="info-note">
                <i class="fas fa-info-circle"></i> <?php echo t('only_registered'); ?>
            </p>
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
            &copy; <?php echo date("Y"); ?> <strong>H.Yves Productions</strong>. <?php echo t('all_rights_reserved'); ?> <br>
            <span style="color: var(--accent-yellow); opacity: 0.7; font-size: 11px;"><?php echo t('designed_for_excellence'); ?></span>
        </div>
    </footer>

</body>
</html>