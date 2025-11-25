<?php
session_start();
include "config.php";

// ตรวจสอบสิทธิ์
if(!isset($_SESSION['id']) || $_SESSION['role'] != 'employee'){
    header("Location: login.php");
    exit();
}

$message = '';
$target_dir = "uploads/";

// ดึงหมวดหมู่
$categories = $connect->query("SELECT * FROM categories");
$selected_cat = $_GET['category_id'] ?? '';

// เพิ่มสินค้า
if(isset($_POST['add_product'])){
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $category_id = $_POST['category_id'] ?? NULL;

    // อัพโหลดรูป
    $image_name = '';
    if(isset($_FILES['image']) && $_FILES['image']['name'] != ''){
        $image_name = time().'_'.basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], $target_dir.$image_name);
    }

    $stmt = $connect->prepare("INSERT INTO products(name, description, price, stock, image, category_id) VALUES(?,?,?,?,?,?)");
    $stmt->bind_param("ssdiss", $name, $description, $price, $stock, $image_name, $category_id);
    $stmt->execute();
    $stmt->close();

    $message = "เพิ่มสินค้าสำเร็จ!";
}

// ลบสินค้า
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);

    // ลบรูป
    $stmt = $connect->prepare("SELECT image FROM products WHERE id=?");
    $stmt->bind_param("i",$id);
    $stmt->execute();
    $stmt->bind_result($img);
    $stmt->fetch();
    $stmt->close();

    if($img && file_exists($target_dir.$img)){
        unlink($target_dir.$img);
    }

    $stmt = $connect->prepare("DELETE FROM products WHERE id=?");
    $stmt->bind_param("i",$id);
    $stmt->execute();
    $stmt->close();

    $message = "ลบสินค้าสำเร็จ!";
}

// ดึงสินค้าตามหมวดหมู่
$sql = "SELECT * FROM products WHERE 1";
$params = [];
$types = '';

if($selected_cat != ''){
    $sql .= " AND category_id = ?";
    $params[] = &$selected_cat;
    $types .= 'i';
}

$stmt = $connect->prepare($sql);
if(!empty($params)){
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>Employee Dashboard</title>
<style>
* { box-sizing: border-box; margin:0; padding:0; }
body { font-family: Arial, sans-serif; background:#f4f6f8; padding:20px;}
header { background:#17a2b8; color:#fff; padding:20px 0; text-align:center; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,0.1);}
header h1 { font-size:28px; }
.message { text-align:center; margin:15px 0; font-weight:bold; color:green; }

.search-box { max-width:500px; margin:20px auto; text-align:center; }
.search-box select { width:60%; padding:10px; border-radius:5px; border:1px solid #ccc; margin-right:5px; }
.search-box button { padding:10px 15px; border:none; background:#007bff; color:#fff; border-radius:5px; cursor:pointer; font-weight:bold; transition:0.2s; }
.search-box button:hover { background:#0056b3; }

.add-form { background:#fff; padding:20px; border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.1); max-width:600px; margin:20px auto; }
.add-form h2 { text-align:center; margin-bottom:15px; }
.add-form input, .add-form textarea, .add-form select { width:100%; padding:10px; margin-bottom:10px; border-radius:5px; border:1px solid #ccc; }
.add-form button { width:100%; padding:10px; background:#17a2b8; color:#fff; border:none; border-radius:5px; cursor:pointer; font-weight:bold; }
.add-form button:hover { background:#138496; }

.container { max-width:1200px; margin:30px auto; display:flex; flex-direction:column; gap:20px; }

.card {
    display:flex;
    background:#fff;
    border-radius:12px;
    box-shadow:0 4px 12px rgba(0,0,0,0.1);
    overflow:hidden;
    transition: transform 0.2s, box-shadow 0.2s;
}

.card:hover { transform: translateY(-3px); box-shadow:0 8px 20px rgba(0,0,0,0.15); }

.card-left img {
    width:200px;
    height:150px;
    object-fit:cover;
    display:block;
}

.card-right {
    padding:20px;
    flex:1;
    text-align:left;
}

.card-right h2 { font-size:20px; margin-bottom:10px; color:#333; }
.card-right p { margin-bottom:8px; color:#555; }
.card-right .price { font-size:18px; font-weight:bold; color:#28a745; margin-bottom:10px; }

.card-right a {
    display:inline-block;
    margin-right:10px;
    padding:6px 12px;
    border-radius:5px;
    text-decoration:none;
    font-weight:bold;
}
.card-right a.edit { background:#ffc107; color:#000; }
.card-right a.delete { background:#dc3545; color:#fff; }
.card-right a:hover { opacity:0.8; }

.logout { text-align:center; margin:40px 0; }
.logout a {
    display:inline-block;
    padding:12px 30px;
    background:#6c757d;
    color:#fff;
    border-radius:8px;
    text-decoration:none;
    font-weight:bold;
    transition:0.2s;
}
.logout a:hover { background:#5a6268; }

@media(max-width:768px){
    .card { flex-direction:column; }
    .card-left img { width:100%; height:auto; }
}
</style>
</head>
<body>

<header>
    <h1>Welcome, <?php echo $_SESSION['username']; ?> (Employee)</h1>
</header>

<?php if($message) echo "<p class='message'>$message</p>"; ?>

<!-- Filter หมวดหมู่ -->
<div class="search-box">
    <form method="GET">
        <select name="category_id">
            <option value="">--หมวดหมู่ทั้งหมด--</option>
            <?php 
            $categories->data_seek(0);
            while($cat = $categories->fetch_assoc()):
                $selected = ($selected_cat==$cat['id']) ? 'selected' : '';
            ?>
                <option value="<?php echo $cat['id']; ?>" <?php echo $selected; ?>><?php echo $cat['name']; ?></option>
            <?php endwhile; ?>
        </select>
        <button type="submit">กรอง</button>
    </form>
</div>

<!-- ฟอร์มเพิ่มสินค้า -->
<div class="add-form">
    <h2>เพิ่มสินค้าใหม่</h2>
    <form method="POST" enctype="multipart/form-data">
        <input type="text" name="name" placeholder="ชื่อสินค้า" required>
        <textarea name="description" placeholder="คำอธิบายสินค้า" rows="3" required></textarea>
        <input type="number" name="price" placeholder="ราคา" step="0.01" required>
        <input type="number" name="stock" placeholder="จำนวนคงเหลือ" required>
        <select name="category_id" required>
            <option value="">--เลือกหมวดหมู่--</option>
            <?php 
            $categories->data_seek(0);
            while($cat = $categories->fetch_assoc()): ?>
                <option value="<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></option>
            <?php endwhile; ?>
        </select>
        <input type="file" name="image" accept="image/*">
        <button type="submit" name="add_product">เพิ่มสินค้า</button>
    </form>
</div>

<!-- แสดงสินค้า -->
<div class="container">
    <?php if($result->num_rows > 0): ?>
        <?php while($row = $result->fetch_assoc()): ?>
        <?php
        $category_name = '';
        if($row['category_id']){
            $cat_stmt = $connect->prepare("SELECT name FROM categories WHERE id=?");
            $cat_stmt->bind_param("i", $row['category_id']);
            $cat_stmt->execute();
            $cat_stmt->bind_result($category_name);
            $cat_stmt->fetch();
            $cat_stmt->close();
        }
        ?>
        <div class="card">
            <div class="card-left">
                <?php if($row['image'] && file_exists($target_dir.$row['image'])): ?>
                    <img src="uploads/<?php echo $row['image']; ?>" alt="<?php echo $row['name']; ?>">
                <?php else: ?>
                    <img src="uploads/no-image.png" alt="ไม่มีรูป">
                <?php endif; ?>
            </div>
            <div class="card-right">
                <h2><?php echo $row['name']; ?></h2>
                <p><?php echo $row['description']; ?></p>
                <p>หมวดหมู่: <?php echo $category_name ?: 'ไม่มี'; ?></p>
                <p class="price">ราคา: <?php echo number_format($row['price'],2); ?> บาท</p>
                <p>คงเหลือ: <?php echo $row['stock']; ?></p>
                <a class="edit" href="edit_product.php?id=<?php echo $row['id']; ?>">แก้ไข</a>
                <a class="delete" href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('ยืนยันการลบ?')">ลบ</a>
            </div>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p style="text-align:center; color:#555; font-weight:bold;">ยังไม่มีสินค้าในหมวดนี้</p>
    <?php endif; ?>
</div>

<div class="logout">
    <a href="logout.php">Logout</a>
</div>

</body>
</html>
