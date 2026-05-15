<?php
// =====================================================
// MUET HIRE - Manage My Jobs
// =====================================================

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('employer');

$db = getDB();
$userId = currentUserId();

// Handle delete
if (isset($_GET['delete'])) {
    verifyCSRFToken($_GET['csrf_token']);
    $jobId = (int)$_GET['delete'];
    
    $stmt = $db->prepare("DELETE FROM jobs WHERE id = ? AND employer_id = ?");
    $stmt->execute([$jobId, $userId]);
    
    setFlash('success', 'Job deleted successfully.');
    redirect('/employer/my-jobs.php');
}

// Handle toggle status
if (isset($_GET['toggle'])) {
    verifyCSRFToken($_GET['csrf_token']);
    $jobId = (int)$_GET['toggle'];
    
    $stmt = $db->prepare("UPDATE jobs SET is_active = NOT is_active WHERE id = ? AND employer_id = ?");
    $stmt->execute([$jobId, $userId]);
    
    setFlash('success', 'Job status updated.');
    redirect('/employer/my-jobs.php');
}

// Get all jobs
$stmt = $db->prepare("
    SELECT j.*, (SELECT COUNT(*) FROM applications WHERE job_id = j.id) as app_count,
           (SELECT COUNT(*) FROM applications WHERE job_id = j.id AND status = 'pending') as pending_count
    FROM jobs j
    WHERE j.employer_id = ?
    ORDER BY j.created_at DESC
");
$stmt->execute([$userId]);
$jobs = $stmt->fetchAll();

$pageTitle = 'My Jobs';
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
                        <i class="bi bi-building"></i>
                    </div>
                    <h6 class="mt-2 mb-0"><?php echo escape(currentUserName()); ?></h6>
                    <small class="text-muted">Employer</small>
                </div>
                <hr>
                <ul class="nav nav-pills flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/employer/dashboard.php">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/employer/post-job.php">
                            <i class="bi bi-plus-circle"></i> Post New Job
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="<?php echo SITE_URL; ?>/employer/my-jobs.php">
                            <i class="bi bi-briefcase"></i> My Jobs
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/employer/applications.php">
                            <i class="bi bi-people"></i> All Applications
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/employer/profile.php">
                            <i class="bi bi-building-gear"></i> Company Profile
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
                    <i class="bi bi-briefcase"></i> My Jobs
                </h2>
                <a href="<?php echo SITE_URL; ?>/employer/post-job.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Post New Job
                </a>
            </div>
            
            <?php if (empty($jobs)): ?>
                <div class="card text-center py-5">
                    <div class="card-body">
                        <i class="bi bi-briefcase" style="font-size: 4rem; color: #ccc;"></i>
                        <h5 class="mt-3">No jobs posted yet</h5>
                        <p class="text-muted">Start attracting candidates by posting your first job.</p>
                        <a href="<?php echo SITE_URL; ?>/employer/post-job.php" class="btn btn-primary">
                            Post Your First Job
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($jobs as $job): 
                        $expired = strtotime($job['deadline']) < time();
                    ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="fw-bold mb-0"><?php echo escape(substr($job['title'], 0, 30)); ?></h5>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-link" data-bs-toggle="dropdown">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li>
                                                    <a class="dropdown-item" href="<?php echo SITE_URL; ?>/employer/edit-job.php?id=<?php echo $job['id']; ?>">
                                                        <i class="bi bi-pencil"></i> Edit
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="<?php echo SITE_URL; ?>/employer/my-jobs.php?toggle=<?php echo $job['id']; ?>&csrf_token=<?php echo generateCSRFToken(); ?>">
                                                        <i class="bi bi-<?php echo $job['is_active'] ? 'pause' : 'play'; ?>"></i> 
                                                        <?php echo $job['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <a class="dropdown-item text-danger" href="javascript:void(0)" 
                                                       onclick="if(confirm('Delete this job? This action cannot be undone.')) 
                                                               window.location.href='<?php echo SITE_URL; ?>/employer/my-jobs.php?delete=<?php echo $job['id']; ?>&csrf_token=<?php echo generateCSRFToken(); ?>'">
                                                        <i class="bi bi-trash"></i> Delete
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                    
                                    <p class="text-muted small mb-2">
                                        <i class="bi bi-building"></i> <?php echo escape($job['location'] ?: 'Location not specified'); ?>
                                    </p>
                                    
                                    <div class="mb-2">
                                        <span class="badge badge-primary"><?php echo ucfirst($job['job_type']); ?></span>
                                        <?php if ($expired): ?>
                                            <span class="badge bg-danger">Expired</span>
                                        <?php elseif (!$job['is_active']): ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between mb-3">
                                        <div class="text-center">
                                            <div class="fw-bold text-primary"><?php echo $job['app_count']; ?></div>
                                            <small class="text-muted">Applications</small>
                                        </div>
                                        <div class="text-center">
                                            <div class="fw-bold text-warning"><?php echo $job['pending_count']; ?></div>
                                            <small class="text-muted">Pending</small>
                                        </div>
                                        <div class="text-center">
                                            <div class="small text-muted">
                                                <i class="bi bi-calendar"></i><br>
                                                <?php echo date('d M', strtotime($job['deadline'])); ?>
                                            </div>
                                            <small class="text-muted">Deadline</small>
                                        </div>
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <a href="<?php echo SITE_URL; ?>/employer/applications.php?job_id=<?php echo $job['id']; ?>" 
                                           class="btn btn-outline-primary btn-sm">
                                            <i class="bi bi-people"></i> View Applications
                                        </a>
                                        <a href="<?php echo SITE_URL; ?>/job-details.php?id=<?php echo $job['id']; ?>" 
                                           class="btn btn-outline-secondary btn-sm" target="_blank">
                                            <i class="bi bi-eye"></i> View Public Page
                                        </a>
                                    </div>
                                </div>
                                <div class="card-footer bg-transparent">
                                    <small class="text-muted">
                                        Posted: <?php echo date('d M Y', strtotime($job['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>