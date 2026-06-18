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

$message = "";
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

$user_email = "Admin";
$sql_me = "SELECT Email FROM user WHERE User_ID = $current_user_id";
$result_me = $conn->query($sql_me);
if ($result_me && $row = $result_me->fetch_assoc()) {
    $user_email = $row['Email'];
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin_manage_category.php");
    exit();
}

$edit_id = intval($_GET['id']);
$category = [];

// 🚀 已修正：同时读取分类名称和状态字段
$fetch_sql = "SELECT * FROM product_category WHERE Category_ID = $edit_id";
$fetch_result = $conn->query($fetch_sql);

if ($fetch_result && $row = $fetch_result->fetch_assoc()) {
    $category = $row;
} else {
    header("Location: admin_manage_category.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $category_name = $conn->real_escape_string(trim($_POST['category_name']));
    // 🚀 已修正：接收前端传来的分类状态
    $status = $conn->real_escape_string(trim($_POST['status']));

    if (empty($category_name)) {
        $message = "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle'></i> Category Name cannot be empty!</div>";
    } else {
        $check_sql = "SELECT * FROM product_category WHERE Category_name = '$category_name' AND Category_ID != $edit_id";
        $check_result = $conn->query($check_sql);

        if ($check_result && $check_result->num_rows > 0) {
            $message = "<div class='alert alert-warning'><i class='bi bi-exclamation-triangle'></i> Category '<strong>$category_name</strong>' already exists! Please choose another name.</div>";
            $category['Category_name'] = $category_name;
        } else {
            // 🚀 已修正：更新语句中完美同步更新分类状态字段
            $update_sql = "UPDATE product_category SET Category_name = '$category_name', status = '$status' WHERE Category_ID = $edit_id";
            if ($conn->query($update_sql)) {
                $message = "<div class='alert alert-success'><i class='bi bi-check-circle-fill'></i> <strong>Success!</strong> Category updated successfully. Redirecting...</div>";
                echo "<script>setTimeout(function(){ window.location.href = 'edit_category.php?id=$edit_id'; }, 1000);</script>";
                $category['Category_name'] = $category_name;
                $category['status'] = $status;
            } else {
                $message = "<div class='alert alert-danger'><i class='bi bi-bug-fill'></i> Database Error: " . $conn->error . "</div>";
            }
        }
    }
}

function esc($val)
{
    return htmlspecialchars($val ?? '');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Category - Minsoft Solution</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/edit_brand.css?v=<?php echo time(); ?>">
</head>

<body>
    <div class="sidebar">
        <div class="logo-link">
            <p>Minsoft Solution</p>
        </div>
        <ul class="menu-links">
            <li><a href="admin_dashboard.php"><i class="fa-solid fa-house"></i><span>Dashboard</span></a></li>
            <li><a href="admin_manage_product.php"><i class="fa-solid fa-box-open"></i><span>Manage Products</span></a></li>
            <li class="active"><a href="admin_manage_category.php"><i class="fa-solid fa-tags"></i><span>Manage Category</span></a></li>
            <li>
                <a href="admin_manage_order.php">
                    <i class="fa-solid fa-file-invoice-dollar"></i><span>Manage Order</span>
                    <?php if ($badge_orders > 0): ?>
                        <span class="sidebar-badge"><?php echo $badge_orders; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li><a href="admin_manage_users.php"><i class="bi bi-people"></i><span>Manage Users</span></a></li>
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
                <h2><i class="bi bi-pencil-square" style="color: var(--primary-cyan);"></i> Edit Category</h2>
            </div>

            <div class="profile-wrapper">
                <div class="profile-admin">
                    <div class="admin-info">
                        <span style="text-transform: capitalize;"><?= esc($current_role === 'superadmin' ? 'Super Admin' : 'Admin'); ?></span>
                        <p><small><?= esc($user_email); ?></small></p>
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

        <a href="admin_manage_category.php" class="btn-back"><i class="bi bi-arrow-left"></i> Back to Category List</a>

        <?= $message; ?>

        <div class="form-card">
            <h3><i class="bi bi-tag-fill"></i> Category Information</h3>
            <form action="edit_category.php?id=<?= $edit_id ?>" method="POST">

                <div class="form-group">
                    <label for="category_name" class="required">Category Name</label>
                    <input type="text" id="category_name" name="category_name" class="form-control"
                        value="<?= esc($category['Category_name']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="status" class="required">Category Status</label>
                    <select name="status" id="status" class="form-control" required>
                        <option value="Active" <?= ($category['status'] == 'Active') ? 'selected' : '' ?>>Active</option>
                        <option value="Disabled" <?= ($category['status'] == 'Inactive' || $category['status'] == 'Disabled') ? 'selected' : '' ?>>Disabled</option>
                    </select>
                </div>

                <button type="submit" class="btn-submit"><i class="bi bi-floppy-fill"></i> Save Category Changes</button>
            </form>
        </div>

    </div>

    <script src="../js/edit_brand.js"></script>
</body>

</html>