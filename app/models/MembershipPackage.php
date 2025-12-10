<?php
require_once __DIR__ . '/BaseModel.php';

class MembershipPackage extends BaseModel {
    protected $table = 'membership_packages';

    public function getByDuration($months) {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE duration_months = ? LIMIT 1");
        $stmt->execute([$months]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findById($id) {
        return $this->getById($id);
    }

    public function getForSelect() {
        $stmt = $this->pdo->query("SELECT id, name, duration_months, price FROM {$this->table} ORDER BY duration_months");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>