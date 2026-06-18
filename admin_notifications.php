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
    exit;
}

$current_user_id = $_SESSION['User_ID'];
$user_email = "Admin";
$sql_me = "SELECT Email FROM user WHERE User_ID = $current_user_id";
$result_me = $conn->query($sql_me);
if ($result_me && $row = $result_me->fetch_assoc()) {
    $user_email = $row['Email'];
}

$low_stock_alerts = [];
$stock_sql = "SELECT Product_ID, Product_name, stockQuantity FROM product WHERE stockQuantity <= 5 ORDER BY stockQuantity ASC";
$stock_res = $conn->query($stock_sql);
if ($stock_res && $stock_res->num_rows > 0) {
    while ($row = $stock_res->fetch_assoc()) {
        $low_stock_alerts[] = $row;
    }
}

$db_notifications = [];
$notif_sql = "SELECT * FROM system_notifications WHERE Type != 'message' ORDER BY Status DESC, Created_at DESC LIMIT 20";
$notif_res = $conn->query($notif_sql);
if ($notif_res && $notif_res->num_rows > 0) {
    while ($row = $notif_res->fetch_assoc()) {
        $db_notifications[] = $row;
    }
}

$unread_messages = [];
$msg_sql = "SELECT * FROM contact WHERE TRIM(LOWER(status)) != 'resolved' ORDER BY 1 DESC LIMIT 10";
$msg_res = $conn->query($msg_sql);
if ($msg_res && $msg_res->num_rows > 0) {
    while ($row = $msg_res->fetch_assoc()) {
        $unread_messages[] = $row;
    }
}

function esc($val)
{
    return htmlspecialchars($val ?? '');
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
    <title>Minsoft Solution</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/admin_notifications.css">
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
            <li><a href="admin_manage_users.php"><i class="bi bi-people"></i><span>Manage Customers</span></a></li>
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
            <li class="active">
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
                <h2><i class="bi bi-bell-fill" style="color: var(--warning-yellow);"></i> System Notifications</h2>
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

        <div class="notif-header">
            <h3>Recent Alerts & Updates</h3>
        </div>
        
        <div class="notif-container" id="notification-list">

            <?php foreach ($low_stock_alerts as $alert):
                $is_empty = ($alert['stockQuantity'] == 0);
                $icon_class = $is_empty ? 'icon-danger' : 'icon-warning';
                $icon_bi = $is_empty ? 'bi-x-octagon-fill' : 'bi-exclamation-triangle-fill';
                ?>
                <div class="notif-card unread stock-alert">
                    <div class="icon-box <?= $icon_class ?>"><i class="bi <?= $icon_bi ?>"></i></div>
                    <div class="notif-content">
                        <h4 class="notif-title"><?= $is_empty ? 'Out of Stock Alert!' : 'Low Stock Warning' ?></h4>
                        <p class="notif-desc">
                            The product <strong><?= esc($alert['Product_name']) ?></strong> is running critically low.
                            Current stock is <strong><?= esc($alert['stockQuantity']) ?> unit(s)</strong>.
                        </p>
                        <div class="notif-meta">
                            <span><i class="bi bi-exclamation-circle"></i> Requires Action</span>
                            <a href="admin_manage_product.php?search=<?= urlencode($alert['Product_name']) ?>" class="notif-action">Update Stock</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php foreach ($unread_messages as $msg): 
                $sender = esc($msg['Name'] ?? $msg['name'] ?? $msg['User_name'] ?? 'Customer');
                $subject = esc($msg['Subject'] ?? $msg['subject'] ?? 'No Subject');
                $date_val = $msg['created_at'] ?? $msg['Created_at'] ?? $msg['Date'] ?? $msg['Date_time'] ?? null;
                $date_str = $date_val ? date("M d, Y H:i", strtotime($date_val)) : 'Recently';
            ?>
                <div class="notif-card unread message-alert">
                    <div class="icon-box icon-info"><i class="bi bi-envelope-fill"></i></div>
                    <div class="notif-content">
                        <h4 class="notif-title">New Inquiry from <?= $sender ?></h4>
                        <p class="notif-desc">
                            Subject: <?= $subject ?>
                        </p>
                        <div class="notif-meta">
                            <span><i class="bi bi-clock"></i> <?= $date_str ?></span>
                            <a href="admin_manage_contact.php" class="notif-action">View and Process</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php foreach ($db_notifications as $n):
                $unread_class = ($n['Status'] == 'unread') ? 'unread db-notif' : 'db-notif';
                $icon_class = 'icon-info';
                $icon_bi = 'bi-bell-fill';

                $final_link = $n['Link'];

                if ($n['Type'] == 'order') {
                    $icon_class = 'icon-success';
                    $icon_bi = 'bi-cart-check-fill';
                    if (empty($final_link))
                        $final_link = 'admin_manage_order.php';
                }
                ?>
                <div class="notif-card <?= $unread_class ?>">
                    <div class="icon-box <?= $icon_class ?>"><i class="bi <?= $icon_bi ?>"></i></div>
                    <div class="notif-content">
                        <h4 class="notif-title"><?= esc($n['Title']) ?></h4>
                        <p class="notif-desc"><?= esc($n['Description']) ?></p>
                        <div class="notif-meta">
                            <span><i class="bi bi-clock"></i> <?= date("M d, Y H:i", strtotime($n['Created_at'])) ?></span>
                            <a href="<?= esc($final_link) ?>" class="notif-action">View and Process</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($low_stock_alerts) && empty($unread_messages) && empty($db_notifications)): ?>
                <div id="empty-state" style="text-align: center; padding: 50px; background: var(--bg--card); border-radius: var(--card-radius); border: 1px dashed #334155;">
                    <i class="bi bi-bell-slash" style="font-size: 3rem; color: #475569; margin-bottom: 15px; display: block;"></i>
                    <h3 style="color: white; margin-bottom: 10px;">All Caught Up!</h3>
                    <p style="color: var(--text-muted);">You have no new notifications at this time.</p>
                </div>
            <?php endif; ?>

        </div> 
    </div> 
    
    <script src="../js/admin_notifications.js"></script>
</body>
</html>