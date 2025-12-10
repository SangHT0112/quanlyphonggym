<?php
require_once __DIR__ . '/BaseModel.php';

class Membership extends BaseModel {
    protected $table = 'memberships';

    // Get current active membership for a member
    public function getActive($memberId) {
        $stmt = $this->pdo->prepare(
            "SELECT m.*, mp.name as package_name, mp.duration_months, mp.price 
             FROM {$this->table} m 
             LEFT JOIN membership_packages mp ON m.package_id = mp.id 
             WHERE m.member_id = ? AND m.end_date >= CURDATE() 
             ORDER BY m.end_date DESC LIMIT 1"
        );
        $stmt->execute([$memberId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get all memberships for a member (history)
    public function getForMember($memberId) {
        $stmt = $this->pdo->prepare(
            "SELECT m.*, mp.name as package_name, mp.duration_months, mp.price 
             FROM {$this->table} m 
             LEFT JOIN membership_packages mp ON m.package_id = mp.id 
             WHERE m.member_id = ? 
             ORDER BY m.end_date DESC"
        );
        $stmt->execute([$memberId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get memberships expiring within N days
    public function getExpiringWithin($days = 7) {
        $threshold = date('Y-m-d', strtotime("+$days days"));
        $stmt = $this->pdo->prepare(
            "SELECT m.*, mb.name as member_name, mb.phone, mp.name as package_name 
             FROM {$this->table} m 
             JOIN members mb ON m.member_id = mb.id 
             LEFT JOIN membership_packages mp ON m.package_id = mp.id 
             WHERE m.end_date >= CURDATE() AND m.end_date <= ? 
             ORDER BY m.end_date ASC"
        );
        $stmt->execute([$threshold]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Create new membership
    public function register($memberId, $packageId, $startDate, $endDate, $ptRemaining = 0, $status = 'pending') {
        return $this->create([
            'member_id' => $memberId,
            'package_id' => $packageId,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'pt_remaining' => $ptRemaining,
            'payment_status' => $status
        ]);
    }

    // Renew membership
    public function renew($memberId, $packageId, $ptRemaining = 0) {
        // Get current membership
        $current = $this->getActive($memberId);
        if (!$current) {
            // No active membership, start from today
            $startDate = date('Y-m-d');
        } else {
            // Start from day after current end_date
            $startDate = date('Y-m-d', strtotime($current['end_date'] . ' +1 day'));
        }

        // Get package duration
        $pkg = $this->pdo->query("SELECT duration_months FROM membership_packages WHERE id = " . intval($packageId))->fetch();
        if (!$pkg) return false;

        $endDate = date('Y-m-d', strtotime($startDate . ' +' . $pkg['duration_months'] . ' months'));

        return $this->register($memberId, $packageId, $startDate, $endDate, $ptRemaining, 'pending');
    }
}
?>
