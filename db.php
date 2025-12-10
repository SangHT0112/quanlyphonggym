<?php
$servername = "localhost";  // Thay đổi nếu cần
$username = "root";         // Username MySQL
$password = "";             // Password MySQL
$dbname = "quanlyphonggym";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Kết nối thất bại: " . $e->getMessage());
}

// Hàm helper để lấy tất cả records
function getAll($pdo, $table) {
    $stmt = $pdo->query("SELECT * FROM $table");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Hàm helper để thêm record (ví dụ cho members)
function addMember($pdo, $data) {
    $sql = "INSERT INTO members (name, dob, gender, height, weight, phone, email, package_type, start_date, end_date, pt_sessions, payment_status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute(array_values($data));
}

// Tương tự cho các hàm khác (bạn có thể mở rộng)
?>