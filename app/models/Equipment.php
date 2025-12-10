<?php
require_once __DIR__ . '/BaseModel.php';

/**
 * Equipment Model
 */
class Equipment extends BaseModel {
    protected $table = 'equipment';

    public function getByStatus($status) {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE status = ?");
        $stmt->execute([$status]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMaintenanceNeeded() {
        $stmt = $this->pdo->query(
            "SELECT * FROM {$this->table} WHERE next_maintenance <= CURDATE() ORDER BY next_maintenance"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
