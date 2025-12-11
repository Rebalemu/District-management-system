<?php
require_once '../../config/database.php';
session_start();

if (!isset($_SESSION['resident_id'])) {
    http_response_code(401);
    exit(json_encode(['error' => 'Unauthorized']));
}

try {
    // Get pending requests count
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM requests 
        WHERE resident_id = ? AND status = 'pending'
    ");
    $stmt->execute([$_SESSION['resident_id']]);
    $pending_requests = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Get pending appointments count
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM appointments 
        WHERE resident_id = ? AND status = 'pending'
    ");
    $stmt->execute([$_SESSION['resident_id']]);
    $pending_appointments = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Get unread notifications count
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM notifications 
        WHERE user_id = ? AND is_read = 0
    ");
    $stmt->execute([$_SESSION['resident_id']]);
    $unread_notifications = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Update session variables
    $_SESSION['pending_requests'] = $pending_requests;
    $_SESSION['pending_appointments'] = $pending_appointments;
    $_SESSION['unread_notifications'] = $unread_notifications;

    // Return counts as JSON
    header('Content-Type: application/json');
    echo json_encode([
        'pending_requests' => $pending_requests,
        'pending_appointments' => $pending_appointments,
        'unread_notifications' => $unread_notifications
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
} 