<?php
// Session check removed - no authentication required

$leader_id = isset($_GET['id']) ? $_GET['id'] : '1';
$dataFile = 'leaders.json';

// Load JSON Data
if (file_exists($dataFile)) {
    $leaders = json_decode(file_get_contents($dataFile), true);
} else {
    $leaders = [];
}

// Handle POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $newName = $_POST['leader_name'];
    $target_dir = "uploads/leaders/";
    
    // Create uploads folder if it doesn't exist
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    if (!empty($_FILES["leader_pic"]["name"])) {
        $filename = time() . "_" . basename($_FILES["leader_pic"]["name"]);
        $target_file = $target_dir . $filename;
        if(move_uploaded_file($_FILES["leader_pic"]["tmp_name"], $target_file)) {
            // Delete old image if exists
            if(isset($leaders[$leader_id]['image']) && file_exists($leaders[$leader_id]['image'])) {
                unlink($leaders[$leader_id]['image']);
            }
            $leaders[$leader_id]['image'] = $target_file;
        }
    }

    $leaders[$leader_id]['name'] = $newName;
    
    // Keep the existing role if it exists
    if(!isset($leaders[$leader_id]['role'])) {
        $leaders[$leader_id]['role'] = "Leader";
    }

    file_put_contents($dataFile, json_encode($leaders, JSON_PRETTY_PRINT));
    echo "<script>alert('Leader Updated Successfully!'); window.location.href='about.php';</script>";
    exit;
}

// Fetch current leader info
$current_name = isset($leaders[$leader_id]['name']) ? $leaders[$leader_id]['name'] : '';
$current_image = isset($leaders[$leader_id]['image']) ? $leaders[$leader_id]['image'] : '';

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
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Update Leader | Admin Panel</title>
     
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
            max-width: 800px;
            margin: 0 auto;
            padding: clamp(20px, 5vw, 40px);
        }

        .card {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: clamp(25px, 6vw, 40px);
            border: 1px solid rgba(255,235,59,0.2);
            transition: var(--transition);
            margin-bottom: 30px;
        }

        .card:hover {
            transform: translateY(-5px);
            border-color: var(--accent-yellow);
        }

        .card-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid rgba(255,235,59,0.3);
        }

        .card-header i {
            font-size: clamp(40px, 8vw, 50px);
            color: var(--accent-yellow);
            margin-bottom: 15px;
        }

        .card-header h2 {
            font-size: clamp(22px, 5vw, 28px);
            color: var(--accent-yellow);
        }

        .card-header p {
            font-size: clamp(12px, 3vw, 14px);
            color: rgba(255,255,255,0.7);
        }

        .current-image {
            text-align: center;
            margin-bottom: 25px;
            padding: 20px;
            background: rgba(0,0,0,0.3);
            border-radius: 15px;
        }

        .current-image h4 {
            color: var(--accent-yellow);
            margin-bottom: 15px;
            font-size: clamp(14px, 3.5vw, 16px);
        }

        .current-image img {
            max-width: 200px;
            max-height: 200px;
            border-radius: 15px;
            border: 3px solid var(--accent-yellow);
            object-fit: cover;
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

        .btn-update {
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

        .btn-update:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(255,235,59,0.4);
        }

        .btn-back {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
            border-radius: 12px;
            padding: clamp(10px, 3vw, 12px) clamp(20px, 5vw, 25px);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
            font-size: clamp(13px, 3.5vw, 14px);
        }

        .btn-back:hover {
            background: rgba(255,235,59,0.2);
            border-color: var(--accent-yellow);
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

        .info-text {
            text-align: center;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        @media (max-width: 768px) {
            .nav-bar a span {
                display: none;
            }
            .nav-bar a i {
                font-size: 18px;
            }
            .current-image img {
                max-width: 150px;
                max-height: 150px;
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
    <a href="Bhome.php"><i class="fas fa-home"></i> <span>HOME</span></a>
    <a href="Babout.php"><i class="fas fa-info-circle"></i> <span>ABOUT</span></a>
    <a href="Bfirst.php"><i class="fas fa-user-check"></i> <span>CHECKING</span></a>
    <a href="report.php"><i class="fas fa-file-invoice"></i> <span>REPORTS</span></a>
    <a href="login_yves.php" style="color: var(--accent-yellow);"><i class="fas fa-lock"></i> <span>ADMIN</span></a>
</nav>

<div class="container">
    <div class="card">
        <div class="card-header">
            <i class="fas fa-user-edit"></i>
            <h2>Edit Leader #<?php echo htmlspecialchars($leader_id); ?></h2>
            <p>Update leader information and profile picture</p>
        </div>

        <?php if($current_name): ?>
        <div class="current-image">
            <h4><i class="fas fa-user-circle"></i> Current Information</h4>
            <?php if($current_image && file_exists($current_image)): ?>
                <img src="<?php echo htmlspecialchars($current_image); ?>?t=<?php echo time(); ?>" alt="Current Leader Image">
                <p style="margin-top: 10px;"><strong>Current Name:</strong> <?php echo htmlspecialchars($current_name); ?></p>
            <?php else: ?>
                <p>No image uploaded yet. <strong>Current Name:</strong> <?php echo htmlspecialchars($current_name); ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <form action="" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label><i class="fas fa-user"></i> Leader Name</label>
                <input type="text" name="leader_name" class="form-control" placeholder="Enter new name" required value="<?php echo htmlspecialchars($current_name); ?>">
            </div>

            <div class="form-group">
                <label><i class="fas fa-image"></i> Profile Picture</label>
                <input type="file" name="leader_pic" class="form-control" accept="image/*" required>
                <small class="d-block mt-2 opacity-50"><i class="fas fa-info-circle"></i> Supported: JPG, PNG, GIF, WEBP</small>
            </div>

            <button type="submit" class="btn-update">
                <i class="fas fa-save"></i> UPDATE LEADER
            </button>
        </form>

        <div class="info-text">
            <a href="Babout.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Cancel & Go Back
            </a>
        </div>
    </div>
</div>

<footer class="footer-last">
    <h2><i class="fas fa-link"></i> OFFICIAL MEDIA LINKS</h2>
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
        &copy; <?php echo date("Y"); ?> <strong>H.Yves Productions</strong>. All rights reserved.<br>
        <span style="color: var(--accent-yellow); opacity: 0.7; font-size: 11px;">DESIGNED FOR EXCELLENCE IN MINISTRY</span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    console.log("Update Leader Page Ready - No Session Required");
</script>
</body>
</html>