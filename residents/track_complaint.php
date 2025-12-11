<?php
require_once '../config/database.php';
require_once '../config/languages.php';
require_once '../includes/resident_header.php';

$tracking_number = $_GET['tracking'] ?? '';
$complaint = null;
$timeline = [];

if ($tracking_number) {
    // Get complaint details
    $stmt = $conn->prepare("
        SELECT c.*, s.name as staff_name, s.department
        FROM complaints c
        LEFT JOIN staff s ON c.staff_id = s.id
        WHERE c.tracking_number = ? AND c.resident_id = ?
    ");
    $stmt->execute([$tracking_number, $_SESSION['resident_id']]);
    $complaint = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($complaint) {
        // Get complaint timeline
        $stmt = $conn->prepare("
            SELECT * FROM complaint_timeline 
            WHERE complaint_id = ? 
            ORDER BY created_at DESC
        ");
        $stmt->execute([$complaint['id']]);
        $timeline = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <?php if ($complaint): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h4 class="card-title mb-0">
                            <i class="fas fa-search me-2"></i>
                            <?= __('complaint_details') ?>
                        </h4>
                    </div>
                    <div class="card-body">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h5><?= __('tracking_number') ?></h5>
                                <p class="text-primary fw-bold"><?= htmlspecialchars($tracking_number) ?></p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <h5><?= __('status') ?></h5>
                                <span class="badge bg-<?= getStatusColor($complaint['status']) ?>">
                                    <?= ucfirst($complaint['status']) ?>
                                </span>
                            </div>
                        </div>

                        <div class="mb-4">
                            <h5><?= __('complaint_subject') ?></h5>
                            <p><?= htmlspecialchars($complaint['subject']) ?></p>
                        </div>

                        <div class="mb-4">
                            <h5><?= __('complaint_category') ?></h5>
                            <p><?= __($complaint['category']) ?></p>
                        </div>

                        <div class="mb-4">
                            <h5><?= __('complaint_description') ?></h5>
                            <p><?= nl2br(htmlspecialchars($complaint['description'])) ?></p>
                        </div>

                        <?php if ($complaint['attachment']): ?>
                            <div class="mb-4">
                                <h5><?= __('attachment') ?></h5>
                                <a href="../uploads/complaints/<?= htmlspecialchars($complaint['attachment']) ?>" 
                                   class="btn btn-sm btn-outline-primary" target="_blank">
                                    <i class="fas fa-paperclip me-2"></i>
                                    <?= __('view_attachment') ?>
                                </a>
                            </div>
                        <?php endif; ?>

                        <?php if ($complaint['staff_name']): ?>
                            <div class="mb-4">
                                <h5><?= __('assigned_to') ?></h5>
                                <p>
                                    <?= htmlspecialchars($complaint['staff_name']) ?>
                                    (<?= htmlspecialchars($complaint['department']) ?>)
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Timeline -->
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title mb-0">
                            <i class="fas fa-history me-2"></i>
                            <?= __('complaint_timeline') ?>
                        </h4>
                    </div>
                    <div class="card-body">
                        <div class="timeline">
                            <?php foreach ($timeline as $index => $event): ?>
                                <div class="timeline-item">
                                    <div class="timeline-marker bg-<?= getStatusColor($event['status']) ?>"></div>
                                    <div class="timeline-content">
                                        <h6 class="mb-0"><?= ucfirst($event['status']) ?></h6>
                                        <p class="mb-0"><?= htmlspecialchars($event['notes']) ?></p>
                                        <small class="text-muted">
                                            <?= date('M d, Y H:i', strtotime($event['created_at'])) ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-body text-center">
                        <h4 class="text-muted mb-4"><?= __('no_complaint_found') ?></h4>
                        <a href="complaints.php" class="btn btn-primary">
                            <i class="fas fa-arrow-left me-2"></i>
                            <?= __('back_to_complaints') ?>
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.timeline {
    position: relative;
    padding: 20px 0;
}

.timeline-item {
    position: relative;
    padding-left: 40px;
    margin-bottom: 20px;
}

.timeline-marker {
    position: absolute;
    left: 0;
    top: 0;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    border: 3px solid #fff;
    box-shadow: 0 0 0 3px;
}

.timeline-content {
    position: relative;
    padding-bottom: 20px;
    border-bottom: 1px solid #dee2e6;
}

.timeline-item:last-child .timeline-content {
    border-bottom: none;
    padding-bottom: 0;
}

.timeline:before {
    content: '';
    position: absolute;
    left: 9px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #dee2e6;
}
</style>

<?php
function getStatusColor($status) {
    switch ($status) {
        case 'submitted':
            return 'primary';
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