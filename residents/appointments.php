<?php
require_once '../config/database.php';
require_once '../config/languages.php';
require_once '../includes/resident_header.php';

// Check if resident is logged in
if (!isset($_SESSION['resident_id'])) {
    header("Location: login.php");
    exit();
}

// Get all appointments for the resident
$stmt = $conn->prepare("
    SELECT a.*, s.name as staff_name, s.department
    FROM appointments a
    LEFT JOIN staff s ON a.staff_id = s.id
    WHERE a.resident_id = ?
    ORDER BY 
        CASE 
            WHEN a.status = 'pending' THEN 1
            WHEN a.status = 'approved' THEN 2
            ELSE 3
        END,
        COALESCE(a.approved_date, a.requested_date) DESC
");
$stmt->execute([$_SESSION['resident_id']]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get appointment statistics
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_appointments,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_appointments,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_appointments,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_appointments
    FROM appointments 
    WHERE resident_id = ?
");
$stmt->execute([$_SESSION['resident_id']]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get upcoming appointments (next 7 days)
$stmt = $conn->prepare("
    SELECT a.*, s.name as staff_name, s.department
    FROM appointments a
    LEFT JOIN staff s ON a.staff_id = s.id
    WHERE a.resident_id = ? 
    AND a.status = 'approved'
    AND a.approved_date >= CURRENT_DATE
    AND a.approved_date <= DATE_ADD(CURRENT_DATE, INTERVAL 7 DAY)
    ORDER BY a.approved_date ASC
");
$stmt->execute([$_SESSION['resident_id']]);
$upcoming = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container py-4">
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-light">
                <div class="card-body text-center">
                    <h3 class="card-title"><?= $stats['total_appointments'] ?></h3>
                    <p class="card-text text-muted"><?= __('total_appointments') ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body text-center">
                    <h3 class="card-title"><?= $stats['pending_appointments'] ?></h3>
                    <p class="card-text"><?= __('pending_appointments') ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h3 class="card-title"><?= $stats['approved_appointments'] ?></h3>
                    <p class="card-text"><?= __('approved_appointments') ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body text-center">
                    <h3 class="card-title"><?= $stats['rejected_appointments'] ?></h3>
                    <p class="card-text"><?= __('rejected_appointments') ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Upcoming Appointments -->
    <?php if ($upcoming): ?>
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="fas fa-calendar-day me-2"></i>
                <?= __('upcoming_appointments') ?>
            </h5>
        </div>
        <div class="card-body">
            <div class="list-group">
                <?php foreach ($upcoming as $appointment): ?>
                    <div class="list-group-item">
                        <div class="d-flex w-100 justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1">
                                    <?= date('l, M d, Y', strtotime($appointment['approved_date'])) ?>
                                    at <?= date('h:i A', strtotime($appointment['approved_date'])) ?>
                                </h6>
                                <p class="mb-1"><?= htmlspecialchars($appointment['reason']) ?></p>
                                <small class="text-muted">
                                    <?= __('with') ?>: <?= htmlspecialchars($appointment['staff_name']) ?>
                                    (<?= htmlspecialchars($appointment['department']) ?>)
                                </small>
                            </div>
                            <span class="badge bg-success"><?= __('confirmed') ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- All Appointments -->
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h4 class="card-title mb-0">
                    <i class="fas fa-calendar me-2"></i>
                    <?= __('all_appointments') ?>
                </h4>
                <a href="book_appointment.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>
                    <?= __('book_appointment') ?>
                </a>
            </div>
        </div>
        <div class="card-body">
            <?php if ($appointments): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th><?= __('date') ?></th>
                                <th><?= __('staff') ?></th>
                                <th><?= __('department') ?></th>
                                <th><?= __('reason') ?></th>
                                <th><?= __('status') ?></th>
                                <th><?= __('comments') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $appointment): ?>
                                <tr>
                                    <td>
                                        <?php if ($appointment['status'] == 'approved'): ?>
                                            <?= date('M d, Y h:i A', strtotime($appointment['approved_date'])) ?>
                                        <?php else: ?>
                                            <?= date('M d, Y h:i A', strtotime($appointment['requested_date'])) ?>
                                            <?php if ($appointment['status'] == 'pending'): ?>
                                                <small class="text-muted d-block"><?= __('requested') ?></small>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($appointment['staff_name'] ?? __('unassigned')) ?></td>
                                    <td><?= htmlspecialchars($appointment['department']) ?></td>
                                    <td><?= htmlspecialchars($appointment['reason']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= getStatusColor($appointment['status']) ?>">
                                            <?= ucfirst($appointment['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($appointment['staff_comment']): ?>
                                            <button type="button" class="btn btn-sm btn-info" 
                                                    data-bs-toggle="tooltip" 
                                                    title="<?= htmlspecialchars($appointment['staff_comment']) ?>">
                                                <i class="fas fa-comment-dots"></i>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <p class="text-muted mb-4"><?= __('no_appointments') ?></p>
                    <a href="book_appointment.php" class="btn btn-primary">
                        <i class="fas fa-calendar-plus me-2"></i>
                        <?= __('book_first_appointment') ?>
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
        case 'approved':
            return 'success';
        case 'rejected':
            return 'danger';
        default:
            return 'secondary';
    }
}

require_once '../includes/resident_footer.php';
?> 