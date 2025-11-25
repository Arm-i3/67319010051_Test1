<?php
session_start();
include "config.php";

if(!isset($_SESSION['id']) || $_SESSION['role'] != 'admin'){
    header("Location: login.php");
    exit();
}

// จำนวนผู้ใช้แยกตาม role
$roles = ['admin','user','customer','employee'];
$user_count = [];
foreach($roles as $role){
    $stmt = $connect->prepare("SELECT COUNT(*) FROM users WHERE role=?");
    $stmt->bind_param("s", $role);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    $user_count[$role] = $count;
    $stmt->close();
}

// จำนวนสินค้า
$result = $connect->query("SELECT COUNT(*) AS total_products, SUM(stock) AS total_stock FROM products");
$row = $result->fetch_assoc();
$total_products = $row['total_products'];
$total_stock = $row['total_stock'];

// สามารถต่อยอด เพิ่มสถิติอื่น ๆ เช่น ยอดขาย, คำสั่งซื้อ
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>สถิติระบบ</title>
    <style>
        * { box-sizing: border-box; margin:0; padding:0; }
        body { font-family: Arial, sans-serif; background:#f4f6f8; }
        header { background:#17a2b8; color:#fff; padding:20px 0; text-align:center; box-shadow:0 2px 6px rgba(0,0,0,0.1); }
        header h1 { font-size:28px; }
        .container { max-width:1200px; margin:30px auto; padding:0 20px; display:grid; grid-template-columns: repeat(auto-fit, minmax(250px,1fr)); gap:20px; }
        .card { background:#fff; padding:30px 20px; border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.1); text-align:center; transition: transform 0.2s, box-shadow 0.2s; }
        .card:hover { transform: translateY(-5px); box-shadow:0 8px 20px rgba(0,0,0,0.15); }
        .card h2 { font-size:20px; margin-bottom:15px; color:#333; }
        .card p { font-size:24px; font-weight:bold; color:#17a2b8; }
        .card a { display:inline-block; margin-top:10px; padding:8px 15px; background:#17a2b8; color:#fff; border-radius:8px; text-decoration:none; transition:0.2s; }
        .card a:hover { background:#117a8b; }
        .top-link { text-align:center; margin:20px 0; }
        .top-link a { text-decoration:none; color:#007bff; font-weight:bold; }
        @media(max-width:600px){ header h1 { font-size:22px; } .card h2 { font-size:18px; } .card p { font-size:20px; } }
    </style>
</head>
<body>

<header>
    <h1>สถิติระบบขายสินค้า</h1>
</header>

<div class="top-link">
    <a href="admin_dashboard.php">กลับหน้า Dashboard</a>
</div>

<div class="container">
    <div class="card">
        <h2>ผู้ใช้ Admin</h2>
        <p><?php echo $user_count['admin']; ?></p>
        <a href="manage_users.php">จัดการผู้ใช้</a>
    </div>
    <div class="card">
        <h2>ผู้ใช้ User</h2>
        <p><?php echo $user_count['user']; ?></p>
        <a href="manage_users.php">จัดการผู้ใช้</a>
    </div>
    <div class="card">
        <h2>ลูกค้า Customer</h2>
        <p><?php echo $user_count['customer']; ?></p>
        <a href="manage_users.php">จัดการผู้ใช้</a>
    </div>
    <div class="card">
        <h2>พนักงาน Employee</h2>
        <p><?php echo $user_count['employee']; ?></p>
        <a href="manage_users.php">จัดการผู้ใช้</a>
    </div>
    <div class="card">
        <h2>จำนวนสินค้า</h2>
        <p><?php echo $total_products; ?></p>
        <a href="manage_products.php">จัดการสินค้า</a>
    </div>
    <div class="card">
        <h2>สินค้าคงเหลือรวม</h2>
        <p><?php echo $total_stock; ?></p>
        <a href="manage_products.php">จัดการสินค้า</a>
    </div>
</div>

<div class="top-link">
    <a href="logout.php">Logout</a>
</div>

</body>
</html>
