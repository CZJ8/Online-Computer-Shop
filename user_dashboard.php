<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include "database.php";


if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

if (!isset($_SESSION['User_ID'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['User_ID'];

$user_stmt = $conn->prepare("SELECT User_Name, Email, Phone, Address, Role, User_Status FROM user WHERE User_ID = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();

$_SESSION['username'] = $user['User_Name'];
$_SESSION['email'] = $user['Email'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Account | Minsoft Solution</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/dashboard.css">
   
</head>
<body>
    
<?php include "header.php"; ?>

<div class="dashboard-container">
    <div class="welcome-banner">
        <div class="welcome-text">
            <h2>User Account</h2>
            <p>Managing your hardware needs in one place.</p>
        </div>
        <i class="fas fa-user-gear" style="font-size: 40px; opacity: 0.3;"></i>
    </div>

    <div class="layout-grid">
       
        <div class="glass-card">
            <div class="profile-header">
                <div class="profile-avatar"><i class="fas fa-user-circle"></i></div>
                <h3 style="margin:0;"><?php echo htmlspecialchars($user['User_Name']); ?></h3>
            </div>

            <div class="info-group">
                <span class="info-label">Customer ID</span>
                <span class="info-value">#MIN-<?php echo str_pad($user_id, 4, "0", STR_PAD_LEFT); ?></span>
            </div>

            <div class="info-group">
                <span class="info-label">Email Address</span>
                <span class="info-value"><?php echo htmlspecialchars($user['Email']); ?></span>
            </div>

            <div class="info-group">
                <span class="info-label">Phone Number</span>
                <span class="info-value"><?php echo htmlspecialchars($user['Phone'] ?: 'Not Set'); ?></span>
            </div>

            <div class="action-list">
                <a href="edit_userdashboard.php" class="btn-dash btn-edit">Edit Profile</a>
                <a href="products.php" class="btn-dash btn-shop">Browse Store</a>
                <a href="user_dashboard.php?logout=true" class="btn-dash btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Logout System
                </a>
            </div>
        </div>


        <div class="glass-card">
            <h3 style="margin-bottom: 20px;"><i class="fas fa-map-marker-alt"></i> Shipping Address</h3>
            <div class="address-box">
                <?php if (!empty($user['Address'])): ?>
                    <p style="line-height: 1.6; color: #334155;"><?php echo nl2br(htmlspecialchars($user['Address'])); ?></p>
                <?php else: ?>
                    <p style="color: #94a3b8; font-style: italic;">No shipping address has been saved yet.</p>
                <?php endif; ?>
            </div>
            
            <hr style="margin: 40px 0; border: 0; border-top: 1px solid #e2e8f0;">
            
            <h3 style="margin-bottom: 15px;"><i class="fas fa-history"></i> Recent Activity</h3>
            
            <div class="history-container">
                <p class="history-text">
                    Your order history and custom PC builds will appear here once the system is fully synchronized.
                </p>
            </div>

            <div class="order-history-footer">
                <a href="CheckHistory.php" class="text-link-history">
                    Order History →
                </a>
            </div>
        </div>
    </div>
</div>

<?php include "footer.php"; ?>

</body>
</html>