<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/app/models/Service.php';

$serviceModel = new Service($pdo);

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    
    if ($action === 'add') {
        $data = [
            'name' => $_POST['name'],
            'description' => $_POST['description'] ?? null,
            'price' => $_POST['price']
        ];
        
        if ($serviceModel->create($data)) {
            setFlash('Thêm dịch vụ thành công!', 'success');
        } else {
            setFlash('Lỗi khi thêm dịch vụ', 'error');
        }
        
        header('Location: /services.php');
        exit;
    } elseif ($action === 'update' && isset($_POST['id'])) {
        $data = [
            'name' => $_POST['name'],
            'description' => $_POST['description'] ?? null,
            'price' => $_POST['price']
        ];
        
        if ($serviceModel->update($_POST['id'], $data)) {
            setFlash('Cập nhật dịch vụ thành công!', 'success');
        } else {
            setFlash('Lỗi khi cập nhật dịch vụ', 'error');
        }
        
        header('Location: /services.php');
        exit;
    } elseif ($action === 'delete' && isset($_POST['id'])) {
        if ($serviceModel->delete($_POST['id'])) {
            setFlash('Xóa dịch vụ thành công!', 'success');
        } else {
            setFlash('Lỗi khi xóa dịch vụ', 'error');
        }
        
        header('Location: /services.php');
        exit;
    }
}

$pageTitle = 'Dịch vụ';
include __DIR__ . '/app/views/layouts/header.php';

$services = $serviceModel->getAll();
$totalRevenue = $serviceModel->getTotalRevenue();
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1>💪 Quản lý Dịch vụ</h1>
        <p class="text-gray-600">Tổng cộng: <strong><?php echo count($services); ?></strong> dịch vụ</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('addServiceModal')">
        <i class="fas fa-plus"></i> Thêm dịch vụ
    </button>
</div>

<!-- Stats -->
<div class="grid-dashboard mb-6">
    <div class="stat-card">
        <h3>📋 Tổng dịch vụ</h3>
        <div class="value"><?php echo count($services); ?></div>
    </div>
    <div class="stat-card" style="border-left-color: #10b981;">
        <h3>💰 Tổng giá trị</h3>
        <div class="value" style="color: #10b981;"><?php echo number_format($totalRevenue, 0, ',', '.'); ?>đ</div>
    </div>
    <div class="stat-card" style="border-left-color: #8b5cf6;">
        <h3>📊 Giá trung bình</h3>
        <div class="value" style="color: #8b5cf6;">
            <?php 
            $avgPrice = count($services) > 0 ? $totalRevenue / count($services) : 0;
            echo number_format($avgPrice, 0, ',', '.');
            ?>đ
        </div>
    </div>
</div>

<!-- Services Table -->
<div class="card overflow-x-auto">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Tên dịch vụ</th>
                <th>Mô tả</th>
                <th>Giá (VNĐ)</th>
                <th>Hành động</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($services)): ?>
                <tr>
                    <td colspan="5" class="text-center py-8 text-gray-500">Không có dữ liệu</td>
                </tr>
            <?php else:
                foreach ($services as $s):
            ?>
                <tr>
                    <td><?php echo $s['id']; ?></td>
                    <td class="font-medium"><?php echo htmlspecialchars($s['name']); ?></td>
                    <td><?php echo htmlspecialchars($s['description'] ?? 'N/A'); ?></td>
                    <td><?php echo number_format($s['price'], 0, ',', '.'); ?>đ</td>
                    <td class="space-x-1">
                        <button class="btn btn-sm" style="background: #3b82f6; color: white;" onclick="editService(<?php echo $s['id']; ?>)">
                            <i class="fas fa-edit"></i> Sửa
                        </button>
                        <form method="POST" style="display: inline;" onsubmit="return confirm('Xóa dịch vụ?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger">
                                <i class="fas fa-trash"></i> Xóa
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<!-- Add Service Modal -->
<div id="addServiceModal" class="modal">
    <div class="modal-overlay-close"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h2>➕ Thêm dịch vụ mới</h2>
            <button class="modal-close" onclick="closeModal('addServiceModal')">&times;</button>
        </div>
        <form method="POST" class="modal-body">
            <input type="hidden" name="action" value="add">
            
            <div class="form-group">
                <label class="form-label">Tên dịch vụ *</label>
                <input type="text" name="name" class="form-control" required placeholder="Nhập tên dịch vụ">
            </div>

            <div class="form-group">
                <label class="form-label">Mô tả</label>
                <textarea name="description" class="form-control" rows="3" placeholder="Mô tả dịch vụ"></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Giá (VNĐ) *</label>
                <input type="number" name="price" class="form-control" required min="0" placeholder="100000">
            </div>

            <div class="modal-footer">
                <button type="button" class="btn" style="background: #6b7280; color: white;" onclick="closeModal('addServiceModal')">Hủy</button>
                <button type="submit" class="btn btn-primary">Thêm dịch vụ</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Service Modal -->
<div id="editServiceModal" class="modal">
    <div class="modal-overlay-close"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h2>✏️ Chỉnh sửa dịch vụ</h2>
            <button class="modal-close" onclick="closeModal('editServiceModal')">&times;</button>
        </div>
        <form method="POST" class="modal-body">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="editServiceId" value="">
            
            <div class="form-group">
                <label class="form-label">Tên dịch vụ *</label>
                <input type="text" name="name" id="editServiceName" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">Mô tả</label>
                <textarea name="description" id="editServiceDesc" class="form-control" rows="3"></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Giá (VNĐ) *</label>
                <input type="number" name="price" id="editServicePrice" class="form-control" required min="0">
            </div>

            <div class="modal-footer">
                <button type="button" class="btn" style="background: #6b7280; color: white;" onclick="closeModal('editServiceModal')">Hủy</button>
                <button type="submit" class="btn btn-primary">Cập nhật</button>
            </div>
        </form>
    </div>
</div>

<script>
const servicesData = <?php echo json_encode($services); ?>;

function editService(id) {
    const service = servicesData.find(s => s.id == id);
    if (!service) return;
    
    document.getElementById('editServiceId').value = service.id;
    document.getElementById('editServiceName').value = service.name;
    document.getElementById('editServiceDesc').value = service.description || '';
    document.getElementById('editServicePrice').value = service.price;
    
    openModal('editServiceModal');
}
</script>
