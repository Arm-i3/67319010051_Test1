<?php
session_start();
include "config.php";

// ตรวจสอบสิทธิ์
if(!isset($_SESSION['id']) || !in_array($_SESSION['role'], ['admin','employee'])){
    header("Location: login.php"); 
    exit();
}

$message='';

// ตรวจสอบโฟลเดอร์ uploads/ ถ้าไม่มี ให้สร้าง
$target_dir = "uploads/";
if(!is_dir($target_dir)){
    mkdir($target_dir, 0755, true);
}

// ดึงหมวดหมู่
$cat_result = $connect->query("SELECT * FROM categories");

// เพิ่มสินค้า
if(isset($_POST['add_product'])){
    $name = $_POST['name'];
    $desc = $_POST['description'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $category_id = $_POST['category_id'];

    $image_to_save = null;
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0){
        $image = $_FILES['image']['name'];
        $allowed = ['jpg','jpeg','png','gif'];
        $ext = strtolower(pathinfo($image, PATHINFO_EXTENSION));
        if(in_array($ext, $allowed)){
            $new_image = time().'_'.$image;
            move_uploaded_file($_FILES['image']['tmp_name'], $target_dir.$new_image);
            $image_to_save = $new_image;
        } else {
            $message = "ไฟล์รูปไม่ถูกต้อง ต้องเป็น jpg, jpeg, png, gif เท่านั้น";
        }
    }

    $stmt = $connect->prepare("INSERT INTO products(name,description,price,stock,image,category_id) VALUES(?,?,?,?,?,?)");
    $stmt->bind_param("ssdisi",$name,$desc,$price,$stock,$image_to_save,$category_id);
    $stmt->execute(); 
    $stmt->close();
    if(!$message) $message="เพิ่มสินค้าเรียบร้อย!";
}

// ลบสินค้า
if(isset($_GET['delete'])){
    $id = $_GET['delete'];
    $stmt = $connect->prepare("SELECT image FROM products WHERE id=?");
    $stmt->bind_param("i",$id); 
    $stmt->execute(); 
    $stmt->bind_result($img); 
    $stmt->fetch(); 
    $stmt->close();

    if($img && file_exists($target_dir.$img)) unlink($target_dir.$img);

    $stmt = $connect->prepare("DELETE FROM products WHERE id=?");
    $stmt->bind_param("i",$id); 
    $stmt->execute(); 
    $stmt->close();
    $message="ลบสินค้าเรียบร้อย!";
}

// แก้ไขสินค้า
if(isset($_POST['edit_product'])){
    $id = $_POST['id'];
    $name = $_POST['name'];
    $desc = $_POST['description'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $category_id = $_POST['category_id'];

    if(isset($_FILES['image']) && !empty($_FILES['image']['name']) && $_FILES['image']['error']==0){
        $image = $_FILES['image']['name'];
        $allowed = ['jpg','jpeg','png','gif'];
        $ext = strtolower(pathinfo($image, PATHINFO_EXTENSION));
        if(in_array($ext,$allowed)){
            $new_image = time().'_'.$image;
            move_uploaded_file($_FILES['image']['tmp_name'], $target_dir.$new_image);

            // ลบรูปเก่า
            $stmt = $connect->prepare("SELECT image FROM products WHERE id=?");
            $stmt->bind_param("i",$id);
            $stmt->execute();
            $stmt->bind_result($old_image);
            $stmt->fetch();
            $stmt->close();
            if($old_image && file_exists($target_dir.$old_image)) unlink($target_dir.$old_image);

            $stmt = $connect->prepare("UPDATE products SET name=?, description=?, price=?, stock=?, image=?, category_id=? WHERE id=?");
            $stmt->bind_param("ssdssii",$name,$desc,$price,$stock,$new_image,$category_id,$id);
        } else {
            $message = "ไฟล์รูปไม่ถูกต้อง ต้องเป็น jpg, jpeg, png, gif เท่านั้น";
        }
    } else {
        $stmt = $connect->prepare("UPDATE products SET name=?, description=?, price=?, stock=?, category_id=? WHERE id=?");
        $stmt->bind_param("ssdiii",$name,$desc,$price,$stock,$category_id,$id);
    }

    if(isset($stmt)){
        $stmt->execute();
        $stmt->close();
        if(!$message) $message="แก้ไขสินค้าเรียบร้อย!";
    }
}

// ฟิลเตอร์หมวดหมู่
$filter_category = $_GET['category_id'] ?? '';
if($filter_category){
    $result = $connect->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.category_id=".intval($filter_category));
} else {
    $result = $connect->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id=c.id");
}

// ถ้าแก้ไข ให้ดึงข้อมูลสินค้านั้น
$edit_id = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
$edit_row = null;
if($edit_id){
    $stmt = $connect->prepare("SELECT * FROM products WHERE id=?");
    $stmt->bind_param("i",$edit_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $edit_row = $res->fetch_assoc();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>จัดการสินค้า</title>
<style>
body{font-family:Arial, sans-serif; background:#f4f6f8; padding:20px;}
h2{text-align:center; margin-bottom:20px; color:#333;}
.message{text-align:center;color:green;font-weight:bold;margin-bottom:20px;}
form.add-product, form.edit-product{background:#fff; padding:20px; border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.1); max-width:600px; margin:0 auto 30px auto;}
form.add-product input, form.add-product textarea, form.add-product select, form.add-product button,
form.edit-product input, form.edit-product textarea, form.edit-product select, form.edit-product button{
    width:100%; margin:10px 0; padding:10px; border-radius:5px; border:1px solid #ccc;
}
form.add-product button{background:#28a745; color:#fff; border:none; cursor:pointer; font-weight:bold;}
form.add-product button:hover{background:#218838;}
form.edit-product button{background:#ffc107; color:#fff; border:none; cursor:pointer; font-weight:bold;}
form.edit-product button:hover{background:#e0a800;}
table{width:100%; border-collapse:collapse; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 12px rgba(0,0,0,0.1);}
th, td{padding:12px; text-align:center; border-bottom:1px solid #ddd;}
th{background:#007bff; color:#fff;}
td img{width:100px; height:70px; object-fit:cover; border-radius:5px;}
a.delete{background:#dc3545;color:#fff;padding:5px 10px;border-radius:5px;text-decoration:none;font-weight:bold;}
a.delete:hover{background:#c82333;}
a.edit{background:#ffc107;color:#fff;padding:5px 10px;border-radius:5px;text-decoration:none;font-weight:bold;}
a.edit:hover{background:#e0a800;}
a.back{display:inline-block; margin-bottom:15px; text-decoration:none; background:#007bff; color:#fff; padding:8px 15px; border-radius:5px;}
a.back:hover{background:#0069d9;}
select.filter{padding:8px 10px; margin-bottom:20px; border-radius:5px; border:1px solid #ccc;}
</style>
</head>
<body>

<h2>จัดการสินค้า</h2>

<div style="text-align:center;">
    <a href="admin_dashboard.php" class="back">กลับหน้าหลัก</a>
</div>

<?php if($message) echo "<p class='message'>$message</p>"; ?>

<!-- ฟอร์มแก้ไข / เพิ่มสินค้า -->
<?php if($edit_row): ?>
<form class="edit-product" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="id" value="<?php echo $edit_row['id']; ?>">
    <input type="text" name="name" placeholder="ชื่อสินค้า" value="<?php echo $edit_row['name']; ?>" required>
    <textarea name="description" placeholder="รายละเอียดสินค้า" required><?php echo $edit_row['description']; ?></textarea>
    <input type="number" name="price" placeholder="ราคา" value="<?php echo $edit_row['price']; ?>" required>
    <input type="number" name="stock" placeholder="จำนวน" value="<?php echo $edit_row['stock']; ?>" required>
    <select name="category_id" required>
        <option value="">เลือกหมวดหมู่</option>
        <?php 
        $cat_result2 = $connect->query("SELECT * FROM categories");
        while($cat = $cat_result2->fetch_assoc()): ?>
            <option value="<?php echo $cat['id']; ?>" <?php if($edit_row['category_id']==$cat['id']) echo 'selected'; ?>><?php echo $cat['name']; ?></option>
        <?php endwhile; ?>
    </select>
    <p>รูปเดิม: 
        <?php if($edit_row['image'] && file_exists($target_dir.$edit_row['image'])): ?>
            <img src="uploads/<?php echo $edit_row['image']; ?>" style="width:120px;height:80px;object-fit:cover;">
        <?php else: ?>
            <span>ไม่มีรูป</span>
        <?php endif; ?>
    </p>
    <input type="file" name="image" accept="image/*">
    <button type="submit" name="edit_product">บันทึกการแก้ไข</button>
</form>
<?php else: ?>
<form class="add-product" method="POST" enctype="multipart/form-data">
    <input type="text" name="name" placeholder="ชื่อสินค้า" required>
    <textarea name="description" placeholder="รายละเอียดสินค้า" required></textarea>
    <input type="number" name="price" placeholder="ราคา" required>
    <input type="number" name="stock" placeholder="จำนวน" required>
    <select name="category_id" required>
        <option value="">เลือกหมวดหมู่</option>
        <?php
        $cat_result3 = $connect->query("SELECT * FROM categories");
        while($cat = $cat_result3->fetch_assoc()): ?>
            <option value="<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></option>
        <?php endwhile; ?>
    </select>
    <input type="file" name="image" accept="image/*" required>
    <button type="submit" name="add_product">เพิ่มสินค้า</button>
</form>
<?php endif; ?>

<!-- ฟิลเตอร์หมวดหมู่ -->
<form method="GET" style="text-align:center;">
    <select name="category_id" class="filter" onchange="this.form.submit()">
        <option value="">-- แสดงสินค้าทั้งหมด --</option>
        <?php
        $cat_result4 = $connect->query("SELECT * FROM categories");
        while($cat = $cat_result4->fetch_assoc()): ?>
            <option value="<?php echo $cat['id']; ?>" <?php if($filter_category==$cat['id']) echo 'selected'; ?>><?php echo $cat['name']; ?></option>
        <?php endwhile; ?>
    </select>
</form>

<table>
<tr>
    <th>ID</th>
    <th>ชื่อสินค้า</th>
    <th>หมวดหมู่</th>
    <th>รูปภาพ</th>
    <th>ราคา</th>
    <th>คงเหลือ</th>
    <th>จัดการ</th>
</tr>
<?php while($row=$result->fetch_assoc()): ?>
<tr>
    <td><?php echo $row['id']; ?></td>
    <td><?php echo $row['name']; ?></td>
    <td><?php echo $row['category_name'] ?? '-'; ?></td>
    <td>
        <?php if($row['image'] && file_exists($target_dir.$row['image'])): ?>
            <img src="uploads/<?php echo $row['image']; ?>" alt="<?php echo $row['name']; ?>">
        <?php else: ?>
            <span>ไม่มีรูป</span>
        <?php endif; ?>
    </td>
    <td><?php echo number_format($row['price'],2); ?></td>
    <td><?php echo $row['stock']; ?></td>
    <td>
        <a href="?edit=<?php echo $row['id']; ?>" class="edit">แก้ไข</a>
        <a href="?delete=<?php echo $row['id']; ?>" class="delete" onclick="return confirm('คุณแน่ใจว่าจะลบสินค้านี้?')">ลบ</a>
    </td>
</tr>
<?php endwhile; ?>
</table>

</body>
</html>
