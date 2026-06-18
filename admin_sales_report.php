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

$new_orders_count = 0;
$refund_req_count = 0;
$res_new = $conn->query("SELECT COUNT(*) AS count FROM customer_order WHERE orderStatus = 'Pending'");
if ($res_new && $row = $res_new->fetch_assoc())
    $new_orders_count = $row['count'];
$res_refunds = $conn->query("SELECT COUNT(*) AS count FROM customer_order WHERE orderStatus = 'pending-refund'");
if ($res_refunds && $row = $res_refunds->fetch_assoc())
    $refund_req_count = $row['count'];
$total_alerts = $new_orders_count + $refund_req_count;

$current_year = date("Y");
$selected_month = isset($_GET['filter_month']) && $_GET['filter_month'] !== 'all' ? (int) $_GET['filter_month'] : 'all';
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

$valid_status = "o.orderStatus NOT IN ('Refunded', 'pending-refund', 'Cancelled')";
$valid_item = "(bt.item_status IS NULL OR bt.item_status != 'Refunded')";

$month_condition = "";
if ($selected_month !== 'all') {
    $month_condition = " AND MONTH(o.orderDate) = $selected_month";
}

$search_condition = "";
if ($search_query !== '') {
    $sq = $conn->real_escape_string($search_query);
    $search_condition = " AND (o.Order_ID LIKE '%$sq%' OR bm.User_name LIKE '%$sq%' OR p.Product_name LIKE '%$sq%' OR c.Category_name LIKE '%$sq%')";
}

$display_revenue = 0;
$sql_rev = "SELECT SUM(bt.subtotal * 1.06) as total FROM bill_transaction bt JOIN customer_order o ON bt.Bill_ID = o.Order_ID WHERE YEAR(o.orderDate) = '$current_year' AND $valid_status $month_condition AND $valid_item";
$res = $conn->query($sql_rev);
if ($res && $row = $res->fetch_assoc())
    $display_revenue = $row['total'] ? $row['total'] : 0;

$display_sold_items = 0;
$sql_sold = "SELECT SUM(bt.quantity) as total FROM bill_transaction bt JOIN customer_order o ON bt.Bill_ID = o.Order_ID WHERE YEAR(o.orderDate) = '$current_year' AND $valid_status $month_condition AND $valid_item";
$res = $conn->query($sql_sold);
if ($res && $row = $res->fetch_assoc())
    $display_sold_items = $row['total'] ? $row['total'] : 0;

$year_orders = 0;
$res_orders = $conn->query("SELECT COUNT(Order_ID) as total_orders FROM customer_order o WHERE YEAR(o.orderDate) = '$current_year' AND $valid_status");
if ($res_orders && $row = $res_orders->fetch_assoc())
    $year_orders = $row['total_orders'] ? $row['total_orders'] : 0;

$real_current_month = date("m");
$month_revenue = 0;
$res = $conn->query("SELECT SUM(bt.subtotal * 1.06) as total FROM bill_transaction bt JOIN customer_order o ON bt.Bill_ID = o.Order_ID WHERE YEAR(o.orderDate) = '$current_year' AND MONTH(o.orderDate) = '$real_current_month' AND $valid_status AND $valid_item");
if ($res && $row = $res->fetch_assoc())
    $month_revenue = $row['total'] ? $row['total'] : 0;

$monthly_sales_data = array_fill(1, 12, 0);
$res_chart = $conn->query("SELECT MONTH(o.orderDate) as month, SUM(bt.subtotal * 1.06) as total FROM bill_transaction bt JOIN customer_order o ON bt.Bill_ID = o.Order_ID WHERE YEAR(o.orderDate) = '$current_year' AND $valid_status AND $valid_item GROUP BY MONTH(o.orderDate)");
if ($res_chart && $res_chart->num_rows > 0) {
    while ($row = $res_chart->fetch_assoc()) {
        $monthly_sales_data[(int) $row['month']] = (float) $row['total'];
    }
}
$chart_values_json = json_encode(array_values($monthly_sales_data));

$sql_category_sales = "SELECT c.Category_name, SUM(bt.quantity) as total_qty, SUM(bt.subtotal * 1.06) as total_earned 
                       FROM bill_transaction bt 
                       JOIN product p ON bt.Product_ID = p.Product_ID 
                       LEFT JOIN product_category c ON p.Category_ID = c.Category_ID 
                       JOIN customer_order o ON bt.Bill_ID = o.Order_ID 
                       WHERE YEAR(o.orderDate) = '$current_year' AND $valid_status $month_condition AND $valid_item 
                       GROUP BY c.Category_ID 
                       ORDER BY total_earned DESC";
$result_category_sales = $conn->query($sql_category_sales);

$sql_brand_sales = "SELECT b.Brand_name, SUM(bt.quantity) as total_qty, SUM(bt.subtotal * 1.06) as total_earned 
                    FROM bill_transaction bt 
                    JOIN product p ON bt.Product_ID = p.Product_ID 
                    LEFT JOIN brand b ON p.Brand_ID = b.Brand_ID 
                    JOIN customer_order o ON bt.Bill_ID = o.Order_ID 
                    WHERE YEAR(o.orderDate) = '$current_year' AND $valid_status $month_condition AND $valid_item 
                    GROUP BY p.Brand_ID 
                    ORDER BY total_qty DESC";
$result_brand_sales = $conn->query($sql_brand_sales);

$result_top_products = $conn->query("SELECT p.Product_name, p.imageUrl, c.Category_name, b.Brand_name, SUM(bt.quantity) as total_qty, SUM(bt.subtotal) as total_earned FROM bill_transaction bt JOIN product p ON bt.Product_ID = p.Product_ID LEFT JOIN product_category c ON p.Category_ID = c.Category_ID LEFT JOIN brand b ON p.Brand_ID = b.Brand_ID JOIN customer_order o ON bt.Bill_ID = o.Order_ID WHERE YEAR(o.orderDate) = '$current_year' AND $valid_status $month_condition AND $valid_item GROUP BY bt.Product_ID ORDER BY total_qty DESC");

$sql_transactions = "SELECT o.*, bm.User_name AS Real_Name, bm.Shipping_address AS Ship_Address, u.Email, u.Phone AS Phone_Num 
                     FROM customer_order o
                     LEFT JOIN bill_master bm ON o.Order_ID = bm.Bill_ID
                     LEFT JOIN user u ON o.User_ID = u.User_ID
                     LEFT JOIN bill_transaction bt ON o.Order_ID = bt.Bill_ID
                     LEFT JOIN product p ON bt.Product_ID = p.Product_ID
                     LEFT JOIN product_category c ON p.Category_ID = c.Category_ID
                     WHERE YEAR(o.orderDate) = '$current_year' AND $valid_status $month_condition $search_condition
                     GROUP BY o.Order_ID
                     ORDER BY o.orderDate DESC 
                     LIMIT 100";
$result_transactions = $conn->query($sql_transactions);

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
    <title>Sales Report - Minsoft Admin</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

    <link rel="stylesheet" href="../css/admin_sales_report.css?v=<?php echo time(); ?>">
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
            <li><a href="admin_manage_users.php"><i class="bi bi-people"></i><span>Manage Users</span></a></li>
            <li>
                <a href="admin_manage_contact.php">
                    <i class="fa-solid fa-envelope"></i><span>Messages</span>
                    <?php if ($badge_messages > 0): ?>
                        <span class="sidebar-badge"><?php echo $badge_messages; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="active"><a href="admin_sales_report.php"><i class="bi bi-graph-up"></i><span>Sales Report</span></a></li>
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
                <h2><i class="bi bi-graph-up-arrow" style="color: var(--primary-cyan);"></i> Sales & Net Revenue Report</h2>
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
                    <div class="dropdown-divider" style="border-top: 1px solid #334155; margin: 5px 0;"></div>
                    <a href="logout.php" class="logout"><i class="fa-solid fa-arrow-right-from-bracket" style="color: #ef4444;"></i> <span style="color: #ef4444;">Logout</span></a>
                </div>
            </div>
        </div>

        <div class="filter-box" style="margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; background: var(--bg--card); padding: 15px 25px; border-radius: var(--card-radius); border: 1px solid #334155;">
            <form method="GET" action="admin_sales_report.php" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <input type="text" name="search" class="search-input" placeholder="Search Invoice ID or Name..." value="<?php echo htmlspecialchars($search_query); ?>">
                <select name="filter_month" class="filter-select">
                    <option value="all" <?php echo $selected_month === 'all' ? 'selected' : ''; ?>> All Months (Accumulated)</option>
                    <?php
                    for ($m = 1; $m <= 12; $m++) {
                        $month_name = date("F", mktime(0, 0, 0, $m, 1));
                        $sel = $selected_month === $m ? 'selected' : '';
                        echo "<option value='{$m}' {$sel}>{$month_name}</option>";
                    }
                    ?>
                </select>
                <button type="submit" class="btn-filter"><i class="bi bi-search"></i> Search & Filter</button>
                <?php if ($search_query !== '' || $selected_month !== 'all'): ?>
                    <a href="admin_sales_report.php" class="btn-clear"><i class="bi bi-x-circle"></i> Clear</a>
                <?php endif; ?>
            </form>
            
            <div class="export-actions" style="display: flex; gap: 10px;">
                <button type="button" class="btn-export" onclick="exportToExcel()"><i class="bi bi-file-earmark-excel-fill"></i> Export Excel</button>
            </div>
        </div>

        <div class="stat-grid">
            <div class="stat-card" style="border-top: 4px solid var(--success-green);">
                <i class="bi bi-cash-stack icon-bg"></i>
                <h4><?php echo $selected_month === 'all' ? 'Yearly Net Revenue' : date("F", mktime(0, 0, 0, $selected_month, 1)) . ' Net Revenue'; ?></h4>
                <h2 style="color: var(--success-green);">RM <?php echo number_format($display_revenue, 2); ?></h2>
            </div>
            <div class="stat-card" style="border-top: 4px solid var(--accent-purple);">
                <i class="bi bi-box-seam icon-bg"></i>
                <h4><?php echo $selected_month === 'all' ? 'Hardware Sold (Year)' : date("F", mktime(0, 0, 0, $selected_month, 1)) . ' Hardware Sold'; ?></h4>
                <h2 style="color: var(--accent-purple);"><?php echo number_format($display_sold_items); ?> Units</h2>
            </div>
            <div class="stat-card" style="border-top: 4px solid var(--primary-cyan);">
                <i class="bi bi-receipt icon-bg"></i>
                <h4>Total Orders (<?php echo $current_year; ?>)</h4>
                <h2 style="color: var(--primary-cyan); font-size: 2rem;">
                    <?php echo number_format($year_orders); ?> 
                    <span style="font-size: 1rem; color: var(--text-muted);">Orders</span>
                </h2>
            </div>
            <div class="stat-card" style="border-top: 4px solid var(--warning-yellow);">
                <i class="bi bi-calendar-event icon-bg"></i>
                <h4>Benchmark: Current Month Net Total</h4>
                <h2 style="color: var(--warning-yellow); font-size: 1.5rem;">RM <?php echo number_format($month_revenue, 2); ?></h2>
            </div>
        </div>

        <div class="chart-container">
            <canvas id="salesChart" data-chart='<?php echo htmlspecialchars($chart_values_json, ENT_QUOTES, 'UTF-8'); ?>'></canvas>
        </div>

        <div id="export-tables-area" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 30px; margin-bottom: 30px;">
            <div class="table-container" style="margin-bottom: 0;">
                <h3><i class="bi bi-tags-fill" style="color: var(--accent-purple);"></i> Top Categories</h3>
                <div class="table-responsive" style="max-height: 400px;">
                    <table style="min-width: 100%;">
                        <thead>
                            <tr>
                                <th style="width: 50px;">No.</th>
                                <th>Category Name</th>
                                <th style="text-align: center; width: 120px;">Units Sold</th>
                                <th style="text-align: right;">Net Revenue (RM)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($result_category_sales && $result_category_sales->num_rows > 0) {
                                $rank = 1;
                                while ($row = $result_category_sales->fetch_assoc()) {
                                    $cat = !empty($row['Category_name']) ? htmlspecialchars($row['Category_name']) : 'Uncategorized';
                                    echo "<tr>";
                                    echo "<td style='font-weight:bold; color:white;'>{$rank}</td>";
                                    echo "<td style='font-weight:500;'>{$cat}</td>";
                                    echo "<td style='text-align: center; color: var(--primary-cyan); font-weight: bold;'>" . number_format($row['total_qty']) . "</td>";
                                    echo "<td style='text-align: right; color: var(--success-green); font-weight: bold;'>RM " . number_format($row['total_earned'], 2) . "</td>";
                                    echo "</tr>";
                                    $rank++;
                                }
                            } else {
                                echo "<tr><td colspan='4' style='text-align:center; padding:20px; color:#64748b;'>No data available.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="table-container" style="margin-bottom: 0;">
                <h3><i class="bi bi-award-fill" style="color: var(--primary-cyan);"></i> Top Brands</h3>
                <div class="table-responsive" style="max-height: 400px;">
                    <table style="min-width: 100%;">
                        <thead>
                            <tr>
                                <th style="width: 50px;">No.</th>
                                <th>Brand Name</th>
                                <th style="text-align: center; width: 120px;">Units Sold</th>
                                <th style="text-align: right;">Net Revenue (RM)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($result_brand_sales && $result_brand_sales->num_rows > 0) {
                                $rank = 1;
                                while ($row = $result_brand_sales->fetch_assoc()) {
                                    $brand = !empty($row['Brand_name']) ? htmlspecialchars($row['Brand_name']) : 'Generic / Unbranded';
                                    echo "<tr>";
                                    echo "<td style='font-weight:bold; color:white;'>{$rank}</td>";
                                    echo "<td style='font-weight:500;'>{$brand}</td>";
                                    echo "<td style='text-align: center; color: var(--primary-cyan); font-weight: bold;'>" . number_format($row['total_qty']) . "</td>";
                                    echo "<td style='text-align: right; color: var(--success-green); font-weight: bold;'>RM " . number_format($row['total_earned'], 2) . "</td>";
                                    echo "</tr>";
                                    $rank++;
                                }
                            } else {
                                echo "<tr><td colspan='4' style='text-align:center; padding:20px; color:#64748b;'>No data available.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="table-container" id="export-tables-area2">
            <h3>
                <i class="bi bi-trophy-fill" style="color: var(--warning-yellow);"></i>
                Top Selling Products ranking —
                <?php echo $selected_month === 'all' ? 'Full Year' : date("F", mktime(0, 0, 0, $selected_month, 1)); ?>
            </h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 50px;">No.</th>
                            <th style="width: 60px;" class="hide-on-export">Image</th>
                            <th>Product Name</th>
                            <th>Brand</th>
                            <th>Category</th>
                            <th style="text-align: center;">Units Sold</th>
                            <th style="text-align: right;">Net Revenue (RM)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result_top_products && $result_top_products->num_rows > 0) {
                            $rank = 1;
                            while ($row = $result_top_products->fetch_assoc()) {
                                $img_src = !empty($row['imageUrl']) ? $row['imageUrl'] : 'default.png';
                                $img_src = str_replace(['../uploads/', 'uploads/', '../'], '', $img_src);
                                if (strpos($img_src, 'http') === 0) {
                                    $final_img = $img_src;
                                } else {
                                    $final_img = 'uploads/' . $img_src;
                                }
                                $cat = !empty($row['Category_name']) ? htmlspecialchars($row['Category_name']) : 'Uncategorized';
                                $brand = !empty($row['Brand_name']) ? htmlspecialchars($row['Brand_name']) : 'Generic';

                                echo "<tr>";
                                echo "<td style='font-weight:bold; font-size:1.1rem;'>" . $rank . "</td>";
                                echo "<td class='hide-on-export'><img src='" . htmlspecialchars($final_img) . "' class='prod-img' onerror=\"this.style.display='none'\"></td>";
                                echo "<td style='color: white; font-weight: 500;'>" . htmlspecialchars($row['Product_name']) . "</td>";
                                echo "<td><span class='badge badge-brand'>{$brand}</span></td>";
                                echo "<td><span class='badge badge-cat'>{$cat}</span></td>";
                                echo "<td style='text-align: center; color: var(--primary-cyan); font-weight: bold; font-size: 1.1rem;'>" . number_format($row['total_qty']) . "</td>";
                                echo "<td style='text-align: right; color: var(--success-green); font-weight: bold;'>RM " . number_format($row['total_earned'] * 1.06, 2) . "</td>";
                                echo "</tr>";
                                $rank++;
                            }
                        } else {
                            echo "<tr><td colspan='7' style='text-align:center; padding:40px; color:#64748b;'>No sales data recorded for this period.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="table-container" id="export-tables-area3">
            <h3>
                <i class="bi bi-receipt" style="color: var(--success-green);"></i>
                Buyer Transaction Log
                <?php if ($search_query !== '')
                    echo "<span style='font-size:0.9rem; color:var(--primary-cyan); margin-left:10px;'>- Results for '$search_query'</span>"; ?>
            </h3>
            <div class="table-responsive" style="max-height: 600px;">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 120px;">Invoice ID</th>
                            <th style="width: 150px;">Date & Time</th>
                            <th style="width: 200px;">Buyer Info</th>
                            <th>Purchased Items</th>
                            <th style="text-align: right; width: 140px;">Net Paid</th>
                            <th style="text-align: center; width: 120px;" class="hide-on-export">Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result_transactions && $result_transactions->num_rows > 0) {
                            while ($row = $result_transactions->fetch_assoc()) {
                                $inv_str = "INV-" . str_pad($row['Order_ID'], 6, '0', STR_PAD_LEFT);
                                $date_str = date("M j, Y - g:i a", strtotime($row['orderDate']));

                                $customer_name = htmlspecialchars($row['Real_Name'] ?? $row['Email'] ?? 'Unknown');
                                $phone_num = htmlspecialchars($row['Phone_Num'] ?? 'No Phone');
                                $address = htmlspecialchars($row['Ship_Address'] ?? 'No Address');
                                $assembly_req = isset($row['assembly_request']) ? $row['assembly_request'] : 'No';

                                $items_json = '{}';
                                $item_count = 0;
                                $raw_subtotal = 0;
                                $purchased_items_arr = [];

                                $sql_items = "SELECT bt.*, p.Product_name, p.imageUrl FROM bill_transaction bt LEFT JOIN product p ON bt.Product_ID = p.Product_ID WHERE bt.Bill_ID = " . $row['Order_ID'];
                                $res_items = $conn->query($sql_items);

                                if ($res_items && $res_items->num_rows > 0) {
                                    $grouped = [];
                                    while ($it = $res_items->fetch_assoc()) {
                                        if (isset($it['item_status']) && $it['item_status'] === 'Refunded') {
                                            continue;
                                        }
                                        $item_count += $it['quantity'];
                                        $raw_subtotal += $it['subtotal'];
                                        $purchased_items_arr[] = "<span style='color:var(--primary-cyan); font-weight:bold;'>" . $it['quantity'] . "x</span> " . htmlspecialchars($it['Product_name'], ENT_QUOTES);

                                        $img_src = !empty($it['imageUrl']) ? $it['imageUrl'] : 'default.png';
                                        $img_src = str_replace(['../uploads/', 'uploads/', '../'], '', $img_src);
                                        if (strpos($img_src, 'http') === 0) {
                                            $final_img_src = $img_src;
                                        } else {
                                            $final_img_src = 'uploads/' . $img_src;
                                        }

                                        $ref = !empty($it['build_ref']) ? $it['build_ref'] : 'Individual Parts';
                                        $grouped[$ref][] = [
                                            'name' => htmlspecialchars($it['Product_name'] ?? 'Unknown Product', ENT_QUOTES),
                                            'qty' => $it['quantity'],
                                            'price' => number_format((float) $it['subtotal'], 2),
                                            'image' => htmlspecialchars($final_img_src)
                                        ];
                                    }
                                    $items_json = htmlspecialchars(json_encode($grouped, JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8');
                                }

                                $purchased_items_html = !empty($purchased_items_arr) ? implode('<br>', $purchased_items_arr) : '<span style="color:var(--danger-red)">All items refunded</span>';

                                $tax = round($raw_subtotal * 0.06, 2);
                                $grand_total = $raw_subtotal + $tax;

                                echo "<tr>";
                                echo "<td><span style='font-weight: bold; color: var(--primary-cyan);'>{$inv_str}</span></td>";
                                echo "<td><span style='font-size: 0.85rem; color: var(--text-muted);'>{$date_str}</span></td>";
                                echo "<td><strong style='color: white;'>{$customer_name}</strong></td>";
                                echo "<td style='font-size:0.85rem; line-height:1.6; color:#cbd5f5;'>{$purchased_items_html}</td>";
                                echo "<td style='text-align: right; color: var(--success-green); font-weight: bold; font-size: 1.05rem;'>RM " . number_format($grand_total, 2) . "</td>";

                                echo "<td class='hide-on-export' style='text-align: center;'>
                                        <button type='button' class='btn-view' onclick=\"openDetailsModal('{$inv_str}', '{$items_json}', '{$assembly_req}', '{$customer_name}', '{$phone_num}', '{$address}', {$raw_subtotal}, {$tax}, {$grand_total})\">
                                            <i class='bi bi-eye'></i> Details
                                        </button>
                                      </td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='6' style='text-align:center; padding:40px; color:#64748b;'>No transactions found for this period.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <div class="modal-overlay" id="detailsModal">
        <div class="details-modal" style="width: 1000px !important; max-width: 95vw !important;">
            <div class="details-header">
                <h3 id="detailsTitle">Order Details</h3>
                <button class="btn-close" onclick="closeModal('detailsModal')"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="details-body" id="detailsContent">
            </div>
        </div>
    </div>

    <script src="../js/admin_sales_report.js?v=<?php echo time(); ?>"></script>
</body>

</html>