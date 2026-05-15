<?php
// =====================================================
// MUET HIRE - Employer Dashboard
// =====================================================

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('employer');

$db = getDB();
$userId = currentUserId();

// Get employer profile
$stmt = $db->prepare("SELECT * FROM employer_profiles WHERE user_id = ?");
$stmt->execute([$userId]);
$profile = $stmt->fetch();

// Get statistics
$stmt = $db->prepare("SELECT COUNT(*) FROM jobs WHERE employer_id = ?");
$stmt->execute([$userId]);
$totalJobs = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM jobs WHERE employer_id = ? AND is_active = 1 AND deadline >= CURDATE()");
$stmt->execute([$userId]);
$activeJobs = $stmt->fetchColumn();

$stmt = $db->prepare("
    SELECT COUNT(*) FROM applications a 
    JOIN jobs j ON j.id = a.job_id 
    WHERE j.employer_id = ?
");
$stmt->execute([$userId]);
$totalApplications = $stmt->fetchColumn();

$stmt = $db->prepare("
    SELECT COUNT(*) FROM applications a 
    JOIN jobs j ON j.id = a.job_id 
    WHERE j.employer_id = ? AND a.status = 'pending'
");
$stmt->execute([$userId]);
$pendingApplications = $stmt->fetchColumn();

$stmt = $db->prepare("
    SELECT COUNT(*) FROM applications a 
    JOIN jobs j ON j.id = a.job_id 
    WHERE j.employer_id = ? AND a.status = 'accepted'
");
$stmt->execute([$userId]);
$acceptedApplications = $stmt->fetchColumn();

// Get recent jobs
$stmt = $db->prepare("
    SELECT j.*, (SELECT COUNT(*) FROM applications WHERE job_id = j.id) as app_count 
    FROM jobs j 
    WHERE j.employer_id = ? 
    ORDER BY j.created_at DESC 
    LIMIT 5
");
$stmt->execute([$userId]);
$recentJobs = $stmt->fetchAll();

// Get recent applications
$stmt = $db->prepare("
    SELECT a.*, j.title as job_title, u.full_name as student_name, u.email,
           ra.compatibility_score, ra.recommendation
    FROM applications a
    JOIN jobs j ON j.id = a.job_id
    JOIN users u ON u.id = a.student_id
    LEFT JOIN resume_analysis ra ON ra.application_id = a.id
    WHERE j.employer_id = ?
    ORDER BY a.applied_at DESC
    LIMIT 10
");
$stmt->execute([$userId]);
$recentApplications = $stmt->fetchAll();

$pageTitle = 'Employer Dashboard';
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
                    <?php if ($profile): ?>
                        <small class="text-primary d-block"><?php echo escape($profile['company_name']); ?></small>
                    <?php endif; ?>
                </div>
                <hr>
                <ul class="nav nav-pills flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="<?php echo SITE_URL; ?>/employer/dashboard.php">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/employer/post-job.php">
                            <i class="bi bi-plus-circle"></i> Post New Job
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/employer/my-jobs.php">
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
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/notifications.php">
                            <i class="bi bi-bell"></i> Notifications
                            <?php if (getUnreadCount($userId) > 0): ?>
                                <span class="badge bg-danger ms-2"><?php echo getUnreadCount($userId); ?></span>
                            <?php endif; ?>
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
            <!-- Welcome Banner -->
            <div class="bg-primary text-white rounded-4 p-4 mb-4">
                <h2 class="fw-bold">Welcome back, <?php echo escape(currentUserName()); ?>! 🏢</h2>
                <p class="mb-0 opacity-75">Manage your job postings and review applications.</p>
            </div>
            
            <!-- Statistics Cards -->
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stat-value"><?php echo $totalJobs; ?></div>
                                <div class="stat-label">Total Jobs</div>
                            </div>
                            <div class="stat-icon">
                                <i class="bi bi-briefcase"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stat-value text-success"><?php echo $activeJobs; ?></div>
                                <div class="stat-label">Active Jobs</div>
                            </div>
                            <div class="stat-icon">
                                <i class="bi bi-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stat-value"><?php echo $totalApplications; ?></div>
                                <div class="stat-label">Total Applications</div>
                            </div>
                            <div class="stat-icon">
                                <i class="bi bi-people"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stat-value text-warning"><?php echo $pendingApplications; ?></div>
                                <div class="stat-label">Pending Review</div>
                            </div>
                            <div class="stat-icon">
                                <i class="bi bi-clock-history"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <!-- Recent Jobs -->
                <div class="col-lg-6 mb-4">
                    <div class="card h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 fw-bold">Recent Job Postings</h5>
                            <a href="<?php echo SITE_URL; ?>/employer/my-jobs.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($recentJobs)): ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-briefcase" style="font-size: 3rem; color: #ccc;"></i>
                                    <p class="text-muted mt-3">No jobs posted yet</p>
                                    <a href="<?php echo SITE_URL; ?>/employer/post-job.php" class="btn btn-primary btn-sm">
                                        Post Your First Job
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th>Job Title</th>
                                                <th>Type</th>
                                                <th>Applications</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentJobs as $job): ?>
                                                <tr>
                                                    <td class="fw-semibold">
                                                        <a href="<?php echo SITE_URL; ?>/job-details.php?id=<?php echo $job['id']; ?>" 
                                                           class="text-decoration-none" target="_blank">
                                                            <?php echo escape(substr($job['title'], 0, 30)); ?>
                                                        </a>
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-primary"><?php echo ucfirst($job['job_type']); ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="fw-bold"><?php echo $job['app_count']; ?></span>
                                                    </td>
                                                    <td>
                                                        <?php 
                                                        $expired = strtotime($job['deadline']) < time();
                                                        if ($expired): ?>
                                                            <span class="badge bg-danger">Expired</span>
                                                        <?php elseif (!$job['is_active']): ?>
                                                            <span class="badge bg-secondary">Inactive</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-success">Active</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Applications -->
                <div class="col-lg-6 mb-4">
                    <div class="card h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 fw-bold">Recent Applications</h5>
                            <a href="<?php echo SITE_URL; ?>/employer/applications.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($recentApplications)): ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                    <p class="text-muted mt-3">No applications yet</p>
                                </div>
                            <?php else: ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($recentApplications as $app): ?>
                                        <div class="list-group-item">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h6 class="mb-1 fw-bold"><?php echo escape($app['student_name']); ?></h6>
                                                    <p class="mb-1 small text-muted">
                                                        Applied for: <strong><?php echo escape($app['job_title']); ?></strong>
                                                    </p>
                                                    <small class="text-muted">
                                                        <i class="bi bi-clock"></i> <?php echo timeAgo($app['applied_at']); ?>
                                                    </small>
                                                </div>
                                                <div class="text-end">
                                                    <?php if ($app['compatibility_score']): ?>
                                                        <div class="mb-1">
                                                            <span class="badge bg-<?php echo $app['compatibility_score'] >= 70 ? 'success' : ($app['compatibility_score'] >= 50 ? 'warning' : 'danger'); ?>">
                                                                AI: <?php echo $app['compatibility_score']; ?>%
                                                            </span>
                                                        </div>
                                                    <?php endif; ?>
                                                    <a href="<?php echo SITE_URL; ?>/employer/applications.php?view=<?php echo $app['id']; ?>" 
                                                       class="btn btn-sm btn-outline-primary">
                                                        Review
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="row">
                <div class="col-12">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h5 class="fw-bold mb-3">Quick Actions</h5>
                            <div class="d-flex gap-3 flex-wrap">
                                <a href="<?php echo SITE_URL; ?>/employer/post-job.php" class="btn btn-primary">
                                    <i class="bi bi-plus-circle"></i> Post New Job
                                </a>
                                <a href="<?php echo SITE_URL; ?>/employer/my-jobs.php" class="btn btn-outline-primary">
                                    <i class="bi bi-pencil"></i> Manage Jobs
                                </a>
                                <a href="<?php echo SITE_URL; ?>/employer/applications.php" class="btn btn-outline-success">
                                    <i class="bi bi-people"></i> Review Applicants
                                </a>
                                <a href="<?php echo SITE_URL; ?>/employer/profile.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-building"></i> Update Company Profile
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>