<?php
require_once __DIR__ . '/BaseModel.php';

/**
 * Member Model
 */
class Member extends BaseModel {
    protected $table = 'members';
    
    public function getActiveMembers() {
        $stmt = $this->pdo->query("
            SELECT m.*, ms.end_date 
            FROM members m
            JOIN memberships ms ON ms.member_id = m.id
            WHERE ms.end_date >= CURDATE()
            ORDER BY m.name
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function getExpiredMembers() {
        $stmt = $this->pdo->query("
            SELECT m.*, ms.end_date 
            FROM members m
            JOIN memberships ms ON ms.member_id = m.id
            WHERE ms.end_date < CURDATE()
            ORDER BY m.name
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function searchByName($keyword) {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM {$this->table} WHERE name LIKE ? OR phone LIKE ? OR email LIKE ?"
        );
        $search = "%{$keyword}%";
        $stmt->execute([$search, $search, $search]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
