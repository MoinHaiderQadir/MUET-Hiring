<?php
// =====================================================
// MUET HIRE - Student Notifications
// =====================================================

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('student');

$db = getDB();
$userId = currentUserId();

// Mark all as read
if (isset($_POST['mark_all_read'])) {
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$userId]);
    setFlash('success', 'All notifications marked as read.');
    redirect('/student/notifications.php');
}

// Get notifications
$stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();

$pageTitle = 'Notifications';
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-3 col-lg-2 sidebar bg-white min-vh-100 p-0">
            <div class="p-3">
                <div class="text-center mb-4">
                    <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center" 
                         style="width: 80px; height: 80px; font-size: 2rem;">
                        <i class="bi bi-person"></i>
                    </div>
                    <h6 class="mt-2 mb-0"><?php echo escape(currentUserName()); ?></h6>
                    <small class="text-muted">Student</small>
                </div>
                <hr>
                <ul class="nav nav-pills flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/student/dashboard.php">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/student/applications.php">
                            <i class="bi bi-send"></i> My Applications
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/student/profile.php">
                            <i class="bi bi-person-gear"></i> Profile Settings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="<?php echo SITE_URL; ?>/student/notifications.php">
                            <i class="bi bi-bell"></i> Notifications
                            <?php if (getUnreadCount($userId) > 0): ?>
                                <span class="badge bg-danger ms-2"><?php echo getUnreadCount($userId); ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-md-9 col-lg-10 p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold">
                    <i class="bi bi-bell"></i> Notifications
                </h2>
                <?php if (!empty($notifications)): ?>
                    <form method="POST">
                        <button type="submit" name="mark_all_read" class="btn btn-outline-primary">
                            <i class="bi bi-check-all"></i> Mark All Read
                        </button>
                    </form>
                <?php endif; ?>
            </div>
            
            <?php if (empty($notifications)): ?>
                <div class="card text-center py-5">
                    <div class="card-body">
                        <i class="bi bi-bell-slash" style="font-size: 4rem; color: #ccc;"></i>
                        <h5 class="mt-3">No notifications</h5>
                        <p class="text-muted">You're all caught up!</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="list-group list-group-flush">
                        <?php foreach ($notifications as $notification): ?>
                            <div class="list-group-item <?php echo $notification['is_read'] ? '' : 'bg-light'; ?>">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1 fw-bold"><?php echo escape($notification['title']); ?></h6>
                                        <p class="mb-1 text-muted"><?php echo escape($notification['message']); ?></p>
                                        <small class="text-muted">
                                            <i class="bi bi-clock"></i> <?php echo timeAgo($notification['created_at']); ?>
                                        </small>
                                    </div>
                                    <?php if (!$notification['is_read']): ?>
                                        <a href="<?php echo SITE_URL; ?>/notifications.php?mark_read=<?php echo $notification['id']; ?>" 
                                           class="btn btn-sm btn-link">
                                            Mark Read
                                        </a>
                                    <?php else: ?>
                                        <i class="bi bi-check-circle text-success fs-5"></i>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
