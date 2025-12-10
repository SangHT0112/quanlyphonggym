<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/app/models/Equipment.php';

$equipmentModel = new Equipment($pdo);

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    
    if ($action === 'add') {
        $data = [
            'name' => $_POST['name'],
            'type' => $_POST['type'],
            'quantity' => $_POST['quantity'] ?? 1,
            'status' => $_POST['status'] ?? 'Hoạt động',
            'last_maintenance' => $_POST['last_maintenance'] ?? null,
            'next_maintenance' => $_POST['next_maintenance'] ?? null
        ];
        
        if ($equipmentModel->create($data)) {
            setFlash('Thêm thiết bị thành công!', 'success');
        } else {
            setFlash('Lỗi khi thêm thiết bị', 'error');
        }
        
        header('Location: /equipment.php');
        exit;
    } elseif ($action === 'update' && isset($_POST['id'])) {
        $data = [
            'name' => $_POST['name'],
            'type' => $_POST['type'],
            'quantity' => $_POST['quantity'],
            'status' => $_POST['status'],
            'last_maintenance' => $_POST['last_maintenance'] ?? null,
            'next_maintenance' => $_POST['next_maintenance'] ?? null
        ];
        
        if ($equipmentModel->update($_POST['id'], $data)) {
            setFlash('Cập nhật thiết bị thành công!', 'success');
        } else {
            setFlash('Lỗi khi cập nhật thiết bị', 'error');
        }
        
        header('Location: /equipment.php');
        exit;
    } elseif ($action === 'delete' && isset($_POST['id'])) {
        if ($equipmentModel->delete($_POST['id'])) {
            setFlash('Xóa thiết bị thành công!', 'success');
        } else {
            setFlash('Lỗi khi xóa thiết bị', 'error');
        }
        
        header('Location: /equipment.php');
        exit;
    }
}

// Handle GET 'edit' parameter: Set flash message and redirect to clean URL to avoid auto-open
if (isset($_GET['edit']) && $_GET['edit']) {
    $editId = $_GET['edit'];
    if ($equipmentModel->getById($editId)) {
        setFlash('Sẵn sàng chỉnh sửa thiết bị ID: ' . $editId . '. Vui lòng bấm nút "Sửa" để mở form.', 'info');
    } else {
        setFlash('Không tìm thấy thiết bị để chỉnh sửa.', 'warning');
    }
    // Redirect to clean URL (giữ filter nếu có)
    $redirectUrl = '/equipment.php';
    if (isset($_GET['filter']) && $_GET['filter']) {
        $redirectUrl .= '?filter=' . urlencode($_GET['filter']);
    }
    header('Location: ' . $redirectUrl);
    exit;
}

$pageTitle = 'Quản lý Thiết bị';
include __DIR__ . '/app/views/layouts/header.php';

$equipmentList = $equipmentModel->getAll();
$filter = $_GET['filter'] ?? 'all';

if ($filter !== 'all') {
    $equipmentList = $equipmentModel->getByStatus(ucfirst($filter));
}
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1>⚙️ Quản lý Thiết bị</h1>
        <p class="text-gray-600">Tổng cộng: <strong><?php echo count($equipmentList); ?></strong> thiết bị</p>
    </div>
    <button class="btn btn-primary" id="addEquipmentButton" type="button">
        <i class="fas fa-plus"></i> Thêm thiết bị
    </button>
</div>

<!-- Filter Tabs -->
<div class="card mb-6">
    <div class="flex gap-2 flex-wrap">
        <a href="/equipment.php" class="btn" style="<?php echo $filter === 'all' ? 'background: #2563eb; color: white;' : 'background: #e5e7eb;'; ?>">
            Tất cả (<?php echo count($equipmentModel->getAll()); ?>)
        </a>
        <a href="/equipment.php?filter=hoạt%20động" class="btn" style="<?php echo $filter === 'hoạt động' ? 'background: #10b981; color: white;' : 'background: #e5e7eb;'; ?>">
            Hoạt động (<?php echo count($equipmentModel->getByStatus('Hoạt động')); ?>)
        </a>
        <a href="/equipment.php?filter=sửa%20chữa" class="btn" style="<?php echo $filter === 'sửa chữa' ? 'background: #f59e0b; color: white;' : 'background: #e5e7eb;'; ?>">
            Sửa chữa (<?php echo count($equipmentModel->getByStatus('Sửa chữa')); ?>)
        </a>
        <a href="/equipment.php?filter=ngừng%20sử%20dụng" class="btn" style="<?php echo $filter === 'ngừng sử dụng' ? 'background: #ef4444; color: white;' : 'background: #e5e7eb;'; ?>">
            Ngừng (<?php echo count($equipmentModel->getByStatus('Ngừng sử dụng')); ?>)
        </a>
    </div>
</div>

<!-- Equipment Table -->
<div class="card overflow-x-auto">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Tên thiết bị</th>
                <th>Loại</th>
                <th>Số lượng</th>
                <th>Trạng thái</th>
                <th>Bảo trì tiếp theo</th>
                <th>Hành động</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($equipmentList)): ?>
                <tr>
                    <td colspan="7" class="text-center py-8 text-gray-500">Không có dữ liệu</td>
                </tr>
            <?php else:
                foreach ($equipmentList as $e):
                    $needsMaintenance = !empty($e['next_maintenance']) && strtotime($e['next_maintenance']) <= time();
            ?>
                <tr>
                    <td><?php echo $e['id']; ?></td>
                    <td class="font-medium"><?php echo htmlspecialchars($e['name']); ?></td>
                    <td><?php echo htmlspecialchars($e['type']); ?></td>
                    <td><?php echo $e['quantity']; ?></td>
                    <td>
                        <span class="badge <?php echo $e['status'] === 'Hoạt động' ? 'badge-success' : ($e['status'] === 'Sửa chữa' ? 'badge-warning' : 'badge-danger'); ?>">
                            <?php echo htmlspecialchars($e['status']); ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($needsMaintenance): ?>
                            <span class="badge badge-danger">⚠️ <?php echo formatDate($e['next_maintenance']); ?></span>
                        <?php elseif (!empty($e['next_maintenance'])): ?>
                            <span class="badge badge-info"><?php echo formatDate($e['next_maintenance']); ?></span>
                        <?php else: ?>
                            <span class="text-gray-500">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="space-x-1">
                        <button class="btn btn-sm" style="background: #3b82f6; color: white;" onclick="editEquipment(<?php echo $e['id']; ?>)">
                            <i class="fas fa-edit"></i> Sửa
                        </button>
                        <form method="POST" style="display: inline;" onsubmit="return confirm('Xóa thiết bị?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $e['id']; ?>">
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

<!-- Add Equipment Modal -->
<div id="addEquipmentModal" class="modal" style="display: none;">
    <div class="modal-overlay-close" onclick="closeModal('addEquipmentModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h2>➕ Thêm thiết bị mới</h2>
            <button class="modal-close" onclick="closeModal('addEquipmentModal')">&times;</button>
        </div>
        <form method="POST" class="modal-body">
            <input type="hidden" name="action" value="add">
            
            <div class="form-group">
                <label class="form-label">Tên thiết bị *</label>
                <input type="text" name="name" class="form-control" required placeholder="VD: Treadmill, Dumbbell...">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Loại thiết bị *</label>
                    <input type="text" name="type" class="form-control" required placeholder="VD: Cardio, Strength...">
                </div>
                <div class="form-group">
                    <label class="form-label">Số lượng *</label>
                    <input type="number" name="quantity" class="form-control" required value="1" min="1">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Trạng thái</label>
                    <select name="status" class="form-control">
                        <option value="Hoạt động">Hoạt động</option>
                        <option value="Sửa chữa">Sửa chữa</option>
                        <option value="Ngừng sử dụng">Ngừng sử dụng</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Bảo trì cuối</label>
                    <input type="date" name="last_maintenance" class="form-control">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Bảo trì tiếp theo</label>
                <input type="date" name="next_maintenance" class="form-control">
            </div>

            <div class="modal-footer">
                <button type="button" class="btn" style="background: #6b7280; color: white;" onclick="closeModal('addEquipmentModal')">Hủy</button>
                <button type="submit" class="btn btn-primary">Thêm thiết bị</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Equipment Modal -->
<div id="editEquipmentModal" class="modal" style="display: none;">
    <div class="modal-overlay-close" onclick="closeModal('editEquipmentModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h2>✏️ Chỉnh sửa thiết bị</h2>
            <button class="modal-close" onclick="closeModal('editEquipmentModal')">&times;</button>
        </div>
        <form method="POST" class="modal-body">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="editEquipmentId" value="">
            
            <div class="form-group">
                <label class="form-label">Tên thiết bị *</label>
                <input type="text" name="name" id="editEquipmentName" class="form-control" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Loại thiết bị *</label>
                    <input type="text" name="type" id="editEquipmentType" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Số lượng *</label>
                    <input type="number" name="quantity" id="editEquipmentQty" class="form-control" required min="1">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Trạng thái</label>
                    <select name="status" id="editEquipmentStatus" class="form-control">
                        <option value="Hoạt động">Hoạt động</option>
                        <option value="Sửa chữa">Sửa chữa</option>
                        <option value="Ngừng sử dụng">Ngừng sử dụng</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Bảo trì cuối</label>
                    <input type="date" name="last_maintenance" id="editEquipmentLastMaint" class="form-control">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Bảo trì tiếp theo</label>
                <input type="date" name="next_maintenance" id="editEquipmentNextMaint" class="form-control">
            </div>

            <div class="modal-footer">
                <button type="button" class="btn" style="background: #6b7280; color: white;" onclick="closeModal('editEquipmentModal')">Hủy</button>
                <button type="submit" class="btn btn-primary">Cập nhật</button>
            </div>
        </form>
    </div>
</div>

<script>
// Đảm bảo script chạy sau khi DOM load
document.addEventListener('DOMContentLoaded', function() {
    // Dữ liệu thiết bị cho modal edit
    let equipmentData = [];
    try {
        equipmentData = <?php echo json_encode($equipmentList); ?>;
    } catch (e) {
        console.error('Lỗi load dữ liệu equipment:', e);
    }

    // Function mở modal
    window.openModal = function(modalId) {
        console.log('Opening modal:', modalId);
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'flex';
            modal.style.zIndex = '1000';
            document.body.style.overflow = 'hidden';
        } else {
            console.error('Modal not found:', modalId);
        }
    };

    // Function đóng modal
    window.closeModal = function(modalId) {
        console.log('Closing modal:', modalId);
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    };

    // Event listener cho nút Thêm
    const addButton = document.getElementById('addEquipmentButton');
    if (addButton) {
        addButton.addEventListener('click', function() {
            openModal('addEquipmentModal');
        });
    }

    // Function editEquipment
    window.editEquipment = function(id) {
        const equip = equipmentData.find(e => e.id == id);
        if (!equip) {
            console.error('Equipment not found:', id);
            return;
        }
        
        // Điền dữ liệu vào form edit
        document.getElementById('editEquipmentId').value = equip.id;
        document.getElementById('editEquipmentName').value = equip.name || '';
        document.getElementById('editEquipmentType').value = equip.type || '';
        document.getElementById('editEquipmentQty').value = equip.quantity || 1;
        document.getElementById('editEquipmentStatus').value = equip.status || 'Hoạt động';
        document.getElementById('editEquipmentLastMaint').value = equip.last_maintenance || '';
        document.getElementById('editEquipmentNextMaint').value = equip.next_maintenance || '';
        
        openModal('editEquipmentModal');
    };

    // Đóng modal khi nhấn ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const openModals = document.querySelectorAll('.modal[style*="flex"], .modal[style*="block"]');
            openModals.forEach(modal => {
                modal.style.display = 'none';
                document.body.style.overflow = '';
            });
        }
    });

    console.log('Equipment script loaded. Data length:', equipmentData.length);
});

// Thêm CSS inline cho modal
const modalStyle = document.createElement('style');
modalStyle.textContent = `
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
        justify-content: center;
        align-items: center;
    }
    .modal-dialog {
        background: white;
        border-radius: 8px;
        max-width: 500px;
        width: 90%;
        max-height: 90vh;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
    }
    .modal-overlay-close {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        cursor: pointer;
    }
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem;
        border-bottom: 1px solid #eee;
    }
    .modal-close {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
    }
    .modal-body {
        padding: 1rem;
        flex: 1;
    }
    .modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 1rem;
        padding: 1rem;
        border-top: 1px solid #eee;
    }
    .form-group {
        margin-bottom: 1rem;
    }
    .form-row {
        display: flex;
        gap: 1rem;
    }
    .form-row .form-group {
        flex: 1;
    }
    .form-label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: bold;
    }
    .form-control {
        width: 100%;
        padding: 0.5rem;
        border: 1px solid #ccc;
        border-radius: 4px;
        box-sizing: border-box;
    }
    @media (max-width: 640px) {
        .form-row {
            flex-direction: column;
        }
    }
`;
document.head.appendChild(modalStyle);
</script>

<?php include __DIR__ . '/app/views/layouts/footer.php'; ?>