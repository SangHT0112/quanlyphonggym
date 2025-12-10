<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/app/models/Payment.php';

$paymentModel = new Payment($pdo);
$payments = $paymentModel->getAll();

$pageTitle = 'Sổ Thu - Payments';
include __DIR__ . '/app/views/layouts/header.php';
?>

<div class="page-header">
    <div>
        <h1>💰 Danh sách thanh toán</h1>
        <p class="text-gray-600">Tổng: <strong><?php echo count($payments); ?></strong> giao dịch</p>
    </div>
</div>

<div class="card overflow-x-auto">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Member ID</th>
                <th>Gói</th>
                <th>Số tiền</th>
                <th>Phương thức</th>
                <th>Trạng thái</th>
                <th>Ngày</th>
                <th>Ghi chú</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($payments)): ?>
                <tr><td colspan="8" class="text-center">Chưa có giao dịch</td></tr>
            <?php else: foreach ($payments as $p): ?>
                <tr>
                    <td><?php echo $p['id']; ?></td>
                    <td><a href="/member_profile.php?id=<?php echo $p['member_id']; ?>"><?php echo $p['member_id']; ?></a></td>
                    <td><?php echo htmlspecialchars($p['package_name'] ?? ''); ?></td>
                    <td><?php echo number_format($p['amount'], 0, ',', '.'); ?></td>
                    <td><?php echo htmlspecialchars($p['method']); ?></td>
                    <td><?php echo htmlspecialchars($p['status']); ?></td>
                    <td><?php echo $p['payment_date']; ?></td>
                    <td><?php echo htmlspecialchars($p['note'] ?? ''); ?></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/app/views/layouts/footer.php'; ?>
