<?php
require_once '../config/database.php';
require_once '../config/languages.php';
require_once '../includes/header.php';

// Handle appointment actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && isset($_POST['appointment_id'])) {
        $appointment_id = $_POST['appointment_id'];
        $action = $_POST['action'];
        $comment = $_POST['comment'] ?? '';
        
        if ($action === 'approve') {
            $approved_date = $_POST['approved_date'];
            $stmt = $conn->prepare("UPDATE appointments SET status = 'approved', staff_id = ?, approved_date = ?, staff_comment = ? WHERE id = ?");
            $stmt->execute([$_SESSION['staff_id'], $approved_date, $comment, $appointment_id]);
            
            // Add notification
            $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message) SELECT resident_id, 'Appointment Approved', CONCAT('Your appointment request for ', DATE_FORMAT(requested_date, '%Y-%m-%d'), ' has been approved for ', ?) FROM appointments WHERE id = ?");
            $stmt->execute([$approved_date, $appointment_id]);
        } else if ($action === 'reject') {
            $stmt = $conn->prepare("UPDATE appointments SET status = 'rejected', staff_id = ?, staff_comment = ? WHERE id = ?");
            $stmt->execute([$_SESSION['staff_id'], $comment, $appointment_id]);
            
            // Add notification
            $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message) SELECT resident_id, 'Appointment Rejected', CONCAT('Your appointment request for ', DATE_FORMAT(requested_date, '%Y-%m-%d'), ' has been rejected. Reason: ', ?) FROM appointments WHERE id = ?");
            $stmt->execute([$comment, $appointment_id]);
        }
    }
}

// Fetch appointments
$stmt = $conn->prepare("
    SELECT a.*, r.name as resident_name 
    FROM appointments a 
    JOIN residents r ON a.resident_id = r.id 
    WHERE a.status = 'pending' 
    ORDER BY a.requested_date ASC
");
$stmt->execute();
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="card">
    <div class="card-header">
        <h2><?= __('appointments') ?></h2>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th><?= __('resident_name') ?></th>
                        <th><?= __('date') ?></th>
                        <th><?= __('reason') ?></th>
                        <th><?= __('actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $appointment): ?>
                    <tr>
                        <td><?= htmlspecialchars($appointment['resident_name']) ?></td>
                        <td><?= htmlspecialchars($appointment['requested_date']) ?></td>
                        <td><?= htmlspecialchars($appointment['reason']) ?></td>
                        <td>
                            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#approveModal<?= $appointment['id'] ?>">
                                <?= __('approve') ?>
                            </button>
                            <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal<?= $appointment['id'] ?>">
                                <?= __('reject') ?>
                            </button>
                            
                            <!-- Approve Modal -->
                            <div class="modal fade" id="approveModal<?= $appointment['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="POST">
                                            <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                            <input type="hidden" name="action" value="approve">
                                            
                                            <div class="modal-header">
                                                <h5 class="modal-title"><?= __('approve') ?> <?= __('appointment') ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label"><?= __('date') ?></label>
                                                    <input type="datetime-local" name="approved_date" class="form-control" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label"><?= __('comment') ?></label>
                                                    <textarea name="comment" class="form-control" rows="3"></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                <button type="submit" class="btn btn-success"><?= __('approve') ?></button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Reject Modal -->
                            <div class="modal fade" id="rejectModal<?= $appointment['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="POST">
                                            <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                            <input type="hidden" name="action" value="reject">
                                            
                                            <div class="modal-header">
                                                <h5 class="modal-title"><?= __('reject') ?> <?= __('appointment') ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label"><?= __('reason') ?></label>
                                                    <textarea name="comment" class="form-control" rows="3" required></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                <button type="submit" class="btn btn-danger"><?= __('reject') ?></button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?> 