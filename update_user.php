<?php
require_once 'language.php'; 
include "wifi1.php"; 
// session_start(); should be inside wifi1.php or at the top of this file

$error = "";
$success = "";
$showTable = false;

// 1. Check if user is already verified
if (isset($_SESSION['owner_verified']) && $_SESSION['owner_verified'] === true) {
    $showTable = true;
}

// 2. Handle Master Login (Hardcoded Credentials)
if (isset($_POST['master_login'])) {
    $u = $_POST['username'];
    $p = $_POST['password'];

    if ($u === 'YVES' && $p === '2830yves2006') {
        $_SESSION['owner_verified'] = true;
        $_SESSION['username'] = 'YVES';
        $showTable = true;
    } else {
        $error = "Access Denied: Invalid Owner Credentials";
    }
}

// 3. Handle The Single-Row Update Logic
if (isset($_POST['update_user'])) {
    $admin_id = mysqli_real_escape_string($conn, $_POST['admin_id']);
    $new_user = mysqli_real_escape_string($conn, $_POST['new_username']);
    $new_pass = mysqli_real_escape_string($conn, $_POST['new_password']);
    
    $update_query = "UPDATE admins SET username='$new_user', password='$new_pass' WHERE id='$admin_id'";
    
    if (mysqli_query($conn, $update_query)) {
        $success = "Account #$admin_id updated successfully!";
    } else {
        $error = "Update failed: " . mysqli_error($conn);
    }
}

// Fetch all admins for the table
$adminList = mysqli_query($conn, "SELECT * FROM admins ORDER BY id ASC");
?>

<!DOCTYPE html>
<html lang="<?php echo get_html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Management Portal | New Creation</title>
     <?php echo language_switcher_css(); ?> 
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --dark-blue: #051937;
            --main-blue: #0d47a1;
            --bright-yellow: #ffeb3b;
        }
        body {
            background-color: var(--dark-blue);
            color: white;
            font-family: 'Segoe UI', sans-serif;
        }
        .header-nav {
            background: var(--main-blue);
            padding: 15px;
            border-bottom: 3px solid var(--bright-yellow);
            margin-bottom: 40px;
        }
        .login-card {
            background: rgba(255,255,255,0.05);
            border: 2px solid var(--bright-yellow);
            border-radius: 20px;
            padding: 30px;
            backdrop-filter: blur(10px);
        }
        .management-table {
            background: white;
            color: #333;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        .management-table thead {
            background: #212529;
            color: var(--bright-yellow);
        }
        .form-control-sm {
            border: 1px solid #ced4da;
        }
    </style>
</head>
<body>

<div class="header-nav text-center shadow">
    <a href="attendence.php" class="btn btn-outline-light btn-sm float-start"><i class="fas fa-arrow-left"></i> Dashboard</a>
    <span class="fw-bold text-warning">SYSTEM OWNER MANAGEMENT</span>
</div>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-10">

            <?php if (!$showTable): ?>
                <div class="col-md-6 mx-auto mt-5">
                    <div class="login-card text-center">
                        <h4 class="text-warning mb-4">OWNER VERIFICATION</h4>
                        <?php if($error): ?><div class="alert alert-danger py-2 small"><?= $error ?></div><?php endif; ?>
                        <form method="POST">
                            <div class="mb-3 text-start">
                                <label class="form-label small fw-bold text-white">USERNAME</label>
                                <input type="text" name="username" class="form-control" required>
                            </div>
                            <div class="mb-4 text-start">
                                <label class="form-label small fw-bold text-white">MASTER PASSWORD</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <button type="submit" name="master_login" class="btn btn-warning w-100 fw-bold">UNLOCK ACCOUNTS</button>
                        </form>
                    </div>
                </div>

            <?php else: ?>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="text-warning mb-0">Admin Credentials List</h4>
                    <a href="logout.php" class="btn btn-danger btn-sm">Exit Session</a>
                </div>

                <?php if($success): ?><div class="alert alert-success py-2">✅ <?= $success ?></div><?php endif; ?>
                <?php if($error && isset($_POST['update_user'])): ?><div class="alert alert-danger py-2"><?= $error ?></div><?php endif; ?>

                <div class="management-table">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th width="10%" class="text-center">ID</th>
                                <th width="35%">Username</th>
                                <th width="35%">Password</th>
                                <th width="20%" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($adminList)): ?>
                            <tr>
                                <td class="text-center fw-bold text-muted">#<?= $row['id'] ?></td>
                                <form method="POST">
                                    <input type="hidden" name="admin_id" value="<?= $row['id'] ?>">
                                    <td>
                                        <input type="text" name="new_username" class="form-control form-control-sm" 
                                               value="<?= htmlspecialchars($row['username']) ?>" required>
                                    </td>
                                    <td>
                                        <input type="text" name="new_password" class="form-control form-control-sm" 
                                               value="<?= htmlspecialchars($row['password']) ?>" required>
                                    </td>
                                    <td class="text-center">
                                        <button type="submit" name="update_user" class="btn btn-primary btn-sm px-3 shadow-sm">
                                            SAVE
                                        </button>
                                    </td>
                                </form>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <p class="text-center mt-4 text-muted small">
                    <i class="fas fa-info-circle"></i> Each row acts as its own form. Update the fields and click "SAVE" for that specific user.
                </p>

            <?php endif; ?>
            
        </div>
    </div>
</div>

</body>
</html>