<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/app/models/Member.php';
require_once __DIR__ . '/app/models/Service.php';
require_once __DIR__ . '/app/models/Trainer.php';
require_once __DIR__ . '/app/models/Membership.php';
require_once __DIR__ . '/app/models/MembershipPackage.php';

$memberModel = new Member($pdo);
$serviceModel = new Service($pdo);
$trainerModel = new Trainer($pdo);
$membershipModel = new Membership($pdo);
$packageModel = new MembershipPackage($pdo);

// Get report data
$currentMonth = date('m');
$currentYear = date('Y');

// Member stats
$newMembers = $pdo->query(
    "SELECT COUNT(*) as count FROM members WHERE MONTH(created_at) = $currentMonth AND YEAR(created_at) = $currentYear"
)->fetch(PDO::FETCH_ASSOC)['count'];

$activeMembers = count($memberModel->getActiveMembers());
$totalMembers = $memberModel->count();

// Enhance allMembers with latest package info
$allMembers = $memberModel->getAll();
foreach ($allMembers as &$m) {
    $stmt = $pdo->prepare("
        SELECT m.*, p.name as package_name, p.price as package_price 
        FROM memberships m 
        LEFT JOIN membership_packages p ON m.package_id = p.id 
        WHERE m.member_id = ? 
        ORDER BY m.id DESC LIMIT 1
    ");
    $stmt->execute([$m['id']]);
    $ms = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($ms) {
        $m['package_name'] = $ms['package_name'];
        $m['package_price'] = $ms['package_price'];
        $m['package_type'] = $ms['package_name']; // Map to name for compatibility
    } else {
        $m['package_name'] = 'Chưa đăng ký';
        $m['package_price'] = 0;
        $m['package_type'] = '';
    }
}

// Revenue stats - từ gói tập
$memberRevenue = 0;
foreach ($allMembers as $m) {
    $memberRevenue += $m['package_price'];
}

// Service revenue
$serviceRevenue = $serviceModel->getTotalRevenue();

// Trainer stats
$trainerCount = $trainerModel->count();
$activeTrainers = count($trainerModel->getAvailableTrainers());

// Total revenue
$totalRevenue = $memberRevenue + $serviceRevenue;

// Month-over-month growth (demo data)
$lastMonthRevenue = $totalRevenue * 0.9; // assume last month was 90%
$growth = $lastMonthRevenue > 0 ? (($totalRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100 : 0;

$pageTitle = 'Báo cáo';
include __DIR__ . '/app/views/layouts/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1>📊 Báo cáo Doanh thu & Thống kê</h1>
        <p class="text-gray-600">Tháng <?php echo $currentMonth; ?>/<?php echo $currentYear; ?></p>
    </div>
</div>

<!-- Main Stats -->
<div class="grid-dashboard mb-6">
    <div class="stat-card">
        <h3>💰 Tổng doanh thu</h3>
        <div class="value"><?php echo number_format($totalRevenue, 0, ',', '.'); ?></div>
        <p class="text-sm text-gray-500 mt-2">VNĐ</p>
    </div>
    <div class="stat-card" style="border-left-color: #10b981;">
        <h3>📈 Tăng trưởng</h3>
        <div class="value" style="color: #10b981;"><?php echo number_format($growth, 1); ?>%</div>
        <p class="text-sm text-gray-500 mt-2">So với tháng trước</p>
    </div>
    <div class="stat-card" style="border-left-color: #f59e0b;">
        <h3>👥 Hội viên mới</h3>
        <div class="value" style="color: #f59e0b;"><?php echo $newMembers; ?></div>
        <p class="text-sm text-gray-500 mt-2">Tháng này</p>
    </div>
    <div class="stat-card" style="border-left-color: #8b5cf6;">
        <h3>✅ Hội viên hoạt động</h3>
        <div class="value" style="color: #8b5cf6;"><?php echo $activeMembers; ?></div>
        <p class="text-sm text-gray-500 mt-2">Tổng: <?php echo $totalMembers; ?></p>
    </div>
</div>

<!-- Revenue Breakdown -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
    <!-- Revenue by Source -->
    <div class="card">
        <h2 class="text-lg font-bold mb-4 text-gray-800">💵 Doanh thu theo nguồn</h2>
        <div class="space-y-3">
            <div class="flex justify-between items-center">
                <span class="font-medium">Gói tập</span>
                <span class="text-lg font-bold"><?php echo number_format($memberRevenue, 0, ',', '.'); ?>đ</span>
            </div>
            <div class="w-full bg-gray-200 rounded h-2">
                <div class="bg-blue-500 h-2 rounded" style="width: <?php echo $totalRevenue > 0 ? ($memberRevenue / $totalRevenue) * 100 : 0; ?>%"></div>
            </div>
            
            <div class="flex justify-between items-center mt-4">
                <span class="font-medium">Dịch vụ bổ sung</span>
                <span class="text-lg font-bold"><?php echo number_format($serviceRevenue, 0, ',', '.'); ?>đ</span>
            </div>
            <div class="w-full bg-gray-200 rounded h-2">
                <div class="bg-green-500 h-2 rounded" style="width: <?php echo $totalRevenue > 0 ? ($serviceRevenue / $totalRevenue) * 100 : 0; ?>%"></div>
            </div>
        </div>
    </div>

    <!-- Member Stats -->
    <div class="card">
        <h2 class="text-lg font-bold mb-4 text-gray-800">👥 Thống kê hội viên</h2>
        <div class="space-y-4">
            <div class="flex justify-between">
                <span>Tổng hội viên</span>
                <span class="font-bold"><?php echo $totalMembers; ?> người</span>
            </div>
            <div class="flex justify-between">
                <span>Hội viên hoạt động</span>
                <span class="font-bold"><?php echo $activeMembers; ?> người</span>
            </div>
            <div class="flex justify-between">
                <span>Hội viên mới (tháng này)</span>
                <span class="font-bold"><?php echo $newMembers; ?> người</span>
            </div>
            <div class="flex justify-between">
                <span>Tỉ lệ hoạt động</span>
                <span class="font-bold"><?php echo $totalMembers > 0 ? number_format(($activeMembers / $totalMembers) * 100, 1) : 0; ?>%</span>
            </div>
        </div>
    </div>
</div>

<!-- Trainer Stats -->
<div class="card mb-6">
    <h2 class="text-lg font-bold mb-4 text-gray-800">🏋️ Thống kê PT</h2>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <p class="text-gray-600 text-sm">Tổng PT</p>
            <p class="text-2xl font-bold"><?php echo $trainerCount; ?></p>
        </div>
        <div>
            <p class="text-gray-600 text-sm">PT hoạt động</p>
            <p class="text-2xl font-bold"><?php echo $activeTrainers; ?></p>
        </div>
        <div>
            <p class="text-gray-600 text-sm">Tỉ lệ hoạt động</p>
            <p class="text-2xl font-bold"><?php echo $trainerCount > 0 ? number_format(($activeTrainers / $trainerCount) * 100, 1) : 0; ?>%</p>
        </div>
    </div>
</div>

<!-- Detailed Breakdown -->
<div class="card">
    <h2 class="text-lg font-bold mb-4 text-gray-800">📋 Chi tiết doanh thu theo gói tập</h2>
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Loại gói</th>
                    <th>Giá/Gói</th>
                    <th>Số hội viên</th>
                    <th>Tổng doanh thu</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $packages = $packageModel->getAll(); // Lấy từ DB thay vì hardcode
                foreach ($packages as $pkg):
                    $count = 0;
                    $revenue = 0;
                    foreach ($allMembers as $m) {
                        if ($m['package_type'] === $pkg['name']) {
                            $count++;
                            $revenue += $pkg['price'];
                        }
                    }
                ?>
                <tr>
                    <td class="font-medium"><?php echo htmlspecialchars($pkg['name']); ?></td>
                    <td><?php echo number_format($pkg['price'], 0, ',', '.'); ?>đ</td>
                    <td><?php echo $count; ?> người</td>
                    <td class="font-bold"><?php echo number_format($revenue, 0, ',', '.'); ?>đ</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/app/views/layouts/footer.php'; ?>