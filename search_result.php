<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "database.php";
include "header.php"; 


$query = isset($_GET['query']) ? trim($_GET['query']) : '';

$search_param = "%" . $query . "%";
$sql = "SELECT * FROM product WHERE Product_name LIKE ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $search_param);
$stmt->execute();
$result = $stmt->get_result();

function fixImagePath($path) {
    if (empty($path)) return 'uploads/default.jpg';
    if (strpos($path, 'uploads/') === 0) return $path;
    return 'uploads/' . $path;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Search Results | Minsoft Solution</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    
    <style>
        .sr-body-wrapper {
            background-color: #f8fafc;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin: 0;
            font-family: 'Inter', sans-serif;
        }

        .sr-main-content {
            flex: 1; 
            width: 100%;
            max-width: 1200px;
            margin: 60px auto;
            padding: 0 20px;
            box-sizing: border-box;
        }

        .sr-result-header {
            margin-bottom: 40px;
            border-left: 6px solid #38bdf8; 
            padding-left: 20px;
        }

        .sr-result-header h1 {
            font-size: 2.2rem;
            color: #0f172a;
            margin: 0;
            font-weight: 800;
        }

        .sr-product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
        }

        .sr-card {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 24px;
            padding: 25px;
            text-align: center;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            display: flex;
            flex-direction: column;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
        }

        .sr-card:hover {
            transform: translateY(-12px);
            box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.1);
            background: #ffffff;
            border-color: #38bdf8;
        }

        .sr-img-wrapper {
            width: 100%;
            height: 220px;
            background: #fff;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            overflow: hidden;
        }

        .sr-img-wrapper img {
            max-width: 85%;
            max-height: 85%;
            object-fit: contain;
        }

        .sr-card h3 {
            font-size: 1.1rem;
            color: #1e293b;
            margin: 10px 0;
            line-height: 1.5;
            height: 3em;
            overflow: hidden;
            font-weight: 600;
        }

        .sr-price {
            font-size: 1.5rem;
            color: #0ea5e9;
            font-weight: 800;
            margin: auto 0 20px 0;
        }

        .sr-btn {
            background: #020617;
            color: #fff !important;
            text-decoration: none;
            padding: 14px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.9rem;
            transition: 0.3s;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .sr-btn:hover {
            background: #38bdf8;
            box-shadow: 0 8px 20px rgba(56, 189, 248, 0.4);
        }

        .sr-empty {
            text-align: center;
            padding: 100px 20px;
            color: #64748b;
        }
    </style>
</head>

<body class="sr-body-wrapper">

    <main class="sr-main-content">
        <div class="sr-result-header">
            <h1>Search Results</h1>
            <p style="color: #64748b; margin-top: 5px;">
                Found <strong><?php echo $result->num_rows; ?></strong> results for "<?php echo htmlspecialchars($query); ?>"
            </p>
        </div>

        <?php if ($result->num_rows > 0): ?>
            <div class="sr-product-grid">
                <?php while ($row = $result->fetch_assoc()): ?>
                    <div class="sr-card">
                        <div class="sr-img-wrapper">
                            <img src="<?php echo fixImagePath($row['imageUrl']); ?>" 
                                 alt="<?php echo htmlspecialchars($row['Product_name']); ?>"
                                 onerror="this.src='uploads/default.jpg';">
                        </div>
                        
                        <h3><?php echo htmlspecialchars($row['Product_name']); ?></h3>
                        
                        <div class="sr-price">RM <?php echo number_format($row['Price'], 2); ?></div>
                        
                        <a href="product_detail.php?id=<?php echo $row['Product_ID']; ?>" class="sr-btn">
                            VIEW DETAIL
                        </a>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="sr-empty">
                <i class="fas fa-search" style="font-size: 50px; opacity: 0.2; margin-bottom: 20px;"></i>
                <h2>No items found.</h2>
                <p>Try searching for something else, like "RAM" or "GPU".</p>
                <br>
                <a href="products.php" style="color: #38bdf8; font-weight: 600;">View All Products</a>
            </div>
        <?php endif; ?>
    </main>

    <?php include "footer.php"; ?>

</body>
</html>