<?php
require_once 'config/database.php';
require_once 'config/languages.php';


// If already logged in as resident, redirect to resident dashboard
if (isset($_SESSION['resident_id'])) {
    header("Location: residents/dashboard.php");
    exit();
}
// If already logged in as staff, redirect to staff dashboard
if (isset($_SESSION['staff_id'])) {
    header("Location: staff/dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="<?= $_SESSION['lang'] ?? 'en' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('system_name') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .login-option {
            transition: transform 0.2s;
        }
        .login-option:hover {
            transform: translateY(-5px);
        }
    </style>
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center mt-5">
            <div class="col-md-8 text-center">
                <h1 class="display-4 mb-4"><?= __('system_name') ?></h1>
                
                <!-- Language Selector -->
                <div class="mb-4">
                    <div class="btn-group">
                        <a href="?lang=en" class="btn btn-outline-primary <?= ($_SESSION['lang'] ?? 'en') === 'en' ? 'active' : '' ?>">
                            <?= __('english') ?>
                        </a>
                        <a href="?lang=om" class="btn btn-outline-primary <?= ($_SESSION['lang'] ?? '') === 'om' ? 'active' : '' ?>">
                            <?= __('afaan_oromo') ?>
                        </a>
                        <a href="?lang=am" class="btn btn-outline-primary <?= ($_SESSION['lang'] ?? '') === 'am' ? 'active' : '' ?>">
                            <?= __('amharic') ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row justify-content-center mt-4">
            <!-- Resident Login Option -->
            <div class="col-md-5">
                <div class="card login-option h-100">
                    <div class="card-body text-center p-5">
                        <i class="fas fa-users fa-4x text-primary mb-4"></i>
                        <h3 class="card-title"><?= __('resident_login') ?></h3>
                        <p class="card-text text-muted mb-4"><?= __('resident_login_desc') ?></p>
                        <a href="residents/login.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-sign-in-alt me-2"></i><?= __('login_as_resident') ?>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Staff Login Option -->
            <div class="col-md-5">
                <div class="card login-option h-100">
                    <div class="card-body text-center p-5">
                        <i class="fas fa-user-tie fa-4x text-success mb-4"></i>
                        <h3 class="card-title"><?= __('staff_login') ?></h3>
                        <p class="card-text text-muted mb-4"><?= __('staff_login_desc') ?></p>
                        <a href="staff/login.php" class="btn btn-success btn-lg">
                            <i class="fas fa-sign-in-alt me-2"></i><?= __('login_as_staff') ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 