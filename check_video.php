<?php
require_once 'language.php'; 
$conn = new mysqli("localhost", "root", "", "asessment");
$res = $conn->query("SELECT * FROM site_settings");
$settings = [];
while($row = $res->fetch_assoc()) { 
    $settings[$row['setting_key']] = $row['setting_value']; 
}
?>
<!DOCTYPE html>
<html lang="<?php echo get_html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Video Diagnostic Tool</title>
    <style>
        /* ========================================
           CSS VARIABLES & RESET
           ======================================== */
        :root {
            --main-blue: #0d47a1;
            --dark-bg: #1a1a2e;
            --accent-yellow: #ffeb3b;
            --success-color: #51cf66;
            --error-color: #ff6b6b;
            --warning-color: #ffd43b;
            --card-shadow: 0 10px 30px rgba(0,0,0,0.3);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: clamp(15px, 4vw, 30px);
            background: linear-gradient(135deg, var(--dark-bg) 0%, #0f0f23 100%);
            color: white;
            min-height: 100vh;
        }

        /* ========================================
           HEADER STYLES
           ======================================== */
        h1 {
            font-size: clamp(22px, 6vw, 32px);
            margin-bottom: clamp(20px, 5vw, 30px);
            text-align: center;
            color: var(--accent-yellow);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        h1:before {
            content: '🔧';
            font-size: clamp(28px, 7vw, 40px);
        }

        h2 {
            font-size: clamp(18px, 5vw, 24px);
            margin-bottom: 15px;
            color: var(--accent-yellow);
            border-left: 4px solid var(--accent-yellow);
            padding-left: 12px;
        }

        h3 {
            font-size: clamp(16px, 4.5vw, 20px);
            margin-bottom: 15px;
            color: var(--accent-yellow);
        }

        /* ========================================
           CARD STYLES - RESPONSIVE
           ======================================== */
        .card {
            background: rgba(22, 33, 62, 0.9);
            backdrop-filter: blur(10px);
            padding: clamp(20px, 5vw, 30px);
            margin: 20px 0;
            border-radius: 16px;
            border: 1px solid rgba(255,235,59,0.2);
            transition: var(--transition);
            box-shadow: var(--card-shadow);
        }

        .card:hover {
            transform: translateY(-3px);
            border-color: var(--accent-yellow);
        }

        /* ========================================
           MESSAGE STYLES
           ======================================== */
        .error { 
            color: var(--error-color); 
            background: rgba(255,107,107,0.1);
            padding: 12px;
            border-radius: 10px;
            border-left: 4px solid var(--error-color);
            margin: 10px 0;
            font-size: clamp(13px, 3.5vw, 15px);
        }

        .success { 
            color: var(--success-color); 
            background: rgba(81,207,102,0.1);
            padding: 12px;
            border-radius: 10px;
            border-left: 4px solid var(--success-color);
            margin: 10px 0;
            font-size: clamp(13px, 3.5vw, 15px);
        }

        .warning { 
            color: var(--warning-color); 
            background: rgba(255,212,59,0.1);
            padding: 12px;
            border-radius: 10px;
            border-left: 4px solid var(--warning-color);
            margin: 10px 0;
            font-size: clamp(13px, 3.5vw, 15px);
        }

        /* ========================================
           VIDEO PLAYER - RESPONSIVE
           ======================================== */
        video {
            max-width: 100%;
            width: 100%;
            margin: 20px 0;
            border: 2px solid rgba(255,235,59,0.3);
            border-radius: 12px;
            background: #000;
            display: block;
        }

        /* ========================================
           DETAILS / SUMMARY STYLES
           ======================================== */
        details {
            margin-top: 15px;
            background: rgba(0,0,0,0.3);
            border-radius: 10px;
            padding: 10px;
        }

        summary {
            cursor: pointer;
            font-weight: bold;
            color: var(--accent-yellow);
            padding: 8px;
            border-radius: 8px;
            transition: var(--transition);
            font-size: clamp(13px, 3.5vw, 14px);
        }

        summary:hover {
            background: rgba(255,235,59,0.1);
        }

        pre {
            background: #0a0a0f;
            padding: clamp(12px, 3vw, 15px);
            overflow-x: auto;
            border-radius: 8px;
            font-size: clamp(11px, 3vw, 13px);
            font-family: 'Courier New', monospace;
            margin-top: 10px;
            white-space: pre-wrap;
            word-wrap: break-word;
            color: #4caf50;
        }

        /* ========================================
           INFO TEXT STYLES
           ======================================== */
        p {
            font-size: clamp(13px, 3.5vw, 15px);
            line-height: 1.6;
            margin: 10px 0;
        }

        /* ========================================
           SOLUTION SECTION
           ======================================== */
        .solution-card {
            background: linear-gradient(135deg, rgba(13,71,161,0.2), rgba(5,25,55,0.3));
            border: 2px solid var(--accent-yellow);
        }

        .solution-card h3 {
            text-align: center;
            border: none;
            margin-bottom: 20px;
        }

        .ffmpeg-command {
            background: #0a0a0f;
            padding: clamp(12px, 3vw, 15px);
            border-radius: 10px;
            overflow-x: auto;
            margin: 15px 0;
        }

        .ffmpeg-command code {
            font-family: 'Courier New', monospace;
            font-size: clamp(11px, 3vw, 13px);
            color: #4caf50;
            word-break: break-all;
            white-space: pre-wrap;
        }

        /* ========================================
           GRID LAYOUT FOR MULTIPLE CARDS
           ======================================== */
        .cards-container {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
        }

        @media (min-width: 768px) {
            .cards-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (min-width: 1024px) {
            .cards-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        /* ========================================
           UTILITY CLASSES
           ======================================== */
        .text-center {
            text-align: center;
        }
        
        .mt-2 {
            margin-top: 10px;
        }
        
        .mt-3 {
            margin-top: 15px;
        }
        
        .mb-2 {
            margin-bottom: 10px;
        }
        
        .mb-3 {
            margin-bottom: 15px;
        }

        /* ========================================
           BUTTON STYLES
           ======================================== */
        .btn {
            background: var(--accent-yellow);
            color: #000;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            font-size: clamp(12px, 3vw, 14px);
        }

        .btn:hover {
            transform: translateY(-2px);
            background: #fdd835;
        }

        /* ========================================
           RESPONSIVE BREAKPOINTS
           ======================================== */
        @media (max-width: 480px) {
            body {
                padding: 15px;
            }
            
            .card {
                padding: 15px;
            }
            
            pre, .ffmpeg-command {
                font-size: 10px;
            }
        }

        @media (min-width: 481px) and (max-width: 768px) {
            body {
                padding: 20px;
            }
            
            .card {
                padding: 20px;
            }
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
           LOADING ANIMATION
           ======================================== */
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .loading {
            animation: pulse 1.5s ease infinite;
        }

        /* ========================================
           PRINT STYLES
           ======================================== */
        @media print {
            body {
                background: white;
                color: black;
            }
            
            .card {
                break-inside: avoid;
                border: 1px solid #ddd;
                background: white;
                color: black;
            }
            
            video, .btn {
                display: none;
            }
        }

        /* ========================================
           TOUCH-FRIENDLY (Mobile)
           ======================================== */
        @media (max-width: 768px) {
            button, 
            .btn,
            summary {
                min-height: 44px;
                display: inline-flex;
                align-items: center;
            }
        }
    </style>
</head>
<body>

    <h1>Video Diagnostic Tool</h1>
    
    <div class="cards-container">
    <?php
    $videos = [
        'Agape Video' => isset($settings['agape_video']) ? $settings['agape_video'] : null,
        'New Creation Video' => isset($settings['new_creation_video']) ? $settings['new_creation_video'] : null
    ];
    
    foreach ($videos as $name => $path):
    ?>
    <div class="card">
        <h2><?php echo htmlspecialchars($name); ?></h2>
        
        <?php if (empty($path)): ?>
            <p class="error">
                <strong>❌ No video path found in database!</strong>
            </p>
        <?php elseif (!file_exists($path)): ?>
            <p class="error">
                <strong>❌ File not found at:</strong> <?php echo htmlspecialchars($path); ?>
            </p>
            <p><strong>Full path:</strong> <?php echo realpath(dirname($path)) . '/' . basename($path); ?></p>
        <?php else: ?>
            <p class="success">
                <strong>✅ File exists:</strong> <?php echo htmlspecialchars(basename($path)); ?>
            </p>
            <p><strong>📦 File size:</strong> <?php echo round(filesize($path) / 1024 / 1024, 2); ?> MB</p>
            
            <?php
            // Get video info using ffprobe if available
            $ffprobe = shell_exec('ffprobe -v error -select_streams v:0 -show_entries stream=codec_name,width,height -of default=noprint_wrappers=1:nokey=1 "' . $path . '" 2>&1');
            $audioInfo = shell_exec('ffprobe -v error -select_streams a:0 -show_entries stream=codec_name -of default=noprint_wrappers=1:nokey=1 "' . $path . '" 2>&1');
            ?>
            
            <p><strong>📹 Video Codec:</strong> 
                <?php echo !empty($ffprobe) ? htmlspecialchars($ffprobe) : '<span class="warning">Unknown (ffprobe not available)</span>'; ?>
            </p>
            <p><strong>🎵 Audio Codec:</strong> 
                <?php echo !empty($audioInfo) ? htmlspecialchars($audioInfo) : '<span class="warning">Unknown</span>'; ?>
            </p>
            
            <?php if (!empty($ffprobe) && !str_contains($ffprobe, 'h264') && !str_contains($ffprobe, 'h265')): ?>
                <p class="warning">
                    <strong>⚠️ WARNING:</strong> Your video uses <?php echo htmlspecialchars($ffprobe); ?> codec. 
                    Browser needs H.264 codec for video playback!
                </p>
            <?php endif; ?>
            
            <h3>🎬 Test Playback:</h3>
            <video controls preload="metadata">
                <source src="<?php echo htmlspecialchars($path); ?>" type="video/mp4">
                Your browser cannot play this video.
            </video>
            
            <details>
                <summary>🔍 Debug Info</summary>
                <pre>
Path: <?php echo $path; ?>
Absolute: <?php echo realpath($path); ?>
MIME Type: <?php echo mime_content_type($path); ?>
File Name: <?php echo basename($path); ?>
Directory: <?php echo dirname($path); ?>
                </pre>
            </details>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
    </div>
    
    <div class="card solution-card">
        <h3>📋 Solution Guide</h3>
        <p>If you hear audio but no video, your video file needs to be converted to H.264 codec.</p>
        
        <p><strong>🔧 Use this FFmpeg command to fix your video:</strong></p>
        <div class="ffmpeg-command">
            <code>ffmpeg -i input.mp4 -c:v libx264 -c:a aac -movflags +faststart -vf "scale=1280:-2" output_fixed.mp4</code>
        </div>
        
        <p><strong>🎬 Or use HandBrake (free software):</strong></p>
        <ul style="margin-left: 20px; margin-top: 10px; line-height: 1.6;">
            <li>Download HandBrake from <a href="https://handbrake.fr" target="_blank" style="color: var(--accent-yellow);">handbrake.fr</a></li>
            <li>Open your video file</li>
            <li>Select preset: "Fast 1080p30"</li>
            <li>Click "Start Encode"</li>
            <li>Upload the converted video to your server</li>
        </ul>
        
        <div class="mt-3 text-center">
            <a href="Bhome.php" class="btn">
                <i class="fas fa-home"></i> Back to Home
            </a>
        </div>
    </div>

</body>
</html>