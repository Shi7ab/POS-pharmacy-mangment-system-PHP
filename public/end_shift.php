<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['shift_id'])) {
    die("No shift is currently active!");
}

$shift_id = $_SESSION['shift_id'];

// تحديث وقت النهاية
$stmt = $conn->prepare("UPDATE shifts SET end_time = NOW() WHERE id = ?");
$stmt->bind_param("i", $shift_id);
$stmt->execute();

unset($_SESSION['shift_id']);

header("Location: shift_report.php?id=shift_id");
exit;


// Shift report

 
$shift_id = $_GET['id'];

$q = $conn->query("
    SELECT s.*, u.username
    FROM shifts s
    JOIN users u ON s.user_id = u.id
    WHERE s.id = $shift_id
");

$data = $q->fetch_assoc();

// الفواتير داخل الشفت
$inv = $conn->query("
    SELECT invoices.invoice_number, invoices.date, sales.total_price
    FROM invoices
    JOIN sales ON sales.id = invoices.sale_id
    WHERE sales.shift_id = $shift_id
");
?>

<h2>Shift Report</h2>

<p><b>User:</b> <?= $data['username']; ?></p>
<p><b>Shift:</b> <?= ucfirst($data['shift_type']); ?></p>
<p><b>Start:</b> <?= $data['start_time']; ?></p>
<p><b>End:</b> <?= $data['end_time']; ?></p>
<p><b>Total Sales:</b> <?= $data['total_sales']; ?></p>
<p><b>Total Invoices:</b> <?= $data['total_invoices']; ?></p>

<h3>Invoices in this shift:</h3>
<table border="1">
    <tr>
        <th>Invoice Number</th>
        <th>Date</th>
        <th>Total</th>
    </tr>

    <?php while($row = $inv->fetch_assoc()): ?>
        <tr>
            <td><?= $row['invoice_number'] ?></td>
            <td><?= $row['date'] ?></td>
            <td><?= $row['total_price'] ?></td>
        </tr>
    <?php endwhile; ?>
</table>