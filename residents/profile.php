<?php
require_once '../config/database.php';
require_once '../config/languages.php';
require_once '../includes/resident_header.php';

// Check if resident is logged in
if (!isset($_SESSION['resident_id'])) {
    header("Location: login.php");
    exit();
}

// Get resident details
$stmt = $conn->prepare("SELECT * FROM residents WHERE id = ?");
$stmt->execute([$_SESSION['resident_id']]);
$resident = $stmt->fetch(PDO::FETCH_ASSOC);

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $errors = [];

    // Validate inputs
    if (empty($name)) {
        $errors['name'] = __('name_required');
    }
    if (empty($email)) {
        $errors['email'] = __('email_required');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = __('invalid_email');
    }

    // Check if email is already taken by another resident
    if ($email !== $resident['email']) {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM residents WHERE email = ? AND id != ?");
        $stmt->execute([$email, $_SESSION['resident_id']]);
        if ($stmt->fetchColumn() > 0) {
            $errors['email'] = __('email_taken');
        }
    }

    // Handle password change if requested
    if (!empty($current_password)) {
        if (!password_verify($current_password, $resident['password'])) {
            $errors['current_password'] = __('incorrect_password');
        } elseif (empty($new_password)) {
            $errors['new_password'] = __('new_password_required');
        } elseif (strlen($new_password) < 6) {
            $errors['new_password'] = __('password_too_short');
        } elseif ($new_password !== $confirm_password) {
            $errors['confirm_password'] = __('passwords_dont_match');
        }
    }

    // Handle profile picture upload
    $profile_picture = $resident['profile_picture'];
    if (!empty($_FILES['profile_picture']['name'])) {
        $allowed_types = ['jpg', 'jpeg', 'png'];
        $file_ext = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
        
        if (!in_array($file_ext, $allowed_types)) {
            $errors['profile_picture'] = __('invalid_image_type');
        } elseif ($_FILES['profile_picture']['size'] > 2000000) { // 2MB limit
            $errors['profile_picture'] = __('image_too_large');
        } else {
            $upload_dir = '../uploads/profiles/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Delete old profile picture if exists
            if ($profile_picture && file_exists($upload_dir . $profile_picture)) {
                unlink($upload_dir . $profile_picture);
            }
            
            $profile_picture = uniqid() . '.' . $file_ext;
            if (!move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_dir . $profile_picture)) {
                $errors['profile_picture'] = __('upload_failed');
            }
        }
    }

    // Update profile if no errors
    if (empty($errors)) {
        try {
            $sql = "UPDATE residents SET name = ?, email = ?, phone = ?, address = ?, profile_picture = ?";
            $params = [$name, $email, $phone, $address, $profile_picture];

            if (!empty($new_password)) {
                $sql .= ", password = ?";
                $params[] = password_hash($new_password, PASSWORD_DEFAULT);
            }

            $sql .= " WHERE id = ?";
            $params[] = $_SESSION['resident_id'];

            $stmt = $conn->prepare($sql);
            $stmt->execute($params);

            // Update session variables
            $_SESSION['resident_name'] = $name;
            $_SESSION['resident_email'] = $email;
            $_SESSION['resident_profile_picture'] = $profile_picture;

            $success = __('profile_updated');
            
            // Refresh resident data
            $stmt = $conn->prepare("SELECT * FROM residents WHERE id = ?");
            $stmt->execute([$_SESSION['resident_id']]);
            $resident = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $error = __('update_failed');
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
                        <i class="fas fa-user-edit me-2"></i>
                        <?= __('edit_profile') ?>
                    </h4>
                </div>
                <div class="card-body">
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?= $success ?></div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>

                    <form action="" method="POST" enctype="multipart/form-data">
                        <!-- Profile Picture -->
                        <div class="text-center mb-4">
                            <div class="position-relative d-inline-block">
                                <?php if ($resident['profile_picture']): ?>
                                    <img src="../uploads/profiles/<?= htmlspecialchars($resident['profile_picture']) ?>"
                                         alt="Profile Picture"
                                         class="rounded-circle"
                                         style="width: 150px; height: 150px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="rounded-circle bg-light d-flex align-items-center justify-content-center"
                                         style="width: 150px; height: 150px;">
                                        <i class="fas fa-user fa-4x text-muted"></i>
                                    </div>
                                <?php endif; ?>
                                <label for="profile_picture" class="position-absolute bottom-0 end-0 bg-primary text-white rounded-circle p-2 cursor-pointer">
                                    <i class="fas fa-camera"></i>
                                    <input type="file" id="profile_picture" name="profile_picture" class="d-none" accept="image/*">
                                </label>
                            </div>
                            <?php if (isset($errors['profile_picture'])): ?>
                                <div class="text-danger mt-2"><?= $errors['profile_picture'] ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Name -->
                        <div class="mb-3">
                            <label for="name" class="form-label"><?= __('full_name') ?> *</label>
                            <input type="text" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                                   id="name" name="name" value="<?= htmlspecialchars($resident['name']) ?>" required>
                            <?php if (isset($errors['name'])): ?>
                                <div class="invalid-feedback"><?= $errors['name'] ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Email -->
                        <div class="mb-3">
                            <label for="email" class="form-label"><?= __('email_address') ?> *</label>
                            <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                                   id="email" name="email" value="<?= htmlspecialchars($resident['email']) ?>" required>
                            <?php if (isset($errors['email'])): ?>
                                <div class="invalid-feedback"><?= $errors['email'] ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Phone -->
                        <div class="mb-3">
                            <label for="phone" class="form-label"><?= __('phone_number') ?></label>
                            <input type="tel" class="form-control" id="phone" name="phone"
                                   value="<?= htmlspecialchars($resident['phone'] ?? '') ?>">
                        </div>

                        <!-- Address -->
                        <div class="mb-3">
                            <label for="address" class="form-label"><?= __('address') ?></label>
                            <textarea class="form-control" id="address" name="address" rows="3"
                            ><?= htmlspecialchars($resident['address'] ?? '') ?></textarea>
                        </div>

                        <hr class="my-4">

                        <!-- Change Password Section -->
                        <h5 class="mb-3"><?= __('change_password') ?></h5>

                        <div class="mb-3">
                            <label for="current_password" class="form-label"><?= __('current_password') ?></label>
                            <input type="password" class="form-control <?= isset($errors['current_password']) ? 'is-invalid' : '' ?>"
                                   id="current_password" name="current_password">
                            <?php if (isset($errors['current_password'])): ?>
                                <div class="invalid-feedback"><?= $errors['current_password'] ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="new_password" class="form-label"><?= __('new_password') ?></label>
                            <input type="password" class="form-control <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>"
                                   id="new_password" name="new_password">
                            <?php if (isset($errors['new_password'])): ?>
                                <div class="invalid-feedback"><?= $errors['new_password'] ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="confirm_password" class="form-label"><?= __('confirm_new_password') ?></label>
                            <input type="password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                                   id="confirm_password" name="confirm_password">
                            <?php if (isset($errors['confirm_password'])): ?>
                                <div class="invalid-feedback"><?= $errors['confirm_password'] ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Submit Button -->
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>
                                <?= __('save_changes') ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Preview profile picture before upload
document.getElementById('profile_picture').addEventListener('change', function(e) {
    if (e.target.files && e.target.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = document.querySelector('.rounded-circle');
            if (img.tagName === 'IMG') {
                img.src = e.target.result;
            } else {
                const newImg = document.createElement('img');
                newImg.src = e.target.result;
                newImg.classList.add('rounded-circle');
                newImg.style.width = '150px';
                newImg.style.height = '150px';
                newImg.style.objectFit = 'cover';
                img.parentNode.replaceChild(newImg, img);
            }
        }
        reader.readAsDataURL(e.target.files[0]);
    }
});
</script>

<?php require_once '../includes/resident_footer.php'; ?> 