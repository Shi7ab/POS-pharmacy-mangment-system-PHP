<?php
session_start();
include_once "../config/db.php";

// Session timeout check
$timeout = 900;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}
$_SESSION['last_activity'] = time();

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 1️⃣ Get current open shift
$sql_shift = "SELECT * FROM shifts WHERE user_id = ? AND status = 'open' ORDER BY id DESC LIMIT 1";
$stmt = $conn->prepare($sql_shift);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$shift = $stmt->get_result()->fetch_assoc();

if (!$shift) {
     header("Location:close_shift.php");
    exit();
}

$shift_id = $shift['id'];

// 2️⃣ Get sales summary for this shift
$sql_sum = "SELECT
                COALESCE(SUM(total), 0) AS total_sales,
                COUNT(*) AS invoice_count
            FROM sales
            WHERE shift_id = ?";
$stmt2 = $conn->prepare($sql_sum);
$stmt2->bind_param("i", $shift_id);
$stmt2->execute();
$summary = $stmt2->get_result()->fetch_assoc();

$total_sales = $summary['total_sales'];
$invoice_count = $summary['invoice_count'];

// 3️⃣ Close the shift (update shift record)
$sql_close = "UPDATE shifts
              SET end_time = NOW(),
                  total_sales = ?,
                  invoice_count = ?,
                  status = 'closed'
              WHERE id = ?";
$stmt3 = $conn->prepare($sql_close);
$stmt3->bind_param("dii", $total_sales, $invoice_count, $shift_id);
$stmt3->execute();

// 4️⃣ Redirect to final shift report
header("Location: shift_report.php?id=" . $shift_id);
exit();

?>