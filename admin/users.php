<?php
// =====================================================
// MUET HIRE - Admin Manage Users
// =====================================================

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$db = getDB();

// Handle ban/unban
if (isset($_GET['toggle_ban'])) {
    $userId = (int)$_GET['toggle_ban'];
    
    // Don't allow admin to ban themselves
    if ($userId != currentUserId()) {
        $stmt = $db->prepare("UPDATE users SET is_banned = NOT is_banned WHERE id = ?");
        $stmt->execute([$userId]);
        
        $user = getUserById($userId);
        adminLog('toggle_ban', 'user', $userId, "User {$user['email']} ban status toggled");
        setFlash('success', 'User ban status updated.');
    } else {
        setFlash('danger', 'You cannot ban yourself.');
    }
    
    redirect('/admin/users.php');
}

// Handle delete user
if (isset($_GET['delete'])) {
    $userId = (int)$_GET['delete'];
    
    if ($userId != currentUserId()) {
        $user = getUserById($userId);
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        
        adminLog('delete_user', 'user', $userId, "Deleted user: {$user['email']}");
        setFlash('success', 'User deleted successfully.');
    } else {
        setFlash('danger', 'You cannot delete your own account.');
    }
    
    redirect('/admin/users.php');
}

// Get filter
$roleFilter = $_GET['role'] ?? '';

$sql = "SELECT * FROM users";
$params = [];

if ($roleFilter && in_array($roleFilter, ['student', 'employer', 'admin'])) {
    $sql .= " WHERE role = ?";
    $params[] = $roleFilter;
}

$sql .= " ORDER BY created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Manage Users';
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-3 col-lg-2 sidebar bg-white min-vh-100 p-0">
            <div class="p-3">
                <div class="text-center mb-4">
                    <div class="bg-danger text-white rounded-circle d-inline-flex align-items-center justify-content-center" 
                         style="width: 80px; height: 80px; font-size: 2rem;">
                        <i class="bi bi-shield-lock"></i>
                    </div>
                    <h6 class="mt-2 mb-0"><?php echo escape(currentUserName()); ?></h6>
                    <small class="text-muted">Administrator</small>
                </div>
                <hr>
                <ul class="nav nav-pills flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/dashboard.php">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="<?php echo SITE_URL; ?>/admin/users.php">
                            <i class="bi bi-people"></i> Manage Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/jobs.php">
                            <i class="bi bi-briefcase"></i> Manage Jobs
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/applications.php">
                            <i class="bi bi-send"></i> Applications
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/reports.php">
                            <i class="bi bi-graph-up"></i> Reports
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-danger" href="<?php echo SITE_URL; ?>/logout.php">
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
                    <i class="bi bi-people"></i> Manage Users
                </h2>
            </div>
            
            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Filter by Role</label>
                            <select name="role" class="form-select">
                                <option value="">All Roles</option>
                                <option value="student" <?php echo $roleFilter == 'student' ? 'selected' : ''; ?>>Student</option>
                                <option value="employer" <?php echo $roleFilter == 'employer' ? 'selected' : ''; ?>>Employer</option>
                                <option value="admin" <?php echo $roleFilter == 'admin' ? 'selected' : ''; ?>>Admin</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-filter"></i> Filter
                            </button>
                        </div>
                        <?php if ($roleFilter): ?>
                            <div class="col-md-2 d-flex align-items-end">
                                <a href="<?php echo SITE_URL; ?>/admin/users.php" class="btn btn-outline-secondary w-100">
                                    <i class="bi bi-x-circle"></i> Clear
                                </a>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            
            <!-- Users Table -->
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Phone</th>
                                    <th>Status</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4">No users found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td><?php echo $user['id']; ?></td>
                                            <td class="fw-semibold"><?php echo escape($user['full_name']); ?></td>
                                            <td><?php echo escape($user['email']); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $user['role'] == 'admin' ? 'danger' : ($user['role'] == 'employer' ? 'primary' : 'success'); ?>">
                                                    <?php echo ucfirst($user['role']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo escape($user['phone'] ?: '-'); ?></td>
                                            <td>
                                                <?php if ($user['is_banned']): ?>
                                                    <span class="badge bg-danger">Banned</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <?php if ($user['id'] != currentUserId()): ?>
                                                        <a href="?toggle_ban=<?php echo $user['id']; ?>" 
                                                           class="btn btn-outline-<?php echo $user['is_banned'] ? 'success' : 'warning'; ?>"
                                                           onclick="return confirm('Toggle ban status for this user?')">
                                                            <i class="bi bi-<?php echo $user['is_banned'] ? 'check-circle' : 'slash-circle'; ?>"></i>
                                                        </a>
                                                        <a href="?delete=<?php echo $user['id']; ?>" 
                                                           class="btn btn-outline-danger"
                                                           onclick="return confirm('Delete this user? This action cannot be undone.')">
                                                            <i class="bi bi-trash"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted small">Current</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>