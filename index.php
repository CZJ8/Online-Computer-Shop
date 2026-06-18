<?php
ob_start(); 
session_start();
include_once "database.php"; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minsoft Solution - Home</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/index.css">
    
</head>
<body>

<?php include "header.php"; ?>


<section class="hero-slider">
    <div class="slider-container">
        <?php
        $banner_sql = "SELECT * FROM homepage_banners WHERE Is_Active = 'Yes' ORDER BY Display_Order ASC";
        $banner_result = $conn->query($banner_sql);
        $banners = [];
        if ($banner_result && $banner_result->num_rows > 0) {
            while($row = $banner_result->fetch_assoc()) { $banners[] = $row; }
        }
        ?>
        <?php if(count($banners) > 0): ?>
            <?php foreach($banners as $index => $banner): ?>
                <div class="slide <?php echo ($index === 0) ? 'active' : ''; ?>">
                    <img src="uploads/banners/<?php echo htmlspecialchars($banner['Image_Path']); ?>" alt="Banner">
                </div>
            <?php endforeach; ?>
            <button class="prev-btn" onclick="moveSlide(-1)">&#10094;</button>
            <button class="next-btn" onclick="moveSlide(1)">&#10095;</button>
            <div class="dots-container">
                <?php foreach($banners as $index => $banner): ?>
                    <span class="dot <?php echo ($index === 0) ? 'active' : ''; ?>" onclick="currentSlide(<?php echo $index; ?>)"></span>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="slide active"><img src="https://images.unsplash.com/photo-1593642634367-d91a135587b5" alt="Default"></div>
        <?php endif; ?>
    </div>
</section>


<section class="features">
    <div class="feature-box"><i class="fas fa-microchip"></i><h3>PC Builder</h3><p>Smart compatibility system</p></div>
    <div class="feature-box"><i class="fas fa-tags"></i><h3>Best Pricing</h3><p>We will always updated prices</p></div>
    <div class="feature-box"><i class="fas fa-headset"></i><h3>Support</h3><p>We were here to help you anytime</p></div>
</section>


<section class="new-arrivals">
    <div class="container">
        <h2 class="section-title">Our Products</h2>

        
        <div class="tabs-container">
            <button class="tab-btn active" onclick="showCategory('cat-5', event)">CPU</button>
            <button class="tab-btn" onclick="showCategory('cat-4', event)">Motherboards</button>
            <button class="tab-btn" onclick="showCategory('cat-3', event)">Laptop</button>
            <button class="tab-btn" onclick="showCategory('cat-1', event)">Memory</button>
        </div>
        
        <?php
        
        $target_categories = [5, 4, 3, 1]; 
        
        foreach ($target_categories as $index => $cat_id): 
            $isActive = ($index === 0) ? 'active' : '';
        ?>
            <div id="cat-<?php echo $cat_id; ?>" class="category-content <?php echo $isActive; ?>">
                <div class="product-grid">
                    <?php
                    
                  
                    $sql = "SELECT p.* FROM product p 
                            LEFT JOIN brand b ON p.Brand_ID = b.Brand_ID 
                            WHERE p.Category_ID = $cat_id 
                            AND p.Status = 'Active' 
                            AND (b.status = 'Active' OR b.status IS NULL)
                            ORDER BY p.Product_ID DESC LIMIT 8";
                    
                    
                    $result = $conn->query($sql);

                    if ($result && $result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            $final_img = $row['imageUrl']; 
                            if (!empty($final_img) && !file_exists($final_img)) { $final_img = "../" . $final_img; }
                            if (empty($row['imageUrl']) || !file_exists($final_img)) {
                                $final_img = "https://via.placeholder.com/300x300/f3f4f6/9ca3af?text=No+Image";
                            }
                            ?>
                            <div class="product-card">
                                <div class="product-image">
                                    <img src="<?php echo htmlspecialchars($final_img); ?>" alt="Product">
                                </div>
                                <div class="product-details">
                                    <h3><?php echo htmlspecialchars($row['Product_name']); ?></h3>
                                    <div class="price-tag">RM <?php echo number_format($row['Price'], 0); ?></div>
                                    <a href="product_detail.php?id=<?php echo $row['Product_ID']; ?>" class="btn-modern">View Details</a>
                                </div>
                            </div>
                            <?php
                        }
                    } else {
                        echo "<p style='grid-column: 1/-1; color:#9ca3af;'>No products in this category.</p>";
                    }
                    ?>
                </div>
            </div>
        <?php endforeach; ?>
        
        <div class="view-more-container">
            <a href="products.php" class="view-more-btn">Explore All Products <i class="fas fa-arrow-right"></i></a>
        </div>
    </div>
</section>


<section class="faq-section">
    <div class="faq-container">
        <h2>FAQ</h2>
        <h3 class="faq-category-title">General Support</h3>
        <details class="faq-item">
            <summary><span>What should I do if I forgot my password?</span><i class="fas fa-chevron-down"></i></summary>
            <div class="faq-content">You can click a forgot password after that confirm your email then you will receive otp code to reset your password.</div>
        </details>
        <details class="faq-item">
            <summary><span>How to contact customer service?</span><i class="fas fa-chevron-down"></i></summary>
            <div class="faq-content">We provide our email, phone and message to help you.</div>
        </details>
        <details class="faq-item">
            <summary><span>What are the payment method do you accept?</span><i class="fas fa-chevron-down"></i></summary>
            <div class="faq-content">We accept credit and debit cards, fpx online banking and E-wallet.</div>
        </details>
    </div>
</section>

<?php include "footer.php"; ?>
<script src="../js/index.js"></script>

</body>
</html>