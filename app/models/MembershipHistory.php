<?php
require_once __DIR__ . '/BaseModel.php';

class MembershipHistory extends BaseModel {
    protected $table = 'membership_history';

    public function add($memberId, $packageId, $startDate, $endDate, $paymentId = null, $action = 'purchase') {
        $data = [
            'member_id' => $memberId,
            'package_id' => $packageId,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'payment_id' => $paymentId,
            'action' => $action
        ];
        return $this->create($data);
    }

    public function getForMember($memberId) {
        $stmt = $this->pdo->prepare("SELECT mh.*, mp.name as package_name FROM {$this->table} mh LEFT JOIN membership_packages mp ON mh.package_id = mp.id WHERE mh.member_id = ? ORDER BY mh.created_at DESC");
        $stmt->execute([$memberId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
