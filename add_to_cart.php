<?php
session_start();
include "database.php"; 


if (!isset($_SESSION['User_ID']) || empty($_SESSION['User_ID'])) {
    $p_id = isset($_POST['product_id']) ? $_POST['product_id'] : '';
    header("Location: product_detail.php?id=$p_id&status=login_required");
    exit();
}

$user_id = intval($_SESSION['User_ID']);

if (isset($_POST['add_to_cart']) || isset($_POST['build_ref'])) {
    
    $product_ids = isset($_POST['product_id']) ? $_POST['product_id'] : [];
    
    $build_ref = (isset($_POST['build_ref']) && trim($_POST['build_ref']) !== '') ? $_POST['build_ref'] : null;
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;

    if (!is_array($product_ids)) {
        $product_ids = [intval($product_ids)];
    }
    
    $main_p_id = $product_ids[0];

   
    $conn->begin_transaction(); 

    try {
        foreach ($product_ids as $p_id) {
            $p_id = intval($p_id);
            if ($p_id <= 0) continue;

            
            $check_sql = "SELECT p.stockQuantity, p.Product_name, 
                                 IFNULL((SELECT SUM(cartQuantity) FROM cart WHERE User_ID = ? AND Product_ID = ? AND build_ref IS NULL), 0) as alreadyInCart
                          FROM product p 
                          WHERE p.Product_ID = ?";
            
            $stmt_check = $conn->prepare($check_sql);
            $stmt_check->bind_param("iii", $user_id, $p_id, $p_id);
            $stmt_check->execute();
            $check_res = $stmt_check->get_result()->fetch_assoc();

            if (!$check_res) {
                throw new Exception("Product not found.");
            }

            $stock = $check_res['stockQuantity'];
            $alreadyInCart = $check_res['alreadyInCart'];
            $product_name = $check_res['Product_name'];

           
            if ($build_ref === null && ($alreadyInCart + $quantity) > $stock) {
                throw new Exception("Insufficient stock for $product_name. You already have $alreadyInCart in cart and can only add " . ($stock - $alreadyInCart) . " more.");
            } elseif ($build_ref !== null && $quantity > $stock) {
                throw new Exception("Insufficient stock for $product_name.");
            }

            
            if ($build_ref === null) {
                
                $stmt = $conn->prepare("SELECT Cart_ID FROM cart WHERE User_ID = ? AND Product_ID = ? AND build_ref IS NULL");
                $stmt->bind_param("ii", $user_id, $p_id);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    $row = $result->fetch_assoc();
                    $cart_id = $row['Cart_ID'];
                    $action_stmt = $conn->prepare("UPDATE cart SET cartQuantity = cartQuantity + ? WHERE Cart_ID = ?");
                    $action_stmt->bind_param("ii", $quantity, $cart_id);
                } else {
                    $action_stmt = $conn->prepare("INSERT INTO cart (User_ID, Product_ID, cartQuantity, build_ref) VALUES (?, ?, ?, NULL)");
                    $action_stmt->bind_param("iii", $user_id, $p_id, $quantity);
                }
            } 
            else {
                
                $action_stmt = $conn->prepare("INSERT INTO cart (User_ID, Product_ID, cartQuantity, build_ref) VALUES (?, ?, ?, ?)");
                $action_stmt->bind_param("iiis", $user_id, $p_id, $quantity, $build_ref);
            }

            if (!$action_stmt->execute()) {
                throw new Exception("Database error: Failed to add item $p_id.");
            }
        }

        $conn->commit();
        header("Location: product_detail.php?id=$main_p_id&status=success");

    } catch (Exception $e) {
        $conn->rollback();
        header("Location: product_detail.php?id=$main_p_id&status=error&message=" . urlencode($e->getMessage()));
    }
    
    exit();
}
?>