<?php
session_start();
include "database.php";

if (!isset($_SESSION['User_ID'])) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id'])) {

    $product_id = intval($_GET['id']);
    $user_id = $_SESSION['User_ID'];

    $sql = "DELETE FROM cart WHERE Product_ID=? AND User_ID=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $product_id, $user_id);

    if ($stmt->execute()) {
        header("Location: cart.php");
        exit();
    } else {
        echo "<script>alert('Error removing item'); window.location='cart.php';</script>";
    }

    $stmt->close();

} else {
    header("Location: cart.php");
    exit();
}
?>