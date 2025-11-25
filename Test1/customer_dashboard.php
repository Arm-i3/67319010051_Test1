<?php
session_start();
if(!isset($_SESSION['id']) || !in_array($_SESSION['role'], ['user','customer'])){
    header("Location: login.php");
    exit();
}
include "config.php";
?>
<!DOCTYPE html>
<html>
<head>
    <title>User Dashboard</title>
</head>
<body>
<h1>Welcome, <?php echo $_SESSION['username']; ?></h1>
<h2>สินค้า</h2>
<table border="1" cellpadding="5">
    <tr>
        <th>ชื่อสินค้า</th>
        <th>รายละเอียด</th>
        <th>ราคา</th>
        <th>สต๊อก</th>
        <th>สั่งซื้อ</th>
    </tr>
    <?php
    $result = $connect->query("SELECT * FROM products");
    while($row = $result->fetch_assoc()){
        echo "<tr>
            <td>{$row['name']}</td>
            <td>{$row['description']}</td>
            <td>{$row['price']}</td>
            <td>{$row['stock']}</td>
            <td>
                <form method='POST' action='order_product.php'>
                    <input type='hidden' name='product_id' value='{$row['id']}'>
                    <input type='number' name='quantity' min='1' max='{$row['stock']}' required>
                    <button type='submit'>สั่งซื้อ</button>
                </form>
            </td>
        </tr>";
    }
    ?>
</table>
<a href="logout.php">Logout</a>
</body>
</html>
