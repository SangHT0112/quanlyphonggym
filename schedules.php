<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/app/models/Schedule.php';
require_once __DIR__ . '/app/models/RecurringSchedule.php';
require_once __DIR__ . '/app/models/Member.php';
require_once __DIR__ . '/app/models/Trainer.php';

$scheduleModel = new Schedule($pdo);
$recurringModel = new RecurringSchedule($pdo);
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
    } elseif ($action === 'add_recurring') {
        $data = [
            'member_id' => $_POST['member_id'],
            'trainer_id' => $_POST['trainer_id'],
            'days_of_week' => isset($_POST['days_of_week']) ? array_filter(array_map('intval', $_POST['days_of_week'])) : [],
            'schedule_time' => $_POST['schedule_time'],
            'duration_minutes' => $_POST['duration'] ?? 60,
            'start_date' => $_POST['start_date'],
            'end_date' => $_POST['end_date'],
            'exercises' => $_POST['exercises'],
            'notes' => $_POST['notes'] ?? null
        ];
        
        if (!empty($data['days_of_week']) && $recurringModel->create($data)) {
            setFlash('Thêm lịch lặp thành công!', 'success');
        } else {
            setFlash('Lỗi khi thêm lịch lặp (kiểm tra ngày trong tuần)', 'error');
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
    } elseif ($action === 'update_recurring' && isset($_POST['id'])) {
        $data = [
            'member_id' => $_POST['member_id'],
            'trainer_id' => $_POST['trainer_id'],
            'days_of_week' => isset($_POST['days_of_week']) ? array_filter(array_map('intval', $_POST['days_of_week'])) : [],
            'schedule_time' => $_POST['schedule_time'],
            'duration_minutes' => $_POST['duration'] ?? 60,
            'start_date' => $_POST['start_date'],
            'end_date' => $_POST['end_date'],
            'exercises' => $_POST['exercises'],
            'notes' => $_POST['notes'] ?? null
        ];
        
        if (!empty($data['days_of_week']) && $recurringModel->update($_POST['id'], $data)) {
            setFlash('Cập nhật lịch lặp thành công!', 'success');
        } else {
            setFlash('Lỗi khi cập nhật lịch lặp', 'error');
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
    } elseif ($action === 'delete_recurring' && isset($_POST['id'])) {
        if ($recurringModel->delete($_POST['id'])) {
            setFlash('Xóa lịch lặp thành công!', 'success');
        } else {
            setFlash('Lỗi khi xóa lịch lặp', 'error');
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

$singleSchedules = $scheduleModel->getWithDetails();
$recurringRecords = $recurringModel->getAll(); // Get recurring records (not expanded)
$allSchedules = array_merge($singleSchedules, $recurringRecords);

// Sort by date descending (for recurring, use start_date)
usort($allSchedules, function($a, $b) {
    $dateA = isset($a['start_date']) ? $a['start_date'] : $a['schedule_date'];
    $dateB = isset($b['start_date']) ? $b['start_date'] : $b['schedule_date'];
    return strtotime($dateB) - strtotime($dateA);
});

$members = $memberModel->getAll();
$trainers = $trainerModel->getAll();
$upcomingCount = count($scheduleModel->getUpcoming(7)); // For now, only single; can enhance later
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1>📅 Quản lý Lịch tập</h1>
        <p class="text-gray-600">Tổng cộng: <strong><?php echo count($allSchedules); ?></strong> lịch tập</p>
    </div>
    <div class="flex gap-2">
        <button class="btn btn-primary" onclick="openModal('addScheduleModal')">
            <i class="fas fa-plus"></i> Thêm lịch một lần
        </button>
        <button class="btn btn-secondary" onclick="openModal('addRecurringModal')">
            <i class="fas fa-sync-alt"></i> Thêm lịch lặp
        </button>
    </div>
</div>

<!-- Stats -->
<div class="grid-dashboard mb-6">
    <div class="stat-card">
        <h3>📋 Tổng lịch một lần</h3>
        <div class="value"><?php echo count($singleSchedules); ?></div>
    </div>
    <div class="stat-card">
        <h3>🔄 Tổng lịch lặp</h3>
        <div class="value"><?php echo count($recurringRecords); ?></div>
    </div>
    <div class="stat-card" style="border-left-color: #10b981;">
        <h3>⏰ Sắp tới (7 ngày)</h3>
        <div class="value" style="color: #10b981;"><?php echo $upcomingCount; ?></div>
    </div>
    <div class="stat-card" style="border-left-color: #8b5cf6;">
        <h3>✅ Hoàn thành</h3>
        <div class="value" style="color: #8b5cf6;">
            <?php 
            $completed = count(array_filter($singleSchedules, function($s) { return $s['completed'] == 1; }));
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
                <th>Loại</th>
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
            <?php if (empty($allSchedules)): ?>
                <tr>
                    <td colspan="9" class="text-center py-8 text-gray-500">Không có dữ liệu</td>
                </tr>
            <?php else:
                foreach ($allSchedules as $s):
                    $isRecurring = isset($s['days_of_week']);
                    $dayNames = [1 => 'CN', 2 => 'T2', 3 => 'T3', 4 => 'T4', 5 => 'T5', 6 => 'T6', 7 => 'T7'];
                    if ($isRecurring) {
                        $daysArray = json_decode($s['days_of_week'], true) ?? [];
                        $daysText = implode(', ', array_map(fn($d) => $dayNames[$d] ?? '??', $daysArray));
                        $dateRange = formatDate($s['start_date']) . ' - ' . formatDate($s['end_date']);
                        $dateTimeText = $daysText . ' lúc ' . substr($s['schedule_time'], 0, 5) . ' (' . $dateRange . ')';
                        $duration = $s['duration_minutes'] ?? '--';
                    } else {
                        $dateTimeText = formatDate($s['schedule_date']) . ' ' . substr($s['schedule_time'], 0, 5);
                        $duration = $s['duration'] ?? '--';
                    }
            ?>
                <tr>
                    <td><?php echo $isRecurring ? 'R' . $s['id'] : $s['id']; ?></td>
                    <td>
                        <span class="badge <?php echo $isRecurring ? 'badge-secondary' : 'badge-primary'; ?>">
                            <?php echo $isRecurring ? '🔄 Lặp' : '📅 Một lần'; ?>
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars($s['member_name'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($s['trainer_name'] ?? 'N/A'); ?></td>
                    <td title="<?php echo $dateTimeText; ?>"><?php echo substr($dateTimeText, 0, 30) . (strlen($dateTimeText) > 30 ? '...' : ''); ?></td>
                    <td><span class="badge badge-info" title="<?php echo htmlspecialchars($s['exercises']); ?>"><?php echo htmlspecialchars(substr($s['exercises'], 0, 20)); ?>...</span></td>
                    <td><?php echo $duration; ?> phút</td>
                    <td>
                        <span class="badge <?php echo ($isRecurring || $s['completed'] == 0) ? 'badge-warning' : 'badge-success'; ?>">
                            <?php 
                            if ($isRecurring) {
                                echo '🔄 Hoạt động';
                            } elseif ($s['completed'] == 1) {
                                echo '✓ Hoàn thành';
                            } else {
                                echo '⏳ Chưa tập';
                            }
                            ?>
                        </span>
                    </td>
                    <td class="space-x-1">
                        <button class="btn btn-sm" style="background: #3b82f6; color: white;" onclick="<?php echo $isRecurring ? "editRecurring({$s['id']})" : "editSchedule({$s['id']})"; ?>" title="<?php echo $isRecurring ? 'Sửa lịch lặp' : 'Sửa lịch'; ?>">
                            <i class="fas fa-edit"></i>
                        </button>
                        <?php if (!$isRecurring && $s['completed'] == 0): ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="complete">
                            <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-secondary" title="Hoàn thành">
                                <i class="fas fa-check"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                        <form method="POST" style="display: inline;" onsubmit="return confirm('Xóa <?php echo $isRecurring ? 'lịch lặp' : 'lịch tập'; ?>?');">
                            <input type="hidden" name="action" value="<?php echo $isRecurring ? 'delete_recurring' : 'delete'; ?>">
                            <input type="hidden" name="id" value="<?php echo $isRecurring ? $s['id'] : $s['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger" title="Xóa">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<!-- Add Single Schedule Modal -->
<div id="addScheduleModal" class="modal">
    <div class="modal-overlay-close" onclick="closeModal('addScheduleModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h2>➕ Thêm lịch tập một lần</h2>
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
                    <input type="date" name="schedule_date" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Giờ tập *</label>
                    <input type="time" name="schedule_time" class="form-control" required value="09:00">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Bài tập *</label>
                <textarea name="exercises" class="form-control" rows="3" required placeholder="Mô tả bài tập"></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Thời lượng (phút)</label>
                    <input type="number" name="duration" class="form-control" min="1" placeholder="60" value="60">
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

<!-- Add Recurring Schedule Modal -->
<div id="addRecurringModal" class="modal">
    <div class="modal-overlay-close" onclick="closeModal('addRecurringModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h2>🔄 Thêm lịch tập lặp</h2>
            <button class="modal-close" onclick="closeModal('addRecurringModal')">&times;</button>
        </div>
        <form method="POST" class="modal-body">
            <input type="hidden" name="action" value="add_recurring">
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Hội viên *</label>
                    <select name="member_id" id="addRecurringMember" class="form-control" required>
                        <option value="">Chọn hội viên</option>
                        <?php foreach ($members as $m): ?>
                        <option value="<?php echo $m['id']; ?>"><?php echo htmlspecialchars($m['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">PT *</label>
                    <select name="trainer_id" id="addRecurringTrainer" class="form-control" required>
                        <option value="">Chọn PT</option>
                        <?php foreach ($trainers as $t): ?>
                        <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Từ ngày *</label>
                    <input type="date" name="start_date" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Đến ngày *</label>
                    <input type="date" name="end_date" class="form-control" required value="<?php echo date('Y-m-d', strtotime('+1 month')); ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Chọn ngày trong tuần (tối đa 4 ngày) *</label>
                <div id="daysCheckboxContainer" class="checkbox-group" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.5rem; margin-top: 0.5rem;">
                    <!-- Checkboxes generated by JS -->
                </div>
                <small id="availableDaysHint" class="text-gray-500">Chọn PT để xem slot trống.</small>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Giờ tập *</label>
                    <input type="time" name="schedule_time" class="form-control" required value="09:00">
                </div>
                <div class="form-group">
                    <label class="form-label">Thời lượng (phút)</label>
                    <input type="number" name="duration" class="form-control" min="30" value="60">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Bài tập *</label>
                <textarea name="exercises" class="form-control" rows="3" required placeholder="Mô tả bài tập"></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Ghi chú</label>
                <textarea name="notes" class="form-control" rows="2" placeholder="Ghi chú thêm"></textarea>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn" style="background: #6b7280; color: white;" onclick="closeModal('addRecurringModal')">Hủy</button>
                <button type="submit" class="btn btn-primary">Thêm lịch lặp</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Single Schedule Modal -->
<div id="editScheduleModal" class="modal">
    <div class="modal-overlay-close" onclick="closeModal('editScheduleModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h2>✏️ Chỉnh sửa lịch tập một lần</h2>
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

<!-- Edit Recurring Schedule Modal -->
<div id="editRecurringModal" class="modal">
    <div class="modal-overlay-close" onclick="closeModal('editRecurringModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h2>✏️ Chỉnh sửa lịch lặp</h2>
            <button class="modal-close" onclick="closeModal('editRecurringModal')">&times;</button>
        </div>
        <form method="POST" class="modal-body">
            <input type="hidden" name="action" value="update_recurring">
            <input type="hidden" name="id" id="editRecurringId" value="">
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Hội viên *</label>
                    <select name="member_id" id="editRecurringMember" class="form-control" required>
                        <option value="">Chọn hội viên</option>
                        <?php foreach ($members as $m): ?>
                        <option value="<?php echo $m['id']; ?>"><?php echo htmlspecialchars($m['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">PT *</label>
                    <select name="trainer_id" id="editRecurringTrainer" class="form-control" required>
                        <option value="">Chọn PT</option>
                        <?php foreach ($trainers as $t): ?>
                        <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Từ ngày *</label>
                    <input type="date" name="start_date" id="editRecurringStart" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Đến ngày *</label>
                    <input type="date" name="end_date" id="editRecurringEnd" class="form-control" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Chọn ngày trong tuần (tối đa 4 ngày) *</label>
                <div id="editDaysCheckboxContainer" class="checkbox-group" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.5rem; margin-top: 0.5rem;">
                    <!-- Checkboxes generated by JS -->
                </div>
                <small id="editAvailableDaysHint" class="text-gray-500">Chọn PT để xem slot trống.</small>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Giờ tập *</label>
                    <input type="time" name="schedule_time" id="editRecurringTime" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Thời lượng (phút)</label>
                    <input type="number" name="duration" id="editRecurringDuration" class="form-control" min="30">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Bài tập *</label>
                <textarea name="exercises" id="editRecurringExercises" class="form-control" rows="3" required></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Ghi chú</label>
                <textarea name="notes" id="editRecurringNotes" class="form-control" rows="2"></textarea>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn" style="background: #6b7280; color: white;" onclick="closeModal('editRecurringModal')">Hủy</button>
                <button type="submit" class="btn btn-primary">Cập nhật</button>
            </div>
        </form>
    </div>
</div>

<script>
const singleSchedulesData = <?php echo json_encode($singleSchedules); ?>;
const recurringData = <?php echo json_encode($recurringRecords); ?>;

function editSchedule(id) {
    const schedule = singleSchedulesData.find(s => s.id == id);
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

function editRecurring(id) {
    const recurring = recurringData.find(r => r.id == id);
    if (!recurring) return;
    
    document.getElementById('editRecurringId').value = recurring.id;
    document.getElementById('editRecurringMember').value = recurring.member_id;
    document.getElementById('editRecurringTrainer').value = recurring.trainer_id;
    document.getElementById('editRecurringStart').value = recurring.start_date;
    document.getElementById('editRecurringEnd').value = recurring.end_date;
    document.getElementById('editRecurringTime').value = recurring.schedule_time;
    document.getElementById('editRecurringDuration').value = recurring.duration_minutes || '';
    document.getElementById('editRecurringExercises').value = recurring.exercises;
    document.getElementById('editRecurringNotes').value = recurring.notes || '';
    
    // Load days checkboxes for edit
    const container = document.getElementById('editDaysCheckboxContainer');
    container.innerHTML = '';
    const days = JSON.parse(recurring.days_of_week || '[]');
    const dayLabels = [
        { value: 1, label: 'CN' },
        { value: 2, label: 'T2' },
        { value: 3, label: 'T3' },
        { value: 4, label: 'T4' },
        { value: 5, label: 'T5' },
        { value: 6, label: 'T6' },
        { value: 7, label: 'T7' }
    ];
    dayLabels.forEach(day => {
        const label = document.createElement('label');
        label.style.display = 'flex';
        label.style.alignItems = 'center';
        label.style.fontSize = '0.9rem';
        
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.name = 'days_of_week[]';
        checkbox.value = day.value;
        checkbox.checked = days.includes(day.value);
        checkbox.style.marginRight = '0.5rem';
        
        label.appendChild(checkbox);
        label.appendChild(document.createTextNode(day.label));
        
        container.appendChild(label);
    });
    
    openModal('editRecurringModal');
}

// JS for recurring modals (add and edit similar)
function initRecurringModal(containerId, hintId, trainerSelectId) {
    const container = document.getElementById(containerId);
    const hintEl = document.getElementById(hintId);
    const trainerSelect = document.getElementById(trainerSelectId);
    
    const startDateInput = document.querySelector(`#${containerId.includes('edit') ? 'editRecurringModal' : 'addRecurringModal'} input[name="start_date"]`);
    const endDateInput = document.querySelector(`#${containerId.includes('edit') ? 'editRecurringModal' : 'addRecurringModal'} input[name="end_date"]`);
    
    function loadAvailableDays() {
        const trainerId = trainerSelect.value;
        if (!trainerId) {
            hintEl.textContent = 'Chọn PT trước để xem ngày trống.';
            container.innerHTML = '';
            return;
        }
        const startDate = startDateInput.value || '<?php echo date('Y-m-d'); ?>';
        const endDate = endDateInput.value || '<?php echo date('Y-m-d', strtotime('+1 month')); ?>';
        
        // AJAX to /api/available_days.php?trainer_id=... (assume exists as in members.php)
        fetch(`/api/available_days.php?trainer_id=${trainerId}&start_date=${startDate}&end_date=${endDate}`)
            .then(res => res.json())
            .then(data => {
                container.innerHTML = '';
                (data.available || [1,2,3,4,5,6,7]).forEach(dayValue => {
                    const dayLabels = {1:'CN',2:'T2',3:'T3',4:'T4',5:'T5',6:'T6',7:'T7'};
                    const label = document.createElement('label');
                    label.style.display = 'flex';
                    label.style.alignItems = 'center';
                    label.style.fontSize = '0.9rem';
                    
                    const checkbox = document.createElement('input');
                    checkbox.type = 'checkbox';
                    checkbox.name = 'days_of_week[]';
                    checkbox.value = dayValue;
                    checkbox.style.marginRight = '0.5rem';
                    
                    label.appendChild(checkbox);
                    label.appendChild(document.createTextNode(dayLabels[dayValue]));
                    
                    container.appendChild(label);
                });
                
                // Validation
                container.querySelectorAll('input[name="days_of_week[]"]').forEach(cb => {
                    cb.addEventListener('change', function() {
                        const checked = Array.from(container.querySelectorAll('input[name="days_of_week[]"]:checked')).length;
                        if (checked > 4) {
                            this.checked = false;
                            alert('Tối đa 4 ngày/tuần!');
                        }
                    });
                });
                
                hintEl.textContent = data.available ? `✅ Ngày trống: ${data.available.map(d => ['CN','T2','T3','T4','T5','T6','T7'][d-1]).join(', ')}` : '⚠️ Trainer full tuần!';
            })
            .catch(() => {
                // Fallback all days
                [1,2,3,4,5,6,7].forEach(dayValue => {
                    const dayLabels = {1:'CN',2:'T2',3:'T3',4:'T4',5:'T5',6:'T6',7:'T7'};
                    const label = document.createElement('label');
                    label.style.display = 'flex';
                    label.style.alignItems = 'center';
                    label.style.fontSize = '0.9rem';
                    
                    const checkbox = document.createElement('input');
                    checkbox.type = 'checkbox';
                    checkbox.name = 'days_of_week[]';
                    checkbox.value = dayValue;
                    checkbox.style.marginRight = '0.5rem';
                    
                    label.appendChild(checkbox);
                    label.appendChild(document.createTextNode(dayLabels[dayValue]));
                    
                    container.appendChild(label);
                });
                
                // Validation for fallback
                container.querySelectorAll('input[name="days_of_week[]"]').forEach(cb => {
                    cb.addEventListener('change', function() {
                        const checked = Array.from(container.querySelectorAll('input[name="days_of_week[]"]:checked')).length;
                        if (checked > 4) {
                            this.checked = false;
                            alert('Tối đa 4 ngày/tuần!');
                        }
                    });
                });
                
                hintEl.textContent = 'Chế độ fallback: Tất cả ngày.';
            });
    }
    
    trainerSelect.addEventListener('change', loadAvailableDays);
    if (startDateInput) startDateInput.addEventListener('change', loadAvailableDays);
    if (endDateInput) endDateInput.addEventListener('change', loadAvailableDays);
    
    // Initial load
    loadAvailableDays();
}

// Init modals
document.addEventListener('DOMContentLoaded', function() {
    initRecurringModal('daysCheckboxContainer', 'availableDaysHint', 'addRecurringTrainer');
    initRecurringModal('editDaysCheckboxContainer', 'editAvailableDaysHint', 'editRecurringTrainer');
});
</script>

<?php include __DIR__ . '/app/views/layouts/footer.php'; ?>