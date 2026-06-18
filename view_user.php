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
} elseif ($raw_role === 'admin') {
    $current_role = 'admin';
} else {
    header("Location: login.php");
    exit();
}

$current_user_id = $_SESSION['User_ID'];

$user_email = "Admin";
$sql_me = "SELECT Email FROM user WHERE User_ID = $current_user_id";
$result_me = $conn->query($sql_me);
if ($result_me && $row = $result_me->fetch_assoc()) {
    $user_email = $row['Email'];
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

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin_manage_users.php");
    exit();
}

$target_id = intval($_GET['id']);
$sql_target = "SELECT * FROM user WHERE User_ID = $target_id";
$result_target = $conn->query($sql_target);

if (!$result_target || $result_target->num_rows == 0) {
    echo "<script>alert('User not found in the system!'); window.location.href='admin_manage_users.php';</script>";
    exit();
}

$user_data = $result_target->fetch_assoc();

$target_name = htmlspecialchars($user_data['User_Name']);
$target_email = htmlspecialchars($user_data['Email']);
$target_phone = !empty($user_data['Phone']) ? htmlspecialchars($user_data['Phone']) : '<span style="color: #64748b; font-style: italic;">Not Provided</span>';
$target_address = !empty($user_data['Address']) ? htmlspecialchars($user_data['Address']) : '<span style="color: #64748b; font-style: italic;">Not Provided</span>';

$target_role_raw = strtolower(trim($user_data['Role']));
if ($target_role_raw === 'superadmin' || $target_role_raw === 'super admin') {
    $role_badge = "<span class='badge role-superadmin'><i class='fa-solid fa-crown'></i> Super Admin</span>";
} elseif ($target_role_raw === 'admin') {
    $role_badge = "<span class='badge role-admin'><i class='fa-solid fa-user-shield'></i> Admin</span>";
} else {
    $role_badge = "<span class='badge role-client'><i class='fa-solid fa-user'></i> Client</span>";
}

$target_status = isset($user_data['User_Status']) ? strtolower($user_data['User_Status']) : 'active';
if ($target_status == 'active') {
    $status_badge = "<span class='badge status-active'>Active</span>";
} else {
    $status_badge = "<span class='badge status-inactive'>Inactive / Suspended</span>";
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile - Minsoft Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/view_user.css?v=<?php echo time(); ?>">
</head>

<body>
    <div class="sidebar">
        <div class="logo-link">
            <p>Minsoft Solution</p>
        </div>
        <ul class="menu-links">
            <li><a href="admin_dashboard.php"><i class="fa-solid fa-house"></i><span>Dashboard</span></a></li>
            <li><a href="admin_manage_product.php"><i class="fa-solid fa-box-open"></i><span>Manage Products</span></a></li>
            <li><a href="admin_manage_category.php"><i class="fa-solid fa-tags"></i><span>Manage Category</span></a></li>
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
            <li><a href="admin_manage_banner.php"><i class="fa-solid fa-chart-pie"></i><span>Manage Banners</span></a></li>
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
                <h2><i class="bi bi-person-vcard" style="color: var(--primary-cyan);"></i> User Details</h2>
            </div>

            <div class="profile-wrapper">
                <div class="profile-admin">
                    <div class="admin-info">
                        <span style="text-transform: capitalize;"><?php echo htmlspecialchars($current_role === 'superadmin' ? 'Super Admin' : 'Admin'); ?></span>
                        <p><small><?php echo htmlspecialchars($user_email); ?></small></p>
                    </div>
                    <div class="admin-icon"><i class="bi bi-person-circle"></i></div>
                </div>

                <div class="profile-dropdown">
                    <a href="view_user.php?id=<?php echo $current_user_id; ?>"><i class="bi bi-person-gear"></i> My Profile</a>
                    <a href="admin_notifications.php"><i class="bi bi-bell"></i> Notifications</a>
                    <div class="dropdown-divider"></div>
                    <a href="logout.php" class="logout"><i class="fa-solid fa-arrow-right-from-bracket"></i> Logout</a>
                </div>
            </div>
        </div>

        <div class="profile-card">
            <div class="profile-header">
                <div class="profile-avatar">
                    <i class="bi bi-person-fill"></i>
                </div>
                <h3><?php echo $target_name; ?></h3>
                <?php echo $role_badge; ?>
            </div>

            <div class="profile-body">
                <div class="info-group">
                    <div class="info-label"><i class="bi bi-hash"></i> Account ID</div>
                    <div class="info-value">#USR-<?php echo str_pad($target_id, 4, '0', STR_PAD_LEFT); ?></div>
                </div>

                <div class="info-group">
                    <div class="info-label"><i class="bi bi-envelope-at"></i> Email Address</div>
                    <div class="info-value"><?php echo $target_email; ?></div>
                </div>

                <div class="info-group">
                    <div class="info-label"><i class="bi bi-telephone"></i> Phone Number</div>
                    <div class="info-value"><?php echo $target_phone; ?></div>
                </div>

                <div class="info-group">
                    <div class="info-label"><i class="bi bi-geo-alt"></i> Address</div>
                    <div class="info-value"><?php echo $target_address; ?></div>
                </div>

                <div class="info-group">
                    <div class="info-label"><i class="bi bi-shield-check"></i> Current Status</div>
                    <div class="info-value"><?php echo $status_badge; ?></div>
                </div>

                <div class="info-group">
                    <div class="info-label"><i class="bi bi-key-fill"></i> Security</div>
                    <div class="info-value"><span style="color: var(--success-green);"><i class="bi bi-check-circle"></i> Password Hashed & Secured</span></div>
                </div>
            </div>

            <div class="profile-footer">
                <a href="admin_manage_users.php" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Back to List</a>

                <?php
                if ($current_role === 'superadmin' && ($target_role_raw === 'admin' || $target_role_raw === 'superadmin')) {
                    echo "<a href='edit_admin_password.php?id=" . $target_id . "' class='btn-key'><i class='bi bi-key'></i> Reset Password</a>";
                }
                ?>
            </div>
        </div>

    </div>

    <script src="../js/view_user.js"></script>
</body>

</html>