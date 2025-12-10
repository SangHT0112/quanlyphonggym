<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/app/models/Schedule.php';
require_once __DIR__ . '/app/models/Member.php';
require_once __DIR__ . '/app/models/Trainer.php';

$scheduleModel = new Schedule($pdo);
$memberModel = new Member($pdo);
$trainerModel = new Trainer($pdo);

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    
    if ($action === 'add') {
        $data = [
            'member_id' => $_POST['member_id'],
            'trainer_id' => $_POST['trainer_id'],
            'schedule_date' => $_POST['schedule_date'],
            'schedule_time' => $_POST['schedule_time'],
            'duration' => $_POST['duration'] ?? null,
            'exercises' => $_POST['exercises'],
            'notes' => $_POST['notes'] ?? null,
            'completed' => 0
        ];
        
        if ($scheduleModel->create($data)) {
            setFlash('Thêm lịch tập thành công!', 'success');
        } else {
            setFlash('Lỗi khi thêm lịch tập', 'error');
        }
        
        header('Location: /schedules.php');
        exit;
    } elseif ($action === 'update' && isset($_POST['id'])) {
        $data = [
            'member_id' => $_POST['member_id'],
            'trainer_id' => $_POST['trainer_id'],
            'schedule_date' => $_POST['schedule_date'],
            'schedule_time' => $_POST['schedule_time'],
            'duration' => $_POST['duration'] ?? null,
            'exercises' => $_POST['exercises'],
            'notes' => $_POST['notes'] ?? null,
            'completed' => $_POST['completed'] ?? 0
        ];
        
        if ($scheduleModel->update($_POST['id'], $data)) {
            setFlash('Cập nhật lịch tập thành công!', 'success');
        } else {
            setFlash('Lỗi khi cập nhật lịch tập', 'error');
        }
        
        header('Location: /schedules.php');
        exit;
    } elseif ($action === 'delete' && isset($_POST['id'])) {
        if ($scheduleModel->delete($_POST['id'])) {
            setFlash('Xóa lịch tập thành công!', 'success');
        } else {
            setFlash('Lỗi khi xóa lịch tập', 'error');
        }
        
        header('Location: /schedules.php');
        exit;
    } elseif ($action === 'complete' && isset($_POST['id'])) {
        if ($scheduleModel->markCompleted($_POST['id'])) {
            setFlash('Đánh dấu hoàn thành lịch tập!', 'success');
        } else {
            setFlash('Lỗi khi cập nhật trạng thái', 'error');
        }
        
        header('Location: /schedules.php');
        exit;
    }
}

$pageTitle = 'Lịch tập';
include __DIR__ . '/app/views/layouts/header.php';

$schedules = $scheduleModel->getWithDetails();
$members = $memberModel->getAll();
$trainers = $trainerModel->getAll();
$upcomingCount = count($scheduleModel->getUpcoming(7));
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1>📅 Quản lý Lịch tập</h1>
        <p class="text-gray-600">Tổng cộng: <strong><?php echo count($schedules); ?></strong> lịch tập</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('addScheduleModal')">
        <i class="fas fa-plus"></i> Thêm lịch tập
    </button>
</div>

<!-- Stats -->
<div class="grid-dashboard mb-6">
    <div class="stat-card">
        <h3>📋 Tổng lịch tập</h3>
        <div class="value"><?php echo count($schedules); ?></div>
    </div>
    <div class="stat-card" style="border-left-color: #10b981;">
        <h3>⏰ Sắp tới (7 ngày)</h3>
        <div class="value" style="color: #10b981;"><?php echo $upcomingCount; ?></div>
    </div>
    <div class="stat-card" style="border-left-color: #8b5cf6;">
        <h3>✅ Hoàn thành</h3>
        <div class="value" style="color: #8b5cf6;">
            <?php 
            $completed = count(array_filter($schedules, function($s) { return $s['completed'] == 1; }));
            echo $completed;
            ?>
        </div>
    </div>
</div>

<!-- Schedules Table -->
<div class="card overflow-x-auto">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Hội viên</th>
                <th>PT</th>
                <th>Ngày - Giờ</th>
                <th>Bài tập</th>
                <th>Thời lượng</th>
                <th>Trạng thái</th>
                <th>Hành động</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($schedules)): ?>
                <tr>
                    <td colspan="8" class="text-center py-8 text-gray-500">Không có dữ liệu</td>
                </tr>
            <?php else:
                foreach ($schedules as $s):
            ?>
                <tr>
                    <td><?php echo $s['id']; ?></td>
                    <td><?php echo htmlspecialchars($s['member_name'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($s['trainer_name'] ?? 'N/A'); ?></td>
                    <td><?php echo formatDate($s['schedule_date']) . ' ' . substr($s['schedule_time'], 0, 5); ?></td>
                    <td><span class="badge badge-info"><?php echo htmlspecialchars(substr($s['exercises'], 0, 20)); ?>...</span></td>
                    <td><?php echo $s['duration'] ?? '--'; ?> phút</td>
                    <td>
                        <span class="badge <?php echo $s['completed'] == 1 ? 'badge-success' : 'badge-warning'; ?>">
                            <?php echo $s['completed'] == 1 ? '✓ Hoàn thành' : '⏳ Chưa tập'; ?>
                        </span>
                    </td>
                    <td class="space-x-1">
                        <button class="btn btn-sm" style="background: #3b82f6; color: white;" onclick="editSchedule(<?php echo $s['id']; ?>)">
                            <i class="fas fa-edit"></i>
                        </button>
                        <?php if ($s['completed'] == 0): ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="complete">
                            <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-secondary">
                                <i class="fas fa-check"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                        <form method="POST" style="display: inline;" onsubmit="return confirm('Xóa lịch tập?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<!-- Add Schedule Modal -->
<div id="addScheduleModal" class="modal">
    <div class="modal-overlay-close"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h2>➕ Thêm lịch tập mới</h2>
            <button class="modal-close" onclick="closeModal('addScheduleModal')">&times;</button>
        </div>
        <form method="POST" class="modal-body">
            <input type="hidden" name="action" value="add">
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Hội viên *</label>
                    <select name="member_id" class="form-control" required>
                        <option value="">Chọn hội viên</option>
                        <?php foreach ($members as $m): ?>
                        <option value="<?php echo $m['id']; ?>"><?php echo htmlspecialchars($m['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">PT *</label>
                    <select name="trainer_id" class="form-control" required>
                        <option value="">Chọn PT</option>
                        <?php foreach ($trainers as $t): ?>
                        <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Ngày tập *</label>
                    <input type="date" name="schedule_date" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Giờ tập *</label>
                    <input type="time" name="schedule_time" class="form-control" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Bài tập *</label>
                <textarea name="exercises" class="form-control" rows="3" required placeholder="Mô tả bài tập"></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Thời lượng (phút)</label>
                    <input type="number" name="duration" class="form-control" min="1" placeholder="60">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Ghi chú</label>
                <textarea name="notes" class="form-control" rows="2" placeholder="Ghi chú thêm"></textarea>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn" style="background: #6b7280; color: white;" onclick="closeModal('addScheduleModal')">Hủy</button>
                <button type="submit" class="btn btn-primary">Thêm lịch tập</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Schedule Modal -->
<div id="editScheduleModal" class="modal">
    <div class="modal-overlay-close"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h2>✏️ Chỉnh sửa lịch tập</h2>
            <button class="modal-close" onclick="closeModal('editScheduleModal')">&times;</button>
        </div>
        <form method="POST" class="modal-body">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="editScheduleId" value="">
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Hội viên *</label>
                    <select name="member_id" id="editScheduleMember" class="form-control" required>
                        <option value="">Chọn hội viên</option>
                        <?php foreach ($members as $m): ?>
                        <option value="<?php echo $m['id']; ?>"><?php echo htmlspecialchars($m['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">PT *</label>
                    <select name="trainer_id" id="editScheduleTrainer" class="form-control" required>
                        <option value="">Chọn PT</option>
                        <?php foreach ($trainers as $t): ?>
                        <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Ngày tập *</label>
                    <input type="date" name="schedule_date" id="editScheduleDate" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Giờ tập *</label>
                    <input type="time" name="schedule_time" id="editScheduleTime" class="form-control" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Bài tập *</label>
                <textarea name="exercises" id="editScheduleExercises" class="form-control" rows="3" required></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Thời lượng (phút)</label>
                    <input type="number" name="duration" id="editScheduleDuration" class="form-control" min="1">
                </div>
                <div class="form-group">
                    <label class="form-label">Trạng thái</label>
                    <select name="completed" id="editScheduleCompleted" class="form-control">
                        <option value="0">Chưa tập</option>
                        <option value="1">Hoàn thành</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Ghi chú</label>
                <textarea name="notes" id="editScheduleNotes" class="form-control" rows="2"></textarea>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn" style="background: #6b7280; color: white;" onclick="closeModal('editScheduleModal')">Hủy</button>
                <button type="submit" class="btn btn-primary">Cập nhật</button>
            </div>
        </form>
    </div>
</div>

<script>
const schedulesData = <?php echo json_encode($schedules); ?>;

function editSchedule(id) {
    const schedule = schedulesData.find(s => s.id == id);
    if (!schedule) return;
    
    document.getElementById('editScheduleId').value = schedule.id;
    document.getElementById('editScheduleMember').value = schedule.member_id;
    document.getElementById('editScheduleTrainer').value = schedule.trainer_id;
    document.getElementById('editScheduleDate').value = schedule.schedule_date;
    document.getElementById('editScheduleTime').value = schedule.schedule_time;
    document.getElementById('editScheduleExercises').value = schedule.exercises;
    document.getElementById('editScheduleDuration').value = schedule.duration || '';
    document.getElementById('editScheduleCompleted').value = schedule.completed;
    document.getElementById('editScheduleNotes').value = schedule.notes || '';
    
    openModal('editScheduleModal');
}
</script>
