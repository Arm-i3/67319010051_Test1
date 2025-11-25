<?php
session_start();
include "config.php";

if(!isset($_SESSION['id']) || $_SESSION['role'] != 'admin'){
    header("Location: login.php");
    exit();
}

// ลบผู้ใช้
if(isset($_GET['delete_id'])){
    $id = $_GET['delete_id'];
    $stmt = $connect->prepare("DELETE FROM users WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: manage_users.php");
    exit();
}

// รีเซ็ตรหัสผ่าน
if(isset($_GET['reset_id'])){
    $reset_id = $_GET['reset_id'];
    $default_password = '123456';
    $hashed = password_hash($default_password, PASSWORD_DEFAULT);
    $stmt = $connect->prepare("UPDATE users SET password=? WHERE id=?");
    $stmt->bind_param("si", $hashed, $reset_id);
    $stmt->execute();
    $message = "รีเซ็ตรหัสผ่านเรียบร้อย! รหัสผ่านเริ่มต้น: $default_password";
}

// เพิ่ม / แก้ไขผู้ใช้
$message = '';
if(isset($_POST['save'])){
    $username = $_POST['username'];
    $password = $_POST['password'];
    $role = $_POST['role'];
    $id = $_POST['id'];

    if($id){ // edit
        if($password){
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $connect->prepare("UPDATE users SET username=?, password=?, role=? WHERE id=?");
            $stmt->bind_param("sssi", $username, $hashed, $role, $id);
        } else {
            $stmt = $connect->prepare("UPDATE users SET username=?, role=? WHERE id=?");
            $stmt->bind_param("ssi", $username, $role, $id);
        }
        $stmt->execute();
        $message = "แก้ไขผู้ใช้เรียบร้อย";
    } else { // add
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $connect->prepare("INSERT INTO users(username,password,role) VALUES(?,?,?)");
        $stmt->bind_param("sss", $username, $hashed, $role);
        $stmt->execute();
        $message = "เพิ่มผู้ใช้เรียบร้อย";
    }
}

// ฟิลเตอร์ค้นหาตาม role
$roles = ['admin', 'user', 'customer', 'employee'];
$search_role = $_GET['role'] ?? '';

// ดึงข้อมูลผู้ใช้ตาม role
$sql = "SELECT * FROM users WHERE 1";
$params = [];
$types = '';

if($search_role && in_array($search_role, $roles)){
    $sql .= " AND role=?";
    $params[] = &$search_role;
    $types .= 's';
}

$stmt = $connect->prepare($sql);
if(!empty($params)){
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>จัดการผู้ใช้งาน</title>
<style>
* { box-sizing: border-box; margin:0; padding:0; }
body { font-family: Arial, sans-serif; background:#f4f6f8; padding:20px;}
h1, h2 { text-align:center; margin-bottom:20px; }
.message { text-align:center; color:green; font-weight:bold; margin-bottom:15px; }
.top-link { text-align:center; margin-bottom:20px; }
.top-link a { text-decoration:none; color:#007bff; font-weight:bold; }

/* Form */
.form-box { max-width:500px; margin:20px auto; background:#fff; padding:25px; border-radius:10px; box-shadow:0 4px 12px rgba(0,0,0,0.1);}
.form-box input, .form-box select, .form-box button { width:100%; padding:10px; margin:8px 0; border-radius:5px; border:1px solid #ccc; }
.form-box button { background:#28a745; color:#fff; border:none; cursor:pointer; transition:0.2s; font-weight:bold; }
.form-box button:hover { background:#218838; }

/* Filter */
.filter-box { max-width:300px; margin:20px auto; text-align:center; }
.filter-box select { width:100%; padding:10px; border-radius:5px; border:1px solid #ccc; margin-bottom:10px; }
.filter-box button { padding:10px 20px; background:#007bff; color:#fff; border:none; border-radius:8px; cursor:pointer; font-weight:bold; transition:0.2s; }
.filter-box button:hover { background:#0056b3; }

/* Table */
table { width:100%; border-collapse: collapse; margin-top:30px; }
th, td { border:1px solid #ccc; padding:12px; text-align:center; }
th { background:#007bff; color:#fff; }
td a { margin:0 5px; text-decoration:none; font-weight:bold; }
.edit-link { color:#ffc107; }
.delete-link { color:#dc3545; }
.reset-link { color:#17a2b8; }

@media(max-width:600px){
    .form-box, table { width:100%; font-size:14px; }
    th, td { padding:8px; }
}
</style>
</head>
<body>

<h1>จัดการผู้ใช้งาน</h1>

<?php if(isset($message)) echo "<p class='message'>$message</p>"; ?>

<div class="top-link">
    <a href="admin_dashboard.php">กลับหน้า Dashboard</a>
</div>

<h2>เพิ่ม / แก้ไขผู้ใช้</h2>
<div class="form-box">
    <form method="POST">
        <input type="hidden" name="id" value="<?php echo isset($_GET['edit_id'])?$_GET['edit_id']:'';?>">
        <input type="text" name="username" placeholder="Username" value="<?php echo isset($_GET['edit_name'])?$_GET['edit_name']:'';?>" required>
        <input type="password" name="password" placeholder="Password (กรอกเฉพาะตอนเปลี่ยน)">
        <select name="role" required>
            <option value="">เลือกหมวด</option>
            <?php foreach($roles as $r): ?>
            <option value="<?php echo $r;?>" <?php if(isset($_GET['edit_role']) && $_GET['edit_role']==$r) echo 'selected';?>><?php echo ucfirst($r);?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" name="save">บันทึก</button>
    </form>
</div>

<h2>ค้นหาผู้ใช้งานตามหมวด</h2>
<div class="filter-box">
    <form method="GET">
        <select name="role">
            <option value="">--เลือกหมวด--</option>
            <?php foreach($roles as $r): ?>
            <option value="<?php echo $r;?>" <?php if($search_role==$r) echo 'selected';?>><?php echo ucfirst($r);?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">ค้นหา</button>
    </form>
</div>

<h2>รายชื่อผู้ใช้งาน</h2>
<table>
<tr>
    <th>ID</th>
    <th>Username</th>
    <th>Role</th>
    <th>จัดการ</th>
</tr>
<?php while($row=$result->fetch_assoc()): ?>
<tr>
    <td><?php echo $row['id'];?></td>
    <td><?php echo $row['username'];?></td>
    <td><?php echo ucfirst($row['role']);?></td>
    <td>
        <a class="edit-link" href="manage_users.php?edit_id=<?php echo $row['id'];?>&edit_name=<?php echo $row['username'];?>&edit_role=<?php echo $row['role'];?>">แก้ไข</a> |
        <a class="delete-link" href="manage_users.php?delete_id=<?php echo $row['id'];?>" onclick="return confirm('ต้องการลบผู้ใช้นี้?')">ลบ</a> |
        <a class="reset-link" href="manage_users.php?reset_id=<?php echo $row['id'];?>" onclick="return confirm('ต้องการรีเซ็ตรหัสผ่านผู้ใช้นี้?')">รีเซ็ตรหัสผ่าน</a>
    </td>
</tr>
<?php endwhile;?>
</table>

</body>
</html>
