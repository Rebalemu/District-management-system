<?php
require_once '../config/database.php';
require_once '../config/languages.php';
require_once '../includes/header.php';

// Get staff department
$department = $_SESSION['staff_department'];

// Get pending appointments count for department
$stmt = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM appointments a
    JOIN requests r ON a.resident_id = r.resident_id
    WHERE r.department = ? AND a.status = 'pending'
");
$stmt->execute([$department]);
$pending_appointments = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Get unread messages count
$stmt = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM messages 
    WHERE receiver_id = ? AND is_read = 0
");
$stmt->execute([$_SESSION['staff_id']]);
$unread_messages = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Get active requests count for department
$stmt = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM requests 
    WHERE department = ? AND status IN ('pending', 'in_progress')
");
$stmt->execute([$department]);
$active_requests = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Get department performance metrics
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_requests,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_requests,
        AVG(CASE WHEN status = 'resolved' 
            THEN TIMESTAMPDIFF(HOUR, created_at, updated_at)
            ELSE NULL 
        END) as avg_resolution_time
    FROM requests 
    WHERE department = ? 
    AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
");
$stmt->execute([$department]);
$metrics = $stmt->fetch(PDO::FETCH_ASSOC);

// Get recent activities for department
$stmt = $conn->prepare("
    (SELECT 'appointment' as type, a.id, a.created_at, a.status,
            CONCAT('Appointment request from resident #', a.resident_id) as description
     FROM appointments a
     JOIN requests r ON a.resident_id = r.resident_id
     WHERE r.department = ? AND a.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY))
    UNION ALL
    (SELECT 'request' as type, id, created_at, status,
            CONCAT('Request: ', request_type) as description
     FROM requests
     WHERE department = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY))
    ORDER BY created_at DESC
    LIMIT 5
");
$stmt->execute([$department, $department]);
$recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container py-4">
    <!-- Department Header -->
    <div class="card mb-4 bg-primary text-white">
        <div class="card-body">
            <h3 class="card-title">
                <i class="fas fa-building me-2"></i>
                <?= htmlspecialchars($department) ?> <?= __('department') ?>
            </h3>
            <p class="card-text"><?= __('welcome_back') ?>, <?= htmlspecialchars($_SESSION['staff_name']) ?></p>
        </div>
    </div>

    <!-- Department Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-info text-white h-100">
                <div class="card-body">
                    <h5 class="card-title"><?= __('pending_appointments') ?></h5>
                    <p class="display-4"><?= $pending_appointments ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white h-100">
                <div class="card-body">
                    <h5 class="card-title"><?= __('active_requests') ?></h5>
                    <p class="display-4"><?= $active_requests ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white h-100">
                <div class="card-body">
                    <h5 class="card-title"><?= __('resolution_rate') ?></h5>
                    <p class="display-4">
                        <?= $metrics['total_requests'] > 0 
                            ? round(($metrics['resolved_requests'] / $metrics['total_requests']) * 100) 
                            : 0 ?>%
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-secondary text-white h-100">
                <div class="card-body">
                    <h5 class="card-title"><?= __('avg_resolution_time') ?></h5>
                    <p class="display-4">
                        <?= $metrics['avg_resolution_time'] 
                            ? round($metrics['avg_resolution_time']) . __('hours')
                            : 'N/A' ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="card">
        <div class="card-header">
            <h4><?= __('recent_activities') ?></h4>
        </div>
        <div class="card-body">
            <div class="list-group">
                <?php foreach ($recent_activities as $activity): ?>
                    <div class="list-group-item">
                        <div class="d-flex w-100 justify-content-between">
                            <h5 class="mb-1">
                                <?php if ($activity['type'] === 'appointment'): ?>
                                    <?= __('appointment_request') ?> #<?= htmlspecialchars($activity['id']) ?>
                                <?php else: ?>
                                    <?= __('request_prefix') ?>: <?= htmlspecialchars($activity['description']) ?>
                                <?php endif; ?>
                            </h5>
                            <small><?= date('M d, Y', strtotime($activity['created_at'])) ?></small>
                        </div>
                        <p class="mb-1">
                            <?= __('status') ?>: 
                            <span class="badge bg-<?= getStatusColor($activity['status']) ?>">
                                <?= __(strtolower($activity['status'])) ?>
                            </span>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php
function getStatusColor($status) {
    return match($status) {
        'pending' => 'warning',
        'in_progress' => 'info',
        'resolved' => 'success',
        'rejected' => 'danger',
        'approved' => 'success',
        default => 'secondary'
    };
}
?>

<?php require_once '../includes/footer.php'; ?> 