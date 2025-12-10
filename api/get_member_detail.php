<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/models/Member.php';
require_once __DIR__ . '/../app/models/Membership.php';
require_once __DIR__ . '/../app/models/MembershipPackage.php';
require_once __DIR__ . '/../app/models/Payment.php';

header('Content-Type: application/json');

// Kiểm tra request method
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Lấy ID từ query string
$memberId = $_GET['id'] ?? null;
if (!$memberId || !is_numeric($memberId)) {
    echo json_encode(['error' => 'Invalid member ID']);
    exit;
}

try {
    $memberModel = new Member($pdo);
    $membershipModel = new Membership($pdo);
    $packageModel = new MembershipPackage($pdo);
    $paymentModel = new Payment($pdo);
    
    // Lấy thông tin cơ bản
    $member = $memberModel->getById($memberId);
    if (!$member) {
        echo json_encode(['error' => 'Member not found']);
        exit;
    }
    
    // Lấy thông tin membership hiện tại
    $membershipStmt = $pdo->prepare("
        SELECT m.*, p.name as package_name 
        FROM memberships m 
        LEFT JOIN membership_packages p ON m.package_id = p.id 
        WHERE m.member_id = ? 
        ORDER BY m.id DESC LIMIT 1
    ");
    $membershipStmt->execute([$memberId]);
    $membership = $membershipStmt->fetch(PDO::FETCH_ASSOC);
    
    // Lấy thông tin PT và lịch
    $recurringStmt = $pdo->prepare("
        SELECT rs.*, t.name as trainer_name, rs.days_of_week
        FROM recurring_schedules rs 
        LEFT JOIN trainers t ON rs.trainer_id = t.id 
        WHERE rs.member_id = ? AND rs.status = 'Hoạt động' 
        LIMIT 1
    ");
    $recurringStmt->execute([$memberId]);
    $recurring = $recurringStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($recurring) {
        $member['trainer_name'] = $recurring['trainer_name'];
        $daysArray = json_decode($recurring['days_of_week'], true) ?? [];
        $dayNames = [1 => 'CN', 2 => 'T2', 3 => 'T3', 4 => 'T4', 5 => 'T5', 6 => 'T6', 7 => 'T7'];
        $member['schedule_info'] = !empty($daysArray) ? 
            implode(', ', array_map(fn($d) => $dayNames[$d] ?? '??', $daysArray)) . ' lúc ' . substr($recurring['schedule_time'], 0, 5) : 
            'Không xác định';
        $member['schedule_type'] = 'Lặp';
    } else {
        // Fallback single schedule
        $scheduleStmt = $pdo->prepare("
            SELECT s.*, t.name as trainer_name 
            FROM schedules s 
            LEFT JOIN trainers t ON s.trainer_id = t.id 
            WHERE s.member_id = ? 
            ORDER BY s.schedule_date DESC, s.id DESC 
            LIMIT 1
        ");
        $scheduleStmt->execute([$memberId]);
        $schedule = $scheduleStmt->fetch(PDO::FETCH_ASSOC);
        if ($schedule) {
            $member['trainer_name'] = $schedule['trainer_name'];
            $member['schedule_info'] = 'Lịch một lần: ' . date('d/m/Y', strtotime($schedule['schedule_date']));
            $member['schedule_type'] = 'Một lần';
        } else {
            $member['trainer_name'] = 'Chưa gán';
            $member['schedule_info'] = '';
            $member['schedule_type'] = 'Chưa có';
        }
    }
    
    // Lấy lịch sử thanh toán
    $paymentStmt = $pdo->prepare("
        SELECT * FROM payments 
        WHERE member_id = ? 
        ORDER BY payment_date DESC 
        LIMIT 5
    ");
    $paymentStmt->execute([$memberId]);
    $member['payment_history'] = $paymentStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Gộp thông tin membership
    if ($membership) {
        $member = array_merge($member, $membership);
    } else {
        $member['package_name'] = 'Chưa đăng ký';
        $member['start_date'] = null;
        $member['end_date'] = null;
        $member['pt_remaining'] = 0;
    }
    
    echo json_encode($member);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}