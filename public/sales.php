<?php
include_once "../config/db.php";
session_start();

// تأكد من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
// إضافة عملية بيع جديدة
if (isset($_POST['add_sale'])) {
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $quantity   = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    $shift_id   = isset($_POST['shift_id']) ? (int)$_POST['shift_id'] : 0;

    if($product_id <= 0 || $shift_id <= 0){
        die("Invalid product or shift selection.");
    }

    // جلب سعر المنتج
    $result = $conn->query("SELECT price FROM products WHERE id = $product_id")->fetch_assoc();
    if (!$result) die("Product not found");

    $price = (float)$result['price'];
    $total = $price * $quantity;

    // إدخال البيع
    $conn->query("INSERT INTO sales (sold_by, shift_id, product_id, quantity, total_price, total, created_at)
                  VALUES ($user_id, $shift_id, $product_id, $quantity, $price, $total, NOW())");

    $sale_id = $conn->insert_id;
    // header("Location: sales.php?success=1");
    header("Location: invoice.php?sale_id=$sale_id");

    // ===============================
    // INSERT INTO invoices
    // ===============================
    $invoice_sql = "INSERT INTO invoices (sale_id, total_amount, created_at, user_id, shift_id)
                    VALUES (?, ?, NOW(), ?, ?)";
    $invoice_stmt = $conn->prepare($invoice_sql);
    $invoice_stmt->bind_param("idii", $sale_id, $total_price, $user_id, $shift_id);

    if (!$invoice_stmt->execute()) {
        echo "Invoice Error: " . $invoice_stmt->error;
        exit();
    };

    exit();
}

// جلب كل المبيعات
$sales = $conn->query("
    SELECT s.id, p.name AS product_name, s.quantity, s.total_price, s.total, s.created_at, u.username AS sold_by
    FROM sales s
    JOIN products p ON s.product_id = p.id
    JOIN users u ON s.sold_by = u.id
    ORDER BY s.created_at DESC
")->fetch_all(MYSQLI_ASSOC);
 


?>

<!DOCTYPE html>
<html>
<head>
    <title>Sales Page</title>
    <style>
           body { font-family: Arial; background: #f5f5f5; }
        .container {
            width: 900px; margin: 30px auto; background: #fff;
            padding: 20px; border-radius: 8px; box-shadow: 0 0 10px #ddd;
        }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; border: 1px solid #ccc; text-align: center; }
        th { background: #007bff; color: white; }
        .btn {
             cursor: pointer; padding: 6px 14px; border:none; border-radius: 4px; background: #007bff; color: white;
        }
        .btn:hover{
            background:none;
            border:1px solid #111;
            color:#007bff;;
        }
        .add { background: green; }
        .del { background: red; }
        .back { background: #555; text-decoration:none; }
        .form-box { margin-bottom: 20px; }
       select, option,input{padding: 6px 14px;margin-bottom: 2px; width:200px;font-size:11pt;}
         
    </style>
</head>
<body>
 <div class="container">
<h1>Sales</h1>
<a href="dashboard.php" class="btn back">⬅ Back</a>
<div class="form-box">
    <h2>Add Sale</h2>
    <form method="POST" action="add_sale.php">
        <label>Product:</label>
        <select name="product_id" required>
            <?php
            $products = $conn->query("SELECT id, name FROM products");
            while ($p = $products->fetch_assoc()) {
                $s = $sale;
                echo "<option value='".$p['id']."'>".$p['name']."</option>";
            }
            ?>
        </select><br><br>

        <label>Quantity:</label>
        <input type="number" name="quantity" min="1" value="1" required><br><br>

        <label>Shift:</label>
        <select name="shift_id" required>
            <?php
            $shifts = $conn->query("SELECT id, type FROM shifts WHERE end_time IS NULL");
            while ($s = $shifts->fetch_assoc()) {
                echo "<option value='".$s['id']."'>".$s['type']."</option>";
            }
            ?>
        </select><br><br>

        <button type="submit" name="add_sale" class="btn">Add Sale</button>
    </form>
</div>
</div>

<?php if ($role == 'admin'): ?>
<h2>All Sales</h2>
<table>
    <tr>
        <th>ID</th>
        <th>Product</th>
        <th>Quantity</th>
        <th>Price</th>
        <th>Total</th>
        <th>Sold By</th>
        <th>Date</th>
    </tr>
    <?php if($sales): ?>
        <?php foreach($sales as $sale): ?>
            <tr>
                <td><?= $sale['id'] ?></td>
                <td><?= htmlspecialchars($sale['product_name']) ?></td>
                <td><?= $sale['quantity'] ?></td>
                <td><?= number_format($sale['total_price'],2) ?> Egp</td>
                <td><?= number_format($sale['total'],2) ?> Egp</td>
                <td><?= htmlspecialchars($sale['sold_by']) ?></td>
                <td><?= $sale['created_at'] ?></td>
            </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr><td colspan="7">No sales found.</td></tr>
    <?php endif; ?>
</table>
 <?php endif; ?>
</body>
</html>