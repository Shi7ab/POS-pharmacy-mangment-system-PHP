<?php
session_start();
require_once "../config/db.php";



// حماية الصفحة للادمن فقط
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    die("Access denied!");
}

// جلب إجمالي المبيعات وعدد الفواتير
$total_sales_result = $conn->query("SELECT SUM(total_price) AS total_sales, COUNT(*) AS total_invoices FROM sales");
$total = $total_sales_result->fetch_assoc();

// جلب كل المنتجات مع من باعها
$products_result = $conn->query("
    SELECT
        p.id, p.name, p.price, p.quantity,
        IFNULL(SUM(s.quantity),0) AS sold_quantity,
        IFNULL(SUM(s.total_price),0) AS sold_total
    FROM products p
    LEFT JOIN sales s ON p.id = s.product_id
    GROUP BY p.id
    ORDER BY p.name ASC
");

?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <style>
        body { font-family: Arial; background: #f5f5f5; }
        .container { width: 900px; margin: 50px auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px #ddd; }
        h2 { text-align: center; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        th, td { padding: 12px; border: 1px solid #ccc; text-align: center; }
        th { background: #007bff; color: white; }
        input[type=number], input[type=text], input[type=decimal] { width: 70px; padding: 5px; text-align: center; }
        button { padding: 6px 12px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; }
        .summary { margin-bottom: 30px; }
        a {background: rgba(149, 153, 152, 1); padding: 5px; color:black;}
    </style>
</head>
<body>

<div class="container">
    <h2>👑 Admin Dashboard</h2>

    <div class="summary">
        <p><strong>Total Sales: </strong>Egp <?= $total['total_sales'] ?></p>
        <p><strong>Total Invoices: </strong><?= $total['total_invoices'] ?></p>
        <!-- <p><strong>Date: </strong><?= $d = time(); echo $d ?></p> -->

    </div>

    <h3>Products & Sales</h3>
    <table>
        <tr>
            <th>Product</th>
            <th>Price (Egp)</th>
            <th>Quantity in Stock</th>
            <th>Sold Quantity</th>
            <th>Sold Total (Egp)</th>
            <th>Action</th>
        </tr>
        <?php while ($row = $products_result->fetch_assoc()): ?>
        <tr>
            <form method="POST" action="update_product.php">
                <td><?= $row['name'] ?></td>
                <td><input type="number" step="0.01" name="price" value="<?= $row['price'] ?>" required></td>
                <td><input type="number" name="quantity" value="<?= $row['quantity'] ?>" required></td>
                <td><?= $row['sold_quantity'] ?></td>
                <td><?= $row['sold_total'] ?></td>
                <td>
                    <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                    <button type="submit">Update</button>
                </td>
            </form>
        </tr>
        <?php endwhile; ?>
    </table>

    <a href="dashboard.php">⬅ Back to main dashboard</a>
    <button type="btn" onclick={print()}>Print report</button>
</div>
 
 <script>
   const print = ()=> window.print(); // اطبع الفاتورة مباشرة عند الفتح
</script>
</body>
</html>
