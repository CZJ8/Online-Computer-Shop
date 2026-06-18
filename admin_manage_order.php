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
$notif_sql = "SELECT * FROM system_notifications ORDER BY Status DESC, Created_at DESC LIMIT 20";
$notif_res = $conn->query($notif_sql);
if ($notif_res && $notif_res->num_rows > 0) {
    while ($row = $notif_res->fetch_assoc()) {
        $db_notifications[] = $row;
    }
}

$unread_messages = [];
$msg_sql = "SELECT * FROM contact WHERE status != 'Resolved' AND status != 'RESOLVED' ORDER BY 1 DESC LIMIT 10";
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

$message_alert = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $order_id = intval($_POST['order_id']);

    if ($_POST['action'] == 'update_status') {
        $new_status = $conn->real_escape_string($_POST['order_status']);
        $update_sql = "UPDATE customer_order SET orderStatus = '$new_status' WHERE Order_ID = $order_id";
        if ($conn->query($update_sql)) {
            $message_alert = "<div class='alert alert-success'><i class='bi bi-check-circle-fill'></i> Order #INV-" . str_pad($order_id, 6, '0', STR_PAD_LEFT) . " status updated to <strong>" . strtoupper($new_status) . "</strong>.</div>";
        } else {
            $message_alert = "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle'></i> Error: " . $conn->error . "</div>";
        }
    } elseif ($_POST['action'] == 'approve_refund') {

        $req_items = $conn->query("SELECT Product_ID, quantity, transaction_ID FROM bill_transaction WHERE Bill_ID = $order_id AND refund_review IS NOT NULL AND refund_review != '' AND (item_status IS NULL OR item_status != 'Refunded')");

        if ($req_items && $req_items->num_rows > 0) {
            while ($item = $req_items->fetch_assoc()) {
                $pid = $item['Product_ID'];
                $qty = $item['quantity'];
                $tid = $item['transaction_ID'];

                $conn->query("UPDATE bill_transaction SET item_status = 'Refunded' WHERE transaction_ID = $tid");
                $conn->query("UPDATE product SET stockQuantity = stockQuantity + $qty WHERE Product_ID = $pid");
            }
        }

        $new_sum_res = $conn->query("SELECT SUM(subtotal) as new_sum FROM bill_transaction WHERE Bill_ID = $order_id AND (item_status IS NULL OR item_status != 'Refunded')");
        $new_sum = $new_sum_res->fetch_assoc()['new_sum'] ?? 0;
        $new_total = $new_sum * 1.06;
        $conn->query("UPDATE customer_order SET TotalPrice = $new_total WHERE Order_ID = $order_id");

        $check_all = "SELECT COUNT(*) as active_count FROM bill_transaction WHERE Bill_ID = $order_id AND (item_status IS NULL OR item_status != 'Refunded')";
        $active_count = $conn->query($check_all)->fetch_assoc()['active_count'] ?? 0;

        if ($active_count == 0) {
            $conn->query("UPDATE customer_order SET orderStatus = 'Refunded' WHERE Order_ID = $order_id");
        } else {
            $conn->query("UPDATE customer_order SET orderStatus = 'Delivered' WHERE Order_ID = $order_id");
        }
        $message_alert = "<div class='alert alert-success'><i class='bi bi-check-circle-fill'></i> Requested items refunded successfully! Total price updated.</div>";
    } elseif ($_POST['action'] == 'reject_refund') {
        $conn->query("UPDATE bill_transaction SET refund_review = NULL, refund_image = NULL WHERE Bill_ID = $order_id AND item_status != 'Refunded'");
        $reject_sql = "UPDATE customer_order SET orderStatus = 'Delivered' WHERE Order_ID = $order_id";
        if ($conn->query($reject_sql)) {
            $message_alert = "<div class='alert alert-warning'><i class='bi bi-x-circle'></i> Refund Request Rejected. Status reverted to Delivered.</div>";
        }
    } elseif ($_POST['action'] == 'refund_single_item') {
        $product_id = intval($_POST['product_id']);
        $refund_qty = isset($_POST['refund_qty']) ? intval($_POST['refund_qty']) : 1;

        $item_sql = "SELECT * FROM bill_transaction WHERE Bill_ID = $order_id AND Product_ID = $product_id AND (item_status IS NULL OR item_status != 'Refunded') LIMIT 1";
        $item_res = $conn->query($item_sql);

        if ($item_res && $row_tx = $item_res->fetch_assoc()) {
            $tx_id = $row_tx['transaction_ID'];
            $max_qty = intval($row_tx['quantity']);
            $unit_price = floatval($row_tx['unitPrice']);

            if ($refund_qty >= $max_qty) {
                $conn->query("UPDATE bill_transaction SET item_status = 'Refunded' WHERE transaction_ID = $tx_id");
                $conn->query("UPDATE product SET stockQuantity = stockQuantity + $max_qty WHERE Product_ID = $product_id");
            } else {
                $keep_qty = $max_qty - $refund_qty;
                $keep_subtotal = $keep_qty * $unit_price;
                $refund_subtotal = $refund_qty * $unit_price;

                $conn->query("UPDATE bill_transaction SET quantity = $keep_qty, subtotal = $keep_subtotal WHERE transaction_ID = $tx_id");

                $build_ref = $conn->real_escape_string($row_tx['build_ref'] ?? '');
                $ref_rev = $conn->real_escape_string($row_tx['refund_review'] ?? '');
                $ref_img = $conn->real_escape_string($row_tx['refund_image'] ?? '');

                $ins = "INSERT INTO bill_transaction (Bill_ID, Product_ID, quantity, unitPrice, subtotal, item_status, refund_review, refund_image, build_ref) 
                        VALUES ($order_id, $product_id, $refund_qty, $unit_price, $refund_subtotal, 'Refunded', '$ref_rev', '$ref_img', '$build_ref')";
                $conn->query($ins);

                $conn->query("UPDATE product SET stockQuantity = stockQuantity + $refund_qty WHERE Product_ID = $product_id");
            }

            $new_sum_res = $conn->query("SELECT SUM(subtotal) as new_sum FROM bill_transaction WHERE Bill_ID = $order_id AND (item_status IS NULL OR item_status != 'Refunded')");
            $new_sum = $new_sum_res->fetch_assoc()['new_sum'] ?? 0;
            $new_total = $new_sum * 1.06;
            $conn->query("UPDATE customer_order SET TotalPrice = $new_total WHERE Order_ID = $order_id");

            $active_count = $conn->query("SELECT COUNT(*) as active_count FROM bill_transaction WHERE Bill_ID = $order_id AND (item_status IS NULL OR item_status != 'Refunded')")->fetch_assoc()['active_count'] ?? 0;
            if ($active_count == 0) {
                $conn->query("UPDATE customer_order SET orderStatus = 'Refunded' WHERE Order_ID = $order_id");
            } else {
                $conn->query("UPDATE customer_order SET orderStatus = 'Pending' WHERE Order_ID = $order_id AND orderStatus = 'pending-refund'");
            }
            $message_alert = "<div class='alert alert-success'><i class='bi bi-check-circle-fill'></i> Partial refund applied! Total price updated.</div>";
        }
    }
}

$limit = 10;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1)
    $page = 1;
$offset = ($page - 1) * $limit;

$search_query = "";
$status_filter = "";
$where_clauses = ["1=1"];

if (isset($_GET['search']) && trim($_GET['search']) !== '') {
    $search_query = trim($_GET['search']);
    $db_search = $conn->real_escape_string($search_query);
    $where_clauses[] = "(
        o.Order_ID LIKE '%$db_search%' 
        OR CONCAT('INV-', LPAD(o.Order_ID, 6, '0')) LIKE '%$db_search%' 
        OR u.Email LIKE '%$db_search%' 
        OR bm.User_name LIKE '%$db_search%'
    )";
}

if (isset($_GET['status']) && trim($_GET['status']) !== '') {
    $status_filter = $conn->real_escape_string(trim($_GET['status']));
    $where_clauses[] = "o.orderStatus = '$status_filter'";
}

$where_sql = implode(" AND ", $where_clauses);

$count_sql = "SELECT COUNT(*) as total FROM customer_order o LEFT JOIN bill_master bm ON o.Order_ID = bm.Bill_ID LEFT JOIN user u ON o.User_ID = u.User_ID WHERE $where_sql";
$total_orders = $conn->query($count_sql)->fetch_assoc()['total'];
$total_pages = ceil($total_orders / $limit);

$sql_orders = "SELECT o.*, u.Email, u.Phone AS Phone_Num, bm.User_name AS Real_Name, bm.Shipping_address AS Ship_Address 
               FROM customer_order o 
               LEFT JOIN bill_master bm ON o.Order_ID = bm.Bill_ID
               LEFT JOIN user u ON o.User_ID = u.User_ID 
               WHERE $where_sql
               ORDER BY CASE WHEN o.orderStatus = 'pending-refund' THEN 1 ELSE 2 END, o.orderDate DESC 
               LIMIT $limit OFFSET $offset";
$result_orders = $conn->query($sql_orders);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders & Refunds - Minsoft Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/admin_manage_order.css?v=<?php echo time(); ?>">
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
            <li class="active">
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
                <h2><i class="bi bi-receipt-cutoff" style="color: var(--primary-cyan);"></i> Manage Orders & Refunds
                </h2>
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

        <?= $message_alert; ?>

        <div class="filters-row">
            <form action="admin_manage_order.php" method="GET" class="search-form">
                <input type="text" name="search" class="search-input" placeholder="Search Invoice ID or Name..."
                    value="<?= htmlspecialchars($search_query) ?>">
                <select name="status" class="filter-select">
                    <option value="">All Statuses</option>
                    <option value="Pending" <?= $status_filter == 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="Processing" <?= $status_filter == 'Processing' ? 'selected' : '' ?>>Processing</option>
                    <option value="Shipping" <?= $status_filter == 'Shipping' ? 'selected' : '' ?>>Shipping</option>
                    <option value="Shipped" <?= $status_filter == 'Shipped' ? 'selected' : '' ?>>Shipped</option>
                    <option value="pending-refund" <?= $status_filter == 'pending-refund' ? 'selected' : '' ?>>Pending
                        Refund</option>
                    <option value="Refunded" <?= $status_filter == 'Refunded' ? 'selected' : '' ?>>Refunded</option>
                </select>
                <button type="submit" class="btn-filter"><i class="bi bi-search"></i> Filter</button>
                <?php if ($search_query !== '' || $status_filter !== ''): ?>
                    <a href="admin_manage_order.php" class="btn-clear">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-container">
            <div class="table-header-title">
                <span><i class="bi bi-box-seam" style="color: var(--accent-purple);"></i> Active Transactions</span>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th style="white-space: nowrap; width: 130px;">Invoice ID</th>
                            <th style="padding-left: 40px;">Customer</th>
                            <th>Date</th>
                            <th>Total Amount (RM)</th>
                            <th>Current Status</th>
                            <th>Actions / Update</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result_orders && $result_orders->num_rows > 0) {
                            while ($row = $result_orders->fetch_assoc()) {
                                $invoice_str = "INV-" . str_pad($row['Order_ID'], 6, '0', STR_PAD_LEFT);
                                $date_str = date("M j, Y, g:i a", strtotime($row['orderDate']));

                                $status = trim(strtolower($row['orderStatus']));
                                if ($status == '')
                                    $status = 'pending';

                                $amount = number_format((float) $row['TotalPrice'], 2);

                                $customer_name = htmlspecialchars($row['Real_Name'] ?? $row['Email'] ?? 'Unknown');
                                $phone_num = htmlspecialchars($row['Phone_Num'] ?? 'No Phone');
                                $address = htmlspecialchars($row['Ship_Address'] ?? 'No Address');

                                $assembly_req = 'No';
                                $items_json = '{}';
                                $refund_reason = '';
                                $refund_image = '';

                                $sql_items = "SELECT bt.*, p.Product_name, p.imageUrl 
                                              FROM bill_transaction bt 
                                              LEFT JOIN product p ON bt.Product_ID = p.Product_ID 
                                              WHERE bt.Bill_ID = " . $row['Order_ID'];

                                $res_items = $conn->query($sql_items);
                                if ($res_items && $res_items->num_rows > 0) {
                                    $grouped = [];
                                    while ($it = $res_items->fetch_assoc()) {
                                        if (empty($refund_reason) && !empty($it['refund_review'])) {
                                            $refund_reason = $it['refund_review'];
                                            $refund_image = $it['refund_image'] ?? '';
                                        }

                                        $has_req = (!empty($it['refund_review']) && $it['item_status'] !== 'Refunded') ? true : false;

                                        $img_src = !empty($it['imageUrl']) ? $it['imageUrl'] : 'default.png';
                                        $img_src = str_replace(['../uploads/', 'uploads/', '../'], '', $img_src);
                                        if (strpos($img_src, 'http') === 0) {
                                            $final_img_src = $img_src;
                                        } else {
                                            $final_img_src = 'uploads/' . $img_src;
                                        }

                                        $ref = !empty($it['build_ref']) ? $it['build_ref'] : 'Individual Parts';

                                        if (strpos($ref, '[ASSEMBLY:YES]') !== false) {
                                            $assembly_req = 'Yes';
                                            $ref = trim(str_replace('_[ASSEMBLY:YES]', '', $ref));
                                            $ref = trim(str_replace(' [ASSEMBLY:YES]', '', $ref));
                                        }

                                        $grouped[$ref][] = [
                                            'id' => $it['Product_ID'],
                                            'order_id' => $row['Order_ID'],
                                            'name' => htmlspecialchars($it['Product_name'] ?? 'Unknown Product', ENT_QUOTES),
                                            'qty' => $it['quantity'],
                                            'price' => number_format((float) $it['subtotal'], 2),
                                            'image' => htmlspecialchars($final_img_src),
                                            'item_status' => $it['item_status'] ?? 'Active',
                                            'has_req' => $has_req
                                        ];
                                    }
                                    $items_json = htmlspecialchars(json_encode($grouped, JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8');
                                }
                                
                                $req_refund_subtotal = 0;
                                $req_items = $conn->query("SELECT subtotal FROM bill_transaction WHERE Bill_ID = {$row['Order_ID']} AND refund_review IS NOT NULL AND refund_review != '' AND (item_status IS NULL OR item_status != 'Refunded')");
                                if ($req_items && $req_items->num_rows > 0) {
                                    while ($req_row = $req_items->fetch_assoc()) {
                                        $req_refund_subtotal += floatval($req_row['subtotal']);
                                    }
                                }
                                $req_amount_str = number_format($req_refund_subtotal * 1.06, 2);

                                $safe_reason = htmlspecialchars(addslashes(str_replace(["\r", "\n"], " ", $refund_reason)), ENT_QUOTES);
                                $clean_refund_image = str_replace(['../uploads/', 'uploads/', '../'], '', $refund_image);
                                $safe_image = htmlspecialchars(addslashes($clean_refund_image), ENT_QUOTES);
                                $safe_customer = htmlspecialchars(addslashes($customer_name), ENT_QUOTES);
                                $safe_address = htmlspecialchars(addslashes(str_replace(["\r", "\n"], " ", $address)), ENT_QUOTES);
                                $safe_phone = htmlspecialchars(addslashes($phone_num), ENT_QUOTES);

                                echo "<tr>";
                                echo "<td><span class='inv-id'>{$invoice_str}</span></td>";
                                echo "<td><i class='bi bi-person' style='color: var(--text-muted); margin-right: 5px;'></i> {$customer_name}</td>";
                                echo "<td><small style='color: var(--text-muted);'>{$date_str}</small></td>";
                                echo "<td class='price-text'>{$amount}</td>";

                                $badge_class = "status-pending";
                                if ($status == 'pending')
                                    $badge_class = "status-pending";
                                if ($status == 'processing')
                                    $badge_class = "status-processing";
                                if ($status == 'shipping')
                                    $badge_class = "status-shipping";
                                if ($status == 'shipped' || $status == 'delivered')
                                    $badge_class = "status-shipped";
                                if ($status == 'refunded')
                                    $badge_class = "status-refunded";
                                if ($status == 'pending-refund')
                                    $badge_class = "status-pending-refund";

                                echo "<td><span class='status-badge {$badge_class}'>{$status}</span></td>";
                                echo "<td><div style='display:flex; gap:8px; align-items:center;'>";

                                echo "<button type='button' class='btn-view' onclick=\"openDetailsModal('{$invoice_str}', '{$items_json}', '{$assembly_req}', '{$safe_customer}', '{$safe_phone}', '{$safe_address}', '{$safe_reason}', '{$safe_image}', '{$status}')\">
                                        <i class='bi bi-eye'></i> View
                                      </button>";

                                if ($status == 'pending-refund') {
                                    echo "<button type='button' class='btn-refund-action' onclick=\"openRefundModal('{$row['Order_ID']}', '{$invoice_str}', '{$req_amount_str}', '{$safe_reason}', '{$safe_image}')\">
                                            <i class='bi bi-shield-exclamation'></i> Review Refund
                                          </button>";
                                } elseif ($status == 'refunded') {
                                    echo "<span style='color: var(--text-muted); font-size: 0.85rem; margin-left: 10px;'><i class='bi bi-lock'></i> Closed</span>";
                                } else {
                                    echo "<form action='admin_manage_order.php' method='POST' style='display:flex; gap:8px; margin:0;'>
                                            <input type='hidden' name='action' value='update_status'>
                                            <input type='hidden' name='order_id' value='{$row['Order_ID']}'>
                                            <select name='order_status' class='status-select'>
                                                <option value='Pending' " . ($status == 'pending' ? 'selected' : '') . ">Pending</option>
                                                <option value='Processing' " . ($status == 'processing' ? 'selected' : '') . ">Processing</option>
                                                <option value='Shipping' " . ($status == 'shipping' ? 'selected' : '') . ">Shipping</option>
                                                <option value='Shipped' " . ($status == 'shipped' ? 'selected' : '') . ">Shipped</option>
                                                <option value='Delivered' " . ($status == 'delivered' ? 'selected' : '') . ">Delivered</option>
                                            </select>
                                            <button type='submit' class='btn-update'>Update</button>
                                          </form>";
                                }
                                echo "</div></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='6' style='text-align:center; padding: 40px; color: var(--text-muted);'>No orders found matching your criteria.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <div class="admin-pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?><?php if ($search_query)
                        echo '&search=' . $search_query; ?><?php if ($status_filter)
                            echo '&status=' . $status_filter; ?>"
                        class="page-btn"><i class="fa-solid fa-chevron-left"></i> Previous</a>
                <?php else: ?>
                    <button class="page-btn disabled" disabled><i class="fa-solid fa-chevron-left"></i> Previous</button>
                <?php endif; ?>

                <span class="page-info">Page <?php echo $page; ?> of
                    <?php echo $total_pages > 0 ? $total_pages : 1; ?></span>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?><?php if ($search_query)
                        echo '&search=' . $search_query; ?><?php if ($status_filter)
                            echo '&status=' . $status_filter; ?>"
                        class="page-btn">Next <i class="fa-solid fa-chevron-right"></i></a>
                <?php else: ?>
                    <button class="page-btn disabled" disabled>Next <i class="fa-solid fa-chevron-right"></i></button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <form id="singleRefundForm" action="admin_manage_order.php" method="POST" style="display:none;">
        <input type="hidden" name="action" value="refund_single_item">
        <input type="hidden" name="order_id" id="sr_order_id">
        <input type="hidden" name="product_id" id="sr_product_id">
        <input type="hidden" name="refund_qty" id="sr_refund_qty">
    </form>

    <div class="modal-overlay" id="refundModal">
        <div class="refund-modal">
            <h3><i class="bi bi-exclamation-triangle" style="color: var(--warning-yellow);"></i> Review Refund Request
            </h3>

            <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 5px;">Invoice Number:</p>
            <p id="modalInvoice" style="font-size: 1.2rem; font-weight: bold; color: white; margin-top: 0;"></p>

            <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 5px; margin-top: 15px;">Refund Amount:
            </p>
            <p id="modalAmount" style="font-size: 1.5rem; font-weight: bold; color: var(--danger-red); margin-top: 0;">
            </p>

            <div id="refundReasonContainer" style="display:none;" class="md-refund-box">
                <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0 0 5px 0;"><i
                        class="bi bi-chat-left-text"></i> Customer Reason:</p>
                <p id="modalRefundReason" style="color: white; font-size: 0.95rem; margin: 0; line-height: 1.5;"></p>

                <div id="modalRefundImageContainer" style="margin-top: 15px; display: none;">
                    <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0 0 5px 0;"><i
                            class="bi bi-image"></i> Attached Image:</p>
                    <a id="modalRefundImageLink" href="#" target="_blank">
                        <img id="modalRefundImage" src="" class="md-refund-img">
                    </a>
                </div>
            </div>

            <form action="admin_manage_order.php" method="POST">
                <input type="hidden" name="order_id" id="modalOrderId" value="">
                <div class="modal-actions">
                    <button type="submit" name="action" value="approve_refund" class="btn-approve">
                        <i class="bi bi-check-lg"></i> Approve Requested Items
                    </button>
                    <button type="submit" name="action" value="reject_refund" class="btn-reject"
                        onclick="return confirm('Are you sure you want to reject this refund? Status will revert to Delivered.');">
                        <i class="bi bi-x-lg"></i> Reject
                    </button>
                </div>
            </form>
            <button class="btn-cancel" onclick="closeModal('refundModal')">Cancel</button>
        </div>
    </div>

    <div class="modal-overlay" id="detailsModal">
        <div class="details-modal">
            <div class="details-header">
                <h3 id="detailsTitle">Order Details</h3>
                <button class="btn-close" onclick="closeModal('detailsModal')"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="details-body" id="detailsContent"></div>
        </div>
    </div>

    <script src="../js/admin_manage_order.js?v=<?php echo time(); ?>"></script>
</body>

</html>
</html>