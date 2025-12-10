<?php
require_once __DIR__ . '/BaseModel.php';

/**
 * Service Model
 */
class Service extends BaseModel {
    protected $table = 'services';

    public function getActive() {
        $stmt = $this->pdo->query(
            "SELECT * FROM {$this->table} ORDER BY name"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTotalRevenue() {
        $stmt = $this->pdo->query(
            "SELECT SUM(price) as total FROM {$this->table}"
        );
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'] ?? 0;
    }
}
?>
