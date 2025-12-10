<?php
require_once __DIR__ . '/BaseModel.php';

/**
 * Trainer Model
 */
class Trainer extends BaseModel {
    protected $table = 'trainers';

    public function getAvailableTrainers() {
        $stmt = $this->pdo->query(
            "SELECT * FROM {$this->table} WHERE status = 'Hoạt động' ORDER BY name"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTrainerSchedule($trainerId) {
        $stmt = $this->pdo->prepare(
            "SELECT s.* FROM schedules s WHERE s.trainer_id = ? ORDER BY s.schedule_date"
        );
        $stmt->execute([$trainerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
