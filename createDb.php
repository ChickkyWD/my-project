<?php
include 'connect.php';  // เรียกไฟล์เชื่อมต่อ

try {
    $sql = "CREATE DATABASE IF NOT EXISTS survey_database
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;";
    $pdo->exec($sql);
    echo "สร้าง Database สำเร็จ!";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}

?>