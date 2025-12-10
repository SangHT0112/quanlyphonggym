<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/app/models/Trainer.php';
require_once __DIR__ . '/app/models/Schedule.php';
require_once __DIR__ . '/app/models/RecurringSchedule.php';
$recurringModel = new RecurringSchedule($pdo);
$trainerModel = new Trainer($pdo);
$scheduleModel = new Schedule($pdo);

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    
    if ($action === 'add') {
        $data = [
            'name' => $_POST['name'],
            'phone' => $_POST['phone'],
            'email' => $_POST['email'],
            'specialization' => $_POST['specialization'],
            'experience_years' => $_POST['experience_years'] ?? 0,
            'students_count' => $_POST['students_count'] ?? 0,
            'status' => $_POST['status'] ?? 'Hoạt động'
        ];
        
        if ($trainerModel->create($data)) {
            setFlash('Thêm PT thành công!', 'success');
        } else {
            setFlash('Lỗi khi thêm PT', 'error');
        }
        
        header('Location: /trainers.php');
        exit;
    } elseif ($action === 'update' && isset($_POST['id'])) {
        $data = [
            'name' => $_POST['name'],
            'phone' => $_POST['phone'],
            'email' => $_POST['email'],
            'specialization' => $_POST['specialization'],
            'experience_years' => $_POST['experience_years'] ?? 0,
            'students_count' => $_POST['students_count'] ?? 0,
            'status' => $_POST['status']
        ];
        
        if ($trainerModel->update($_POST['id'], $data)) {
            setFlash('Cập nhật PT thành công!', 'success');
        } else {
            setFlash('Lỗi khi cập nhật PT', 'error');
        }
        
        header('Location: /trainers.php');
        exit;
    } elseif ($action === 'delete' && isset($_POST['id'])) {
        if ($trainerModel->delete($_POST['id'])) {
            setFlash('Xóa PT thành công!', 'success');
        } else {
            setFlash('Lỗi khi xóa PT', 'error');
        }
        
        header('Location: /trainers.php');
        exit;
    }
}

$editTrainer = null;
if (isset($_GET['edit']) && $_GET['edit']) {
    $editTrainer = $trainerModel->getById($_GET['edit']);
}

$pageTitle = 'Quản lý PT';
include __DIR__ . '/app/views/layouts/header.php';

$trainers = $trainerModel->getAll();

// Thêm dữ liệu schedules cho mỗi trainer
$allSchedules = []; // Để pre-load vào JS
foreach ($trainers as &$t) {
    // Lịch đơn
    $schedules = $scheduleModel->getSchedulesForTrainer($t['id']);
    // Lịch lặp (không expand để nhanh)
    $recurringSchedules = $recurringModel->getForTrainer($t['id']);
    $t['schedule_count'] = count($schedules) + count($recurringSchedules);
    $t['latest_schedule'] = !empty($schedules) ? $schedules[0] : (!empty($recurringSchedules) ? $recurringSchedules[0] : null);
    $t['recurring_count'] = count($recurringSchedules);
    
    // Pre-load all flat schedules for JS (combine đơn + lặp)
    $combinedSchedules = array_merge($schedules, $recurringSchedules);
    $allSchedules[$t['id']] = $combinedSchedules; // Key by trainer ID
}
unset($t); // Bỏ tham chiếu

// Stats: Tổng số lịch
$totalSchedules = array_sum(array_column($trainers, 'schedule_count'));
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1>🏋️ Quản lý Huấn luyện viên</h1>
        <p class="text-gray-600">Tổng cộng: <strong><?php echo count($trainers); ?></strong> PT</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('addTrainerModal')">
        <i class="fas fa-plus"></i> Thêm PT
    </button>
</div>

<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
        <h3>💼 PT Hoạt động</h3>
        <div class="value"><?php echo count($trainerModel->getAvailableTrainers()); ?></div>
    </div>
    <div class="stat-card" style="border-left-color: #f59e0b;">
        <h3>🏋️ Tổng PT</h3>
        <div class="value" style="color: #f59e0b;"><?php echo count($trainers); ?></div>
    </div>
    <div class="stat-card" style="border-left-color: #8b5cf6;">
        <h3>📊 Chuyên môn</h3>
        <div class="value" style="color: #8b5cf6;">
            <?php 
            $specializations = array_unique(array_column($trainers, 'specialization'));
            echo count($specializations); 
            ?>
        </div>
    </div>
    <div class="stat-card" style="border-left-color: #10b981;">
        <h3>📅 Tổng lịch tập</h3>
        <div class="value" style="color: #10b981;"><?php echo $totalSchedules; ?></div>
    </div>
</div>

<!-- Trainers Table -->
<div class="card overflow-x-auto">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Tên PT</th>
                <th>SĐT</th>
                <th>Email</th>
                <th>Chuyên môn</th>
                <th>Kinh nghiệm</th>
                <th>Học viên</th>
                <th>Lịch tập</th>
                <th>Trạng thái</th>
                <th>Hành động</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($trainers)): ?>
                <tr>
                    <td colspan="10" class="text-center py-8 text-gray-500">Không có dữ liệu</td>
                </tr>
            <?php else:
                foreach ($trainers as $t):
            ?>
                <tr data-trainer-id="<?php echo $t['id']; ?>">
                    <td><?php echo $t['id']; ?></td>
                    <td class="font-medium"><?php echo htmlspecialchars($t['name']); ?></td>
                    <td><?php echo htmlspecialchars($t['phone']); ?></td>
                    <td><?php echo htmlspecialchars($t['email']); ?></td>
                    <td><span class="badge badge-info"><?php echo htmlspecialchars($t['specialization'] ?? 'N/A'); ?></span></td>
                    <td><?php echo $t['experience_years'] ?? 0; ?> năm</td>
                    <td><?php echo $t['students_count'] ?? 0; ?> học viên</td>
                    <td class="relative">
                        <?php if ($t['schedule_count'] > 0): ?>
                            <button class="schedule-dropdown-btn flex items-center gap-1 btn btn-sm btn-secondary w-full text-left" onclick="toggleScheduleDropdown(<?php echo $t['id']; ?>)">
                                <i class="fas fa-calendar"></i> Xem <?php echo $t['schedule_count']; ?> lịch <i class="fas fa-chevron-down ml-auto"></i>
                            </button>
                            <div id="dropdown-<?php echo $t['id']; ?>" class="schedule-dropdown absolute z-10 mt-1 w-full bg-white border border-gray-300 rounded-md shadow-lg hidden">
                                <ul class="py-2 max-h-60 overflow-y-auto">
                                    <!-- Nội dung sẽ được load bằng JS -->
                                </ul>
                            </div>
                            <?php if ($t['recurring_count'] > 0): ?>
                                <small class="text-blue-500 block">+ <?php echo $t['recurring_count']; ?> lặp</small>
                            <?php endif; ?>
                            <br><small class="text-gray-500">
                                Gần nhất: <?php echo $t['latest_schedule'] ? formatDate($t['latest_schedule']['schedule_date']) . ' ' . $t['latest_schedule']['schedule_time'] : 'N/A'; ?>
                            </small>
                        <?php else: ?>
                            <span class="badge badge-warning">Chưa có lịch</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge <?php echo $t['status'] === 'Hoạt động' ? 'badge-success' : 'badge-warning'; ?>">
                            <?php echo htmlspecialchars($t['status']); ?>
                        </span>
                    </td>
                    <td class="space-x-1">
                        <button class="btn btn-sm" style="background: #3b82f6; color: white;" onclick="editTrainer(<?php echo $t['id']; ?>)">
                            <i class="fas fa-edit"></i> Sửa
                        </button>
                        <form method="POST" style="display: inline;" onsubmit="return confirm('Xóa PT?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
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

<!-- Add Trainer Modal -->
<div id="addTrainerModal" class="modal">
    <div class="modal-overlay-close" onclick="closeModal('addTrainerModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h2>➕ Thêm PT mới</h2>
            <button class="modal-close" onclick="closeModal('addTrainerModal')">&times;</button>
        </div>
        <form method="POST" class="modal-body">
            <input type="hidden" name="action" value="add">
            
            <div class="form-group">
                <label class="form-label">Tên PT *</label>
                <input type="text" name="name" class="form-control" required placeholder="Nhập tên PT">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Số điện thoại</label>
                    <input type="tel" name="phone" class="form-control" placeholder="0901234567">
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" placeholder="email@example.com">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Chuyên môn *</label>
                    <select name="specialization" class="form-control" required>
                        <option value="">Chọn chuyên môn</option>
                        <option value="Tập lực">Tập lực</option>
                        <option value="Cardio">Cardio</option>
                        <option value="Yoga">Yoga</option>
                        <option value="Tập thể dục">Tập thể dục</option>
                        <option value="Đa năng">Đa năng</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Trạng thái</label>
                    <select name="status" class="form-control">
                        <option value="Hoạt động">Hoạt động</option>
                        <option value="Nghỉ phép">Nghỉ phép</option>
                        <option value="Nghỉ việc">Nghỉ việc</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Năm kinh nghiệm</label>
                    <input type="number" name="experience_years" class="form-control" min="0" placeholder="5">
                </div>
                <div class="form-group">
                    <label class="form-label">Số học viên đang phụ trách</label>
                    <input type="number" name="students_count" class="form-control" min="0" placeholder="8">
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn" style="background: #6b7280; color: white;" onclick="closeModal('addTrainerModal')">Hủy</button>
                <button type="submit" class="btn btn-primary">Thêm PT</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Trainer Modal -->
<div id="editTrainerModal" class="modal">
    <div class="modal-overlay-close" onclick="closeModal('editTrainerModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h2>✏️ Chỉnh sửa PT</h2>
            <button class="modal-close" onclick="closeModal('editTrainerModal')">&times;</button>
        </div>
        <form method="POST" class="modal-body">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="editTrainerId" value="">
            
            <div class="form-group">
                <label class="form-label">Tên PT *</label>
                <input type="text" name="name" id="editTrainerName" class="form-control" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Số điện thoại</label>
                    <input type="tel" name="phone" id="editTrainerPhone" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" id="editTrainerEmail" class="form-control">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Chuyên môn *</label>
                    <select name="specialization" id="editTrainerSpec" class="form-control" required>
                        <option value="Tập lực">Tập lực</option>
                        <option value="Cardio">Cardio</option>
                        <option value="Yoga">Yoga</option>
                        <option value="Tập thể dục">Tập thể dục</option>
                        <option value="Đa năng">Đa năng</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Trạng thái</label>
                    <select name="status" id="editTrainerStatus" class="form-control">
                        <option value="Hoạt động">Hoạt động</option>
                        <option value="Nghỉ phép">Nghỉ phép</option>
                        <option value="Nghỉ việc">Nghỉ việc</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Năm kinh nghiệm</label>
                    <input type="number" name="experience_years" id="editTrainerExp" class="form-control" min="0">
                </div>
                <div class="form-group">
                    <label class="form-label">Số học viên đang phụ trách</label>
                    <input type="number" name="students_count" id="editTrainerStudents" class="form-control" min="0">
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn" style="background: #6b7280; color: white;" onclick="closeModal('editTrainerModal')">Hủy</button>
                <button type="submit" class="btn btn-primary">Cập nhật</button>
            </div>
        </form>
    </div>
</div>

<script>
const trainersData = <?php echo json_encode($trainers); ?>;
const allSchedules = <?php echo json_encode($allSchedules); ?>; // Pre-load all schedules per trainer

function editTrainer(id) {
    const trainer = trainersData.find(t => t.id == id);
    if (!trainer) return;
    
    document.getElementById('editTrainerId').value = trainer.id;
    document.getElementById('editTrainerName').value = trainer.name;
    document.getElementById('editTrainerPhone').value = trainer.phone;
    document.getElementById('editTrainerEmail').value = trainer.email;
    document.getElementById('editTrainerSpec').value = trainer.specialization;
    document.getElementById('editTrainerStatus').value = trainer.status;
    document.getElementById('editTrainerExp').value = trainer.experience_years || 0;
    document.getElementById('editTrainerStudents').value = trainer.students_count || 0;
    
    openModal('editTrainerModal');
}

// Function toggle dropdown lịch tập
function toggleScheduleDropdown(trainerId) {
    const dropdownId = `dropdown-${trainerId}`;
    const dropdown = document.getElementById(dropdownId);
    const btn = dropdown.previousElementSibling; // Button trước dropdown
    
    // Toggle visibility
    if (dropdown.classList.contains('hidden')) {
        // Show dropdown and load content
        dropdown.classList.remove('hidden');
        btn.innerHTML = `<i class="fas fa-calendar"></i> Ẩn ${trainersData.find(t => t.id == trainerId).schedule_count} lịch <i class="fas fa-chevron-up ml-auto"></i>`;
        
        // Build list if not loaded
        if (!dropdown.hasAttribute('data-loaded')) {
            const schedules = allSchedules[trainerId] || [];
            let listHtml = '';
            if (schedules.length === 0) {
                listHtml = '<li class="px-4 py-2 text-gray-500 text-center">Chưa có lịch tập</li>';
            } else {
                schedules.forEach(s => {
                    const type = s.recurring_id ? ' (Lặp)' : ''; // Phân biệt lịch lặp
                    const date = s.schedule_date || s.start_date;
                    listHtml += `<li class="px-4 py-2 border-b border-gray-100 hover:bg-gray-50 cursor-pointer">
                        <div class="font-medium">${formatDate(date)} ${s.schedule_time} ${type}</div>
                        <div class="text-sm text-gray-600">${s.member_name || 'N/A'}</div>
                        <div class="text-xs text-gray-400">${s.duration || s.duration_minutes} phút - ${s.exercises ? s.exercises.substring(0, 50) + '...' : 'N/A'}</div>
                    </li>`;
                });
            }
            dropdown.querySelector('ul').innerHTML = listHtml;
            dropdown.setAttribute('data-loaded', 'true');
        }
    } else {
        // Hide dropdown
        dropdown.classList.add('hidden');
        const trainer = trainersData.find(t => t.id == trainerId);
        btn.innerHTML = `<i class="fas fa-calendar"></i> Xem ${trainer.schedule_count} lịch <i class="fas fa-chevron-down ml-auto"></i>`;
    }
}

// Hide dropdown when click outside
document.addEventListener('click', function(e) {
    const dropdowns = document.querySelectorAll('.schedule-dropdown');
    dropdowns.forEach(dropdown => {
        if (!dropdown.contains(e.target) && !e.target.closest('.schedule-dropdown-btn')) {
            dropdown.classList.add('hidden');
            // Reset button
            const trainerId = dropdown.id.split('-')[1];
            const trainer = trainersData.find(t => t.id == parseInt(trainerId));
            const btn = dropdown.previousElementSibling;
            btn.innerHTML = `<i class="fas fa-calendar"></i> Xem ${trainer.schedule_count} lịch <i class="fas fa-chevron-down ml-auto"></i>`;
        }
    });
});

// Helper function formatDate (nếu chưa có từ helpers.php)
function formatDate(dateStr) {
    const date = new Date(dateStr);
    return date.toLocaleDateString('vi-VN', { year: 'numeric', month: '2-digit', day: '2-digit' });
}

// Các function modal khác
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) modal.style.display = 'flex';
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) modal.style.display = 'none';
}
</script>

<!-- Thêm CSS cho dropdown -->
<style>
.schedule-dropdown {
    top: 100%;
    left: 0;
    right: 0;
    max-width: none; /* Không giới hạn, bằng width của parent row/cell */
    min-width: 300px; /* Min width để đẹp */
}
.schedule-dropdown ul li {
    list-style: none;
}
.schedule-dropdown-btn {
    position: relative;
}
.relative { position: relative; } /* Đảm bảo cell là relative cho absolute dropdown */
</style>

<?php include __DIR__ . '/app/views/layouts/footer.php'; ?>