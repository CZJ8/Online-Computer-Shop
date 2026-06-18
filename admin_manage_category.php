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

$current_view = (isset($_GET['view']) && $_GET['view'] === 'brand') ? 'brand' : 'category';

$new_orders_count = 0;
$refund_req_count = 0;

$sql_new_orders = "SELECT COUNT(*) AS count FROM customer_order WHERE orderStatus = 'Pending'";
$res_new = $conn->query($sql_new_orders);
if ($res_new && $row = $res_new->fetch_assoc()) {
    $new_orders_count = $row['count'];
}

$sql_refunds = "SELECT COUNT(*) AS count FROM customer_order WHERE orderStatus = 'pending-refund'";
$res_refunds = $conn->query($sql_refunds);
if ($res_refunds && $row = $res_refunds->fetch_assoc()) {
    $refund_req_count = $row['count'];
}

$total_alerts = $new_orders_count + $refund_req_count;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_category'])) {
        $category_name = $conn->real_escape_string(trim($_POST['category_name']));
        if (!empty($category_name)) {
            $check_sql = "SELECT * FROM product_category WHERE Category_name = '$category_name'";
            $check_result = $conn->query($check_sql);
            if ($check_result && $check_result->num_rows > 0) {
                $message = "<div class='alert alert-warning'><i class='bi bi-exclamation-triangle'></i> Category '<strong>$category_name</strong>' already exists!</div>";
            } else {
                $insert_sql = "INSERT INTO product_category (Category_name, status) VALUES ('$category_name', 'Active')";
                if ($conn->query($insert_sql)) {
                    $message = "<div class='alert alert-success'><i class='bi bi-check-circle-fill'></i> Category '<strong>$category_name</strong>' added successfully!</div>";
                } else {
                    $message = "<div class='alert alert-danger'>Error: " . $conn->error . "</div>";
                }
            }
        }
    } elseif (isset($_POST['add_brand'])) {
        $brand_name = $conn->real_escape_string(trim($_POST['brand_name']));
        if (!empty($brand_name)) {
            $check_sql = "SELECT * FROM brand WHERE Brand_name = '$brand_name'";
            $check_result = $conn->query($check_sql);
            if ($check_result && $check_result->num_rows > 0) {
                $message = "<div class='alert alert-warning'><i class='bi bi-exclamation-triangle'></i> Brand '<strong>$brand_name</strong>' already exists!</div>";
            } else {
                $insert_sql = "INSERT INTO brand (Brand_name, status) VALUES ('$brand_name', 'Active')";
                if ($conn->query($insert_sql)) {
                    $message = "<div class='alert alert-success'><i class='bi bi-check-circle-fill'></i> Brand '<strong>$brand_name</strong>' added successfully!</div>";
                } else {
                    $message = "<div class='alert alert-danger'>Error: " . $conn->error . "</div>";
                }
            }
        }
    }
}

if (isset($_GET['action']) && isset($_GET['id']) && isset($_GET['type'])) {
    $action = $_GET['action'];
    $target_id = intval($_GET['id']);
    $type = $_GET['type'];

    $table_name = ($type === 'brand') ? 'brand' : 'product_category';
    $pk_column = ($type === 'brand') ? 'Brand_ID' : 'Category_ID';

    if ($action == 'suspend') {
        $update_sql = "UPDATE $table_name SET status = 'Inactive' WHERE $pk_column = $target_id";
    } elseif ($action == 'activate') {
        $update_sql = "UPDATE $table_name SET status = 'Active' WHERE $pk_column = $target_id";
    }

    if (isset($update_sql) && $conn->query($update_sql)) {
        $return_status = isset($_GET['status']) ? $_GET['status'] : 'all';
        header("Location: admin_manage_category.php?view=" . $current_view . "&status=" . $return_status);
        exit();
    }
}

$user_email = "Admin";
$sql_me = "SELECT Email FROM user WHERE User_ID = $current_user_id";
$result_me = $conn->query($sql_me);
if ($result_me && $row = $result_me->fetch_assoc())
    $user_email = $row['Email'];

$where_clause = "WHERE 1=1";
$search_url = "&view=" . $current_view;

$current_status = isset($_GET['status']) ? $_GET['status'] : 'all';
if ($current_status === 'active') {
    $where_clause .= " AND status = 'Active'";
    $search_url .= "&status=active";
} elseif ($current_status === 'inactive') {
    $where_clause .= " AND status = 'Inactive'";
    $search_url .= "&status=inactive";
} else {
    $search_url .= "&status=all";
}

$search = "";
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search = $conn->real_escape_string(trim($_GET['search']));
    if ($current_view === 'brand') {
        $where_clause .= " AND Brand_name LIKE '%$search%'";
    } else {
        $where_clause .= " AND Category_name LIKE '%$search%'";
    }
    $search_url .= "&search=" . urlencode($search);
}

$limit = 10;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1)
    $page = 1;
$offset = ($page - 1) * $limit;

$active_table = ($current_view === 'brand') ? 'brand' : 'product_category';
$active_order_col = ($current_view === 'brand') ? 'Brand_ID' : 'Category_ID';

$sql_total = "SELECT COUNT(*) AS total FROM $active_table $where_clause";
$result_total = $conn->query($sql_total);
$total_records = $result_total->fetch_assoc()['total'];
$total_pages = ceil($total_records / $limit);

$sql_data = "SELECT * FROM $active_table $where_clause ORDER BY $active_order_col DESC LIMIT $limit OFFSET $offset";
$result_data = $conn->query($sql_data);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Specs - Minsoft Admin</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/admin_manage_category.css">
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
            <li class="active"><a href="admin_manage_category.php"><i class="fa-solid fa-tags"></i><span>Manage Category</span></a>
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
                <h2><i class="bi bi-cpu" style="color: var(--primary-cyan);"></i> Specifications Management</h2>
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

        <?php echo $message; ?>

        <div class="add-card">
            <?php if ($current_view === 'category'): ?>
                <h3><i class="bi bi-folder-plus" style="color: var(--primary-cyan);"></i> Add New Category</h3>
                <form action="admin_manage_category.php?view=category" method="POST" class="inline-form">
                    <input type="text" name="category_name" placeholder="Example: Graphic Cards, RAM..." required>
                    <button type="submit" name="add_category" class="btn-add"><i class="fa-solid fa-plus"></i> Save
                        Category</button>
                </form>
            <?php else: ?>
                <h3><i class="bi bi-tag-fill" style="color: var(--accent-purple);"></i> Add New Brand</h3>
                <form action="admin_manage_category.php?view=brand" method="POST" class="inline-form">
                    <input type="text" name="brand_name" placeholder="Example: Corsair, ASUS, MSI..." required>
                    <button type="submit" name="add_brand" class="btn-add"
                        style="background: linear-gradient(135deg, var(--accent-purple), #d8b4fe);"><i
                            class="fa-solid fa-plus"></i> Save Brand</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="table-toolbar">
            <form action="admin_manage_category.php" method="GET" class="search-form">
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

                <input type="text" name="search" placeholder="Search <?php echo $current_view; ?>..."
                    value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit"><i class="fas fa-search"></i></button>

                <?php if (!empty($search) || $current_status !== 'all'): ?>
                    <a href="admin_manage_category.php?view=<?php echo htmlspecialchars($current_view); ?>"
                        class="clear-btn" title="Clear Filters"><i class="fas fa-times"></i></a>
                <?php endif; ?>
            </form>
        </div>

        <div class="tab-container">
            <div class="tab-navigation">
                <a href="admin_manage_category.php?view=category&status=<?php echo $current_status; ?>"
                    class="tab-btn <?php echo $current_view === 'category' ? 'active' : ''; ?>">
                    <i class="bi bi-hdd-stack-fill"></i> Product Categories
                </a>
                <a href="admin_manage_category.php?view=brand&status=<?php echo $current_status; ?>"
                    class="tab-btn <?php echo $current_view === 'brand' ? 'active' : ''; ?>">
                    <i class="bi bi-tags-fill"></i> Hardware Brands
                </a>
            </div>
        </div>

        <div class="table-container">
            <h3>
                <i class="bi <?php echo $current_view === 'category' ? 'bi-hdd-stack' : 'bi-tags'; ?>"
                    style="color: var(--accent-purple);"></i>
                <?php echo $current_view === 'category' ? 'Category Directory' : 'Brand Directory'; ?>
            </h3>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th><?php echo $current_view === 'category' ? 'Category ID' : 'Brand ID'; ?></th>
                            <th><?php echo $current_view === 'category' ? 'Category Name' : 'Brand Name'; ?></th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result_data && $result_data->num_rows > 0) {
                            while ($row = $result_data->fetch_assoc()) {
                                echo "<tr>";

                                if ($current_view === 'category') {
                                    echo "<td><strong>#CAT-" . str_pad($row['Category_ID'], 3, '0', STR_PAD_LEFT) . "</strong></td>";
                                    echo "<td>" . htmlspecialchars($row['Category_name']) . "</td>";
                                    $item_id = $row['Category_ID'];
                                } else {
                                    echo "<td><strong>#BRD-" . str_pad($row['Brand_ID'], 3, '0', STR_PAD_LEFT) . "</strong></td>";
                                    echo "<td><span style='color: var(--primary-cyan); font-weight: bold;'>" . htmlspecialchars($row['Brand_name']) . "</span></td>";
                                    $item_id = $row['Brand_ID'];
                                }

                                $status = isset($row['status']) ? strtolower($row['status']) : 'active';
                                if ($status == 'active') {
                                    echo "<td><span class='badge status-active'>Active</span></td>";
                                } else {
                                    echo "<td><span class='badge status-inactive'>Suspended</span></td>";
                                }

                                echo "<td><div class='action-btns'>";

                                $edit_url = ($current_view === 'category') ? "edit_category.php?id=$item_id" : "edit_brand.php?id=$item_id";
                                echo "<a href='$edit_url' class='btn-action btn-edit'><i class='bi bi-pencil-square'></i> Edit</a>";

                                if ($status == 'active') {
                                    echo "<a href='admin_manage_category.php?action=suspend&type=$current_view&id=$item_id&view=$current_view&status=$current_status' class='btn-action btn-ban' onclick=\"return confirm('Disable this? Items linked to it might hide.');\"><i class='bi bi-slash-circle'></i> Disable</a>";
                                } else {
                                    echo "<a href='admin_manage_category.php?action=activate&type=$current_view&id=$item_id&view=$current_view&status=$current_status' class='btn-action btn-unban' onclick=\"return confirm('Re-activate this?');\"><i class='bi bi-check-circle'></i> Activate</a>";
                                }

                                echo "</div></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='4' style='text-align:center; padding:60px 20px; color: #64748b;'>
                                  <i class='bi bi-inboxes' style='font-size: 3rem; display:block; margin-bottom:15px; opacity:0.5;'></i>
                                  <span style='font-size: 1.1rem;'>No records found in this view.</span></td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <div class="admin-pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?><?php echo $search_url; ?>" class="page-btn"><i
                            class="fa-solid fa-chevron-left"></i> Previous</a>
                <?php else: ?>
                    <span class="page-btn disabled"><i class="fa-solid fa-chevron-left"></i> Previous</span>
                <?php endif; ?>

                <span class="page-info">Page <?php echo $page; ?> of
                    <?php echo $total_pages > 0 ? $total_pages : 1; ?></span>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?><?php echo $search_url; ?>" class="page-btn">Next <i
                            class="fa-solid fa-chevron-right"></i></a>
                <?php else: ?>
                    <span class="page-btn disabled">Next <i class="fa-solid fa-chevron-right"></i></span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="../js/admin_manage_category.js"></script>
</body>

</html>