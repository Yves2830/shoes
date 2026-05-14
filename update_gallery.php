<?php
require_once 'language.php'; 
// session_start(); // REMOVED - language.php already starts the session

$conn = new mysqli("localhost", "root", "", "asessment");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create social_links table if it doesn't exist (THIS FIXES YOUR ERROR)
$conn->query("CREATE TABLE IF NOT EXISTS social_links (
    id INT PRIMARY KEY AUTO_INCREMENT,
    platform VARCHAR(50) UNIQUE NOT NULL,
    url VARCHAR(255) NOT NULL
)");

// Insert default social links if table is empty
$check = $conn->query("SELECT COUNT(*) as count FROM social_links");
if ($check) {
    $row = $check->fetch_assoc();
    if ($row['count'] == 0) {
        $conn->query("INSERT INTO social_links (platform, url) VALUES 
            ('facebook', '#'),
            ('instagram', '#'),
            ('youtube', '#')");
    }
}

// Handle Image Upload
if (isset($_POST['upload_image'])) {
    $target_dir = "uploads/";
    if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
    
    $filename = time() . "_" . basename($_FILES["image"]["name"]);
    $target_file = $target_dir . $filename;
    
    if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
        $conn->query("INSERT INTO church_gallery (image_path) VALUES ('$target_file')");
        $msg = t('image_uploaded');
        $msg_type = "success";
    } else {
        $msg = t('image_upload_failed');
        $msg_type = "danger";
    }
}

// Handle Delete Image
if (isset($_POST['delete_image'])) {
    $image_id = $_POST['image_id'];
    $img_query = $conn->query("SELECT image_path FROM church_gallery WHERE id = '$image_id'");
    $img_row = $img_query->fetch_assoc();
    if ($img_row && file_exists($img_row['image_path'])) {
        unlink($img_row['image_path']);
    }
    $conn->query("DELETE FROM church_gallery WHERE id = '$image_id'");
    $msg = t('image_deleted');
    $msg_type = "success";
}

// Handle Links Update
if (isset($_POST['update_links'])) {
    foreach ($_POST['links'] as $platform => $url) {
        $url = mysqli_real_escape_string($conn, $url);
        $conn->query("UPDATE social_links SET url='$url' WHERE platform='$platform'");
    }
    $msg = t('social_links_updated');
    $msg_type = "success";
}

// Fetch current links
$links_res = $conn->query("SELECT * FROM social_links");
$current_links = [];
if ($links_res) {
    while($row = $links_res->fetch_assoc()) { 
        $current_links[$row['platform']] = $row['url']; 
    }
}

// Fetch gallery images
$gallery_query = $conn->query("SELECT * FROM church_gallery ORDER BY id DESC");
$has_images = $gallery_query && $gallery_query->num_rows > 0;

// Fetch social settings for footer
$social_settings = [];
$social_result = $conn->query("SELECT setting_key, setting_value FROM site_settings");
if ($social_result) {
    while($row = $social_result->fetch_assoc()) {
        $social_settings[$row['setting_key']] = $row['setting_value'];
    }
}
?>

<!DOCTYPE html>
<html lang="<?php echo get_html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title><?php echo t('update_gallery_title'); ?> | <?php echo t('admin_panel'); ?></title>
    <?php echo language_switcher_css(); ?> 
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --main-blue: #0d47a1;
            --dark-bg: #051937;
            --accent-yellow: #ffeb3b;
            --pure-white: #ffffff;
            --danger-red: #ef4444;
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
            max-width: 1400px;
            margin: 0 auto;
            padding: clamp(15px, 4vw, 25px);
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid rgba(255,235,59,0.3);
            position: relative;
        }
        
        .page-header h2 {
            font-size: clamp(24px, 6vw, 36px);
            color: var(--accent-yellow);
        }
        
        .page-header p {
            font-size: clamp(12px, 3vw, 14px);
            color: rgba(255,255,255,0.7);
        }
        
        .back-button-container {
            position: absolute;
            top: 0;
            right: 0;
        }
        
        .btn-back {
            background: rgba(255,255,255,0.1);
            border: 1px solid var(--accent-yellow);
            color: var(--accent-yellow);
            border-radius: 2rem;
            padding: 0.5rem 1.2rem;
            font-size: 0.9rem;
            font-weight: 500;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }
        
        .btn-back:hover {
            background: var(--accent-yellow);
            color: #0f172a;
            transform: translateY(-2px);
        }
        
        .admin-card {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(10px);
            padding: clamp(20px, 5vw, 30px);
            border-radius: 20px;
            border: 1px solid rgba(255,235,59,0.2);
            margin-bottom: 30px;
            transition: var(--transition);
        }
        
        .admin-card:hover {
            transform: translateY(-3px);
            border-color: var(--accent-yellow);
        }
        
        .admin-card h3 {
            color: var(--accent-yellow);
            margin-bottom: 20px;
            font-size: clamp(18px, 4vw, 24px);
        }
        
        .form-control {
            background: rgba(255,255,255,0.1) !important;
            border: 1px solid rgba(255,255,255,0.2) !important;
            color: white !important;
            border-radius: 10px !important;
            padding: clamp(10px, 3vw, 12px) clamp(12px, 3vw, 15px) !important;
            font-size: clamp(13px, 3.5vw, 14px) !important;
        }
        
        .form-control:focus {
            background: rgba(255,255,255,0.15) !important;
            border-color: var(--accent-yellow) !important;
            box-shadow: 0 0 0 3px rgba(255,235,59,0.2);
            outline: none;
        }
        
        .btn-warning-custom {
            background: linear-gradient(105deg, var(--accent-yellow), #fdd835);
            color: #000;
            font-weight: 700;
            border-radius: 10px;
            padding: clamp(10px, 3vw, 12px);
            border: none;
            transition: var(--transition);
            width: 100%;
            cursor: pointer;
            font-size: clamp(13px, 3.5vw, 15px);
        }
        
        .btn-warning-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255,235,59,0.4);
        }
        
        .btn-danger-custom {
            background: var(--danger-red);
            color: white;
            font-weight: 600;
            border-radius: 8px;
            padding: 5px 12px;
            border: none;
            transition: var(--transition);
            cursor: pointer;
            font-size: 12px;
        }
        
        .btn-danger-custom:hover {
            background: #dc2626;
            transform: scale(1.02);
        }
        
        .alert-success {
            background: rgba(46,204,113,0.2);
            border-left: 5px solid #2ecc71;
            border-radius: 12px;
            padding: 12px 18px;
            margin-bottom: 20px;
            color: #d5f5e3;
        }
        
        .alert-danger {
            background: rgba(239,68,68,0.2);
            border-left: 5px solid var(--danger-red);
            border-radius: 12px;
            padding: 12px 18px;
            margin-bottom: 20px;
            color: #ffe4e4;
        }
        
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .gallery-item {
            background: rgba(0,0,0,0.3);
            border-radius: 12px;
            overflow: hidden;
            transition: var(--transition);
            position: relative;
        }
        
        .gallery-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
        }
        
        .gallery-item img {
            width: 100%;
            height: 180px;
            object-fit: cover;
        }
        
        .gallery-item .overlay {
            padding: 10px;
            background: rgba(0,0,0,0.7);
            display: flex;
            justify-content: flex-end;
        }
        
        .empty-gallery {
            text-align: center;
            padding: 40px;
            background: rgba(255,255,255,0.05);
            border-radius: 15px;
            color: rgba(255,255,255,0.6);
        }
        
        .row {
            display: flex;
            flex-wrap: wrap;
            gap: 25px;
        }
        
        .col-md-6 {
            flex: 1;
            min-width: 280px;
        }
        
        .links-form {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid rgba(255,235,59,0.2);
        }
        
        .links-form .form-group {
            margin-bottom: 15px;
        }
        
        .links-form label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: var(--accent-yellow);
        }
        
        .links-form .input-group-text {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            color: var(--accent-yellow);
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
        
        .footer-note {
            text-align: center;
            margin-top: 20px;
            font-size: 0.75rem;
            opacity: 0.6;
        }
        
        @media (max-width: 768px) {
            .back-button-container {
                position: static;
                margin-top: 15px;
                text-align: center;
            }
            .page-header {
                text-align: center;
            }
            .gallery-grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
                gap: 12px;
            }
            .gallery-item img {
                height: 140px;
            }
            .nav-bar a span {
                display: none;
            }
            .nav-bar a i {
                font-size: 18px;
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
    <a href="report.php"><i class="fas fa-file-invoice"></i> <span><?php echo t('nav_reports'); ?></span></a>
    <a href="logout.php" style="color: #ff5252;"><i class="fas fa-sign-out-alt"></i> <span><?php echo t('nav_logout'); ?></span></a>
    <?php echo language_switcher(); ?>
</nav>

<div class="container">
    <div class="page-header">
        <div class="back-button-container">
            <a href="Bhome.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> <?php echo t('back_to_home'); ?>
            </a>
        </div>
        <h2><i class="fas fa-cog"></i> <?php echo t('management_panel'); ?></h2>
        <p><?php echo t('manage_panel_desc'); ?></p>
    </div>
    
    <?php if(isset($msg)): ?>
        <div class="alert-<?php echo $msg_type === 'success' ? 'success' : 'danger'; ?> mb-3">
            <i class="fas fa-<?php echo $msg_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
            <?php echo $msg; ?>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <!-- Upload Image Section -->
        <div class="col-md-6">
            <div class="admin-card">
                <h3><i class="fas fa-camera"></i> <?php echo t('upload_to_gallery'); ?></h3>
                <form method="POST" enctype="multipart/form-data">
                    <input type="file" name="image" class="form-control mb-3" accept="image/*" required>
                    <button type="submit" name="upload_image" class="btn-warning-custom">
                        <i class="fas fa-upload"></i> <?php echo t('upload_photo_btn'); ?>
                    </button>
                </form>
                <small class="d-block text-center mt-3 opacity-50">
                    <i class="fas fa-info-circle"></i> <?php echo t('supported_formats_msg'); ?>
                </small>
            </div>
        </div>
    </div>
    
    <!-- Gallery Display Section -->
    <div class="admin-card">
        <h3><i class="fas fa-images"></i> <?php echo t('current_gallery_images'); ?></h3>
        <?php if ($has_images): ?>
            <div class="gallery-grid">
                <?php while($img = $gallery_query->fetch_assoc()): ?>
                    <div class="gallery-item">
                        <img src="<?php echo htmlspecialchars($img['image_path']); ?>" alt="Gallery Image">
                        <div class="overlay">
                            <form method="POST" onsubmit="return confirm('<?php echo t('delete_confirm'); ?>');">
                                <input type="hidden" name="image_id" value="<?php echo $img['id']; ?>">
                                <button type="submit" name="delete_image" class="btn-danger-custom">
                                    <i class="fas fa-trash"></i> <?php echo t('btn_delete'); ?>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-gallery">
                <i class="fas fa-images fa-3x mb-3 opacity-50"></i>
                <p><?php echo t('no_images_uploaded'); ?></p>
            </div>
        <?php endif; ?>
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
    // Auto hide alerts after 4 seconds
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert-success, .alert-danger');
        alerts.forEach(alert => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 4000);
</script>
</body>
</html>