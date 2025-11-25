<?php
session_start();
include "config.php";

// ตรวจสอบ session
if(!isset($_SESSION['id']) || !in_array($_SESSION['role'], ['user','customer'])){
    header("Location: login.php");
    exit();
}

$message = '';
$target_dir = "uploads/";

// --- อัพเดตสถานะผู้ใช้งานออนไลน์ ---
$user_id = $_SESSION['id'];
$username = $_SESSION['username'];
$now = date('Y-m-d H:i:s');

// เพิ่มหรืออัพเดต user ในตาราง online_users
$stmt_online = $connect->prepare("INSERT INTO online_users(user_id, username, last_activity) VALUES(?,?,?) ON DUPLICATE KEY UPDATE last_activity=?");
$stmt_online->bind_param("isss", $user_id, $username, $now, $now);
$stmt_online->execute();
$stmt_online->close();

// ลบผู้ใช้ที่ไม่ได้ active 5 นาทีขึ้นไป
$timeout = date('Y-m-d H:i:s', strtotime('-5 minutes'));
$connect->query("DELETE FROM online_users WHERE last_activity < '$timeout'");

// ดึงรายชื่อผู้ใช้งานออนไลน์
$online_users = [];
$res_online = $connect->query("SELECT username FROM online_users");
while($row = $res_online->fetch_assoc()){
    $online_users[] = $row['username'];
}

// --- ค้นหาสินค้าและกรองหมวดหมู่ ---
$search = $_GET['search'] ?? '';
$selected_cat = $_GET['category_id'] ?? '';

$cat_result = $connect->query("SELECT * FROM categories");

$sql = "SELECT * FROM products WHERE 1";
$params = [];
$types = '';

if($search != ''){
    $sql .= " AND name LIKE ?";
    $like = "%$search%";
    $params[] = &$like;
    $types .= 's';
}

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

// --- ประมวลผลสั่งซื้อ ---
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['product_id'], $_POST['quantity'])){
    $product_id = $_POST['product_id'];
    $quantity = intval($_POST['quantity']);
    $user_id = $_SESSION['id'];

    $stmt2 = $connect->prepare("SELECT stock FROM products WHERE id=?");
    $stmt2->bind_param("i", $product_id);
    $stmt2->execute();
    $stmt2->bind_result($stock);
    $stmt2->fetch();
    $stmt2->close();

    if($quantity > $stock){
        $message = "สินค้ามีไม่เพียงพอ!";
    } else {
        $stmt2 = $connect->prepare("UPDATE products SET stock = stock - ? WHERE id=?");
        $stmt2->bind_param("ii", $quantity, $product_id);
        $stmt2->execute();
        $stmt2->close();

        $stmt2 = $connect->prepare("INSERT INTO orders(user_id, product_id, quantity) VALUES(?,?,?)");
        $stmt2->bind_param("iii", $user_id, $product_id, $quantity);
        $stmt2->execute();
        $stmt2->close();

        $message = "สั่งซื้อเรียบร้อย!";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>User Dashboard</title>
<style>
* { box-sizing: border-box; margin:0; padding:0; }
body { font-family: Arial, sans-serif; background:#f4f6f8; padding:20px; }

/* Header */
header {
    background:#28a745;
    color:#fff;
    padding:25px 0;
    text-align:center;
    border-radius:8px;
    box-shadow:0 2px 6px rgba(0,0,0,0.1);
}
header h1 { font-size:28px; }

/* Message */
.message {
    text-align:center;
    margin:15px 0;
    font-weight:bold;
    color:green;
}

/* Search Box */
.search-box { max-width:550px; margin:25px auto; text-align:center; }
.search-box input[type="text"] { width:100%; padding:10px 12px; border-radius:8px; border:1px solid #ccc; margin-bottom:10px; }
.search-box button { padding:10px 20px; border:none; background:#007bff; color:#fff; border-radius:8px; cursor:pointer; font-weight:bold; transition:0.2s; }
.search-box button:hover { background:#0056b3; }

/* Categories */
.categories { max-width:550px; margin:10px auto 30px; text-align:center; }
.categories form { display:flex; flex-wrap:wrap; gap:10px; justify-content:center; }
.categories button { padding:8px 16px; border:none; border-radius:8px; background:#17a2b8; color:#fff; cursor:pointer; transition:0.2s; }
.categories button.active, .categories button:hover { background:#138496; }

/* Container */
.container { max-width:1200px; margin:30px auto; display:flex; flex-direction:column; gap:25px; }

/* Product Card */
.card { display:flex; background:#fff; border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.1); overflow:hidden; transition: transform 0.2s, box-shadow 0.2s; }
.card:hover { transform: translateY(-3px); box-shadow:0 8px 20px rgba(0,0,0,0.15); }

/* Card Left - Image */
.card-left { flex-shrink:0; width:220px; height:180px; overflow:hidden; display:flex; align-items:center; justify-content:center; background:#f0f0f0; margin-top:10px; }
.card-left img { width:100%; height:100%; object-fit:cover; border-radius:8px 0 0 8px; }

/* Card Right - Info */
.card-right { padding:25px 20px; flex:1; text-align:left; }
.card-right h2 { font-size:22px; margin-bottom:12px; color:#333; }
.card-right p { margin-bottom:10px; color:#555; line-height:1.5; }
.card-right .price { font-size:18px; font-weight:bold; color:#28a745; margin-bottom:12px; }
.card-right input[type="number"] { width:70px; padding:5px; margin-bottom:10px; border-radius:5px; border:1px solid #ccc; }
.card-right button { padding:10px 18px; background:#007bff; color:#fff; border:none; border-radius:8px; cursor:pointer; font-weight:bold; }
.card-right button:hover { background:#0056b3; }

/* Logout */
.logout { text-align:center; margin:50px 0; }
.logout a { display:inline-block; padding:12px 35px; background:#dc3545; color:#fff; border-radius:8px; text-decoration:none; font-weight:bold; transition:0.2s; }
.logout a:hover { background:#c82333; }

/* Online Users */
.online-users {
    position: fixed;
    top: 20px;
    right: 20px;
    background: rgba(40,167,69,0.9);
    color: #fff;
    padding: 10px 15px;
    border-radius: 8px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.2);
    font-weight: bold;
    z-index: 9999;
    max-width: 250px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/* Responsive */
@media(max-width:768px){
    .card { flex-direction:column; }
    .card-left { width:100%; height:200px; margin-top:0; border-radius:12px 12px 0 0; }
    .card-left img { border-radius:12px 12px 0 0; }
}
</style>
</head>
<body>

<header>
    <h1>Welcome, <?php echo $_SESSION['username']; ?></h1>
</header>

<!-- Online Users -->
<div class="online-users">
    ผู้ใช้งานออนไลน์: 
    <?php if(count($online_users) > 0) echo implode(', ', $online_users); else echo "ไม่มีผู้ใช้งานออนไลน์"; ?>
</div>

<?php if($message) echo "<p class='message'>$message</p>"; ?>

<div class="search-box">
    <form method="GET">
        <input type="text" name="search" placeholder="ค้นหาสินค้า..." value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit">ค้นหา</button>
    </form>
</div>

<div class="categories">
    <form method="GET">
        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
        <?php 
        $cat_result->data_seek(0);
        while($cat = $cat_result->fetch_assoc()): 
            $active = ($selected_cat == $cat['id']) ? 'active' : '';
        ?>
        <button type="submit" name="category_id" value="<?php echo $cat['id']; ?>" class="<?php echo $active; ?>">
            <?php echo $cat['name']; ?>
        </button>
        <?php endwhile; ?>
        <button type="submit" name="category_id" value="" class="<?php echo ($selected_cat=='')?'active':''; ?>">ทั้งหมด</button>
    </form>
</div>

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
                <form method="POST" action="">
                    <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
                    <input type="number" name="quantity" value="1" min="1" max="<?php echo $row['stock']; ?>" required>
                    <button type="submit">สั่งซื้อ</button>
                </form>
            </div>
        </div>
    <?php endwhile; ?>
<?php else: ?>
    <p style="text-align:center; color:#555; font-weight:bold;">ไม่พบสินค้าตามคำค้น "<?php echo htmlspecialchars($search); ?>"</p>
<?php endif; ?>
</div>

<div class="logout">
    <a href="logout.php">Logout</a>
</div>

</body>
</html>
