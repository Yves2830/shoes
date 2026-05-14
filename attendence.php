<?php
require_once 'language.php'; 

include "wifi1.php";

if(!isset($_SESSION['username']) || !isset($_SESSION['allowed'])) {
    header("Location: first.php");
    exit();
}

// Fetch social links
$social_settings = [];
$social_result = $conn->query("SELECT setting_key, setting_value FROM site_settings");
if($social_result) {
    while($row = $social_result->fetch_assoc()) {
        $social_settings[$row['setting_key']] = $row['setting_value'];
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_person'])) {
    $id = mysqli_real_escape_string($conn, $_POST['id']);
    $fname = mysqli_real_escape_string($conn, $_POST['first_name']);
    $sname = mysqli_real_escape_string($conn, $_POST['second_name']);
    $loc = mysqli_real_escape_string($conn, $_POST['location']);
    $ph = mysqli_real_escape_string($conn, $_POST['phone']);
    $updates = [];
    if (!empty($fname)) $updates[] = "first_name = '$fname'";
    if (!empty($sname)) $updates[] = "second_name = '$sname'";
    if (!empty($loc)) $updates[] = "location = '$loc'";
    if (!empty($ph)) $updates[] = "phone = '$ph'";
    if (!empty($updates)) {
        $sql = "UPDATE people SET " . implode(', ', $updates) . " WHERE id = '$id'";
        mysqli_query($conn, $sql);
        header("Location: attendence.php?status=updated");
        exit();
    }
}

$res = mysqli_query($conn, "SELECT * FROM people ORDER BY first_name ASC");

// Get total members count
$total_members_query = "SELECT COUNT(*) as total FROM people";
$total_result = mysqli_query($conn, $total_members_query);
$total_members = mysqli_fetch_assoc($total_result)['total'];

// Get translated strings for JavaScript
$warning_delete_member = t('warning_delete_member');
$confirm_delete_msg = t('confirm_delete');
$total_members_text = t('total_members');
$present_today_text = t('present_today');
?>
<!DOCTYPE html>
<html lang="<?php echo get_html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title><?php echo t('dashboard_title'); ?> | New Creation & Agape</title>
    <?php echo language_switcher_css(); ?> 
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --main-blue: #0d47a1; --dark-bg: #051937; --accent-yellow: #ffeb3b; --pure-white: #ffffff; --glass-card: rgba(255,255,255,0.08); --card-shadow: 0 10px 30px rgba(0,0,0,0.5); --transition: all 0.3s ease; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: linear-gradient(135deg, var(--dark-bg) 0%, #0a2a4a 100%); color: var(--pure-white); font-family: 'Segoe UI', sans-serif; min-height: 100vh; overflow-x: hidden; }
        .brand-header { background: linear-gradient(135deg, #002171 0%, #051937 100%); padding: clamp(15px, 5vw, 25px) 0; text-align: center; border-bottom: 1px solid rgba(255,235,59,0.1); }
        .brand-header h1 { font-size: clamp(20px, 6vw, 32px); font-weight: 800; color: var(--accent-yellow); letter-spacing: clamp(1px, 2vw, 3px); }
        .nav-bar { display: flex; justify-content: center; flex-wrap: wrap; gap: clamp(8px, 3vw, 20px); background: rgba(13,71,161,0.95); padding: clamp(10px, 3vw, 15px); position: sticky; top: 0; z-index: 1000; backdrop-filter: blur(15px); border-bottom: 3px solid var(--accent-yellow); }
        .nav-bar a { text-decoration: none; color: white; font-weight: 600; font-size: clamp(11px, 3vw, 14px); padding: clamp(6px, 2vw, 8px) clamp(8px, 3vw, 12px); display: inline-flex; align-items: center; gap: 6px; transition: var(--transition); border-radius: 8px; }
        .nav-bar a:hover { color: var(--accent-yellow); transform: translateY(-2px); background: rgba(255,235,59,0.1); }
        .container-fluid { width: 100%; max-width: 1400px; margin: 0 auto; padding: clamp(15px, 4vw, 25px) !important; }
        .card { background: var(--glass-card); backdrop-filter: blur(10px); border: 1px solid rgba(255,235,59,0.2); border-radius: 16px; margin-bottom: 20px; transition: var(--transition); overflow: hidden; }
        .card:hover { transform: translateY(-3px); box-shadow: var(--card-shadow); }
        .card-header { background: var(--main-blue) !important; color: var(--accent-yellow) !important; border-bottom: 2px solid var(--accent-yellow) !important; font-weight: bold; text-transform: uppercase; padding: clamp(12px, 3vw, 15px) clamp(15px, 4vw, 20px); font-size: clamp(14px, 3.5vw, 16px); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .card-body { padding: clamp(15px, 4vw, 20px); }
        .table-container-wrapper { max-height: 65vh; overflow-y: auto; overflow-x: auto; margin-bottom: 20px; border-radius: 12px; background: rgba(0,0,0,0.2); }
        .table-container-wrapper::-webkit-scrollbar { width: 8px; height: 8px; }
        .table-container-wrapper::-webkit-scrollbar-track { background: rgba(255,255,255,0.1); border-radius: 10px; }
        .table-container-wrapper::-webkit-scrollbar-thumb { background: var(--accent-yellow); border-radius: 10px; }
        .action-buttons-below-table { display: flex; flex-wrap: wrap; justify-content: center; gap: 15px; margin-top: 20px; margin-bottom: 15px; padding: 15px 10px; background: rgba(0,0,0,0.3); border-radius: 12px; border: 1px solid rgba(255,235,59,0.15); }
        .action-btn { display: inline-flex; align-items: center; justify-content: center; gap: 10px; padding: clamp(10px, 3vw, 14px) clamp(18px, 4vw, 28px); border-radius: 50px; font-weight: bold; text-decoration: none; transition: var(--transition); font-size: clamp(13px, 3.5vw, 15px); min-width: 160px; }
        .btn-delete-snapshots { background: #dc3545; color: white; }
        .btn-delete-snapshots:hover { background: #c82333; transform: translateY(-3px); }
        .btn-manage-users { background: #17a2b8; color: white; }
        .btn-manage-users:hover { background: #138496; transform: translateY(-3px); }
        .btn-update-media { background: #28a745; color: white; }
        .btn-update-media:hover { background: #218838; transform: translateY(-3px); }
        
        select.form-select, .form-select {
            background-color: #0f2b4d !important;
            border: 2px solid #ffeb3b !important;
            color: white !important;
            border-radius: 10px !important;
            padding: 12px 15px !important;
            font-size: 14px !important;
            cursor: pointer;
            width: 100%;
        }
        
        select.form-select option, .form-select option {
            background-color: #1a3a5c !important;
            color: #ffffff !important;
            padding: 12px 15px !important;
            font-size: 14px !important;
            border-bottom: 1px solid rgba(255,235,59,0.3) !important;
        }
        
        select.form-select option:hover, .form-select option:hover {
            background-color: #ffeb3b !important;
            color: #000000 !important;
            cursor: pointer;
        }
        
        select.form-select option:checked, .form-select option:checked {
            background-color: #ffeb3b !important;
            color: #000000 !important;
        }
        
        select.form-select:focus, .form-select:focus {
            background-color: #0f2b4d !important;
            border-color: #ffeb3b !important;
            box-shadow: 0 0 0 3px rgba(255,235,59,0.4) !important;
            outline: none;
        }
        
        select.form-select, .form-select {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23ffeb3b' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e") !important;
            background-repeat: no-repeat !important;
            background-position: right 1rem center !important;
            background-size: 16px 12px !important;
        }
        
        select.form-select {
            -webkit-appearance: menulist-button;
            -moz-appearance: menulist-button;
            appearance: menulist-button;
        }
        
        .form-control { 
            background: #0a2a4a !important; 
            border: 1px solid rgba(255,235,59,0.3) !important; 
            color: white !important; 
            border-radius: 10px !important; 
            padding: 12px 15px !important; 
            font-size: 14px !important; 
        }
        
        .form-control:focus {
            background: #0a2a4a !important;
            border-color: #ffeb3b !important;
            box-shadow: 0 0 0 3px rgba(255,235,59,0.2);
        }
        
        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.6) !important;
        }
        
        .btn-gold { background: var(--accent-yellow); color: black; font-weight: bold; border: none; padding: clamp(10px, 3vw, 12px); border-radius: 10px; font-size: clamp(13px, 3.5vw, 16px); transition: var(--transition); cursor: pointer; width: 100%; }
        .btn-gold:hover { background: #fdd835; transform: translateY(-2px); }
        .btn-primary { background: var(--main-blue); border: none; padding: clamp(10px, 3vw, 12px); border-radius: 10px; font-weight: bold; width: 100%; }
        .btn-primary:hover { background: #0b3d8a; transform: translateY(-2px); }
        .btn-warning { background: var(--accent-yellow); color: #000; border: none; padding: clamp(10px, 3vw, 12px); border-radius: 10px; font-weight: bold; width: 100%; }
        .btn-warning:hover { background: #fdd835; transform: translateY(-2px); }
        .btn-danger { background: #dc3545; color: white; border: none; padding: clamp(6px, 2vw, 8px) clamp(10px, 3vw, 12px); border-radius: 8px; font-size: clamp(11px, 2.5vw, 13px); transition: var(--transition); text-decoration: none; display: inline-block; }
        .btn-danger:hover { background: #c82333; transform: translateY(-2px); color: white; }
        .table-custom { color: white; width: 100%; min-width: 500px; margin-bottom: 0; }
        .table-custom thead { background: rgba(0,0,0,0.4); color: var(--accent-yellow); position: sticky; top: 0; z-index: 10; }
        .table-custom thead th { padding: clamp(10px, 3vw, 12px); font-size: clamp(12px, 3vw, 14px); white-space: nowrap; }
        .table-custom tbody td { padding: clamp(8px, 2.5vw, 10px); font-size: clamp(12px, 3vw, 14px); vertical-align: middle; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .phone-text { color: #80d8ff; font-family: monospace; }
        input[type="checkbox"] { width: clamp(18px, 5vw, 20px); height: clamp(18px, 5vw, 20px); accent-color: var(--accent-yellow); cursor: pointer; }
        .footer-last { background: #000; padding: clamp(30px, 8vw, 50px) clamp(15px, 4vw, 20px); text-align: center; border-top: 5px solid var(--accent-yellow); margin-top: clamp(40px, 8vw, 60px); }
        .footer-last h2 { color: var(--accent-yellow); font-size: clamp(18px, 5vw, 24px); margin-bottom: clamp(20px, 5vw, 30px); }
        .social-media-container { display: flex; justify-content: center; flex-wrap: wrap; gap: clamp(20px, 6vw, 40px); margin: 20px 0; }
        .media-icon-card { text-decoration: none; display: flex; flex-direction: column; align-items: center; transition: var(--transition); }
        .media-icon-card:hover { transform: translateY(-8px); }
        .media-icon-card img { width: clamp(40px, 10vw, 55px); height: clamp(40px, 10vw, 55px); background: white; padding: 8px; border-radius: 15px; margin-bottom: 8px; object-fit: contain; }
        .media-icon-card img:hover { transform: scale(1.1); }
        .media-icon-card span { color: var(--accent-yellow); font-size: clamp(10px, 2.5vw, 12px); font-weight: bold; }
        .row { display: flex; flex-wrap: wrap; margin: 0 -12px; }
        .col-12 { flex: 0 0 100%; max-width: 100%; padding: 0 12px; }
        .stats-card { background: linear-gradient(135deg, #002171, #0d47a1); border-radius: 12px; padding: 15px; margin-bottom: 20px; border-left: 5px solid var(--accent-yellow); }
        .stats-number { font-size: 32px; font-weight: bold; color: var(--accent-yellow); }
        @media (min-width: 768px) { .col-lg-8 { flex: 0 0 66.666%; max-width: 66.666%; } .col-lg-4 { flex: 0 0 33.333%; max-width: 33.333%; } }
        @media (max-width: 767px) { .nav-bar a span { display: none; } .nav-bar a i { font-size: 18px; } .action-buttons-below-table { flex-direction: column; align-items: center; gap: 12px; } .action-btn { width: 90%; min-width: unset; } }
        @media (max-width: 768px) { button, .btn-gold, .btn-primary, .btn-warning, .action-btn, .nav-bar a { min-height: 44px; } input, select, textarea { font-size: 16px !important; } }
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: rgba(255,255,255,0.1); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: var(--accent-yellow); border-radius: 10px; }
        ::selection { background: var(--accent-yellow); color: #000; }
        @keyframes slideIn { from { transform: translateY(-20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .alert { animation: slideIn 0.5s ease; }
    </style>
</head>
<body>
<header class="brand-header"><h1>NEW CREATION & AGAPE</h1></header>
<nav class="nav-bar">
    <a href="Bhome.php"><i class="fas fa-home"></i> <span><?php echo t('nav_home'); ?></span></a>
    <a href="Babout.php"><i class="fas fa-info-circle"></i> <span><?php echo t('nav_about'); ?></span></a>
    <a href="Bfirst.php"><i class="fas fa-user-check"></i> <span><?php echo t('nav_checking'); ?></span></a>
    <a href="report.php"><i class="fas fa-file-invoice"></i> <span><?php echo t('nav_reports'); ?></span></a>
    <a href="logout.php" style="color: #ff5252;"><i class="fas fa-sign-out-alt"></i> <span><?php echo t('nav_logout'); ?></span></a>
    <?php echo language_switcher(); ?>
</nav>
<div class="container-fluid mt-4 px-4">
    <!-- Status Messages -->
    <?php if(isset($_GET['status'])): ?>
        <?php if($_GET['status'] == 'updated'): ?>
            <div class="alert alert-success bg-success text-white border-0 alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i> <?php echo t('member_updated'); ?>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif($_GET['status'] == 'deleted'): ?>
            <div class="alert alert-danger bg-danger text-white border-0 alert-dismissible fade show" role="alert">
                <i class="fas fa-trash-alt me-2"></i> <?php echo t('member_deleted'); ?>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif($_GET['status'] == 'error'): ?>
            <div class="alert alert-warning bg-warning text-dark border-0 alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i> <?php echo t('error'); ?>: <?php echo htmlspecialchars(isset($_GET['message']) ? $_GET['message'] : t('unknown_error')); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif($_GET['status'] == 'notfound'): ?>
            <div class="alert alert-info bg-info text-white border-0 alert-dismissible fade show" role="alert">
                <i class="fas fa-search me-2"></i> <?php echo t('member_not_found'); ?>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
    <?php endif; ?>
    
    <!-- Statistics Card -->
    <div class="stats-card">
        <div class="row">
            <div class="col-6">
                <i class="fas fa-users"></i> <strong><?php echo t('total_members'); ?>:</strong>
                <div class="stats-number"><?php echo $total_members; ?></div>
            </div>
            <div class="col-6">
                <i class="fas fa-check-circle"></i> <strong><?php echo t('present_today'); ?>:</strong>
                <div class="stats-number" id="presentCount">0</div>
            </div>
        </div>
    </div>
    
    <div class="row g-4">
        <div class="col-12 col-lg-8">
            <div class="card shadow-lg">
                <div class="card-header"><span><i class="fas fa-clipboard-list me-2"></i> <?php echo t('take_attendance'); ?></span><button class="btn btn-sm btn-outline-warning" onclick="shareTable('attendance-box')"><i class="fas fa-share-alt"></i> <?php echo t('share_list'); ?></button></div>
                <div class="card-body" id="attendance-box">
                    <form method="POST" action="save.php">
                        <div class="mb-4"><label class="form-label text-warning small fw-bold"><i class="fas fa-pen-fancy me-1"></i> <?php echo t('session_observations'); ?></label><textarea name="text" class="form-control" placeholder="<?php echo t('describe_session'); ?>" rows="3"></textarea></div>
                        <div class="table-container-wrapper">
                            <div class="table-responsive">
                                <table class="table table-custom table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th><?php echo t('first_name'); ?></th>
                                            <th><?php echo t('second_name'); ?></th>
                                            <th class="text-center"><?php echo t('present'); ?></th>
                                            <th><?php echo t('location'); ?></th>
                                            <th><?php echo t('phone'); ?></th>
                                            <th><?php echo t('action'); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($r = mysqli_fetch_assoc($res)) { ?>
                                        <tr>
                                            <td>#<?= $r['id'] ?></td>
                                            <td class="fw-bold"><?= htmlspecialchars(isset($r['first_name']) ? $r['first_name'] : '') ?></td>
                                            <td class="fw-bold"><?= htmlspecialchars(isset($r['second_name']) ? $r['second_name'] : '') ?></td>
                                            <td class="text-center"><input type="checkbox" name="present[]" value="<?= $r['id'] ?>" class="attendance-checkbox"></td>
                                            <td class="small opacity-75"><?= htmlspecialchars(isset($r['location']) ? $r['location'] : '') ?></td>
                                            <td class="phone-text"><?= htmlspecialchars(isset($r['phone']) ? $r['phone'] : '') ?></td>
                                            <td>
                                                <button type="button" class="btn-danger" style="padding: 6px 12px; border: none; cursor: pointer;" onclick="confirmDelete(<?php echo $r['id']; ?>, '<?php echo htmlspecialchars(addslashes($r['first_name'] . ' ' . $r['second_name'])); ?>')">
                                                    <i class="fas fa-trash-alt"></i> <?php echo t('btn_delete'); ?>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="action-buttons-below-table">
                            <a href="delete.php" class="action-btn btn-delete-snapshots"><i class="fas fa-trash-alt"></i> <?php echo t('delete_snapshots'); ?></a>
                            <a href="update_user.php" class="action-btn btn-manage-users"><i class="fas fa-users-cog"></i> <?php echo t('manage_users'); ?></a>
                            <a href="ab.php" class="action-btn btn-update-media"><i class="fas fa-image"></i> <?php echo t('update_media'); ?></a>
                        </div>
                        <button class="btn btn-gold w-100 py-2 mt-3"><i class="fas fa-save"></i> <?php echo t('submit_attendance'); ?></button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <!-- Register Member Card -->
            <div class="card shadow">
                <div class="card-header"><i class="fas fa-plus-circle me-2"></i> <?php echo t('register_member'); ?></div>
                <div class="card-body">
                    <form method="POST" action="add_person.php">
                        <input name="first_name" class="form-control mb-2" placeholder="<?php echo t('first_name_placeholder'); ?>" required>
                        <input name="second_name" class="form-control mb-2" placeholder="<?php echo t('second_name_placeholder'); ?>" required>
                        <input name="location" class="form-control mb-2" placeholder="<?php echo t('location_placeholder'); ?>">
                        <input name="phone" class="form-control mb-2" placeholder="<?php echo t('phone_placeholder'); ?>">
                        <button class="btn btn-primary w-100"><i class="fas fa-user-plus"></i> <?php echo t('add_person'); ?></button>
                    </form>
                </div>
            </div>
            
            <!-- Update Member Card -->
            <div class="card shadow">
                <div class="card-header"><i class="fas fa-edit me-2"></i> <?php echo t('update_member'); ?></div>
                <div class="card-body">
                    <form method="POST" action="attendence.php">
                        <select name="id" class="form-select mb-2" required style="background-color:#1a3a5c !important; color:white !important;">
                            <option value="" disabled selected>👇 -- <?php echo t('select_member_to_update'); ?> -- 👇</option>
                            <?php 
                            $res2 = mysqli_query($conn, "SELECT id, first_name, second_name FROM people ORDER BY first_name ASC"); 
                            if(mysqli_num_rows($res2) > 0) {
                                while($r2 = mysqli_fetch_assoc($res2)) { 
                                    echo "<option value='{$r2['id']}' style='background-color:#1a3a5c !important; color:#ffffff !important; padding:10px;'>📌 ID {$r2['id']} - {$r2['first_name']} {$r2['second_name']}</option>"; 
                                } 
                            } else {
                                echo "<option value='' disabled style='background-color:#1a3a5c !important; color:#ff6b6b !important;'>❌ " . t('no_members_found') . "</option>";
                            }
                            ?>
                        </select>
                        <input name="first_name" class="form-control mb-2" placeholder="✏️ <?php echo t('new_first_name'); ?>">
                        <input name="second_name" class="form-control mb-2" placeholder="✏️ <?php echo t('new_second_name'); ?>">
                        <input name="location" class="form-control mb-2" placeholder="📍 <?php echo t('new_location'); ?>">
                        <input name="phone" class="form-control mb-2" placeholder="📞 <?php echo t('new_phone'); ?>">
                        <input type="hidden" name="update_person" value="1">
                        <button class="btn btn-warning w-100 fw-bold"><i class="fas fa-sync-alt"></i> <?php echo t('update_details'); ?></button>
                    </form>
                    <?php 
                    $check_members = mysqli_query($conn, "SELECT COUNT(*) as count FROM people");
                    $member_count = mysqli_fetch_assoc($check_members)['count'];
                    if($member_count > 0) {
                        echo '<div class="alert alert-success mt-3 small text-center" style="background-color:#1a3a5c; border-color:#ffeb3b;">';
                        echo '<i class="fas fa-check-circle"></i> ' . $member_count . ' ' . t('members_available');
                        echo '</div>';
                    } else {
                        echo '<div class="alert alert-warning mt-3 small text-center">⚠️ ' . t('no_members_in_db') . '</div>';
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    var warningMsg = "⚠️ <?php echo addslashes($warning_delete_member); ?>\n\n<?php echo addslashes($confirm_delete_msg); ?>";
    var totalMembersText = "<?php echo addslashes($total_members_text); ?>";
    var presentTodayText = "<?php echo addslashes($present_today_text); ?>";
    
    function updatePresentCount() {
        const checkboxes = document.querySelectorAll('.attendance-checkbox');
        let checkedCount = 0;
        checkboxes.forEach(cb => {
            if(cb.checked) checkedCount++;
        });
        const presentSpan = document.getElementById('presentCount');
        if(presentSpan) presentSpan.textContent = checkedCount;
    }
    
    function confirmDelete(id, name) {
        if(confirm(warningMsg)) {
            window.location.href = 'delete_person.php?deleteid=' + id;
        }
    }
    
    document.addEventListener('DOMContentLoaded', function() {
        const checkboxes = document.querySelectorAll('.attendance-checkbox');
        checkboxes.forEach(cb => {
            cb.addEventListener('change', updatePresentCount);
        });
        updatePresentCount();
        
        const selectElement = document.querySelector('select[name="id"]');
        if(selectElement) {
            console.log('==================================================');
            console.log('DROPDOWN DEBUG INFO:');
            console.log('Total options: ' + selectElement.options.length);
            for(let i = 0; i < selectElement.options.length; i++) {
                console.log('Option ' + i + ': ' + selectElement.options[i].text);
            }
            if(selectElement.options.length > 1) {
                console.log('✅ Members are loaded in dropdown!');
            } else {
                console.log('❌ No members in dropdown!');
            }
            console.log('==================================================');
        }
    });
    
    function shareTable(cardId) {
        var card = document.getElementById(cardId);
        var text = "📋 MINISTRY ATTENDANCE\n\n";
        var rows = card.querySelectorAll('tbody tr');
        rows.forEach(row => { 
            var name = row.cells[1].innerText + " " + row.cells[2].innerText; 
            var phone = row.cells[5].innerText; 
            var isChecked = row.querySelector('input[type="checkbox"]').checked; 
            text += (isChecked ? "✅ " : "❌ ") + name + " (" + phone + ")\n"; 
        });
        text += "\n📊 " + totalMembersText + ": <?php echo $total_members; ?>\n";
        text += "✅ " + presentTodayText + ": " + document.getElementById('presentCount').innerText;
        if (navigator.share) { 
            navigator.share({ title: 'Attendance', text: text }).catch(console.error); 
        } else { 
            alert("Sharing not supported. Manual Copy:\n\n" + text); 
        }
    }
    
    setTimeout(function() {
        let alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            let bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<footer class="footer-last">
    <h2><i class="fas fa-link"></i> <?php echo t('official_media_links'); ?></h2>
    <div class="social-media-container">
        <a href="" class="media-icon-card" target="_blank"><img src="https://upload.wikimedia.org/wikipedia/commons/thumb/a/a5/Instagram_icon.png/600px-Instagram_icon.png" alt="Instagram"><span>INSTAGRAM</span></a>
        <a href="" class="media-icon-card" target="_blank"><img src="https://upload.wikimedia.org/wikipedia/commons/0/05/Facebook_Logo_2023.png" alt="Facebook"><span>FACEBOOK</span></a>
        <a href="" class="media-icon-card" target="_blank"><img src="https://upload.wikimedia.org/wikipedia/commons/e/ef/Youtube_logo.png" alt="YouTube"><span>YOUTUBE CHANNEL</span></a>
    </div>
    <div>&copy; <?php echo date("Y"); ?> <strong>H.Yves Productions</strong>. <?php echo t('all_rights_reserved'); ?><br><span style="color: var(--accent-yellow); opacity: 0.7; font-size: 11px;"><?php echo t('designed_for_excellence'); ?></span></div>
</footer>
</body>
</html>