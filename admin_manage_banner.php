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

$current_user_id = isset($_SESSION['User_ID']) ? $_SESSION['User_ID'] : 0;
$user_email = "Admin";
$sql_me = "SELECT Email FROM user WHERE User_ID = '$current_user_id'";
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

$message_alert = "";

if (isset($_GET['action']) && $_GET['action'] == 'toggle' && isset($_GET['id']) && isset($_GET['state'])) {
    $id = intval($_GET['id']);
    $new_state = ($_GET['state'] === 'Yes') ? 'No' : 'Yes';
    
    $toggle_sql = "UPDATE homepage_banners SET Is_Active = '$new_state' WHERE Banner_ID = $id";
    if ($conn->query($toggle_sql)) {
        $status_text = ($new_state === 'Yes') ? 'activated' : 'hidden';
        $message_alert = "<div class='alert alert-success'><i class='bi bi-check-circle-fill'></i> Banner $status_text successfully.</div>";
    }
}

if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $img_sql = "SELECT Image_Path FROM homepage_banners WHERE Banner_ID = $id";
    $res = $conn->query($img_sql);
    if ($res && $row = $res->fetch_assoc()) {
        $file_path = "uploads/banners/" . $row['Image_Path'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }
    if ($conn->query("DELETE FROM homepage_banners WHERE Banner_ID = $id")) {
        $message_alert = "<div class='alert alert-success'><i class='bi bi-check-circle-fill'></i> Banner deleted successfully.</div>";
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_banner'])) {
    $display_order = intval($_POST['display_order']);
    $is_active = $_POST['is_active'];

    if ($display_order < 1 || $display_order > 100000000) {
        $message_alert = "<div class='alert alert-warning'><i class='bi bi-exclamation-circle-fill'></i> Display order must be between 1 and 100000000.</div>";
    } else {
        $check_order_sql = "SELECT Banner_ID FROM homepage_banners WHERE Display_Order = $display_order";
        $check_result = $conn->query($check_order_sql);

        if ($check_result && $check_result->num_rows > 0) {
            $message_alert = "<div class='alert alert-danger'><i class='bi bi-x-circle-fill'></i> Display Order '<strong>$display_order</strong>' is already in use! Please choose a different number.</div>";
        } else {
            if (isset($_FILES['banner_image']) && $_FILES['banner_image']['error'] == 0) {
                $file_name = time() . '_' . $_FILES['banner_image']['name'];
                
                $target_dir = "uploads/banners/";

                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0755, true);
                }

                $target_file = $target_dir . basename($file_name);
                $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
                $allowed_types = array("jpg", "jpeg", "png", "gif", "webp");

                if (in_array($imageFileType, $allowed_types)) {
                    if (move_uploaded_file($_FILES["banner_image"]["tmp_name"], $target_file)) {
                        $sql = "INSERT INTO homepage_banners (Image_Path, Display_Order, Is_Active) VALUES ('$file_name', '$display_order', '$is_active')";
                        if ($conn->query($sql)) {
                            $message_alert = "<div class='alert alert-success'><i class='bi bi-check-circle-fill'></i> New banner uploaded successfully!</div>";
                        }
                    } else {
                        $message_alert = "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle-fill'></i> Error uploading file. Check folder permissions.</div>";
                    }
                } else {
                    $message_alert = "<div class='alert alert-warning'><i class='bi bi-exclamation-circle-fill'></i> Only JPG, JPEG, PNG, GIF, & WEBP files are allowed.</div>";
                }
            }
        }
    }
}

$sql_banners = "SELECT * FROM homepage_banners ORDER BY Display_Order ASC, Created_At DESC";
$result_banners = $conn->query($sql_banners);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minsoft Solution</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/admin_manage_banner.css?v=<?php echo time(); ?>">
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
            <li>
                <a href="admin_manage_contact.php">
                    <i class="fa-solid fa-envelope"></i><span>Messages</span>
                    <?php if ($badge_messages > 0): ?>
                        <span class="sidebar-badge"><?php echo $badge_messages; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li><a href="admin_sales_report.php"><i class="bi bi-graph-up"></i><span>Sales Report</span></a></li>
            <li class="active"><a href="admin_manage_banner.php"><i class="fa-solid fa-chart-pie"></i><span>Manage Banners</span></a>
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
                <h2><i class="bi bi-images" style="color: var(--primary-cyan);"></i> Manage Homepage Banners</h2>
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

        <div class="upload-section">
            <form action="" method="post" enctype="multipart/form-data">
                <div class="upload-drop-zone" id="drop-zone">
                    <input type="file" name="banner_image" id="file-input" required>
                    <i class="bi bi-cloud-arrow-up upload-icon"></i>
                    <p class="upload-text" id="file-name-display">Drag and drop the banner image here, or click to
                        select <span style="color: var(--primary-cyan); text-decoration: underline;">Browse</span></p>
                    <p class="upload-subtext">Recommended Format: 16:9 aspect ratio (JPG, PNG, WEBP)</p>
                </div>

                <div class="upload-controls-grid">
                    <div class="input-group">
                        <label for="display_order">Display Order (1 is first ~100 is end)</label>
                        <input type="number" id="display_order" name="display_order" min="1" max="100000000" required
                            placeholder="Example: 1">
                    </div>
                    <div class="input-group">
                        <label for="visibility_status">Visibility Status</label>
                        <select name="is_active" id="visibility_status">
                            <option value="Yes">Active</option>
                            <option value="No">Inactive</option>
                        </select>
                    </div>
                    <div class="input-group" style="justify-content: flex-end;">
                        <button type="submit" name="add_banner" class="btn-upload"><i
                                class="bi bi-cloud-upload-fill"></i> Upload Banner</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Preview Image</th>
                        <th>Display Order</th>
                        <th>Status</th>
                        <th>Upload Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($result_banners && $result_banners->num_rows > 0) {
                        while ($row = $result_banners->fetch_assoc()) {
                            echo "<tr>";
                            
                            echo "<td><img src='uploads/banners/" . htmlspecialchars($row['Image_Path']) . "' class='banner-preview' alt='Banner Preview'></td>";

                            echo "<td><strong style='color: white; font-size: 1.1rem;'>" . $row['Display_Order'] . "</strong></td>";

                            if ($row['Is_Active'] == 'Yes') {
                                echo "<td><span class='badge badge-active'><i class='bi bi-eye-fill'></i> Active</span></td>";
                            } else {
                                echo "<td><span class='badge badge-hidden'><i class='bi bi-eye-slash-fill'></i> Hidden</span></td>";
                            }

                            $date = date("M j, Y, g:i a", strtotime($row['Created_At']));
                            echo "<td><small style='color: #94a3b8; font-weight: 500;'>" . $date . "</small></td>";

                            echo "<td><div style='display:flex; gap:8px;'>";
                            
                            if ($row['Is_Active'] == 'Yes') {
                                echo "<a href='?action=toggle&id=" . $row['Banner_ID'] . "&state=Yes' class='btn-action btn-hide' onclick=\"return confirm('Hide this banner from homepage?');\"><i class='bi bi-eye-slash-fill'></i> Hide</a>";
                            } else {
                                echo "<a href='?action=toggle&id=" . $row['Banner_ID'] . "&state=No' class='btn-action btn-show' onclick=\"return confirm('Show this banner on homepage?');\"><i class='bi bi-eye-fill'></i> Show</a>";
                            }
                            
                            echo "<a href='?action=delete&id=" . $row['Banner_ID'] . "' class='btn-action btn-delete' onclick=\"return confirm('Delete this banner permanently?');\"><i class='bi bi-trash3-fill'></i> Delete</a>";
                            
                            echo "</div></td>";

                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='5' style='text-align:center; padding:60px 20px; color: #64748b;'>
                                  <i class='bi bi-images' style='font-size: 3.5rem; display:block; margin-bottom:15px; opacity:0.3;'></i>
                                  <span style='font-size: 1.1rem;'>No banners found. Upload your first banner above!</span></td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="../js/admin_manage_banner.js?v=<?php echo time(); ?>"></script>
</body>

</html>