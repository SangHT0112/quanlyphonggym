<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/app/models/Member.php';
require_once __DIR__ . '/app/models/Membership.php';
require_once __DIR__ . '/app/models/MembershipPackage.php';

$memberModel = new Member($pdo);
$membershipModel = new Membership($pdo);
$packageModel = new MembershipPackage($pdo);

$memberId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$member = $memberModel->getById($memberId);
if (!$member) {
    setFlash('Không tìm thấy hội viên', 'error');
    header('Location: /members.php'); exit;
}

// Handle POST: register new package
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $packageId = intval($_POST['package_id']);
    $ptRemaining = intval($_POST['pt_remaining'] ?? 0);
    $paymentStatus = $_POST['payment_status'] ?? 'pending';

    // Get package to compute dates
    $pkg = $packageModel->getById($packageId);
    if (!$pkg) {
        setFlash('Gói không tồn tại', 'error');
    } else {
        $startDate = date('Y-m-d'); // Today
        $endDate = date('Y-m-d', strtotime($startDate . ' +' . intval($pkg['duration_months']) . ' months'));

        if ($membershipModel->register($memberId, $packageId, $startDate, $endDate, $ptRemaining, $paymentStatus)) {
            setFlash('Đăng ký gói thành công!', 'success');
        } else {
            setFlash('Lỗi khi đăng ký gói', 'error');
        }
    }
    header('Location: /member_profile.php?id=' . $memberId);
    exit;
}

$pageTitle = 'Đăng ký gói - ' . htmlspecialchars($member['name']);
include __DIR__ . '/app/views/layouts/header.php';
$packages = $packageModel->getForSelect();
?>

<div class="page-header">
    <div>
        <h1>📦 Đăng ký gói tập</h1>
        <p class="text-gray-600">Hội viên: <strong><?php echo htmlspecialchars($member['name']); ?></strong> (ID: <?php echo $member['id']; ?>)</p>
    </div>
    <a href="/member_profile.php?id=<?php echo $memberId; ?>" class="btn">Quay lại hồ sơ</a>
</div>

<div class="card" style="max-width: 600px;">
    <h3>Thông tin hội viên</h3>
    <p><strong>Họ tên:</strong> <?php echo htmlspecialchars($member['name']); ?></p>
    <p><strong>SĐT:</strong> <?php echo htmlspecialchars($member['phone']); ?></p>
    <p><strong>Email:</strong> <?php echo htmlspecialchars($member['email'] ?? ''); ?></p>
</div>

<div class="card" style="max-width: 600px;">
    <h3>Đăng ký gói tập mới</h3>
    <form method="POST">
        <input type="hidden" name="action" value="register">

        <div class="form-group">
            <label class="form-label">Chọn gói tập *</label>
            <?php if (empty($packages)): ?>
                <div class="text-red-600">⚠️ Chưa có gói nào. <a href="/packages.php">Tạo gói tại đây</a></div>
            <?php else: ?>
                <select name="package_id" id="packageSelect" class="form-control" required onchange="updateDates(); updatePT();">
                    <option value="">-- Chọn gói --</option>
                    <?php foreach ($packages as $p): ?>
                        <option value="<?php echo $p['id']; ?>" data-duration="<?php echo $p['duration_months']; ?>">
                            <?php echo htmlspecialchars($p['name']); ?> (<?php echo $p['duration_months']; ?> tháng) - <?php echo number_format($p['price'], 0, ',', '.'); ?> ₫
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Ngày bắt đầu</label>
                <input type="date" id="startDate" class="form-control" value="<?php echo date('Y-m-d'); ?>" readonly>
            </div>
            <div class="form-group">
                <label class="form-label">Ngày kết thúc</label>
                <input type="date" id="endDate" class="form-control" readonly>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Số buổi PT kèm theo</label>
            <input type="number" name="pt_remaining" id="ptRemaining" class="form-control" value="0" min="0">
        </div>

        <div class="form-group">
            <label class="form-label">Trạng thái thanh toán</label>
            <select name="payment_status" class="form-control">
                <option value="pending">Chưa thanh toán</option>
                <option value="paid">Đã thanh toán</option>
            </select>
        </div>

        <div style="margin-top: 20px;">
            <button type="submit" class="btn btn-primary">✅ Xác nhận đăng ký</button>
            <a href="/member_profile.php?id=<?php echo $memberId; ?>" class="btn" style="background: #6b7280; color: white;">Hủy</a>
        </div>
    </form>
</div>

<script>
function updateDates() {
    const select = document.getElementById('packageSelect');
    const option = select.selectedOptions[0];
    if (!option || !option.dataset.duration) return;

    const duration = parseInt(option.dataset.duration);
    const start = new Date();
    const end = new Date(start);
    end.setMonth(end.getMonth() + duration);

    document.getElementById('startDate').value = start.toISOString().split('T')[0];
    document.getElementById('endDate').value = end.toISOString().split('T')[0];
}

function updatePT() {
    // Could add logic to auto-fill PT based on package (optional)
}
</script>

<?php include __DIR__ . '/app/views/layouts/footer.php'; ?>
