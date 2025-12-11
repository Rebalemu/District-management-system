<?php
require_once '../config/database.php';
require_once '../config/languages.php';

// Check if resident is logged in
if (!isset($_SESSION['resident_id'])) {
    header("Location: login.php");
    exit();
}

// Mark all notifications as read
if (isset($_GET['mark_all_read'])) {
    $stmt = $conn->prepare("
        UPDATE notifications 
        SET is_read = 1 
        WHERE user_id = ?
    ");
    $stmt->execute([$_SESSION['resident_id']]);
    header("Location: notifications.php");
    exit();
}

// Mark single notification as read
if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    $stmt = $conn->prepare("
        UPDATE notifications 
        SET is_read = 1 
        WHERE id = ? AND user_id = ?
    ");
    $stmt->execute([$_GET['mark_read'], $_SESSION['resident_id']]);
    header("Location: notifications.php");
    exit();
}

// Get notifications statistics
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_notifications,
        SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread_notifications
    FROM notifications 
    WHERE user_id = ?
");
$stmt->execute([$_SESSION['resident_id']]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get all notifications with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

$stmt = $conn->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute([$_SESSION['resident_id'], $per_page, $offset]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total pages
$stmt = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM notifications 
    WHERE user_id = ?
");
$stmt->execute([$_SESSION['resident_id']]);
$total_notifications = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
$total_pages = ceil($total_notifications / $per_page);

// Include header after all potential redirects
require_once '../includes/resident_header.php';
?>

<div class="container py-4">
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card bg-light">
                <div class="card-body text-center">
                    <h3 class="card-title"><?= $stats['total_notifications'] ?></h3>
                    <p class="card-text text-muted"><?= __('total_notifications') ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h3 class="card-title"><?= $stats['unread_notifications'] ?></h3>
                    <p class="card-text"><?= __('unread_notifications') ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Notifications List -->
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h4 class="card-title mb-0">
                    <i class="fas fa-bell me-2"></i>
                    <?= __('notifications') ?>
                </h4>
                <?php if ($stats['unread_notifications'] > 0): ?>
                    <a href="?mark_all_read=1" class="btn btn-primary btn-sm">
                        <i class="fas fa-check-double me-2"></i>
                        <?= __('mark_all_read') ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <?php if ($notifications): ?>
                <div class="list-group">
                    <?php foreach ($notifications as $notification): ?>
                        <div class="list-group-item list-group-item-action <?= !$notification['is_read'] ? 'bg-light' : '' ?>">
                            <div class="d-flex w-100 justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">
                                        <?php if (!$notification['is_read']): ?>
                                            <span class="badge bg-primary me-2"><?= __('new') ?></span>
                                        <?php endif; ?>
                                        <?= htmlspecialchars($notification['title']) ?>
                                    </h6>
                                    <p class="mb-1"><?= htmlspecialchars($notification['message']) ?></p>
                                    <small class="text-muted">
                                        <?= timeAgo($notification['created_at']) ?>
                                    </small>
                                </div>
                                <?php if (!$notification['is_read']): ?>
                                    <a href="?mark_read=<?= $notification['id'] ?>" 
                                       class="btn btn-sm btn-outline-primary"
                                       title="<?= __('mark_as_read') ?>">
                                        <i class="fas fa-check"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?= $page - 1 ?>">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?= $page + 1 ?>">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
                    <p class="text-muted"><?= __('no_notifications') ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    if ($diff->d == 0) {
        if ($diff->h == 0) {
            if ($diff->i == 0) {
                return __('just_now');
            }
            return $diff->i . ' ' . __('minutes_ago');
        }
        return $diff->h . ' ' . __('hours_ago');
    }
    if ($diff->d == 1) {
        return __('yesterday');
    }
    if ($diff->d < 7) {
        return $diff->d . ' ' . __('days_ago');
    }
    return date('M d, Y', strtotime($datetime));
}

require_once '../includes/resident_footer.php';
?> 