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

// حماية الصفحة (Admin فقط)

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit;
}

$error = "";

// إضافة مستخدم جديد
if (isset($_POST['add_user'])) {
    $name = $_POST['name'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $role = $_POST['role'];

    // تشفير الباسورد
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    // تحقق لو username موجود
    $check = $conn->prepare("SELECT * FROM users WHERE username=?");
    $check->bind_param("s", $username);
    $check->execute();
    $res = $check->get_result();

    if ($res->num_rows > 0) {
        $error = "Username already exists!";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (name, username, password, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $username, $hashed, $role);
        $stmt->execute();
    }
}

// حذف مستخدم
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM users WHERE id=$id");
}

// جلب كل المستخدمين
$users_result = $conn->query("SELECT * FROM users ORDER BY id DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Users Management</title>
    <style>
        body { font-family: Arial; background: #f5f5f5; }
        .container { width: 800px; margin: 30px auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px #ddd; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; border: 1px solid #ccc; text-align: center; }
        th { background: #007bff; color: white; }
        input, select { padding: 8px; margin: 5px; }
        .btn { padding: 6px 12px; border-radius: 4px; color: white; text-decoration: none; }
        .add { background: green; }
        .del { background: red; }
        .back { background: #555; color: white; text-decoration: none; padding: 8px 12px; border-radius: 5px; display: inline-block; margin-bottom: 10px; }
        .error { color: red; }
    </style>
</head>
<body>

<div class="container">
    <h2>👤 Manage Users</h2>
    <a class="back" href="dashboard.php">⬅ Back</a>

    <?php if ($error) echo "<p class='error'>$error</p>"; ?>

    <div class="form-box">
        <h3>➕ Add New User</h3>
        <form method="POST">
            <input type="text" name="name" placeholder="Full Name" required>
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <select name="role" required>
                <option value="admin">Admin</option>
                <option value="cashier">Cashier</option>
            </select>
            <button class="btn add" name="add_user">Add User</button>
        </form>
    </div>

    <table>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Username</th>
            <th>Role</th>
            <th>Action</th>
        </tr>

        <?php while ($row = $users_result->fetch_assoc()): ?>
        <tr>
            <td><?= $row['id'] ?></td>
            <td><?= $row['name'] ?></td>
            <td><?= $row['username'] ?></td>
            <td><?= $row['role'] ?></td>
            <td>
                <?php if ($row['id'] != $_SESSION['user_id']): ?>
                <a class="btn del" href="?delete=<?= $row['id'] ?>" onclick="return confirm('Delete this user?')">Delete</a>
                <?php else: ?>
                -
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>

</div>
</body>
</html>