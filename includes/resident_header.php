<?php
if (!isset($_SESSION['resident_id'])) {
    header("Location: ../login.php");
    exit();
}

// Get current page URL without language parameter
$current_url = strtok($_SERVER["REQUEST_URI"], '?');
?>
<!DOCTYPE html>
<html lang="<?= $_SESSION['lang'] ?? 'en' ?>" class="h-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('resident_dashboard') ?> - <?= __('system_name') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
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
            padding-bottom: 80px;
        }
        .footer {
            flex-shrink: 0;
            background-color: #f8f9fa;
            border-top: 1px solid #dee2e6;
        }
        .notification-badge {
            position: absolute;
            top: 0;
            right: 0;
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            line-height: 1;
            border-radius: 0.25rem;
        }
    </style>
</head>
<body class="d-flex flex-column h-100">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php"><?= __('resident_dashboard') ?></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="requests.php">
                            <?= __('my_requests') ?>
                            <?php if (isset($_SESSION['pending_requests']) && $_SESSION['pending_requests'] > 0): ?>
                                <span class="badge bg-warning"><?= $_SESSION['pending_requests'] ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="appointments.php">
                            <?= __('appointments') ?>
                            <?php if (isset($_SESSION['pending_appointments']) && $_SESSION['pending_appointments'] > 0): ?>
                                <span class="badge bg-warning"><?= $_SESSION['pending_appointments'] ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="complaints.php"><?= __('complaints') ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="notifications.php">
                            <?= __('notifications') ?>
                            <?php if (isset($_SESSION['unread_notifications']) && $_SESSION['unread_notifications'] > 0): ?>
                                <span class="badge bg-danger"><?= $_SESSION['unread_notifications'] ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown">
                            <?php if (!empty($_SESSION['resident_profile_picture'])): ?>
                                <img src="../uploads/profiles/<?= htmlspecialchars($_SESSION['resident_profile_picture']) ?>" 
                                     alt="Profile" 
                                     class="rounded-circle"
                                     style="width: 24px; height: 24px; object-fit: cover;">
                            <?php else: ?>
                                <i class="fas fa-user-circle"></i>
                            <?php endif; ?>
                            <?= htmlspecialchars($_SESSION['resident_name']) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php">
                                <i class="fas fa-user-edit me-2"></i><?= __('profile') ?>
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../residents/logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i><?= __('logout') ?>
                            </a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="languageDropdown" role="button" data-bs-toggle="dropdown">
                            <?= __('language') ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item <?= ($_SESSION['lang'] ?? 'en') === 'en' ? 'active' : '' ?>" 
                                   href="<?= $current_url ?>?lang=en"><?= __('english') ?></a></li>
                            <li><a class="dropdown-item <?= ($_SESSION['lang'] ?? '') === 'om' ? 'active' : '' ?>" 
                                   href="<?= $current_url ?>?lang=om"><?= __('afaan_oromo') ?></a></li>
                            <li><a class="dropdown-item <?= ($_SESSION['lang'] ?? '') === 'am' ? 'active' : '' ?>" 
                                   href="<?= $current_url ?>?lang=am"><?= __('amharic') ?></a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <div class="content-wrapper">
        <div class="container mt-4"> 