<?php
include "config.php"; // ไฟล์เชื่อม DB

$username = "admin"; // ตั้งชื่อผู้ใช้ admin
$password = "admin123"; // ตั้งรหัสผ่าน admin
$role = "admin";

// เข้ารหัสรหัสผ่านให้ปลอดภัย
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// ตรวจสอบว่า username ซ้ำหรือไม่
$stmt = $connect->prepare("SELECT id FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    echo "ผู้ใช้ admin มีอยู่แล้ว!";
} else {
    $stmt = $connect->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $username, $hashed_password, $role);
    if ($stmt->execute()) {
        echo "สร้างผู้ดูแลระบบเรียบร้อย!";
    } else {
        echo "เกิดข้อผิดพลาด: " . $stmt->error;
    }
}
?>
