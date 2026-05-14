<?php
require_once 'language.php'; 
// session_start(); // REMOVED - language.php already starts the session
include "wifi1.php";

$error = "";
if (isset($_POST['login'])) {
    $u = mysqli_real_escape_string($conn, $_POST['username']);
    $p = mysqli_real_escape_string($conn, $_POST['password']);
    $q = mysqli_query($conn,"SELECT * FROM admins WHERE username='$u' AND password='$p'");
    if (mysqli_num_rows($q)==1){
        $_SESSION['allowed']=true;
        $_SESSION['username']=$u;
        header("Location: update_picturesofleader.php");
        exit();
    } else { $error = t('wrong_credentials'); }
}

// Fetch social links
$social_settings = [];
$social_result = $conn->query("SELECT setting_key, setting_value FROM site_settings");
while($row = $social_result->fetch_assoc()) {
    $social_settings[$row['setting_key']] = $row['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="<?php echo get_html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title><?php echo t('leader_login'); ?> | Agape & New Creation Worship</title>
    <?php echo language_switcher_css(); ?> 
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --main-blue: #0d47a1; --dark-bg: #051937; --accent-yellow: #ffeb3b; --pure-white: #ffffff; --card-shadow: 0 10px 30px rgba(0,0,0,0.5); --transition: all 0.3s ease; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: linear-gradient(135deg, var(--dark-bg) 0%, #0a2a4a 100%); color: var(--pure-white); font-family: 'Segoe UI', sans-serif; min-height: 100vh; overflow-x: hidden; }
        .header-main { text-align: center; padding: clamp(30px, 8vw, 60px) 20px; background: linear-gradient(135deg, var(--main-blue), var(--dark-bg)); }
        .header-main h1 { font-size: clamp(24px, 6vw, 55px); color: var(--accent-yellow); text-transform: uppercase; letter-spacing: clamp(2px, 1vw, 4px); text-shadow: 2px 2px 10px rgba(0,0,0,0.5); }
        .nav-bar { display: flex; justify-content: center; flex-wrap: wrap; gap: clamp(8px, 3vw, 25px); background: rgba(13,71,161,0.95); padding: clamp(12px, 4vw, 18px); position: sticky; top: 0; z-index: 1000; backdrop-filter: blur(15px); border-bottom: 2px solid var(--accent-yellow); }
        .nav-bar a { text-decoration: none; color: white; font-weight: bold; font-size: clamp(11px, 3.5vw, 15px); transition: var(--transition); padding: 5px 10px; border-radius: 8px; display: inline-flex; align-items: center; gap: 6px; }
        .nav-bar a:hover { color: var(--accent-yellow); transform: translateY(-2px); background: rgba(255,235,59,0.1); }
        .login-section { display: flex; justify-content: center; align-items: center; padding: clamp(40px, 10vw, 80px) clamp(15px, 5vw, 20px); min-height: 50vh; }
        .login-card { background: rgba(5,25,55,0.9); backdrop-filter: blur(10px); border: 2px solid var(--accent-yellow); border-radius: clamp(20px, 5vw, 30px); padding: clamp(25px, 6vw, 40px); width: 100%; max-width: 500px; box-shadow: var(--card-shadow); transition: var(--transition); animation: fadeInUp 0.6s ease forwards; }
        .login-card:hover { transform: translateY(-5px); box-shadow: 0 15px 40px rgba(0,0,0,0.6); }
        .login-card h2 { color: var(--accent-yellow); text-align: center; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 10px; font-size: clamp(22px, 5vw, 28px); }
        .login-card p { text-align: center; font-size: clamp(12px, 3vw, 14px); opacity: 0.8; margin-bottom: clamp(20px, 5vw, 35px); }
        .error-message { background: rgba(231,76,60,0.9); color: white; padding: clamp(10px, 3vw, 12px); border-radius: 10px; text-align: center; margin-bottom: 20px; font-size: clamp(12px, 3vw, 14px); animation: shake 0.5s ease; }
        @keyframes shake { 0%,100% { transform: translateX(0); } 25% { transform: translateX(-5px); } 75% { transform: translateX(5px); } }
        .form-group { display: flex; flex-direction: column; margin-bottom: clamp(15px, 4vw, 20px); }
        .form-group label { color: var(--accent-yellow); font-weight: bold; text-transform: uppercase; font-size: clamp(11px, 3vw, 13px); margin-bottom: 8px; letter-spacing: 1px; }
        .form-group input { padding: clamp(12px, 3.5vw, 15px) clamp(15px, 4vw, 18px); border-radius: 12px; border: none; background-color: #e8f0fe; font-size: clamp(14px, 3.5vw, 16px); outline: none; transition: var(--transition); width: 100%; }
        .form-group input:focus { box-shadow: 0 0 0 3px rgba(255,235,59,0.3); transform: scale(1.01); }
        .login-btn { width: 100%; background: var(--accent-yellow); color: #000; border: none; padding: clamp(12px, 3.5vw, 15px); border-radius: 12px; font-weight: bold; font-size: clamp(14px, 3.5vw, 16px); text-transform: uppercase; cursor: pointer; margin-top: 15px; transition: var(--transition); }
        .login-btn:hover { transform: scale(1.02); background: #fdd835; box-shadow: 0 5px 15px rgba(255,235,59,0.3); }
        .return-link { display: block; text-align: center; margin-top: 20px; color: rgba(255,255,255,0.6); text-decoration: none; font-size: clamp(12px, 3vw, 14px); transition: var(--transition); }
        .return-link:hover { color: var(--accent-yellow); transform: translateX(-5px); }
        .footer-last { background: #000; padding: clamp(30px, 8vw, 50px) clamp(15px, 4vw, 20px); text-align: center; border-top: 5px solid var(--accent-yellow); margin-top: clamp(40px, 10vw, 60px); }
        .footer-last h2 { color: var(--accent-yellow); font-size: clamp(18px, 5vw, 24px); margin-bottom: clamp(20px, 5vw, 30px); }
        .social-media-container { display: flex; justify-content: center; flex-wrap: wrap; gap: clamp(20px, 6vw, 40px); margin: 20px 0; }
        .media-icon-card { text-decoration: none; display: flex; flex-direction: column; align-items: center; transition: var(--transition); }
        .media-icon-card:hover { transform: translateY(-8px); }
        .media-icon-card img { width: clamp(40px, 10vw, 55px); height: clamp(40px, 10vw, 55px); background: white; padding: 8px; border-radius: 15px; margin-bottom: 8px; object-fit: contain; }
        .media-icon-card img:hover { transform: scale(1.1); }
        .media-icon-card span { color: var(--accent-yellow); font-size: clamp(10px, 2.5vw, 12px); font-weight: bold; }
        @media (max-width: 480px) { .nav-bar { gap: 5px; padding: 10px; } .nav-bar a { font-size: 10px; padding: 4px 6px; } .nav-bar a span { display: none; } .nav-bar a i { font-size: 16px; } .login-card { padding: 25px; } }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: rgba(255,255,255,0.1); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: var(--accent-yellow); border-radius: 10px; }
        ::selection { background: var(--accent-yellow); color: #000; }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 768px) { button, .nav-bar a, .login-btn, .media-icon-card { min-height: 44px; display: inline-flex; align-items: center; justify-content: center; } input { font-size: 16px !important; } }
    </style>
</head>
<body>
    <header class="header-main"><h1>NEW CREATION & AGAPE</h1></header>
    <nav class="nav-bar">
        <a href="Bhome.php"><i class="fas fa-home"></i> <span><?php echo t('nav_home'); ?></span></a>
        <a href="Babout.php"><i class="fas fa-info-circle"></i> <span><?php echo t('nav_about'); ?></span></a>
        <a href="Bfirst.php"><i class="fas fa-user-check"></i> <span><?php echo t('nav_checking'); ?></span></a>
        <a href="report.php"><i class="fas fa-file-invoice"></i> <span><?php echo t('nav_reports'); ?></span></a>
        <a href="logout.php" style="color: #ff5252;"><i class="fas fa-sign-out-alt"></i> <span><?php echo t('nav_logout'); ?></span></a>
        <?php echo language_switcher(); ?>
    </nav>
    <div class="login-section">
        <div class="login-card">
            <h2><i class="fas fa-lock"></i> <?php echo t('leader_login'); ?></h2>
            <p><?php echo t('access_portal'); ?></p>
            <?php if($error): ?><div class="error-message"><i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?></div><?php endif; ?>
            <form method="POST" action="">
                <div class="form-group"><label><i class="fas fa-user"></i> <?php echo t('username'); ?></label><input type="text" name="username" placeholder="<?php echo t('enter_username'); ?>" required autocomplete="off"></div>
                <div class="form-group"><label><i class="fas fa-key"></i> <?php echo t('password'); ?></label><input type="password" name="password" placeholder="<?php echo t('enter_password'); ?>" required></div>
                <button type="submit" name="login" class="login-btn"><i class="fas fa-sign-in-alt"></i> <?php echo t('login_to_attendance'); ?></button>
            </form>
            <a href="home.php" class="return-link"><i class="fas fa-arrow-left"></i> <?php echo t('return_home'); ?></a>
        </div>
    </div>
    <footer class="footer-last">
        <h2><i class="fas fa-link"></i> <?php echo t('official_media_links'); ?></h2>
        <div class="social-media-container">
            <a href="<?php echo htmlspecialchars(isset($social_settings['instagram']) ? $social_settings['instagram'] : '#'); ?>" class="media-icon-card" target="_blank"><img src="https://upload.wikimedia.org/wikipedia/commons/thumb/a/a5/Instagram_icon.png/600px-Instagram_icon.png" alt="Instagram"><span>INSTAGRAM</span></a>
            <a href="<?php echo htmlspecialchars(isset($social_settings['facebook']) ? $social_settings['facebook'] : '#'); ?>" class="media-icon-card" target="_blank"><img src="https://upload.wikimedia.org/wikipedia/commons/0/05/Facebook_Logo_2023.png" alt="Facebook"><span>FACEBOOK</span></a>
            <a href="<?php echo htmlspecialchars(isset($social_settings['youtube']) ? $social_settings['youtube'] : 'https://www.youtube.com/hashtag/peace_tv_rwanda0789027003'); ?>" class="media-icon-card" target="_blank"><img src="https://upload.wikimedia.org/wikipedia/commons/e/ef/Youtube_logo.png" alt="YouTube"><span>YOUTUBE CHANNEL</span></a>
        </div>
        <div>&copy; <?php echo date("Y"); ?> <strong>H.Yves Productions</strong>. <?php echo t('all_rights_reserved'); ?><br><span style="color: var(--accent-yellow); opacity: 0.7; font-size: 11px;"><?php echo t('designed_for_excellence'); ?></span></div>
    </footer>
</body>
</html>