<?php
require_once 'language.php'; 
error_reporting(E_ALL);
ini_set('display_errors', 1);

$conn = new mysqli("localhost", "root", "", "asessment");

if ($conn->connect_error) { 
    die("Connection failed: " . $conn->connect_error); 
}

if (!is_dir('uploads')) { 
    mkdir('uploads', 0777, true); 
}

if (!is_dir('uploads/gallery')) { 
    mkdir('uploads/gallery', 0777, true); 
}

// Create site_settings table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS site_settings (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    setting_key VARCHAR(100) NOT NULL UNIQUE, 
    setting_value TEXT
)");

// Create church_gallery table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS church_gallery (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    image_path VARCHAR(255) NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Insert default records if missing
$default_keys = ['hero_image', 'instagram', 'facebook', 'youtube'];
foreach ($default_keys as $key) {
    $check = $conn->query("SELECT * FROM site_settings WHERE setting_key = '$key'");
    if ($check->num_rows == 0) {
        $conn->query("INSERT INTO site_settings (setting_key, setting_value) VALUES ('$key', '')");
    }
}

// Fetch social links for footer
$social_settings = [];
$social_result = $conn->query("SELECT setting_key, setting_value FROM site_settings");
if ($social_result) {
    while($row = $social_result->fetch_assoc()) {
        $social_settings[$row['setting_key']] = $row['setting_value'];
    }
}

$msg = '';
$error_msg = '';
$msg_type = '';

// PROCESS FORM SUBMISSIONS
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Update Social Links
    if (isset($_POST['save_social'])) {
        $instagram = isset($_POST['instagram']) ? $_POST['instagram'] : '';
        $facebook = isset($_POST['facebook']) ? $_POST['facebook'] : '';
        $youtube = isset($_POST['youtube']) ? $_POST['youtube'] : '';
        
        $conn->query("UPDATE site_settings SET setting_value = '$instagram' WHERE setting_key = 'instagram'");
        $conn->query("UPDATE site_settings SET setting_value = '$facebook' WHERE setting_key = 'facebook'");
        $conn->query("UPDATE site_settings SET setting_value = '$youtube' WHERE setting_key = 'youtube'");
        
        $msg = t('success_social');
        $msg_type = "success";
    }
    
    // Update Banner Image
    if (isset($_POST['save_banner']) && !empty($_FILES['banner_image']['name'])) {
        $filename = time() . "_" . basename($_FILES['banner_image']['name']);
        $target = "uploads/" . $filename;
        
        if (move_uploaded_file($_FILES['banner_image']['tmp_name'], $target)) {
            // Delete old banner
            $old = $conn->query("SELECT setting_value FROM site_settings WHERE setting_key = 'hero_image'");
            $old_row = $old->fetch_assoc();
            if (!empty($old_row['setting_value']) && file_exists($old_row['setting_value'])) {
                unlink($old_row['setting_value']);
            }
            
            $conn->query("UPDATE site_settings SET setting_value = '$target' WHERE setting_key = 'hero_image'");
            $msg = t('success_banner');
            $msg_type = "success";
        } else {
            $error_msg = t('error_upload');
            $msg_type = "danger";
        }
    }
    
    // Upload Gallery Image
    if (isset($_POST['upload_image']) && !empty($_FILES['gallery_image']['name'])) {
        $target_dir = "uploads/gallery/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        
        $filename = time() . "_" . basename($_FILES['gallery_image']['name']);
        $target_file = $target_dir . $filename;
        
        if (move_uploaded_file($_FILES['gallery_image']['tmp_name'], $target_file)) {
            $conn->query("INSERT INTO church_gallery (image_path) VALUES ('$target_file')");
            $msg = t('success_gallery');
            $msg_type = "success";
        } else {
            $error_msg = t('error_gallery');
            $msg_type = "danger";
        }
    }
    
    // Delete Gallery Image
    if (isset($_POST['delete_image'])) {
        $image_id = $_POST['image_id'];
        $img_query = $conn->query("SELECT image_path FROM church_gallery WHERE id = '$image_id'");
        $img_row = $img_query->fetch_assoc();
        if ($img_row && file_exists($img_row['image_path'])) {
            unlink($img_row['image_path']);
        }
        $conn->query("DELETE FROM church_gallery WHERE id = '$image_id'");
        $msg = t('success_delete');
        $msg_type = "success";
    }
}

// Get current settings
$settings = [];
$result = $conn->query("SELECT * FROM site_settings");
while($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Fetch gallery images
$gallery_query = $conn->query("SELECT * FROM church_gallery ORDER BY id DESC");
$has_images = $gallery_query && $gallery_query->num_rows > 0;
?>

<!DOCTYPE html>
<html lang="<?php echo get_html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <title><?php echo t('media_gallery_title'); ?> | <?php echo t('admin_panel'); ?></title>
    <?php echo language_switcher_css(); ?> 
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
            color: white; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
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
        
        .admin-header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid rgba(255,235,59,0.3);
            position: relative;
        }
        
        .admin-header h2 {
            font-size: clamp(24px, 6vw, 36px);
            color: var(--accent-yellow);
        }
        
        .admin-header p {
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
        
        .card {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
            border: 1px solid rgba(255,235,59,0.2);
            transition: var(--transition);
        }
        
        .card:hover {
            transform: translateY(-3px);
            border-color: var(--accent-yellow);
        }
        
        .card h3 {
            color: var(--accent-yellow);
            margin-bottom: 20px;
            font-size: clamp(18px, 4vw, 24px);
        }
        
        .banner-preview {
            text-align: center;
            background: rgba(0,0,0,0.3);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .banner-preview img {
            max-width: 100%;
            max-height: 250px;
            border-radius: 10px;
            margin: 10px 0;
        }
        
        .social-icons-preview {
            display: flex;
            justify-content: center;
            gap: 30px;
            flex-wrap: wrap;
            margin: 20px 0;
        }
        
        .social-icons-preview a {
            text-decoration: none;
            text-align: center;
            transition: transform 0.3s;
        }
        
        .social-icons-preview a:hover {
            transform: translateY(-5px);
        }
        
        .social-icons-preview i {
            font-size: 48px;
            margin-bottom: 8px;
            display: block;
        }
        
        .social-icons-preview .fa-instagram { color: #E4405F; }
        .social-icons-preview .fa-facebook { color: #1877F2; }
        .social-icons-preview .fa-youtube { color: #FF0000; }
        
        .social-icons-preview span {
            font-size: 12px;
            color: #ccc;
        }
        
        .form-control {
            background: rgba(255,255,255,0.1) !important;
            border: 1px solid rgba(255,255,255,0.2) !important;
            color: white !important;
            border-radius: 10px !important;
            padding: clamp(10px, 3vw, 12px) clamp(12px, 3vw, 15px) !important;
            font-size: clamp(13px, 3.5vw, 14px) !important;
            width: 100%;
            margin-bottom: 15px;
        }
        
        .form-control:focus {
            background: rgba(255,255,255,0.15) !important;
            border-color: var(--accent-yellow) !important;
            box-shadow: 0 0 0 3px rgba(255,235,59,0.2);
            outline: none;
        }
        
        .btn-update {
            background: linear-gradient(105deg, var(--accent-yellow), #fdd835);
            color: black;
            font-weight: bold;
            padding: clamp(10px, 3vw, 12px);
            border: none;
            border-radius: 10px;
            cursor: pointer;
            width: 100%;
            font-size: clamp(13px, 3.5vw, 15px);
            transition: var(--transition);
        }
        
        .btn-update:hover {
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
        
        .alert-error {
            background: rgba(239,68,68,0.2);
            border-left: 5px solid var(--danger-red);
            border-radius: 12px;
            padding: 12px 18px;
            margin-bottom: 20px;
            color: #ffe4e4;
        }
        
        .row {
            display: flex;
            flex-wrap: wrap;
            gap: 25px;
        }
        
        .col {
            flex: 1;
            min-width: 280px;
        }
        
        .current-settings {
            background: rgba(0,0,0,0.3);
            border-radius: 15px;
            padding: 20px;
            margin-top: 30px;
        }
        
        .current-settings h3 {
            color: var(--accent-yellow);
            margin-bottom: 15px;
        }
        
        .setting-item {
            background: rgba(255,255,255,0.05);
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 10px;
            word-break: break-all;
        }
        
        .setting-item strong {
            color: var(--accent-yellow);
        }
        
        /* Gallery Styles */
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
            .col { min-width: 100%; }
            .social-icons-preview { gap: 20px; }
            .social-icons-preview i { font-size: 36px; }
            .back-button-container {
                position: static;
                margin-top: 1rem;
                text-align: center;
            }
            .admin-header {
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
        
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: rgba(255,255,255,0.1); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: var(--accent-yellow); border-radius: 10px; }
        
        ::selection { background: var(--accent-yellow); color: #000; }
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
    <a href="logout.php" style="color: #ff5252;"><i class="fas fa-sign-out-alt"></i> <span><?php echo t('nav_logout'); ?></span></a>
    <?php echo language_switcher(); ?>
</nav>

<div class="container">
    <div class="admin-header">
        <div class="back-button-container">
            <a href="attendence.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> <?php echo t('btn_back'); ?> <?php echo t('to_attendance'); ?>
            </a>
        </div>
        <h2><i class="fas fa-crown"></i> <?php echo t('media_gallery_title'); ?></h2>
        <p><?php echo t('manage_media'); ?></p>
    </div>
    
    <?php if($msg): ?>
        <div class="alert-<?php echo $msg_type === 'success' ? 'success' : 'error'; ?> mb-3">
            <i class="fas fa-<?php echo $msg_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
            <?php echo $msg; ?>
        </div>
    <?php endif; ?>
    
    <?php if($error_msg): ?>
        <div class="alert-error mb-3">
            <i class="fas fa-exclamation-triangle"></i> <?php echo $error_msg; ?>
        </div>
    <?php endif; ?>
    
    <!-- CURRENT BANNER PREVIEW -->
    <div class="card">
        <h3><i class="fas fa-image"></i> <?php echo t('current_banner'); ?></h3>
        <div class="banner-preview">
            <?php if(!empty($settings['hero_image']) && file_exists($settings['hero_image'])): ?>
                <img src="<?php echo $settings['hero_image']; ?>?t=<?php echo time(); ?>" alt="Current Banner">
                <p><small><?php echo t('current_banner_image'); ?></small></p>
            <?php else: ?>
                <p><i class="fas fa-exclamation-circle"></i> <?php echo t('no_banner'); ?></p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- CURRENT SOCIAL LINKS PREVIEW -->
    <div class="card">
        <h3><i class="fas fa-link"></i> <?php echo t('current_social_links'); ?></h3>
        <div class="social-icons-preview">
            <?php if(!empty($settings['instagram'])): ?>
                <a href="<?php echo $settings['instagram']; ?>" target="_blank">
                    <i class="fab fa-instagram"></i>
                    <span>Instagram</span>
                </a>
            <?php else: ?>
                <div style="opacity:0.5"><i class="fab fa-instagram"></i><span><?php echo t('instagram_not_set'); ?></span></div>
            <?php endif; ?>
            
            <?php if(!empty($settings['facebook'])): ?>
                <a href="<?php echo $settings['facebook']; ?>" target="_blank">
                    <i class="fab fa-facebook"></i>
                    <span>Facebook</span>
                </a>
            <?php else: ?>
                <div style="opacity:0.5"><i class="fab fa-facebook"></i><span><?php echo t('facebook_not_set'); ?></span></div>
            <?php endif; ?>
            
            <?php if(!empty($settings['youtube'])): ?>
                <a href="<?php echo $settings['youtube']; ?>" target="_blank">
                    <i class="fab fa-youtube"></i>
                    <span>YouTube</span>
                </a>
            <?php else: ?>
                <div style="opacity:0.5"><i class="fab fa-youtube"></i><span><?php echo t('youtube_not_set'); ?></span></div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- UPDATE FORMS -->
    <div class="row">
        <div class="col">
            <div class="card">
                <h3><i class="fas fa-upload"></i> <?php echo t('update_banner'); ?></h3>
                <form method="POST" enctype="multipart/form-data">
                    <input type="file" name="banner_image" class="form-control" accept="image/*" required>
                    <button type="submit" name="save_banner" class="btn-update">
                        <i class="fas fa-image"></i> <?php echo t('btn_update'); ?> <?php echo t('banner'); ?>
                    </button>
                </form>
                <small class="d-block text-center mt-2 opacity-50"><?php echo t('supported_formats'); ?></small>
            </div>
        </div>
        
        <div class="col">
            <div class="card">
                <h3><i class="fas fa-save"></i> <?php echo t('update_social_links'); ?></h3>
                <form method="POST">
                    <input type="url" name="instagram" class="form-control" placeholder="Instagram URL" value="<?php echo htmlspecialchars(isset($settings['instagram']) ? $settings['instagram'] : ''); ?>">
                    <input type="url" name="facebook" class="form-control" placeholder="Facebook URL" value="<?php echo htmlspecialchars(isset($settings['facebook']) ? $settings['facebook'] : ''); ?>">
                    <input type="url" name="youtube" class="form-control" placeholder="YouTube URL" value="<?php echo htmlspecialchars(isset($settings['youtube']) ? $settings['youtube'] : ''); ?>">
                    <button type="submit" name="save_social" class="btn-update">
                        <i class="fas fa-save"></i> <?php echo t('btn_save_links'); ?>
                    </button>
                </form>
                <small class="d-block text-center mt-2 opacity-50"><?php echo t('example_url'); ?></small>
            </div>
        </div>
    </div>
    
    <!-- UPLOAD TO GALLERY -->
    <div class="card">
        <h3><i class="fas fa-camera"></i> <?php echo t('upload_gallery'); ?></h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="file" name="gallery_image" class="form-control" accept="image/*" required>
            <button type="submit" name="upload_image" class="btn-update">
                <i class="fas fa-upload"></i> <?php echo t('btn_upload_photo'); ?>
            </button>
        </form>
        <small class="d-block text-center mt-2 opacity-50">
            <i class="fas fa-info-circle"></i> <?php echo t('supported_formats_gallery'); ?>
        </small>
    </div>
    
    <!-- GALLERY IMAGES SECTION - with delete button for each image -->
    <div class="card">
        <h3><i class="fas fa-images"></i> <?php echo t('gallery_images'); ?></h3>
        <?php if($has_images): ?>
            <div class="gallery-grid">
                <?php while($img = $gallery_query->fetch_assoc()): ?>
                    <div class="gallery-item">
                        <img src="<?php echo htmlspecialchars($img['image_path']); ?>" alt="Gallery Image">
                        <div class="overlay">
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="image_id" value="<?php echo $img['id']; ?>">
                                <button type="submit" name="delete_image" class="btn-danger-custom" 
                                        onclick="return confirm('<?php echo t('delete_confirm'); ?>')">
                                    <i class="fas fa-trash-alt"></i> <?php echo t('btn_delete'); ?>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-gallery">
                <i class="fas fa-images fa-3x mb-3 opacity-50"></i>
                <p><?php echo t('no_images'); ?></p>
                <small><?php echo t('upload_first_image'); ?></small>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- CURRENT VALUES DISPLAY -->
    <div class="current-settings">
        <h3><i class="fas fa-database"></i> <?php echo t('current_values'); ?></h3>
        <div class="setting-item">
            <strong><?php echo t('banner_path'); ?>:</strong> <?php echo !empty($settings['hero_image']) ? basename($settings['hero_image']) : t('not_set'); ?>
        </div>
        <div class="setting-item">
            <strong>Instagram:</strong> <?php echo !empty($settings['instagram']) ? $settings['instagram'] : t('not_set'); ?>
        </div>
        <div class="setting-item">
            <strong>Facebook:</strong> <?php echo !empty($settings['facebook']) ? $settings['facebook'] : t('not_set'); ?>
        </div>
        <div class="setting-item">
            <strong>YouTube:</strong> <?php echo !empty($settings['youtube']) ? $settings['youtube'] : t('not_set'); ?>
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
    console.log("Admin panel ready - Updates will show immediately!");
    
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert-success, .alert-error');
        alerts.forEach(alert => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 4000);
</script>
</body>
</html>