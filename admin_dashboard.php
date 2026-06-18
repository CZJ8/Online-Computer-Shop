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
$total_users = 0;
$total_products = 0;
$pending_orders = 0;
$total_revenue = 0.0;

$user_email = "Admin";
$sql_me = "SELECT Email FROM user WHERE User_ID = $current_user_id";
$result_me = $conn->query($sql_me);
if ($result_me && $row = $result_me->fetch_assoc()) {
    $user_email = $row['Email'];
}

$sql_users = "SELECT COUNT(*) AS count FROM user where Role = 'client'";
$result_users = $conn->query($sql_users);
if ($result_users && $row = $result_users->fetch_assoc()) {
    $total_users = $row['count'];
}

$sql_products = "SELECT COUNT(*) As count FROM product";
$result_products = $conn->query($sql_products);
if ($result_products && $row = $result_products->fetch_assoc()) {
    $total_products = $row['count'];
}

$sql_pending = "SELECT COUNT(*) AS count FROM customer_order WHERE orderStatus = 'Pending'";
$result_pending = $conn->query($sql_pending);
if ($result_pending && $row = $result_pending->fetch_assoc()) {
    $pending_orders = $row['count'];
}

$sql_revenue = "SELECT SUM(TotalPrice) as total FROM customer_order WHERE orderStatus NOT IN ('Refunded', 'Cancelled', 'pending-refund')";
$result_revenue = $conn->query($sql_revenue);
if ($result_revenue && $row = $result_revenue->fetch_assoc()) {
    $total_revenue = $row['total'] ? $row['total'] : 0;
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

$limit = 10;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1)
    $page = 1;
$offset = ($page - 1) * $limit;

$sql_total_orders = "SELECT COUNT(*) AS total FROM bill_master";
$result_total = $conn->query($sql_total_orders);
$total_orders = $result_total->fetch_assoc()['total'];
$total_pages = ceil($total_orders / $limit);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/admin_dashboard.css">
</head>

<body>
    <div class="sidebar">
        <div class="logo-link">
            <p>Minsoft Solution</p>
        </div>
        <ul class="menu-links">
            <li class="active"><a href="admin_dashboard.php"><i class="fa-solid fa-house"></i><span>Dashboard</span></a>
            </li>
            <li><a href="admin_manage_product.php"><i class="fa-solid fa-box-open"></i><span>Manage Products</span></a>
            </li>
            <li><a href="admin_manage_category.php"><i class="fa-solid fa-tags"></i><span>Manage Category</span></a>
            </li>
            <li><a href="admin_manage_order.php"><i class="fa-solid fa-file-invoice-dollar"></i><span>Manage
                        Order</span><?php if ($badge_orders > 0): ?><span
                            class="sidebar-badge"><?php echo $badge_orders; ?></span><?php endif; ?></a></li>
            <li><a href="admin_manage_users.php"><i class="bi bi-people"></i><span>Manage Users</span></a></li>
            <li><a href="admin_manage_contact.php"><i
                        class="fa-solid fa-envelope"></i><span>Messages</span><?php if ($badge_messages > 0): ?><span
                            class="sidebar-badge"><?php echo $badge_messages; ?></span><?php endif; ?></a></li>
            <li><a href="admin_sales_report.php"><i class="bi bi-graph-up"></i><span>Sales Report</span></a></li>
            <li><a href="admin_manage_banner.php"><i class="fa-solid fa-chart-pie"></i><span>Manage Banners</span></a>
            </li>
            <li><a href="admin_notifications.php"><i
                        class="bi bi-bell"></i><span>Notifications</span><?php if ($badge_notifications > 0): ?><span
                            class="sidebar-badge"><?php echo $badge_notifications; ?></span><?php endif; ?></a></li>
            <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a></li>
        </ul>
    </div>
    <div class="main-content">
        <div class="top-header">
            <div class="title">
                <h2>System Overview</h2>
            </div>
            <div class="profile-wrapper">
                <div class="profile-admin">
                    <div class="admin-info">
                        <span
                            style="text-transform: capitalize;"><?php echo htmlspecialchars($current_role === 'superadmin' ? 'Super Admin' : 'Admin'); ?></span>
                        <p><small><?php echo htmlspecialchars($user_email); ?></small></p>
                    </div>
                    <div class="admin-icon"><i class="bi bi-person-circle"></i></div>
                </div>
                <div class="profile-dropdown">
                    <a href="view_user.php?id=<?php echo $current_user_id; ?>"><i class="bi bi-person-gear"></i> My
                        Profile</a>
                    <a href="admin_notifications.php"><i class="bi bi-bell"></i> Notifications</a>
                    <div class="dropdown-divider"></div>
                    <a href="../logout.php" class="logout"><i class="fa-solid fa-arrow-right-from-bracket"></i>
                        Logout</a>
                </div>
            </div>
        </div>
        <div class="stat-cards">
            <div class="card">
                <div class="card-info">
                    <h3>Total Users</h3>
                    <h1><?php echo $total_users; ?></h1>
                </div><i class="bi bi-people-fill"></i>
            </div>
            <div class="card">
                <div class="card-info">
                    <h3>Total Products</h3>
                    <h1><?php echo $total_products; ?></h1>
                </div><i class="fa-solid fa-desktop"></i>
            </div>
            <div class="card">
                <div class="card-info">
                    <h3>Pending Orders</h3>
                    <h1><?php echo $pending_orders; ?></h1>
                </div><i class="fa-solid fa-clock"></i>
            </div>
            <div class="card">
                <div class="card-info">
                    <h3>Total Revenue</h3>
                    <h1><?php echo "RM" . number_format($total_revenue, 2); ?></h1>
                </div><i class="fa-solid fa-wallet"></i>
            </div>
        </div>
        <div class="table-container">
            <h3><i class="fa-solid fa-list-check"></i> Recent Transactions</h3>
            <a href="admin_manage_order.php">
                <p>View Orders</p>
            </a>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql_recent_orders = "SELECT bm.Bill_ID, bm.User_Name, bm.Date_time, co.TotalPrice, co.orderStatus 
                                              FROM bill_master bm
                                              JOIN customer_order co ON bm.Bill_ID = co.Order_ID
                                              ORDER BY bm.Date_time DESC LIMIT $limit OFFSET $offset";
                        $result_orders = $conn->query($sql_recent_orders);
                        if ($result_orders && $result_orders->num_rows > 0) {
                            while ($row = $result_orders->fetch_assoc()) {
                                $status = trim($row['orderStatus']);
                                if ($status == '')
                                    $status = 'Pending';
                                $inv_str = "INV-" . str_pad($row['Bill_ID'], 6, '0', STR_PAD_LEFT);
                                echo "<tr><td>" . $row['Bill_ID'] . "</td><td>" . $row['User_Name'] . "</td><td>" . date("Y-m-d H:i", strtotime($row['Date_time'])) . "</td><td>RM" . number_format($row['TotalPrice'], 2) . "</td><td><span class='status " . strtolower($status) . "'>" . htmlspecialchars(ucfirst($status)) . "</span></td><td><a class='btn-view' href='admin_manage_order.php?search=" . $inv_str . "'>View</a></td></tr>";
                            }
                        } else {
                            echo "<tr><td colspan='6' style='text-align:center;'>No recent transactions found.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            <div class="admin-pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>" class="page-btn"><i class="fa-solid fa-chevron-left"></i>
                        Previous</a>
                <?php else: ?><button class="page-btn disabled" disabled><i class="fa-solid fa-chevron-left"></i>
                        Previous</button><?php endif; ?>
                <span class="page-info">Page <?php echo $page; ?> of
                    <?php echo $total_pages > 0 ? $total_pages : 1; ?></span>
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>" class="page-btn">Next <i
                            class="fa-solid fa-chevron-right"></i></a>
                <?php else: ?><button class="page-btn disabled" disabled>Next <i
                            class="fa-solid fa-chevron-right"></i></button><?php endif; ?>
            </div>
        </div>
    </div>
    <script src="../js/admin_dashboard.js"></script>
</body>

</html>