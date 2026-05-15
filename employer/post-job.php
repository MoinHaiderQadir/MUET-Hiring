<?php
// =====================================================
// MUET HIRE - Post New Job
// =====================================================

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('employer');

$db = getDB();
$userId = currentUserId();

// Get company name
$stmt = $db->prepare("SELECT company_name FROM employer_profiles WHERE user_id = ?");
$stmt->execute([$userId]);
$company = $stmt->fetch();

$errors = [];
$formData = [
    'title' => '',
    'department' => '',
    'job_type' => '',
    'location' => '',
    'salary' => '',
    'skills_required' => '',
    'description' => '',
    'deadline' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFToken($_POST['csrf_token']);
    
    $formData = [
        'title' => trim($_POST['title'] ?? ''),
        'department' => trim($_POST['department'] ?? ''),
        'job_type' => $_POST['job_type'] ?? '',
        'location' => trim($_POST['location'] ?? ''),
        'salary' => trim($_POST['salary'] ?? ''),
        'skills_required' => trim($_POST['skills_required'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'deadline' => $_POST['deadline'] ?? ''
    ];
    
    // Validation
    if (strlen($formData['title']) < 3) {
        $errors['title'] = 'Job title must be at least 3 characters.';
    }
    
    if (!in_array($formData['job_type'], ['full-time', 'part-time', 'internship', 'contract', 'remote'])) {
        $errors['job_type'] = 'Please select a valid job type.';
    }
    
    if (strlen($formData['description']) < 30) {
        $errors['description'] = 'Description must be at least 30 characters.';
    }
    
    if (empty($formData['deadline']) || strtotime($formData['deadline']) < time()) {
        $errors['deadline'] = 'Please select a future deadline date.';
    }
    
    if (empty($errors)) {
        $stmt = $db->prepare("
            INSERT INTO jobs (employer_id, title, department, job_type, location, salary, skills_required, description, deadline) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $userId,
            $formData['title'],
            $formData['department'],
            $formData['job_type'],
            $formData['location'],
            $formData['salary'],
            $formData['skills_required'],
            $formData['description'],
            $formData['deadline']
        ]);
        
        $jobId = $db->lastInsertId();
        
        setFlash('success', 'Job posted successfully! Candidates can now apply.');
        redirect('/employer/my-jobs.php');
    }
}

$pageTitle = 'Post New Job';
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
                        <a class="nav-link active" href="<?php echo SITE_URL; ?>/employer/post-job.php">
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
                    <i class="bi bi-plus-circle"></i> Post New Job
                </h2>
                <a href="<?php echo SITE_URL; ?>/employer/my-jobs.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Jobs
                </a>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0 fw-bold">Job Details</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label fw-semibold">Job Title *</label>
                                <input type="text" name="title" class="form-control <?php echo isset($errors['title']) ? 'is-invalid' : ''; ?>" 
                                       value="<?php echo escape($formData['title']); ?>" placeholder="e.g., Senior PHP Developer" required>
                                <?php if (isset($errors['title'])): ?>
                                    <div class="invalid-feedback"><?php echo $errors['title']; ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-semibold">Department</label>
                                <input type="text" name="department" class="form-control" 
                                       value="<?php echo escape($formData['department']); ?>" placeholder="e.g., Engineering">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-semibold">Job Type *</label>
                                <select name="job_type" class="form-select <?php echo isset($errors['job_type']) ? 'is-invalid' : ''; ?>" required>
                                    <option value="">Select Type</option>
                                    <option value="full-time" <?php echo $formData['job_type'] == 'full-time' ? 'selected' : ''; ?>>Full Time</option>
                                    <option value="part-time" <?php echo $formData['job_type'] == 'part-time' ? 'selected' : ''; ?>>Part Time</option>
                                    <option value="internship" <?php echo $formData['job_type'] == 'internship' ? 'selected' : ''; ?>>Internship</option>
                                    <option value="contract" <?php echo $formData['job_type'] == 'contract' ? 'selected' : ''; ?>>Contract</option>
                                    <option value="remote" <?php echo $formData['job_type'] == 'remote' ? 'selected' : ''; ?>>Remote</option>
                                </select>
                                <?php if (isset($errors['job_type'])): ?>
                                    <div class="invalid-feedback"><?php echo $errors['job_type']; ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-semibold">Location</label>
                                <input type="text" name="location" class="form-control" 
                                       value="<?php echo escape($formData['location']); ?>" placeholder="e.g., Karachi, Remote">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-semibold">Salary Range</label>
                                <input type="text" name="salary" class="form-control" 
                                       value="<?php echo escape($formData['salary']); ?>" placeholder="e.g., PKR 50,000 - 80,000">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Skills Required</label>
                            <input type="text" name="skills_required" class="form-control" 
                                   value="<?php echo escape($formData['skills_required']); ?>" 
                                   placeholder="e.g., PHP, MySQL, JavaScript, Laravel (comma separated)">
                            <small class="text-muted">Separate skills with commas for better AI matching</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Job Description *</label>
                            <textarea name="description" class="form-control <?php echo isset($errors['description']) ? 'is-invalid' : ''; ?>" 
                                      rows="8" placeholder="Describe the role, responsibilities, requirements, benefits..." required><?php echo escape($formData['description']); ?></textarea>
                            <?php if (isset($errors['description'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['description']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Application Deadline *</label>
                                <input type="date" name="deadline" class="form-control <?php echo isset($errors['deadline']) ? 'is-invalid' : ''; ?>" 
                                       value="<?php echo escape($formData['deadline']); ?>" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                                <?php if (isset($errors['deadline'])): ?>
                                    <div class="invalid-feedback"><?php echo $errors['deadline']; ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save"></i> Post Job
                            </button>
                            <a href="<?php echo SITE_URL; ?>/employer/my-jobs.php" class="btn btn-secondary">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0 fw-bold">
                        <i class="bi bi-lightbulb"></i> Tips for Better Results
                    </h5>
                </div>
                <div class="card-body">
                    <ul class="mb-0">
                        <li>Use a clear and specific job title</li>
                        <li>List required skills separated by commas for better AI matching</li>
                        <li>Include salary range to attract more qualified candidates</li>
                        <li>Be detailed about responsibilities and requirements</li>
                        <li>Set a reasonable deadline (at least 2-4 weeks)</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>