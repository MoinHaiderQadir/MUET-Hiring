<?php
// =====================================================
// MUET HIRE - Admin Dashboard
// =====================================================

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

$db = getDB();

// Get statistics
$stmt = $db->query("SELECT COUNT(*) FROM users");
$totalUsers = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM users WHERE role = 'student'");
$totalStudents = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM users WHERE role = 'employer'");
$totalEmployers = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM jobs");
$totalJobs = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM applications");
$totalApplications = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM applications WHERE status = 'pending'");
$pendingApplications = $stmt->fetchColumn();

// Recent activities
$stmt = $db->query("
    SELECT * FROM admin_logs 
    ORDER BY created_at DESC 
    LIMIT 10
");
$recentLogs = $stmt->fetchAll();

// Monthly applications chart data
$monthlyData = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $monthName = date('M', strtotime("-$i months"));
    $stmt = $db->prepare("
        SELECT COUNT(*) FROM applications 
        WHERE DATE_FORMAT(applied_at, '%Y-%m') = ?
    ");
    $stmt->execute([$month]);
    $monthlyData[] = [
        'month' => $monthName,
        'count' => $stmt->fetchColumn()
    ];
}

$pageTitle = 'Admin Dashboard';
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
                        <a class="nav-link active" href="<?php echo SITE_URL; ?>/admin/dashboard.php">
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
            <!-- Welcome Banner -->
            <div class="bg-danger text-white rounded-4 p-4 mb-4">
                <h2 class="fw-bold">Admin Dashboard</h2>
                <p class="mb-0 opacity-75">Welcome back, <?php echo escape(currentUserName()); ?>! Manage the entire platform from here.</p>
            </div>
            
            <!-- Statistics Cards -->
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stat-value"><?php echo $totalUsers; ?></div>
                                <div class="stat-label">Total Users</div>
                            </div>
                            <div class="stat-icon">
                                <i class="bi bi-people"></i>
                            </div>
                        </div>
                        <div class="small text-muted mt-2">
                            Students: <?php echo $totalStudents; ?> | Employers: <?php echo $totalEmployers; ?>
                        </div>
                    </div>
                </div>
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
                                <div class="stat-value"><?php echo $totalApplications; ?></div>
                                <div class="stat-label">Applications</div>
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
                <!-- Applications Chart -->
                <div class="col-lg-8 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0 fw-bold">Applications Overview (Last 6 Months)</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="applicationsChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="col-lg-4 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0 fw-bold">Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="<?php echo SITE_URL; ?>/admin/users.php" class="btn btn-outline-primary">
                                    <i class="bi bi-people"></i> Manage Users
                                </a>
                                <a href="<?php echo SITE_URL; ?>/admin/jobs.php" class="btn btn-outline-success">
                                    <i class="bi bi-briefcase"></i> Manage Jobs
                                </a>
                                <a href="<?php echo SITE_URL; ?>/admin/applications.php" class="btn btn-outline-info">
                                    <i class="bi bi-send"></i> View Applications
                                </a>
                                <a href="<?php echo SITE_URL; ?>/admin/reports.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-graph-up"></i> View Reports
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activity Logs -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0 fw-bold">Recent Activity Logs</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recentLogs)): ?>
                        <div class="text-center py-4">
                            <p class="text-muted mb-0">No activity logs found.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Admin</th>
                                        <th>Action</th>
                                        <th>Target</th>
                                        <th>Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentLogs as $log): ?>
                                        <tr>
                                            <td><?php echo escape($log['admin_id']); ?></td>
                                            <td><?php echo escape($log['action']); ?></td>
                                            <td><?php echo escape($log['target_type']); ?> #<?php echo $log['target_id']; ?></td>
                                            <td><?php echo timeAgo($log['created_at']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js for charts -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('applicationsChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_column($monthlyData, 'month')); ?>,
            datasets: [{
                label: 'Applications',
                data: <?php echo json_encode(array_column($monthlyData, 'count')); ?>,
                borderColor: '#dc3545',
                backgroundColor: 'rgba(220, 53, 69, 0.1)',
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'top',
                }
            }
        }
    });
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>