<?php
session_start();
include "config.php";

if(!isset($_SESSION['id']) || $_SESSION['role'] != 'employee'){
    header("Location: login.php");
    exit();
}

$target_dir = "uploads/";
$message = '';

// รับ id ของสินค้าที่จะแก้ไข
if(!isset($_GET['id'])){
    header("Location: employee_dashboard.php");
    exit();
}

$id = intval($_GET['id']);

// ดึงข้อมูลสินค้าเดิม
$stmt = $connect->prepare("SELECT * FROM products WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();
$result = $stmt->get_result();
if($result->num_rows == 0){
    header("Location: employee_dashboard.php");
    exit();
}
$product = $result->fetch_assoc();

// ดึงหมวดหมู่
$categories = $connect->query("SELECT * FROM categories");

// ประมวลผลการแก้ไข
if(isset($_POST['update_product'])){
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $category_id = $_POST['category_id'] ?? NULL;

    // อัพโหลดรูปใหม่
    $image_name = $product['image'];
    if(isset($_FILES['image']) && $_FILES['image']['name'] != ''){
        if($product['image'] && file_exists($target_dir.$product['image'])){
            unlink($target_dir.$product['image']); // ลบรูปเก่า
        }
        $image_name = time().'_'.basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], $target_dir.$image_name);
    }

    $stmt2 = $connect->prepare("UPDATE products SET name=?, description=?, price=?, stock=?, image=?, category_id=? WHERE id=?");
    $stmt2->bind_param("ssdissi", $name, $description, $price, $stock, $image_name, $category_id, $id);
    $stmt2->execute();
    $stmt2->close();

    $message = "แก้ไขสินค้าสำเร็จ!";
    // โหลดข้อมูลใหม่
    $stmt = $connect->prepare("SELECT * FROM products WHERE id=?");
    $stmt->bind_param("i",$id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>แก้ไขสินค้า</title>
<style>
body { font-family: Arial, sans-serif; background:#f4f6f8; padding:20px; }
.container { max-width:600px; margin:30px auto; background:#fff; padding:20px; border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.1); }
.container h2 { text-align:center; margin-bottom:20px; }
.container input, .container textarea, .container select { width:100%; padding:10px; margin-bottom:10px; border-radius:5px; border:1px solid #ccc; }
.container button { width:100%; padding:10px; background:#17a2b8; color:#fff; border:none; border-radius:5px; cursor:pointer; font-weight:bold; }
.container button:hover { background:#138496; }
.message { text-align:center; margin-bottom:15px; font-weight:bold; color:green; }
img { max-width:100%; margin-bottom:10px; border-radius:8px; }
.back { display:inline-block; margin-top:10px; padding:8px 15px; background:#6c757d; color:#fff; border-radius:5px; text-decoration:none; }
.back:hover { background:#5a6268; }
</style>
</head>
<body>

<div class="container">
    <h2>แก้ไขสินค้า</h2>
    <?php if($message) echo "<p class='message'>$message</p>"; ?>
    <form method="POST" enctype="multipart/form-data">
        <input type="text" name="name" placeholder="ชื่อสินค้า" value="<?php echo htmlspecialchars($product['name']); ?>" required>
        <textarea name="description" placeholder="คำอธิบายสินค้า" rows="3" required><?php echo htmlspecialchars($product['description']); ?></textarea>
        <input type="number" name="price" placeholder="ราคา" step="0.01" value="<?php echo $product['price']; ?>" required>
        <input type="number" name="stock" placeholder="จำนวนคงเหลือ" value="<?php echo $product['stock']; ?>" required>
        <select name="category_id" required>
            <option value="">--เลือกหมวดหมู่--</option>
            <?php while($cat = $categories->fetch_assoc()): ?>
                <option value="<?php echo $cat['id']; ?>" <?php if($cat['id']==$product['category_id']) echo 'selected'; ?>><?php echo $cat['name']; ?></option>
            <?php endwhile; ?>
        </select>
        <?php if($product['image'] && file_exists($target_dir.$product['image'])): ?>
            <img src="uploads/<?php echo $product['image']; ?>" alt="รูปสินค้า">
        <?php endif; ?>
        <input type="file" name="image" accept="image/*">
        <button type="submit" name="update_product">บันทึกการแก้ไข</button>
    </form>
    <a class="back" href="employee_dashboard.php">กลับไปหน้าหลัก</a>
</div>

</body>
</html>
