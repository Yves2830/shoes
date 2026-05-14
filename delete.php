<?php
require_once 'language.php'; 
include "wifi1.php";
// Configuration - Adjust these values as needed
$auto_delete_enabled = true;  // Set to false to disable auto-delete
$hours_to_keep = 24;          // Keep snapshots for 24 hours (change as needed)
$minutes_to_keep = 0;         // Additional minutes (e.g., 30 for 24.5 hours)

// Calculate the cutoff time
$cutoff_minutes = ($hours_to_keep * 60) + $minutes_to_keep;
$cutoff_time = date('Y-m-d H:i:s', strtotime("-$cutoff_minutes minutes"));

// 1. AUTO-DELETE: Remove old snapshots based on their submission_time
if ($auto_delete_enabled) {
    $auto_delete_query = "DELETE FROM attendance WHERE submission_time < '$cutoff_time'";
    
    if (mysqli_query($conn, $auto_delete_query)) {
        $deleted_count = mysqli_affected_rows($conn);
        if ($deleted_count > 0) {
            $auto_msg = "🗑️ " . t('auto_delete_text') . " $deleted_count " . t('record_s') . " " . t('older_than') . " $cutoff_time";
            error_log(date('Y-m-d H:i:s') . " - Auto-deleted $deleted_count records older than $cutoff_time\n", 3, "auto_delete_log.txt");
        }
    } else {
        $auto_msg = "⚠️ " . t('auto_delete_error') . " " . mysqli_error($conn);
    }
}
$social_settings = [];
$social_result = $conn->query("SELECT setting_key, setting_value FROM site_settings");
if ($social_result) {
    while($row = $social_result->fetch_assoc()) {
        $social_settings[$row['setting_key']] = $row['setting_value'];
    }
}

// Handle manual deletion of a specific record
$msg = '';
$msg_type = '';
if (isset($_POST['delete_record'])) {
    $person_id = mysqli_real_escape_string($conn, $_POST['person_id']);
    $submission_time = mysqli_real_escape_string($conn, $_POST['submission_time']);
    if (!empty($person_id) && !empty($submission_time)) {
        $del_query = "DELETE FROM attendance WHERE person_id='$person_id' AND submission_time='$submission_time'";
        if (mysqli_query($conn, $del_query)) {
            $msg = "✅ " . t('record_deleted');
            $msg_type = "success";
        } else {
            $msg = "❌ " . t('error_deleting_record') . " " . mysqli_error($conn);
            $msg_type = "danger";
        }
    } else {
        $msg = "⚠️ " . t('invalid_record');
        $msg_type = "danger";
    }
}

// Handle deletion of entire snapshot (all records with same submission_time)
if (isset($_POST['delete_snapshot'])) {
    $time = mysqli_real_escape_string($conn, $_POST['submission_time']);
    if (!empty($time)) {
        $del_query = "DELETE FROM attendance WHERE submission_time='$time'";
        if (mysqli_query($conn, $del_query)) {
            $deleted_rows = mysqli_affected_rows($conn);
            $msg = "✅ " . t('snapshot_deleted') . " " . htmlspecialchars($time) . " " . t('deleted') . "! ($deleted_rows " . t('records_removed') . ")";
            $msg_type = "success";
        } else {
            $msg = "❌ " . t('error_deleting_snapshot') . " " . mysqli_error($conn);
            $msg_type = "danger";
        }
    } else {
        $msg = "⚠️ " . t('invalid_snapshot');
        $msg_type = "danger";
    }
}

// Get Search Parameters
$search_input = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_query = mysqli_real_escape_string($conn, $search_input);

// Date helper (DD/MM/YYYY to YYYY-MM-DD)
if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $search_input, $matches)) {
    $search_query = $matches[3] . "-" . $matches[2] . "-" . $matches[1];
}

// Build the main query to show records with their descriptions (JOIN with people table)
$main_query = "SELECT a.id, a.person_id, a.submission_time, a.present, a.notes,
                      p.first_name, p.second_name, p.location, p.phone
               FROM attendance a
               LEFT JOIN people p ON a.person_id = p.id
               WHERE 1=1";

if (!empty($search_input)) {
    $escaped_search = mysqli_real_escape_string($conn, $search_input);
    $main_query .= " AND (a.submission_time LIKE '%$escaped_search%' 
                      OR p.first_name LIKE '%$escaped_search%' 
                      OR p.second_name LIKE '%$escaped_search%'
                      OR a.notes LIKE '%$escaped_search%')";
}

$main_query .= " ORDER BY a.submission_time DESC, a.id ASC";

// Limit results if not searching and not "all"
if (empty($search_input) && !isset($_GET['all'])) {
    $main_query .= " LIMIT 50";
}

$records_result = mysqli_query($conn, $main_query);
if (!$records_result) {
    $records_result = false;
}

// Get unique snapshot times for grouping display
$snapshots_query = "SELECT DISTINCT a.submission_time, COUNT(*) as record_count, a.notes
                    FROM attendance a
                    WHERE 1=1";
if (!empty($search_input)) {
    $escaped_search = mysqli_real_escape_string($conn, $search_input);
    $snapshots_query .= " AND (a.submission_time LIKE '%$escaped_search%' 
                          OR a.notes LIKE '%$escaped_search%')";
}
$snapshots_query .= " GROUP BY a.submission_time ORDER BY a.submission_time DESC";
$snapshots_result = mysqli_query($conn, $snapshots_query);
?>

<!DOCTYPE html>
<html lang="<?php echo get_html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title><?php echo t('admin_panel'); ?> - <?php echo t('delete_attendance'); ?></title>
    <?php echo language_switcher_css(); ?> 
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --main-blue: #0d47a1;
            --dark-bg: #051937;
            --accent-yellow: #ffeb3b;
            --pure-white: #ffffff;
            --card-bg: #1e293b;
            --danger-red: #ef4444;
            --danger-hover: #dc2626;
            --success-green: #10b981;
            --info-blue: #3b82f6;
            --border-glow: rgba(255, 235, 59, 0.25);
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

        .responsive-container {
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
            padding: 1rem;
        }

        .admin-header {
            background: rgba(30, 41, 59, 0.75);
            backdrop-filter: blur(8px);
            border-radius: 2rem;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid var(--border-glow);
            box-shadow: var(--card-shadow);
            text-align: center;
            position: relative;
        }
        .admin-header h2 {
            font-size: clamp(1.5rem, 5vw, 2.2rem);
            font-weight: 700;
            background: linear-gradient(135deg, #fff, var(--accent-yellow));
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent;
            margin-bottom: 0.5rem;
        }

        .auto-delete-badge {
            background: rgba(16, 185, 129, 0.2);
            border: 1px solid var(--success-green);
            border-radius: 2rem;
            padding: 0.5rem 1rem;
            display: inline-block;
            margin-top: 0.5rem;
        }

        .back-button-container {
            position: absolute;
            top: 1.2rem;
            right: 1.5rem;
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

        .search-card {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(10px);
            border-radius: 1.5rem;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid var(--border-glow);
        }
        .search-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            align-items: flex-end;
        }
        .search-field {
            flex: 2;
            min-width: 180px;
        }
        .search-btn-wrap, .view-all-wrap {
            flex: 0.8;
            min-width: 110px;
        }
        .form-control-search {
            background: rgba(255,255,255,0.1) !important;
            border: 1px solid var(--accent-yellow) !important;
            color: white !important;
            border-radius: 2rem !important;
            padding: 0.75rem 1.2rem !important;
            width: 100%;
        }

        .btn-gold {
            background: linear-gradient(105deg, var(--accent-yellow), #fdd835);
            color: #000;
            font-weight: 700;
            border-radius: 2rem;
            padding: 0.7rem 1rem;
            border: none;
            transition: var(--transition);
            width: 100%;
            cursor: pointer;
        }
        .btn-outline-light {
            border-radius: 2rem;
            padding: 0.7rem 1rem;
            border: 1px solid rgba(255,255,255,0.3);
            background: transparent;
            color: white;
            transition: var(--transition);
            width: 100%;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        .btn-outline-light:hover {
            background: rgba(255,235,59,0.2);
            border-color: var(--accent-yellow);
            color: var(--accent-yellow);
        }
        .btn-danger-sm {
            background: var(--danger-red);
            border: none;
            border-radius: 2rem;
            padding: 0.45rem 1rem;
            font-size: 0.85rem;
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            cursor: pointer;
            color: white;
        }
        .btn-warning-sm {
            background: #f59e0b;
            border: none;
            border-radius: 2rem;
            padding: 0.45rem 1rem;
            font-size: 0.85rem;
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            cursor: pointer;
            color: white;
        }

        .snapshot-card {
            background: rgba(30, 41, 59, 0.6);
            border-radius: 1.5rem;
            margin-bottom: 2rem;
            overflow: hidden;
            border: 1px solid var(--border-glow);
        }
        .snapshot-header {
            background: rgba(13, 71, 161, 0.9);
            padding: 1rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            cursor: pointer;
            transition: var(--transition);
        }
        .snapshot-header:hover {
            background: rgba(13, 71, 161, 1);
        }
        .snapshot-time {
            font-size: 1.1rem;
            font-weight: bold;
        }
        .snapshot-time i {
            color: var(--accent-yellow);
            margin-right: 0.5rem;
        }
        .snapshot-stats {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }
        .badge-count {
            background: var(--accent-yellow);
            color: #000;
            padding: 0.3rem 0.8rem;
            border-radius: 2rem;
            font-weight: bold;
        }
        .snapshot-notes {
            background: rgba(0,0,0,0.3);
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
            color: #ccc;
            border-top: 1px solid rgba(255,235,59,0.1);
        }
        .toggle-icon {
            transition: var(--transition);
        }
        .records-container {
            display: none;
        }
        .records-container.show {
            display: block;
        }
        .alert-custom, .alert-success-custom, .alert-auto {
            border-radius: 1rem;
            padding: 0.8rem 1.2rem;
            margin-bottom: 1.5rem;
        }
        .alert-custom {
            background: rgba(239,68,68,0.2);
            border-left: 5px solid var(--danger-red);
        }
        .alert-success-custom {
            background: rgba(46,204,113,0.2);
            border-left: 5px solid #2ecc71;
        }
        .alert-auto {
            background: rgba(16,185,129,0.15);
            border-left: 5px solid var(--success-green);
        }
        .empty-message {
            text-align: center;
            padding: 3rem;
            background: rgba(255,255,255,0.05);
            border-radius: 1.5rem;
        }
        .footer-last {
            background: #000;
            padding: clamp(40px, 8vw, 60px) clamp(15px, 4vw, 20px);
            text-align: center;
            border-top: 5px solid var(--accent-yellow);
            margin-top: clamp(60px, 10vw, 100px);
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
        .media-icon-card img {
            width: clamp(40px, 10vw, 50px);
            height: clamp(40px, 10vw, 50px);
            background: white;
            padding: 8px;
            border-radius: 12px;
            margin-bottom: 8px;
            object-fit: contain;
        }
        .footer-note {
            text-align: center;
            margin-top: 2rem;
            font-size: 0.75rem;
            opacity: 0.6;
        }

        @media (max-width: 768px) {
            .snapshot-header {
                flex-direction: column;
                text-align: center;
            }
            .btn-danger-sm, .btn-warning-sm {
                padding: 0.3rem 0.6rem;
                font-size: 0.7rem;
            }
            .back-button-container {
                position: static;
                margin-top: 1rem;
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
        <a href="Bfirst.php"><i class="fas fa-user-check"></i> <span><?php echo t('nav_checking'); ?></span></a>
        <a href="report.php"><i class="fas fa-file-invoice"></i> <span><?php echo t('nav_reports'); ?></span></a>
        <a href="logout.php" style="color: #ff5252;"><i class="fas fa-sign-out-alt"></i> <span><?php echo t('nav_logout'); ?></span></a>
        <?php echo language_switcher(); ?>
    </nav>

    <div class="responsive-container">
        <div class="admin-header">
            <div class="back-button-container">
                <a href="attendence.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> <?php echo t('back_to_attendance'); ?>
                </a>
            </div>
            <h2><i class="fas fa-list-alt me-2"></i> <?php echo t('manage_records'); ?></h2>
            <p><?php echo t('view_delete'); ?></p>
            <div class="auto-delete-badge">
                <i class="fas fa-clock"></i> <?php echo t('auto_delete_prefix'); ?> <?php echo $hours_to_keep; ?> <?php echo t('hours'); ?>
            </div>
        </div>

        <?php if(isset($auto_msg)): ?>
            <div class="alert-auto mb-3"><?php echo $auto_msg; ?></div>
        <?php endif; ?>

        <?php if (!empty($msg)): ?>
            <div class="alert-<?php echo $msg_type === 'success' ? 'success-custom' : 'custom'; ?> mb-3">
                <?php echo $msg; ?>
            </div>
        <?php endif; ?>

        <!-- Search Section -->
        <div class="search-card">
            <form method="GET" action="delete.php" class="search-grid">
                <div class="search-field">
                    <label class="form-label mb-1 small"><?php echo t('search_by'); ?></label>
                    <input type="text" name="search" class="form-control-search" 
                           placeholder="<?php echo t('search_placeholder'); ?>" 
                           value="<?php echo htmlspecialchars($search_input); ?>">
                </div>
                <div class="search-btn-wrap">
                    <button type="submit" class="btn-gold"><i class="fas fa-search"></i> <?php echo t('btn_search'); ?></button>
                </div>
                <div class="view-all-wrap">
                    <a href="delete.php?all=true" class="btn-outline-light"><i class="fas fa-eye"></i> <?php echo t('view_all'); ?></a>
                </div>
            </form>
        </div>

        <!-- Snapshots grouped by submission time -->
        <?php if($snapshots_result && mysqli_num_rows($snapshots_result) > 0): ?>
            <div class="mb-3">
                <span class="badge bg-secondary p-2"><i class="fas fa-database"></i> <?php echo t('total_snapshots'); ?>: <?php echo mysqli_num_rows($snapshots_result); ?></span>
            </div>
            
            <?php while($snapshot = mysqli_fetch_assoc($snapshots_result)): 
                $current_time = $snapshot['submission_time'];
                $snapshot_notes = $snapshot['notes'];
                $record_count = $snapshot['record_count'];
                
                // Calculate age
                $sub_time = strtotime($current_time);
                $age_seconds = time() - $sub_time;
                $age_hours = floor($age_seconds / 3600);
                $is_old = ($age_seconds > ($hours_to_keep * 3600));
            ?>
                <div class="snapshot-card" data-snapshot-time="<?php echo htmlspecialchars($current_time); ?>">
                    <div class="snapshot-header" onclick="toggleRecords(this)">
                        <div class="snapshot-time">
                            <i class="fas fa-calendar-alt"></i>
                            <?php echo date('l, d M Y - h:i A', strtotime($current_time)); ?>
                            <?php if($is_old): ?>
                                <span class="badge bg-danger ms-2"><i class="fas fa-skull"></i> <?php echo t('expired'); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="snapshot-stats">
                            <span class="badge-count"><i class="fas fa-users"></i> <?php echo $record_count; ?> <?php echo t('total'); ?></span>
                            <i class="fas fa-chevron-down toggle-icon"></i>
                        </div>
                        <div class="snapshot-actions" onclick="event.stopPropagation()">
                            <form method="POST" action="delete.php<?php echo !empty($search_input) ? '?search='.urlencode($search_input) : (isset($_GET['all'])?'?all=true':''); ?>" style="display:inline">
                                <input type="hidden" name="submission_time" value="<?php echo htmlspecialchars($current_time); ?>">
                                <button type="submit" name="delete_snapshot" class="btn-warning-sm" onclick="return confirm('<?php echo t('delete_snapshot_confirm'); ?> <?php echo $record_count; ?> <?php echo t('records'); ?>?')">
                                    <i class="fas fa-trash-alt"></i> <?php echo t('delete_all'); ?> (<?php echo $record_count; ?>)
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php if(!empty($snapshot_notes)): ?>
                        <div class="snapshot-notes">
                            <i class="fas fa-quote-left me-1 opacity-50"></i> 
                            <strong><?php echo t('notes'); ?>:</strong> <?php echo htmlspecialchars($snapshot_notes); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
            
            <div class="mt-3 small text-center text-secondary">
                <i class="fas fa-info-circle"></i> <?php echo t('click_expand'); ?>
            </div>
        <?php else: ?>
            <div class="empty-message">
                <i class="fas fa-database fa-3x mb-3 opacity-50"></i>
                <p><?php echo t('no_records'); ?></p>
                <?php if(!empty($search_input)): ?>
                    <a href="delete.php" class="btn-outline-light mt-2 d-inline-block"><?php echo t('clear_search'); ?></a>
                <?php else: ?>
                    <small><?php echo t('empty_table'); ?></small>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <div class="footer-note">
            <i class="fas fa-shield-alt"></i> <?php echo t('auto_delete_note'); ?> <?php echo $hours_to_keep; ?> <?php echo t('hours'); ?>
        </div>
    </div>

    
    <script>
        function toggleRecords(headerElement) {
            // This function is kept but does nothing - original functionality preserved
            const icon = headerElement.querySelector('.toggle-icon');
            if(icon) {
                if(icon.classList.contains('fa-chevron-down')) {
                    icon.classList.remove('fa-chevron-down');
                    icon.classList.add('fa-chevron-up');
                } else {
                    icon.classList.remove('fa-chevron-up');
                    icon.classList.add('fa-chevron-down');
                }
            }
        }
        
        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert-custom, .alert-success-custom, .alert-auto').forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
<?php
require_once 'language.php'; 
// Increase limits for video playback and handling
ini_set('max_execution_time', '300');
ini_set('memory_limit', '512M');
ini_set('post_max_size', '2000M');
ini_set('upload_max_filesize', '2000M');
// Database connection
$conn = new mysqli("localhost", "root", "", "asessment");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Ensure videos table exists with proper structure for large videos
$res = $conn->query("SELECT * FROM site_settings");
$settings = [];
while($row = $res->fetch_assoc()) { 
    $settings[$row['setting_key']] = $row['setting_value']; 
}

// Get category filter
$categoryFilter = isset($_GET['category']) ? $_GET['category'] : 'all';
$searchQuery = isset($_GET['search']) ? $_GET['search'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$videosPerPage = 12; // Number of videos per page

// Calculate offset
$offset = ($page - 1) * $videosPerPage;

// Build count query for total videos (fixed SQL)
$countSql = "SELECT COUNT(*) as total FROM videos WHERE 1=1";
if ($categoryFilter != 'all') {
    $countSql .= " AND category = '" . $conn->real_escape_string($categoryFilter) . "'";
}
if (!empty($searchQuery)) {
    $searchTerm = $conn->real_escape_string($searchQuery);
    $countSql .= " AND (title LIKE '%$searchTerm%' OR description LIKE '%$searchTerm%')";
}

$countResult = $conn->query($countSql);
$totalVideos = $countResult ? $countResult->fetch_assoc()['total'] : 0;
$totalPages = $totalVideos > 0 ? ceil($totalVideos / $videosPerPage) : 1;

// Build query with pagination (fixed SQL)
$sql = "SELECT * FROM videos WHERE 1=1";
if ($categoryFilter != 'all') {
    $sql .= " AND category = '" . $conn->real_escape_string($categoryFilter) . "'";
}
if (!empty($searchQuery)) {
    $searchTerm = $conn->real_escape_string($searchQuery);
    $sql .= " AND (title LIKE '%$searchTerm%' OR description LIKE '%$searchTerm%')";
}
$sql .= " ORDER BY uploaded_at DESC LIMIT $offset, $videosPerPage";

$result = $conn->query($sql);

// Calculate total video size
$totalSizeResult = $conn->query("SELECT SUM(file_size) as total_size FROM videos");
$totalVideoSize = $totalSizeResult ? $totalSizeResult->fetch_assoc()['total_size'] : 0;
?>
<!DOCTYPE html>
<html lang="<?php echo get_html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, maximum-scale=1.0, user-scalable=yes">
    <title><?php echo t('videos_gallery_title'); ?> - Agape & New Creation Worship</title>
    <?php echo language_switcher_css(); ?> 
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        :root {
            --main-blue: #0d47a1;
            --dark-bg: #051937;
            --accent-yellow: #ffeb3b;
            --card-shadow: 0 10px 30px rgba(0,0,0,0.5);
            --transition: all 0.3s ease;
        }
        
        body {
            background: linear-gradient(135deg, var(--dark-bg) 0%, #0a2a4a 100%);
            color: white;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            scroll-behavior: smooth;
        }
       
        /* Stats Bar */
        .stats-bar {
            background: rgba(255,235,59,0.1);
            border-radius: 15px;
            padding: 15px 20px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .stat-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
        }
        
        .stat-item i {
            color: var(--accent-yellow);
            font-size: 20px;
        }
        
        /* Main Container */
        .videos-container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 20px;
            flex: 1;
        }
        
        .section-title {
            text-align: center;
            font-size: clamp(28px, 6vw, 42px);
            color: var(--accent-yellow);
            margin-bottom: 40px;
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
            border-radius: 2px;
        }
        
        /* Filter Bar */
        .filter-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 40px;
            background: rgba(255,255,255,0.05);
            padding: 20px;
            border-radius: 15px;
            backdrop-filter: blur(10px);
        }
        
        .filter-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            background: transparent;
            border: 1px solid rgba(255,235,59,0.3);
            color: white;
            padding: 8px 20px;
            border-radius: 25px;
            cursor: pointer;
            transition: var(--transition);
            font-size: clamp(12px, 3.5vw, 14px);
        }
        
        .filter-btn.active, .filter-btn:hover {
            background: var(--accent-yellow);
            color: #000;
            border-color: var(--accent-yellow);
            transform: scale(1.05);
        }
        
        .search-box {
            display: flex;
            gap: 10px;
            flex: 1;
            max-width: 400px;
        }
        .search-box input {
            padding: 10px 15px;
            border-radius: 25px;
            border: none;
            width: 100%;
            font-size: 14px;
        }
        .search-box button {
            background: var(--accent-yellow);
            border: none;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: bold;
            cursor: pointer;
            transition: var(--transition);
        }
        .search-box button:hover {
            transform: scale(1.05);
            background: #fdd835;
        }
        /* Video Grid */
        .video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
        }
        .video-card {
            background: rgba(255,255,255,0.05);
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid rgba(255,235,59,0.15);
            transition: var(--transition);
            animation: fadeIn 0.5s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .video-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--card-shadow);
            border-color: var(--accent-yellow);
        }
        .video-wrapper {
            position: relative;
            background: #000;
            aspect-ratio: 16/9;
            cursor: pointer;
        }
        video {
            width: 100% !important;
            height: 100% !important;
            object-fit: contain !important;
            background-color: #000;
            display: block !important;
        }
        
        .video-info {
            padding: 20px;
        }
        
        .video-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 8px;
            color: var(--accent-yellow);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .video-description {
            font-size: 14px;
            opacity: 0.8;
            margin-bottom: 10px;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .video-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            opacity: 0.6;
            margin-top: 10px;
            flex-wrap: wrap;
            gap: 8px;
        }
        
        .category-badge {
            background: rgba(255,235,59,0.2);
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 11px;
        }
        
        .video-size {
            background: rgba(0,0,0,0.5);
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 10px;
        }
        
        .btn-delete {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .btn-delete:hover {
            background: #c0392b;
            transform: scale(1.05);
        }
        
        /* No Videos */
        .no-videos {
            text-align: center;
            padding: 60px 20px;
            background: rgba(255,255,255,0.05);
            border-radius: 20px;
        }
        
        .btn-upload {
            background: var(--accent-yellow);
            color: #000;
            padding: 12px 30px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: bold;
            display: inline-block;
            transition: var(--transition);
        }
        
        .btn-upload:hover {
            transform: scale(1.05);
            background: #fdd835;
            color: #000;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-top: 50px;
            flex-wrap: wrap;
        }
        
        .pagination a, .pagination span {
            background: rgba(255,255,255,0.1);
            color: white;
            padding: 8px 14px;
            border-radius: 8px;
            text-decoration: none;
            transition: var(--transition);
            border: 1px solid rgba(255,235,59,0.3);
            font-size: 14px;
        }
        
        .pagination a:hover {
            background: var(--accent-yellow);
            color: #000;
            transform: translateY(-2px);
        }
        
        .pagination .active {
            background: var(--accent-yellow);
            color: #000;
            border-color: var(--accent-yellow);
        }
        
        .pagination .disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .video-stats {
            text-align: center;
            margin-bottom: 20px;
            color: rgba(255,255,255,0.7);
            font-size: 14px;
        }
        
        /* Notification */
        .upload-notification {
            position: fixed;
            top: 90px;
            right: 20px;
            background: #2ecc71;
            color: white;
            padding: 15px 25px;
            border-radius: 10px;
            z-index: 2000;
            animation: slideIn 0.5s ease;
            display: none;
            box-shadow: 0 5px 20px rgba(0,0,0,0.3);
            font-size: 14px;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        /* Footer */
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
        }
        
        .media-icon-card span {
            color: var(--accent-yellow);
            font-size: clamp(10px, 2.5vw, 12px);
            font-weight: bold;
        }
        
        .copyright {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
            font-size: 12px;
            color: rgba(255,255,255,0.5);
        }
        
        /* Format file size function */
        .format-size {
            font-family: monospace;
        }
        
        /* Touch-friendly */
        @media (max-width: 768px) {
            button, 
            .nav-bar a,
            .filter-btn,
            .btn-delete,
            .btn-upload,
            .media-icon-card {
                min-height: 44px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
            
            input, textarea {
                font-size: 16px !important;
            }
            
            .video-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .filter-bar {
                flex-direction: column;
                align-items: stretch;
            } 
            .search-box {
                max-width: 100%;
            }
            .pagination a, .pagination span {
                padding: 6px 12px;
                font-size: 12px;
            }
            .stats-bar {
                flex-direction: column;
                text-align: center;
            }
        }
        @media (max-width: 480px) {
            .nav-bar {
                gap: 5px;
                padding: 10px;
            }
            .nav-bar a {
                font-size: 10px;
                padding: 6px 8px;
            }
            .nav-bar a span {
                display: none;
            }
            .nav-bar a i {
                font-size: 16px;
            }
            .filter-btn {
                padding: 6px 12px;
                font-size: 11px;
            }
            .video-title {
                font-size: 16px;
            }
            .upload-notification {
                top: 80px;
                right: 10px;
                left: 10px;
                text-align: center;
            }
        }
        /* Scrollbar */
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
    </style>
</head>
<body>
<div class="videos-container">
    <h2 class="section-title"><i class="fas fa-music"></i> <?php echo t('our_videos'); ?></h2>
    
    <!-- Statistics Bar -->
    <div class="stats-bar">
        <div class="stat-item">
            <i class="fas fa-video"></i>
            <span><?php echo t('total_videos'); ?>: <strong><?php echo $totalVideos; ?></strong></span>
        </div>
        <div class="stat-item">
            <i class="fas fa-hdd"></i>
            <span><?php echo t('total_storage'); ?>: <strong><?php echo round($totalVideoSize / (1024 * 1024 * 1024), 2); ?> GB</strong></span>
        </div>
        <div class="stat-item">
            <i class="fas fa-calendar"></i>
            <span><?php echo t('last_updated'); ?>: <strong><?php echo date('M d, Y'); ?></strong></span>
        </div>
    </div>
    <div class="filter-bar">
        <div class="filter-buttons">
            <button class="filter-btn <?php echo $categoryFilter == 'all' ? 'active' : ''; ?>" onclick="filterVideos('all')"><?php echo t('all_videos'); ?></button>
            <button class="filter-btn <?php echo $categoryFilter == 'worship' ? 'active' : ''; ?>" onclick="filterVideos('worship')">🎵 <?php echo t('worship'); ?></button>
            <button class="filter-btn <?php echo $categoryFilter == 'sermon' ? 'active' : ''; ?>" onclick="filterVideos('sermon')">📖 <?php echo t('sermons'); ?></button>
            <button class="filter-btn <?php echo $categoryFilter == 'choir' ? 'active' : ''; ?>" onclick="filterVideos('choir')">🎶 <?php echo t('choir'); ?></button>
            <button class="filter-btn <?php echo $categoryFilter == 'event' ? 'active' : ''; ?>" onclick="filterVideos('event')">🎉 <?php echo t('events'); ?></button>
            <button class="filter-btn <?php echo $categoryFilter == 'testimony' ? 'active' : ''; ?>" onclick="filterVideos('testimony')">🙏 <?php echo t('testimonies'); ?></button>
        </div>
        <div class="search-box">
            <form method="GET" action="" id="searchForm" style="display: flex; gap: 10px; width: 100%;">
                <input type="text" name="search" placeholder="<?php echo t('search_videos_placeholder'); ?>" value="<?php echo htmlspecialchars($searchQuery); ?>">
                <?php if($categoryFilter != 'all'): ?>
                    <input type="hidden" name="category" value="<?php echo $categoryFilter; ?>">
                <?php endif; ?>
                <button type="submit"><i class="fas fa-search"></i></button>
            </form>
        </div>
        <button onclick="refreshVideos()" class="filter-btn" style="background: rgba(255,235,59,0.2);">
            <i class="fas fa-sync-alt"></i> <?php echo t('refresh'); ?>
        </button>
    </div>
    <div id="videosContent">
        <?php if ($totalVideos > 0 && $result && $result->num_rows > 0): ?>
            <div class="video-stats">
                <i class="fas fa-film"></i> <?php echo t('showing'); ?> <?php echo $offset + 1; ?> - <?php echo min($offset + $videosPerPage, $totalVideos); ?> <?php echo t('of'); ?> <?php echo $totalVideos; ?> <?php echo t('videos'); ?>
            </div>
            <div class="video-grid" id="videoGrid">
                <?php while($video = $result->fetch_assoc()): ?>
                    <?php 
                    // Get file size if not stored
                    $fileSize = isset($video['file_size']) ? $video['file_size'] : 0;
                    if ($fileSize == 0 && file_exists($video['file_path'])) {
                        $fileSize = filesize($video['file_path']);
                        // Update file size in database
                        $conn->query("UPDATE videos SET file_size = $fileSize WHERE id = " . $video['id']);
                    }
                    $sizeGB = round($fileSize / (1024 * 1024 * 1024), 2);
                    $sizeMB = round($fileSize / (1024 * 1024), 2);
                    $sizeDisplay = $sizeGB >= 1 ? $sizeGB . ' GB' : $sizeMB . ' MB';
                    ?>
                    <div class="video-card" data-video-id="<?php echo $video['id']; ?>">
                        <div class="video-wrapper">
                            <video id="video_<?php echo $video['id']; ?>" controls preload="metadata" playsinline>
                                <source src="<?php echo htmlspecialchars($video['file_path']); ?>?t=<?php echo time(); ?>" type="video/mp4">
                                <source src="<?php echo htmlspecialchars($video['file_path']); ?>?t=<?php echo time(); ?>" type="video/webm">
                                <source src="<?php echo htmlspecialchars($video['file_path']); ?>?t=<?php echo time(); ?>" type="video/ogg">
                                <?php echo t('browser_not_support'); ?>
                            </video>
                        </div>
                        <div class="video-info">
                            <h4 class="video-title"><?php echo htmlspecialchars($video['title']); ?></h4>
                            <?php if(!empty($video['description'])): ?>
                                <p class="video-description"><?php echo htmlspecialchars(substr($video['description'], 0, 100)) . (strlen($video['description']) > 100 ? '...' : ''); ?></p>
                            <?php endif; ?>
                            <div class="video-meta">
                                <span class="category-badge">
                                    <?php 
                                    $icons = ['worship' => '🎵', 'sermon' => '📖', 'choir' => '🎶', 'event' => '🎉', 'testimony' => '🙏', 'other' => '📹'];
                                    echo $icons[$video['category']] . ' ' . ucfirst($video['category']);
                                    ?>
                                </span>
                                <span><i class="far fa-calendar-alt"></i> <?php echo date('M d, Y', strtotime($video['uploaded_at'])); ?></span>
                            </div>
                            <div class="video-meta">
                                <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($video['uploaded_by']); ?></span>
                                <span class="video-size"><i class="fas fa-database"></i> <?php echo $sizeDisplay; ?></span>
                                <button class="btn-delete" onclick="deleteVideo(<?php echo $video['id']; ?>, '<?php echo htmlspecialchars($video['file_path']); ?>')">
                                    <i class="fas fa-trash"></i> <?php echo t('delete'); ?>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            <!-- Pagination -->
            <?php if($totalPages > 1): ?>
                <div class="pagination">
                    <?php if($page > 1): ?>
                        <a href="?page=<?php echo $page-1; ?>&category=<?php echo $categoryFilter; ?>&search=<?php echo urlencode($searchQuery); ?>">
                            <i class="fas fa-chevron-left"></i> <?php echo t('prev'); ?>
                        </a>
                    <?php else: ?>
                        <span class="disabled"><i class="fas fa-chevron-left"></i> <?php echo t('prev'); ?></span>
                    <?php endif; ?>
                    <?php
                    $startPage = max(1, $page - 2);
                    $endPage = min($totalPages, $page + 2);
                    
                    if($startPage > 1) {
                        echo '<a href="?page=1&category=' . $categoryFilter . '&search=' . urlencode($searchQuery) . '">1</a>';
                        if($startPage > 2) echo '<span class="disabled">...</span>';
                    }
                    for($i = $startPage; $i <= $endPage; $i++): ?>
                        <a href="?page=<?php echo $i; ?>&category=<?php echo $categoryFilter; ?>&search=<?php echo urlencode($searchQuery); ?>" 
                           class="<?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor;
                    
                    if($endPage < $totalPages) {
                        if($endPage < $totalPages - 1) echo '<span class="disabled">...</span>';
                        echo '<a href="?page=' . $totalPages . '&category=' . $categoryFilter . '&search=' . urlencode($searchQuery) . '">' . $totalPages . '</a>';
                    }
                    ?>

                    <?php if($page < $totalPages): ?>
                        <a href="?page=<?php echo $page+1; ?>&category=<?php echo $categoryFilter; ?>&search=<?php echo urlencode($searchQuery); ?>">
                            <?php echo t('next'); ?> <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php else: ?>
                        <span class="disabled"><?php echo t('next'); ?> <i class="fas fa-chevron-right"></i></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="no-videos">
                <i class="fas fa-video-slash" style="font-size: 80px; margin-bottom: 20px; opacity: 0.5;"></i>
                <h3><?php echo t('no_videos_found'); ?></h3>
                <p><?php echo !empty($searchQuery) ? t('no_videos_match') : t('be_first_upload'); ?></p>
                <a href="upload_video.php" class="btn-upload mt-3"><i class="fas fa-upload"></i> <?php echo t('upload_first_video'); ?></a>
            </div>
        <?php endif; ?>
    </div>
</div>
<!-- Footer with Dynamic Social Links -->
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
                <span>INSTAGRAM</span>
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
                <span>FACEBOOK</span>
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
                <span>YOUTUBE</span>
            </div>
        <?php endif; ?>
    </div>
    <div class="copyright">
        &copy; <?php echo date("Y"); ?> <strong>H.Yves Productions</strong>. <?php echo t('all_rights_reserved'); ?> <br>
        <span style="color: var(--accent-yellow); opacity: 0.7; font-size: 11px;"><?php echo t('designed_for_excellence'); ?></span>
    </div>
</footer>
<!-- Notification -->
<div id="uploadNotification" class="upload-notification">
    <i class="fas fa-check-circle"></i> <?php echo t('new_video_uploaded'); ?>
</div>
<script>
    function filterVideos(category) {
        let url = 'videos.php?category=' + category;
        const searchQuery = document.querySelector('input[name="search"]').value;
        if(searchQuery) {
            url += '&search=' + encodeURIComponent(searchQuery);
        }
        window.location.href = url;
    }
    function refreshVideos() {
        showNotification('<?php echo t('refreshing_videos'); ?>', '#3498db');
        setTimeout(() => {
            window.location.reload();
        }, 500);
    }
    function deleteVideo(videoId, filePath) {
        if (confirm('<?php echo t('delete_video_confirm'); ?>')) {
            const btn = event.target.closest('.btn-delete');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <?php echo t('deleting'); ?>...';
            btn.disabled = true;
            
            fetch('delete_video.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'video_id=' + videoId + '&file_path=' + encodeURIComponent(filePath)
            })
            .then(response => response.text())
            .then(data => {
                if (data === 'success') {
                    showNotification('✅ <?php echo t('video_deleted_success'); ?>', '#2ecc71');
                    setTimeout(() => window.location.reload(), 500);
                } else {
                    alert('<?php echo t('error_deleting_video'); ?>: ' + data);
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            })
            .catch(error => {
                alert('<?php echo t('error_deleting_video'); ?>: ' + error);
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
        }
    }
    
    function showNotification(message, color) {
        const notification = document.getElementById('uploadNotification');
        notification.style.backgroundColor = color;
        notification.innerHTML = '<i class="fas fa-info-circle"></i> ' + message;
        notification.style.display = 'block';
        setTimeout(() => {
            notification.style.display = 'none';
        }, 3000);
    }
    // Check for upload success
    const urlParams = new URLSearchParams(window.location.search);
    if(urlParams.get('upload') === 'success') {
        showNotification('✅ <?php echo t('video_uploaded_success_notif'); ?>', '#2ecc71');
        const newUrl = window.location.pathname + '?' + Array.from(urlParams)
            .filter(([key]) => key !== 'upload')
            .map(([key, value]) => `${key}=${value}`)
            .join('&');
        window.history.replaceState({}, '', newUrl || window.location.pathname);
    }
    // Auto-refresh detection for new videos
    let autoRefresh = true;
    let refreshInterval;
    
    function startAutoRefresh() {
        refreshInterval = setInterval(() => {
            if(autoRefresh && !document.hidden) {
                fetch(window.location.href)
                    .then(response => response.text())
                    .then(html => {
                        const tempDiv = document.createElement('div');
                        tempDiv.innerHTML = html;
                        const newVideoCount = tempDiv.querySelector('.video-stats');
                        const currentVideoCount = document.querySelector('.video-stats');
                        if(newVideoCount && currentVideoCount) {
                            if(newVideoCount.innerHTML !== currentVideoCount.innerHTML) {
                                showNotification('📹 <?php echo t('new_videos_available'); ?>', '#3498db');
                                setTimeout(() => window.location.reload(), 1000);
                            }
                        }
                    })
                    .catch(err => console.log('Auto-refresh check failed:', err));
            }
        }, 30000);
    } 
    startAutoRefresh();
</script>
</body>
</html>