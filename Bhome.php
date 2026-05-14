<?php
require_once 'language.php'; 
// session_start(); // REMOVED - language.php already starts the session

// Redirect to login if the session is not set
if (!isset($_SESSION['full_name'])) {
    header("Location: login.php");
    exit();
}

// Database connection for fetching settings and videos
$conn = new mysqli("localhost", "root", "", "asessment");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch settings from database (connected to ab.php)
$res = $conn->query("SELECT * FROM site_settings");
$settings = [];
while($row = $res->fetch_assoc()) { 
    $settings[$row['setting_key']] = $row['setting_value']; 
}

// Fetch videos from database
$videoQuery = "SELECT * FROM videos ORDER BY uploaded_at DESC";
$videoResult = $conn->query($videoQuery);
?>
<!DOCTYPE html>
<html lang="<?php echo get_html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Agape & New Creation Worship | Official Site</title>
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
            scroll-behavior: smooth;
        }

        /* ========================================
           TOP NOTIFICATION BAR
           ======================================== */
        #topNotifBar {
            background: var(--accent-yellow);
            color: #000;
            text-align: center;
            padding: 12px;
            font-weight: bold;
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            width: 100%;
            z-index: 2000;
            cursor: pointer;
            box-shadow: 0 2px 10px rgba(0,0,0,0.5);
            animation: slideDown 0.5s ease;
            font-size: clamp(12px, 3.5vw, 14px);
        }

        @keyframes slideDown {
            from { transform: translateY(-100%); }
            to { transform: translateY(0); }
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
            margin: 0;
            text-transform: uppercase;
            letter-spacing: clamp(2px, 1vw, 4px);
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
            position: relative;
        }

        .nav-bar a:hover { 
            color: var(--accent-yellow); 
            transform: translateY(-2px);
            background: rgba(255,235,59,0.1);
        }

        .notif-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #ff5252;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 9px;
            display: none;
        }

        /* ========================================
           BIBLE VERSE SECTION - RESPONSIVE
           ======================================== */
        .verse-grid {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            max-width: 1100px;
            width: 90%;
            margin: 50px auto;
            padding: clamp(25px, 5vw, 40px);
            background: rgba(255, 255, 255, 0.05);
            border-radius: 25px;
            align-items: center;
            text-align: center;
            border-left: 6px solid var(--accent-yellow);
            box-shadow: var(--card-shadow);
        }

        .verse-item { 
            line-height: 1.6; 
            font-size: clamp(14px, 3.5vw, 18px); 
        }

        /* ========================================
           HERO BANNER - DYNAMIC & RESPONSIVE
           ======================================== */
        .hero-banner {
            width: 95%;
            max-width: 1200px;
            height: clamp(300px, 50vw, 500px);
            margin: 20px auto;
            border-radius: 40px;
            background-size: cover;
            background-position: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            border: 2px solid rgba(255, 235, 59, 0.3);
        }

        .hero-title {
            font-size: clamp(28px, 8vw, 65px);
            color: var(--accent-yellow);
            text-shadow: 3px 3px 20px rgba(0,0,0,0.9);
            font-weight: 800;
            text-transform: uppercase;
            text-align: center;
            padding: 0 15px;
        }

        .button-group {
            display: flex;
            gap: clamp(10px, 3vw, 20px);
            margin-top: 30px;
            flex-wrap: wrap;
            justify-content: center;
            padding: 0 15px;
        }

        .custom-btn {
            background: var(--accent-yellow);
            border: none;
            padding: clamp(10px, 3vw, 15px) clamp(15px, 4vw, 35px);
            border-radius: 35px;
            font-weight: bold;
            cursor: pointer;
            font-size: clamp(12px, 3vw, 16px);
            transition: var(--transition);
            box-shadow: 0 5px 20px rgba(0,0,0,0.4);
            text-decoration: none;
            color: #000;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .custom-btn:hover {
            transform: translateY(-3px);
            background: #fdd835;
        }

        /* ========================================
           MINISTRIES SECTION - RESPONSIVE
           ======================================== */
        .ministries-section {
            max-width: 1200px;
            width: 90%;
            margin: 80px auto;
            padding: 0 15px;
        }

        .section-title {
            text-align: center;
            font-size: clamp(28px, 6vw, 42px);
            color: var(--accent-yellow);
            margin-bottom: 50px;
            position: relative;
            padding-bottom: 20px;
        }

        .section-title:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: var(--accent-yellow);
        }

        .row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -12px;
        }

        .col-md-6 {
            flex: 0 0 100%;
            max-width: 100%;
            padding: 0 12px;
        }

        @media (min-width: 768px) {
            .col-md-6 {
                flex: 0 0 50%;
                max-width: 50%;
            }
        }

        .ministry-card {
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            overflow: hidden;
            border: 1px solid rgba(255,235,59,0.2);
            transition: var(--transition);
            height: 100%;
            display: flex;
            flex-direction: column;
            margin-bottom: 20px;
        }

        .ministry-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--card-shadow);
            border-color: var(--accent-yellow);
        }

        .ministry-icon {
            background: linear-gradient(135deg, var(--main-blue), var(--dark-bg));
            padding: clamp(30px, 6vw, 50px);
            text-align: center;
        }

        .ministry-icon i {
            font-size: clamp(50px, 10vw, 80px);
            color: var(--accent-yellow);
        }

        .ministry-content {
            padding: clamp(20px, 5vw, 35px);
            flex: 1;
        }

        .ministry-title {
            color: var(--accent-yellow);
            font-size: clamp(22px, 5vw, 28px);
            margin-bottom: 15px;
            font-weight: bold;
        }

        .ministry-description {
            opacity: 0.9;
            line-height: 1.6;
            margin-bottom: 20px;
            font-size: clamp(13px, 3vw, 15px);
        }

        .ministry-features {
            list-style: none;
            padding: 0;
            margin: 20px 0;
        }

        .ministry-features li {
            padding: 8px 0;
            border-bottom: 1px solid rgba(255,235,59,0.1);
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: clamp(12px, 3vw, 14px);
        }

        .ministry-features li i {
            color: var(--accent-yellow);
            width: 25px;
            font-size: clamp(12px, 3vw, 14px);
        }

        /* ========================================
           SERVICES SECTION - RESPONSIVE
           ======================================== */
        .services-section {
            background: rgba(255,255,255,0.03);
            padding: clamp(40px, 8vw, 80px) 20px;
            margin: 50px 0;
        }

        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: clamp(20px, 4vw, 30px);
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }

        .service-item {
            text-align: center;
            padding: clamp(20px, 5vw, 30px);
            background: rgba(255,255,255,0.05);
            border-radius: 20px;
            transition: var(--transition);
        }

        .service-item:hover {
            background: rgba(255,235,59,0.1);
            transform: translateY(-5px);
        }

        .service-item i {
            font-size: clamp(40px, 8vw, 50px);
            color: var(--accent-yellow);
            margin-bottom: 15px;
        }

        .service-item h4 {
            font-size: clamp(18px, 4vw, 22px);
            margin-bottom: 10px;
        }

        .service-item p {
            opacity: 0.8;
            font-size: clamp(12px, 3vw, 14px);
        }

        /* ========================================
           CHAT SECTION - RESPONSIVE
           ======================================== */
        .chat-container {
            max-width: 600px;
            width: 90%;
            margin: 40px auto;
            background: rgba(0,0,0,0.5);
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid var(--accent-yellow);
        }

        .chat-messages {
            height: 400px;
            overflow-y: auto;
            padding: 15px;
            display: flex;
            flex-direction: column;
        }

        .chat-input-area {
            display: flex;
            padding: 12px;
            background: #051937;
            border-top: 1px solid rgba(255,235,59,0.3);
            gap: 8px;
        }

        .chat-input-area input {
            flex: 1;
            padding: 12px;
            border-radius: 20px;
            border: none;
            outline: none;
            font-size: 14px;
        }

        .chat-input-area button {
            background: var(--accent-yellow);
            border: none;
            cursor: pointer;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: bold;
            transition: var(--transition);
        }

        .chat-input-area button:hover {
            transform: scale(1.02);
            background: #fdd835;
        }

        /* ========================================
           FOOTER - DYNAMIC & RESPONSIVE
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
            letter-spacing: clamp(1px, 2vw, 2px);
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
            
            .verse-grid {
                width: 95%;
                padding: 20px;
            }
            
            .button-group {
                flex-direction: column;
                align-items: center;
            }
            
            .custom-btn {
                width: 100%;
                justify-content: center;
            }
            
            .services-grid {
                grid-template-columns: 1fr;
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
            
            .services-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        /* Tablets (769px to 1024px) */
        @media (min-width: 769px) and (max-width: 1024px) {
            .services-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        /* ========================================
           UTILITY CLASSES
           ======================================== */
        .text-center { text-align: center; }
        .desktop-only { display: inline-block; }
        
        @media (max-width: 768px) {
            .desktop-only { display: none; }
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
           PRINT STYLES
           ======================================== */
        @media print {
            .nav-bar, .footer-last, .chat-container, .button-group {
                display: none;
            }
        }

        /* ========================================
           TOUCH-FRIENDLY (Mobile)
           ======================================== */
        @media (max-width: 768px) {
            button, 
            .nav-bar a,
            .custom-btn,
            .media-icon-card {
                min-height: 44px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
            
            input, textarea {
                font-size: 16px !important;
            }
        }
    </style>
</head>
<body>

<div id="topNotifBar" onclick="scrollToChat()">
    <i class="fas fa-bell"></i> <?php echo t('new_message'); ?>
</div>

<header class="header-main">
    <h1>NEW CREATION & AGAPE</h1>
</header>

<nav class="nav-bar">
    <a href="Bhome.php"><i class="fas fa-home"></i> <span><?php echo t('nav_home'); ?></span></a>
    <a href="Babout.php"><i class="fas fa-info-circle"></i> <span><?php echo t('nav_about'); ?></span></a>
    <a href="Bfirst.php">
        <i class="fas fa-user-check"></i> <span><?php echo t('nav_checking'); ?></span>
        <span id="chatNotif" class="notif-badge">0</span>
    </a>
    <a href="report.php"><i class="fas fa-file-invoice"></i> <span><?php echo t('nav_reports'); ?></span></a>
    <a href="logout.php" style="color: #ff5252;"><i class="fas fa-sign-out-alt"></i> <span><?php echo t('nav_logout'); ?></span></a>
    <?php echo language_switcher(); ?>
</nav>

<div class="verse-grid">
    <div class="verse-item">
        "Show yourself in all respects to be a model of good works... sound speech that cannot be condemned." <br>
        <strong>(Titus 2:7-8)</strong>
    </div>
    <div style="font-size: clamp(30px, 6vw, 40px); color: var(--accent-yellow); padding: 0 15px;" class="desktop-only">|</div>
    <div class="verse-item">
        "Wiyerekane muri byose nk'icyitegererezo cy'imirimo myiza... ni ijambo ryawe ribe rizima ritariho umugayo." <br>
        <strong>(Tito 2:7-8)</strong>
    </div>
</div>

<!-- Dynamic Hero Banner - Connected to ab.php -->
<div class="hero-banner" style="background-image: linear-gradient(rgba(13, 71, 161, 0.4), rgba(5, 25, 55, 0.9)), url('<?php echo isset($settings['hero_image']) && !empty($settings['hero_image']) ? $settings['hero_image'] : 'image.png'; ?>');">
    <div class="hero-title"><?php echo t('welcome_title'); ?></div>
    <div class="button-group">
        <button onclick="window.location.href='gallery.php'" class="custom-btn">
            <i class="fas fa-images"></i> <?php echo t('all_pictures'); ?>
        </button>
        <button onclick="window.location.href='update_gallery.php'" class="custom-btn">
            <i class="fas fa-plus-circle"></i> <?php echo t('add_picture'); ?>
        </button>
        <button onclick="window.location.href='videos.php'" class="custom-btn">
            <i class="fas fa-video"></i> <?php echo t('all_videos'); ?>
        </button>
        <button onclick="window.location.href='upload_video.php'" class="custom-btn">
            <i class="fas fa-upload"></i> <?php echo t('add_video'); ?>
        </button>
    </div>
</div>

<!-- Ministries Section -->
<div class="ministries-section">
    <h2 class="section-title"><?php echo t('our_choirs'); ?></h2>
    <div class="row">
        <!-- Agape Ministry -->
        <div class="col-md-6">
            <div class="ministry-card">
                <div class="ministry-icon">
                    <i class="fas fa-church"></i>
                </div>
                <div class="ministry-content">
                    <h3 class="ministry-title"><?php echo t('agape_choir'); ?> <?php echo t('ministry'); ?></h3>
                    <p class="ministry-description">
                        <?php echo t('agape_description'); ?>
                    </p>
                    <ul class="ministry-features">
                        <li><i class="fas fa-music"></i> <?php echo t('agape_features1'); ?></li>
                        <li><i class="fas fa-calendar-alt"></i> <?php echo t('agape_features2'); ?></li>
                        <li><i class="fas fa-users"></i> <?php echo t('agape_features3'); ?></li>
                        <li><i class="fas fa-microphone-alt"></i> <?php echo t('agape_features4'); ?></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- New Creation Ministry -->
        <div class="col-md-6">
            <div class="ministry-card">
                <div class="ministry-icon">
                    <i class="fas fa-star-of-life"></i>
                </div>
                <div class="ministry-content">
                    <h3 class="ministry-title"><?php echo t('new_creation_worship'); ?></h3>
                    <p class="ministry-description">
                        <?php echo t('new_creation_description'); ?>
                    </p>
                    <ul class="ministry-features">
                        <li><i class="fas fa-guitar"></i> <?php echo t('new_creation_features1'); ?></li>
                        <li><i class="fas fa-calendar-alt"></i> <?php echo t('new_creation_features2'); ?></li>
                        <li><i class="fas fa-hands-praying"></i> <?php echo t('new_creation_features3'); ?></li>
                        <li><i class="fas fa-globe"></i> <?php echo t('new_creation_features4'); ?></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Weekly Services Section -->
<div class="services-section">
    <h2 class="section-title"><?php echo t('weekly_services'); ?></h2>
    <div class="services-grid">
        <div class="service-item">
            <i class="fas fa-praying-hands"></i>
            <h4><?php echo t('sunday_service'); ?></h4>
            <p><?php echo t('sunday_time'); ?><br><?php echo t('sunday_place'); ?></p>
        </div>
        <div class="service-item">
            <i class="fas fa-bible"></i>
            <h4><?php echo t('bible_study'); ?></h4>
            <p><?php echo t('bible_study_time'); ?><br><?php echo t('bible_study_place'); ?></p>
        </div>
        <div class="service-item">
            <i class="fas fa-users"></i>
            <h4><?php echo t('youth_service'); ?></h4>
            <p><?php echo t('youth_time'); ?><br><?php echo t('youth_place'); ?></p>
        </div>
        <div class="service-item">
            <i class="fas fa-pray"></i>
            <h4><?php echo t('prayer_meeting'); ?></h4>
            <p><?php echo t('prayer_time'); ?><br><?php echo t('prayer_place'); ?></p>
        </div>
    </div>
</div>

<!-- Church Chat Section -->
<div class="chat-container" id="churchChat">
    <div style="padding:12px; background:var(--accent-yellow); color:#000; font-weight:bold; border-radius:12px 12px 0 0;">
        <i class="fas fa-comments"></i> <?php echo t('church_chat'); ?> - <?php echo t('welcome_chat'); ?>, <?php echo htmlspecialchars($_SESSION['full_name']); ?>
    </div>
    <div class="chat-messages" id="chatBox">
    </div>
    <form class="chat-input-area" id="chatForm">
        <input type="text" id="msg" placeholder="<?php echo t('type_message'); ?>" required>
        <button type="submit">
            <i class="fas fa-paper-plane"></i> <?php echo t('send'); ?>
        </button>
    </form>
</div>

<!-- Dynamic Footer with Social Links - Connected to ab.php -->
<footer class="footer-last">
    <h2><i class="fas fa-heart"></i> <?php echo t('connect_with_us'); ?></h2>
    
    <div class="social-media-container">
        <?php if(isset($settings['instagram']) && !empty($settings['instagram'])): ?>
            <a href="<?php echo htmlspecialchars($settings['instagram']); ?>" class="media-icon-card" target="_blank">
                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/a/a5/Instagram_icon.png/600px-Instagram_icon.png" alt="Instagram">
                <span>INSTAGRAM</span>
            </a>
        <?php else: ?>
            <div class="media-icon-card" style="opacity: 0.5;">
                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/a/a5/Instagram_icon.png/600px-Instagram_icon.png" alt="Instagram">
                <span><?php echo t('not_set'); ?></span>
            </div>
        <?php endif; ?>

        <?php if(isset($settings['facebook']) && !empty($settings['facebook'])): ?>
            <a href="<?php echo htmlspecialchars($settings['facebook']); ?>" class="media-icon-card" target="_blank">
                <img src="https://upload.wikimedia.org/wikipedia/commons/0/05/Facebook_Logo_2023.png" alt="Facebook">
                <span>FACEBOOK</span>
            </a>
        <?php else: ?>
            <div class="media-icon-card" style="opacity: 0.5;">
                <img src="https://upload.wikimedia.org/wikipedia/commons/0/05/Facebook_Logo_2023.png" alt="Facebook">
                <span><?php echo t('not_set'); ?></span>
            </div>
        <?php endif; ?>

        <?php if(isset($settings['youtube']) && !empty($settings['youtube'])): ?>
            <a href="<?php echo htmlspecialchars($settings['youtube']); ?>" class="media-icon-card" target="_blank">
                <img src="https://upload.wikimedia.org/wikipedia/commons/e/ef/Youtube_logo.png" alt="YouTube">
                <span>YOUTUBE</span>
            </a>
        <?php else: ?>
            <div class="media-icon-card" style="opacity: 0.5;">
                <img src="https://upload.wikimedia.org/wikipedia/commons/e/ef/Youtube_logo.png" alt="YouTube">
                <span><?php echo t('not_set'); ?></span>
            </div>
        <?php endif; ?>
    </div>

    <div>
        &copy; <?php echo date("Y"); ?> <strong>H.Yves Productions</strong>. <?php echo t('all_rights_reserved'); ?> <br>
        <span style="color: var(--accent-yellow); opacity: 0.7; font-size: 11px;"><?php echo t('designed_for_excellence'); ?></span>
    </div>
</footer>

<script>
// --- Chat & Notification Logic ---
let lastMsgCount = 0;
const chatBox = document.getElementById('chatBox');
const chatNotifBadge = document.getElementById('chatNotif');
const topNotifBar = document.getElementById('topNotifBar');

function scrollToChat() {
    document.getElementById('churchChat').scrollIntoView({ behavior: 'smooth' });
    topNotifBar.style.display = 'none';
    chatNotifBadge.style.display = 'none';
}

const chatForm = document.getElementById('chatForm');
chatForm.onsubmit = (e) => {
    e.preventDefault();
    const msgInput = document.getElementById('msg');
    const msg = msgInput.value;
    
    fetch('send_message.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'message=' + encodeURIComponent(msg)
    }).then(() => {
        msgInput.value = '';
        loadMessages();
    });
};

function loadMessages() {
    fetch('get_messages.php')
    .then(res => res.text())
    .then(data => {
        chatBox.innerHTML = data;
        
        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = data;
        const currentCount = tempDiv.getElementsByClassName('message-item').length;

        if (lastMsgCount > 0 && currentCount > lastMsgCount) {
            let newMessages = currentCount - lastMsgCount;
            chatNotifBadge.innerText = newMessages;
            chatNotifBadge.style.display = 'block';
            topNotifBar.style.display = 'block';
        }
        lastMsgCount = currentCount;
        chatBox.scrollTop = chatBox.scrollHeight;
    });
}

chatBox.onclick = () => {
    chatNotifBadge.style.display = 'none';
    topNotifBar.style.display = 'none';
};

setInterval(loadMessages, 3000);
loadMessages();
</script>
</body>
</html>