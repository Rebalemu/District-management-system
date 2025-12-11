<?php
require_once '../config/database.php';
require_once '../config/languages.php';
require_once '../includes/resident_header.php';

$request_id = $_GET['id'] ?? '';
$request = null;
$documents = [];
$timeline = [];

if ($request_id) {
    // Get request details
    $stmt = $conn->prepare("
        SELECT r.*, s.name as staff_name, s.department
        FROM requests r
        LEFT JOIN staff s ON r.staff_id = s.id
        WHERE r.id = ? AND r.resident_id = ?
    ");
    $stmt->execute([$request_id, $_SESSION['resident_id']]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($request) {
        // Get request documents
        $stmt = $conn->prepare("
            SELECT * FROM request_documents 
            WHERE request_id = ?
            ORDER BY created_at ASC
        ");
        $stmt->execute([$request_id]);
        $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get request timeline
        $stmt = $conn->prepare("
            SELECT rl.*, s.name as staff_name
            FROM request_logs rl
            LEFT JOIN staff s ON rl.staff_id = s.id
            WHERE request_id = ?
            ORDER BY created_at DESC
        ");
        $stmt->execute([$request_id]);
        $timeline = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} else {
    // Get all requests for the resident
    $stmt = $conn->prepare("
        SELECT r.*, s.name as staff_name
        FROM requests r
        LEFT JOIN staff s ON r.staff_id = s.id
        WHERE r.resident_id = ?
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$_SESSION['resident_id']]);
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<div class="container py-4">
    <?php if ($request): ?>
        <div class="row justify-content-center">
            <div class="col-md-8">
                <!-- Request Details -->
                <div class="card mb-4">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="card-title mb-0">
                                <i class="fas fa-file-alt me-2"></i>
                                <?= __('request_details') ?>
                            </h4>
                            <a href="track_request.php" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-arrow-left me-2"></i>
                                <?= __('back_to_requests') ?>
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h5><?= __('request_type') ?></h5>
                                <p><?= __($request['request_type']) ?></p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <h5><?= __('status') ?></h5>
                                <span class="badge bg-<?= getStatusColor($request['status']) ?>">
                                    <?= ucfirst($request['status']) ?>
                                </span>
                            </div>
                        </div>

                        <div class="mb-4">
                            <h5><?= __('department') ?></h5>
                            <p><?= $request['department'] ?></p>
                        </div>

                        <div class="mb-4">
                            <h5><?= __('description') ?></h5>
                            <p><?= nl2br(htmlspecialchars($request['description'])) ?></p>
                        </div>

                        <?php if ($request['staff_name']): ?>
                            <div class="mb-4">
                                <h5><?= __('assigned_to') ?></h5>
                                <p><?= htmlspecialchars($request['staff_name']) ?></p>
                            </div>
                        <?php endif; ?>

                        <!-- Documents -->
                        <div class="mb-4">
                            <h5><?= __('submitted_documents') ?></h5>
                            <?php if ($documents): ?>
                                <div class="list-group">
                                    <?php foreach ($documents as $doc): ?>
                                        <a href="../uploads/requests/<?= $request_id ?>/<?= htmlspecialchars($doc['file_path']) ?>" 
                                           class="list-group-item list-group-item-action" target="_blank">
                                            <i class="fas fa-file me-2"></i>
                                            <?= __($doc['document_type']) ?>
                                            <small class="text-muted ms-2">
                                                (<?= date('M d, Y', strtotime($doc['created_at'])) ?>)
                                            </small>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted"><?= __('no_documents') ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Timeline -->
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title mb-0">
                            <i class="fas fa-history me-2"></i>
                            <?= __('request_timeline') ?>
                        </h4>
                    </div>
                    <div class="card-body">
                        <div class="timeline">
                            <?php foreach ($timeline as $event): ?>
                                <div class="timeline-item">
                                    <div class="timeline-marker bg-<?= getStatusColor($event['status']) ?>"></div>
                                    <div class="timeline-content">
                                        <h6 class="mb-0"><?= ucfirst($event['status']) ?></h6>
                                        <p class="mb-0"><?= htmlspecialchars($event['notes']) ?></p>
                                        <small class="text-muted">
                                            <?= date('M d, Y H:i', strtotime($event['created_at'])) ?>
                                            <?php if ($event['staff_name']): ?>
                                                <?= __('by') ?> <?= htmlspecialchars($event['staff_name']) ?>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Requests List -->
        <div class="row">
            <div class="col-12">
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
                        <?php if (isset($requests) && $requests): ?>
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
                                        <?php foreach ($requests as $req): ?>
                                            <tr>
                                                <td><?= __($req['request_type']) ?></td>
                                                <td><?= $req['department'] ?></td>
                                                <td>
                                                    <span class="badge bg-<?= getStatusColor($req['status']) ?>">
                                                        <?= ucfirst($req['status']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?= $req['staff_name'] ? htmlspecialchars($req['staff_name']) : __('unassigned') ?>
                                                </td>
                                                <td><?= date('M d, Y', strtotime($req['created_at'])) ?></td>
                                                <td>
                                                    <a href="?id=<?= $req['id'] ?>" class="btn btn-sm btn-primary">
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
        </div>
    <?php endif; ?>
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