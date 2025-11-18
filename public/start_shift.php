<?php
session_start();
if (!isset($_SESSION['user_id'])) die("Access denied!");

include_once "..//config/db.php";

$user_id = $_SESSION['user_id'];

// هل عنده شفت مفتوح؟
$active = $conn->query("
    SELECT * FROM shifts
    WHERE user_id = $user_id AND end_time IS NULL
")->fetch_assoc();

if ($active) {
    // عنده شفت مفتوح → امشي لي تقرير الشفت
    header("Location: shift_report.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'];
    $conn->query("INSERT INTO shifts (user_id, type) VALUES ($user_id, '$type')");
    header("Location: shift_report.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>start shift</title>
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
             cursor: pointer; border:none; padding: 6px 12px; border-radius: 4px; background: #007bff; color: white;
        }
        
        .form-box { margin-bottom: 20px; }
        select { padding: 8px; width: 200px; margin-right: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <a href="dashboard.php" class="btn">⬅ Back</a>
    <form method="POST">
        <h2>Start Shift</h2>
    
        <label>Select Shift:</label><br>
        <select name="shift_type" required>
            <option value="morning">Morning Shift</option>
            <option value="evening">Evening Shift</option>
        </select>
    
        <br><br>
        <button type="submit" class="btn">Start Shift</button>
    </form>
    </div>
</body>
</html>