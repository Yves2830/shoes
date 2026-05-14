<?php
require_once 'language.php'; 
// Database connection for social links
$conn = new mysqli("localhost", "root", "", "asessment");
$social_settings = [];
if (!$conn->connect_error) {
    $result = $conn->query("SELECT setting_key, setting_value FROM site_settings");
    while($row = $result->fetch_assoc()) {
        $social_settings[$row['setting_key']] = $row['setting_value'];
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo get_html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title><?php echo t('about_title'); ?> | Agape & New Creation Worship</title>
    <?php echo language_switcher_css(); ?> 
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --main-blue: #0d47a1;
            --dark-bg: #051937;
            --accent-yellow: #ffeb3b;
            --pure-white: #ffffff;
            --card-shadow: 0 10px 30px rgba(0,0,0,0.5);
            --transition: all 0.3s ease;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: linear-gradient(135deg, var(--dark-bg) 0%, #0a2a4a 100%);
            color: var(--pure-white);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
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
        .nav-bar a:hover { color: var(--accent-yellow); transform: translateY(-2px); background: rgba(255,235,59,0.1); }
        .contact-top-btn {
            background: var(--accent-yellow);
            color: #000 !important;
            padding: clamp(8px, 2vw, 10px) clamp(15px, 4vw, 25px);
            border-radius: 25px;
            font-weight: bold;
            border: 2px solid transparent;
        }
        .contact-top-btn:hover {
            background: transparent;
            color: var(--accent-yellow) !important;
            border-color: var(--accent-yellow);
        }
        .about-container {
            max-width: 1200px;
            width: 90%;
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
        .info-card {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(10px);
            padding: clamp(25px, 5vw, 40px);
            border-radius: 20px;
            border-top: 4px solid var(--accent-yellow);
            box-shadow: var(--card-shadow);
            transition: var(--transition);
            margin-bottom: clamp(20px, 4vw, 30px);
        }
        .info-card:hover { transform: translateY(-5px); border-color: var(--accent-yellow); }
        .info-card h2, .info-card h3 { color: var(--accent-yellow); margin-bottom: 15px; font-size: clamp(22px, 4.5vw, 28px); }
        .info-card p { font-size: clamp(14px, 3.5vw, 16px); line-height: 1.8; opacity: 0.9; }
        .mission-vision-box {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: clamp(20px, 4vw, 30px);
            margin-bottom: clamp(40px, 8vw, 60px);
        }
        .leadership-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: clamp(25px, 5vw, 40px);
            text-align: center;
            margin-top: 20px;
        }
        .leader-card {
            padding: clamp(15px, 3vw, 20px);
            background: rgba(255,255,255,0.05);
            border-radius: 20px;
            transition: var(--transition);
        }
        .leader-card:hover { transform: translateY(-8px); background: rgba(255,255,255,0.1); }
        .leader-img {
            width: clamp(120px, 25vw, 180px);
            height: clamp(120px, 25vw, 180px);
            border-radius: 50%;
            border: 3px solid var(--accent-yellow);
            margin-bottom: 15px;
            object-fit: cover;
            transition: var(--transition);
        }
        .leader-img:hover { transform: scale(1.05); border-width: 4px; }
        .leader-card h4 { font-size: clamp(16px, 4vw, 20px); margin: 10px 0 5px; }
        .leader-card p { color: var(--accent-yellow); font-size: clamp(12px, 3vw, 14px); font-weight: bold; }
        .footer-last {
            background: #000;
            padding: clamp(40px, 8vw, 60px) clamp(15px, 4vw, 20px);
            text-align: center;
            border-top: 5px solid var(--accent-yellow);
            margin-top: clamp(60px, 10vw, 100px);
        }
        .footer-last h2 {
            color: var(--accent-yellow);
            font-size: clamp(20px, 5vw, 28px);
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
        .media-icon-card:hover { transform: translateY(-8px); }
        .media-icon-card img {
            width: clamp(40px, 10vw, 50px);
            height: clamp(40px, 10vw, 50px);
            background: white;
            padding: 8px;
            border-radius: 12px;
            margin-bottom: 10px;
            object-fit: contain;
            transition: var(--transition);
        }
        .media-icon-card img:hover { transform: scale(1.1); }
        .media-icon-card span {
            color: var(--accent-yellow);
            font-size: clamp(10px, 3vw, 12px);
            font-weight: bold;
        }
        @media (max-width: 480px) {
            .nav-bar { gap: 8px; padding: 12px; }
            .nav-bar a { font-size: 10px; padding: 4px 8px; }
            .nav-bar a span { display: none; }
            .nav-bar a i { font-size: 16px; }
            .leadership-grid { grid-template-columns: 1fr; }
        }
        @media (min-width: 481px) and (max-width: 768px) {
            .leadership-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (min-width: 1025px) {
            .leadership-grid { grid-template-columns: repeat(3, 1fr); }
        }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: rgba(255,255,255,0.1); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: var(--accent-yellow); border-radius: 10px; }
        ::selection { background: var(--accent-yellow); color: #000; }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .info-card, .leader-card { animation: fadeInUp 0.6s ease forwards; }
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
    <div class="about-container">
        <div class="info-card">
            <h2><i class="fas fa-church"></i> <?php echo t('our_story'); ?></h2>
            <p><?php echo t('story_text'); ?></p>
        </div>
        <div class="mission-vision-box">
            <div class="info-card">
                <h3><i class="fas fa-eye"></i> <?php echo t('our_vision'); ?></h3>
                <p><?php echo t('vision_text'); ?></p>
            </div>
            <div class="info-card">
                <h3><i class="fas fa-bullseye"></i> <?php echo t('our_mission'); ?></h3>
                <p><?php echo t('mission_text'); ?></p>
            </div>
        </div>
        <h2 class="section-title"><i class="fas fa-users"></i> <?php echo t('leadership'); ?></h2>
        <div class="leadership-grid">
            <?php
            $dataFile = 'leaders.json';
            $leaders = [];
            if (file_exists($dataFile)) {
                $jsonContent = file_get_contents($dataFile);
                $leaders = json_decode($jsonContent, true);
            }
            if (!empty($leaders) && is_array($leaders)):
                foreach ($leaders as $id => $info): 
            ?>
            <div class="leader-card">
                <img src="<?php echo htmlspecialchars($info['image']); ?>?t=<?php echo time(); ?>" alt="<?php echo htmlspecialchars($info['name']); ?>" class="leader-img">
                <h4><?php echo htmlspecialchars($info['name']); ?></h4>
                <p><i class="fas fa-star-of-life"></i> <?php echo htmlspecialchars($info['role']); ?></p>
            </div>
            <?php endforeach; else: ?>
                <div class="info-card text-center"><p><i class="fas fa-info-circle"></i> <?php echo t('no_leaders'); ?></p></div>
            <?php endif; ?>
        </div>
    </div>
    <footer class="footer-last">
        <h2><i class="fas fa-heart"></i> <?php echo t('connect_with_us'); ?></h2>
        <div class="social-media-container">
            <a href="" class="media-icon-card" target="_blank">
                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/a/a5/Instagram_icon.png/600px-Instagram_icon.png" alt="Instagram">
                <span>INSTAGRAM</span>
            </a>
            <a href="" class="media-icon-card" target="_blank">
                <img src="https://upload.wikimedia.org/wikipedia/commons/0/05/Facebook_Logo_2023.png" alt="Facebook">
                <span>FACEBOOK</span>
            </a>
            <a href="" class="media-icon-card" target="_blank">
                <img src="https://upload.wikimedia.org/wikipedia/commons/e/ef/Youtube_logo.png" alt="YouTube">
                <span>YOUTUBE</span>
            </a>
        </div>
        <div>&copy; <?php echo date("Y"); ?> <strong>H.Yves Productions</strong>. <?php echo t('all_rights_reserved'); ?><br><span style="color: var(--accent-yellow); opacity: 0.7; font-size: 11px;"><?php echo t('designed_for_excellence'); ?></span></div>
    </footer>
</body>
</html>