<?php
session_start();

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

// لو الزول ما عامل لوق إن، رجّعو للـ Login
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$username = $_SESSION['username'];
$role = $_SESSION['role'];
?>

<!DOCTYPE html>
<html>
<head>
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
    <p>You are logged in as: <strong><?= strtoupper($role) ?></strong></p>
    <hr>
    
   <!-- <?php if(!isset($_SESSION['shift_id'])): ?>  -->
    <!-- <a href="start_shift.php" class="btn">Start Shift</a>  -->
     <!-- <?php else: ?>  -->
        <!-- <a href="end_shift.php" class="btn btn-danger">End Shift</a>  -->
    <!-- <?php endif; ?>  -->
    

    <a class="btn" href="products.php">📦 Manage Products</a>
    <a class="btn" href="sales.php">💵 New Sale</a>
    
    <?php if ($role == 'admin'): ?>
        <a class="btn" href="users.php">👤 Manage Users</a>
        <a class="btn" href="admin_dashboard.php">Admin Dashboard</a>

    <?php endif; ?>

    <a class="btn logout" href="logout.php">🚪 Logout</a>
</div>

</body>
</html>