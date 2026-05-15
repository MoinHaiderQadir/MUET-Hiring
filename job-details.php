<?php
// =====================================================
// MUET HIRE - Job Details & Application
// =====================================================

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$db = getDB();
$job_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$job_id) {
    setFlash('danger', 'Invalid job ID.');
    redirect('/jobs.php');
}

// Get job details
$stmt = $db->prepare("
    SELECT j.*, ep.company_name, ep.industry, ep.website, ep.about as company_about, ep.address
    FROM jobs j 
    JOIN employer_profiles ep ON ep.user_id = j.employer_id 
    WHERE j.id = ? AND j.is_active = 1
");
$stmt->execute([$job_id]);
$job = $stmt->fetch();

if (!$job) {
    setFlash('danger', 'Job not found or has been removed.');
    redirect('/jobs.php');
}

$isExpired = strtotime($job['deadline']) < time();

// Check if already applied
$hasApplied = false;
if (isStudent()) {
    $stmt = $db->prepare("SELECT id FROM applications WHERE job_id = ? AND student_id = ?");
    $stmt->execute([$job_id, currentUserId()]);
    $hasApplied = $stmt->fetch();
}

// Handle application submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply'])) {
    requireLogin();
    
    if (!isStudent()) {
        setFlash('danger', 'Only students can apply for jobs.');
        redirect('/job-details.php?id=' . $job_id);
    }
    
    if ($isExpired) {
        setFlash('danger', 'This job has expired.');
        redirect('/job-details.php?id=' . $job_id);
    }
    
    if ($hasApplied) {
        setFlash('warning', 'You have already applied for this position.');
        redirect('/job-details.php?id=' . $job_id);
    }
    
    verifyCSRFToken($_POST['csrf_token']);
    
    $cover_note = trim($_POST['cover_note'] ?? '');
    
    // Handle resume upload
    if (!isset($_FILES['resume']) || $_FILES['resume']['error'] !== UPLOAD_ERR_OK) {
        setFlash('danger', 'Please upload your resume.');
        redirect('/job-details.php?id=' . $job_id);
    }
    
    $uploadResult = uploadFile($_FILES['resume'], RESUME_PATH, ['pdf', 'doc', 'docx'], 5242880);
    
    if (!$uploadResult['success']) {
        setFlash('danger', $uploadResult['error']);
        redirect('/job-details.php?id=' . $job_id);
    }
    
    // Save application
    $stmt = $db->prepare("
        INSERT INTO applications (job_id, student_id, cover_note, resume_path) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$job_id, currentUserId(), $cover_note, $uploadResult['filename']]);
    
    $application_id = $db->lastInsertId();
    
    // Get student skills for AI analysis
    $stmt = $db->prepare("SELECT skills FROM student_profiles WHERE user_id = ?");
    $stmt->execute([currentUserId()]);
    $student = $stmt->fetch();
    
    // Perform AI resume analysis (mock)
    $analysis = analyzeResumeCompatibility(
        $job['skills_required'] ?? '',
        $student['skills'] ?? ''
    );
    
    // Save analysis results
    $stmt = $db->prepare("
        INSERT INTO resume_analysis (application_id, compatibility_score, matched_skills, missing_skills, strengths, recommendation) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $application_id,
        $analysis['score'],
        implode(', ', $analysis['matched']),
        implode(', ', $analysis['missing']),
        $analysis['strengths'],
        $analysis['recommendation']
    ]);
    
    // Add notification for student
    addNotification(currentUserId(), 'Application Submitted', 
        "Your application for '{$job['title']}' at {$job['company_name']} has been submitted successfully. AI analysis score: {$analysis['score']}%");
    
    // Add notification for employer
    addNotification($job['employer_id'], 'New Application Received',
        "A new application has been submitted for '{$job['title']}' by {$_SESSION['user_name']}");
    
    setFlash('success', 'Application submitted successfully! AI analysis complete.');
    redirect('/student/applications.php');
}

$pageTitle = $job['title'];
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="row">
        <div class="col-lg-8">
            <!-- Job Header -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h2 class="fw-bold mb-2"><?php echo escape($job['title']); ?></h2>
                            <h5 class="text-primary mb-3"><?php echo escape($job['company_name']); ?></h5>
                        </div>
                        <div class="text-end">
                            <span class="badge badge-primary fs-6"><?php echo ucfirst($job['job_type']); ?></span>
                            <?php if ($isExpired): ?>
                                <span class="badge badge-danger fs-6">Expired</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="d-flex flex-wrap gap-3 mb-4">
                        <span class="text-muted">
                            <i class="bi bi-geo-alt"></i> <?php echo escape($job['location']); ?>
                        </span>
                        <?php if ($job['salary']): ?>
                            <span class="text-muted">
                                <i class="bi bi-cash"></i> <?php echo escape($job['salary']); ?>
                            </span>
                        <?php endif; ?>
                        <span class="text-muted">
                            <i class="bi bi-calendar"></i> Deadline: <?php echo date('d M Y', strtotime($job['deadline'])); ?>
                        </span>
                        <span class="text-muted">
                            <i class="bi bi-clock"></i> Posted: <?php echo timeAgo($job['created_at']); ?>
                        </span>
                    </div>
                    
                    <div class="mb-4">
                        <h6 class="fw-bold">Required Skills</h6>
                        <div class="d-flex flex-wrap gap-2">
                            <?php 
                            $skills = explode(',', $job['skills_required'] ?? '');
                            foreach ($skills as $skill):
                                $skill = trim($skill);
                                if ($skill):
                            ?>
                                <span class="badge badge-primary"><?php echo escape($skill); ?></span>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Job Description -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-file-text"></i> Job Description</h5>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <?php echo nl2br(escape($job['description'])); ?>
                    </div>
                    
                    <?php if ($job['department']): ?>
                        <div class="mb-3">
                            <h6 class="fw-bold">Department</h6>
                            <p><?php echo escape($job['department']); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Company Info -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-building"></i> About the Company</h5>
                </div>
                <div class="card-body">
                    <h6><?php echo escape($job['company_name']); ?></h6>
                    <?php if ($job['company_about']): ?>
                        <p class="text-muted"><?php echo escape($job['company_about']); ?></p>
                    <?php endif; ?>
                    <?php if ($job['website']): ?>
                        <a href="<?php echo escape($job['website']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-globe"></i> Visit Website
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <!-- Application Card -->
            <div class="card sticky-top" style="top: 90px;">
                <div class="card-header">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-send"></i> Apply Now</h5>
                </div>
                <div class="card-body">
                    <?php if (!isLoggedIn()): ?>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> Please <a href="<?php echo SITE_URL; ?>/login.php">login</a> or 
                            <a href="<?php echo SITE_URL; ?>/register.php?role=student">register as a student</a> to apply.
                        </div>
                    <?php elseif (!isStudent()): ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i> Only students can apply for jobs.
                        </div>
                    <?php elseif ($isExpired): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-calendar-x"></i> This job has expired and is no longer accepting applications.
                        </div>
                    <?php elseif ($hasApplied): ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle"></i> You have already applied for this position.
                            <br>
                            <small>Check your dashboard for application status.</small>
                        </div>
                    <?php else: ?>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="apply" value="1">
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Upload Resume/CV *</label>
                                <input type="file" name="resume" class="form-control" accept=".pdf,.doc,.docx" required>
                                <small class="text-muted">PDF, DOC, DOCX (Max 5MB)</small>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Cover Note</label>
                                <textarea name="cover_note" class="form-control" rows="5" 
                                          placeholder="Tell us why you're a great fit for this position..."></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-send"></i> Submit Application
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Job Overview Card -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-info-circle"></i> Job Overview</h5>
                </div>
                <div class="card-body">
                    <div class="mb-2">
                        <strong>Job Type:</strong> <?php echo ucfirst($job['job_type']); ?>
                    </div>
                    <div class="mb-2">
                        <strong>Location:</strong> <?php echo escape($job['location']); ?>
                    </div>
                    <?php if ($job['department']): ?>
                        <div class="mb-2">
                            <strong>Department:</strong> <?php echo escape($job['department']); ?>
                        </div>
                    <?php endif; ?>
                    <div class="mb-2">
                        <strong>Salary:</strong> <?php echo escape($job['salary'] ?: 'Negotiable'); ?>
                    </div>
                    <div class="mb-2">
                        <strong>Application Deadline:</strong> <?php echo date('d M Y', strtotime($job['deadline'])); ?>
                    </div>
                    <div class="mb-2">
                        <strong>Posted:</strong> <?php echo timeAgo($job['created_at']); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>