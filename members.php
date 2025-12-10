<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/app/models/Member.php';
require_once __DIR__ . '/app/models/Membership.php';
require_once __DIR__ . '/app/models/MembershipPackage.php';
require_once __DIR__ . '/app/models/Payment.php';
require_once __DIR__ . '/app/models/MembershipHistory.php';
require_once __DIR__ . '/app/models/Schedule.php';
require_once __DIR__ . '/app/models/RecurringSchedule.php';

$memberModel = new Member($pdo);
$membershipModel = new Membership($pdo);
$packageModel = new MembershipPackage($pdo);
$paymentModel = new Payment($pdo);
$historyModel = new MembershipHistory($pdo);
$scheduleModel = new Schedule($pdo);
$recurringModel = new RecurringSchedule($pdo);

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    
    if ($action === 'add') {
        $personalFields = ['name', 'dob', 'gender', 'height', 'weight', 'phone', 'email'];
        $personalData = array_intersect_key($_POST, array_flip($personalFields));
        
        $memberId = $memberModel->create($personalData);
        if ($memberId) {
            // If package selected, create membership
            if (!empty($_POST['package_id'])) {
                $pkg = $packageModel->findById($_POST['package_id']);
                if ($pkg) {
                    $startDate = $_POST['start_date'] ?: date('Y-m-d');
                    $endDateObj = new DateTime($startDate);
                    $endDateObj->modify('+' . $pkg['duration_months'] . ' months');
                    $endDate = $endDateObj->format('Y-m-d');

                    $membershipData = [
                        'member_id' => $memberId,
                        'package_id' => $_POST['package_id'],
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                        'pt_remaining' => $_POST['pt_sessions'] ?? 0,
                        'payment_status' => $_POST['payment_status'] ?? 'Chưa thanh toán'
                    ];
                    $membershipModel->create($membershipData);
                }
            }
            setFlash('Thêm hội viên thành công!', 'success');
        } else {
            setFlash('Lỗi khi thêm hội viên', 'error');
        }
        
        header('Location: /members.php');
        exit;
    } elseif ($action === 'update' && isset($_POST['id'])) {
        $personalFields = ['name', 'dob', 'gender', 'height', 'weight', 'phone', 'email'];
        $personalData = array_intersect_key($_POST, array_flip($personalFields));
        
        if ($memberModel->update($_POST['id'], $personalData)) {
            setFlash('Cập nhật hội viên thành công!', 'success');
        } else {
            setFlash('Lỗi khi cập nhật hội viên', 'error');
        }
        
        header('Location: /members.php');
        exit;
    } elseif ($action === 'purchase' && isset($_POST['member_id']) && isset($_POST['package_id'])) {
        // Purchase new package for member
        $memberId = $_POST['member_id'];
        $packageId = $_POST['package_id'];
        // find package
        $pkg = $packageModel->findById($packageId);
        if (!$pkg) {
            setFlash('Gói tập không tồn tại', 'error');
            header('Location: /members.php'); exit;
        }

        try {
            $pdo->beginTransaction();
            // determine start_date: today
            $start = new DateTime();
            $startDate = $start->format('Y-m-d');
            // compute end date by adding months
            $end = (new DateTime($startDate))->modify('+' . intval($pkg['duration_months']) . ' months');
            $endDate = $end->format('Y-m-d');

            // record payment
            $amount = $_POST['amount'] ?? $pkg['price'];
            $method = $_POST['method'] ?? 'cash';
            $paymentCreated = $paymentModel->createForMember($memberId, $amount, $packageId, $method, 'completed', 'Purchase package');
            $paymentId = $pdo->lastInsertId();

            // create new membership
            $membershipData = [
                'member_id' => $memberId,
                'package_id' => $packageId,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'pt_remaining' => 0,
                'payment_status' => 'Đã thanh toán'
            ];
            $membershipModel->create($membershipData);

            // add history
            $historyModel->add($memberId, $packageId, $startDate, $endDate, $paymentId, 'purchase');

            $pdo->commit();
            setFlash('Mua gói thành công!', 'success');
        } catch (Exception $e) {
            $pdo->rollBack();
            setFlash('Lỗi khi mua gói: ' . $e->getMessage(), 'error');
        }

        header('Location: /members.php');
        exit;

    } elseif ($action === 'renew' && isset($_POST['member_id']) && isset($_POST['package_id'])) {
        // Renew package for member
        $memberId = $_POST['member_id'];
        $packageId = $_POST['package_id'];
        $pkg = $packageModel->findById($packageId);
        if (!$pkg) {
            setFlash('Gói tập không tồn tại', 'error');
            header('Location: /members.php'); exit;
        }

        try {
            $pdo->beginTransaction();
            $currentStmt = $pdo->prepare("
                SELECT * FROM memberships 
                WHERE member_id = ? 
                ORDER BY id DESC LIMIT 1
            ");
            $currentStmt->execute([$memberId]);
            $currentMs = $currentStmt->fetch(PDO::FETCH_ASSOC);
            $today = new DateTime();
            $startDateObj = new DateTime();
            if ($currentMs && !empty($currentMs['end_date']) && $currentMs['end_date'] >= $today->format('Y-m-d')) {
                // start from day after current end_date
                $startDateObj = (new DateTime($currentMs['end_date']))->modify('+1 day');
            }
            $startDate = $startDateObj->format('Y-m-d');
            $endDate = (new DateTime($startDate))->modify('+' . intval($pkg['duration_months']) . ' months')->format('Y-m-d');

            // payment
            $amount = $_POST['amount'] ?? $pkg['price'];
            $method = $_POST['method'] ?? 'cash';
            $paymentModel->createForMember($memberId, $amount, $packageId, $method, 'completed', 'Renew package');
            $paymentId = $pdo->lastInsertId();

            // create new membership
            $membershipData = [
                'member_id' => $memberId,
                'package_id' => $packageId,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'pt_remaining' => 0,
                'payment_status' => 'Đã thanh toán'
            ];
            $membershipModel->create($membershipData);

            // add history
            $historyModel->add($memberId, $packageId, $startDate, $endDate, $paymentId, 'renew');

            $pdo->commit();
            setFlash('Gia hạn gói thành công!', 'success');
        } catch (Exception $e) {
            $pdo->rollBack();
            setFlash('Lỗi khi gia hạn gói: ' . $e->getMessage(), 'error');
        }

        header('Location: /members.php');
        exit;

    } elseif ($action === 'assign_pt' && isset($_POST['member_id'])) {
        $memberId = $_POST['member_id'];
        $trainerId = $_POST['trainer_id'];
        $time = $_POST['schedule_time'];
        $duration = $_POST['duration'] ?? 60;
        $exercises = $_POST['exercises'] ?? 'Lịch tập cơ bản';
        $notes = $_POST['notes'] ?? '';
        $startDate = $_POST['start_date'] ?? date('Y-m-d');
        $endDate = $_POST['end_date'] ?? date('Y-m-d', strtotime('+1 month'));

        try {
            $pdo->beginTransaction();

            // Parse days_of_week từ POST (e.g., array [2,3,5] từ checkbox)
            $daysOfWeek = isset($_POST['days_of_week']) ? array_filter(array_map('intval', $_POST['days_of_week'])) : [];
            $scheduleType = $_POST['schedule_type'] ?? 'single';

            if ($scheduleType === 'recurring' && !empty($daysOfWeek)) {
                // Lịch lặp: Check conflict
                if ($recurringModel->hasConflict($trainerId, $daysOfWeek, $time, $startDate, $endDate)) {
                    throw new Exception('Trainer đã có lịch trùng giờ trong các ngày này!');
                }
                // Tạo recurring
                $recurringModel->create([
                    'member_id' => $memberId, 'trainer_id' => $trainerId, 'days_of_week' => $daysOfWeek,
                    'schedule_time' => $time, 'duration_minutes' => $duration,
                    'start_date' => $startDate, 'end_date' => $endDate,
                    'exercises' => $exercises, 'notes' => $notes
                ]);
                setFlash('Tạo lịch lặp thành công!', 'success');
            } else {
                // Lịch một lần
                $date = $_POST['schedule_date'] ?? $startDate;
                if ($scheduleModel->create([
                    'member_id' => $memberId, 'trainer_id' => $trainerId, 'schedule_date' => $date,
                    'schedule_time' => $time, 'duration' => $duration, 'exercises' => $exercises, 'notes' => $notes
                ])) {
                    setFlash('Tạo lịch một lần thành công!', 'success');
                } else {
                    throw new Exception('Lỗi tạo lịch một lần');
                }
            }

            // Cập nhật students_count (nếu trainer chưa có)
            $countStmt = $pdo->prepare("SELECT students_count FROM trainers WHERE id = ?");
            $countStmt->execute([$trainerId]);
            $currentCount = $countStmt->fetchColumn() ?: 0;
            if ($currentCount == 0) {
                $updateStmt = $pdo->prepare("UPDATE trainers SET students_count = students_count + 1 WHERE id = ?");
                $updateStmt->execute([$trainerId]);
            }

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            setFlash('Lỗi khi gán PT: ' . $e->getMessage(), 'error');
        }
        header('Location: /members.php');
        exit;
        
    } elseif ($action === 'delete' && isset($_POST['id'])) {
        if ($memberModel->delete($_POST['id'])) {
            setFlash('Xóa hội viên thành công!', 'success');
        } else {
            setFlash('Lỗi khi xóa hội viên', 'error');
        }
        
        header('Location: /members.php');
        exit;
    }
}

// Handle GET 'edit' parameter: Set flash message and redirect to clean URL to avoid auto-open
if (isset($_GET['edit']) && $_GET['edit']) {
    $editId = $_GET['edit'];
    if ($memberModel->getById($editId)) {
        setFlash('Sẵn sàng chỉnh sửa hội viên ID: ' . $editId . '. Vui lòng bấm nút "Sửa" để mở form.', 'info');
    } else {
        setFlash('Không tìm thấy hội viên để chỉnh sửa.', 'warning');
    }
    // Redirect to clean URL (giữ search nếu có)
    $redirectUrl = '/members.php';
    if (isset($_GET['search']) && $_GET['search']) {
        $redirectUrl .= '?search=' . urlencode($_GET['search']);
    }
    header('Location: ' . $redirectUrl);
    exit;
}

$pageTitle = 'Quản lý Hội viên';
include __DIR__ . '/app/views/layouts/header.php';

$allMembers = $memberModel->getAll();
$search = $_GET['search'] ?? '';

if ($search) {
    $allMembers = $memberModel->searchByName($search);
}

// Enhance members with latest membership data
$members = [];
foreach ($allMembers as $m) {
    $stmt = $pdo->prepare("
        SELECT m.*, p.name as package_name 
        FROM memberships m 
        LEFT JOIN membership_packages p ON m.package_id = p.id 
        WHERE m.member_id = ? 
        ORDER BY m.id DESC LIMIT 1
    ");
    $stmt->execute([$m['id']]);
    $ms = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($ms) {
        $m['package_name'] = $ms['package_name'];
        $m['start_date'] = $ms['start_date'];
        $m['end_date'] = $ms['end_date'];
        $m['pt_remaining'] = $ms['pt_remaining'];
        $m['payment_status'] = $ms['payment_status'];
    } else {
        $m['package_name'] = 'Chưa đăng ký';
        $m['end_date'] = null;
        $m['pt_remaining'] = 0;
        $m['payment_status'] = 'Chưa thanh toán';
    }

    // Lấy recurring trước, fallback schedules
    $recurringStmt = $pdo->prepare("
        SELECT rs.*, t.name as trainer_name, t.students_count, rs.days_of_week
        FROM recurring_schedules rs LEFT JOIN trainers t ON rs.trainer_id = t.id 
        WHERE rs.member_id = ? AND rs.status = 'Hoạt động' LIMIT 1
    ");
    $recurringStmt->execute([$m['id']]);
    $latestRecurring = $recurringStmt->fetch(PDO::FETCH_ASSOC);

    if ($latestRecurring) {
        $m['trainer_name'] = $latestRecurring['trainer_name'];
        $daysArray = json_decode($latestRecurring['days_of_week'], true) ?? [];
        $dayNames = [1 => 'CN', 2 => 'T2', 3 => 'T3', 4 => 'T4', 5 => 'T5', 6 => 'T6', 7 => 'T7'];
        $daysText = !empty($daysArray) ? implode(', ', array_map(fn($d) => $dayNames[$d] ?? '??', $daysArray)) : 'Không xác định';
        $m['schedule_info'] = $daysText . ' lúc ' . substr($latestRecurring['schedule_time'], 0, 5);
        $m['schedule_type'] = 'Lặp';
        $ptCount = $latestRecurring['students_count'] ?: 0;
        $m['overload'] = $ptCount > 5 ? ' (Quá tải: ' . $ptCount . ' HV)' : '';
    } else {
        // Fallback latest single schedule
        $schedulesStmt = $pdo->prepare("
            SELECT s.*, t.name as trainer_name, t.students_count 
            FROM schedules s 
            LEFT JOIN trainers t ON s.trainer_id = t.id 
            WHERE s.member_id = ? 
            ORDER BY s.schedule_date DESC, s.id DESC 
            LIMIT 1
        ");
        $schedulesStmt->execute([$m['id']]);
        $latestSchedule = $schedulesStmt->fetch(PDO::FETCH_ASSOC);
        if ($latestSchedule) {
            $m['trainer_name'] = $latestSchedule['trainer_name'];
            $m['schedule_info'] = 'Lịch một lần: ' . formatDate($latestSchedule['schedule_date']);
            $m['schedule_type'] = 'Một lần';
            $ptCount = $latestSchedule['students_count'] ?: 0;
            $m['overload'] = $ptCount > 5 ? ' (Quá tải: ' . $ptCount . ' HV)' : '';
        } else {
            $m['trainer_name'] = 'Chưa gán';
            $m['schedule_info'] = '';
            $m['schedule_type'] = 'Chưa có';
            $m['overload'] = '';
        }
    }
    $members[] = $m;
}

$packages = $packageModel->getForSelect();

// Query trainers cho modal (hoạt động, sắp xếp theo name)
$trainersStmt = $pdo->prepare("
    SELECT id, name, specialization, students_count 
    FROM trainers 
    WHERE status = 'Hoạt động' 
    ORDER BY name
");
$trainersStmt->execute();
$allTrainers = $trainersStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<link rel="stylesheet" href="style.css">
<!-- Page Header -->
<div class="page-header">
    <div>
        <h1>👥 Quản lý Hội viên</h1>
        <p class="text-gray-600">Tổng cộng: <strong><?php echo count($members); ?></strong> hội viên</p>
    </div>
    <button class="btn btn-primary" id="addButton" type="button">
        <i class="fas fa-plus"></i> Thêm hội viên
    </button>
</div>

<!-- Search -->
<div class="card mb-6">
    <form method="GET" class="flex gap-2">
        <input type="text" name="search" class="form-control flex-1" placeholder="Tìm kiếm theo tên, số điện thoại, email..." value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-search"></i> Tìm kiếm
        </button>
        <?php if ($search): ?>
            <a href="/members.php" class="btn" style="background: #6b7280; color: white;">
                <i class="fas fa-times"></i> Xóa
            </a>
        <?php endif; ?>
    </form>
</div>

<!-- Members Table -->
<div class="card overflow-x-auto">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Tên</th>
                <th>SĐT</th>
                <th>Gói tập</th>
                <th>Ngày hết</th>
                <th>Trạng thái TT</th>
                <th>PT hiện tại</th>
                <th>Lịch tập</th>
                <th>Hành động</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($members)): ?>
                <tr>
                    <td colspan="9" class="text-center py-8 text-gray-500">Không có dữ liệu</td>
                </tr>
            <?php else:
                foreach ($members as $m): 
                    $hasPackage = $m['package_name'] !== 'Chưa đăng ký';
                    $expired = $hasPackage && !empty($m['end_date']) && strtotime($m['end_date']) < time();
            ?>
                <tr class="cursor-pointer hover:bg-gray-50 member-row" data-member-id="<?php echo $m['id']; ?>">
                    <td><?php echo $m['id']; ?></td>
                    <td class="font-medium"><?php echo htmlspecialchars($m['name']); ?></td>
                    <td><?php echo htmlspecialchars($m['phone']); ?></td>
                    <td><span class="badge badge-info"><?php echo htmlspecialchars($m['package_name']); ?></span></td>
                    <td>
                        <?php if (!$hasPackage): ?>
                            <span class="badge badge-warning">Chưa đăng ký</span>
                        <?php elseif ($expired): ?>
                            <span class="badge badge-danger"><?php echo formatDate($m['end_date']); ?> (Hết hạn)</span>
                        <?php else: ?>
                            <span class="badge badge-success"><?php echo formatDate($m['end_date']); ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge <?php echo $m['payment_status'] === 'Đã thanh toán' ? 'badge-success' : 'badge-warning'; ?>">
                            <?php echo htmlspecialchars($m['payment_status']); ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($m['trainer_name'] !== 'Chưa gán'): ?>
                            <span class="badge badge-info"><?php echo htmlspecialchars($m['trainer_name'] . $m['overload']); ?></span>
                        <?php else: ?>
                            <span class="badge badge-warning"><?php echo $m['trainer_name']; ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge badge-secondary"><?php echo htmlspecialchars($m['schedule_type']); ?></span>
                        <br><small class="text-gray-500"><?php echo htmlspecialchars($m['schedule_info']); ?></small>
                    </td>
                    <td class="space-x-1" onclick="event.stopPropagation();">
                        <button class="btn btn-sm btn-success" onclick="openPurchaseModal(<?php echo $m['id']; ?>); event.stopPropagation();">
                            <i class="fas fa-shopping-cart"></i> Mua gói
                        </button>
                        <button class="btn btn-sm" onclick="openRenewModal(<?php echo $m['id']; ?>); event.stopPropagation();">
                            <i class="fas fa-redo"></i> Gia hạn
                        </button>
                        <button class="btn btn-sm btn-info" onclick="openAssignPtModal(<?php echo $m['id']; ?>); event.stopPropagation();">
                            <i class="fas fa-user-plus"></i> Gán PT
                        </button>
                        <button class="btn btn-sm" style="background: #3b82f6; color: white;" onclick="editMember(<?php echo $m['id']; ?>); event.stopPropagation();">
                            <i class="fas fa-edit"></i> Sửa
                        </button>
                        <form method="POST" style="display: inline;" onsubmit="return confirm('Bạn chắc chắn muốn xóa?'); event.stopPropagation();">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $m['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger" onclick="event.stopPropagation();">
                                <i class="fas fa-trash"></i> Xóa
                            </button>
                        </form>
                    </td>
                </tr>
            <?php 
                endforeach;
            endif; 
            ?>
        </tbody>
    </table>
</div>

<!-- Add Member Modal -->
<div id="addMemberModal" class="modal" style="display: none;">
    <div class="modal-overlay-close" onclick="closeModal('addMemberModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h2>➕ Thêm hội viên mới</h2>
            <button class="modal-close" onclick="closeModal('addMemberModal')">&times;</button>
        </div>
        <form method="POST" class="modal-body">
            <input type="hidden" name="action" value="add">
            
            <div class="form-group">
                <label class="form-label">Họ tên *</label>
                <input type="text" name="name" class="form-control" required placeholder="Nhập họ tên">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Ngày sinh *</label>
                    <input type="date" name="dob" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Giới tính</label>
                    <select name="gender" class="form-control">
                        <option value="Nam">Nam</option>
                        <option value="Nữ">Nữ</option>
                        <option value="Khác">Khác</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Chiều cao (cm)</label>
                    <input type="number" name="height" class="form-control" step="0.01" placeholder="170">
                </div>
                <div class="form-group">
                    <label class="form-label">Cân nặng (kg)</label>
                    <input type="number" name="weight" class="form-control" step="0.01" placeholder="70">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Số điện thoại *</label>
                <input type="tel" name="phone" class="form-control" required placeholder="0901234567">
            </div>

            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" placeholder="email@example.com">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Loại gói tập</label>
                    <select name="package_id" id="addPackageSelect" class="form-control">
                        <option value="">Không chọn</option>
                        <?php foreach ($packages as $p): ?>
                            <option value="<?php echo $p['id']; ?>" data-duration="<?php echo $p['duration_months']; ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Số buổi PT</label>
                    <input type="number" name="pt_sessions" class="form-control" value="0" min="0">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Ngày bắt đầu</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Ngày kết thúc</label>
                    <input type="date" name="end_date" class="form-control">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Trạng thái thanh toán</label>
                <select name="payment_status" class="form-control">
                    <option value="Chưa thanh toán">Chưa thanh toán</option>
                    <option value="Đã thanh toán">Đã thanh toán</option>
                    <option value="Hoàn tiền">Hoàn tiền</option>
                </select>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn" style="background: #6b7280; color: white;" onclick="closeModal('addMemberModal')">Hủy</button>
                <button type="submit" class="btn btn-primary">Thêm hội viên</button>
            </div>
        </form>
    </div>
</div>
<!-- Member Detail Modal -->
<div id="memberDetailModal" class="modal" style="display:none;">
    <div class="modal-overlay-close" onclick="closeModal('memberDetailModal')"></div>
    <div class="modal-dialog" style="max-width: 700px;">
        <div class="modal-header">
            <h2>👤 Thông tin chi tiết hội viên</h2>
            <button class="modal-close" onclick="closeModal('memberDetailModal')">&times;</button>
        </div>
        <div class="modal-body">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4" id="memberDetailContent">
                <!-- Nội dung sẽ được điền bằng JavaScript -->
                <div class="text-center py-8">
                    <div class="spinner"></div>
                    <p>Đang tải thông tin...</p>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn" style="background: #6b7280; color: white;" onclick="closeModal('memberDetailModal')">Đóng</button>
            <button type="button" class="btn btn-primary" id="editFromDetailBtn" onclick="editFromDetail()">
                <i class="fas fa-edit"></i> Sửa thông tin
            </button>
        </div>
    </div>
</div>
<!-- Edit Member Modal -->
<div id="editMemberModal" class="modal" style="display: none;">
    <div class="modal-overlay-close" onclick="closeModal('editMemberModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h2>✏️ Chỉnh sửa hội viên</h2>
            <button class="modal-close" onclick="closeModal('editMemberModal')">&times;</button>
        </div>
        <form method="POST" class="modal-body">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="editMemberId" value="">
            
            <div class="form-group">
                <label class="form-label">Họ tên *</label>
                <input type="text" name="name" id="editMemberName" class="form-control" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Ngày sinh *</label>
                    <input type="date" name="dob" id="editMemberDOB" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Giới tính</label>
                    <select name="gender" id="editMemberGender" class="form-control">
                        <option value="Nam">Nam</option>
                        <option value="Nữ">Nữ</option>
                        <option value="Khác">Khác</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Chiều cao (cm)</label>
                    <input type="number" name="height" id="editMemberHeight" class="form-control" step="0.01">
                </div>
                <div class="form-group">
                    <label class="form-label">Cân nặng (kg)</label>
                    <input type="number" name="weight" id="editMemberWeight" class="form-control" step="0.01">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Số điện thoại *</label>
                <input type="tel" name="phone" id="editMemberPhone" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" id="editMemberEmail" class="form-control">
            </div>

            <div class="modal-footer">
                <button type="button" class="btn" style="background: #6b7280; color: white;" onclick="closeModal('editMemberModal')">Hủy</button>
                <button type="submit" class="btn btn-primary">Cập nhật</button>
            </div>
        </form>
    </div>
</div>

<!-- Assign PT Modal -->
<div id="assignPtModal" class="modal" style="display:none;">
    <div class="modal-overlay-close" onclick="closeModal('assignPtModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h2>👨‍🏫 Gán PT cho hội viên</h2>
            <button class="modal-close" onclick="closeModal('assignPtModal')">&times;</button>
        </div>
        <form method="POST" class="modal-body">
            <input type="hidden" name="action" value="assign_pt">
            <input type="hidden" name="member_id" id="assignMemberId" value="">

            <div class="form-group">
                <label class="form-label">Chọn PT *</label>
                <select name="trainer_id" id="assignTrainerSelect" class="form-control" required>
                    <option value="">-- Chọn PT --</option>
                    <?php foreach ($allTrainers as $t): ?>
                        <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?> (<?php echo htmlspecialchars($t['specialization']); ?>, <?php echo $t['students_count']; ?> HV)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Loại lịch</label>
                <select name="schedule_type" id="scheduleType" class="form-control">
                    <option value="single">Lịch một lần</option>
                    <option value="recurring">Lịch lặp hàng tuần</option>
                </select>
            </div>

            <!-- Single date (mặc định) -->
            <div id="singleDateGroup" class="form-group">
                <label class="form-label">Ngày tập *</label>
                <input type="date" name="schedule_date" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
            </div>

            <!-- Recurring options (ẩn ban đầu) -->
            <div id="recurringGroup" style="display: none;">
                <div class="form-group">
                    <label class="form-label">Chọn ngày trong tuần (tối đa 4 ngày)</label>
                    <div id="daysCheckboxContainer" class="checkbox-group" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.5rem; margin-top: 0.5rem;">
                        <!-- Checkboxes sẽ được generate dynamic bằng JS -->
                    </div>
                    <small id="availableDaysHint" class="text-gray-500">Chọn PT và ngày để xem slot trống.</small>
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
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Giờ tập *</label>
                    <input type="time" name="schedule_time" class="form-control" required value="09:00">
                </div>
                <div class="form-group">
                    <label class="form-label">Thời lượng (phút)</label>
                    <input type="number" name="duration" class="form-control" value="60" min="30">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Bài tập chính</label>
                <textarea name="exercises" class="form-control" rows="2" placeholder="Ví dụ: Bench press 3x10, Squat 4x8"></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Ghi chú</label>
                <textarea name="notes" class="form-control" rows="2" placeholder="Lưu ý đặc biệt..."></textarea>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn" style="background: #6b7280; color: white;" onclick="closeModal('assignPtModal')">Hủy</button>
                <button type="submit" class="btn btn-primary">Gán PT & Tạo lịch</button>
            </div>
        </form>
    </div>
</div>

<script>
// Đảm bảo script chạy sau khi DOM load
document.addEventListener('DOMContentLoaded', function() {
    // Dữ liệu hội viên cho modal edit (chỉ personal fields)
    let membersData = [];
    try {
        membersData = <?php echo json_encode(array_map(function($m) {
            return [
                'id' => $m['id'],
                'name' => $m['name'],
                'dob' => $m['dob'],
                'gender' => $m['gender'],
                'height' => $m['height'],
                'weight' => $m['weight'],
                'phone' => $m['phone'],
                'email' => $m['email']
            ];
        }, $members)); ?>;
    } catch (e) {
        console.error('Lỗi load dữ liệu members:', e);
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
            alert('Không tìm thấy modal: ' + modalId);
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
    const addButton = document.getElementById('addButton');
    if (addButton) {
        addButton.addEventListener('click', function() {
            openModal('addMemberModal');
        });
    }

    // Function editMember
    window.editMember = function(id) {
        const member = membersData.find(m => m.id == id);
        if (!member) {
            console.error('Member not found:', id);
            alert('Không tìm thấy hội viên ID: ' + id);
            return;
        }
        
        // Điền dữ liệu vào form edit (only personal)
        document.getElementById('editMemberId').value = member.id;
        document.getElementById('editMemberName').value = member.name || '';
        document.getElementById('editMemberDOB').value = member.dob || '';
        document.getElementById('editMemberGender').value = member.gender || '';
        document.getElementById('editMemberHeight').value = member.height || '';
        document.getElementById('editMemberWeight').value = member.weight || '';
        document.getElementById('editMemberPhone').value = member.phone || '';
        document.getElementById('editMemberEmail').value = member.email || '';
        
        openModal('editMemberModal');
    };

    // Function openAssignPtModal
    window.openAssignPtModal = function(memberId) {
        document.getElementById('assignMemberId').value = memberId;
        document.getElementById('assignTrainerSelect').selectedIndex = 0;
        document.getElementById('scheduleType').value = 'single';
        // Reset checkbox container khi mở modal
        const container = document.getElementById('daysCheckboxContainer');
        container.innerHTML = '';  // Clear trước khi mở
        openModal('assignPtModal');
    };

    // JS cho modal Assign PT - Move element selection inside DOMContentLoaded to ensure elements exist
    function initAssignPtModal() {
        console.log('initAssignPtModal called');
        
        const scheduleTypeSelect = document.getElementById('scheduleType');
        const singleGroup = document.getElementById('singleDateGroup');
        const recurringGroup = document.getElementById('recurringGroup');
        const trainerSelect = document.getElementById('assignTrainerSelect');
        const hintEl = document.getElementById('availableDaysHint');
        const container = document.getElementById('daysCheckboxContainer');
        
        // Safety checks
        if (!scheduleTypeSelect) console.error('scheduleTypeSelect not found');
        if (!singleGroup) console.error('singleGroup not found');
        if (!recurringGroup) console.error('recurringGroup not found');
        if (!trainerSelect) console.error('trainerSelect not found');
        if (!hintEl) console.error('hintEl not found');
        if (!container) console.error('daysCheckboxContainer not found');
        
        if (!scheduleTypeSelect || !singleGroup || !recurringGroup || !trainerSelect || !hintEl || !container) {
            console.warn('Some modal elements not found - skipping PT assignment modal setup');
            return;
        }
        
        console.log('All elements found, proceeding with initialization');
        
        const startDateInput = recurringGroup.querySelector('input[name="start_date"]');
        const endDateInput = recurringGroup.querySelector('input[name="end_date"]');
        
        if (!startDateInput || !endDateInput) {
            console.warn('Date inputs not found - skipping PT assignment modal setup');
            return;
        }

        scheduleTypeSelect.addEventListener('change', function() {
            if (this.value === 'recurring') {
                singleGroup.style.display = 'none';
                recurringGroup.style.display = 'block';
                loadAvailableDays();  // Load khi chuyển sang recurring
            } else {
                singleGroup.style.display = 'block';
                recurringGroup.style.display = 'none';
            }
        });

        // AJAX load available days khi chọn trainer - Chỉ hiện checkbox cho ngày trống
        function loadAvailableDays() {
            const trainerId = trainerSelect.value;
            if (!trainerId) {
                hintEl.textContent = 'Chọn PT trước để xem ngày trống.';
                container.innerHTML = '';  // Clear container
                return;
            }
            const startDate = startDateInput.value || '<?php echo date('Y-m-d'); ?>';
            const endDate = endDateInput.value || '<?php echo date('Y-m-d', strtotime('+1 month')); ?>';
            
            hintEl.textContent = '⏳ Đang tải...';
            container.innerHTML = '';  // Clear trước khi load mới
            
            // Try multiple possible URL formats
            const urls = [
                `/api/available_days.php?trainer_id=${trainerId}&start_date=${startDate}&end_date=${endDate}`,
                `./api/available_days.php?trainer_id=${trainerId}&start_date=${startDate}&end_date=${endDate}`
            ];
            
            const attemptFetch = (urlIndex = 0) => {
                if (urlIndex >= urls.length) {
                    hintEl.textContent = '❌ Lỗi tải: Không thể kết nối API. Hiển thị tất cả ngày.';
                    renderAllCheckboxes();  // Fallback: Hiện tất cả nếu API fail
                    return;
                }
                
                const url = urls[urlIndex];
                console.log('Fetching attempt', urlIndex + 1, ':', url);
                
                fetch(url)
                    .then(res => {
                        console.log('Response status:', res.status);
                        if (!res.ok) {
                            throw new Error(`HTTP ${res.status}: ${res.statusText}`);
                        }
                        return res.text();
                    })
                    .then(text => {
                        console.log('Response text:', text);
                        
                        try {
                            const data = JSON.parse(text);
                            console.log('Parsed data:', data);
                            
                            // Check if data object exists
                            if (!data) {
                                throw new Error('Response is null or undefined');
                            }
                            
                            // Check if available property exists
                            if (data.available === undefined) {
                                throw new Error('Response missing "available" property');
                            }
                            
                            // Check if available is an array
                            if (!Array.isArray(data.available)) {
                                throw new Error(`"available" is not an array, got: ${typeof data.available}`);
                            }
                            
                            console.log('Available days:', data.available);
                            
                            // Render chỉ checkbox cho ngày trống
                            renderCheckboxesForDays(data.available);
                            
                            const dayNames = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
                            const availableNames = data.available.map(d => dayNames[d-1]).join(', ');
                            hintEl.textContent = data.available.length ? `✅ Ngày trống: ${availableNames}` : '⚠️ Trainer full tuần!';
                        } catch (parseErr) {
                            console.error('JSON parse error:', parseErr);
                            throw parseErr;
                        }
                    })
                    .catch(err => {
                        console.error('Fetch error at attempt', urlIndex + 1, ':', err);
                        // Try next URL
                        attemptFetch(urlIndex + 1);
                    });
            };
            
            attemptFetch();
        }

        // Function render checkbox chỉ cho ngày trống (dynamic HTML)
        function renderCheckboxesForDays(availableDays) {
            const dayLabels = [
                { value: 1, label: 'CN' },
                { value: 2, label: 'T2' },
                { value: 3, label: 'T3' },
                { value: 4, label: 'T4' },
                { value: 5, label: 'T5' },
                { value: 6, label: 'T6' },
                { value: 7, label: 'T7' }
            ];
            
            availableDays.forEach(dayValue => {
                const day = dayLabels.find(d => d.value === dayValue);
                if (day) {
                    const label = document.createElement('label');
                    label.style.display = 'flex';
                    label.style.alignItems = 'center';
                    label.style.fontSize = '0.9rem';
                    
                    const checkbox = document.createElement('input');
                    checkbox.type = 'checkbox';
                    checkbox.name = 'days_of_week[]';
                    checkbox.value = day.value;
                    checkbox.style.marginRight = '0.5rem';
                    
                    label.appendChild(checkbox);
                    label.appendChild(document.createTextNode(day.label));
                    
                    container.appendChild(label);
                }
            });
            
            // Attach validation event sau khi render
            const newCheckboxes = container.querySelectorAll('input[name="days_of_week[]"]');
            newCheckboxes.forEach(cb => {
                cb.addEventListener('change', function() {
                    const checked = Array.from(newCheckboxes).filter(c => c.checked).length;
                    if (checked > 4) {
                        this.checked = false;
                        alert('Tối đa 4 ngày/tuần!');
                    }
                });
            });
        }

        // Fallback: Render tất cả checkboxes nếu API fail
        function renderAllCheckboxes() {
            const allDays = [1,2,3,4,5,6,7];
            renderCheckboxesForDays(allDays);
            hintEl.textContent += ' (Chế độ fallback)';
        }

        // Trigger khi thay đổi trainer/start/end
        trainerSelect.addEventListener('change', loadAvailableDays);
        startDateInput.addEventListener('change', loadAvailableDays);
        endDateInput.addEventListener('change', loadAvailableDays);
        
        console.log('initAssignPtModal completed successfully');
    }
    
    // Initialize PT assignment modal after all elements are loaded
    console.log('About to call initAssignPtModal');
    initAssignPtModal();
    console.log('initAssignPtModal call completed');

    // Đóng modal khi nhấn ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const openModals = document.querySelectorAll('.modal[style*="block"], .modal[style*="flex"]');
            openModals.forEach(modal => {
                modal.style.display = 'none';
                document.body.style.overflow = '';
            });
        }
    });

    // Auto-compute end_date for add modal
    document.addEventListener('change', function(e) {
        if (e.target.id === 'addPackageSelect') {
            const select = e.target;
            const startInput = document.querySelector('#addMemberModal input[name="start_date"]');
            const endInput = document.querySelector('#addMemberModal input[name="end_date"]');
            if (select.value && startInput.value) {
                const duration = select.selectedOptions[0].dataset.duration;
                if (duration) {
                    let start = new Date(startInput.value);
                    start.setMonth(start.getMonth() + parseInt(duration));
                    endInput.value = start.toISOString().split('T')[0];
                }
            } else {
                endInput.value = '';
            }
        }
        if (e.target.name === 'start_date' && e.target.closest('#addMemberModal')) {
            const select = document.getElementById('addPackageSelect');
            if (select.value) {
                select.dispatchEvent(new Event('change'));
            }
        }
    });

    console.log('Script loaded successfully. Members data length:', membersData.length);
});

// Thêm CSS inline cho modal để đảm bảo hiển thị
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
    }
    .checkbox-group label {
        display: flex;
        align-items: center;
        font-size: 0.9rem;
    }
    .checkbox-group input[type="checkbox"] {
        margin-right: 0.5rem;
    }
`;
document.head.appendChild(modalStyle);



// Biến lưu memberId đang xem chi tiết
let currentDetailMemberId = null;

// Xử lý click vào dòng
document.addEventListener('DOMContentLoaded', function() {
    // Thêm sự kiện click cho các dòng member
    const memberRows = document.querySelectorAll('.member-row');
    memberRows.forEach(row => {
        row.addEventListener('click', function(e) {
            // Không xử lý nếu click vào nút action
            if (e.target.closest('button') || e.target.closest('form')) {
                return;
            }
            
            const memberId = this.getAttribute('data-member-id');
            if (memberId) {
                openMemberDetail(memberId);
            }
        });
    });
});

// Mở modal chi tiết
function openMemberDetail(memberId) {
    currentDetailMemberId = memberId;
    const modal = document.getElementById('memberDetailModal');
    const content = document.getElementById('memberDetailContent');
    
    // Hiển thị loading
    content.innerHTML = `
        <div class="col-span-2 text-center py-8">
            <div class="spinner"></div>
            <p>Đang tải thông tin...</p>
        </div>
    `;
    
    openModal('memberDetailModal');
    
    // Load dữ liệu chi tiết bằng AJAX
    loadMemberDetail(memberId);
}

// Load chi tiết member bằng AJAX
function loadMemberDetail(memberId) {
    const content = document.getElementById('memberDetailContent');
    
    // Tạo URL với nhiều định dạng có thể
    const urls = [
        `/api/get_member_detail.php?id=${memberId}`,
        `./api/get_member_detail.php?id=${memberId}`,
        `/api/member_detail.php?id=${memberId}`,
        `./api/member_detail.php?id=${memberId}`
    ];
    
    const attemptFetch = (urlIndex = 0) => {
        if (urlIndex >= urls.length) {
            content.innerHTML = `
                <div class="col-span-2 text-center py-8 text-red-600">
                    <i class="fas fa-exclamation-triangle fa-2x mb-4"></i>
                    <p>Không thể tải thông tin. Vui lòng thử lại!</p>
                    <button class="btn mt-4" onclick="loadMemberDetail(${memberId})">
                        <i class="fas fa-redo"></i> Thử lại
                    </button>
                </div>
            `;
            return;
        }
        
        const url = urls[urlIndex];
        console.log('Fetching member detail from:', url);
        
        fetch(url)
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                if (data.error) {
                    throw new Error(data.error);
                }
                renderMemberDetail(data);
            })
            .catch(error => {
                console.error('Error loading member detail:', error);
                // Thử URL tiếp theo
                attemptFetch(urlIndex + 1);
            });
    };
    
    attemptFetch();
}

// Render chi tiết member
function renderMemberDetail(data) {
    const content = document.getElementById('memberDetailContent');
    
    // Tính toán tuổi từ ngày sinh
    const calculateAge = (dob) => {
        if (!dob) return 'N/A';
        const birthDate = new Date(dob);
        const today = new Date();
        let age = today.getFullYear() - birthDate.getFullYear();
        const m = today.getMonth() - birthDate.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }
        return age;
    };
    
    // Tính toán trạng thái gói tập
    const getPackageStatus = (endDate) => {
        if (!endDate) return { text: 'Không có gói', class: 'badge-warning' };
        
        const today = new Date();
        const end = new Date(endDate);
        const daysLeft = Math.ceil((end - today) / (1000 * 60 * 60 * 24));
        
        if (daysLeft < 0) {
            return { text: `Đã hết hạn (${Math.abs(daysLeft)} ngày)`, class: 'badge-danger' };
        } else if (daysLeft <= 7) {
            return { text: `Sắp hết hạn (${daysLeft} ngày)`, class: 'badge-warning' };
        } else {
            return { text: `Còn ${daysLeft} ngày`, class: 'badge-success' };
        }
    };
    
    const age = calculateAge(data.dob);
    const packageStatus = getPackageStatus(data.end_date);
    const bmi = data.height && data.weight ? 
        (data.weight / ((data.height/100) * (data.height/100))).toFixed(1) : 'N/A';
    
    // Tạo HTML cho chi tiết
    const html = `
        <!-- Thông tin cá nhân -->
        <div class="col-span-2">
            <div class="bg-blue-50 p-3 rounded mb-4">
                <h3 class="font-semibold text-gray-900 border-b pb-2 mb-2 text-lg">
                    <i class="fas fa-user-circle mr-2"></i>Thông tin cá nhân
                </h3>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <p class="text-sm text-gray-700 mb-1">Họ tên</p>
                        <p class="font-semibold">${data.name || 'N/A'}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-700 mb-1">Tuổi</p>
                        <p class="font-semibold">${age} tuổi</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-700 mb-1">Giới tính</p>
                        <p class="font-semibold">${data.gender || 'N/A'}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-700 mb-1">Số điện thoại</p>
                        <p class="font-semibold">${data.phone || 'N/A'}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-700 mb-1">Email</p>
                        <p class="font-semibold">${data.email || 'N/A'}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-700 mb-1">Ngày sinh</p>
                        <p class="font-semibold">${data.dob ? formatDate(data.dob) : 'N/A'}</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Thông tin thể chất -->
        <div class="bg-green-50 p-3 rounded">
            <h3 class="font-semibold text-gray-900 border-b pb-2 mb-2">
                <i class="fas fa-heartbeat mr-2"></i>Thông tin thể chất
            </h3>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <p class="text-sm text-gray-700 mb-1">Chiều cao</p>
                    <p class="font-semibold">${data.height ? data.height + ' cm' : 'N/A'}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-700 mb-1">Cân nặng</p>
                    <p class="font-semibold">${data.weight ? data.weight + ' kg' : 'N/A'}</p>
                </div>
                <div class="col-span-2">
                    <p class="text-sm text-gray-700 mb-1">Chỉ số BMI</p>
                    <p class="font-semibold">${bmi} 
                        ${bmi !== 'N/A' ? 
                            (bmi < 18.5 ? '(Thiếu cân)' : 
                             bmi < 23 ? '(Bình thường)' : 
                             bmi < 25 ? '(Thừa cân)' : '(Béo phì)') : ''}
                    </p>
                </div>
            </div>
        </div>
        
        <!-- Thông tin gói tập -->
        <div class="bg-purple-50 p-3 rounded">
            <h3 class="font-semibold text-gray-900 border-b pb-2 mb-2">
                <i class="fas fa-dumbbell mr-2"></i>Thông tin gói tập
            </h3>
            <div class="space-y-2">
                <div>
                    <p class="text-sm text-gray-700 mb-1">Gói đang sử dụng</p>
                    <p class="font-semibold">${data.package_name || 'Chưa đăng ký'}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-700 mb-1">Ngày bắt đầu</p>
                    <p class="font-semibold">${data.start_date ? formatDate(data.start_date) : 'N/A'}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-700 mb-1">Ngày kết thúc</p>
                    <p class="font-semibold">${data.end_date ? formatDate(data.end_date) : 'N/A'}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-700 mb-1">Trạng thái</p>
                    <span class="badge ${packageStatus.class}">${packageStatus.text}</span>
                </div>
                <div>
                    <p class="text-sm text-gray-700 mb-1">Buổi PT còn lại</p>
                    <p class="font-semibold">${data.pt_remaining || 0} buổi</p>
                </div>
            </div>
        </div>
        
        <!-- Thông tin huấn luyện viên -->
        <div class="bg-yellow-50 p-3 rounded">
            <h3 class="font-semibold text-gray-900 border-b pb-2 mb-2">
                <i class="fas fa-user-tie mr-2"></i>Thông tin huấn luyện viên
            </h3>
            <div class="space-y-2">
                <div>
                    <p class="text-sm text-gray-700 mb-1">HLV phụ trách</p>
                    <p class="font-semibold">${data.trainer_name || 'Chưa gán'}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-700 mb-1">Loại lịch</p>
                    <p class="font-semibold">${data.schedule_type || 'Chưa có'}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-700 mb-1">Thông tin lịch</p>
                    <p class="font-semibold">${data.schedule_info || 'N/A'}</p>
                </div>
            </div>
        </div>
        
        <!-- Lịch sử thanh toán (nếu có) -->
        ${data.payment_history && data.payment_history.length > 0 ? `
        <div class="col-span-2 bg-gray-50 p-3 rounded">
            <h3 class="font-semibold text-gray-900 border-b pb-2 mb-2">
                <i class="fas fa-history mr-2"></i>Lịch sử thanh toán gần đây
            </h3>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="py-2 px-3 text-left">Ngày</th>
                            <th class="py-2 px-3 text-left">Số tiền</th>
                            <th class="py-2 px-3 text-left">Phương thức</th>
                            <th class="py-2 px-3 text-left">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${data.payment_history.slice(0, 3).map(payment => `
                            <tr class="border-b">
                                <td class="py-2 px-3">${formatDate(payment.payment_date)}</td>
                                <td class="py-2 px-3">${parseFloat(payment.amount).toLocaleString('vi-VN')} ₫</td>
                                <td class="py-2 px-3">${payment.method}</td>
                                <td class="py-2 px-3">
                                    <span class="badge ${payment.status === 'completed' ? 'badge-success' : 'badge-warning'}">
                                        ${payment.status === 'completed' ? 'Đã thanh toán' : 'Chưa thanh toán'}
                                    </span>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        </div>
        ` : ''}
    `;
    
    content.innerHTML = html;
    
    // Cập nhật nút sửa
    document.getElementById('editFromDetailBtn').onclick = function() {
        closeModal('memberDetailModal');
        editMember(memberId);
    };
}

// Hàm định dạng ngày tháng (có thể đã có trong helpers)
function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('vi-VN');
}

// Hàm sửa từ modal chi tiết
function editFromDetail() {
    if (currentDetailMemberId) {
        closeModal('memberDetailModal');
        editMember(currentDetailMemberId);
    }
}
</script>

<!-- Purchase Package Modal -->
<div id="purchaseModal" class="modal" style="display:none;">
    <div class="modal-overlay-close" onclick="closeModal('purchaseModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h2>🛒 Mua gói cho hội viên</h2>
            <button class="modal-close" onclick="closeModal('purchaseModal')">&times;</button>
        </div>
        <form method="POST" class="modal-body">
            <input type="hidden" name="action" value="purchase">
            <input type="hidden" name="member_id" id="purchaseMemberId" value="">

            <div class="form-group">
                <label class="form-label">Chọn gói *</label>
                <?php if (empty($packages)): ?>
                    <div class="text-center text-red-600">Chưa có gói tập nào. Vui lòng tạo gói tại <a href="/packages.php">Quản lý gói</a>.</div>
                <?php else: ?>
                    <select name="package_id" id="purchasePackageSelect" class="form-control" required>
                        <option value="">-- Chọn gói --</option>
                        <?php foreach ($packages as $p): ?>
                            <option value="<?php echo $p['id']; ?>" data-price="<?php echo $p['price']; ?>"><?php echo htmlspecialchars($p['name']); ?> - <?php echo number_format($p['price'], 0, ',', '.'); ?> ₫</option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label">Số tiền (VND)</label>
                <input type="number" name="amount" id="purchaseAmount" class="form-control" step="0.01">
            </div>

            <div class="form-group">
                <label class="form-label">Phương thức thanh toán</label>
                <select name="method" class="form-control">
                    <option value="cash">Tiền mặt</option>
                    <option value="card">Thẻ</option>
                    <option value="bank">Chuyển khoản</option>
                </select>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn" style="background: #6b7280; color: white;" onclick="closeModal('purchaseModal')">Hủy</button>
                <button type="submit" class="btn btn-primary" id="purchaseSubmit" <?php echo empty($packages) ? 'disabled' : ''; ?>>Xác nhận mua</button>
            </div>
        </form>
    </div>
</div>

<!-- Renew Package Modal -->
<div id="renewModal" class="modal" style="display:none;">
    <div class="modal-overlay-close" onclick="closeModal('renewModal')"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <h2>🔁 Gia hạn gói</h2>
            <button class="modal-close" onclick="closeModal('renewModal')">&times;</button>
        </div>
        <form method="POST" class="modal-body">
            <input type="hidden" name="action" value="renew">
            <input type="hidden" name="member_id" id="renewMemberId" value="">

            <div class="form-group">
                <label class="form-label">Chọn gói *</label>
                <?php if (empty($packages)): ?>
                    <div class="text-center text-red-600">Chưa có gói tập nào. Vui lòng tạo gói tại <a href="/packages.php">Quản lý gói</a>.</div>
                <?php else: ?>
                    <select name="package_id" id="renewPackageSelect" class="form-control" required>
                        <option value="">-- Chọn gói --</option>
                        <?php foreach ($packages as $p): ?>
                            <option value="<?php echo $p['id']; ?>" data-price="<?php echo $p['price']; ?>"><?php echo htmlspecialchars($p['name']); ?> - <?php echo number_format($p['price'], 0, ',', '.'); ?> ₫</option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label">Số tiền (VND)</label>
                <input type="number" name="amount" id="renewAmount" class="form-control" step="0.01">
            </div>

            <div class="form-group">
                <label class="form-label">Phương thức thanh toán</label>
                <select name="method" class="form-control">
                    <option value="cash">Tiền mặt</option>
                    <option value="card">Thẻ</option>
                    <option value="bank">Chuyển khoản</option>
                </select>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn" style="background: #6b7280; color: white;" onclick="closeModal('renewModal')">Hủy</button>
                <button type="submit" class="btn btn-primary" id="renewSubmit" <?php echo empty($packages) ? 'disabled' : ''; ?>>Xác nhận gia hạn</button>
            </div>
        </form>
    </div>
</div>

<script>
// Packages data for JS (id -> price mapping)
let packagesData = {};
try {
    packagesData = <?php echo json_encode(array_column($packages, null, 'id')); ?>;
} catch (e) {
    console.error('Lỗi khi load packages:', e);
}

function openPurchaseModal(memberId) {
    const memberIdInput = document.getElementById('purchaseMemberId');
    const pkgSelect = document.getElementById('purchasePackageSelect');
    const amountInput = document.getElementById('purchaseAmount');
    memberIdInput.value = memberId;
    pkgSelect.selectedIndex = 0;
    amountInput.value = '';
    openModal('purchaseModal');
}

function openRenewModal(memberId) {
    const memberIdInput = document.getElementById('renewMemberId');
    const pkgSelect = document.getElementById('renewPackageSelect');
    const amountInput = document.getElementById('renewAmount');
    memberIdInput.value = memberId;
    pkgSelect.selectedIndex = 0;
    amountInput.value = '';
    openModal('renewModal');
}

// Auto-fill amount when package selected
document.addEventListener('change', function(e) {
    if (e.target && e.target.matches('#purchasePackageSelect')) {
        const opt = e.target.selectedOptions[0];
        if (opt && opt.dataset && opt.dataset.price) {
            document.getElementById('purchaseAmount').value = opt.dataset.price;
        }
    }
    if (e.target && e.target.matches('#renewPackageSelect')) {
        const opt = e.target.selectedOptions[0];
        if (opt && opt.dataset && opt.dataset.price) {
            document.getElementById('renewAmount').value = opt.dataset.price;
        }
    }
});
</script>

<?php include __DIR__ . '/app/views/layouts/footer.php'; ?>