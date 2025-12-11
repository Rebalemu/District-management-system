<?php
require_once '../config/database.php';
require_once '../config/languages.php';
require_once '../includes/header.php';

// Handle message submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['subject']) && isset($_POST['message'])) {
        $subject = trim($_POST['subject']);
        $message = trim($_POST['message']);
        
        if (!empty($subject) && !empty($message)) {
            $stmt = $conn->prepare("
                INSERT INTO staff_to_admin_messages (staff_id, subject, message)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$_SESSION['staff_id'], $subject, $message]);
            
            $success_message = __('message_sent_success');
        }
    }
}

// Fetch previous messages
$stmt = $conn->prepare("
    SELECT * FROM staff_to_admin_messages 
    WHERE staff_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$_SESSION['staff_id']]);
$previous_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3><?= __('admin_communication') ?></h3>
            </div>
            <div class="card-body">
                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?= htmlspecialchars($success_message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="subject" class="form-label"><?= __('subject') ?></label>
                        <input type="text" class="form-control" id="subject" name="subject" required>
                        <div class="invalid-feedback">
                            <?= __('please_provide_subject') ?>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="message" class="form-label"><?= __('message') ?></label>
                        <textarea class="form-control" id="message" name="message" rows="5" required></textarea>
                        <div class="invalid-feedback">
                            <?= __('please_provide_message') ?>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> <?= __('send') ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3><?= __('message_history') ?></h3>
            </div>
            <div class="card-body">
                <?php if (empty($previous_messages)): ?>
                    <p class="text-center text-muted"><?= __('no_previous_messages') ?></p>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach ($previous_messages as $msg): ?>
                            <div class="list-group-item">
                                <div class="d-flex w-100 justify-content-between">
                                    <h5 class="mb-1"><?= htmlspecialchars($msg['subject']) ?></h5>
                                    <small class="text-muted">
                                        <?= date('M d, Y H:i', strtotime($msg['created_at'])) ?>
                                    </small>
                                </div>
                                <p class="mb-1"><?= nl2br(htmlspecialchars($msg['message'])) ?></p>
                                <?php if ($msg['is_read']): ?>
                                    <small class="text-success">
                                        <i class="fas fa-check-double"></i> <?= __('read_by_admin') ?>
                                    </small>
                                <?php else: ?>
                                    <small class="text-muted">
                                        <i class="fas fa-check"></i> <?= __('message_sent') ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Form validation
(function () {
    'use strict'
    var forms = document.querySelectorAll('.needs-validation')
    Array.prototype.slice.call(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault()
                event.stopPropagation()
            }
            form.classList.add('was-validated')
        }, false)
    })
})()
</script>

<?php require_once '../includes/footer.php'; ?> 