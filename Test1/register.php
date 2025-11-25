<?php
session_start();
include "config.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $role = $_POST['role']; // รับ role จากฟอร์ม

    // ตรวจสอบ username ซ้ำ
    $stmt = $connect->prepare("SELECT id FROM users WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if($stmt->num_rows > 0){
        $message = "Username นี้ถูกใช้แล้ว";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt2 = $connect->prepare("INSERT INTO users(username,password,role) VALUES(?,?,?)");
        $stmt2->bind_param("sss", $username, $hashed_password, $role);
        if($stmt2->execute()){
            $message = "สมัครสมาชิกสำเร็จ! <a href='login.php'>Login</a>";
        } else {
            $message = "เกิดข้อผิดพลาด";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Register</title>
    <style>
        body { font-family: Arial; background: #f4f4f4; display:flex; justify-content:center; align-items:center; height:100vh; }
        .register-box { background:#fff; padding:30px; border-radius:8px; box-shadow:0 0 10px rgba(0,0,0,0.2); width:300px; }
        input, select { width:100%; padding:10px; margin:5px 0; border:1px solid #ccc; border-radius:5px; }
        button { width:100%; padding:10px; background:#007bff; color:#fff; border:none; border-radius:5px; cursor:pointer; }
        .message { color:red; }
        a { text-decoration:none; color:#007bff; display:block; margin-top:10px; text-align:center;}
    </style>
</head>
<body>
<div class="register-box">
    <h2>Register</h2>
    <?php if($message) echo "<p class='message'>$message</p>"; ?>
    <form method="POST">
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <select name="role" required>
            <option value="">เลือกสิทธิ์</option>
            <option value="admin">Admin</option>
            <option value="user">User</option>
            <option value="customer">Customer</option>
            <option value="employee">Employee</option>
        </select>
        <button type="submit">สมัครสมาชิก</button>
    </form>
    <a href="login.php">Login</a>
</div>
</body>
</html>
