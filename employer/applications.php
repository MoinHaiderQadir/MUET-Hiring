<?php
// =====================================================
// MUET HIRE - Manage Applications
// =====================================================

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('employer');

$db = getDB();
$userId = currentUserId();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    verifyCSRFToken($_POST['csrf_token']);
    
    $applicationId = (int)$_POST['application_id'];
    $newStatus = $_POST['status'];
    
    // Verify employer owns this application
    $stmt = $db->prepare("
        SELECT a.id, a.student_id, j.title 
        FROM applications a
        JOIN jobs j ON j.id = a.job_id
        WHERE a.id = ? AND j.employer_id = ?
    ");
    $stmt->execute([$applicationId, $userId]);
    $app = $stmt->fetch();
    
    if ($app && in_array($newStatus, ['pending', 'accepted', 'rejected'])) {
        $stmt = $db->prepare("UPDATE applications SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $applicationId]);
        
        // Add notification for student
        $statusMsg = match($newStatus) {
            'accepted' => "Congratulations! Your application for '{$app['title']}' has been ACCEPTED. 🎉",
            'rejected' => "Thank you for applying. Your application for '{$app['title']}' was not selected at this time.",
            default => "Your application status for '{$app['title']}' has been updated to: " . ucfirst($newStatus)
        };
        addNotification($app['student_id'], 'Application Status Update', $statusMsg);
        
        setFlash('success', 'Application status updated successfully.');
    }
    
    redirect('/employer/applications.php');
}

// Generate offer letter
if (isset($_GET['generate_offer'])) {
    $applicationId = (int)$_GET['generate_offer'];
    
    // Verify employer owns this application
    $stmt = $db->prepare("
        SELECT a.*, j.title as job_title, j.job_type, j.location, j.salary,
               u.full_name as student_name, u.email as student_email,
               ep.company_name
        FROM applications a
        JOIN jobs j ON j.id = a.job_id
        JOIN users u ON u.id = a.student_id
        JOIN employer_profiles ep ON ep.user_id = j.employer_id
        WHERE a.id = ? AND j.employer_id = ? AND a.status = 'accepted'
    ");
    $stmt->execute([$applicationId, $userId]);
    $offerData = $stmt->fetch();
    
    if ($offerData) {
        // Generate offer letter HTML
        $offerHtml = generateOfferLetter($offerData);
        $fileName = 'offer_letter_' . $applicationId . '_' . time() . '.html';
        file_put_contents(OFFER_LETTER_PATH . $fileName, $offerHtml);
        
        $stmt = $db->prepare("INSERT INTO offer_letters (application_id, file_path) VALUES (?, ?)");
        $stmt->execute([$applicationId, $fileName]);
        
        addNotification($offerData['student_id'], 'Offer Letter Generated', 
            "An offer letter for '{$offerData['job_title']}' has been generated. Please check your dashboard.");
        
        setFlash('success', 'Offer letter generated successfully!');
    } else {
        setFlash('danger', 'Cannot generate offer letter. Application must be accepted first.');
    }
    
    redirect('/employer/applications.php');
}

// Get filters
$jobFilter = isset($_GET['job_id']) ? (int)$_GET['job_id'] : 0;
$statusFilter = $_GET['status'] ?? '';

// Build query
$sql = "
    SELECT a.*, j.title as job_title, u.full_name as student_name, u.email as student_email,
           sp.skills, sp.university, sp.degree,
           ra.compatibility_score, ra.matched_skills, ra.missing_skills, ra.recommendation
    FROM applications a
    JOIN jobs j ON j.id = a.job_id
    JOIN users u ON u.id = a.student_id
    LEFT JOIN student_profiles sp ON sp.user_id = u.id
    LEFT JOIN resume_analysis ra ON ra.application_id = a.id
    WHERE j.employer_id = ?
";
$params = [$userId];

if ($jobFilter) {
    $sql .= " AND a.job_id = ?";
    $params[] = $jobFilter;
}

if ($statusFilter && in_array($statusFilter, ['pending', 'accepted', 'rejected'])) {
    $sql .= " AND a.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY a.applied_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$applications = $stmt->fetchAll();

// Get jobs for filter dropdown
$stmt = $db->prepare("SELECT id, title FROM jobs WHERE employer_id = ? ORDER BY created_at DESC");
$stmt->execute([$userId]);
$jobs = $stmt->fetchAll();

function generateOfferLetter($data) {
    $date = date('F d, Y');
    return <<<HTML
    <div style="font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 40px; border: 1px solid #ddd;">
        <div style="text-align: center; margin-bottom: 30px;">
            <h1 style="color: #4361ee;">MUET Hire</h1>
            <h2>Offer Letter</h2>
        </div>
        <div style="margin-bottom: 30px;">
            <p><strong>Date:</strong> {$date}</p>
            <p><strong>To:</strong> {$data['student_name']}</p>
            <p><strong>Email:</strong> {$data['student_email']}</p>
        </div>
        <div style="margin-bottom: 30px;">
            <h3>Subject: Offer of Employment</h3>
            <p>Dear {$data['student_name']},</p>
            <p>We are pleased to offer you the position of <strong>{$data['job_title']}</strong> at <strong>{$data['company_name']}</strong>.</p>
            <h4>Position Details:</h4>
            <ul>
                <li><strong>Position:</strong> {$data['job_title']}</li>
                <li><strong>Job Type:</strong> " . ucfirst($data['job_type']) . "</li>
                <li><strong>Location:</strong> {$data['location']}</li>
                <li><strong>Salary:</strong> {$data['salary']}</li>
            </ul>
            <p>We look forward to welcoming you to our team. Please confirm your acceptance by replying to this email.</p>
            <p>Sincerely,<br>{$data['company_name']}</p>
        </div>
    </div>
    HTML;
}

$pageTitle = 'Manage Applications';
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
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/employer/my-jobs.php">
                            <i class="bi bi-briefcase"></i> My Jobs
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="<?php echo SITE_URL; ?>/employer/applications.php">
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
                    <i class="bi bi-people"></i> Applications
                </h2>
            </div>
            
            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Filter by Job</label>
                            <select name="job_id" class="form-select">
                                <option value="">All Jobs</option>
                                <?php foreach ($jobs as $job): ?>
                                    <option value="<?php echo $job['id']; ?>" <?php echo $jobFilter == $job['id'] ? 'selected' : ''; ?>>
                                        <?php echo escape($job['title']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Filter by Status</label>
                            <select name="status" class="form-select">
                                <option value="">All Status</option>
                                <option value="pending" <?php echo $statusFilter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="accepted" <?php echo $statusFilter == 'accepted' ? 'selected' : ''; ?>>Accepted</option>
                                <option value="rejected" <?php echo $statusFilter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-filter"></i> Apply Filters
                            </button>
                        </div>
                        <?php if ($jobFilter || $statusFilter): ?>
                            <div class="col-md-2 d-flex align-items-end">
                                <a href="<?php echo SITE_URL; ?>/employer/applications.php" class="btn btn-outline-secondary w-100">
                                    <i class="bi bi-x-circle"></i> Clear
                                </a>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            
            <?php if (empty($applications)): ?>
                <div class="card text-center py-5">
                    <div class="card-body">
                        <i class="bi bi-inbox" style="font-size: 4rem; color: #ccc;"></i>
                        <h5 class="mt-3">No applications found</h5>
                        <p class="text-muted">Applications will appear here when students apply to your jobs.</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($applications as $app): ?>
                        <div class="col-12 mb-4">
                            <div class="card">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-7">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h5 class="fw-bold mb-1"><?php echo escape($app['student_name']); ?></h5>
                                                    <p class="text-muted mb-2">
                                                        <i class="bi bi-envelope"></i> <?php echo escape($app['student_email']); ?>
                                                    </p>
                                                </div>
                                                <span class="badge <?php echo $app['status'] == 'accepted' ? 'badge-success' : ($app['status'] == 'rejected' ? 'badge-danger' : 'badge-warning'); ?> fs-6">
                                                    <?php echo ucfirst($app['status']); ?>
                                                </span>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <span class="badge bg-primary">Applied for: <?php echo escape($app['job_title']); ?></span>
                                                <span class="badge bg-secondary"><?php echo date('d M Y', strtotime($app['applied_at'])); ?></span>
                                            </div>
                                            
                                            <?php if ($app['cover_note']): ?>
                                                <div class="mb-3">
                                                    <strong>Cover Note:</strong>
                                                    <p class="text-muted small mb-0"><?php echo escape(substr($app['cover_note'], 0, 200)); ?></p>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if ($app['skills']): ?>
                                                <div class="mb-3">
                                                    <strong>Candidate Skills:</strong>
                                                    <div class="mt-1">
                                                        <?php 
                                                        $skills = explode(',', $app['skills']);
                                                        foreach ($skills as $skill):
                                                            $skill = trim($skill);
                                                            if ($skill):
                                                        ?>
                                                            <span class="badge badge-primary me-1"><?php echo escape($skill); ?></span>
                                                        <?php 
                                                            endif;
                                                        endforeach; 
                                                        ?>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="col-md-5">
                                            <!-- AI Analysis -->
                                            <?php if ($app['compatibility_score']): ?>
                                                <div class="bg-light rounded-3 p-3 mb-3">
                                                    <h6 class="fw-bold mb-2">
                                                        <i class="bi bi-robot text-primary"></i> AI Resume Analysis
                                                    </h6>
                                                    <div class="mb-2">
                                                        <div class="d-flex justify-content-between mb-1">
                                                            <span>Compatibility Score</span>
                                                            <strong><?php echo $app['compatibility_score']; ?>%</strong>
                                                        </div>
                                                        <div class="progress" style="height: 8px;">
                                                            <div class="progress-bar bg-<?php echo $app['compatibility_score'] >= 70 ? 'success' : ($app['compatibility_score'] >= 50 ? 'warning' : 'danger'); ?>" 
                                                                 style="width: <?php echo $app['compatibility_score']; ?>%"></div>
                                                        </div>
                                                    </div>
                                                    <div class="small">
                                                        <div><strong>✅ Matched:</strong> <?php echo escape(substr($app['matched_skills'], 0, 50)); ?></div>
                                                        <div><strong>⚠️ Missing:</strong> <?php echo escape(substr($app['missing_skills'], 0, 50)); ?></div>
                                                        <div><strong>💡 Recommendation:</strong> <?php echo escape($app['recommendation']); ?></div>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <div class="alert alert-info py-2 mb-3">
                                                    <i class="bi bi-hourglass-split"></i> AI analysis in progress...
                                                </div>
                                            <?php endif; ?>
                                            
                                            <!-- Action Buttons -->
                                            <div class="d-flex gap-2 flex-wrap">
                                                <a href="<?php echo SITE_URL; ?>/uploads/resumes/<?php echo $app['resume_path']; ?>" 
                                                   class="btn btn-outline-primary btn-sm" download>
                                                    <i class="bi bi-download"></i> Resume
                                                </a>
                                                
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                                    <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                                    <select name="status" class="form-select form-select-sm d-inline-block" style="width: auto;" onchange="this.form.submit()">
                                                        <option value="pending" <?php echo $app['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                        <option value="accepted" <?php echo $app['status'] == 'accepted' ? 'selected' : ''; ?>>Accept</option>
                                                        <option value="rejected" <?php echo $app['status'] == 'rejected' ? 'selected' : ''; ?>>Reject</option>
                                                    </select>
                                                    <input type="hidden" name="update_status" value="1">
                                                </form>
                                                
                                                <?php if ($app['status'] == 'accepted'): ?>
                                                    <a href="?generate_offer=<?php echo $app['id']; ?>" class="btn btn-success btn-sm">
                                                        <i class="bi bi-file-earmark-text"></i> Offer Letter
                                                    </a>
                                                <?php endif; ?>
                                            </div>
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