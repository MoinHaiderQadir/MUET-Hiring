<?php
// =====================================================
// MUET HIRE - Admin Reports
// =====================================================

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$db = getDB();

// Get statistics
$stmt = $db->query("SELECT COUNT(*) FROM users WHERE role = 'student'");
$totalStudents = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM users WHERE role = 'employer'");
$totalEmployers = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM jobs");
$totalJobs = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM applications");
$totalApplications = $stmt->fetchColumn();

// Jobs by type
$stmt = $db->query("
    SELECT job_type, COUNT(*) as count 
    FROM jobs 
    GROUP BY job_type
");
$jobsByType = $stmt->fetchAll();

// Applications by status
$stmt = $db->query("
    SELECT status, COUNT(*) as count 
    FROM applications 
    GROUP BY status
");
$appsByStatus = $stmt->fetchAll();

// Top employers
$stmt = $db->query("
    SELECT ep.company_name, COUNT(j.id) as job_count
    FROM employer_profiles ep
    JOIN jobs j ON j.employer_id = ep.user_id
    GROUP BY ep.id
    ORDER BY job_count DESC
    LIMIT 5
");
$topEmployers = $stmt->fetchAll();

$pageTitle = 'Reports';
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
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/applications.php">
                            <i class="bi bi-send"></i> Applications
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="<?php echo SITE_URL; ?>/admin/reports.php">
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
                <i class="bi bi-graph-up"></i> Platform Reports
            </h2>
            
            <!-- Summary Cards -->
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stat-value"><?php echo $totalStudents; ?></div>
                                <div class="stat-label">Total Students</div>
                            </div>
                            <div class="stat-icon">
                                <i class="bi bi-mortarboard"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stat-value"><?php echo $totalEmployers; ?></div>
                                <div class="stat-label">Total Employers</div>
                            </div>
                            <div class="stat-icon">
                                <i class="bi bi-building"></i>
                            </div>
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
            </div>
            
            <div class="row">
                <!-- Jobs by Type Chart -->
                <div class="col-lg-6 mb-4">
                    <div class="card h-100">
                        <div class="card-header">
                            <h5 class="mb-0 fw-bold">Jobs by Type</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="jobsByTypeChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Applications by Status Chart -->
                <div class="col-lg-6 mb-4">
                    <div class="card h-100">
                        <div class="card-header">
                            <h5 class="mb-0 fw-bold">Applications by Status</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="appsByStatusChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Top Employers -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0 fw-bold">Top Employers (Most Jobs Posted)</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($topEmployers)): ?>
                        <div class="text-center py-4">
                            <p class="text-muted mb-0">No data available.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Rank</th>
                                        <th>Company Name</th>
                                        <th>Jobs Posted</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($topEmployers as $index => $emp): ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td class="fw-semibold"><?php echo escape($emp['company_name']); ?></td>
                                            <td><?php echo $emp['job_count']; ?></td>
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
    // Jobs by Type Chart
    const jobsCtx = document.getElementById('jobsByTypeChart').getContext('2d');
    new Chart(jobsCtx, {
        type: 'pie',
        data: {
            labels: <?php echo json_encode(array_column($jobsByType, 'job_type')); ?>,
            datasets: [{
                data: <?php echo json_encode(array_column($jobsByType, 'count')); ?>,
                backgroundColor: ['#4361ee', '#7209b7', '#06c270', '#ffb443', '#ff3b3b']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true
        }
    });
    
    // Applications by Status Chart
    const appsCtx = document.getElementById('appsByStatusChart').getContext('2d');
    new Chart(appsCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode(array_column($appsByStatus, 'status')); ?>,
            datasets: [{
                data: <?php echo json_encode(array_column($appsByStatus, 'count')); ?>,
                backgroundColor: ['#ffb443', '#06c270', '#ff3b3b']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true
        }
    });
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>