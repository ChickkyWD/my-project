<?php
$servername = "localhost";
$username = "root";
$password = "124356";
$dbname = "survey_database";

try {
    // เชื่อมต่อ MySQL ก่อน (ยังไม่ระบุฐานข้อมูล)
    $pdo = new PDO("mysql:host=$servername;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // สร้างฐานข้อมูลถ้ายังไม่มี
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");

    // เชื่อมต่อฐานข้อมูลที่สร้าง
    $pdo->exec("USE `$dbname`");

   // echo "เชื่อมต่อฐานข้อมูล $dbname สำเร็จ!";
} catch(PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
    exit;
}
?>
