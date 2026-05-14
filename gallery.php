<?php
require_once 'language.php'; 
// session_start(); // REMOVED - language.php already starts the session

// Database connection
$conn = new mysqli("localhost", "root", "", "asessment");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch social links from site_settings table (same as ab.php)
$social_settings = [];
$social_result = $conn->query("SELECT setting_key, setting_value FROM site_settings");
if ($social_result) {
    while($row = $social_result->fetch_assoc()) {
        $social_settings[$row['setting_key']] = $row['setting_value'];
    }
}

// Fetch gallery images
$sql = "SELECT * FROM church_gallery ORDER BY upload_time DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="<?php echo get_html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title><?php echo t('explore_gallery'); ?> | Agape & New Creation Worship</title>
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
            line-height: 1.6;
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

        .header-main p {
            font-size: clamp(14px, 3.5vw, 18px);
            opacity: 0.9;
            margin-top: 10px;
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

        /* Back Button */
        .back-home {
            background: var(--dark-bg);
            padding: clamp(10px, 3vw, 15px) clamp(15px, 4vw, 25px);
        }
        .back-home a {
            text-decoration: none;
            color: var(--accent-yellow);
            font-weight: bold;
            font-size: clamp(13px, 3.5vw, 16px);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
        }
        .back-home a:hover {
            transform: translateX(-5px);
            color: #fdd835;
        }

        /* ========================================
           GALLERY SECTION - FULLY RESPONSIVE
           ======================================== */
        .gallery-container {
            max-width: 1400px;
            width: 95%;
            margin: clamp(30px, 6vw, 60px) auto;
            padding: 0 clamp(15px, 4vw, 20px);
        }

        .section-title {
            color: var(--accent-yellow);
            text-align: center;
            font-size: clamp(24px, 5vw, 36px);
            margin-bottom: clamp(20px, 5vw, 40px);
            text-transform: uppercase;
            position: relative;
            padding-bottom: 15px;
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

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: clamp(20px, 4vw, 30px);
        }

        .gallery-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 235, 59, 0.2);
            border-radius: 20px;
            overflow: hidden;
            transition: var(--transition);
            cursor: pointer;
        }

        .gallery-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--card-shadow);
            border-color: var(--accent-yellow);
        }

        .gallery-card img {
            width: 100%;
            height: 250px;
            object-fit: cover;
            transition: var(--transition);
        }

        .gallery-card:hover img {
            transform: scale(1.05);
        }

        .image-info {
            padding: clamp(12px, 3vw, 15px);
            text-align: center;
            background: rgba(0, 0, 0, 0.5);
            font-size: clamp(12px, 3vw, 14px);
            color: var(--accent-yellow);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        /* Empty state */
        .empty-gallery {
            text-align: center;
            padding: 60px 20px;
            background: rgba(255,255,255,0.05);
            border-radius: 20px;
            font-size: clamp(16px, 4vw, 18px);
        }

        /* ========================================
           MODAL FOR FULLSCREEN IMAGE
           ======================================== */
        #fullScreenModal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.98);
            align-items: center;
            justify-content: center;
            cursor: zoom-out;
            backdrop-filter: blur(5px);
        }

        .modal-close {
            position: absolute;
            top: 20px;
            right: 35px;
            color: var(--accent-yellow);
            font-size: clamp(40px, 8vw, 50px);
            font-weight: bold;
            cursor: pointer;
            transition: var(--transition);
            z-index: 2001;
        }

        .modal-close:hover {
            transform: scale(1.1);
            color: #fdd835;
        }

        #fullScreenImage {
            max-width: 90%;
            max-height: 90%;
            border: 3px solid var(--accent-yellow);
            border-radius: 10px;
            object-fit: contain;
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
                gap: 8px;
                padding: 10px;
            }
            
            .nav-bar a {
                font-size: 10px;
                padding: 4px 8px;
            }
            
            .nav-bar a span {
                display: none;
            }
            
            .nav-bar a i {
                font-size: 16px;
            }
            
            .gallery-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .gallery-card img {
                height: 200px;
            }
        }
        
        /* Mobile Landscape (481px to 768px) */
        @media (min-width: 481px) and (max-width: 768px) {
            .nav-bar {
                gap: 12px;
                padding: 12px;
            }
            
            .nav-bar a {
                font-size: 12px;
            }
            
            .gallery-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
            }
            
            .gallery-card img {
                height: 200px;
            }
        }
        
        /* Tablets (769px to 1024px) */
        @media (min-width: 769px) and (max-width: 1024px) {
            .gallery-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        
        /* Desktops (1025px and above) */
        @media (min-width: 1025px) {
            .gallery-grid {
                grid-template-columns: repeat(4, 1fr);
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

        .gallery-card {
            animation: fadeInUp 0.6s ease forwards;
        }

        .gallery-card:nth-child(1) { animation-delay: 0.05s; }
        .gallery-card:nth-child(2) { animation-delay: 0.1s; }
        .gallery-card:nth-child(3) { animation-delay: 0.15s; }
        .gallery-card:nth-child(4) { animation-delay: 0.2s; }

        /* ========================================
           PRINT STYLES
           ======================================== */
        @media print {
            .nav-bar, .footer-last, .back-home, .modal-close {
                display: none;
            }
            
            .gallery-card {
                break-inside: avoid;
                border: 1px solid #ddd;
            }
        }

        /* ========================================
           TOUCH-FRIENDLY (Mobile)
           ======================================== */
        @media (max-width: 768px) {
            button, 
            .nav-bar a,
            .media-icon-card,
            .gallery-card {
                min-height: 44px;
            }
            
            .gallery-card {
                min-height: auto;
            }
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
        <a href="report.php"><i class="fas fa-file-invoice"></i> <span><?php echo t('nav_reports'); ?></span></a>
        <?php if(isset($_SESSION['full_name']) || isset($_SESSION['username'])): ?>
            <a href="logout.php" style="color: #ff5252;"><i class="fas fa-sign-out-alt"></i> <span><?php echo t('nav_logout'); ?></span></a>
        <?php else: ?>
            <a href="login.php" style="color: var(--accent-yellow);"><i class="fas fa-sign-in-alt"></i> <span><?php echo t('nav_login'); ?></span></a>
        <?php endif; ?>
        <?php echo language_switcher(); ?>
    </nav>

    <div class="back-home">
        <a href="Bhome.php">
            <i class="fas fa-arrow-left"></i> <?php echo t('back_to_home'); ?>
        </a>
    </div>

    <div class="gallery-container">
        <h2 class="section-title"><i class="fas fa-images"></i> <?php echo t('worship_gallery'); ?></h2>
        
        <div class="gallery-grid">
            <?php
            if ($result && $result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    ?>
                    <div class="gallery-card" onclick="openFullScreen('<?php echo $row['image_path']; ?>')">
                        <img src="<?php echo htmlspecialchars($row['image_path']); ?>" alt="Gallery Image" loading="lazy">
                        <div class="image-info">
                            <i class="fas fa-calendar-alt"></i> 
                            <?php echo date("M d, Y", strtotime($row['upload_time'])); ?>
                        </div>
                    </div>
                    <?php
                }
            } else {
                echo '<div class="empty-gallery">
                    <i class="fas fa-images fa-3x mb-3 opacity-50"></i>
                    <p>' . t('gallery_empty') . '</p>
                </div>';
            }
            ?>
        </div>
    </div>

    <!-- Fullscreen Modal -->
    <div id="fullScreenModal" onclick="closeFullScreen()">
        <span class="modal-close" onclick="event.stopPropagation(); closeFullScreen();">&times;</span>
        <img id="fullScreenImage" src="" alt="Full Screen Image">
    </div>

    <footer class="footer-last">
        <h2><i class="fas fa-heart"></i> <?php echo t('connect_with_us'); ?></h2>
        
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

    <script>
        // Full screen modal functionality
        const modal = document.getElementById("fullScreenModal");
        const fullImg = document.getElementById("fullScreenImage");

        function openFullScreen(imageSrc) {
            modal.style.display = "flex";
            fullImg.src = imageSrc;
            document.body.style.overflow = "hidden";
        }

        function closeFullScreen() {
            modal.style.display = "none";
            document.body.style.overflow = "auto";
        }

        // Close on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modal.style.display === "flex") {
                closeFullScreen();
            }
        });

        // Prevent modal close when clicking on image
        fullImg.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    </script>

</body>
</html>