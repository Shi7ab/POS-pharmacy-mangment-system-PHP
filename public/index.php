<?php
 session_start();
require_once "../config/db.php";

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    // $password = hash('crypt(snkc84tvb9,f? , $_POST['password']);
    $password =  $_POST['password'];
    // $hashed = password_hash($password, PASSWORD_DEFAULT);

    $query = "SELECT * FROM users WHERE username = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
            
        if (password_verify($password, $user['password'])) {

            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];
            $_SESSION['last_activity'] = time();

            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Wrong password!";
        }
    } else {
        $error = "User not found!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <style>
        body { font-family: Arial; background: #f5f5f5; }
        .box {
            width: 300px; margin: 100px auto; padding: 20px;
            background: #fff; border-radius: 8px; text-align: center;
            box-shadow: 0 0 10px #ddd;
        }
        input { width: 90%; padding: 10px; margin: 10px 0; }
        button { padding: 10px 20px; cursor: pointer; background: #6e90fdff; width: 100%; color: #eff;border:none; }
        .error { color: red; }
    </style>
</head>
<body>

<div class="box">
    <h2>Login</h2>
   
    <?php if ($error): ?>
        <p class="error"><?= $error ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="text" name="username" placeholder="Username" required><br>
        <input type="password" name="password" placeholder="Password" required><br>
        <button type="submit">Login</button>
    </form>
</div>

</body>
</html>


<!--
--admin login--
username = "admin";
password = "123456";
role = "admin";

--cashier--
username = "ahmed";
password = "111111";
role = "cashier";
-->