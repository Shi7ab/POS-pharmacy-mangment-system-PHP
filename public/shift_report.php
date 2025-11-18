<?php
include_once "../config/db.php";
session_start();

// تأكد أن المستخدم مسجل دخول
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// ===== 1) جلب الشفت المفتوح للكاشير =====
$sql_shift = "SELECT * FROM shifts WHERE user_id = ? AND end_time IS NULL ORDER BY id DESC LIMIT 1";
$stmt = $conn->prepare($sql_shift);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$shift = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$shift) {
    die("<h2 style='color:red'>❌ No active shift. Please open a shift first.</h2><a href='start_shift.php'>Open Shift</a>");
}

$shift_id = $shift['id'];
$shift_type = $shift['type'];
$start_time = $shift['start_time'];

// ===== 2) حساب إجمالي المبيعات وعدد الفواتير =====
$sql_summary = "SELECT SUM(total) AS total_sales, COUNT(*) AS invoice_count FROM sales WHERE user_id = ? AND shift_id = ?";
$stmt = $conn->prepare($sql_summary);
if(!$stmt){ die("Prepare failed: (" . $conn->errno . ") " . $conn->error); }
$stmt->bind_param("ii", $user_id, $shift_id);
$stmt->execute();
$summary = $stmt->get_result()->fetch_assoc();
$stmt->close();

$total_sales = $summary['total_sales'] ?? 0;
$invoice_count = $summary['invoice_count'] ?? 0;

// ===== 3) جلب تفاصيل الفواتير =====
$sql_invoices = "SELECT id, total, created_at FROM sales WHERE user_id = ? AND shift_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql_invoices);
if(!$stmt){ die("Prepare failed: (" . $conn->errno . ") " . $conn->error); }
$stmt->bind_param("ii", $user_id, $shift_id);
$stmt->execute();
$invoices = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ===== 4) إغلاق الشفت =====
if (isset($_POST['close_shift'])) {
    $sql_close = "UPDATE shifts SET end_time = NOW(), total_sales = ?, invoice_count = ? WHERE id = ?";
    $stmt = $conn->prepare($sql_close);
    $stmt->bind_param("dii", $total_sales, $invoice_count, $shift_id);
    $stmt->execute();
    $stmt->close();

    
   
    // echo "<h2>✔ Shift closed successfully!</h2><a href='dashboard.php'>Back to Dashboard</a>";
     header("Location:close_shift.php");

    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Shift Report</title>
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
             cursor: pointer; padding: 6px 12px; border-radius: 4px; background: #007bff; color: white;
        }
        .back { background: #555; }
        .form-box { margin-bottom: 20px; }
        input { padding: 8px; width: 200px; margin-right: 10px; }
    </style>
</head>
<body>
<div class="container">
<h1>Shift Report</h1>
<a href='dashboard.php' class="btn back">⬅ Back</a>

<div class='form-box '>
    <h2>Cashier: <?= htmlspecialchars($username) ?></h2>
    <p><b>Shift Type:</b> <?= ucfirst($shift_type) ?></p>
    <p><b>Start Time:</b> <?= $start_time ?></p>
</div>

<div class='form-box'>
    <h2>Summary</h2>
    <p><b>Total Sales:</b> <?= number_format($total_sales,2) ?> SDG</p>
    <p><b>Invoice Count:</b> <?= $invoice_count ?></p>
</div>

<div class='box'>
    <h2>Invoices</h2>
    <table>
        <tr>
            <th>Invoice ID</th>
            <th>Total</th>
            <th>Date</th>
        </tr>
        <?php if($invoices): ?>
            <?php foreach($invoices as $inv): ?>
                <tr>
                    <td><?= $inv['id'] ?></td>
                    <td><?= number_format($inv['total'],2) ?> SDG</td>
                    <td><?= $inv['created_at'] ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan='3'>No invoices for this shift.</td></tr>
        <?php endif; ?>
    </table>
</div>

<div class='box'>
    <form method='POST'>
        <button type='submit' name='close_shift' class='btn'>Close Shift</button>
    </form>
</div>
</div>
</body>
</html>

