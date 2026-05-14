<?php
require_once 'language.php'; 
// session_start(); // REMOVED - language.php already starts the session
include "wifi1.php";

if(!isset($_SESSION['username']) || !isset($_SESSION['allowed'])) {
    header("Location: first.php");
    exit();
}

// Fetch social links
$social_settings = [];
$social_result = $conn->query("SELECT setting_key, setting_value FROM site_settings");
if ($social_result) {
    while($row = $social_result->fetch_assoc()) {
        $social_settings[$row['setting_key']] = $row['setting_value'];
    }
}

// Get search parameters
$search_input = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_query = mysqli_real_escape_string($conn, $search_input);

// Date format conversion for search (DD/MM/YYYY to YYYY-MM-DD)
if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $search_input, $matches)) {
    $search_query = $matches[3] . "-" . $matches[2] . "-" . $matches[1];
}

// Determine display mode
$show_all = isset($_GET['all']) && $_GET['all'] == 'true';

// Fetch unique submission times with their notes
if (!empty($search_input)) {
    $sub_query = "SELECT DISTINCT submission_time, notes 
                  FROM attendance 
                  WHERE DATE(submission_time) LIKE '%$search_query%' 
                  OR notes LIKE '%$search_query%' 
                  ORDER BY submission_time DESC";
} elseif ($show_all) {
    $sub_query = "SELECT DISTINCT submission_time, notes 
                  FROM attendance 
                  ORDER BY submission_time DESC";
} else {
    // Default: Show only the most recent submission
    $sub_query = "SELECT DISTINCT submission_time, notes 
                  FROM attendance 
                  ORDER BY submission_time DESC 
                  LIMIT 1";
}

$subs = mysqli_query($conn, $sub_query);
?>
<!DOCTYPE html>
<html lang="<?php echo get_html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title><?php echo t('attendance_reports'); ?> | New Creation & Agape</title>
    <?php echo language_switcher_css(); ?> 
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --main-blue: #0d47a1;
            --dark-bg: #051937;
            --accent-yellow: #ffeb3b;
            --pure-white: #ffffff;
            --card-shadow: 0 12px 40px rgba(0,0,0,0.6);
            --row-border: rgba(255, 235, 59, 0.1);
            --transition: all 0.3s ease;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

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
        }

        .nav-bar a:hover { 
            color: var(--accent-yellow); 
            transform: translateY(-2px);
            background: rgba(255,235,59,0.1);
        }

        .container {
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
            padding: clamp(15px, 4vw, 25px) !important;
        }

        .search-container {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            padding: clamp(20px, 5vw, 30px);
            border-radius: 20px;
            border: 1px solid rgba(255, 235, 59, 0.2);
            margin-bottom: 40px;
        }
        
        .form-control-search {
            background: rgba(255,255,255,0.1) !important;
            border: 1px solid var(--accent-yellow) !important;
            color: white !important;
            border-radius: 12px !important;
            padding: 12px 15px !important;
            font-size: clamp(14px, 3.5vw, 16px);
            width: 100%;
        }
        
        .form-control-search:focus {
            background: rgba(255,255,255,0.2) !important;
            box-shadow: 0 0 0 3px rgba(255,235,59,0.2);
            outline: none;
        }
        
        .btn-gold { 
            background: var(--accent-yellow); 
            color: #000; 
            font-weight: bold; 
            border: none; 
            padding: 12px;
            border-radius: 12px;
            transition: var(--transition);
            width: 100%;
        }
        
        .btn-gold:hover { 
            background: #fdd835; 
            transform: translateY(-2px);
        }
        
        .btn-outline-light {
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
            padding: 12px;
            border-radius: 12px;
            background: transparent;
            display: inline-block;
            text-align: center;
            width: 100%;
        }
        
        .btn-outline-light:hover {
            background: rgba(255,235,59,0.2);
            border-color: var(--accent-yellow);
            color: var(--accent-yellow);
        }

        .alert-success {
            background: #28a745;
            color: white;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            border: none;
        }

        .info-banner {
            background: rgba(255,235,59,0.15);
            border-left: 4px solid var(--accent-yellow);
            padding: 12px 20px;
            margin-bottom: 25px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: space-between;
        }

        .report-card { 
            background: rgba(255, 255, 255, 0.04); 
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 235, 59, 0.15); 
            border-radius: 20px; 
            margin-bottom: 40px; 
            box-shadow: var(--card-shadow);
            transition: var(--transition);
            overflow: hidden;
        }
        
        .report-card:hover {
            transform: translateY(-5px);
            border-color: var(--accent-yellow);
        }
        
        .report-header { 
            background: linear-gradient(90deg, #0d47a1, #002171); 
            color: var(--accent-yellow); 
            padding: clamp(15px, 4vw, 20px) clamp(20px, 5vw, 25px); 
            border-bottom: 2px solid var(--accent-yellow);
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        
        .report-header span {
            font-size: clamp(13px, 3.5vw, 16px);
        }
        
        .header-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .description-box {
            background: rgba(0, 0, 0, 0.3);
            padding: clamp(12px, 3vw, 15px) clamp(15px, 4vw, 20px);
            border-bottom: 1px solid var(--row-border);
            font-style: italic;
            color: #ccc;
        }

        .stats-box {
            background: rgba(0, 0, 0, 0.3);
            padding: 12px 20px;
            border-bottom: 1px solid var(--row-border);
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            font-size: 14px;
        }

        .stats-box span {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .table-responsive-wrapper {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .attendance-table { 
            width: 100%; 
            border-collapse: collapse; 
            min-width: 500px;
        }
        
        .attendance-table thead th {
            background: rgba(0,0,0,0.5);
            color: var(--accent-yellow);
            padding: clamp(10px, 3vw, 14px);
            text-transform: uppercase;
            font-size: clamp(11px, 3vw, 13px);
            font-weight: bold;
        }
        
        .attendance-table tbody td {
            padding: clamp(10px, 3vw, 14px);
            border-bottom: 1px solid var(--row-border);
            color: white;
            font-size: clamp(13px, 3.5vw, 15px);
        }
        
        .attendance-table tbody tr:hover {
            background: rgba(255,235,59,0.05);
        }

        .status-present { 
            color: #4caf50; 
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .status-absent { 
            color: #f44336; 
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: rgba(255,255,255,0.05);
            border-radius: 20px;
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

        @media (max-width: 768px) {
            .nav-bar a span { display: none; }
            .nav-bar a i { font-size: 18px; }
            .stats-box { flex-direction: column; gap: 8px; }
        }

        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: rgba(255,255,255,0.1); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: var(--accent-yellow); border-radius: 10px; }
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

    <div class="container mt-4">
        <?php if(isset($_GET['success'])): ?>
            <div class="alert-success">
                <i class="fas fa-check-circle"></i> <?php echo t('attendance_saved'); ?>
            </div>
        <?php endif; ?>

        <div class="search-container">
            <form method="GET" action="report.php" class="row g-3">
                <div class="col-12 col-md-8">
                    <input type="text" name="search" class="form-control-search" 
                           placeholder="🔍 <?php echo t('search_placeholder_report'); ?>" 
                           value="<?= htmlspecialchars($search_input) ?>">
                </div>
                <div class="col-6 col-md-2">
                    <button type="submit" class="btn-gold">
                        <i class="fas fa-search"></i> <?php echo t('btn_search'); ?>
                    </button>
                </div>
                <div class="col-6 col-md-2">
                    <a href="report.php?all=true" class="btn-outline-light">
                        <i class="fas fa-eye"></i> <?php echo t('see_all'); ?>
                    </a>
                </div>
            </form>
        </div>

        <div class="info-banner">
            <div>
                <i class="fas fa-info-circle text-warning"></i>
                <?php 
                if (!empty($search_input)) {
                    echo "<strong>" . t('search_mode') . "</strong> " . t('showing_results') . " \"" . htmlspecialchars($search_input) . "\"";
                } elseif ($show_all) {
                    echo "<strong>" . t('all_records_mode') . "</strong> " . t('showing_all_reports');
                } else {
                    echo "<strong>" . t('latest_record_mode') . "</strong> " . t('showing_latest');
                }
                ?>
            </div>
            <?php if (!$show_all && empty($search_input)): ?>
            <div>
                <a href="report.php?all=true" class="btn btn-sm btn-outline-warning">
                    <i class="fas fa-eye"></i> <?php echo t('click_see_all'); ?>
                </a>
            </div>
            <?php endif; ?>
        </div>

        <?php
        if ($subs && mysqli_num_rows($subs) > 0) {
            while ($sub = mysqli_fetch_assoc($subs)) {
                $time = $sub['submission_time'];
                $notes = $sub['notes'] ?: t('no_description');
                $formattedTime = date("l, d M Y - h:i A", strtotime($time));
                $safeId = strtotime($time);
                
                // Get ALL people with their attendance status for THIS specific submission time
                $records = mysqli_query($conn, "
                    SELECT p.id, p.first_name, p.second_name, p.location, p.phone,
                           COALESCE(a.present, 0) as present
                    FROM people p
                    LEFT JOIN attendance a ON p.id = a.person_id AND a.submission_time = '$time'
                    ORDER BY p.first_name ASC
                ");
                
                // Calculate statistics
                $total_members = 0;
                $present_count = 0;
                $member_data = [];
                while($row = mysqli_fetch_assoc($records)) {
                    $total_members++;
                    if($row['present'] == 1) $present_count++;
                    $member_data[] = $row;
                }
                $absent_count = $total_members - $present_count;
                $percentage = $total_members > 0 ? round(($present_count / $total_members) * 100) : 0;
        ?>
            <div class="report-card" id="report-<?= $safeId ?>">
                <div class="report-header">
                    <span><i class="fas fa-calendar-alt me-2"></i> <?= htmlspecialchars($formattedTime) ?></span>
                    <div class="header-buttons">
                        <button class="btn btn-sm btn-outline-warning" onclick="shareReport('report-<?= $safeId ?>', '<?= addslashes($formattedTime) ?>')">
                            <i class="fas fa-share-alt"></i> <?php echo t('share_report'); ?>
                        </button>
                        <button class="btn btn-sm btn-outline-light" onclick="printReport('report-<?= $safeId ?>')">
                            <i class="fas fa-print"></i> <?php echo t('print_report'); ?>
                        </button>
                    </div>
                </div>

                <div class="description-box">
                    <i class="fas fa-quote-left me-2 opacity-50"></i>
                    <strong><?php echo t('session_notes'); ?></strong> <?= htmlspecialchars($notes) ?>
                </div>
                
                <div class="stats-box">
                    <span><i class="fas fa-users text-warning"></i> <strong><?php echo t('total_members'); ?>:</strong> <?= $total_members ?></span>
                    <span><i class="fas fa-check-circle text-success"></i> <strong><?php echo t('present'); ?>:</strong> <?= $present_count ?></span>
                    <span><i class="fas fa-times-circle text-danger"></i> <strong><?php echo t('absent'); ?>:</strong> <?= $absent_count ?></span>
                    <span><i class="fas fa-chart-line"></i> <strong><?php echo t('attendance_rate'); ?>:</strong> <?= $percentage ?>%</span>
                </div>
                
                <div class="table-responsive-wrapper">
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th><?php echo t('first_name'); ?></th>
                                <th><?php echo t('second_name'); ?></th>
                                <th><?php echo t('location'); ?></th>
                                <th><?php echo t('phone'); ?></th>
                                <th class="text-center"><?php echo t('status'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $counter = 1;
                            foreach($member_data as $r) { ?>
                            <tr>
                                <td class="opacity-50"><?= $counter++ ?>.</td>
                                <td class="fw-bold"><?= htmlspecialchars($r['first_name']) ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($r['second_name']) ?></td>
                                <td><?= htmlspecialchars(isset($r['location']) ? $r['location'] : 'N/A') ?></td>
                                <td class="phone-text"><?= htmlspecialchars(isset($r['phone']) ? $r['phone'] : 'N/A') ?></td>
                                <td class="text-center">
                                    <?php if($r['present'] == 1): ?>
                                        <span class="status-present"><i class="fas fa-check-circle"></i> <?php echo t('present'); ?></span>
                                    <?php else: ?>
                                        <span class="status-absent"><i class="fas fa-times-circle"></i> <?php echo t('absent'); ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php 
            } 
        } else { ?>
            <div class="empty-state">
                <i class="fas fa-database fa-3x mb-3 opacity-50"></i>
                <h3><?php echo t('no_records'); ?></h3>
                <p class="opacity-50"><?php echo t('take_attendance_first'); ?></p>
                <a href="attendence.php" class="btn-gold mt-3 d-inline-block" style="width: auto; padding: 12px 30px;">
                    <i class="fas fa-user-check"></i> <?php echo t('take_attendance_now'); ?>
                </a>
            </div>
        <?php } ?>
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

    <script>
    function printReport(cardId) {
        var content = document.getElementById(cardId).cloneNode(true);
        var printWindow = window.open('', '', 'height=700,width=900');
        printWindow.document.write('<html><head><title><?php echo t('attendance_report'); ?></title>');
        printWindow.document.write('<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">');
        printWindow.document.write('<style>body{padding:20px; background:white; color:black;} .report-header{background:#eee; color:black; padding:15px;} .attendance-table{border-collapse:collapse; width:100%;} .attendance-table th, .attendance-table td{border:1px solid #ddd; padding:8px;} .status-present{color:green;} .status-absent{color:red;} .stats-box{background:#f5f5f5; padding:10px; margin:10px 0;}</style>');
        printWindow.document.write('</head><body>' + content.innerHTML + '</body></html>');
        printWindow.document.close();
        printWindow.print();
        printWindow.close();
    }

    function shareReport(containerId, dateTitle) {
        const container = document.getElementById(containerId);
        const descriptionElem = container.querySelector('.description-box');
        let description = descriptionElem ? descriptionElem.innerText.replace("<?php echo t('session_notes'); ?>", "").trim() : "<?php echo t('no_description'); ?>";
        
        let shareText = "📊 <?php echo t('attendance_report_upper'); ?>: " + dateTitle + "\n";
        shareText += "📝 <?php echo t('notes'); ?>: " + description + "\n\n";
        
        const statsElem = container.querySelector('.stats-box');
        if(statsElem) {
            shareText += statsElem.innerText + "\n\n";
        }
        
        shareText += "━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        shareText += "<?php echo t('attendance_list'); ?>:\n";
        
        const rows = container.querySelectorAll('.attendance-table tbody tr');
        rows.forEach(row => {
            const cells = row.querySelectorAll('td');
            if(cells.length >= 6) {
                const name = cells[1]?.innerText + " " + cells[2]?.innerText;
                const statusElem = cells[5]?.querySelector('.status-present, .status-absent');
                const status = statusElem?.innerText.includes("<?php echo t('present'); ?>") ? "✅ <?php echo t('present'); ?>" : "❌ <?php echo t('absent'); ?>";
                shareText += status + " | " + name + "\n";
            }
        });

        if (navigator.share) {
            navigator.share({ title: '<?php echo t('ministry_attendance_report'); ?>', text: shareText }).catch(console.error);
        } else {
            navigator.clipboard.writeText(shareText);
            alert("📋 <?php echo t('report_copied'); ?>");
        }
    }
    </script>
</body>
</html>