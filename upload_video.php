<?php
require_once 'language.php'; 
// ============================================
// UPLOAD VIDEO - WITH CHUNKED UPLOAD SUPPORT
// This bypasses PHP's upload limits entirely!
// ============================================

// session_start(); // REMOVED - language.php already starts the session

// Redirect to login if the session is not set
if (!isset($_SESSION['full_name'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "asessment");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create videos table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS videos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    file_path VARCHAR(500) NOT NULL,
    file_size BIGINT DEFAULT 0,
    category VARCHAR(50) DEFAULT 'worship',
    uploaded_by VARCHAR(100),
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    views INT DEFAULT 0,
    INDEX idx_category (category),
    INDEX idx_uploaded_at (uploaded_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Create temp uploads directory for chunks
$tempDir = 'uploads/temp/';
if (!is_dir($tempDir)) {
    mkdir($tempDir, 0777, true);
}

$uploadDir = 'uploads/videos/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Fetch all settings from database for footer
$res = $conn->query("SELECT * FROM site_settings");
$settings = [];
while($row = $res->fetch_assoc()) { 
    $settings[$row['setting_key']] = $row['setting_value']; 
}

$message = '';
$error = '';

// Handle chunked upload via AJAX
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    header('Content-Type: application/json');
    
    $chunkIndex = isset($_POST['chunkIndex']) ? (int)$_POST['chunkIndex'] : 0;
    $totalChunks = isset($_POST['totalChunks']) ? (int)$_POST['totalChunks'] : 1;
    $fileName = isset($_POST['fileName']) ? preg_replace('/[^a-zA-Z0-9_.-]/', '_', $_POST['fileName']) : '';
    $tempFile = $tempDir . $fileName . '.part' . $chunkIndex;
    
    if (isset($_FILES['chunk']) && $_FILES['chunk']['error'] === UPLOAD_ERR_OK) {
        if (move_uploaded_file($_FILES['chunk']['tmp_name'], $tempFile)) {
            echo json_encode(['success' => true, 'chunkIndex' => $chunkIndex]);
        } else {
            echo json_encode(['success' => false, 'error' => t('chunk_save_failed')]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => t('no_chunk_received')]);
    }
    exit;
}

// Handle final assembly after all chunks are uploaded
if (isset($_POST['assemble']) && $_POST['assemble'] == 'true') {
    $title = trim(isset($_POST['title']) ? $_POST['title'] : '');
    $description = trim(isset($_POST['description']) ? $_POST['description'] : '');
    $category = isset($_POST['category']) ? $_POST['category'] : 'worship';
    $fileName = isset($_POST['fileName']) ? preg_replace('/[^a-zA-Z0-9_.-]/', '_', $_POST['fileName']) : '';
    $totalChunks = isset($_POST['totalChunks']) ? (int)$_POST['totalChunks'] : 1;
    
    if (empty($title)) {
        echo json_encode(['success' => false, 'error' => t('enter_video_title')]);
        exit;
    }
    
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $allowedExtensions = ['mp4', 'webm', 'ogg', 'mov', 'avi', 'mkv'];
    
    if (!in_array($fileExtension, $allowedExtensions)) {
        echo json_encode(['success' => false, 'error' => t('invalid_file_type') . ' ' . implode(', ', $allowedExtensions)]);
        exit;
    }
    
    // Assemble chunks
    $cleanTitle = preg_replace('/[^a-zA-Z0-9]/', '_', $title);
    $finalFileName = time() . '_' . $cleanTitle . '.' . $fileExtension;
    $finalFilePath = $uploadDir . $finalFileName;
    
    $finalFile = fopen($finalFilePath, 'wb');
    $totalSize = 0;
    
    for ($i = 0; $i < $totalChunks; $i++) {
        $chunkPath = $tempDir . $fileName . '.part' . $i;
        if (file_exists($chunkPath)) {
            $chunkContent = file_get_contents($chunkPath);
            $totalSize += strlen($chunkContent);
            fwrite($finalFile, $chunkContent);
            unlink($chunkPath); // Delete chunk after assembly
        }
    }
    fclose($finalFile);
    
    // Insert into database
    $stmt = $conn->prepare("INSERT INTO videos (title, description, file_path, file_size, category, uploaded_by, uploaded_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    $uploadedBy = $_SESSION['full_name'];
    $stmt->bind_param("sssiss", $title, $description, $finalFilePath, $totalSize, $category, $uploadedBy);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => t('video_uploaded_success'), 'size' => round($totalSize / (1024 * 1024), 2) . 'MB']);
    } else {
        echo json_encode(['success' => false, 'error' => t('database_error') . ' ' . $conn->error]);
    }
    $stmt->close();
    exit;
}

// Handle regular (small) upload fallback
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['video_file']) && !isset($_POST['assemble'])) {
    $title = trim(isset($_POST['title']) ? $_POST['title'] : '');
    $description = trim(isset($_POST['description']) ? $_POST['description'] : '');
    $category = isset($_POST['category']) ? $_POST['category'] : 'worship';
    
    if (empty($title)) {
        $error = t('enter_video_title');
    } elseif ($_FILES['video_file']['error'] == 0) {
        $fileExtension = strtolower(pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION));
        $allowedExtensions = ['mp4', 'webm', 'ogg', 'mov', 'avi', 'mkv'];
        $fileSize = $_FILES['video_file']['size'];
        
        if (in_array($fileExtension, $allowedExtensions)) {
            $cleanTitle = preg_replace('/[^a-zA-Z0-9]/', '_', $title);
            $fileName = time() . '_' . $cleanTitle . '.' . $fileExtension;
            $targetFile = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['video_file']['tmp_name'], $targetFile)) {
                $stmt = $conn->prepare("INSERT INTO videos (title, description, file_path, file_size, category, uploaded_by, uploaded_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                $uploadedBy = $_SESSION['full_name'];
                $stmt->bind_param("sssiss", $title, $description, $targetFile, $fileSize, $category, $uploadedBy);
                
                if ($stmt->execute()) {
                    $message = t('video_uploaded_success') . " (" . round($fileSize / (1024 * 1024), 2) . "MB)";
                    echo '<script>
                        setTimeout(function() { 
                            window.location.href = "videos.php?upload=success"; 
                        }, 2000);
                    </script>';
                } else {
                    $error = t('database_error') . " " . $conn->error;
                }
                $stmt->close();
            } else {
                $error = t('upload_failed_permission');
            }
        } else {
            $error = t('invalid_file_type') . " " . implode(', ', $allowedExtensions);
        }
    } else {
        $errorCode = $_FILES['video_file']['error'];
        $errorMessages = [
            1 => t('error_exceeds_limit') . " " . ini_get('upload_max_filesize'),
            2 => t('error_exceeds_directive'),
            3 => t('error_partial_upload'),
            4 => t('error_no_file'),
            6 => t('error_missing_temp'),
            7 => t('error_write_failed'),
            8 => t('error_php_stopped')
        ];
        $error = isset($errorMessages[$errorCode]) ? $errorMessages[$errorCode] : t('error_unknown') . " (Code: $errorCode)";
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo get_html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title><?php echo t('upload_video_title'); ?> - Agape & New Creation Worship</title>
    <?php echo language_switcher_css(); ?> 
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --main-blue: #0d47a1;
            --dark-bg: #051937;
            --accent-yellow: #ffeb3b;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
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
            padding: 5px 10px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .nav-bar a:hover { color: var(--accent-yellow); }
        .upload-container {
            max-width: 800px;
            margin: 50px auto;
            background: rgba(255,255,255,0.05);
            border-radius: 20px;
            padding: clamp(25px, 5vw, 40px);
            border: 1px solid rgba(255,235,59,0.2);
            backdrop-filter: blur(10px);
        }
        .form-control, .form-select {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            color: white;
        }
        .form-control:focus, .form-select:focus {
            background: rgba(255,255,255,0.15);
            color: white;
            border-color: var(--accent-yellow);
        }
        .form-label { color: var(--accent-yellow); font-weight: bold; }
        .btn-upload {
            background: linear-gradient(135deg, var(--accent-yellow), #fdd835);
            color: #000;
            font-weight: bold;
            padding: 12px 30px;
            border-radius: 30px;
            border: none;
        }
        .btn-upload:hover { transform: translateY(-2px); }
        .btn-back {
            background: transparent;
            border: 2px solid var(--accent-yellow);
            color: var(--accent-yellow);
            padding: 10px 25px;
            border-radius: 30px;
            text-decoration: none;
        }
        .btn-back:hover { background: var(--accent-yellow); color: #000; }
        .alert-success {
            background: rgba(46,204,113,0.2);
            border-left: 5px solid #2ecc71;
            padding: 15px 20px;
            border-radius: 12px;
        }
        .alert-danger {
            background: rgba(231,76,60,0.2);
            border-left: 5px solid #e74c3c;
            padding: 15px 20px;
            border-radius: 12px;
        }
        .preview-area {
            margin-top: 20px;
            padding: 20px;
            background: rgba(0,0,0,0.3);
            border-radius: 15px;
            display: none;
        }
        #videoPreview {
            width: 100%;
            max-height: 300px;
            border-radius: 10px;
            background: #000;
        }
        .progress-container {
            display: none;
            margin-top: 20px;
        }
        .progress {
            background: rgba(255,255,255,0.2);
            border-radius: 10px;
            height: 30px;
            overflow: hidden;
        }
        .progress-bar {
            background: linear-gradient(90deg, var(--accent-yellow), #fdd835);
            color: #000;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: width 0.3s;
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
            transition: all 0.3s ease;
        }
        .media-icon-card:hover { transform: translateY(-8px); }
        .media-icon-card img {
            width: clamp(40px, 10vw, 55px);
            height: clamp(40px, 10vw, 55px);
            background: white;
            padding: 8px;
            border-radius: 15px;
            margin-bottom: 8px;
            object-fit: contain;
        }
        .media-icon-card span {
            color: var(--accent-yellow);
            font-size: clamp(10px, 2.5vw, 12px);
            font-weight: bold;
        }
        @media (max-width: 768px) {
            .d-flex { flex-direction: column; }
            .btn-upload, .btn-back { width: 100%; text-align: center; }
        }
    </style>
</head>
<body>

<header class="header-main">
    <h1><i class="fas fa-upload"></i> <?php echo t('upload_video_title'); ?></h1>
</header>

<nav class="nav-bar">
    <a href="Bhome.php"><i class="fas fa-home"></i> <span><?php echo t('nav_home'); ?></span></a>
    <a href="videos.php"><i class="fas fa-video"></i> <span><?php echo t('videos'); ?></span></a>
    <a href="gallery.php"><i class="fas fa-images"></i> <span><?php echo t('gallery'); ?></span></a>
    <a href="upload_video.php" class="active"><i class="fas fa-upload"></i> <span><?php echo t('upload'); ?></span></a>
    <a href="logout.php" style="color: #ff5252;"><i class="fas fa-sign-out-alt"></i> <span><?php echo t('nav_logout'); ?></span></a>
    <?php echo language_switcher(); ?>
</nav>

<div class="container">
    <div class="upload-container">
        <div class="text-center mb-4">
            <i class="fas fa-cloud-upload-alt" style="font-size: 60px; color: var(--accent-yellow);"></i>
            <h2 class="mt-3" style="color: var(--accent-yellow);"><?php echo t('share_worship_content'); ?></h2>
            <p><?php echo t('upload_videos_up_to'); ?> <strong>2GB</strong> <?php echo t('using_chunked_upload'); ?></p>
        </div>
        
        <?php if($message): ?>
            <div class="alert-success mb-3">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
            </div>
            <div class="text-center"><i class="fas fa-spinner fa-spin"></i> <?php echo t('redirecting'); ?>...</div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert-danger mb-3">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data" id="uploadForm">
            <div class="mb-3">
                <label class="form-label"><i class="fas fa-tag"></i> <?php echo t('video_title_asterisk'); ?></label>
                <input type="text" name="title" id="videoTitle" class="form-control" required placeholder="<?php echo t('video_title_placeholder'); ?>">
            </div>
            
            <div class="mb-3">
                <label class="form-label"><i class="fas fa-align-left"></i> <?php echo t('description'); ?></label>
                <textarea name="description" id="videoDescription" class="form-control" rows="4" placeholder="<?php echo t('describe_video'); ?>"></textarea>
            </div>
            
            <div class="mb-3">
                <label class="form-label"><i class="fas fa-folder"></i> <?php echo t('category'); ?></label>
                <select name="category" id="videoCategory" class="form-select">
                    <option value="worship">🎵 <?php echo t('worship_service'); ?></option>
                    <option value="sermon">📖 <?php echo t('sermon_teaching'); ?></option>
                    <option value="choir">🎶 <?php echo t('choir_performance'); ?></option>
                    <option value="event">🎉 <?php echo t('church_event'); ?></option>
                    <option value="testimony">🙏 <?php echo t('testimony'); ?></option>
                    <option value="other">📹 <?php echo t('other'); ?></option>
                </select>
            </div>
            
            <div class="mb-3">
                <label class="form-label"><i class="fas fa-video"></i> <?php echo t('select_video_file'); ?></label>
                <input type="file" name="video_file" class="form-control" accept="video/*" required id="videoInput">
                <small class="text-muted"><?php echo t('max_size'); ?> <strong>2GB</strong> | <?php echo t('supported_formats_video'); ?>: MP4, WebM, MOV, AVI</small>
            </div>
            
            <div id="previewArea" class="preview-area">
                <h6><i class="fas fa-eye"></i> <?php echo t('preview'); ?></h6>
                <video id="videoPreview" controls></video>
                <div id="fileSizeInfo" class="mt-2"></div>
            </div>
            
            <div id="progressContainer" class="progress-container">
                <div class="progress">
                    <div id="progressBar" class="progress-bar" style="width: 0%">0%</div>
                </div>
                <p id="uploadStatus" class="text-center mt-2"></p>
            </div>
            
            <div class="d-flex gap-3 mt-4">
                <button type="button" class="btn-upload flex-grow-1" id="uploadBtn">
                    <i class="fas fa-cloud-upload-alt"></i> <?php echo t('upload_video_btn'); ?>
                </button>
                <a href="videos.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> <?php echo t('back'); ?>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Footer -->
<footer class="footer-last">
    <h2><i class="fas fa-heart"></i> <?php echo t('connect_with_us'); ?></h2>
    <div class="social-media-container">
        <a href="<?php echo htmlspecialchars(isset($settings['instagram']) ? $settings['instagram'] : '#'); ?>" class="media-icon-card" target="_blank">
            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/a/a5/Instagram_icon.png/600px-Instagram_icon.png" alt="Instagram">
            <span>INSTAGRAM</span>
        </a>
        <a href="<?php echo htmlspecialchars(isset($settings['facebook']) ? $settings['facebook'] : '#'); ?>" class="media-icon-card" target="_blank">
            <img src="https://upload.wikimedia.org/wikipedia/commons/0/05/Facebook_Logo_2023.png" alt="Facebook">
            <span>FACEBOOK</span>
        </a>
        <a href="<?php echo htmlspecialchars(isset($settings['youtube']) ? $settings['youtube'] : '#'); ?>" class="media-icon-card" target="_blank">
            <img src="https://upload.wikimedia.org/wikipedia/commons/e/ef/Youtube_logo.png" alt="YouTube">
            <span>YOUTUBE</span>
        </a>
    </div>
    <div class="copyright">
        &copy; <?php echo date("Y"); ?> <strong>H.Yves Productions</strong>. <?php echo t('all_rights_reserved'); ?>
    </div>
</footer>

<script>
    const videoInput = document.getElementById('videoInput');
    const videoPreview = document.getElementById('videoPreview');
    const previewArea = document.getElementById('previewArea');
    const uploadBtn = document.getElementById('uploadBtn');
    const progressContainer = document.getElementById('progressContainer');
    const progressBar = document.getElementById('progressBar');
    const uploadStatus = document.getElementById('uploadStatus');
    
    videoInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
            const sizeGB = (file.size / (1024 * 1024 * 1024)).toFixed(2);
            const sizeDisplay = sizeGB >= 1 ? sizeGB + ' GB' : sizeMB + ' MB';
            
            document.getElementById('fileSizeInfo').innerHTML = `<i class="fas fa-file-video"></i> ${file.name} (${sizeDisplay})`;
            
            const url = URL.createObjectURL(file);
            videoPreview.src = url;
            previewArea.style.display = 'block';
        }
    });
    
    uploadBtn.addEventListener('click', async function() {
        const file = videoInput.files[0];
        const title = document.getElementById('videoTitle').value;
        const description = document.getElementById('videoDescription').value;
        const category = document.getElementById('videoCategory').value;
        
        if (!title) {
            alert('<?php echo t('enter_video_title_alert'); ?>');
            return;
        }
        
        if (!file) {
            alert('<?php echo t('select_video_file_alert'); ?>');
            return;
        }
        
        // For files under 40MB, use regular upload
        if (file.size < 40 * 1024 * 1024) {
            const formData = new FormData();
            formData.append('title', title);
            formData.append('description', description);
            formData.append('category', category);
            formData.append('video_file', file);
            
            uploadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <?php echo t('uploading'); ?>...';
            uploadBtn.disabled = true;
            
            const response = await fetch('upload_video.php', {
                method: 'POST',
                body: formData
            });
            
            window.location.href = 'videos.php?upload=success';
            return;
        }
        
        // For large files, use chunked upload
        const CHUNK_SIZE = 5 * 1024 * 1024; // 5MB chunks
        const totalChunks = Math.ceil(file.size / CHUNK_SIZE);
        let currentChunk = 0;
        
        progressContainer.style.display = 'block';
        uploadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <?php echo t('uploading'); ?>...';
        uploadBtn.disabled = true;
        
        const fileName = file.name.replace(/[^a-zA-Z0-9.]/g, '_');
        
        async function uploadChunk() {
            const start = currentChunk * CHUNK_SIZE;
            const end = Math.min(start + CHUNK_SIZE, file.size);
            const chunk = file.slice(start, end);
            
            const formData = new FormData();
            formData.append('chunk', chunk);
            formData.append('chunkIndex', currentChunk);
            formData.append('totalChunks', totalChunks);
            formData.append('fileName', fileName);
            
            try {
                const response = await fetch('upload_video.php', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    currentChunk++;
                    const percent = Math.round((currentChunk / totalChunks) * 100);
                    progressBar.style.width = percent + '%';
                    progressBar.innerHTML = percent + '%';
                    uploadStatus.innerHTML = `<?php echo t('uploading_chunk'); ?> ${currentChunk} ${<?php echo t('of'); ?>} ${totalChunks} (${percent}%)`;
                    
                    if (currentChunk < totalChunks) {
                        await uploadChunk();
                    } else {
                        // All chunks uploaded, assemble
                        await assembleVideo(title, description, category, fileName, totalChunks);
                    }
                } else {
                    throw new Error(result.error || '<?php echo t('chunk_upload_failed'); ?>');
                }
            } catch (error) {
                uploadStatus.innerHTML = '<?php echo t('upload_failed'); ?>: ' + error.message;
                uploadBtn.innerHTML = '<i class="fas fa-cloud-upload-alt"></i> <?php echo t('retry_upload'); ?>';
                uploadBtn.disabled = false;
                progressContainer.style.display = 'none';
            }
        }
        
        async function assembleVideo(title, description, category, fileName, totalChunks) {
            uploadStatus.innerHTML = '<?php echo t('assembling_video'); ?>...';
            progressBar.style.width = '100%';
            progressBar.innerHTML = '<?php echo t('assembling'); ?>...';
            
            const formData = new FormData();
            formData.append('assemble', 'true');
            formData.append('title', title);
            formData.append('description', description);
            formData.append('category', category);
            formData.append('fileName', fileName);
            formData.append('totalChunks', totalChunks);
            
            try {
                const response = await fetch('upload_video.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    uploadStatus.innerHTML = '✅ ' + result.message;
                    setTimeout(() => {
                        window.location.href = 'videos.php?upload=success';
                    }, 1500);
                } else {
                    throw new Error(result.error || '<?php echo t('assembly_failed'); ?>');
                }
            } catch (error) {
                uploadStatus.innerHTML = '<?php echo t('assembly_failed'); ?>: ' + error.message;
                uploadBtn.innerHTML = '<i class="fas fa-cloud-upload-alt"></i> <?php echo t('retry_upload'); ?>';
                uploadBtn.disabled = false;
            }
        }
        
        await uploadChunk();
    });
</script>
</body>
</html>