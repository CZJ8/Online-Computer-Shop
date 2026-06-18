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
} else {
    echo "<script>
            alert('Access Denied! 🛑 Only Super Admin can add new administrators.');
            window.location.href = 'admin_manage_users.php';
          </script>";
    exit();
}

$current_user_id = $_SESSION['User_ID'];

$user_email = "Super Admin";
$sql_me = "SELECT Email FROM user WHERE User_ID = $current_user_id";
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

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $conn->real_escape_string(trim($_POST['username']));
    $email = $conn->real_escape_string(trim($_POST['email']));
    $raw_password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = isset($_POST['phone']) ? $conn->real_escape_string(trim($_POST['phone'])) : '';

    if ($raw_password !== $confirm_password) {
        $message = "<div class='alert alert-danger'>
        <i class='bi bi-shield-x'></i> <strong>Registration Failed!</strong><br><small>Passwords do not match. Please try again.</small></div>";
    } else {
        $letter_count = preg_match_all('/[a-zA-Z]/', $raw_password);
        $number_count = preg_match_all('/[0-9]/', $raw_password);
        $symbol_count = preg_match_all('/[^a-zA-Z0-9]/', $raw_password);

        if ($letter_count != 4 || $number_count != 4 || $symbol_count != 2 || strlen($raw_password) != 10) {
            $message = "<div class='alert alert-danger'><i class='bi bi-shield-x'></i> <strong>Registration Failed!</strong><br><small>Password must strictly contain exactly 4 letters, 4 numbers, and 2 symbols (Total 10 chars).</small></div>";
        } else {
            $check_sql = "SELECT * FROM user WHERE Email = '$email'";
            $check_result = $conn->query($check_sql);

            if ($check_result && $check_result->num_rows > 0) {
                $message = "<div class='alert alert-warning'><i class='bi bi-exclamation-triangle'></i> <strong>Email Exists!</strong> This email is already in the system.</div>";
            } else {
                $hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);

                $insert_sql = "INSERT INTO user (User_Name, Email, Password, Phone, Role, User_Status) 
                               VALUES ('$username', '$email', '$hashed_password', '$phone', 'admin', 'Active')";

                if ($conn->query($insert_sql)) {
                    $message = "<div class='alert alert-success'><i class='bi bi-check-circle-fill'></i> <strong>Success!</strong> New Administrator created perfectly. Redirecting...</div>";
                    echo "<script>setTimeout(function(){ window.location.href = 'admin_manage_users.php'; }, 2000);</script>";
                } else {
                    $message = "<div class='alert alert-danger'>Error: " . $conn->error . "</div>";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Administrator - Minsoft Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/add_admin.css">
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
            <li class="active"><a href="admin_manage_users.php"><i class="bi bi-people"></i><span>Manage Users</span></a></li>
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
                <h2><i class="fa-solid fa-user-plus" style="color: var(--primary-cyan);"></i> Add Administrator</h2>
            </div>

            <div class="profile-wrapper">
                <div class="profile-admin">
                    <div class="admin-info">
                        <span style="text-transform: capitalize;">Super Admin</span>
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

        <div class="form-card">
            <div class="form-header">
                <h3>Authorized Personnel Only</h3>
                <p>Create a new sub-admin account for the system.</p>
            </div>

            <?php echo $message; ?>

            <form action="add_admin.php" method="POST">
                <div class="input-group">
                    <label>Admin Name</label>
                    <input type="text" name="username" placeholder="Ali" required>
                </div>

                <div class="input-group">
                    <label>Work Email Address</label>
                    <input type="email" name="email" placeholder="ali.admin@minsoft.com" required>
                </div>

                <div class="input-group">
                    <label>Security Password</label>
                    <div class="password-wrapper">
                        <input type="password" name="password" id="pass1" placeholder="Enter secured password" required>
                        <i class="bi bi-eye-slash toggle-password" data-target="pass1"></i>
                    </div>
                    <span class="password-hint"><i class="bi bi-shield-check"></i> Policy: Exactly 4 letters, 4 numbers, and 2 symbols.</span>
                </div>

                <div class="input-group">
                    <label>Confirm Password</label>
                    <div class="password-wrapper">
                        <input type="password" name="confirm_password" id="pass2"
                            placeholder="Re-enter password to confirm" required>
                        <i class="bi bi-eye-slash toggle-password" data-target="pass2"></i>
                    </div>
                </div>

                <div class="input-group">
                    <label>Phone Number (Optional)</label>
                    <input type="text" name="phone" placeholder="Example: 012-3456789" required oninput="this.value = this.value.replace(/[^0-9]/g, '')" maxlength="11">
                </div>

                <button type="submit" class="btn-submit"><i class="fa-solid fa-plus"></i> Create Admin Account</button>
                <a href="admin_manage_users.php" class="btn-back">Cancel and return to User Management</a>
            </form>
        </div>
    </div>

    <script src="../js/add_admin.js"></script>
</body>
</html>