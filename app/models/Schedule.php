<?php
require_once __DIR__ . '/BaseModel.php';

/**
 * Schedule Model
 */
class Schedule extends BaseModel {
    protected $table = 'schedules';

    public function getWithDetails($id = null) {
        if ($id) {
            $stmt = $this->pdo->prepare(
                "SELECT s.*, m.name as member_name, t.name as trainer_name 
                 FROM {$this->table} s
                 LEFT JOIN members m ON s.member_id = m.id
                 LEFT JOIN trainers t ON s.trainer_id = t.id
                 WHERE s.id = ? ORDER BY s.schedule_date DESC"
            );
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        $stmt = $this->pdo->query(
            "SELECT s.*, m.name as member_name, t.name as trainer_name 
             FROM {$this->table} s
             LEFT JOIN members m ON s.member_id = m.id
             LEFT JOIN trainers t ON s.trainer_id = t.id
             ORDER BY s.schedule_date DESC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByMember($memberId) {
        $stmt = $this->pdo->prepare(
            "SELECT s.*, t.name as trainer_name 
             FROM {$this->table} s
             LEFT JOIN trainers t ON s.trainer_id = t.id
             WHERE s.member_id = ? ORDER BY s.schedule_date DESC"
        );
        $stmt->execute([$memberId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByTrainer($trainerId) {
        $stmt = $this->pdo->prepare(
            "SELECT s.*, m.name as member_name 
             FROM {$this->table} s
             LEFT JOIN members m ON s.member_id = m.id
             WHERE s.trainer_id = ? ORDER BY s.schedule_date DESC"
        );
        $stmt->execute([$trainerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markCompleted($id) {
        $stmt = $this->pdo->prepare(
            "UPDATE {$this->table} SET completed = 1 WHERE id = ?"
        );
        return $stmt->execute([$id]);
    }

    public function getUpcoming($days = 7) {
        $stmt = $this->pdo->prepare(
            "SELECT s.*, m.name as member_name, t.name as trainer_name 
             FROM {$this->table} s
             LEFT JOIN members m ON s.member_id = m.id
             LEFT JOIN trainers t ON s.trainer_id = t.id
             WHERE s.completed = 0 AND s.schedule_date <= DATE_ADD(NOW(), INTERVAL ? DAY)
             ORDER BY s.schedule_date ASC"
        );
        $stmt->execute([$days]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSchedulesForTrainer($trainerId) {
        $stmt = $this->pdo->prepare(
            "SELECT s.*, m.name AS member_name
            FROM {$this->table} s
            LEFT JOIN members m ON s.member_id = m.id
            WHERE s.trainer_id = ?
            ORDER BY s.schedule_date DESC"
        );
        $stmt->execute([$trainerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

}
?>
