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

$message = "";

if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $target_id = intval($_GET['id']);

    $check_target = $conn->query("SELECT Role FROM user WHERE User_ID = $target_id");
    if ($check_target && $target_row = $check_target->fetch_assoc()) {

        $target_raw_role = trim(strtolower($target_row['Role']));
        $target_role = ($target_raw_role === 'super admin' || $target_raw_role === 'superadmin') ? 'superadmin' : $target_raw_role;

        if ($target_role === 'superadmin') {
            echo "<script>alert('Super Admin cannot be modified!'); window.location.href='admin_manage_users.php';</script>";
            exit();
        }

        if ($current_role === 'admin' && $target_role === 'admin') {
            echo "<script>alert('Security Alert: You do not have permission to modify other Admins!'); window.location.href='admin_manage_users.php';</script>";
            exit();
        }

        if ($action == 'suspend') {
            $update_sql = "UPDATE user SET User_Status = 'Inactive' WHERE User_ID = $target_id";
        } elseif ($action == 'activate') {
            $update_sql = "UPDATE user SET User_Status = 'Active' WHERE User_ID = $target_id";
        }

        if (isset($update_sql) && $conn->query($update_sql)) {
            $return_view = isset($_GET['view']) ? $_GET['view'] : 'client';
            $return_status = isset($_GET['status']) ? $_GET['status'] : 'all';
            echo "<script>window.location.href='admin_manage_users.php?view=$return_view&status=$return_status';</script>";
            exit();
        }
    }
}

$where_clause = "WHERE 1=1";

$current_view = (isset($_GET['view']) && $_GET['view'] === 'admin' && $current_role === 'superadmin') ? 'admin' : 'client';
if ($current_view === 'admin') {
    $where_clause .= " AND Role IN ('admin', 'super admin', 'superadmin') AND User_ID != $current_user_id";
} else {
    $where_clause .= " AND Role = 'client'";
}

$current_status = isset($_GET['status']) ? $_GET['status'] : 'all';
if ($current_status === 'active') {
    $where_clause .= " AND (User_Status = 'Active' OR User_Status IS NULL)";
} elseif ($current_status === 'inactive') {
    $where_clause .= " AND User_Status = 'Inactive'";
}

$search = "";
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search = $conn->real_escape_string(trim($_GET['search']));
    $where_clause .= " AND (User_Name LIKE '%$search%' OR Email LIKE '%$search%')";
}

$user_email = "Admin";
$sql_me = "SELECT Email FROM user WHERE User_ID = $current_user_id";
$result_me = $conn->query($sql_me);
if ($result_me && $row = $result_me->fetch_assoc()) {
    $user_email = $row['Email'];
}

$sql_users = "SELECT * FROM user $where_clause ORDER BY User_ID DESC";
$result_users = $conn->query($sql_users);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Customers - Minsoft Admin</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/admin_manage_users.css">
</head>

<body>
    <div class="sidebar">
        <div class="logo-link">
            <p>Minsoft Solution</p>
        </div>

        <ul class="menu-links">
            <li><a href="admin_dashboard.php"><i class="fa-solid fa-house"></i><span>Dashboard</span></a></li>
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
            <li class="active"><a href="admin_manage_users.php"><i class="bi bi-people"></i><span>Manage
                        Users</span></a></li>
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
                <h2>User Management</h2>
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

        <div class="table-toolbar">
            <form action="admin_manage_users.php" method="GET" class="search-form">
                <input type="hidden" name="view" value="<?php echo htmlspecialchars($current_view); ?>">

                <select name="status" class="status-dropdown" onchange="this.form.submit()">
                    <option value="all" <?php if ($current_status == 'all')
                        echo 'selected'; ?>>All Status</option>
                    <option value="active" <?php if ($current_status == 'active')
                        echo 'selected'; ?>>Active</option>
                    <option value="inactive" <?php if ($current_status == 'inactive')
                        echo 'selected'; ?>>Suspended
                    </option>
                </select>

                <input type="text" name="search" placeholder="Search by name or email..."
                    value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit"><i class="fas fa-search"></i></button>

                <?php if (!empty($search) || $current_status !== 'all'): ?>
                    <a href="admin_manage_users.php?view=<?php echo htmlspecialchars($current_view); ?>" class="clear-btn"
                        title="Clear Filters"><i class="fas fa-times"></i></a>
                <?php endif; ?>
            </form>

            <?php if ($current_role === 'superadmin'): ?>
                <a href="add_admin.php" class="btn-add-admin"><i class="fa-solid fa-user-plus"></i> Add Admin</a>
            <?php endif; ?>
        </div>

        <div class="tab-container">
            <div class="tab-navigation">
                <a href="admin_manage_users.php?view=client&status=<?php echo $current_status; ?>"
                    class="tab-btn <?php echo $current_view === 'client' ? 'active' : ''; ?>">
                    <i class="bi bi-people-fill"></i> Customers
                </a>

                <?php if ($current_role === 'superadmin'): ?>
                    <a href="admin_manage_users.php?view=admin&status=<?php echo $current_status; ?>"
                        class="tab-btn <?php echo $current_view === 'admin' ? 'active' : ''; ?>">
                        <i class="bi bi-shield-lock-fill"></i> Administrators
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="table-container">
            <h3>
                <i class="bi <?php echo $current_view === 'client' ? 'bi-bag-check-fill' : 'bi-shield-check'; ?>"
                    style="color: var(--primary-cyan);"></i>
                <?php echo $current_view === 'client' ? 'Customer Directory' : 'Staff Directory'; ?>
            </h3>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Detail</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result_users && $result_users->num_rows > 0) {
                            while ($row = $result_users->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td><strong>#USR-" . str_pad($row['User_ID'], 4, '0', STR_PAD_LEFT) . "</strong></td>";
                                echo "<td>" . htmlspecialchars($row['User_Name']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['Email']) . "</td>";

                                $role = strtolower(trim($row['Role']));
                                if ($role == 'superadmin' || $role == 'super admin') {
                                    echo "<td><span class='badge role-superadmin'><i class='fa-solid fa-crown'></i> Super Admin</span></td>";
                                } elseif ($role == 'admin') {
                                    echo "<td><span class='badge role-admin'><i class='fa-solid fa-user-shield'></i> Admin</span></td>";
                                } else {
                                    echo "<td><span class='badge role-client'><i class='fa-solid fa-user'></i> Client</span></td>";
                                }

                                $status = isset($row['User_Status']) ? strtolower($row['User_Status']) : 'active';
                                if ($status == 'active') {
                                    echo "<td><span class='badge status-active'>Active</span></td>";
                                } else {
                                    echo "<td><span class='badge status-inactive'>Suspended</span></td>";
                                }

                                echo "<td>";
                                echo "<a href='view_user.php?id=" . $row['User_ID'] . "' class='btn-action btn-view'><i class='bi bi-eye'></i> View</a>";
                                echo "</td>";

                                echo "<td><div class='action-btns'>";

                                if ($current_role === 'superadmin' && ($role === 'admin' || $role === 'superadmin' || $role === 'super admin')) {
                                    echo "<a href='edit_admin_password.php?id=" . $row['User_ID'] . "' class='btn-action btn-key'><i class='bi bi-key'></i> Reset</a>";
                                }

                                if ($status == 'active') {
                                    echo "<a href='admin_manage_users.php?action=suspend&id=" . $row['User_ID'] . "&view=" . $current_view . "&status=" . $current_status . "' class='btn-action btn-ban' onclick=\"return confirm('Are you sure you want to suspend this account?');\"><i class='bi bi-slash-circle'></i> Block</a>";
                                } else {
                                    echo "<a href='admin_manage_users.php?action=activate&id=" . $row['User_ID'] . "&view=" . $current_view . "&status=" . $current_status . "' class='btn-action btn-unban' onclick=\"return confirm('Re-activate this account?');\"><i class='bi bi-check-circle'></i> Unblock</a>";
                                }

                                echo "</div></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='7' style='text-align:center; padding:60px 20px; color: #64748b;'>
                                  <i class='bi bi-inboxes' style='font-size: 3rem; display:block; margin-bottom:15px; opacity:0.5;'></i>
                                  <span style='font-size: 1.1rem;'>No records found for the selected filter.</span></td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script src="../js/admin_manage_users.js"></script>
</body>

</html>