<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/app/models/Member.php';
require_once __DIR__ . '/app/models/MembershipPackage.php';

$memberModel = new Member($pdo);
$packageModel = new MembershipPackage($pdo);

// Filters
$filter = $_GET['filter'] ?? '';
$members = $memberModel->getAll();

// Compute expiring soon flag (within 7 days)
$today = new DateTime();
$soonThreshold = (new DateTime())->modify('+7 days');

// Optionally filter
if ($filter === 'expiring') {
    $members = array_filter($members, function($m) use ($today, $soonThreshold) {
        if (empty($m['end_date'])) return false;
        $end = DateTime::createFromFormat('Y-m-d', $m['end_date']);
        if (!$end) return false;
        return $end >= $today && $end <= $soonThreshold;
    });
}

$pageTitle = 'Quản lý Đăng ký & Gói tập';
include __DIR__ . '/app/views/layouts/header.php';
$packages = $packageModel->getForSelect();
?>

<div class="page-header">
    <div>
        <h1>📋 Danh sách đăng ký hội viên</h1>
        <p class="text-gray-600">Tổng: <strong><?php echo count($members); ?></strong></p>
    </div>
    <div>
        <a href="/subscriptions.php" class="btn">Tất cả</a>
        <a href="/subscriptions.php?filter=expiring" class="btn btn-warning">Sắp hết hạn (7 ngày)</a>
        <a href="/packages.php" class="btn">Quản lý gói</a>
    </div>
</div>

<div class="card overflow-x-auto">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Họ tên</th>
                <th>SĐT</th>
                <th>Gói hiện tại</th>
                <th>Bắt đầu</th>
                <th>Hết hạn</th>
                <th>Trạng thái</th>
                <th>Hành động</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($members)): ?>
                <tr><td colspan="8" class="text-center">Không có dữ liệu</td></tr>
            <?php else: foreach ($members as $m):
                $end = $m['end_date'] ? DateTime::createFromFormat('Y-m-d', $m['end_date']) : null;
                $isExpired = $end ? ($end < $today) : false;
                $isExpiringSoon = $end ? ($end >= $today && $end <= $soonThreshold) : false;
            ?>
            <tr>
                <td><?php echo $m['id']; ?></td>
                <td><?php echo htmlspecialchars($m['name']); ?></td>
                <td><?php echo htmlspecialchars($m['phone']); ?></td>
                <td><?php echo htmlspecialchars($m['package_type']); ?></td>
                <td><?php echo $m['start_date'] ? formatDate($m['start_date']) : '-'; ?></td>
                <td>
                    <?php if ($m['end_date']): ?>
                        <span class="badge <?php echo $isExpired ? 'badge-danger' : ($isExpiringSoon ? 'badge-warning' : 'badge-success'); ?>">
                            <?php echo formatDate($m['end_date']); ?>
                        </span>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($m['payment_status'] ?? ''); ?></td>
                <td>
                    <a class="btn btn-sm" href="/member_profile.php?id=<?php echo $m['id']; ?>">Xem</a>
                    <button class="btn btn-sm btn-success" onclick="openPurchaseModal(<?php echo $m['id']; ?>)">Mua gói</button>
                    <button class="btn btn-sm" onclick="openRenewModal(<?php echo $m['id']; ?>)">Gia hạn</button>
                </td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<!-- Reuse small purchase/renew modals posting to members.php -->
<div id="purchaseModal" class="modal" style="display:none;">
    <div class="modal-overlay-close" onclick="closeModal('purchaseModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header"><h2>🛒 Mua gói</h2><button class="modal-close" onclick="closeModal('purchaseModal')">&times;</button></div>
        <form method="POST" action="/members.php" class="modal-body">
            <input type="hidden" name="action" value="purchase">
            <input type="hidden" name="member_id" id="purchaseMemberId" value="">
            <?php if (empty($packages)): ?>
                <div class="text-center text-red-600">Chưa có gói. Tạo gói tại <a href="/packages.php">Gói tập</a>.</div>
            <?php else: ?>
                <div class="form-group"><label>Chọn gói</label>
                    <select name="package_id" id="purchasePackageSelect" class="form-control" required>
                        <option value="">-- Chọn gói --</option>
                        <?php foreach ($packages as $p): ?>
                            <option value="<?php echo $p['id']; ?>" data-price="<?php echo $p['price']; ?>"><?php echo htmlspecialchars($p['name']); ?> - <?php echo number_format($p['price'],0,',','.'); ?> ₫</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Số tiền</label><input type="number" name="amount" id="purchaseAmount" class="form-control"></div>
                <div class="form-group"><label>Phương thức</label>
                    <select name="method" class="form-control"><option value="cash">Tiền mặt</option><option value="card">Thẻ</option></select>
                </div>
                <div class="modal-footer"><button type="button" class="btn" onclick="closeModal('purchaseModal')">Hủy</button><button type="submit" class="btn btn-primary">Xác nhận</button></div>
            <?php endif; ?>
        </form>
    </div>
</div>

<div id="renewModal" class="modal" style="display:none;">
    <div class="modal-overlay-close" onclick="closeModal('renewModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header"><h2>🔁 Gia hạn</h2><button class="modal-close" onclick="closeModal('renewModal')">&times;</button></div>
        <form method="POST" action="/members.php" class="modal-body">
            <input type="hidden" name="action" value="renew">
            <input type="hidden" name="member_id" id="renewMemberId" value="">
            <?php if (empty($packages)): ?>
                <div class="text-center text-red-600">Chưa có gói. Tạo gói tại <a href="/packages.php">Gói tập</a>.</div>
            <?php else: ?>
                <div class="form-group"><label>Chọn gói</label>
                    <select name="package_id" id="renewPackageSelect" class="form-control" required>
                        <option value="">-- Chọn gói --</option>
                        <?php foreach ($packages as $p): ?>
                            <option value="<?php echo $p['id']; ?>" data-price="<?php echo $p['price']; ?>"><?php echo htmlspecialchars($p['name']); ?> - <?php echo number_format($p['price'],0,',','.'); ?> ₫</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Số tiền</label><input type="number" name="amount" id="renewAmount" class="form-control"></div>
                <div class="form-group"><label>Phương thức</label>
                    <select name="method" class="form-control"><option value="cash">Tiền mặt</option><option value="card">Thẻ</option></select>
                </div>
                <div class="modal-footer"><button type="button" class="btn" onclick="closeModal('renewModal')">Hủy</button><button type="submit" class="btn btn-primary">Xác nhận</button></div>
            <?php endif; ?>
        </form>
    </div>
</div>

<script>
function openPurchaseModal(memberId){ document.getElementById('purchaseMemberId').value = memberId; document.getElementById('purchasePackageSelect').selectedIndex = 0; document.getElementById('purchaseAmount').value = ''; openModal('purchaseModal'); }
function openRenewModal(memberId){ document.getElementById('renewMemberId').value = memberId; document.getElementById('renewPackageSelect').selectedIndex = 0; document.getElementById('renewAmount').value = ''; openModal('renewModal'); }
// autofill prices
document.addEventListener('change', function(e){ if(e.target && e.target.matches('#purchasePackageSelect')){ const opt=e.target.selectedOptions[0]; if(opt && opt.dataset.price) document.getElementById('purchaseAmount').value = opt.dataset.price;} if(e.target && e.target.matches('#renewPackageSelect')){ const opt=e.target.selectedOptions[0]; if(opt && opt.dataset.price) document.getElementById('renewAmount').value = opt.dataset.price;} });
</script>

<?php include __DIR__ . '/app/views/layouts/footer.php'; ?>
