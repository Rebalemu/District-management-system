<?php
require_once '../config/database.php';
require_once '../config/languages.php';
require_once '../includes/resident_header.php';

// Check if resident is logged in
if (!isset($_SESSION['resident_id'])) {
    header("Location: login.php");
    exit();
}

// Get resident's active requests
$stmt = $conn->prepare("
    SELECT r.*, s.name as staff_name, s.department 
    FROM requests r 
    LEFT JOIN staff s ON r.staff_id = s.id
    WHERE r.resident_id = ? AND r.status IN ('pending', 'in_progress')
    ORDER BY r.created_at DESC
    LIMIT 5
");
$stmt->execute([$_SESSION['resident_id']]);
$active_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get upcoming appointments
$stmt = $conn->prepare("
    SELECT a.*, s.name as staff_name, s.department
    FROM appointments a
    LEFT JOIN staff s ON a.staff_id = s.id
    WHERE a.resident_id = ? AND a.status != 'rejected'
    AND (a.approved_date >= CURRENT_DATE OR a.status = 'pending')
    ORDER BY COALESCE(a.approved_date, a.requested_date) ASC
    LIMIT 3
");
$stmt->execute([$_SESSION['resident_id']]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent notifications
$stmt = $conn->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmt->execute([$_SESSION['resident_id']]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get request statistics
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_requests,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_requests,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_requests,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_requests
    FROM requests 
    WHERE resident_id = ?
");
$stmt->execute([$_SESSION['resident_id']]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<div class="container py-4">
    <!-- Welcome Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h4 class="card-title">
                        <i class="fas fa-home me-2"></i>
                        <?= __('welcome_resident') ?>, <?= htmlspecialchars($_SESSION['resident_name']) ?>
                    </h4>
                    <p class="card-text"><?= __('dashboard_subtitle') ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-light">
                <div class="card-body text-center">
                    <h3 class="card-title"><?= $stats['total_requests'] ?></h3>
                    <p class="card-text text-muted"><?= __('total_requests') ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body text-center">
                    <h3 class="card-title"><?= $stats['pending_requests'] ?></h3>
                    <p class="card-text"><?= __('pending_requests') ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h3 class="card-title"><?= $stats['in_progress_requests'] ?></h3>
                    <p class="card-text"><?= __('in_progress_requests') ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h3 class="card-title"><?= $stats['resolved_requests'] ?></h3>
                    <p class="card-text"><?= __('resolved_requests') ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><?= __('quick_actions') ?></h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <a href="new_request.php" class="btn btn-primary w-100">
                                <i class="fas fa-file-alt me-2"></i>
                                <?= __('new_request') ?>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="book_appointment.php" class="btn btn-success w-100">
                                <i class="fas fa-calendar-plus me-2"></i>
                                <?= __('book_appointment') ?>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="complaints.php" class="btn btn-warning w-100">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                <?= __('file_complaint') ?>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="track_request.php" class="btn btn-info w-100">
                                <i class="fas fa-search me-2"></i>
                                <?= __('track_request') ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Active Requests -->
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><?= __('active_requests') ?></h5>
                    <a href="requests.php" class="btn btn-sm btn-primary"><?= __('view_all') ?></a>
                </div>
                <div class="card-body">
                    <?php if ($active_requests): ?>
                        <div class="list-group">
                            <?php foreach ($active_requests as $request): ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?= htmlspecialchars($request['request_type']) ?></h6>
                                        <small class="text-muted">
                                            <?= date('M d, Y', strtotime($request['created_at'])) ?>
                                        </small>
                                    </div>
                                    <p class="mb-1">
                                        <span class="badge bg-<?= getStatusColor($request['status']) ?>">
                                            <?= ucfirst($request['status']) ?>
                                        </span>
                                        <?php if ($request['staff_name']): ?>
                                            - Assigned to: <?= htmlspecialchars($request['staff_name']) ?>
                                        <?php endif; ?>
                                    </p>
                                    <small class="text-muted"><?= htmlspecialchars($request['department']) ?></small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-center text-muted mt-3"><?= __('no_active_requests') ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Upcoming Appointments -->
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><?= __('upcoming_appointments') ?></h5>
                    <a href="appointments.php" class="btn btn-sm btn-primary"><?= __('view_all') ?></a>
                </div>
                <div class="card-body">
                    <?php if ($appointments): ?>
                        <div class="list-group">
                            <?php foreach ($appointments as $appointment): ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1">
                                            <?= date('M d, Y', strtotime($appointment['status'] == 'approved' ? $appointment['approved_date'] : $appointment['requested_date'])) ?>
                                        </h6>
                                        <span class="badge bg-<?= getStatusColor($appointment['status']) ?>">
                                            <?= ucfirst($appointment['status']) ?>
                                        </span>
                                    </div>
                                    <p class="mb-1"><?= htmlspecialchars($appointment['reason']) ?></p>
                                    <small class="text-muted">
                                        <?php if ($appointment['staff_name']): ?>
                                            <?= __('with') ?>: <?= htmlspecialchars($appointment['staff_name']) ?> 
                                            (<?= htmlspecialchars($appointment['department']) ?>)
                                        <?php else: ?>
                                            <?= __('pending_assignment') ?>
                                        <?php endif; ?>
                                    </small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-center text-muted mt-3"><?= __('no_upcoming_appointments') ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Notifications -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><?= __('recent_notifications') ?></h5>
                    <a href="notifications.php" class="btn btn-sm btn-primary"><?= __('view_all') ?></a>
                </div>
                <div class="card-body">
                    <?php if ($notifications): ?>
                        <div class="list-group">
                            <?php foreach ($notifications as $notification): ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?= htmlspecialchars($notification['title']) ?></h6>
                                        <small class="text-muted">
                                            <?= timeAgo($notification['created_at']) ?>
                                        </small>
                                    </div>
                                    <p class="mb-1"><?= htmlspecialchars($notification['message']) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-center text-muted mt-3"><?= __('no_notifications') ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
function getStatusColor($status) {
    switch ($status) {
        case 'pending':
            return 'warning';
        case 'in_progress':
            return 'info';
        case 'resolved':
            return 'success';
        case 'rejected':
            return 'danger';
        case 'approved':
            return 'success';
        default:
            return 'secondary';
    }
}

function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    if ($diff->d == 0) {
        if ($diff->h == 0) {
            if ($diff->i == 0) {
                return __('just_now');
            }
            return $diff->i . ' ' . __('minutes_ago');
        }
        return $diff->h . ' ' . __('hours_ago');
    }
    if ($diff->d == 1) {
        return __('yesterday');
    }
    if ($diff->d < 7) {
        return $diff->d . ' ' . __('days_ago');
    }
    return date('M d, Y', strtotime($datetime));
}

require_once '../includes/resident_footer.php';
?> 