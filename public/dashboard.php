<?php
session_start();
include_once "../config/db.php";

$timeout_duration = 1000;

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



if(!isset($_SESSION['user_id'])){
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// تحقق من وجود شفت مفتوح
$sql_shift = "SELECT * FROM shifts WHERE user_id = ?  ORDER BY start_time DESC LIMIT 1";
$stmt = $conn->prepare($sql_shift);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result_shift = $stmt->get_result();

$shift_open = false;
$shift_type = '';
$shift_id = '';
if($result_shift->num_rows > 0){
    $shift_open = true;
    $shift = $result_shift->fetch_assoc();
    $shift_type = $shift['type']; // لو عندك عمود shift_type (morning/evening)
    $shift_id = $shift['id'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>
      <style>
        body {
            font-family: Arial;
            background: #f5f5f5;
        }

        .container {
            width: 700px;
            margin: 70px auto;
            background: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 10px #ddd;
            text-align: center;
        }

        h1 {
            margin-bottom: 10px;
        }

        .btn {
            display: block;
            margin: 15px auto;
            padding: 12px 20px;
            width: 60%;
            text-decoration: none;
            background: #007bff;
            color: white;
            border-radius: 5px;
        }

        .btn:hover {
            background: #0056b3;
        }

        .logout {
            background: red;
        }
    </style>
</head>
<body>
    
    <div class="container">
        <h1>Welcome, <?= $username ?> 👋</h1>
        <?php if($shift_open): ?>
            <p>You have an open shift: <strong><?= htmlspecialchars($shift_type) ?></strong></p>
            <a href="shift_report.php?shift_id=<?= htmlspecialchars($shift_id) ?>" class="btn btn-primary">View Shift Report🖼️</a>
        <?php else: ?>
            <a href="start_shift.php" class="btn btn-success">Start Shift</a>
        <?php endif; ?>

        <!-- باقي الـ buttons -->
        <a href="sales.php" class="btn btn-info">Sales🎈</a>
        <a href="products.php" class="btn btn-warning">Products🚀</a>
        <?php if($_SESSION['role'] === 'admin'): ?>
            <a href="users.php" class="btn btn-danger">Mange Users👨‍💼</a>
            <a href="admin_dashboard.php" class="btn btn-danger">Admin Dashboard🥷</a>
        <?php endif; ?>
        <a href="logout.php" class=" btn logout">Logout</a>
    </div>
</body>
</html>

