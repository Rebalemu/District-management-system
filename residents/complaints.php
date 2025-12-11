<?php
require_once '../config/database.php';
require_once '../config/languages.php';
require_once '../includes/resident_header.php';

// Define complaint categories
$categories = [
    'service_quality' => __('service_quality'),
    'staff_behavior' => __('staff_behavior'),
    'process_delay' => __('process_delay'),
    'technical_issue' => __('technical_issue'),
    'other' => __('other')
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category = $_POST['category'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $description = $_POST['description'] ?? '';
    $errors = [];

    // Validate inputs
    if (empty($category) || !array_key_exists($category, $categories)) {
        $errors['category'] = __('please_select_category');
    }
    if (empty($subject)) {
        $errors['subject'] = __('please_enter_subject');
    }
    if (empty($description)) {
        $errors['description'] = __('please_enter_description');
    }

    // Process file upload if present
    $attachment_path = null;
    if (!empty($_FILES['attachment']['name'])) {
        $allowed_types = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
        $file_ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
        
        if (!in_array($file_ext, $allowed_types)) {
            $errors['attachment'] = __('invalid_file_type');
        } else if ($_FILES['attachment']['size'] > 5000000) { // 5MB limit
            $errors['attachment'] = __('file_too_large');
        } else {
            $upload_dir = '../uploads/complaints/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = uniqid() . '.' . $file_ext;
            if (move_uploaded_file($_FILES['attachment']['tmp_name'], $upload_dir . $file_name)) {
                $attachment_path = $file_name;
            } else {
                $errors['attachment'] = __('file_upload_failed');
            }
        }
    }

    // If no errors, save complaint
    if (empty($errors)) {
        try {
            // Generate tracking number
            $tracking_number = 'COMP' . date('Ymd') . rand(1000, 9999);
            
            // Start transaction
            $conn->beginTransaction();
            
            // Insert complaint
            $stmt = $conn->prepare("
                INSERT INTO complaints (
                    resident_id, tracking_number, category, subject, 
                    description, attachment, status, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, 'pending', CURRENT_TIMESTAMP)
            ");
            $stmt->execute([
                $_SESSION['resident_id'],
                $tracking_number,
                $category,
                $subject,
                $description,
                $attachment_path
            ]);
            
            // Add to complaint timeline
            $complaint_id = $conn->lastInsertId();
            $stmt = $conn->prepare("
                INSERT INTO complaint_timeline (
                    complaint_id, status, notes, created_at
                ) VALUES (?, 'submitted', ?, CURRENT_TIMESTAMP)
            ");
            $stmt->execute([$complaint_id, __('complaint_submitted')]);
            
            // Add notification for admin
            $stmt = $conn->prepare("
                INSERT INTO notifications (
                    user_id, title, message, created_at
                ) VALUES (?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $stmt->execute([
                1, // Admin ID
                __('new_complaint_received'),
                sprintf(__('new_complaint_message'), $tracking_number)
            ]);
            
            $conn->commit();
            $success = sprintf(__('complaint_submitted_success'), $tracking_number);
            
            // Clear form data
            $_POST = [];
        } catch (PDOException $e) {
            $conn->rollBack();
            $error = __('database_error');
        }
    }
}
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title mb-0">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?= __('file_complaint') ?>
                    </h4>
                </div>
                <div class="card-body">
                    <?php if (isset($success)): ?>
                        <div class="alert alert-success">
                            <?= $success ?>
                            <hr>
                            <p class="mb-0">
                                <a href="track_complaint.php?tracking=<?= $tracking_number ?>" class="alert-link">
                                    <?= __('track_complaint') ?>
                                </a>
                            </p>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>

                    <form action="" method="POST" enctype="multipart/form-data">
                        <!-- Category -->
                        <div class="mb-3">
                            <label for="category" class="form-label"><?= __('complaint_category') ?> *</label>
                            <select name="category" id="category" class="form-select <?= isset($errors['category']) ? 'is-invalid' : '' ?>">
                                <option value=""><?= __('select_category') ?></option>
                                <?php foreach ($categories as $value => $label): ?>
                                    <option value="<?= $value ?>" <?= ($value === ($_POST['category'] ?? '')) ? 'selected' : '' ?>>
                                        <?= $label ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['category'])): ?>
                                <div class="invalid-feedback"><?= $errors['category'] ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Subject -->
                        <div class="mb-3">
                            <label for="subject" class="form-label"><?= __('complaint_subject') ?> *</label>
                            <input type="text" name="subject" id="subject" 
                                   class="form-control <?= isset($errors['subject']) ? 'is-invalid' : '' ?>"
                                   value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>">
                            <?php if (isset($errors['subject'])): ?>
                                <div class="invalid-feedback"><?= $errors['subject'] ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Description -->
                        <div class="mb-3">
                            <label for="description" class="form-label"><?= __('complaint_description') ?> *</label>
                            <textarea name="description" id="description" rows="5" 
                                      class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                            ><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                            <?php if (isset($errors['description'])): ?>
                                <div class="invalid-feedback"><?= $errors['description'] ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- File Attachment -->
                        <div class="mb-3">
                            <label for="attachment" class="form-label"><?= __('supporting_documents') ?></label>
                            <input type="file" name="attachment" id="attachment" 
                                   class="form-control <?= isset($errors['attachment']) ? 'is-invalid' : '' ?>">
                            <div class="form-text"><?= __('allowed_file_types') ?> (JPG, PNG, PDF, DOC) - <?= __('max_file_size') ?> 5MB</div>
                            <?php if (isset($errors['attachment'])): ?>
                                <div class="invalid-feedback"><?= $errors['attachment'] ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Submit Button -->
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-2"></i>
                                <?= __('submit_complaint') ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/resident_footer.php'; ?> 