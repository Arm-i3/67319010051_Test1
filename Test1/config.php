<?php
$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "shop_system";

$connect = new mysqli($servername, $dbusername, $dbpassword, $dbname);

if ($connect->connect_error) {
    die("Connection failed: " . $connect->connect_error);
}
?>
