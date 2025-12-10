<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/app/models/MembershipPackage.php';

$packageModel = new MembershipPackage($pdo);

// Handle POST actions: create, update, delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    if ($action === 'create') {
        $data = [
            'name' => $_POST['name'],
            'duration_months' => intval($_POST['duration_months']),
            'price' => floatval($_POST['price']),
            'description' => $_POST['description'] ?? null
        ];
        if ($packageModel->create($data)) {
            setFlash('Tạo gói tập thành công', 'success');
        } else {
            setFlash('Lỗi khi tạo gói', 'error');
        }
    } elseif ($action === 'update' && isset($_POST['id'])) {
        $id = intval($_POST['id']);
        $data = [
            'name' => $_POST['name'],
            'duration_months' => intval($_POST['duration_months']),
            'price' => floatval($_POST['price']),
            'description' => $_POST['description'] ?? null
        ];
        if ($packageModel->update($id, $data)) {
            setFlash('Cập nhật gói thành công', 'success');
        } else {
            setFlash('Lỗi khi cập nhật gói', 'error');
        }
    } elseif ($action === 'delete' && isset($_POST['id'])) {
        $id = intval($_POST['id']);
        if ($packageModel->delete($id)) {
            setFlash('Xóa gói thành công', 'success');
        } else {
            setFlash('Lỗi khi xóa gói', 'error');
        }
    }

    header('Location: /packages.php');
    exit;
}

$pageTitle = 'Quản lý Gói tập';
include __DIR__ . '/app/views/layouts/header.php';
$packages = $packageModel->getForSelect();
?>

<div class="page-header">
    <div>
        <h1>📦 Quản lý Gói tập</h1>
        <p class="text-gray-600">Tổng: <strong><?php echo count($packages); ?></strong> gói</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('addPackageModal')"><i class="fas fa-plus"></i> Thêm gói</button>
</div>

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Tên</th>
                <th>Thời lượng (tháng)</th>
                <th>Giá (VND)</th>
                <th>Mô tả</th>
                <th>Hành động</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($packages)): ?>
                <tr><td colspan="6" class="text-center">Chưa có gói nào</td></tr>
            <?php else: foreach ($packages as $p): ?>
                <tr>
                    <td><?php echo $p['id']; ?></td>
                    <td><?php echo htmlspecialchars($p['name']); ?></td>
                    <td><?php echo intval($p['duration_months']); ?></td>
                    <td><?php echo number_format($p['price'], 0, ',', '.'); ?></td>
                    <td><?php echo htmlspecialchars($p['description'] ?? ''); ?></td>
                    <td>
                        <button class="btn btn-sm" onclick="editPackage(<?php echo $p['id']; ?>)"><i class="fas fa-edit"></i> Sửa</button>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Xóa gói này?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<!-- Add Package Modal -->
<div id="addPackageModal" class="modal" style="display:none;">
    <div class="modal-overlay-close" onclick="closeModal('addPackageModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header"><h2>➕ Thêm gói</h2><button class="modal-close" onclick="closeModal('addPackageModal')">&times;</button></div>
        <form method="POST" class="modal-body">
            <input type="hidden" name="action" value="create">
            <div class="form-group"><label class="form-label">Tên</label><input name="name" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Thời lượng (tháng)</label><input type="number" name="duration_months" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Giá (VND)</label><input type="number" name="price" class="form-control" step="0.01" required></div>
            <div class="form-group"><label class="form-label">Mô tả</label><textarea name="description" class="form-control"></textarea></div>
            <div class="modal-footer"><button type="button" class="btn" onclick="closeModal('addPackageModal')">Hủy</button><button type="submit" class="btn btn-primary">Tạo</button></div>
        </form>
    </div>
</div>

<!-- Edit Package Modal (populated by JS) -->
<div id="editPackageModal" class="modal" style="display:none;">
    <div class="modal-overlay-close" onclick="closeModal('editPackageModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header"><h2>✏️ Sửa gói</h2><button class="modal-close" onclick="closeModal('editPackageModal')">&times;</button></div>
        <form method="POST" class="modal-body">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="editPackageId">
            <div class="form-group"><label class="form-label">Tên</label><input id="editPackageName" name="name" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Thời lượng (tháng)</label><input id="editPackageDuration" type="number" name="duration_months" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Giá (VND)</label><input id="editPackagePrice" type="number" name="price" class="form-control" step="0.01" required></div>
            <div class="form-group"><label class="form-label">Mô tả</label><textarea id="editPackageDesc" name="description" class="form-control"></textarea></div>
            <div class="modal-footer"><button type="button" class="btn" onclick="closeModal('editPackageModal')">Hủy</button><button type="submit" class="btn btn-primary">Lưu</button></div>
        </form>
    </div>
</div>

<script>
const packagesData = <?php echo json_encode($packages); ?>;
function editPackage(id) {
    const p = packagesData.find(x => x.id == id);
    if (!p) return alert('Không tìm thấy gói');
    document.getElementById('editPackageId').value = p.id;
    document.getElementById('editPackageName').value = p.name;
    document.getElementById('editPackageDuration').value = p.duration_months;
    document.getElementById('editPackagePrice').value = p.price;
    document.getElementById('editPackageDesc').value = p.description || '';
    openModal('editPackageModal');
}
</script>

<?php include __DIR__ . '/app/views/layouts/footer.php'; ?>
