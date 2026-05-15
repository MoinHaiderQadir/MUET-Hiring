<?php
// =====================================================
// MUET HIRE - Student Profile Settings
// =====================================================

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('student');

$db = getDB();
$userId = currentUserId();

// Get current data
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$stmt = $db->prepare("SELECT * FROM student_profiles WHERE user_id = ?");
$stmt->execute([$userId]);
$profile = $stmt->fetch();

$success = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $university = trim($_POST['university'] ?? '');
        $degree = trim($_POST['degree'] ?? '');
        $graduation_year = trim($_POST['graduation_year'] ?? '');
        $skills = trim($_POST['skills'] ?? '');
        $linkedin_url = trim($_POST['linkedin_url'] ?? '');
        
        if (strlen($full_name) < 3) {
            $errors['full_name'] = 'Full name must be at least 3 characters.';
        }
        
        if (empty($errors)) {
            $db->beginTransaction();
            try {
                $stmt = $db->prepare("UPDATE users SET full_name = ?, phone = ? WHERE id = ?");
                $stmt->execute([$full_name, $phone, $userId]);
                
                $stmt = $db->prepare("
                    UPDATE student_profiles 
                    SET university = ?, degree = ?, graduation_year = ?, skills = ?, linkedin_url = ?
                    WHERE user_id = ?
                ");
                $stmt->execute([$university, $degree, $graduation_year, $skills, $linkedin_url, $userId]);
                
                $db->commit();
                $_SESSION['user_name'] = $full_name;
                $success = 'Profile updated successfully!';
                
                // Refresh data
                $user['full_name'] = $full_name;
                $user['phone'] = $phone;
                $profile['university'] = $university;
                $profile['degree'] = $degree;
                $profile['graduation_year'] = $graduation_year;
                $profile['skills'] = $skills;
                $profile['linkedin_url'] = $linkedin_url;
                
            } catch (Exception $e) {
                $db->rollBack();
                $errors['general'] = 'Update failed. Please try again.';
            }
        }
    }
    
    // Handle resume upload
    if (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadFile($_FILES['resume'], RESUME_PATH, ['pdf', 'doc', 'docx'], 5242880);
        
        if ($uploadResult['success']) {
            $stmt = $db->prepare("UPDATE student_profiles SET resume_path = ? WHERE user_id = ?");
            $stmt->execute([$uploadResult['filename'], $userId]);
            $success = 'Resume uploaded successfully!';
            $profile['resume_path'] = $uploadResult['filename'];
        } else {
            $errors['resume'] = $uploadResult['error'];
        }
    }
}

$pageTitle = 'Profile Settings';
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
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/student/applications.php">
                            <i class="bi bi-send"></i> My Applications
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="<?php echo SITE_URL; ?>/student/profile.php">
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
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-md-9 col-lg-10 p-4">
            <h2 class="fw-bold mb-4">Profile Settings</h2>
            
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle"></i> <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="row">
                <div class="col-lg-6">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0 fw-bold">Personal Information</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="update_profile" value="1">
                                
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Full Name *</label>
                                    <input type="text" name="full_name" class="form-control <?php echo isset($errors['full_name']) ? 'is-invalid' : ''; ?>" 
                                           value="<?php echo escape($user['full_name']); ?>" required>
                                    <?php if (isset($errors['full_name'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['full_name']; ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Email Address</label>
                                    <input type="email" class="form-control" value="<?php echo escape($user['email']); ?>" readonly disabled>
                                    <small class="text-muted">Email cannot be changed</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Phone Number</label>
                                    <input type="tel" name="phone" class="form-control" 
                                           value="<?php echo escape($user['phone']); ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">University</label>
                                    <input type="text" name="university" class="form-control" 
                                           value="<?php echo escape($profile['university']); ?>">
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">Degree Program</label>
                                        <input type="text" name="degree" class="form-control" 
                                               value="<?php echo escape($profile['degree']); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">Graduation Year</label>
                                        <input type="number" name="graduation_year" class="form-control" 
                                               value="<?php echo escape($profile['graduation_year']); ?>">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Skills (comma separated)</label>
                                    <textarea name="skills" class="form-control" rows="3" 
                                              placeholder="e.g., PHP, MySQL, JavaScript, Bootstrap"><?php echo escape($profile['skills']); ?></textarea>
                                    <small class="text-muted">Add your technical and soft skills to get better job matches</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">LinkedIn Profile URL</label>
                                    <input type="url" name="linkedin_url" class="form-control" 
                                           value="<?php echo escape($profile['linkedin_url']); ?>" 
                                           placeholder="https://linkedin.com/in/username">
                                </div>
                                
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save"></i> Save Changes
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0 fw-bold">Resume/CV</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Upload Resume</label>
                                    <input type="file" name="resume" class="form-control" accept=".pdf,.doc,.docx">
                                    <small class="text-muted">PDF, DOC, DOCX (Max 5MB)</small>
                                    <?php if (isset($errors['resume'])): ?>
                                        <div class="text-danger small mt-1"><?php echo $errors['resume']; ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($profile['resume_path']): ?>
                                    <div class="alert alert-success">
                                        <i class="bi bi-file-pdf"></i> Current Resume: 
                                        <strong><?php echo basename($profile['resume_path']); ?></strong>
                                        <br>
                                        <a href="<?php echo SITE_URL; ?>/uploads/resumes/<?php echo $profile['resume_path']; ?>" 
                                           class="btn btn-sm btn-outline-primary mt-2" download>
                                            <i class="bi bi-download"></i> Download Current Resume
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-warning">
                                        <i class="bi bi-exclamation-triangle"></i> No resume uploaded yet.
                                    </div>
                                <?php endif; ?>
                                
                                <button type="submit" class="btn btn-outline-primary">
                                    <i class="bi bi-cloud-upload"></i> Upload Resume
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0 fw-bold">Account Information</h5>
                        </div>
                        <div class="card-body">
                            <p><strong>Member since:</strong> <?php echo date('d M Y', strtotime($user['created_at'])); ?></p>
                            <p><strong>Account status:</strong> 
                                <?php if ($user['is_banned']): ?>
                                    <span class="badge bg-danger">Banned</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Active</span>
                                <?php endif; ?>
                            </p>
                            <hr>
                            <a href="<?php echo SITE_URL; ?>/logout.php" class="btn btn-danger btn-sm">
                                <i class="bi bi-box-arrow-right"></i> Logout
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>