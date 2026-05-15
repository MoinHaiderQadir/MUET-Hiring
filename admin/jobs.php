<?php
// =====================================================
// MUET HIRE - Admin Manage Jobs
// =====================================================

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$db = getDB();

// Handle delete job
if (isset($_GET['delete'])) {
    $jobId = (int)$_GET['delete'];
    
    $stmt = $db->prepare("SELECT title FROM jobs WHERE id = ?");
    $stmt->execute([$jobId]);
    $job = $stmt->fetch();
    
    $stmt = $db->prepare("DELETE FROM jobs WHERE id = ?");
    $stmt->execute([$jobId]);
    
    adminLog('delete_job', 'job', $jobId, "Deleted job: {$job['title']}");
    setFlash('success', 'Job deleted successfully.');
    redirect('/admin/jobs.php');
}

// Handle toggle status
if (isset($_GET['toggle'])) {
    $jobId = (int)$_GET['toggle'];
    
    $stmt = $db->prepare("UPDATE jobs SET is_active = NOT is_active WHERE id = ?");
    $stmt->execute([$jobId]);
    
    setFlash('success', 'Job status updated.');
    redirect('/admin/jobs.php');
}

// Get filter
$statusFilter = $_GET['status'] ?? '';

$sql = "
    SELECT j.*, u.full_name as employer_name, ep.company_name
    FROM jobs j
    JOIN users u ON u.id = j.employer_id
    JOIN employer_profiles ep ON ep.user_id = j.employer_id
";
$params = [];

if ($statusFilter == 'active') {
    $sql .= " WHERE j.is_active = 1 AND j.deadline >= CURDATE()";
} elseif ($statusFilter == 'inactive') {
    $sql .= " WHERE j.is_active = 0 OR j.deadline < CURDATE()";
}

$sql .= " ORDER BY j.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$pageTitle = 'Manage Jobs';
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
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/users.php">
                            <i class="bi bi-people"></i> Manage Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="<?php echo SITE_URL; ?>/admin/jobs.php">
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
                    <i class="bi bi-briefcase"></i> Manage Jobs
                </h2>
            </div>
            
            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Filter by Status</label>
                            <select name="status" class="form-select">
                                <option value="">All Jobs</option>
                                <option value="active" <?php echo $statusFilter == 'active' ? 'selected' : ''; ?>>Active Jobs</option>
                                <option value="inactive" <?php echo $statusFilter == 'inactive' ? 'selected' : ''; ?>>Inactive/Expired</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-filter"></i> Filter
                            </button>
                        </div>
                        <?php if ($statusFilter): ?>
                            <div class="col-md-2 d-flex align-items-end">
                                <a href="<?php echo SITE_URL; ?>/admin/jobs.php" class="btn btn-outline-secondary w-100">
                                    <i class="bi bi-x-circle"></i> Clear
                                </a>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            
            <!-- Jobs Table -->
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Job Title</th>
                                    <th>Company</th>
                                    <th>Employer</th>
                                    <th>Type</th>
                                    <th>Location</th>
                                    <th>Deadline</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($jobs)): ?>
                                    <tr>
                                        <td colspan="9" class="text-center py-4">No jobs found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($jobs as $job): 
                                        $expired = strtotime($job['deadline']) < time();
                                    ?>
                                        <tr>
                                            <td><?php echo $job['id']; ?></td>
                                            <td class="fw-semibold">
                                                <a href="<?php echo SITE_URL; ?>/job-details.php?id=<?php echo $job['id']; ?>" target="_blank" class="text-decoration-none">
                                                    <?php echo escape(substr($job['title'], 0, 40)); ?>
                                                </a>
                                            </td>
                                            <td><?php echo escape($job['company_name']); ?></td>
                                            <td><?php echo escape($job['employer_name']); ?></td>
                                            <td><span class="badge badge-primary"><?php echo ucfirst($job['job_type']); ?></span></td>
                                            <td><?php echo escape($job['location'] ?: '-'); ?></td>
                                            <td><?php echo date('d M Y', strtotime($job['deadline'])); ?></td>
                                            <td>
                                                <?php if ($expired): ?>
                                                    <span class="badge bg-danger">Expired</span>
                                                <?php elseif ($job['is_active']): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="?toggle=<?php echo $job['id']; ?>" 
                                                       class="btn btn-outline-<?php echo $job['is_active'] ? 'warning' : 'success'; ?>"
                                                       onclick="return confirm('Toggle job status?')">
                                                        <i class="bi bi-<?php echo $job['is_active'] ? 'pause' : 'play'; ?>"></i>
                                                    </a>
                                                    <a href="?delete=<?php echo $job['id']; ?>" 
                                                       class="btn btn-outline-danger"
                                                       onclick="return confirm('Delete this job? This will also delete all applications.')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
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