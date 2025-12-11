<?php
require_once '../../config/database.php';
session_start();

if (!isset($_SESSION['resident_id'])) {
    http_response_code(401);
    exit(json_encode(['error' => 'Unauthorized']));
}

$department = $_GET['department'] ?? '';

if (empty($department)) {
    http_response_code(400);
    exit(json_encode(['error' => 'Department is required']));
}

try {
    $stmt = $conn->prepare("
        SELECT id, name 
        FROM staff 
        WHERE department = ?
        ORDER BY name ASC
    ");
    $stmt->execute([$department]);
    $staff = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: application/json');
    echo json_encode($staff);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
} 