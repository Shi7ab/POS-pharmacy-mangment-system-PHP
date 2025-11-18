<?php
session_start();
require_once "../config/db.php";

// حماية الصفحة للادمن فقط
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    die("Access denied!");
}

if (isset($_POST['product_id'], $_POST['price'], $_POST['quantity'])) {
    $id = (int)$_POST['product_id'];
    $price = (float)$_POST['price'];
    $quantity = (int)$_POST['quantity'];

    $stmt = $conn->prepare("UPDATE products SET price=?, quantity=? WHERE id=?");
    $stmt->bind_param("dii", $price, $quantity, $id);
    $stmt->execute();

    header("Location: admin_dashboard.php");
    exit;
} else {
    die("Invalid request!");
}
?>