<?php
session_start();
require_once "../config/db.php";

$timeout_duration = 1800;

if (isset($_SESSION['last_activity'])) {
    # code...
    $elapsed_time = time() - $_SESSION['last_activity'];
    if ($elapsed_time > $timeout_duration) {
        # code...
        session_unset();
        session_destroy();
        header('location:index.php');
        exit();
    }
}
$_SESSION['last_activity'] = time();
 

// تأكد من وجود sale_id
if (!isset($_GET['sale_id'])) {
    die("Invoice not found for this sale.");
}

$sale_id = (int)$_GET['sale_id'];

// جلب بيانات البيع من جدول sales وربطها بالمنتج واليوزر
$sale = $conn->query("
    SELECT s.id, s.quantity, s.total_price, s.total, s.created_at,
           p.name AS product_name,
           u.username AS sold_by
    FROM sales s
    JOIN products p ON s.product_id = p.id
    JOIN users u ON s.sold_by = u.id
    WHERE s.id = $sale_id
")->fetch_assoc();

if (!$sale) {
    die("Invoice not found for this sale.");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Invoice #<?= $sale['id'] ?></title>
    <style>
        body { font-family: Arial; padding: 20px; }
        .invoice-box { border: 1px solid #ddd; padding: 20px; max-width: 600px; margin: auto; }
        h1 { text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background: #f5f5f5; }
        .total { font-weight: bold; }
        .btn { margin-top: 20px; padding: 10px 20px; background: black; color: white; border: none; cursor: pointer; border-radius: 5px; }
        .btn:hover { background: #333; }
        a{text_decoration:none;}
    </style>
</head>
<body>

<div class="invoice-box">
    <h1>Invoice #<?= $sale['id'] ?></h1>
   
    <table>
        <tr>
            <th>Product</th>
            <th>Quantity</th>
            <th>Price</th>
            <th>Total</th>
        </tr>
        <tr>
            <td><?= htmlspecialchars($sale['product_name']) ?></td>
            <td><?= $sale['quantity'] ?></td>
            <td><?= number_format($sale['total_price'],2) ?> SDG</td>
            <td><?= number_format($sale['total'],2) ?> SDG</td>
        </tr>
        <tr>
            <td colspan="3" class="total">Grand Total</td>
            <td class="total"><?= number_format($sale['total'],2) ?> SDG</td>
        </tr>
    </table>
   
    <p><strong>Sold By:</strong> <?= htmlspecialchars($sale['sold_by']) ?></p>
    <p><strong>Date:</strong> <?= $sale['created_at'] ?></p>

    <button class="btn" onclick="window.print()">Print Invoice</button>
    <a class="btn" href="sales.php">🔄 New Sale</a>
</div>

</body>
</html>