<?php
include_once "../config/db.php";
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$error = '';


$sql_shift = "SELECT * FROM shifts WHERE user_id = ?  LIMIT 1";
$stmt = $conn->prepare($sql_shift);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result_shift = $stmt->get_result();

$shift_open = $result_shift->num_rows > 1;
 

echo $shift_open;
if ($shift_open) {
    # code...
    header("Location:shift_report.php=$shift_id");
    exit;
}else{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $shift_type = $_POST['shift_type'] ?? '';
    if ($shift_type !== 'Morning' && $shift_type !== 'Evening') {
        $error = "اختيار الشفت غير صالح.";
    } else {
        $start_time = date("Y-m-d H:i:s");

        $sql = "INSERT INTO shifts (user_id, type, start_time, end_time, total_sales, invoice_count) VALUES (?, ?, ?, NULL, 0, 0)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) die("Prepare failed: " . $conn->error);

        $stmt->bind_param("iss", $user_id, $shift_type, $start_time);

        if ($stmt->execute()) {
            $shift_id = $stmt->insert_id;
            header("Location: shift_report.php?shift_id=$shift_id");
            exit;
        } else {
            $error = "Execute failed: " . $stmt->error;
        }
    }
}
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Start Shift</title>
    <style>
        body{font-family: Arial; padding:20px; direction: rtl;}
        .form-box{max-width:300px;margin:auto;border:1px solid #ccc;padding:20px;border-radius:6px;background:#f9f9f9;}
        label, select, button{display:block;width:100%;margin-bottom:10px;}
        button{padding:10px;background:#007bff;color:#fff;border:none;border-radius:4px;cursor:pointer;}
        .error{color:red;}
    </style>
</head>
<body>

 

<div class="form-box">
    <?php if($error) echo "<p class='error'>$error</p>"; ?>
    <form method="POST">
        <label>نوع الشفت:</label>
        <select name="shift_type" required>
            <option value="">اختر النوع</option>
            <option value="Morning">Morning</option>
            <option value="Evening">Evening</option>
        </select>
        <button type="submit">ابدأ الشفت</button>
    </form>
</div>

</body>
</html>
