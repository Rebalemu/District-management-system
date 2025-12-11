<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['staff_id'])) {
    http_response_code(401);
    exit(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['success' => false, 'message' => 'Method not allowed']));
}

if (!isset($_POST['resident_id']) || !isset($_POST['message'])) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => 'Missing required fields']));
}

$resident_id = $_POST['resident_id'];
$message = trim($_POST['message']);
$staff_id = $_SESSION['staff_id'];

if (empty($message)) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => 'Message cannot be empty']));
}

try {
    $stmt = $conn->prepare("
        INSERT INTO messages (sender_id, receiver_id, message) 
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$staff_id, $resident_id, $message]);
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
} 