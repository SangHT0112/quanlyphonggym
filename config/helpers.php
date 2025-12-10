<?php
/**
 * Helper Functions
 */

// Định dạng tiền tệ
function formatCurrency($amount) {
    return number_format($amount, 0, ',', '.') . ' VNĐ';
}

// Định dạng ngày
function formatDate($date) {
    return date('d/m/Y', strtotime($date));
}

// Kiểm tra login
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Redirect
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

// Flash message
function setFlash($message, $type = 'success') {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function getFlash() {
    if(isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Get all records
function getAll($pdo, $table) {
    $stmt = $pdo->query("SELECT * FROM $table");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get record by ID
function getById($pdo, $table, $id) {
    $stmt = $pdo->prepare("SELECT * FROM $table WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get count
function getCount($pdo, $table) {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
    return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}
?>
