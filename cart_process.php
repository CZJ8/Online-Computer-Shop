<?php
session_start();
include "database.php";


if (!isset($_SESSION['User_ID'])) {
    
    header("Location: login.php?status=login_required");
    exit();
}

$user_id = intval($_SESSION['User_ID']);

if ($_SERVER["REQUEST_METHOD"] == "POST") {

   
    $is_full_build = (isset($_POST['is_full_build']) && $_POST['is_full_build'] === 'Yes');
    
    $build_ref = null;
    if ($is_full_build) {
        $build_ref = !empty($_POST['build_ref']) ? mysqli_real_escape_string($conn, $_POST['build_ref']) : "BUILD-" . date("Ymd") . "-" . strtoupper(substr(uniqid(), -4));
    }


    $parts_to_add = [
        'build_cpu_id', 
        'build_motherboard_id', 
        'build_memory_id', 
        'build_gpu_id', 
        'build_cooler_id', 
        'build_storage_id', 
        'build_case_id', 
        'build_psu_id',
        'build_os_id'
    ];

   
    $conn->begin_transaction();

    try {
        foreach ($parts_to_add as $part_name) {
            if (!empty($_POST[$part_name])) {
                $product_id = intval($_POST[$part_name]);

                if ($build_ref) {
                    $check_sql = "SELECT Cart_ID FROM cart WHERE User_ID = ? AND Product_ID = ? AND build_ref = ?";
                    $stmt = $conn->prepare($check_sql);
                    $stmt->bind_param("iis", $user_id, $product_id, $build_ref);
                } else {
                    $check_sql = "SELECT Cart_ID FROM cart WHERE User_ID = ? AND Product_ID = ? AND build_ref IS NULL";
                    $stmt = $conn->prepare($check_sql);
                    $stmt->bind_param("ii", $user_id, $product_id);
                }
                
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    $row = $result->fetch_assoc();
                    $update_sql = "UPDATE cart SET cartQuantity = cartQuantity + 1 WHERE Cart_ID = ?";
                    $stmt_up = $conn->prepare($update_sql);
                    $stmt_up->bind_param("i", $row['Cart_ID']);
                    $stmt_up->execute();
                } else {
                    $insert_sql = "INSERT INTO cart (User_ID, Product_ID, cartQuantity, build_ref) VALUES (?, ?, 1, ?)";
                    $stmt_in = $conn->prepare($insert_sql);
                    $stmt_in->bind_param("iis", $user_id, $product_id, $build_ref);
                    $stmt_in->execute();
                }
            }
        }

    
        $conn->commit();
        header("Location: cart.php?status=build_success");

    } catch (Exception $e) {
        $conn->rollback();
        header("Location: pc_builder.php?status=error");
    }
    exit();

} else {
    header("Location: pc_builder.php");
    exit();
}
?>