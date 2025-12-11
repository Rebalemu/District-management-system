<?php
require_once '../config/database.php';
require_once '../config/languages.php';
require_once '../includes/resident_header.php';

// Check if resident is logged in
if (!isset($_SESSION['resident_id'])) {
    header("Location: login.php");
    exit();
}

// Get all requests for the resident
$stmt = $conn->prepare("
    SELECT r.*, s.name as staff_name, s.department
    FROM requests r
    LEFT JOIN staff s ON r.staff_id = s.id
    WHERE r.resident_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$_SESSION['resident_id']]);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

    <!-- Requests List -->
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h4 class="card-title mb-0">
                    <i class="fas fa-list me-2"></i>
                    <?= __('my_requests') ?>
                </h4>
                <a href="new_request.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>
                    <?= __('new_request') ?>
                </a>
            </div>
        </div>
        <div class="card-body">
            <?php if ($requests): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th><?= __('request_type') ?></th>
                                <th><?= __('department') ?></th>
                                <th><?= __('status') ?></th>
                                <th><?= __('assigned_to') ?></th>
                                <th><?= __('submitted_on') ?></th>
                                <th><?= __('actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $request): ?>
                                <tr>
                                    <td><?= __($request['request_type']) ?></td>
                                    <td><?= htmlspecialchars($request['department']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= getStatusColor($request['status']) ?>">
                                            <?= ucfirst($request['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= $request['staff_name'] ? htmlspecialchars($request['staff_name']) : __('unassigned') ?>
                                    </td>
                                    <td><?= date('M d, Y', strtotime($request['created_at'])) ?></td>
                                    <td>
                                        <a href="track_request.php?id=<?= $request['id'] ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-eye me-1"></i>
                                            <?= __('view') ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <p class="text-muted mb-4"><?= __('no_requests') ?></p>
                    <a href="new_request.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>
                        <?= __('submit_first_request') ?>
                    </a>
                </div>
            <?php endif; ?>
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
        default:
            return 'secondary';
    }
}

require_once '../includes/resident_footer.php';
?> 