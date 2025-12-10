<?php
require_once __DIR__ . '/BaseModel.php';

class Payment extends BaseModel {
    protected $table = 'payments';

    public function createForMember($memberId, $amount, $packageId = null, $method = 'cash', $status = 'completed', $note = null) {
        $data = [
            'member_id' => $memberId,
            'package_id' => $packageId,
            'amount' => $amount,
            'method' => $method,
            'status' => $status,
            'note' => $note
        ];
        return $this->create($data);
    }

    public function totalByPeriod($fromDate, $toDate) {
        $stmt = $this->pdo->prepare("SELECT SUM(amount) as total FROM {$this->table} WHERE payment_date BETWEEN ? AND ? AND status = 'completed'");
        $stmt->execute([$fromDate, $toDate]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'] ?? 0;
    }

    public function listForMember($memberId) {
        $stmt = $this->pdo->prepare("SELECT p.*, mp.name as package_name FROM {$this->table} p LEFT JOIN membership_packages mp ON p.package_id = mp.id WHERE p.member_id = ? ORDER BY p.payment_date DESC");
        $stmt->execute([$memberId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
