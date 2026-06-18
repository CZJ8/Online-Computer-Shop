<?php
session_start();
include 'database.php';

if (!isset($_SESSION['User_ID'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['User_ID'];


function fixPath($path) {
    if (empty($path)) return 'uploads/default.jpg';
    return (strpos($path, 'uploads/') === 0) ? $path : 'uploads/' . $path;
}


if (isset($_GET['ajax_action']) && isset($_GET['cart_id'])) {
    $cart_id = intval($_GET['cart_id']);
    $action = $_GET['ajax_action'];

    $stmt = $conn->prepare("SELECT c.cartQuantity, p.Price, p.stockQuantity, c.build_ref FROM cart c JOIN product p ON c.Product_ID = p.Product_ID WHERE c.Cart_ID = ? AND c.User_ID = ?");
    $stmt->bind_param("ii", $cart_id, $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();


    if ($row && !$row['build_ref']) {
        $new_qty = $row['cartQuantity'];
        if ($action == 'increase' && $new_qty < $row['stockQuantity']) {
            $new_qty++;
        } elseif ($action == 'decrease' && $new_qty > 1) {
            $new_qty--;
        }

        $conn->query("UPDATE cart SET cartQuantity = $new_qty WHERE Cart_ID = $cart_id");

        $total_res = $conn->query("SELECT SUM(c.cartQuantity * p.Price) as total FROM cart c JOIN product p ON c.Product_ID = p.Product_ID WHERE c.User_ID = $user_id");
        $total_data = $total_res->fetch_assoc();

        echo json_encode([
            'success' => true,
            'new_qty' => $new_qty,
            'new_subtotal' => number_format($new_qty * $row['Price'], 2),
            'new_total' => number_format($total_data['total'], 2)
        ]);
        exit(); 
    }
}

if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['cart_id'])) {
    $cart_id = intval($_GET['cart_id']);
    
    $check_sql = "SELECT build_ref FROM cart WHERE Cart_ID = ? AND User_ID = ?";
    $stmt_check = $conn->prepare($check_sql);
    $stmt_check->bind_param("ii", $cart_id, $user_id);
    $stmt_check->execute();
    $current_item = $stmt_check->get_result()->fetch_assoc();

    if ($current_item) {
        $build_ref = $current_item['build_ref'];
        if ($build_ref) {
     
            $stmt = $conn->prepare("DELETE FROM cart WHERE build_ref = ? AND User_ID = ?");
            $stmt->bind_param("si", $build_ref, $user_id);
        } else {
           
            $stmt = $conn->prepare("DELETE FROM cart WHERE Cart_ID = ? AND User_ID = ?");
            $stmt->bind_param("ii", $cart_id, $user_id);
        }
        $stmt->execute();
    }
    header("Location: cart.php");
    exit();
}

$sql = "SELECT c.*, p.Product_ID, p.Product_name, p.Price, p.imageUrl 
        FROM cart c 
        JOIN product p ON c.Product_ID = p.Product_ID 
        WHERE c.User_ID = ?
        ORDER BY (c.build_ref IS NULL) ASC, c.build_ref DESC, c.Cart_ID ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$total_price = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart | Minsoft Solution</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/cart.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
   
</head>
<body>
    <?php include "header.php"; ?>

    <div class="wrapper">
        <h1>Shopping Cart</h1>

        <?php if (empty($cart_items)): ?>
            <div class="empty-cart" style="text-align:center; padding:100px 0;">
                <i class="fas fa-shopping-basket" style="font-size:50px; color:#eee;"></i>
                <p style="font-size: 18px; color: #999; margin: 20px 0;">Your cart is empty.</p>
                <a href="products.php" style="color:var(--accent); text-decoration:none; font-weight:600;">Explore Products →</a>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th style="text-align:center;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $last_ref = "FIRST_ITERATION_FLAG"; 

                    foreach ($cart_items as $item): 
                        $is_custom = !empty($item['build_ref']);
                        $current_ref = $is_custom ? $item['build_ref'] : 'INDIVIDUAL';

                        
                        if ($current_ref !== $last_ref) {
                            $last_ref = $current_ref;
                            $displayName = $is_custom ? "<i class='bi bi-pc-display'></i> Custom PC Setup (#" . htmlspecialchars($current_ref) . ")" : "<i class='bi bi-box-seam'></i> Individual Parts";
                            $tagClass = $is_custom ? "tag-custom" : "tag-individual";
                            echo "<tr class='group-header-row'><td colspan='5'><div class='group-tag $tagClass'>$displayName</div></td></tr>";
                        }

                        $sub = $item['Price'] * $item['cartQuantity'];
                        $total_price += $sub;
                    ?>
                    <tr>
                        <td>
                            <a href="product_detail.php?id=<?php echo $item['Product_ID']; ?>" class="product-link">
                                <img src="<?php echo fixPath($item['imageUrl']); ?>" class="img-thumb">
                                <span style="font-weight:600;"><?php echo htmlspecialchars($item['Product_name']); ?></span>
                            </a>
                        </td>
                        <td>RM <?php echo number_format($item['Price'], 2); ?></td>
                        <td>
                            <div class="qty-box <?php echo $is_custom ? 'disabled' : ''; ?>">
                                <button onclick="updateQty(<?php echo $item['Cart_ID']; ?>, 'decrease')">-</button>
                                <span id="qty-count-<?php echo $item['Cart_ID']; ?>"><?php echo $item['cartQuantity']; ?></span>
                                <button onclick="updateQty(<?php echo $item['Cart_ID']; ?>, 'increase')">+</button>
                            </div>
                        </td>
                        <td style="font-weight:700; color:var(--accent);">RM <span id="sub-<?php echo $item['Cart_ID']; ?>"><?php echo number_format($sub, 2); ?></span></td>
                        <td style="text-align:center;">
                            <a href="javascript:void(0);" class="btn-remove" onclick="confirmDelete('cart.php?action=delete&cart_id=<?php echo $item['Cart_ID']; ?>', 'Remove from cart?')">
                                <i class="fas fa-trash-alt"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="footer-bar">
                <form action="checkout.php" method="POST" style="width: 100%; display: flex; flex-direction: column; align-items: flex-end;">
                    
                    <div class="total-text">Total: <span id="grand-total" style="color:var(--accent);">RM <?php echo number_format($total_price, 2); ?></span></div>
                    <input type="hidden" name="cart_total" id="hidden-total" value="<?php echo $total_price; ?>">
                    <button type="submit" class="btn-checkout">Proceed to Checkout</button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <?php include "footer.php"; ?>
    <script src="../js/cart.js"></script>

</body>
</html>