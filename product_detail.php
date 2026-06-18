<?php
session_start();
include "database.php"; 

if (isset($_GET['id'])) {
    $product_id = mysqli_real_escape_string($conn, $_GET['id']);
    
    $query = "SELECT p.*, b.Brand_name 
              FROM product p 
              LEFT JOIN brand b ON p.Brand_ID = b.Brand_ID 
              WHERE p.Product_ID = '$product_id'";
    
    $result = mysqli_query($conn, $query);
    $product = mysqli_fetch_assoc($result);

    if (!$product) {
        die("Product not found!");
    }

    $img_list = [];
  
    function fixPath($path) {
        if (empty($path)) return 'default.jpg';
        return (strpos($path, 'uploads/') === 0) ? $path : 'uploads/' . $path;
    }

    $img_list[] = fixPath($product['imageUrl']);
    if (!empty($product['image2'])) $img_list[] = fixPath($product['image2']);
    if (!empty($product['image3'])) $img_list[] = fixPath($product['image3']);
    if (!empty($product['image4'])) $img_list[] = fixPath($product['image4']);

} else {
    header("Location: products.php");
    exit();
}

$toast_msg = "";
$toast_type = "";

if (isset($_GET['status'])) {
    if ($_GET['status'] == 'success') {
        $toast_msg = "Successfully added to cart!";
        $toast_type = "success";
    } elseif ($_GET['status'] == 'login_required') {
        $toast_msg = "Please login first to add items to cart.";
        $toast_type = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['Product_name']); ?> | Minsoft</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/product_detail.css">
</head>
<body>

<?php include "header.php"; ?>

<div class="toast-container">
    <?php if ($toast_msg != ""): ?>
        <div id="toast" class="toast-msg <?php echo $toast_type; ?>">
            <i class="fas <?php echo ($toast_type == 'success') ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
            <span><?php echo $toast_msg; ?></span>
        </div>
    <?php endif; ?>
</div>

<main class="product-container">
    <div class="product-wrapper">
        <div class="image-section">
            <div class="main-viewer" 
                 data-images="<?php echo htmlspecialchars(json_encode($img_list), ENT_QUOTES, 'UTF-8'); ?>" 
                 onmouseover="stopAuto()" 
                 onmouseout="startAuto()">
                <button class="nav-btn prev-btn" onclick="moveSlide(-1)"><i class="fas fa-chevron-left"></i></button>
                <img src="<?php echo $img_list[0]; ?>" id="mainImg">
                <button class="nav-btn next-btn" onclick="moveSlide(1)"><i class="fas fa-chevron-right"></i></button>
                <div class="image-counter" id="imgCounter">1 / <?php echo count($img_list); ?></div>
            </div>

            <div class="thumbnail-bar">
                <?php foreach($img_list as $i => $img): ?>
                    <div class="thumb-box <?php echo $i==0?'active':''; ?>" onclick="setSlide(<?php echo $i; ?>)">
                        <img src="<?php echo $img; ?>">
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="content-section">
            <h1 class="product-title"><?php echo htmlspecialchars($product['Product_name']); ?></h1>
            <div class="price">RM <?php echo number_format($product['Price'], 2); ?></div>
            <p class="shipping-text">Tax included. Shipping calculated at checkout.</p>

            <div class="stock-info <?php echo $product['stockQuantity']>0?'in':'out'; ?>">
                <i class="fas <?php echo $product['stockQuantity']>0?'fa-check-circle':'fa-times-circle'; ?>"></i>
                <?php echo $product['stockQuantity']>0 ? $product['stockQuantity'].' in stock' : 'Currently Unavailable'; ?>
            </div>

            <div class="action-area">
                <form action="add_to_cart.php" method="POST">
                    <input type="hidden" name="product_id" value="<?php echo $product['Product_ID']; ?>">
                    
                    <label style="font-weight:600; font-size:13px; display:block; margin-bottom:8px; color: #666;">Quantity</label>
                    <div class="qty-box">
                        <button type="button" onclick="changeQty(-1)">-</button>
                        <input type="number" name="quantity" id="qty" value="1" min="1" max="<?php echo $product['stockQuantity']; ?>" readonly>
                        <button type="button" onclick="changeQty(1)">+</button>
                    </div>

                    <?php if($product['stockQuantity'] > 0): ?>
                        <button type="submit" name="add_to_cart" class="btn-cart">
                           <i class="fas fa-shopping-bag"></i> ADD TO CART
                        </button>
                    <?php else: ?>
                        <button type="button" class="btn-soldout">OUT OF STOCK</button>
                    <?php endif; ?>
                </form>

                <div class="delivery-info-container">
                    <div class="delivery-item">
                        <i class="fas fa-truck"></i>
                        <div class="text-wrap">
                            <strong>Delivery Time</strong>
                            <span>Standard delivery (3-5 business days)</span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <div class="info-tabs">
        <div class="info-section-title">Description</div>
        <div class="description-content">
            <?php echo !empty($product['Description']) ? htmlspecialchars($product['Description']) : "No description available for this product."; ?>
        </div>

        <div class="info-section-title">Specifications</div>
        <table class="spec-table">
            <?php 
            $specs = [
                'Brand_name'   => 'Brand',
                'socketType'   => 'Socket',
                'Chipset'      => 'Chipset',
                'Generation'   => 'Generation',
                'powerWattage' => 'Wattage (W)',
                'MemoryType'   => 'Memory Type',
                'formFactor'   => 'Form Factor',
                'dimension_mm' => 'Dimensions (mm)',
                'Color'        => 'Color',
                'Capacity'     => 'Capacity'
            ];
            foreach($specs as $key => $label):
                $val = (!empty($product[$key])) ? $product[$key] : '-';
            ?>
                <tr>
                    <td><?php echo $label; ?></td>
                    <td><?php echo htmlspecialchars($val); ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</main>

<?php include "footer.php"; ?>

<script src="../js/product_detail.js"></script>

</body>
</html>