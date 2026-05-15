<?php
// =====================================================
// MUET HIRE - Employer Company Profile
// =====================================================

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('employer');

$db = getDB();
$userId = currentUserId();

// Get current data
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$stmt = $db->prepare("SELECT * FROM employer_profiles WHERE user_id = ?");
$stmt->execute([$userId]);
$profile = $stmt->fetch();

$success = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $company_name = trim($_POST['company_name'] ?? '');
        $industry = trim($_POST['industry'] ?? '');
        $website = trim($_POST['website'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $about = trim($_POST['about'] ?? '');
        
        if (strlen($full_name) < 3) {
            $errors['full_name'] = 'Full name must be at least 3 characters.';
        }
        
        if (strlen($company_name) < 2) {
            $errors['company_name'] = 'Company name is required.';
        }
        
        if (empty($errors)) {
            $db->beginTransaction();
            try {
                $stmt = $db->prepare("UPDATE users SET full_name = ?, phone = ? WHERE id = ?");
                $stmt->execute([$full_name, $phone, $userId]);
                
                $stmt = $db->prepare("
                    UPDATE employer_profiles 
                    SET company_name = ?, industry = ?, website = ?, address = ?, about = ?
                    WHERE user_id = ?
                ");
                $stmt->execute([$company_name, $industry, $website, $address, $about, $userId]);
                
                $db->commit();
                $_SESSION['user_name'] = $full_name;
                $success = 'Profile updated successfully!';
                
                // Refresh data
                $user['full_name'] = $full_name;
                $user['phone'] = $phone;
                $profile['company_name'] = $company_name;
                $profile['industry'] = $industry;
                $profile['website'] = $website;
                $profile['address'] = $address;
                $profile['about'] = $about;
                
            } catch (Exception $e) {
                $db->rollBack();
                $errors['general'] = 'Update failed. Please try again.';
            }
        }
    }
}

$pageTitle = 'Company Profile';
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
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/employer/applications.php">
                            <i class="bi bi-people"></i> All Applications
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="<?php echo SITE_URL; ?>/employer/profile.php">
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
            <h2 class="fw-bold mb-4">
                <i class="bi bi-building-gear"></i> Company Profile
            </h2>
            
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle"></i> <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="row">
                <div class="col-lg-8">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0 fw-bold">Profile Information</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="update_profile" value="1">
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">Full Name *</label>
                                        <input type="text" name="full_name" class="form-control <?php echo isset($errors['full_name']) ? 'is-invalid' : ''; ?>" 
                                               value="<?php echo escape($user['full_name']); ?>" required>
                                        <?php if (isset($errors['full_name'])): ?>
                                            <div class="invalid-feedback"><?php echo $errors['full_name']; ?></div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">Phone Number</label>
                                        <input type="tel" name="phone" class="form-control" 
                                               value="<?php echo escape($user['phone']); ?>">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Email Address</label>
                                    <input type="email" class="form-control" value="<?php echo escape($user['email']); ?>" readonly disabled>
                                    <small class="text-muted">Email cannot be changed</small>
                                </div>
                                
                                <hr>
                                
                                <h6 class="fw-bold mb-3">Company Information</h6>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">Company Name *</label>
                                        <input type="text" name="company_name" class="form-control <?php echo isset($errors['company_name']) ? 'is-invalid' : ''; ?>" 
                                               value="<?php echo escape($profile['company_name']); ?>" required>
                                        <?php if (isset($errors['company_name'])): ?>
                                            <div class="invalid-feedback"><?php echo $errors['company_name']; ?></div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">Industry</label>
                                        <input type="text" name="industry" class="form-control" 
                                               value="<?php echo escape($profile['industry']); ?>" 
                                               placeholder="e.g., Information Technology">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Website</label>
                                    <input type="url" name="website" class="form-control" 
                                           value="<?php echo escape($profile['website']); ?>" 
                                           placeholder="https://yourcompany.com">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Company Address</label>
                                    <input type="text" name="address" class="form-control" 
                                           value="<?php echo escape($profile['address']); ?>" 
                                           placeholder="City, Country">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">About Company</label>
                                    <textarea name="about" class="form-control" rows="5" 
                                              placeholder="Tell candidates about your company culture, mission, and values..."><?php echo escape($profile['about']); ?></textarea>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save"></i> Save Changes
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="card mb-4">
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
                            <a href="<?php echo SITE_URL; ?>/logout.php" class="btn btn-danger btn-sm w-100">
                                <i class="bi bi-box-arrow-right"></i> Logout
                            </a>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0 fw-bold">Quick Stats</h5>
                        </div>
                        <div class="card-body">
                            <?php
                            $stmt = $db->prepare("SELECT COUNT(*) FROM jobs WHERE employer_id = ?");
                            $stmt->execute([$userId]);
                            $jobCount = $stmt->fetchColumn();
                            
                            $stmt = $db->prepare("
                                SELECT COUNT(*) FROM applications a 
                                JOIN jobs j ON j.id = a.job_id 
                                WHERE j.employer_id = ?
                            ");
                            $stmt->execute([$userId]);
                            $appCount = $stmt->fetchColumn();
                            ?>
                            <div class="mb-2">
                                <strong>Total Jobs Posted:</strong> <?php echo $jobCount; ?>
                            </div>
                            <div class="mb-2">
                                <strong>Total Applications:</strong> <?php echo $appCount; ?>
                            </div>
                            <hr>
                            <a href="<?php echo SITE_URL; ?>/employer/post-job.php" class="btn btn-outline-primary btn-sm w-100">
                                <i class="bi bi-plus-circle"></i> Post New Job
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>