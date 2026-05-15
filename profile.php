<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();

$db = getDB();
$userId = currentUserId();

// Get user data
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Get role-specific profile
if (isStudent()) {
    $stmt = $db->prepare("SELECT * FROM student_profiles WHERE user_id = ?");
    $stmt->execute([$userId]);
    $profile = $stmt->fetch();
} else {
    $stmt = $db->prepare("SELECT * FROM employer_profiles WHERE user_id = ?");
    $stmt->execute([$userId]);
    $profile = $stmt->fetch();
}

$pageTitle = 'My Profile';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0 fw-bold"><i class="bi bi-person-circle"></i> My Profile</h4>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-sm-3">
                            <strong>Full Name:</strong>
                        </div>
                        <div class="col-sm-9">
                            <?php echo escape($user['full_name']); ?>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-sm-3">
                            <strong>Email:</strong>
                        </div>
                        <div class="col-sm-9">
                            <?php echo escape($user['email']); ?>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-sm-3">
                            <strong>Phone:</strong>
                        </div>
                        <div class="col-sm-9">
                            <?php echo escape($user['phone'] ?: 'Not provided'); ?>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-sm-3">
                            <strong>Role:</strong>
                        </div>
                        <div class="col-sm-9">
                            <span class="badge bg-primary"><?php echo ucfirst($user['role']); ?></span>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-sm-3">
                            <strong>Member Since:</strong>
                        </div>
                        <div class="col-sm-9">
                            <?php echo date('d M Y', strtotime($user['created_at'])); ?>
                        </div>
                    </div>
                    
                    <?php if (isStudent() && $profile): ?>
                        <hr>
                        <h5 class="fw-bold mb-3">Student Information</h5>
                        <div class="row mb-3">
                            <div class="col-sm-3"><strong>University:</strong></div>
                            <div class="col-sm-9"><?php echo escape($profile['university'] ?: 'Not provided'); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-sm-3"><strong>Degree:</strong></div>
                            <div class="col-sm-9"><?php echo escape($profile['degree'] ?: 'Not provided'); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-sm-3"><strong>Graduation Year:</strong></div>
                            <div class="col-sm-9"><?php echo escape($profile['graduation_year'] ?: 'Not provided'); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-sm-3"><strong>Skills:</strong></div>
                            <div class="col-sm-9"><?php echo escape($profile['skills'] ?: 'Not provided'); ?></div>
                        </div>
                    <?php elseif (isEmployer() && $profile): ?>
                        <hr>
                        <h5 class="fw-bold mb-3">Company Information</h5>
                        <div class="row mb-3">
                            <div class="col-sm-3"><strong>Company Name:</strong></div>
                            <div class="col-sm-9"><?php echo escape($profile['company_name']); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-sm-3"><strong>Industry:</strong></div>
                            <div class="col-sm-9"><?php echo escape($profile['industry'] ?: 'Not provided'); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-sm-3"><strong>Website:</strong></div>
                            <div class="col-sm-9"><?php echo escape($profile['website'] ?: 'Not provided'); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-sm-3"><strong>Address:</strong></div>
                            <div class="col-sm-9"><?php echo escape($profile['address'] ?: 'Not provided'); ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>