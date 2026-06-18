<?php
session_start();
include "database.php";

if (!isset($_SESSION['Role'])) {
    header("Location: login.php");
    exit;
}

$raw_role = trim($_SESSION['Role']);
if ($raw_role === 'superadmin' || $raw_role === 'super admin') {
    $current_role = 'superadmin';
} elseif ($raw_role === 'admin') {
    $current_role = 'admin';
} else {
    header("Location: login.php");
    exit;
}

$current_user_id = isset($_SESSION['User_ID']) ? $_SESSION['User_ID'] : 0;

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

$message_alert = '';

if (isset($_GET['action']) && isset($_GET['id'])) {
    $action_id = intval($_GET['id']);

    if ($_GET['action'] == 'resolve') {
        $update_sql = "UPDATE contact SET Status = 'resolved' WHERE Contact_ID = $action_id";
        if ($conn->query($update_sql)) {
            $message_alert = "<div class='alert alert-success'><i class='bi bi-check-circle-fill'></i> Message marked as resolved.</div>";
        }
    } elseif ($_GET['action'] == 'delete') {
        $delete_sql = "DELETE FROM contact WHERE Contact_ID = $action_id";
        if ($conn->query($delete_sql)) {
            $message_alert = "<div class='alert alert-success'><i class='bi bi-check-circle-fill'></i> Message deleted successfully.</div>";
        }
    }
}

$user_email = "Admin";
$sql_me = "SELECT Email FROM user WHERE User_ID = '$current_user_id'";
$result_me = $conn->query($sql_me);
if ($result_me && $row = $result_me->fetch_assoc()) {
    $user_email = $row['Email'];
}

$limit = 10;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1)
    $page = 1;
$offset = ($page - 1) * $limit;

$sql_total = "SELECT COUNT(*) AS total FROM contact";
$result_total = $conn->query($sql_total);
$total_records = $result_total->fetch_assoc()['total'];
$total_pages = ceil($total_records / $limit);

$sql_data = "SELECT * FROM contact ORDER BY submitDate DESC LIMIT $limit OFFSET $offset";
$result_data = $conn->query($sql_data);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minsoft Solution</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/admin_manage_contact.css">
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
            <li><a href="admin_manage_users.php"><i class="bi bi-people"></i><span>Manage Users</span></a></li>
            <li class="active">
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
                <h2>Customer Inbox</h2>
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
                    <a href="logout.php" class="logout"><i class="fa-solid fa-arrow-right-from-bracket"></i> Logout</a>
                </div>
            </div>
        </div>

        <?php echo $message_alert; ?>

        <div class="table-container">
            <div class="table-header-title">
                <i class="bi bi-inbox-fill" style="color: var(--accent-purple); font-size: 1.4rem;"></i>
                Recent Inquiries
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Sender Information</th>
                            <th>Subject & Message</th>
                            <th>Date Received</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result_data && $result_data->num_rows > 0) {
                            while ($row = $result_data->fetch_assoc()) {
                                echo "<tr>";

                                echo "<td class='sender-info'>";
                                echo "<strong>" . htmlspecialchars($row['Sender_Name']) . "</strong>";
                                echo "<a href='mailto:" . htmlspecialchars($row['Send_Email']) . "'><i class='bi bi-envelope'></i> " . htmlspecialchars($row['Send_Email']) . "</a>";
                                echo "</td>";

                                echo "<td class='message-content' title='" . htmlspecialchars($row['Message']) . "'>";
                                echo "<strong>" . htmlspecialchars($row['Subject']) . "</strong>";
                                echo "<p>" . htmlspecialchars($row['Message']) . "</p>";
                                echo "</td>";

                                $date = date("M j, Y, g:i a", strtotime($row['submitDate']));
                                echo "<td><small style='color: #94a3b8; font-weight: 500;'>" . $date . "</small></td>";

                                if ($row['Status'] == 'pending') {
                                    echo "<td><span class='badge badge-pending'><i class='bi bi-hourglass-split'></i> Pending</span></td>";
                                } else {
                                    echo "<td><span class='badge badge-resolved'><i class='bi bi-check2-all'></i> Resolved</span></td>";
                                }

                                echo "<td><div class='action-btns'>";

                                $reply_subject = "Re: " . rawurlencode($row['Subject']);
                                echo "<a href='mailto:" . htmlspecialchars($row['Send_Email']) . "?subject=" . $reply_subject . "' class='btn-action btn-reply'><i class='bi bi-reply-fill'></i> Reply</a>";

                                if ($row['Status'] == 'pending') {
                                    echo "<a href='admin_manage_contact.php?action=resolve&id=" . $row['Contact_ID'] . "' class='btn-action btn-resolve'><i class='bi bi-check-circle-fill'></i> Resolve</a>";
                                }

                                echo "<a href='admin_manage_contact.php?action=delete&id=" . $row['Contact_ID'] . "' class='btn-action btn-ban' onclick=\"return confirm('Delete this message permanently?');\"><i class='bi bi-trash3-fill'></i></a>";

                                echo "</div></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' style='text-align:center; padding:80px 20px; color: #94a3b8;'>
                                  <i class='bi bi-mailbox' style='font-size: 3.5rem; display:block; margin-bottom:15px; opacity:0.3;'></i>
                                  <span style='font-size: 1.1rem; font-weight: 500;'>No messages found. Your inbox is empty!</span></td></tr>";
                        }
                        ?>
                    </tbody>

                </table>

            </div>

            <div class="admin-pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>" class="page-btn"><i
                            class="fa-solid fa-chevron-left"></i>Prev</a>
                <?php else: ?>
                    <span class="page-btn disabled"><i class="fa-solid fa-chevron-left"></i>Prev</span>
                <?php endif; ?>

                <span class="page-info">Page <?php echo $page; ?> of
                    <?php echo $total_pages > 0 ? $total_pages : 1; ?></span>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>" class="page-btn">Next <i
                            class="fa-solid fa-chevron-right"></i></a>
                <?php else: ?>
                    <span class="page-btn disabled">Next <i class="fa-solid fa-chevron-right"></i></span>
                <?php endif; ?>
            </div>

        </div>

    <script src="../js/admin_manage_contact.js"></script>

</body>

</html>