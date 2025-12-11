<?php
require_once '../config/database.php';
require_once '../config/languages.php';
require_once '../includes/header.php';

$department = $_SESSION['staff_department'];

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['request_id']) && isset($_POST['status']) && isset($_POST['notes'])) {
        $request_id = $_POST['request_id'];
        $status = $_POST['status'];
        $notes = trim($_POST['notes']);
        
        // Start transaction
        $conn->beginTransaction();
        
        try {
            // Verify request belongs to staff's department
            $stmt = $conn->prepare("
                SELECT id FROM requests 
                WHERE id = ? AND department = ?
            ");
            $stmt->execute([$request_id, $department]);
            if (!$stmt->fetch()) {
                throw new Exception('Unauthorized: Request not in your department');
            }
            
            // Update request status
            $stmt = $conn->prepare("
                UPDATE requests 
                SET status = ?, staff_id = ?
                WHERE id = ? AND department = ?
            ");
            $stmt->execute([$status, $_SESSION['staff_id'], $request_id, $department]);
            
            // Add to request logs
            $stmt = $conn->prepare("
                INSERT INTO request_logs (request_id, staff_id, status, notes)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$request_id, $_SESSION['staff_id'], $status, $notes]);
            
            // Add notification for resident
            $stmt = $conn->prepare("
                INSERT INTO notifications (user_id, title, message)
                SELECT resident_id, 
                       CONCAT('Request #', id, ' Status Updated'),
                       CONCAT('Your ', department, ' request has been updated to: ', ?)
                FROM requests
                WHERE id = ?
            ");
            $stmt->execute([$status, $request_id]);
            
            $conn->commit();
            $success_message = 'Request status updated successfully';
        } catch (Exception $e) {
            $conn->rollBack();
            $error_message = $e->getMessage();
        }
    }
}

// Fetch requests for staff's department
$stmt = $conn->prepare("
    SELECT r.*, res.name as resident_name
    FROM requests r
    JOIN residents res ON r.resident_id = res.id
    WHERE r.department = ?
    ORDER BY 
        CASE r.status
            WHEN 'pending' THEN 1
            WHEN 'in_progress' THEN 2
            WHEN 'resolved' THEN 3
            WHEN 'rejected' THEN 4
        END,
        r.created_at DESC
");
$stmt->execute([$department]);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container py-4">
    <!-- Department Header -->
    <div class="card mb-4">
        <div class="card-body">
            <h3 class="card-title">
                <i class="fas fa-tasks me-2"></i>
                <?= htmlspecialchars($department) ?> Requests
            </h3>
        </div>
    </div>

    <?php if (isset($success_message)): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($success_message) ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th><?= __('resident_name') ?></th>
                            <th><?= __('request_type') ?></th>
                            <th><?= __('status') ?></th>
                            <th><?= __('date') ?></th>
                            <th><?= __('actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $request): ?>
                            <tr>
                                <td>#<?= $request['id'] ?></td>
                                <td><?= htmlspecialchars($request['resident_name']) ?></td>
                                <td><?= htmlspecialchars($request['request_type']) ?></td>
                                <td>
                                    <span class="badge bg-<?= getStatusColor($request['status']) ?>">
                                        <?= ucfirst($request['status']) ?>
                                    </span>
                                </td>
                                <td><?= date('M d, Y', strtotime($request['created_at'])) ?></td>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-info" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#viewModal<?= $request['id'] ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if ($request['status'] !== 'resolved' && $request['status'] !== 'rejected'): ?>
                                            <button type="button" class="btn btn-sm btn-primary" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#updateModal<?= $request['id'] ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-sm btn-secondary" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#historyModal<?= $request['id'] ?>">
                                            <i class="fas fa-history"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            
                            <!-- View Modal -->
                            <div class="modal fade" id="viewModal<?= $request['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Request Details</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <dl class="row">
                                                <dt class="col-sm-4">Request ID</dt>
                                                <dd class="col-sm-8">#<?= $request['id'] ?></dd>
                                                
                                                <dt class="col-sm-4">Resident</dt>
                                                <dd class="col-sm-8"><?= htmlspecialchars($request['resident_name']) ?></dd>
                                                
                                                <dt class="col-sm-4">Type</dt>
                                                <dd class="col-sm-8"><?= htmlspecialchars($request['request_type']) ?></dd>
                                                
                                                <dt class="col-sm-4">Description</dt>
                                                <dd class="col-sm-8"><?= htmlspecialchars($request['description']) ?></dd>
                                                
                                                <dt class="col-sm-4">Status</dt>
                                                <dd class="col-sm-8">
                                                    <span class="badge bg-<?= getStatusColor($request['status']) ?>">
                                                        <?= ucfirst($request['status']) ?>
                                                    </span>
                                                </dd>
                                                
                                                <dt class="col-sm-4">Created</dt>
                                                <dd class="col-sm-8"><?= date('M d, Y H:i', strtotime($request['created_at'])) ?></dd>
                                            </dl>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Update Modal -->
                            <?php if ($request['status'] !== 'resolved' && $request['status'] !== 'rejected'): ?>
                                <div class="modal fade" id="updateModal<?= $request['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Update Request Status</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form method="POST">
                                                <div class="modal-body">
                                                    <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                                                    
                                                    <div class="mb-3">
                                                        <label class="form-label">Status</label>
                                                        <select name="status" class="form-select" required>
                                                            <option value="in_progress" <?= $request['status'] === 'in_progress' ? 'selected' : '' ?>>
                                                                In Progress
                                                            </option>
                                                            <option value="resolved" <?= $request['status'] === 'resolved' ? 'selected' : '' ?>>
                                                                Resolved
                                                            </option>
                                                            <option value="rejected" <?= $request['status'] === 'rejected' ? 'selected' : '' ?>>
                                                                Rejected
                                                            </option>
                                                        </select>
                                                    </div>
                                                    
                                                    <div class="mb-3">
                                                        <label class="form-label">Notes</label>
                                                        <textarea name="notes" class="form-control" rows="3" required></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-primary">Update Status</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <!-- History Modal -->
                            <div class="modal fade" id="historyModal<?= $request['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Request History</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <?php
                                            $stmt = $conn->prepare("
                                                SELECT rl.*, s.name as staff_name
                                                FROM request_logs rl
                                                JOIN staff s ON rl.staff_id = s.id
                                                WHERE rl.request_id = ?
                                                ORDER BY rl.created_at DESC
                                            ");
                                            $stmt->execute([$request['id']]);
                                            $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                            
                                            if (empty($history)): ?>
                                                <p class="text-muted">No history available</p>
                                            <?php else: ?>
                                                <div class="list-group">
                                                    <?php foreach ($history as $log): ?>
                                                        <div class="list-group-item">
                                                            <div class="d-flex w-100 justify-content-between">
                                                                <h6 class="mb-1">
                                                                    Status changed to: 
                                                                    <span class="badge bg-<?= getStatusColor($log['status']) ?>">
                                                                        <?= ucfirst($log['status']) ?>
                                                                    </span>
                                                                </h6>
                                                                <small><?= date('M d, Y H:i', strtotime($log['created_at'])) ?></small>
                                                            </div>
                                                            <p class="mb-1"><?= htmlspecialchars($log['notes']) ?></p>
                                                            <small>By: <?= htmlspecialchars($log['staff_name']) ?></small>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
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
        default => 'secondary'
    };
}

require_once '../includes/footer.php';
?> 