<?php
// Run: php scripts/seed_membership_packages.php
require_once __DIR__ . '/../config/database.php';

$packages = [
    ['name' => 'Gói 1 Tháng', 'duration_months' => 1, 'price' => 300000.00, 'description' => 'Gói tập 1 tháng - phù hợp thử nghiệm'],
    ['name' => 'Gói 3 Tháng', 'duration_months' => 3, 'price' => 800000.00, 'description' => 'Gói 3 tháng - tiết kiệm hơn'],
    ['name' => 'Gói 6 Tháng', 'duration_months' => 6, 'price' => 1500000.00, 'description' => 'Gói 6 tháng - ưu đãi dài hạn'],
    ['name' => 'Gói 12 Tháng', 'duration_months' => 12, 'price' => 2800000.00, 'description' => 'Gói 1 năm - tiết kiệm tối đa'],
];

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM membership_packages");
    $count = $stmt->fetchColumn();
    if ($count > 0) {
        echo "membership_packages already has $count rows. Aborting seeder.\n";
        exit(0);
    }

    $insert = $pdo->prepare("INSERT INTO membership_packages (name, duration_months, price, description) VALUES (:name, :duration_months, :price, :description)");
    foreach ($packages as $p) {
        $insert->execute([
            ':name' => $p['name'],
            ':duration_months' => $p['duration_months'],
            ':price' => $p['price'],
            ':description' => $p['description']
        ]);
    }

    echo "Inserted " . count($packages) . " membership_packages.\n";
} catch (Exception $e) {
    echo "Seeder failed: " . $e->getMessage() . "\n";
    exit(1);
}
