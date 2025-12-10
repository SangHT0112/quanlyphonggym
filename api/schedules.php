<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/app/models/Schedule.php';

$scheduleModel = new Schedule($pdo);

header('Content-Type: application/json');

$trainerId = $_GET['trainer_id'] ?? 0;
$schedules = $scheduleModel->getSchedulesForTrainer($trainerId);

echo json_encode($schedules);
?>