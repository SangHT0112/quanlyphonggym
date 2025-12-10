<?php
// api/available_days.php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed', 'available' => []]);
    exit;
}

try {
    // Require database connection
    $dbFile = __DIR__ . '/../config/database.php';
    if (!file_exists($dbFile)) {
        throw new Exception('Database config not found: ' . $dbFile);
    }
    require_once $dbFile;
    
    // Require model
    $modelFile = __DIR__ . '/../app/models/RecurringSchedule.php';
    if (!file_exists($modelFile)) {
        throw new Exception('RecurringSchedule model not found: ' . $modelFile);
    }
    require_once $modelFile;

    if (!isset($pdo)) {
        throw new Exception('PDO connection not initialized');
    }

    $recurringModel = new RecurringSchedule($pdo);

    $trainerId = intval($_GET['trainer_id'] ?? 0);
    $startDate = $_GET['start_date'] ?? date('Y-m-d');
    $endDate = $_GET['end_date'] ?? date('Y-m-d', strtotime('+1 month'));

    if ($trainerId <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid trainer_id', 'available' => []]);
        exit;
    }

    $available = $recurringModel->getAvailableDays($trainerId, $startDate, $endDate);
    
    // Validate that $available is an array
    if (!is_array($available)) {
        throw new Exception('getAvailableDays returned non-array: ' . var_export($available, true));
    }

    $response = [
        'available' => array_values($available), // Re-index array to ensure proper JSON format
        'success' => true,
        'trainer_id' => $trainerId
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log('API Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => $e->getMessage(), 
        'available' => [], 
        'success' => false
    ]);
}
?>