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
    $action_id = intval($_GET['id']);

    if ($_GET['action'] == 'disable') {
        $update_sql = "UPDATE product SET Status = 'Disabled' WHERE Product_ID = $action_id";
        if ($conn->query($update_sql)) {
            $message = "<div class='alert alert-warning'><i class='bi bi-slash-circle'></i> Product disabled successfully. It will be hidden from customers.</div>";
        }
    } elseif ($_GET['action'] == 'activate') {
        $update_sql = "UPDATE product SET Status = 'Active' WHERE Product_ID = $action_id";
        if ($conn->query($update_sql)) {
            $message = "<div class='alert alert-success'><i class='bi bi-check-circle-fill'></i> Product activated successfully.</div>";
        }
    }
}

$user_email = "Admin";
$sql_me = "SELECT Email FROM user WHERE User_ID = $current_user_id";
$result_me = $conn->query($sql_me);
if ($result_me && $row = $result_me->fetch_assoc())
    $user_email = $row['Email'];

$search = "";
$where_clause = "WHERE 1=1";
$search_url = "";

$current_status = isset($_GET['status']) ? $_GET['status'] : 'all';
if ($current_status === 'active') {
    $where_clause .= " AND (p.Status = 'Active' OR p.Status IS NULL)";
    $search_url .= "&status=active";
} elseif ($current_status === 'disabled') {
    $where_clause .= " AND p.Status = 'Disabled'";
    $search_url .= "&status=disabled";
} else {
    $search_url .= "&status=all";
}

if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search = $conn->real_escape_string(trim($_GET['search']));
    $where_clause .= " AND (p.Product_name LIKE '%$search%' OR c.Category_name LIKE '%$search%' OR b.Brand_name LIKE '%$search%')";
    $search_url .= "&search=" . urlencode($search);
}

$limit = 10;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1)
    $page = 1;
$offset = ($page - 1) * $limit;

$sql_total = "SELECT COUNT(*) AS total FROM product p 
              LEFT JOIN product_category c ON p.Category_ID = c.Category_ID 
              LEFT JOIN brand b ON p.Brand_ID = b.Brand_ID 
              $where_clause";
$result_total = $conn->query($sql_total);
$total_records = $result_total->fetch_assoc()['total'];
$total_pages = ceil($total_records / $limit);

$sql_data = "SELECT p.*, c.Category_name, b.Brand_name 
             FROM product p 
             LEFT JOIN product_category c ON p.Category_ID = c.Category_ID 
             LEFT JOIN brand b ON p.Brand_ID = b.Brand_ID 
             $where_clause 
             ORDER BY p.Product_ID DESC LIMIT $limit OFFSET $offset";
$result_data = $conn->query($sql_data);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Minsoft Admin</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/admin_manage_product.css?v=<?php echo time(); ?>">
</head>

<body>

    <div class="sidebar">
        <div class="logo-link">
            <p>Minsoft Solution</p>
        </div>

        <ul class="menu-links">
            <li><a href="admin_dashboard.php"><i class="fa-solid fa-house"></i><span>Dashboard</span></a></li>
            <li class="active"><a href="admin_manage_product.php"><i class="fa-solid fa-box-open"></i><span>Manage Products</span></a></li>
            <li><a href="admin_manage_category.php"><i class="fa-solid fa-tags"></i><span>Manage Category</span></a></li>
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
                <h2><i class="bi bi-pc-display" style="color: var(--primary-cyan);"></i> Product Inventory</h2>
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

        <?php echo $message; ?>

        <div class="table-toolbar">
            <form action="admin_manage_product.php" method="GET" class="search-form">
                <select name="status" class="status-dropdown" onchange="this.form.submit()">
                    <option value="all" <?php if ($current_status == 'all') echo 'selected'; ?>>All Status</option>
                    <option value="active" <?php if ($current_status == 'active') echo 'selected'; ?>>Active</option>
                    <option value="disabled" <?php if ($current_status == 'disabled') echo 'selected'; ?>>Disabled</option>
                </select>
                <input type="text" name="search" placeholder="Search product, category, brand..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit"><i class="fas fa-search"></i></button>
                <?php if (!empty($search) || $current_status !== 'all'): ?>
                    <a href="admin_manage_product.php" class="clear-btn" title="Clear Filters"><i class="fas fa-times"></i></a>
                <?php endif; ?>
            </form>

            <a href="add_product.php" class="btn-add-product"><i class="fa-solid fa-plus"></i> Add New Product</a>
        </div>

        <div class="table-container">
            <div class="table-header-title">
                <span><i class="fa-solid fa-boxes-stacked" style="color: var(--accent-purple);"></i> Master Product List</span>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Item Details</th>
                            <th>Classification</th>
                            <th>Unit Price</th>
                            <th>Stock & Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result_data && $result_data->num_rows > 0) {
                            while ($row = $result_data->fetch_assoc()) {
                                echo "<tr>";

                                echo "<td>";
                                echo "<div class='product-cell'>";
                                
                                $show_image = false;
                                if (!empty($row['imageUrl'])) {
                                    $img_src = $row['imageUrl'];

                                    $img_src = str_replace(['../uploads/', 'uploads/', '../'], '', $img_src);
                                    
                                    if (strpos($img_src, 'http') === 0) {
                                        $final_img_src = $img_src;
                                        $show_image = true;
                                    } else {
                                        // 直接指向同级的 uploads 文件夹
                                        $final_img_src = 'uploads/' . $img_src; 
                                        if (file_exists($final_img_src)) {
                                            $show_image = true;
                                        }
                                    }
                                }

                                if ($show_image) {
                                    echo "<img src='" . htmlspecialchars($final_img_src) . "' class='product-img' alt='img' onerror=\"this.style.display='none'; this.nextElementSibling.style.display='flex';\"><div class='product-img' style='display:none;'><i class='bi bi-image'></i></div>";
                                } else {
                                    echo "<div class='product-img'><i class='bi bi-image'></i></div>";
                                }

                                echo "<div class='product-info'>";
                                echo "<strong>" . htmlspecialchars($row['Product_name']) . "</strong>";
                                echo "<small>ID: #PRD-" . str_pad($row['Product_ID'], 4, '0', STR_PAD_LEFT) . "</small>";

                                echo "<div class='specs-badge'>";
                                if (!empty($row['socketType']))
                                    echo "<span><i class='bi bi-cpu'></i> " . htmlspecialchars($row['socketType']) . "</span>";
                                if (!empty($row['MemoryType']))
                                    echo "<span><i class='bi bi-memory'></i> " . htmlspecialchars($row['MemoryType']) . "</span>";
                                if (!empty($row['powerWattage']))
                                    echo "<span><i class='bi bi-lightning-charge'></i> " . htmlspecialchars($row['powerWattage']) . "W</span>";
                                echo "</div>";

                                echo "</div></div></td>";

                                echo "<td>";
                                $cat_name = !empty($row['Category_name']) ? htmlspecialchars($row['Category_name']) : 'Uncategorized';
                                $brand_name = !empty($row['Brand_name']) ? htmlspecialchars($row['Brand_name']) : 'No Brand';
                                echo "<span class='badge badge-cat'><i class='bi bi-folder2'></i> $cat_name</span><br>";
                                echo "<span class='badge badge-brand' style='margin-top: 5px;'><i class='bi bi-tag'></i> $brand_name</span>";
                                echo "</td>";

                                echo "<td class='price-text'>RM " . number_format($row['Price'], 2) . "</td>";

                                echo "<td><div class='status-box'>";
                                
                                $stock = intval($row['stockQuantity']);
                                if ($stock < 0) $stock = 0; 

                                if ($stock <= 5) {
                                    echo "<span class='stock-warning'><i class='bi bi-exclamation-triangle'></i> Only $stock left</span>";
                                } else {
                                    echo "<span class='stock-good'><i class='bi bi-box-seam'></i> $stock in stock</span>";
                                }

                                $prod_status = isset($row['Status']) ? $row['Status'] : 'Active';
                                if ($prod_status == 'Active') {
                                    echo "<span class='status-active'>Active</span>";
                                } else {
                                    echo "<span class='status-disabled'>Disabled</span>";
                                }
                                echo "</div></td>";

                                echo "<td><div class='action-btns'>";
                                echo "<a href='edit_product.php?id=" . $row['Product_ID'] . "' class='btn-action btn-edit'><i class='bi bi-pencil-square'></i> Edit</a>";
                                
                                if ($prod_status == 'Active') {
                                    echo "<a href='?action=disable&id=" . $row['Product_ID'] . "&search=" . urlencode($search) . "&status=" . urlencode($current_status) . "&page=$page' class='btn-action btn-ban' onclick=\"return confirm('Disable this product? It will be hidden from the store.');\"><i class='bi bi-slash-circle'></i> Disable</a>";
                                } else {
                                    echo "<a href='?action=activate&id=" . $row['Product_ID'] . "&search=" . urlencode($search) . "&status=" . urlencode($current_status) . "&page=$page' class='btn-action btn-unban' onclick=\"return confirm('Activate this product? It will be visible in the store again.');\"><i class='bi bi-check-circle'></i> Activate</a>";
                                }
                                
                                echo "</div></td>";

                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' style='text-align:center; padding:60px 20px; color: #64748b;'>
                                  <i class='bi bi-box2' style='font-size: 3rem; display:block; margin-bottom:15px; opacity:0.5;'></i>
                                  <span style='font-size: 1.1rem;'>No products found matching your search.</span></td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <div class="admin-pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?><?php echo $search_url; ?>" class="page-btn"><i class="fa-solid fa-chevron-left"></i> Previous</a>
                <?php else: ?>
                    <span class="page-btn disabled"><i class="fa-solid fa-chevron-left"></i> Previous</span>
                <?php endif; ?>

                <span class="page-info">Page <?php echo $page; ?> of <?php echo $total_pages > 0 ? $total_pages : 1; ?></span>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?><?php echo $search_url; ?>" class="page-btn">Next <i class="fa-solid fa-chevron-right"></i></a>
                <?php else: ?>
                    <span class="page-btn disabled">Next <i class="fa-solid fa-chevron-right"></i></span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="../js/admin_manage_product.js"></script>
</body>

</html>