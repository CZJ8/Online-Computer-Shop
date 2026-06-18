<?php
session_start();
include 'database.php'; 


$cat_sql = "SELECT * FROM product_category WHERE status = 'Active'";
$cat_result = mysqli_query($conn, $cat_sql);


$categories = [];
$default_cat_id = 0;
while ($cat_row = mysqli_fetch_assoc($cat_result)) {
    $categories[] = $cat_row;
    if ($default_cat_id === 0) {
        $default_cat_id = intval($cat_row['Category_ID']); 
    }
}

$current_cat = isset($_GET['cat']) ? intval($_GET['cat']) : $default_cat_id;
$current_brand = isset($_GET['brand']) ? intval($_GET['brand']) : 0;


$min_price = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? floatval($_GET['min_price']) : '';
$max_price = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? floatval($_GET['max_price']) : '';
$sort_order = isset($_GET['sort']) ? $_GET['sort'] : 'latest';


$brand_sql = "SELECT DISTINCT b.* FROM brand b 
              JOIN product p ON b.Brand_ID = p.Brand_ID 
              WHERE b.status = 'Active'";
if ($current_cat > 0) {
    $brand_sql .= " AND p.Category_ID = $current_cat";
}
$brand_result = mysqli_query($conn, $brand_sql);


$where_clauses = [];

$where_clauses[] = "p.Status = 'Active'";
$where_clauses[] = "b.status = 'Active'";

if ($current_cat > 0) $where_clauses[] = "p.Category_ID = $current_cat";
if ($current_brand > 0) $where_clauses[] = "p.Brand_ID = $current_brand";

$where_clauses[] = "p.stockQuantity > 0";

if ($min_price !== '') {
    $where_clauses[] = "p.Price >= $min_price";
}
if ($max_price !== '') {
    $where_clauses[] = "p.Price <= $max_price";
}


$where_sql = !empty($where_clauses) ? " WHERE " . implode(" AND ", $where_clauses) : "";


$order_by = "p.Product_ID DESC"; 
if ($sort_order == 'price_asc') {
    $order_by = "p.Price ASC";   
} elseif ($sort_order == 'price_desc') {
    $order_by = "p.Price DESC"; 
}


$prod_sql = "SELECT p.*, b.Brand_name, c.Category_name 
             FROM product p 
             LEFT JOIN brand b ON p.Brand_ID = b.Brand_ID 
             LEFT JOIN product_category c ON p.Category_ID = c.Category_ID 
             $where_sql
             ORDER BY $order_by"; 
$prod_result = mysqli_query($conn, $prod_sql);

$display_title = "Recommended Products";
if ($current_cat > 0) {
    $title_sql = "SELECT Category_name FROM product_category WHERE Category_ID = $current_cat";
    $title_res = mysqli_query($conn, $title_sql);
    if($t_row = mysqli_fetch_assoc($title_res)) $display_title = $t_row['Category_name'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minsoft Solution | Products</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/products.css">
</head>
<body class="product-page-body">

<?php include "header.php"; ?>

<nav class="prod-category-nav">
    <div class="prod-nav-wrapper">
        <?php foreach($categories as $cat): ?>
            <a href="products.php?cat=<?php echo $cat['Category_ID']; ?>&sort=<?php echo $sort_order; ?>" 
               class="prod-nav-link <?php echo ($current_cat == $cat['Category_ID']) ? 'active' : ''; ?>">
                <?php echo strtoupper($cat['Category_name']); ?>
            </a>
        <?php endforeach; ?>
    </div>
</nav>

<div class="prod-filter-bar">
    <div class="prod-filter-container">
        <ul class="brand-list-horizontal">
            <li class="brand-item">
                <a href="products.php?cat=<?php echo $current_cat; ?>&min_price=<?php echo $min_price; ?>&max_price=<?php echo $max_price; ?>&sort=<?php echo $sort_order; ?>" 
                   class="<?php echo ($current_brand == 0) ? 'active' : ''; ?>">All</a>
            </li>
            <?php while($brand = mysqli_fetch_assoc($brand_result)): ?>
                <li class="brand-item">
                    <a href="products.php?cat=<?php echo $current_cat; ?>&brand=<?php echo $brand['Brand_ID']; ?>&min_price=<?php echo $min_price; ?>&max_price=<?php echo $max_price; ?>&sort=<?php echo $sort_order; ?>" 
                       class="<?php echo ($current_brand == $brand['Brand_ID']) ? 'active' : ''; ?>">
                        <?php echo $brand['Brand_name']; ?>
                    </a>
                </li>
            <?php endwhile; ?>
        </ul>

        <form action="products.php" method="GET" class="price-filter-form">
            <input type="hidden" name="cat" value="<?php echo $current_cat; ?>">
            <input type="hidden" name="brand" value="<?php echo $current_brand; ?>">

            <div class="price-input-group">
                <span style="font-size: 0.85rem; color:#666;">Price (RM):</span>
                <input type="number" name="min_price" placeholder="Min" value="<?php echo $min_price; ?>" min="0">
                <span style="color:#aaa;">-</span>
                <input type="number" name="max_price" placeholder="Max" value="<?php echo $max_price; ?>" min="0">
            </div>

            <button type="submit" class="filter-submit-btn">Apply</button>

            <div class="sort-select-group">
                <span style="font-size: 0.85rem; color:#666;">Sort By:</span>
                <select name="sort" class="sort-select" onchange="this.form.submit()">
                    <option value="latest" <?php echo ($sort_order == 'latest') ? 'selected' : ''; ?>>Latest</option>
                    <option value="price_asc" <?php echo ($sort_order == 'price_asc') ? 'selected' : ''; ?>>Price: Low to High</option>
                    <option value="price_desc" <?php echo ($sort_order == 'price_desc') ? 'selected' : ''; ?>>Price: High to Low</option>
                </select>
            </div>
        </form>
        </div>
</div>

<main class="prod-main-container">
    <h2 style="text-align:center; margin-bottom:30px;"><?php echo $display_title; ?></h2>
    <div class="prod-grid">
        <?php if(mysqli_num_rows($prod_result) > 0): ?>
            <?php while($row = mysqli_fetch_assoc($prod_result)): ?>
                <div class="prod-card">
                    <div class="prod-image-box">
                        <img src="<?php echo $row['imageUrl']; ?>" alt="Product">
                    </div>
                    <div class="prod-info">
                        <span class="prod-brand-tag"><?php echo $row['Brand_name']; ?></span>
                        <h3 class="prod-name"><?php echo $row['Product_name']; ?></h3>
                        <span class="prod-price">RM <?php echo number_format($row['Price'], 2); ?></span>
                        <a href="product_detail.php?id=<?php echo $row['Product_ID']; ?>" class="prod-btn">View Details</a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="grid-column: 1/-1; text-align: center; color: #888; padding: 40px 0;">
                <i class="bi bi-exclamation-circle" style="font-size: 2rem;"></i>
                <p style="margin-top: 10px;">No products found in this price range.</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include "footer.php"; ?>

</body>
</html>