<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/app/models/Member.php';
require_once __DIR__ . '/app/models/Equipment.php';
require_once __DIR__ . '/app/models/Trainer.php';

// Initialize models
$memberModel = new Member($pdo);
$equipmentModel = new Equipment($pdo);
$trainerModel = new Trainer($pdo);

// Get statistics
$totalMembers = $memberModel->count();
$activeMembers = count($memberModel->getActiveMembers());
$expiredMembers = count($memberModel->getExpiredMembers());
$totalTrainers = $trainerModel->count();
$totalEquipment = $equipmentModel->count();
$maintenanceEquipment = count($equipmentModel->getMaintenanceNeeded());

$pageTitle = 'Tổng quan';
include __DIR__ . '/app/views/layouts/header.php';
?>

<div class="page-header mb-2">
    <div>
        <h1>📊 Tổng quan hệ thống</h1>
        <p class="text-gray-600">Thống kê quản lý phòng tập PowerGym</p>
    </div>
</div>

<!-- Main Statistics -->
<div class="grid-dashboard">
    <div class="stat-card">
        <h3>👥 Hội viên</h3>
        <div class="value"><?php echo $totalMembers; ?></div>
        <p class="text-sm text-gray-500 mt-2">Đang hoạt động: <strong><?php echo $activeMembers; ?></strong></p>
    </div>
    <div class="stat-card" style="border-left-color: #10b981;">
        <h3>🏋️ PT</h3>
        <div class="value" style="color: #10b981;"><?php echo $totalTrainers; ?></div>
        <p class="text-sm text-gray-500 mt-2">Huấn luyện viên chuyên nghiệp</p>
    </div>
    <div class="stat-card" style="border-left-color: #f59e0b;">
        <h3>⚙️ Thiết bị</h3>
        <div class="value" style="color: #f59e0b;"><?php echo $totalEquipment; ?></div>
        <p class="text-sm text-gray-500 mt-2">Bảo trì: <strong><?php echo $maintenanceEquipment; ?></strong></p>
    </div>
</div>

<!-- Quick Actions -->
<div class="card mb-8">
    <h2 class="text-xl font-bold mb-4 text-gray-800">🚀 Hành động nhanh</h2>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <a href="/members.php?action=add" class="btn btn-primary w-full text-center">
            ➕ Thêm hội viên
        </a>
        <a href="/trainers.php?action=add" class="btn btn-secondary w-full text-center">
            ➕ Thêm PT
        </a>
        <a href="/equipment.php?action=add" class="btn btn-primary w-full text-center">
            ➕ Thêm thiết bị
        </a>
        <a href="/services.php?action=add" class="btn btn-secondary w-full text-center">
            ➕ Thêm dịch vụ
        </a>
    </div>
</div>

<!-- Recent Activities -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Expired Members -->
    <div class="card">
        <h2 class="text-lg font-bold mb-4 text-gray-800">⚠️ Gói tập sắp hết hạn</h2>
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tên hội viên</th>
                        <th>Ngày hết</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $expiredList = $memberModel->getExpiredMembers();
                    if (empty($expiredList)): 
                    ?>
                        <tr>
                            <td colspan="3" class="text-center text-gray-500 py-8">Không có gói tập hết hạn</td>
                        </tr>
                    <?php 
                    else:
                        foreach (array_slice($expiredList, 0, 5) as $member): 
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($member['name']); ?></td>
                          
                            <td>
                                <a href="/members.php?id=<?php echo $member['id']; ?>&action=edit" class="text-blue-600 hover:underline text-sm">
                                    Xem
                                </a>
                            </td>
                        </tr>
                    <?php 
                        endforeach;
                    endif; 
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Equipment Maintenance -->
    <div class="card">
        <h2 class="text-lg font-bold mb-4 text-gray-800">🔧 Thiết bị cần bảo trì</h2>
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tên thiết bị</th>
                        <th>Ngày bảo trì</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $maintenanceList = $equipmentModel->getMaintenanceNeeded();
                    if (empty($maintenanceList)): 
                    ?>
                        <tr>
                            <td colspan="3" class="text-center text-gray-500 py-8">Tất cả thiết bị đều sạch</td>
                        </tr>
                    <?php 
                    else:
                        foreach (array_slice($maintenanceList, 0, 5) as $equipment): 
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($equipment['name']); ?></td>
                            <td>
                                <span class="badge badge-warning">
                                    <?php echo formatDate($equipment['next_maintenance']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="/equipment.php?id=<?php echo $equipment['id']; ?>&action=edit" class="text-blue-600 hover:underline text-sm">
                                    Xem
                                </a>
                            </td>
                        </tr>
                    <?php 
                        endforeach;
                    endif; 
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/app/views/layouts/footer.php'; ?>