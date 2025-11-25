<?php
session_start();
include "config.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $stmt = $connect->prepare("SELECT id, password, role FROM users WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($id, $hashed_password, $role);
    
    if ($stmt->num_rows == 1) {
        $stmt->fetch();
        if (password_verify($password, $hashed_password)) {
            $_SESSION['id'] = $id;
            $_SESSION['username'] = $username;
            $_SESSION['role'] = $role;

            if ($role == 'admin') {
                header("Location: admin_dashboard.php");
            } elseif ($role == 'employee') {
                header("Location: employee_dashboard.php");
            } else {
                header("Location: user_dashboard.php");
            }
            exit();
        } else {
            $message = "รหัสผ่านไม่ถูกต้อง";
        }
    } else {
        $message = "ไม่มีผู้ใช้นี้ในระบบ";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>Login</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap');

* { box-sizing: border-box; margin:0; padding:0; }
body {
    font-family: 'Roboto', sans-serif;
    background: linear-gradient(135deg, #6BC1FF, #3A8DFF);
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
}
.login-box {
    background:#fff;
    padding:40px 30px;
    border-radius:12px;
    box-shadow:0 8px 20px rgba(0,0,0,0.25);
    width:350px;
    text-align:center;
}
.login-box h2 {
    margin-bottom:25px;
    color:#333;
}
.input-group {
    position: relative;
    margin:15px 0;
}
.input-group input {
    width:100%;
    padding:12px 40px 12px 12px;
    border-radius:8px;
    border:1px solid #ccc;
    outline:none;
    transition:0.3s;
}
.input-group input:focus {
    border-color:#3A8DFF;
    box-shadow:0 0 5px rgba(58,141,255,0.5);
}
.input-group i {
    position:absolute;
    right:10px;
    top:50%;
    transform:translateY(-50%);
    color:#999;
}
button {
    width:100%;
    padding:12px;
    background:#3A8DFF;
    color:#fff;
    border:none;
    border-radius:8px;
    font-weight:500;
    cursor:pointer;
    transition:0.3s;
    margin-top:10px;
}
button:hover {
    background:#2874D8;
}
.message {
    color:red;
    margin-bottom:10px;
    font-weight:500;
}
a {
    text-decoration:none;
    color:#3A8DFF;
    display:block;
    margin-top:15px;
    transition:0.3s;
}
a:hover {
    color:#1E5CB3;
}
</style>
</head>
<body>
<div class="login-box">
    <h2>เข้าสู่ระบบ</h2>
    <?php if($message) echo "<p class='message'>$message</p>"; ?>
    <form method="POST">
        <div class="input-group">
            <input type="text" name="username" placeholder="Username" required>
            <i class="fas fa-user"></i>
        </div>
        <div class="input-group">
            <input type="password" name="password" placeholder="Password" required>
            <i class="fas fa-lock"></i>
        </div>
        <button type="submit">Login</button>
    </form>
    <a href="register.php">สมัครสมาชิก</a>
</div>
<!-- Font Awesome for icons -->
<script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
</body>
</html>
