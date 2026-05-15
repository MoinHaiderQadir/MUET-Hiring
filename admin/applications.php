<?php
// =====================================================
// MUET HIRE - Admin View All Applications
// =====================================================

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$db = getDB();

$stmt = $db->query("
    SELECT a.*, j.title as job_title, u.full_name as student_name, u.email as student_email,
           ep.company_name, ra.compatibility_score
    FROM applications a
    JOIN jobs j ON j.id = a.job_id
    JOIN users u ON u.id = a.student_id
    JOIN employer_profiles ep ON ep.user_id = j.employer_id
    LEFT JOIN resume_analysis ra ON ra.application_id = a.id
    ORDER BY a.applied_at DESC
");
$applications = $stmt->fetchAll();

$pageTitle = 'All Applications';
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
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/jobs.php">
                            <i class="bi bi-briefcase"></i> Manage Jobs
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="<?php echo SITE_URL; ?>/admin/applications.php">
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
            <h2 class="fw-bold mb-4">
                <i class="bi bi-send"></i> All Applications
            </h2>
            
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Student</th>
                                    <th>Job</th>
                                    <th>Company</th>
                                    <th>AI Score</th>
                                    <th>Status</th>
                                    <th>Applied On</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($applications)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4">No applications found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($applications as $app): ?>
                                        <tr>
                                            <td><?php echo $app['id']; ?></td>
                                            <td>
                                                <strong><?php echo escape($app['student_name']); ?></strong><br>
                                                <small class="text-muted"><?php echo escape($app['student_email']); ?></small>
                                            </td>
                                            <td><?php echo escape($app['job_title']); ?></td>
                                            <td><?php echo escape($app['company_name']); ?></td>
                                            <td>
                                                <?php if ($app['compatibility_score']): ?>
                                                    <div class="progress" style="width: 80px; height: 5px;">
                                                        <div class="progress-bar bg-<?php echo $app['compatibility_score'] >= 70 ? 'success' : ($app['compatibility_score'] >= 50 ? 'warning' : 'danger'); ?>" 
                                                             style="width: <?php echo $app['compatibility_score']; ?>%"></div>
                                                    </div>
                                                    <small><?php echo $app['compatibility_score']; ?>%</small>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $app['status'] == 'accepted' ? 'badge-success' : ($app['status'] == 'rejected' ? 'badge-danger' : 'badge-warning'); ?>">
                                                    <?php echo ucfirst($app['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('d M Y', strtotime($app['applied_at'])); ?></td>
                                            <td>
                                                <a href="<?php echo SITE_URL; ?>/uploads/resumes/<?php echo $app['resume_path']; ?>" 
                                                   class="btn btn-sm btn-outline-primary" download>
                                                    <i class="bi bi-download"></i>
                                                </a>
                                                <a href="<?php echo SITE_URL; ?>/job-details.php?id=<?php echo $app['job_id']; ?>" 
                                                   class="btn btn-sm btn-outline-secondary" target="_blank">
                                                    <i class="bi bi-eye"></i>
                                                </a>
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