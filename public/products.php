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

// حماية — الكاشير ممكن يشوف المنتجات فقط، لكن ما يعدّل
$role = $_SESSION['role'] ?? '';
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// إضافة منتج جديد
if (isset($_POST['add_product']) && $role == 'admin') {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $qty = $_POST['quantity'];
    $exp = $_POST['expiry_date'];

    $stmt = $conn->prepare("INSERT INTO products (name, price, quantity, expiry_date) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sdis", $name, $price, $qty, $exp);
    $stmt->execute();
}

// حذف منتج
if (isset($_GET['delete']) && $role == 'admin') {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM products WHERE id = $id");
}

// جلب كل المنتجات
$result = $conn->query("SELECT * FROM products ORDER BY id DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Products</title>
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
            text-decoration: none; padding: 6px 12px; border-radius: 4px; color: white;
        }
        .add { background: green; }
        .del { background: red; }
        .back { background: #555; }
        .form-box { margin-bottom: 20px; }
        input { padding: 8px; width: 200px; margin-right: 10px; }
    </style>
</head>
<body>

<div class="container">

    <h2>📦 Manage Products</h2>
    <a class="btn back" href="dashboard.php">⬅ Back</a>

    <?php if ($role == 'admin'): ?>
    <div class="form-box">
        <h3>➕ Add New Product</h3>
        <form method="POST">
            <input type="text" name="name" placeholder="Product name" required>
            <input type="number" step="0.01" name="price" placeholder="Price" required>
            <input type="number" name="quantity" placeholder="Quantity" required>
            <input type="date" name="expiry_date" required>
            <button class="btn add" name="add_product">Add</button>
        </form>
    </div>
    <?php endif; ?>

    <table>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Price (Egp)</th>
            <th>Quantity</th>
            <th>Expiry Date</th>
            <?php if ($role == 'admin'): ?>
                <th>Action</th>
            <?php endif; ?>
        </tr>

        <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?= $row['id'] ?></td>
            <td><?= $row['name'] ?></td>
            <td><?= $row['price'] ?></td>
            <td><?= $row['quantity'] ?></td>
            <td><?= $row['expiry_date'] ?></td>

            <?php if ($role == 'admin'): ?>
            <td>
                <a class="btn del" href="?delete=<?= $row['id'] ?>" onclick="return confirm('Delete this product?')">Delete</a>
            </td>
            <?php endif; ?>
        </tr>
        <?php endwhile; ?>

    </table>

</div>

</body>
</html>
