<?php
require_once '../../config/database.php';
session_start();

if (!isset($_SESSION['resident_id'])) {
    http_response_code(401);
    exit(json_encode(['error' => 'Unauthorized']));
}

$date = $_GET['date'] ?? '';
$staff_id = $_GET['staff_id'] ?? '';

if (empty($date) || empty($staff_id)) {
    http_response_code(400);
    exit(json_encode(['error' => 'Date and staff ID are required']));
}

try {
    // Get working hours (9 AM to 5 PM)
    $start_hour = 9;
    $end_hour = 17;
    $interval = 30; // 30-minute slots
    
    // Get booked appointments for the day
    $stmt = $conn->prepare("
        SELECT TIME_FORMAT(requested_date, '%H:%i') as time
        FROM appointments 
        WHERE staff_id = ? 
        AND DATE(requested_date) = ?
        AND status != 'rejected'
    ");
    $stmt->execute([$staff_id, $date]);
    $booked_times = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Generate available time slots
    $available_times = [];
    $current_time = strtotime("$date $start_hour:00:00");
    $end_time = strtotime("$date $end_hour:00:00");
    
    // If date is today, only show future times
    $min_time = ($date === date('Y-m-d')) ? time() : 0;
    
    while ($current_time < $end_time) {
        $time_str = date('H:i', $current_time);
        
        // Skip if time is in the past (for today's date)
        if ($current_time > $min_time && !in_array($time_str, $booked_times)) {
            $available_times[] = $time_str;
        }
        
        $current_time += $interval * 60; // Add interval in seconds
    }
    
    header('Content-Type: application/json');
    echo json_encode($available_times);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
} 