<?php
session_start();
include "database.php";

if (!isset($_SESSION['Role'])) {
    header("Location: login.php");
    exit();
}

$raw_role = trim(strtolower($_SESSION['Role']));
if ($raw_role === 'superadmin' || $raw_role === 'super admin') {
    $current_role = 'superadmin';
} else {
    echo "<script>
            alert('SECURITY VIOLATION! 🛑 Only Super Admin can reset passwords.');
            window.location.href = 'admin_manage_users.php';
          </script>";
    exit();
}

$current_user_id = $_SESSION['User_ID'];

$user_email = "Super Admin";
$sql_me = "SELECT Email FROM user WHERE User_ID = $current_user_id";
$result_me = $conn->query($sql_me);
if ($result_me && $row = $result_me->fetch_assoc()) {
    $user_email = $row['Email'];
}

$message = "";

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin_manage_users.php?view=admin");
    exit();
}

$target_id = intval($_GET['id']);
$sql_target = "SELECT User_Name, Email, Role FROM user WHERE User_ID = $target_id";
$result_target = $conn->query($sql_target);

if (!$result_target || $result_target->num_rows == 0) {
    echo "<script>alert('Target administrator not found.'); window.location.href='admin_manage_users.php?view=admin';</script>";
    exit();
}

$target_data = $result_target->fetch_assoc();
$target_name = htmlspecialchars($target_data['User_Name']);
$target_email = htmlspecialchars($target_data['Email']);

$target_role_check = trim(strtolower($target_data['Role']));
if ($target_role_check !== 'admin' && $target_role_check !== 'super admin' && $target_role_check !== 'superadmin') {
    echo "<script>alert('You can only reset passwords for Administrators here.'); window.location.href='admin_manage_users.php?view=client';</script>";
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password !== $confirm_password) {
        $message = "<div class='alert alert-danger'><i class='bi bi-shield-x'></i> <strong>Reset Failed!</strong><br><small>Passwords do not match. Please try again.</small></div>";
    } else {

        $letter_count = preg_match_all('/[a-zA-Z]/', $new_password);
        $number_count = preg_match_all('/[0-9]/', $new_password);
        $symbol_count = preg_match_all('/[^a-zA-Z0-9]/', $new_password);

        if ($letter_count != 4 || $number_count != 4 || $symbol_count != 2 || strlen($new_password) != 10) {
            $message = "<div class='alert alert-warning'><i class='bi bi-shield-exclamation'></i> <strong>Weak Password!</strong><br><small>Policy: Exactly 4 letters, 4 numbers, and 2 symbols (Total 10 chars).</small></div>";
        } else {

            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

            $update_sql = "UPDATE user SET Password = '$hashed_password' WHERE User_ID = $target_id";

            if ($conn->query($update_sql)) {
                $message = "<div class='alert alert-success'><i class='bi bi-check-circle-fill'></i> <strong>Success!</strong> Password for $target_name has been reset securely.</div>";
                echo "<script>setTimeout(function(){ window.location.href = 'admin_manage_users.php?view=admin'; }, 2000);</script>";
            } else {
                $message = "<div class='alert alert-danger'>Error: " . $conn->error . "</div>";
            }
        }
    }
}

$badge_orders = 0;
$res_order_badge = $conn->query("SELECT COUNT(*) AS count FROM customer_order WHERE orderStatus IN ('Pending', 'pending-refund')");
if ($res_order_badge && $row = $res_order_badge->fetch_assoc())
    $badge_orders = $row['count'];

$badge_messages = 0;
$res_msg_badge = $conn->query("SELECT COUNT(*) AS count FROM contact WHERE status != 'Resolved' AND status != 'RESOLVED'");
if ($res_msg_badge && $row = $res_msg_badge->fetch_assoc())
    $badge_messages = $row['count'];

$badge_notifications = 0;
$res_notif_badge = $conn->query("SELECT COUNT(*) AS count FROM system_notifications WHERE Status = 'unread'");
if ($res_notif_badge && $row = $res_notif_badge->fetch_assoc())
    $badge_notifications += $row['count'];
$res_stock_badge = $conn->query("SELECT COUNT(*) AS count FROM product WHERE stockQuantity <= 5");
if ($res_stock_badge && $row = $res_stock_badge->fetch_assoc())
    $badge_notifications += $row['count'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Admin Password - Minsoft Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/edit_admin_password.css?v=<?php echo time(); ?>">
</head>

<body>

    <div class="sidebar">
        <div class="logo-link">
            <p>Minsoft Solution</p>
        </div>
        
        <ul class="menu-links">
            <li><a href="admin_dashboard.php"><i class="fa-solid fa-house"></i><span>Dashboard</span></a>
            </li>
            <li><a href="admin_manage_product.php"><i class="fa-solid fa-box-open"></i><span>Manage Products</span></a>
            </li>
            <li><a href="admin_manage_category.php"><i class="fa-solid fa-tags"></i><span>Manage Category</span></a>
            </li>
            <li>
                <a href="admin_manage_order.php">
                    <i class="fa-solid fa-file-invoice-dollar"></i><span>Manage Order</span>
                    <?php if ($badge_orders > 0): ?>
                        <span class="sidebar-badge"><?php echo $badge_orders; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="active"><a href="admin_manage_users.php"><i class="bi bi-people"></i><span>Manage Users</span></a></li>
            <li>
                <a href="admin_manage_contact.php">
                    <i class="fa-solid fa-envelope"></i><span>Messages</span>
                    <?php if ($badge_messages > 0): ?>
                        <span class="sidebar-badge"><?php echo $badge_messages; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li><a href="admin_sales_report.php"><i class="bi bi-graph-up"></i><span>Sales Report</span></a></li>
            <li><a href="admin_manage_banner.php"><i class="fa-solid fa-chart-pie"></i><span>Manage Banners</span></a>
            </li>
            <li>
                <a href="admin_notifications.php">
                    <i class="bi bi-bell"></i><span>Notifications</span>
                    <?php if ($badge_notifications > 0): ?>
                        <span class="sidebar-badge"><?php echo $badge_notifications; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="top-header">
            <div class="title">
                <h2><i class="bi bi-shield-lock-fill" style="color: var(--warning-yellow);"></i> Security Center</h2>
            </div>

            <div class="profile-wrapper">
                <div class="profile-admin">
                    <div class="admin-info">
                        <span
                            style="text-transform: capitalize;"><?php echo htmlspecialchars($current_role === 'superadmin' ? 'Super Admin' : 'Admin'); ?></span>
                        <p><?php echo htmlspecialchars($user_email); ?></p>
                    </div>
                    <div class="admin-icon"><i class="bi bi-person-circle"></i></div>
                </div>

                <div class="profile-dropdown">
                    <a href="view_user.php?id=<?php echo $current_user_id; ?>"><i class="bi bi-person-gear"></i> My
                        Profile</a>
                    <a href="admin_notifications.php"><i class="bi bi-bell"></i> Notifications</a>
                    <div class="dropdown-divider"></div>
                    <a href="logout.php" class="logout"><i class="fa-solid fa-arrow-right-from-bracket"></i> Logout</a>
                </div>
            </div>
        </div>

        <a href="admin_manage_users.php?view=admin" class="btn-back"><i class="bi bi-arrow-left"></i> Cancel & Return</a>

        <div class="form-container">
            <div class="form-card">
                <div class="form-header">
                    <h3><i class="bi bi-key-fill"></i> Reset Password</h3>
                    <p>Force password reset for an existing administrator.</p>
                </div>

                <div class="target-info-box">
                    <div class="target-icon"><i class="bi bi-person-badge"></i></div>
                    <div class="target-details">
                        <h4><?php echo $target_name; ?></h4>
                        <p><i class="bi bi-envelope-at"></i> <?php echo $target_email; ?> | <strong>ID:
                                #USR-<?php echo str_pad($target_id, 4, '0', STR_PAD_LEFT); ?></strong></p>
                    </div>
                </div>

                <?php echo $message; ?>

                <form action="edit_admin_password.php?id=<?php echo $target_id; ?>" method="POST">

                    <div class="input-group">
                        <label>New Security Password</label>
                        <div class="input-wrapper">
                            <i class="bi bi-lock-fill prefix-icon"></i>
                            <input type="password" name="new_password" id="pass1" placeholder="Enter strong password" required autofocus>
                            <button type="button" class="toggle-password" data-target="pass1">
                                <i class="bi bi-eye-slash"></i>
                            </button>
                        </div>
                        <span class="password-hint"><i class="bi bi-info-circle"></i> Exact requirement: 4 letters, 4 numbers, and 2 symbols.</span>
                    </div>

                    <div class="input-group">
                        <label>Confirm New Password</label>
                        <div class="input-wrapper">
                            <i class="bi bi-check2-all prefix-icon"></i>
                            <input type="password" name="confirm_password" id="pass2" placeholder="Re-enter password to verify" required>
                            <button type="button" class="toggle-password" data-target="pass2">
                                <i class="bi bi-eye-slash"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit"><i class="bi bi-arrow-clockwise"></i> Enforce Password Reset</button>
                </form>
            </div>
        </div>
    </div>

    <script src="../js/edit_admin_password.js"></script>
</body>

</html>