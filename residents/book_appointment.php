<?php
require_once '../config/database.php';
require_once '../config/languages.php';
require_once '../includes/resident_header.php';

// Get list of departments and staff
$stmt = $conn->prepare("
    SELECT DISTINCT department 
    FROM staff 
    ORDER BY department
");
$stmt->execute();
$departments = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $department = $_POST['department'] ?? '';
    $staff_id = $_POST['staff_id'] ?? '';
    $date = $_POST['date'] ?? '';
    $time = $_POST['time'] ?? '';
    $reason = $_POST['reason'] ?? '';
    $errors = [];

    // Validate inputs
    if (empty($department)) {
        $errors['department'] = __('please_select_department');
    }
    if (empty($staff_id)) {
        $errors['staff_id'] = __('please_select_staff');
    }
    if (empty($date)) {
        $errors['date'] = __('please_select_date');
    } else {
        $selected_date = new DateTime($date);
        $today = new DateTime();
        if ($selected_date < $today) {
            $errors['date'] = __('date_must_be_future');
        }
    }
    if (empty($time)) {
        $errors['time'] = __('please_select_time');
    }
    if (empty($reason)) {
        $errors['reason'] = __('please_enter_reason');
    }

    // If no errors, save appointment
    if (empty($errors)) {
        try {
            // Combine date and time
            $requested_date = date('Y-m-d H:i:s', strtotime("$date $time"));
            
            // Check if slot is available
            $stmt = $conn->prepare("
                SELECT COUNT(*) as count 
                FROM appointments 
                WHERE staff_id = ? 
                AND DATE(requested_date) = ? 
                AND TIME(requested_date) = ?
                AND status != 'rejected'
            ");
            $stmt->execute([$staff_id, $date, $time]);
            if ($stmt->fetch(PDO::FETCH_ASSOC)['count'] > 0) {
                $errors['time'] = __('time_slot_taken');
            } else {
                // Insert appointment
                $stmt = $conn->prepare("
                    INSERT INTO appointments (
                        resident_id, staff_id, requested_date, reason, 
                        status, created_at
                    ) VALUES (?, ?, ?, ?, 'pending', CURRENT_TIMESTAMP)
                ");
                $stmt->execute([
                    $_SESSION['resident_id'],
                    $staff_id,
                    $requested_date,
                    $reason
                ]);

                // Add notification for staff
                $stmt = $conn->prepare("
                    INSERT INTO notifications (
                        user_id, title, message, created_at
                    ) VALUES (?, ?, ?, CURRENT_TIMESTAMP)
                ");
                $stmt->execute([
                    $staff_id,
                    __('new_appointment_request'),
                    sprintf(__('new_appointment_message'), $_SESSION['resident_name'], date('M d, Y H:i', strtotime($requested_date)))
                ]);

                $success = __('appointment_request_submitted');
                
                // Clear form data
                $_POST = [];
            }
        } catch (PDOException $e) {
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
                        <i class="fas fa-calendar-plus me-2"></i>
                        <?= __('book_appointment') ?>
                    </h4>
                </div>
                <div class="card-body">
                    <?php if (isset($success)): ?>
                        <div class="alert alert-success"><?= $success ?></div>
                    <?php endif; ?>

                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>

                    <form action="" method="POST" id="appointmentForm">
                        <!-- Department -->
                        <div class="mb-3">
                            <label for="department" class="form-label"><?= __('select_department') ?> *</label>
                            <select name="department" id="department" class="form-select <?= isset($errors['department']) ? 'is-invalid' : '' ?>">
                                <option value=""><?= __('select_department') ?></option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?= $dept ?>" <?= ($dept === ($_POST['department'] ?? '')) ? 'selected' : '' ?>>
                                        <?= $dept ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['department'])): ?>
                                <div class="invalid-feedback"><?= $errors['department'] ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Staff -->
                        <div class="mb-3">
                            <label for="staff_id" class="form-label"><?= __('select_staff') ?> *</label>
                            <select name="staff_id" id="staff_id" class="form-select <?= isset($errors['staff_id']) ? 'is-invalid' : '' ?>" disabled>
                                <option value=""><?= __('select_staff') ?></option>
                            </select>
                            <?php if (isset($errors['staff_id'])): ?>
                                <div class="invalid-feedback"><?= $errors['staff_id'] ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Date -->
                        <div class="mb-3">
                            <label for="date" class="form-label"><?= __('select_date') ?> *</label>
                            <input type="date" name="date" id="date" 
                                   class="form-control <?= isset($errors['date']) ? 'is-invalid' : '' ?>"
                                   min="<?= date('Y-m-d') ?>"
                                   value="<?= $_POST['date'] ?? '' ?>">
                            <?php if (isset($errors['date'])): ?>
                                <div class="invalid-feedback"><?= $errors['date'] ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Time -->
                        <div class="mb-3">
                            <label for="time" class="form-label"><?= __('select_time') ?> *</label>
                            <select name="time" id="time" class="form-select <?= isset($errors['time']) ? 'is-invalid' : '' ?>" disabled>
                                <option value=""><?= __('select_time') ?></option>
                            </select>
                            <?php if (isset($errors['time'])): ?>
                                <div class="invalid-feedback"><?= $errors['time'] ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Reason -->
                        <div class="mb-3">
                            <label for="reason" class="form-label"><?= __('appointment_reason') ?> *</label>
                            <textarea name="reason" id="reason" rows="3" 
                                      class="form-control <?= isset($errors['reason']) ? 'is-invalid' : '' ?>"
                            ><?= htmlspecialchars($_POST['reason'] ?? '') ?></textarea>
                            <?php if (isset($errors['reason'])): ?>
                                <div class="invalid-feedback"><?= $errors['reason'] ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Submit Button -->
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-calendar-check me-2"></i>
                                <?= __('request_appointment') ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const departmentSelect = document.getElementById('department');
    const staffSelect = document.getElementById('staff_id');
    const dateInput = document.getElementById('date');
    const timeSelect = document.getElementById('time');

    // When department is selected
    departmentSelect.addEventListener('change', function() {
        const department = this.value;
        staffSelect.disabled = !department;
        staffSelect.innerHTML = '<option value=""><?= __('select_staff') ?></option>';
        timeSelect.disabled = true;
        timeSelect.innerHTML = '<option value=""><?= __('select_time') ?></option>';

        if (department) {
            fetch(`ajax/get_staff.php?department=${encodeURIComponent(department)}`)
                .then(response => response.json())
                .then(staff => {
                    staff.forEach(s => {
                        const option = document.createElement('option');
                        option.value = s.id;
                        option.textContent = s.name;
                        staffSelect.appendChild(option);
                    });
                });
        }
    });

    // When date is selected
    dateInput.addEventListener('change', function() {
        const date = this.value;
        const staffId = staffSelect.value;
        timeSelect.disabled = !date || !staffId;
        timeSelect.innerHTML = '<option value=""><?= __('select_time') ?></option>';

        if (date && staffId) {
            fetch(`ajax/get_available_times.php?date=${date}&staff_id=${staffId}`)
                .then(response => response.json())
                .then(times => {
                    times.forEach(time => {
                        const option = document.createElement('option');
                        option.value = time;
                        option.textContent = time;
                        timeSelect.appendChild(option);
                    });
                });
        }
    });

    // When staff is selected
    staffSelect.addEventListener('change', function() {
        const date = dateInput.value;
        const staffId = this.value;
        timeSelect.disabled = !date || !staffId;
        timeSelect.innerHTML = '<option value=""><?= __('select_time') ?></option>';

        if (date && staffId) {
            fetch(`ajax/get_available_times.php?date=${date}&staff_id=${staffId}`)
                .then(response => response.json())
                .then(times => {
                    times.forEach(time => {
                        const option = document.createElement('option');
                        option.value = time;
                        option.textContent = time;
                        timeSelect.appendChild(option);
                    });
                });
        }
    });
});
</script>

<?php require_once '../includes/resident_footer.php'; ?> 