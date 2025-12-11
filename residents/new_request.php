<?php
require_once '../config/database.php';
require_once '../config/languages.php';
require_once '../includes/resident_header.php';

// Define service types by department
$services = [
    'Birth Certification' => [
        'birth_certificate' => [
            'name' => __('birth_certificate'),
            'documents' => ['birth_notification', 'parents_id', 'marriage_certificate'],
            'fee' => 100
        ],
        'birth_certificate_copy' => [
            'name' => __('birth_certificate_copy'),
            'documents' => ['request_letter', 'original_loss_police', 'id_card'],
            'fee' => 50
        ]
    ],
    'ID Service' => [
        'new_id' => [
            'name' => __('new_id'),
            'documents' => ['birth_certificate', 'photo', 'residence_letter'],
            'fee' => 150
        ],
        'id_renewal' => [
            'name' => __('id_renewal'),
            'documents' => ['old_id', 'photo'],
            'fee' => 100
        ],
        'id_replacement' => [
            'name' => __('id_replacement'),
            'documents' => ['police_report', 'photo', 'payment_receipt'],
            'fee' => 200
        ]
    ],
    'Residence Registration' => [
        'new_residence' => [
            'name' => __('new_residence'),
            'documents' => ['house_ownership', 'id_card', 'photos'],
            'fee' => 100
        ],
        'residence_transfer' => [
            'name' => __('residence_transfer'),
            'documents' => ['old_residence_card', 'new_house_document', 'id_card'],
            'fee' => 75
        ]
    ],
    'Land Management' => [
        'title_deed' => [
            'name' => __('title_deed'),
            'documents' => ['land_measurement', 'payment_receipt', 'id_card'],
            'fee' => 500
        ],
        'title_transfer' => [
            'name' => __('title_transfer'),
            'documents' => ['current_title', 'transfer_agreement', 'payment_receipt'],
            'fee' => 300
        ]
    ]
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $department = $_POST['department'] ?? '';
    $service_type = $_POST['service_type'] ?? '';
    $description = $_POST['description'] ?? '';
    $errors = [];

    // Validate inputs
    if (empty($department) || !array_key_exists($department, $services)) {
        $errors['department'] = __('please_select_department');
    }
    if (empty($service_type) || !array_key_exists($service_type, $services[$department] ?? [])) {
        $errors['service_type'] = __('please_select_service');
    }
    if (empty($description)) {
        $errors['description'] = __('please_enter_description');
    }

    // Validate required documents
    if (!empty($department) && !empty($service_type)) {
        $required_docs = $services[$department][$service_type]['documents'];
        foreach ($required_docs as $doc) {
            if (empty($_FILES["document_$doc"]['name'])) {
                $errors["document_$doc"] = sprintf(__('document_required'), __($doc));
            }
        }
    }

    // If no errors, save request
    if (empty($errors)) {
        try {
            // Start transaction
            $conn->beginTransaction();
            
            // Insert request
            $stmt = $conn->prepare("
                INSERT INTO requests (
                    resident_id, request_type, department, 
                    description, status, created_at
                ) VALUES (?, ?, ?, ?, 'pending', CURRENT_TIMESTAMP)
            ");
            $stmt->execute([
                $_SESSION['resident_id'],
                $service_type,
                $department,
                $description
            ]);
            
            $request_id = $conn->lastInsertId();
            
            // Handle document uploads
            $upload_dir = "../uploads/requests/$request_id/";
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            foreach ($required_docs as $doc) {
                $file = $_FILES["document_$doc"];
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = $doc . '_' . uniqid() . '.' . $ext;
                
                if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                    $stmt = $conn->prepare("
                        INSERT INTO request_documents (
                            request_id, document_type, file_path
                        ) VALUES (?, ?, ?)
                    ");
                    $stmt->execute([$request_id, $doc, $filename]);
                }
            }
            
            // Add to request logs
            $stmt = $conn->prepare("
                INSERT INTO request_logs (
                    request_id, staff_id, status, notes
                ) VALUES (?, NULL, 'submitted', ?)
            ");
            $stmt->execute([$request_id, __('request_submitted')]);
            
            // Add notification for department staff
            $stmt = $conn->prepare("
                INSERT INTO notifications (
                    user_id, title, message
                ) SELECT id, ?, ?
                FROM staff 
                WHERE department = ?
            ");
            $stmt->execute([
                __('new_request_received'),
                sprintf(__('new_request_message'), $services[$department][$service_type]['name']),
                $department
            ]);
            
            $conn->commit();
            $success = __('request_submitted_success');
            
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
                        <i class="fas fa-file-alt me-2"></i>
                        <?= __('new_service_request') ?>
                    </h4>
                </div>
                <div class="card-body">
                    <?php if (isset($success)): ?>
                        <div class="alert alert-success"><?= $success ?></div>
                    <?php endif; ?>

                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>

                    <form action="" method="POST" enctype="multipart/form-data" id="requestForm">
                        <!-- Step Progress -->
                        <div class="mb-4">
                            <div class="progress">
                                <div class="progress-bar" role="progressbar" style="width: 25%;" id="progressBar">25%</div>
                            </div>
                        </div>

                        <!-- Step 1: Department Selection -->
                        <div class="step" id="step1">
                            <h5 class="mb-3"><?= __('step_1_department') ?></h5>
                            <div class="mb-3">
                                <label class="form-label"><?= __('select_department') ?> *</label>
                                <?php foreach ($services as $dept => $service_types): ?>
                                    <div class="form-check">
                                        <input type="radio" name="department" id="dept_<?= $dept ?>" 
                                               value="<?= $dept ?>" class="form-check-input"
                                               <?= ($dept === ($_POST['department'] ?? '')) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="dept_<?= $dept ?>"><?= $dept ?></label>
                                    </div>
                                <?php endforeach; ?>
                                <?php if (isset($errors['department'])): ?>
                                    <div class="text-danger mt-2"><?= $errors['department'] ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="d-grid">
                                <button type="button" class="btn btn-primary next-step">
                                    <?= __('next') ?> <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Step 2: Service Selection -->
                        <div class="step d-none" id="step2">
                            <h5 class="mb-3"><?= __('step_2_service') ?></h5>
                            <div class="mb-3" id="serviceOptions">
                                <!-- Service options will be loaded dynamically -->
                            </div>
                            <div class="d-flex justify-content-between">
                                <button type="button" class="btn btn-secondary prev-step">
                                    <i class="fas fa-arrow-left me-2"></i> <?= __('previous') ?>
                                </button>
                                <button type="button" class="btn btn-primary next-step">
                                    <?= __('next') ?> <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Step 3: Document Upload -->
                        <div class="step d-none" id="step3">
                            <h5 class="mb-3"><?= __('step_3_documents') ?></h5>
                            <div id="documentUpload">
                                <!-- Document upload fields will be loaded dynamically -->
                            </div>
                            <div class="d-flex justify-content-between">
                                <button type="button" class="btn btn-secondary prev-step">
                                    <i class="fas fa-arrow-left me-2"></i> <?= __('previous') ?>
                                </button>
                                <button type="button" class="btn btn-primary next-step">
                                    <?= __('next') ?> <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Step 4: Additional Information -->
                        <div class="step d-none" id="step4">
                            <h5 class="mb-3"><?= __('step_4_details') ?></h5>
                            <div class="mb-3">
                                <label for="description" class="form-label"><?= __('request_details') ?> *</label>
                                <textarea name="description" id="description" rows="4" 
                                          class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                                ><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                                <?php if (isset($errors['description'])): ?>
                                    <div class="invalid-feedback"><?= $errors['description'] ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="mb-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6 class="card-title"><?= __('service_fee') ?></h6>
                                        <p class="card-text" id="serviceFee"></p>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between">
                                <button type="button" class="btn btn-secondary prev-step">
                                    <i class="fas fa-arrow-left me-2"></i> <?= __('previous') ?>
                                </button>
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-paper-plane me-2"></i> <?= __('submit_request') ?>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const services = <?= json_encode($services) ?>;
    let currentStep = 1;
    const totalSteps = 4;
    
    // Get DOM elements
    const form = document.getElementById('requestForm');
    const progressBar = document.getElementById('progressBar');
    const steps = document.querySelectorAll('.step');
    const nextButtons = document.querySelectorAll('.next-step');
    const prevButtons = document.querySelectorAll('.prev-step');
    
    // Update progress bar
    function updateProgress() {
        const progress = (currentStep / totalSteps) * 100;
        progressBar.style.width = progress + '%';
        progressBar.textContent = Math.round(progress) + '%';
    }
    
    // Show step
    function showStep(step) {
        steps.forEach((s, index) => {
            if (index + 1 === step) {
                s.classList.remove('d-none');
            } else {
                s.classList.add('d-none');
            }
        });
        currentStep = step;
        updateProgress();
    }
    
    // Handle next button clicks
    nextButtons.forEach(button => {
        button.addEventListener('click', () => {
            let isValid = true;
            
            // Validate current step
            if (currentStep === 1) {
                const department = form.querySelector('input[name="department"]:checked');
                if (!department) {
                    isValid = false;
                    alert('<?= __("please_select_department") ?>');
                } else {
                    // Load service options for selected department
                    const serviceOptions = document.getElementById('serviceOptions');
                    serviceOptions.innerHTML = `
                        <label class="form-label"><?= __('select_service') ?> *</label>
                    `;
                    Object.entries(services[department.value]).forEach(([value, service]) => {
                        serviceOptions.innerHTML += `
                            <div class="form-check">
                                <input type="radio" name="service_type" id="service_${value}" 
                                       value="${value}" class="form-check-input">
                                <label class="form-check-label" for="service_${value}">
                                    ${service.name}
                                </label>
                            </div>
                        `;
                    });
                }
            } else if (currentStep === 2) {
                const service = form.querySelector('input[name="service_type"]:checked');
                if (!service) {
                    isValid = false;
                    alert('<?= __("please_select_service") ?>');
                } else {
                    // Load document upload fields
                    const department = form.querySelector('input[name="department"]:checked').value;
                    const serviceType = service.value;
                    const documents = services[department][serviceType].documents;
                    const documentUpload = document.getElementById('documentUpload');
                    documentUpload.innerHTML = '';
                    
                    documents.forEach(doc => {
                        documentUpload.innerHTML += `
                            <div class="mb-3">
                                <label for="document_${doc}" class="form-label">
                                    <?= __('upload') ?> ${doc.replace(/_/g, ' ')} *
                                </label>
                                <input type="file" name="document_${doc}" id="document_${doc}" 
                                       class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                            </div>
                        `;
                    });
                    
                    // Update service fee
                    const serviceFee = document.getElementById('serviceFee');
                    serviceFee.innerHTML = `<?= __('fee_amount') ?>: ${services[department][serviceType].fee} <?= __('currency') ?>`;
                }
            } else if (currentStep === 3) {
                const department = form.querySelector('input[name="department"]:checked').value;
                const serviceType = form.querySelector('input[name="service_type"]:checked').value;
                const documents = services[department][serviceType].documents;
                
                documents.forEach(doc => {
                    const file = form.querySelector(`#document_${doc}`).files[0];
                    if (!file) {
                        isValid = false;
                        alert(`<?= __('please_upload') ?> ${doc.replace(/_/g, ' ')}`);
                        return;
                    }
                });
            }
            
            if (isValid && currentStep < totalSteps) {
                showStep(currentStep + 1);
            }
        });
    });
    
    // Handle previous button clicks
    prevButtons.forEach(button => {
        button.addEventListener('click', () => {
            if (currentStep > 1) {
                showStep(currentStep - 1);
            }
        });
    });
});
</script>

<?php require_once '../includes/resident_footer.php'; ?> 