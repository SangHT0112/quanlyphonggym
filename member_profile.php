<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/app/models/Member.php';
require_once __DIR__ . '/app/models/Membership.php';
require_once __DIR__ . '/app/models/Payment.php';

$memberModel = new Member($pdo);
$membershipModel = new Membership($pdo);
$paymentModel = new Payment($pdo);

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$member = $memberModel->getById($id);
if (!$member) {
    setFlash('Không tìm thấy hội viên', 'error');
    header('Location: /members.php'); exit;
}

$activeMembership = $membershipModel->getActive($id);
$membershipHistory = $membershipModel->getForMember($id);
$payments = $paymentModel->listForMember($id);

$pageTitle = 'Hồ sơ hội viên: ' . htmlspecialchars($member['name']);
include __DIR__ . '/app/views/layouts/header.php';
?>

<div class="page-header">
    <div>
        <h1>👤 <?php echo htmlspecialchars($member['name']); ?></h1>
        <p class="text-gray-600">ID: <?php echo $member['id']; ?> — SĐT: <?php echo htmlspecialchars($member['phone']); ?></p>
    </div>
    <div>
        <a href="/register_member.php?id=<?php echo $member['id']; ?>" class="btn btn-success"><i class="fas fa-plus"></i> Đăng ký gói</a>
        <?php if ($activeMembership): ?>
            <button class="btn" onclick="alert('Tính năng gia hạn sắp có')">🔁 Gia hạn</button>
        <?php endif; ?>
        <a href="/members.php" class="btn" style="background: #6b7280; color: white;">Quay lại</a>
    </div>
</div>

<div class="card mb-4">
    <h3>📋 Thông tin cá nhân</h3>
    <table class="table">
        <tr><td><strong>Họ tên</strong></td><td><?php echo htmlspecialchars($member['name']); ?></td></tr>
        <tr><td><strong>Ngày sinh</strong></td><td><?php echo formatDate($member['dob']); ?></td></tr>
        <tr><td><strong>Giới tính</strong></td><td><?php echo htmlspecialchars($member['gender'] ?? ''); ?></td></tr>
        <tr><td><strong>Chiều cao</strong></td><td><?php echo $member['height'] ?? '-'; ?> cm</td></tr>
        <tr><td><strong>Cân nặng</strong></td><td><?php echo $member['weight'] ?? '-'; ?> kg</td></tr>
        <tr><td><strong>Email</strong></td><td><?php echo htmlspecialchars($member['email'] ?? ''); ?></td></tr>
    </table>
</div>

<!-- Gói tập hiện tại -->
<?php if ($activeMembership): ?>
<div class="card mb-4" style="border-left: 4px solid #10b981;">
    <h3>✅ Gói tập hiện tại</h3>
    <table class="table">
        <tr><td><strong>Gói</strong></td><td><?php echo htmlspecialchars($activeMembership['package_name']); ?></td></tr>
        <tr><td><strong>Ngày bắt đầu</strong></td><td><?php echo formatDate($activeMembership['start_date']); ?></td></tr>
        <tr><td><strong>Ngày kết thúc</strong></td><td><?php echo formatDate($activeMembership['end_date']); ?></td></tr>
        <tr><td><strong>Buổi PT còn lại</strong></td><td><strong><?php echo $activeMembership['pt_remaining']; ?></strong> buổi</td></tr>
        <tr><td><strong>Trạng thái thanh toán</strong></td><td><?php echo htmlspecialchars($activeMembership['payment_status']); ?></td></tr>
    </table>
</div>
<?php else: ?>
<div class="card mb-4" style="border-left: 4px solid #ef4444;">
    <h3>❌ Chưa có gói tập nào</h3>
    <p>Hội viên chưa đăng ký gói. <a href="/register_member.php?id=<?php echo $member['id']; ?>">Đăng ký ngay</a></p>
</div>
<?php endif; ?>

<div class="card mb-4">
    <h3>📜 Lịch sử đăng ký gói</h3>
    <table class="table">
        <thead><tr><th>Gói</th><th>Bắt đầu</th><th>Kết thúc</th><th>PT</th><th>Trạng thái</th><th>Ngày tạo</th></tr></thead>
        <tbody>
            <?php if (empty($membershipHistory)): ?>
                <tr><td colspan="6" class="text-center">Chưa có lịch sử</td></tr>
            <?php else: foreach ($membershipHistory as $m): ?>
                <tr>
                    <td><?php echo htmlspecialchars($m['package_name']); ?></td>
                    <td><?php echo formatDate($m['start_date']); ?></td>
                    <td><?php echo formatDate($m['end_date']); ?></td>
                    <td><?php echo $m['pt_remaining']; ?></td>
                    <td><?php echo htmlspecialchars($m['payment_status']); ?></td>
                    <td><?php echo $m['created_at']; ?></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<div class="card mb-4">
    <h3>💳 Lịch sử thanh toán</h3>
    <table class="table">
        <thead><tr><th>ID</th><th>Số tiền</th><th>Phương thức</th><th>Trạng thái</th><th>Ngày</th></tr></thead>
        <tbody>
            <?php if (empty($payments)): ?>
                <tr><td colspan="5" class="text-center">Chưa có giao dịch</td></tr>
            <?php else: foreach ($payments as $p): ?>
                <tr>
                    <td><?php echo $p['id']; ?></td>
                    <td><?php echo number_format($p['amount'], 0, ',', '.'); ?> ₫</td>
                    <td><?php echo htmlspecialchars($p['method']); ?></td>
                    <td><?php echo htmlspecialchars($p['status']); ?></td>
                    <td><?php echo $p['payment_date']; ?></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/app/views/layouts/footer.php'; ?>
