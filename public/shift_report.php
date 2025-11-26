<?php
session_start();
include_once "../config/db.php";

// =========================
// Session timeout (15 min)
// =========================
$timeout = 900;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}
$_SESSION['last_activity'] = time();

// =========================
// Check login
// =========================
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
 

// =====================================================
// 1) GET OPEN SHIFT FOR THIS USER
// =====================================================
$sql_shift = "
    SELECT * FROM shifts
    WHERE user_id = ? AND status = 'open'
    ORDER BY id DESC
    LIMIT 1
";
$stmt = $conn->prepare($sql_shift);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$shift = $stmt->get_result()->fetch_assoc();

if (!$shift) {
    header("Location:start_shift.php");
    exit();
}

$shift_id = $shift['id'];


// =====================================================
// 2) CALCULATE SUMMARY FROM SALES TABLE
// =====================================================
$sql_summary = "
    SELECT
        SUM(total) AS total_sales,
        COUNT(*) AS total_invoices,
        sold_by
    FROM sales
    WHERE shift_id = ?
";
$stmt2 = $conn->prepare($sql_summary);
$stmt2->bind_param("i", $shift_id);
$stmt2->execute();
$summary = $stmt2->get_result()->fetch_assoc();

$total_sales = $summary['total_sales'] ?? 0;
$total_invoices = $summary['total_invoices'] ?? 0;
 

$username = $_SESSION['username'];

// =====================================================
// 3) GET ALL SALES (INVOICES) IN THIS SHIFT
// =====================================================
$sql_sales = "
    SELECT id, product_id, quantity, total_price, sold_by, created_at
    FROM sales
    WHERE shift_id = ?
    ORDER BY id DESC
";
$stmt3 = $conn->prepare($sql_sales);
$stmt3->bind_param("i", $shift_id);
$stmt3->execute();
$sales = $stmt3->get_result();

?>

<!DOCTYPE html>
<html>
<head>
    <title>Shift Report</title>
    <style>
        body { font-family: Arial; background:#f4f4f4; padding:20px; }
        .box { background:white; padding:20px; border-radius:8px; margin-bottom:20px; }
        table { width:100%; border-collapse: collapse; margin-top:10px; }
        th, td { border:1px solid #ccc; padding:10px; text-align:left; }
        th { background:#eee; }
        .btn {
            cursor: pointer; text-decoration:none; padding: 6px 14px; border:none; border-radius: 4px; background: #007bff; color: white;
        }
        .back { background: #555;  }
    </style>
</head>
<body>

<div class="box">
    <h2>Shift Report</h2>
    <a href="dashboard.php" class="btn back">⬅ Back</a>
    <p><strong>cashier name:</strong> <?php echo $username; ?></p>
    <p><strong>Shift ID:</strong> <?php echo $shift_id; ?></p>
    <p><strong>Shift Type:</strong> <?php echo $shift['type']; ?></p>
    <p><strong>Start Time:</strong> <?php echo $shift['start_time']; ?></p>
    <p><strong>Status:</strong> <?php echo $shift['status']; ?></p>
</div>

<div class="box">
    <h3>Summary</h3>
    <p><strong>Total Sales:</strong> <?php echo $total_sales; ?></p>
    <p><strong>Total Invoices:</strong> <?php echo $total_invoices; ?></p>
</div>

<div class="box">
    <h3>Invoices in This Shift</h3>

    <table>
        <tr>
            <th>Invoice ID</th>
            <th>Product ID</th>
            <th>Qty</th>
            <th>Total</th>
            <th>Sold By</th>
            <th>Date</th>
        </tr>

        <?php while ($row = $sales->fetch_assoc()): ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo $row['product_id']; ?></td>
                <td><?php echo $row['quantity']; ?></td>
                <td><?php echo $row['total_price']; ?></td>
                <td><?php echo $row['sold_by']; ?></td>
                <td><?php echo $row['created_at']; ?></td>
            </tr>
        <?php endwhile; ?>

    </table> <br>
    <a href="end_shift.php" class='btn'>close shift</a>
</div>

</body>
</html>