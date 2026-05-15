<?php
// =====================================================
// MUET HIRE - Student Applications
// =====================================================

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('student');

$db = getDB();
$userId = currentUserId();

// Get filter
$status = $_GET['status'] ?? '';

// Build query
$sql = "
    SELECT a.*, j.title as job_title, j.job_type, j.location,
           ep.company_name, ep.company_logo,
           ra.compatibility_score, ra.matched_skills, ra.missing_skills, ra.recommendation
    FROM applications a
    JOIN jobs j ON j.id = a.job_id
    JOIN employer_profiles ep ON ep.user_id = j.employer_id
    LEFT JOIN resume_analysis ra ON ra.application_id = a.id
    WHERE a.student_id = ?
";
$params = [$userId];

if ($status && in_array($status, ['pending', 'accepted', 'rejected'])) {
    $sql .= " AND a.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY a.applied_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$applications = $stmt->fetchAll();

$pageTitle = 'My Applications';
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
                        <a class="nav-link active" href="<?php echo SITE_URL; ?>/student/applications.php">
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
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold">My Applications</h2>
                <a href="<?php echo SITE_URL; ?>/jobs.php" class="btn btn-primary">
                    <i class="bi bi-search"></i> Browse More Jobs
                </a>
            </div>
            
            <!-- Filter Tabs -->
            <ul class="nav nav-tabs mb-4">
                <li class="nav-item">
                    <a class="nav-link <?php echo !$status ? 'active' : ''; ?>" 
                       href="?">All</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $status === 'pending' ? 'active' : ''; ?>" 
                       href="?status=pending">Pending</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $status === 'accepted' ? 'active' : ''; ?>" 
                       href="?status=accepted">Accepted</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $status === 'rejected' ? 'active' : ''; ?>" 
                       href="?status=rejected">Rejected</a>
                </li>
            </ul>
            
            <?php if (empty($applications)): ?>
                <div class="card text-center py-5">
                    <div class="card-body">
                        <i class="bi bi-inbox" style="font-size: 4rem; color: #ccc;"></i>
                        <h5 class="mt-3">No applications found</h5>
                        <p class="text-muted">You haven't applied for any jobs yet.</p>
                        <a href="<?php echo SITE_URL; ?>/jobs.php" class="btn btn-primary">
                            Start Applying
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($applications as $app): ?>
                        <div class="col-12 mb-4">
                            <div class="card">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-8">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h5 class="fw-bold mb-1"><?php echo escape($app['job_title']); ?></h5>
                                                    <p class="text-primary mb-2">
                                                        <i class="bi bi-building"></i> <?php echo escape($app['company_name']); ?>
                                                    </p>
                                                </div>
                                                <span class="badge <?php echo $app['status'] === 'accepted' ? 'badge-success' : ($app['status'] === 'rejected' ? 'badge-danger' : 'badge-warning'); ?>">
                                                    <?php echo ucfirst($app['status']); ?>
                                                </span>
                                            </div>
                                            
                                            <div class="d-flex flex-wrap gap-3 mb-3">
                                                <span class="text-muted small">
                                                    <i class="bi bi-briefcase"></i> <?php echo ucfirst($app['job_type']); ?>
                                                </span>
                                                <span class="text-muted small">
                                                    <i class="bi bi-geo-alt"></i> <?php echo escape($app['location']); ?>
                                                </span>
                                                <span class="text-muted small">
                                                    <i class="bi bi-calendar"></i> Applied: <?php echo date('d M Y', strtotime($app['applied_at'])); ?>
                                                </span>
                                            </div>
                                            
                                            <?php if ($app['cover_note']): ?>
                                                <div class="mb-3">
                                                    <small class="text-muted">
                                                        <strong>Cover Note:</strong> <?php echo escape(substr($app['cover_note'], 0, 150)); ?>
                                                    </small>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <!-- AI Analysis Results -->
                                            <?php if ($app['compatibility_score']): ?>
                                                <div class="bg-light rounded-3 p-3 mt-3">
                                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                                        <h6 class="fw-bold mb-0">
                                                            <i class="bi bi-robot text-primary"></i> AI Resume Analysis
                                                        </h6>
                                                        <span class="badge bg-primary"><?php echo $app['compatibility_score']; ?>% Match</span>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <small class="text-muted d-block">
                                                                <strong>✅ Matched Skills:</strong><br>
                                                                <?php echo escape($app['matched_skills'] ?: 'None'); ?>
                                                            </small>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <small class="text-muted d-block">
                                                                <strong>⚠️ Missing Skills:</strong><br>
                                                                <?php echo escape($app['missing_skills'] ?: 'None'); ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                    <div class="mt-2">
                                                        <small class="text-muted">
                                                            <strong>Recommendation:</strong> <?php echo escape($app['recommendation']); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <div class="alert alert-info mt-3 mb-0 py-2">
                                                    <i class="bi bi-hourglass-split"></i> AI analysis in progress...
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="col-md-4 text-md-end mt-3 mt-md-0">
                                            <a href="<?php echo SITE_URL; ?>/uploads/resumes/<?php echo $app['resume_path']; ?>" 
                                               class="btn btn-outline-primary btn-sm mb-2" download>
                                                <i class="bi bi-download"></i> Download Resume
                                            </a>
                                            <br>
                                            <?php if ($app['status'] === 'accepted'): ?>
                                                <span class="text-success small">
                                                    <i class="bi bi-check-circle"></i> Congratulations! Your application was accepted.
                                                </span>
                                            <?php elseif ($app['status'] === 'rejected'): ?>
                                                <span class="text-danger small">
                                                    <i class="bi bi-x-circle"></i> Not selected this time. Keep trying!
                                                </span>
                                            <?php else: ?>
                                                <span class="text-warning small">
                                                    <i class="bi bi-clock"></i> Your application is under review.
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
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