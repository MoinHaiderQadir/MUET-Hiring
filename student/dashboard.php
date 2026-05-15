<?php
// =====================================================
// MUET HIRE - Student Dashboard
// =====================================================

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('student');

$db = getDB();
$userId = currentUserId();

// Get student profile
$stmt = $db->prepare("SELECT * FROM student_profiles WHERE user_id = ?");
$stmt->execute([$userId]);
$profile = $stmt->fetch();

// Get statistics
$stmt = $db->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ?");
$stmt->execute([$userId]);
$totalApplications = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ? AND status = 'pending'");
$stmt->execute([$userId]);
$pendingApplications = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ? AND status = 'accepted'");
$stmt->execute([$userId]);
$acceptedApplications = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ? AND status = 'rejected'");
$stmt->execute([$userId]);
$rejectedApplications = $stmt->fetchColumn();

// Get recent applications with AI scores
$stmt = $db->prepare("
    SELECT a.*, j.title as job_title, j.company_id, 
           ep.company_name, ra.compatibility_score, ra.recommendation
    FROM applications a
    JOIN jobs j ON j.id = a.job_id
    JOIN employer_profiles ep ON ep.user_id = j.employer_id
    LEFT JOIN resume_analysis ra ON ra.application_id = a.id
    WHERE a.student_id = ?
    ORDER BY a.applied_at DESC
    LIMIT 5
");
$stmt->execute([$userId]);
$recentApplications = $stmt->fetchAll();

// Get recommended jobs based on skills
$recommendedJobs = [];
if ($profile && $profile['skills']) {
    $skills = explode(',', $profile['skills']);
    $skillConditions = [];
    $params = [];
    foreach ($skills as $index => $skill) {
        $skillConditions[] = "j.skills_required LIKE ?";
        $params[] = "%" . trim($skill) . "%";
    }
    
    if (!empty($skillConditions)) {
        $sql = "
            SELECT j.*, ep.company_name 
            FROM jobs j
            JOIN employer_profiles ep ON ep.user_id = j.employer_id
            WHERE j.is_active = 1 AND j.deadline >= CURDATE()
            AND (" . implode(" OR ", $skillConditions) . ")
            LIMIT 5
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $recommendedJobs = $stmt->fetchAll();
    }
}

$pageTitle = 'Student Dashboard';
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
                        <a class="nav-link active" href="<?php echo SITE_URL; ?>/student/dashboard.php">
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
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/student/notifications.php">
                            <i class="bi bi-bell"></i> Notifications
                            <?php if (getUnreadCount($userId) > 0): ?>
                                <span class="badge bg-danger ms-2"><?php echo getUnreadCount($userId); ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/jobs.php">
                            <i class="bi bi-briefcase"></i> Browse Jobs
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
                <h2 class="fw-bold">Welcome back, <?php echo escape(currentUserName()); ?>! 👋</h2>
                <p class="mb-0 opacity-75">Continue your job search journey. New opportunities await you.</p>
            </div>
            
            <!-- Statistics Cards -->
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stat-value"><?php echo $totalApplications; ?></div>
                                <div class="stat-label">Total Applications</div>
                            </div>
                            <div class="stat-icon">
                                <i class="bi bi-send"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stat-value"><?php echo $pendingApplications; ?></div>
                                <div class="stat-label">Pending Review</div>
                            </div>
                            <div class="stat-icon" style="border-left-color: var(--warning);">
                                <i class="bi bi-clock-history"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stat-value text-success"><?php echo $acceptedApplications; ?></div>
                                <div class="stat-label">Accepted</div>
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
                                <div class="stat-value text-danger"><?php echo $rejectedApplications; ?></div>
                                <div class="stat-label">Rejected</div>
                            </div>
                            <div class="stat-icon">
                                <i class="bi bi-x-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <!-- Recent Applications -->
                <div class="col-lg-7 mb-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 fw-bold">Recent Applications</h5>
                            <a href="<?php echo SITE_URL; ?>/student/applications.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($recentApplications)): ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                    <p class="text-muted mt-3">No applications yet</p>
                                    <a href="<?php echo SITE_URL; ?>/jobs.php" class="btn btn-primary btn-sm">
                                        Browse Jobs
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th>Job Title</th>
                                                <th>Company</th>
                                                <th>Applied On</th>
                                                <th>AI Score</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentApplications as $app): ?>
                                                <tr>
                                                    <td class="fw-semibold"><?php echo escape($app['job_title']); ?></td>
                                                    <td><?php echo escape($app['company_name']); ?></td>
                                                    <td><?php echo date('d M Y', strtotime($app['applied_at'])); ?></td>
                                                    <td>
                                                        <?php if ($app['compatibility_score']): ?>
                                                            <div class="d-flex align-items-center">
                                                                <div class="progress flex-grow-1 me-2" style="height: 5px;">
                                                                    <div class="progress-bar bg-<?php echo $app['compatibility_score'] >= 70 ? 'success' : ($app['compatibility_score'] >= 50 ? 'warning' : 'danger'); ?>" 
                                                                         style="width: <?php echo $app['compatibility_score']; ?>%"></div>
                                                                </div>
                                                                <span class="small fw-bold"><?php echo $app['compatibility_score']; ?>%</span>
                                                            </div>
                                                        <?php else: ?>
                                                            <span class="text-muted">Pending</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $statusClass = match($app['status']) {
                                                            'accepted' => 'badge-success',
                                                            'rejected' => 'badge-danger',
                                                            default => 'badge-warning'
                                                        };
                                                        $statusText = match($app['status']) {
                                                            'accepted' => 'Accepted',
                                                            'rejected' => 'Rejected',
                                                            default => 'Pending'
                                                        };
                                                        ?>
                                                        <span class="badge <?php echo $statusClass; ?>">
                                                            <?php echo $statusText; ?>
                                                        </span>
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
                
                <!-- Recommended Jobs -->
                <div class="col-lg-5 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0 fw-bold">
                                <i class="bi bi-robot"></i> AI Recommended Jobs
                            </h5>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($recommendedJobs)): ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-star" style="font-size: 2rem; color: #ccc;"></i>
                                    <p class="text-muted mt-2 small">Complete your profile to get recommendations</p>
                                    <a href="<?php echo SITE_URL; ?>/student/profile.php" class="btn btn-sm btn-outline-primary">
                                        Update Profile
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($recommendedJobs as $job): ?>
                                        <div class="list-group-item">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h6 class="mb-1 fw-bold"><?php echo escape($job['title']); ?></h6>
                                                    <p class="mb-1 small text-muted">
                                                        <i class="bi bi-building"></i> <?php echo escape($job['company_name']); ?>
                                                        <br>
                                                        <i class="bi bi-geo-alt"></i> <?php echo escape($job['location']); ?>
                                                    </p>
                                                    <small class="text-muted">
                                                        <i class="bi bi-cash"></i> <?php echo escape($job['salary'] ?: 'Negotiable'); ?>
                                                    </small>
                                                </div>
                                                <a href="<?php echo SITE_URL; ?>/job-details.php?id=<?php echo $job['id']; ?>" 
                                                   class="btn btn-sm btn-primary">
                                                    Apply
                                                </a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Profile Completion -->
            <?php if (!$profile || !$profile['skills'] || !$profile['resume_path']): ?>
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle"></i>
                    <strong>Complete Your Profile!</strong> Adding your skills and uploading your resume increases your chances of getting hired.
                    <a href="<?php echo SITE_URL; ?>/student/profile.php" class="alert-link">Update now</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>