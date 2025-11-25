<?php
session_start();
include "config.php";

if(!isset($_SESSION['id']) || $_SESSION['role'] != 'admin'){
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <style>
        * { box-sizing: border-box; margin:0; padding:0; }
        body { font-family: Arial, sans-serif; background:#f4f6f8; }
        header { background:#007bff; color:#fff; padding:20px 0; text-align:center; box-shadow:0 2px 6px rgba(0,0,0,0.1); }
        header h1 { font-size:28px; }
        .container { max-width:1200px; margin:30px auto; padding:0 20px; display:grid; grid-template-columns: repeat(auto-fit, minmax(250px,1fr)); gap:20px; }
        .card { background:#fff; padding:30px 20px; border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.1); text-align:center; transition: transform 0.2s, box-shadow 0.2s; }
        .card:hover { transform: translateY(-5px); box-shadow:0 8px 20px rgba(0,0,0,0.15); }
        .card h2 { font-size:20px; margin-bottom:15px; color:#333; }
        .card a { display:inline-block; margin-top:10px; padding:8px 15px; background:#007bff; color:#fff; border-radius:8px; text-decoration:none; transition:0.2s; }
        .card a:hover { background:#0056b3; }
        .logout { text-align:center; margin:40px 0; }
        .logout a { display:inline-block; padding:12px 30px; background:#dc3545; color:#fff; border-radius:8px; text-decoration:none; font-weight:bold; transition:0.2s; }
        .logout a:hover { background:#c82333; }
        @media(max-width:600px){ header h1 { font-size:22px; } .card h2 { font-size:18px; } }
    </style>
</head>
<body>

<header>
    <h1>Welcome, Admin <?php echo $_SESSION['username']; ?></h1>
</header>

<div class="container">
    <div class="card">
        <h2>ผู้ใช้งาน</h2>
        <a href="manage_users.php">จัดการผู้ใช้งาน</a>
    </div>
    <div class="card">
        <h2>สินค้า</h2>
        <a href="manage_products.php">จัดการสินค้า</a>
    </div>
    <div class="card">
        <h2>สถิติระบบ</h2>
        <a href="stats.php">ดูสถิติ</a>
    </div>
</div>

<div class="logout">
    <a href="logout.php">Logout</a>
</div>

</body>
</html>
