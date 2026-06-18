<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once "database.php"; 

$cart_count = 0;

if (isset($_SESSION['User_ID'])) {
    $user_id = $_SESSION['User_ID'];
    
    $sql = "SELECT SUM(cartQuantity) FROM cart WHERE User_ID = ?";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        $cart_count = $count ? $count : 0;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="header.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/header.css">
</head>

<body>

<header class="main-header">
    <div class="top-bar">
        <div class="top-bar-content">
            <div class="promo-text">Discover the Best Deals at Minsoft Store – Shop Now!</div>
            
            <div class="top-bar-actions">
                <div class="user-menu" id="userMenu">
                <a href="javascript:void(0)" class="icon-btn"><i class="fa-regular fa-user"></i></a>
                <div class="dropdown-content">
                <?php if (isset($_SESSION['User_ID'])): ?>
                <a href="user_dashboard.php">Dashboard</a>
            
                <a href="CheckHistory.php">Order History</a> 
            
                <hr>
                <a href="logout.php" style="color: #e11d48 !important;">Log Out</a>
                 <?php else: ?>
                <a href="login.php">Sign In</a>
                <a href="register.php">Sign Up</a>
                <hr>
                
                <a href="user_dashboard.php">Dashboard</a>
                <?php endif; ?>
                </div>
        </div>
                <a href="cart.php" class="icon-btn cart-link">
                    <i class="fa-solid fa-cart-shopping"></i>
                    <span class="cart-count"><?php echo $cart_count; ?></span>
                </a>
            </div>
        </div>
    </div>

    <nav class="nav-container">
    <div class="logo">
        <a href="index.php">Minsoft Solution</a>
    </div>

    <div class="nav-search-center">
        <form action="search_result.php" method="GET" class="search-bar">
            <i class="fa-solid fa-magnifying-glass search-icon"></i>
            <input type="text" name="query" placeholder="Search products..." required>
        </form>
    </div>

    <ul class="nav-links-right">
        <li><a href="index.php">Home</a></li>
        <li><a href="products.php">Products</a></li>
        <li><a href="pc_builder.php">Builder</a></li>
    </ul>
</nav>

     <script src="../js/header.js"></script>
</header>