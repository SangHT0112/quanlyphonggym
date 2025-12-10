<?php
// app/models/RecurringSchedule.php
class RecurringSchedule {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function create($data) {
        $sql = "INSERT INTO recurring_schedules (member_id, trainer_id, days_of_week, schedule_time, duration_minutes, start_date, end_date, exercises, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Hoạt động')";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $data['member_id'], $data['trainer_id'], json_encode($data['days_of_week']),
            $data['schedule_time'], $data['duration_minutes'], $data['start_date'],
            $data['end_date'], $data['exercises'] ?? null, $data['notes'] ?? null
        ]);
    }

    public function getByMemberId($memberId) {
        $sql = "SELECT rs.*, t.name as trainer_name FROM recurring_schedules rs LEFT JOIN trainers t ON rs.trainer_id = t.id WHERE rs.member_id = ? AND rs.status = 'Hoạt động' ORDER BY rs.created_at DESC LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$memberId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function hasConflict($trainerId, $proposedDays, $time, $startDate, $endDate) {
        if (empty($proposedDays)) return false;
        $dayConditions = [];
        foreach ($proposedDays as $day) {
            $dayConditions[] = "day_{$day}_active = 1";
        }
        $dayWhere = implode(' OR ', $dayConditions);

        $sql = "SELECT COUNT(*) FROM recurring_schedules 
                WHERE trainer_id = ? AND schedule_time = ? AND status = 'Hoạt động' 
                AND ({$dayWhere}) 
                AND (start_date <= ? AND end_date >= ?)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$trainerId, $time, $endDate, $startDate]);
        return $stmt->fetchColumn() > 0;
    }

    public function getAvailableDays($trainerId, $startDate, $endDate) {
        $allDays = [1,2,3,4,5,6,7];
        $bookedDays = [];

        $sql = "SELECT days_of_week FROM recurring_schedules 
                WHERE trainer_id = ? AND status = 'Hoạt động' 
                AND (start_date <= ? AND end_date >= ?)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$trainerId, $endDate, $startDate]);
        $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($schedules as $sch) {
            $days = json_decode($sch['days_of_week'], true) ?? [];
            $bookedDays = array_merge($bookedDays, $days);
        }
        $bookedDays = array_unique(array_filter($bookedDays));

        return array_diff($allDays, $bookedDays);
    }

    public function getForTrainer($trainerId, $expand = false) {
        $stmt = $this->pdo->prepare("
            SELECT rs.*, m.name as member_name 
            FROM recurring_schedules rs 
            LEFT JOIN members m ON rs.member_id = m.id 
            WHERE rs.trainer_id = ? AND rs.status = 'Hoạt động' 
            ORDER BY rs.start_date DESC
        ");
        $stmt->execute([$trainerId]);
        $recurring = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$expand) {
            return $recurring;
        }

        // Expand to flat schedules (generate dates based on days_of_week)
        $flatSchedules = [];
        foreach ($recurring as $rs) {
            $daysOfWeek = json_decode($rs['days_of_week'], true); // Parse JSON array [1,2,3...]
            $startDate = new DateTime($rs['start_date']);
            $endDate = new DateTime($rs['end_date']);
            $currentDate = clone $startDate;

            while ($currentDate <= $endDate) {
                $dayNum = (int) $currentDate->format('N'); // 1=CN, 2=T2, ..., 7=T7
                if (in_array($dayNum, $daysOfWeek)) {
                    $flatSchedules[] = [
                        'id' => $rs['id'],
                        'recurring_id' => $rs['id'], // Để phân biệt
                        'member_name' => $rs['member_name'],
                        'schedule_date' => $currentDate->format('Y-m-d'),
                        'schedule_time' => $rs['schedule_time'],
                        'duration' => $rs['duration_minutes'],
                        'exercises' => $rs['exercises'],
                        'notes' => $rs['notes'],
                        'type' => 'Recurring' // Để biết là lịch lặp
                    ];
                }
                $currentDate->modify('+1 day');
            }
        }
        return $flatSchedules;
    }
}