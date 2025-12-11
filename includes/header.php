<?php
if (!isset($_SESSION['staff_id'])) {
    header("Location: login.php");
    exit();
}

// Get current page URL without language parameter
$current_url = strtok($_SERVER["REQUEST_URI"], '?');
?>
<!DOCTYPE html>
<html lang="<?= $_SESSION['lang'] ?>" class="h-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('staff_dashboard') ?> - <?= __('system_name') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        html, body {
            height: 100%;
        }
        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        .content-wrapper {
            flex: 1 0 auto;
            padding-bottom: 80px; /* Height of footer plus extra padding */
        }
        .footer {
            flex-shrink: 0;
            background-color: #f8f9fa;
            border-top: 1px solid #dee2e6;
        }
        /* Custom scrollbar for webkit browsers */
        ::-webkit-scrollbar {
            width: 10px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        ::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 5px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #555;
        }
    </style>
</head>
<body class="d-flex flex-column h-100">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php"><?= __('staff_dashboard') ?></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="appointments.php"><?= __('appointments') ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="messages.php"><?= __('messages') ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="requests.php"><?= __('requests') ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="admin-communication.php"><?= __('admin_communication') ?></a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown">
                            <?php if (!empty($_SESSION['staff_profile_picture'])): ?>
                                <img src="../uploads/profiles/<?= htmlspecialchars($_SESSION['staff_profile_picture']) ?>" 
                                     alt="Profile" 
                                     class="rounded-circle"
                                     style="width: 24px; height: 24px; object-fit: cover;">
                            <?php else: ?>
                                <i class="fas fa-user-circle"></i>
                            <?php endif; ?>
                            <?= htmlspecialchars($_SESSION['staff_name']) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php">
                                <i class="fas fa-user-edit me-2"></i><?= __('profile') ?>
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i><?= __('logout') ?>
                            </a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="languageDropdown" role="button" data-bs-toggle="dropdown">
                            <?= __('language') ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item <?= $_SESSION['lang'] === 'en' ? 'active' : '' ?>" 
                                   href="<?= $current_url ?>?lang=en"><?= __('english') ?></a></li>
                            <li><a class="dropdown-item <?= $_SESSION['lang'] === 'om' ? 'active' : '' ?>" 
                                   href="<?= $current_url ?>?lang=om"><?= __('afaan_oromo') ?></a></li>
                            <li><a class="dropdown-item <?= $_SESSION['lang'] === 'am' ? 'active' : '' ?>" 
                                   href="<?= $current_url ?>?lang=am"><?= __('amharic') ?></a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php"><?= __('logout') ?></a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <div class="content-wrapper">
        <div class="container mt-4"> 