<?php
// =====================================================
// MUET HIRE - Registration Page
// =====================================================

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('/index.php');
}

$role = $_GET['role'] ?? 'student';
if (!in_array($role, ['student', 'employer'])) {
    $role = 'student';
}

$errors = [];
$formData = [
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'password' => '',
    'confirm_password' => '',
    'company_name' => '',
    'university' => '',
    'degree' => '',
    'graduation_year' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'full_name' => trim($_POST['full_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
        'company_name' => trim($_POST['company_name'] ?? ''),
        'university' => trim($_POST['university'] ?? ''),
        'degree' => trim($_POST['degree'] ?? ''),
        'graduation_year' => trim($_POST['graduation_year'] ?? '')
    ];
    
    $role = $_POST['role'] ?? 'student';
    
    // Validation
    if (strlen($formData['full_name']) < 3) {
        $errors['full_name'] = 'Full name must be at least 3 characters.';
    }
    
    if (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    
    if (strlen($formData['password']) < 6) {
        $errors['password'] = 'Password must be at least 6 characters.';
    }
    
    if ($formData['password'] !== $formData['confirm_password']) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }
    
    if ($role === 'employer' && empty($formData['company_name'])) {
        $errors['company_name'] = 'Company name is required.';
    }
    
    if (empty($errors)) {
        $db = getDB();
        
        // Check if email exists
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$formData['email']]);
        if ($stmt->fetch()) {
            $errors['email'] = 'Email already registered. Please login.';
        } else {
            $db->beginTransaction();
            
            try {
                $hashedPassword = password_hash($formData['password'], PASSWORD_DEFAULT);
                
                // Insert user
                $stmt = $db->prepare("
                    INSERT INTO users (full_name, email, password, role, phone) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $formData['full_name'],
                    $formData['email'],
                    $hashedPassword,
                    $role,
                    $formData['phone']
                ]);
                
                $userId = $db->lastInsertId();
                
                // Insert role-specific profile
                if ($role === 'employer') {
                    $stmt = $db->prepare("
                        INSERT INTO employer_profiles (user_id, company_name) 
                        VALUES (?, ?)
                    ");
                    $stmt->execute([$userId, $formData['company_name']]);
                } else {
                    $stmt = $db->prepare("
                        INSERT INTO student_profiles (user_id, university, degree, graduation_year) 
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $userId,
                        $formData['university'],
                        $formData['degree'],
                        $formData['graduation_year']
                    ]);
                }
                
                // Add welcome notification
                addNotification($userId, 'Welcome to MUET Hire!', 
                    'Thank you for joining our platform. Start exploring opportunities today!');
                
                $db->commit();
                
                // Auto login
                $_SESSION['user_id'] = $userId;
                $_SESSION['user_name'] = $formData['full_name'];
                $_SESSION['user_email'] = $formData['email'];
                $_SESSION['user_role'] = $role;
                
                setFlash('success', 'Registration successful! Welcome to MUET Hire.');
                
                if ($role === 'employer') {
                    redirect('/employer/dashboard.php');
                } else {
                    redirect('/student/dashboard.php');
                }
                
            } catch (Exception $e) {
                $db->rollBack();
                $errors['general'] = 'Registration failed. Please try again.';
            }
        }
    }
}

$pageTitle = 'Register';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-7">
            <div class="card shadow-lg border-0">
                <div class="card-header text-center">
                    <h4 class="mb-0 fw-bold">
                        <i class="bi bi-person-plus"></i> Create Account
                    </h4>
                    <p class="mb-0 small text-muted">Join MUET Hire today</p>
                </div>
                <div class="card-body p-4">
                    <?php if (isset($errors['general'])): ?>
                        <div class="alert alert-danger"><?php echo escape($errors['general']); ?></div>
                    <?php endif; ?>
                    
                    <!-- Role Selection Tabs -->
                    <ul class="nav nav-tabs mb-4">
                        <li class="nav-item flex-grow-1">
                            <a class="nav-link text-center <?php echo $role === 'student' ? 'active' : ''; ?>" 
                               href="?role=student">
                                <i class="bi bi-mortarboard"></i> Student
                            </a>
                        </li>
                        <li class="nav-item flex-grow-1">
                            <a class="nav-link text-center <?php echo $role === 'employer' ? 'active' : ''; ?>" 
                               href="?role=employer">
                                <i class="bi bi-building"></i> Employer
                            </a>
                        </li>
                    </ul>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="role" value="<?php echo $role; ?>">
                        
                        <div class="row">
                            <div class="col-12 mb-3">
                                <label class="form-label fw-semibold">Full Name *</label>
                                <input type="text" name="full_name" class="form-control <?php echo isset($errors['full_name']) ? 'is-invalid' : ''; ?>" 
                                       value="<?php echo escape($formData['full_name']); ?>" required>
                                <?php if (isset($errors['full_name'])): ?>
                                    <div class="invalid-feedback"><?php echo escape($errors['full_name']); ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label class="form-label fw-semibold">Email Address *</label>
                                <input type="email" name="email" class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>" 
                                       value="<?php echo escape($formData['email']); ?>" required>
                                <?php if (isset($errors['email'])): ?>
                                    <div class="invalid-feedback"><?php echo escape($errors['email']); ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label class="form-label fw-semibold">Phone Number</label>
                                <input type="tel" name="phone" class="form-control" 
                                       value="<?php echo escape($formData['phone']); ?>">
                            </div>
                            
                            <?php if ($role === 'employer'): ?>
                                <div class="col-12 mb-3">
                                    <label class="form-label fw-semibold">Company Name *</label>
                                    <input type="text" name="company_name" class="form-control <?php echo isset($errors['company_name']) ? 'is-invalid' : ''; ?>" 
                                           value="<?php echo escape($formData['company_name']); ?>" required>
                                    <?php if (isset($errors['company_name'])): ?>
                                        <div class="invalid-feedback"><?php echo escape($errors['company_name']); ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">University</label>
                                        <input type="text" name="university" class="form-control" 
                                               value="<?php echo escape($formData['university']); ?>" placeholder="e.g., MUET">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">Degree Program</label>
                                        <input type="text" name="degree" class="form-control" 
                                               value="<?php echo escape($formData['degree']); ?>" placeholder="e.g., BS CS">
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label fw-semibold">Graduation Year</label>
                                        <input type="number" name="graduation_year" class="form-control" 
                                               value="<?php echo escape($formData['graduation_year']); ?>" placeholder="e.g., 2025">
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Password *</label>
                                <input type="password" name="password" class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>" 
                                       required>
                                <?php if (isset($errors['password'])): ?>
                                    <div class="invalid-feedback"><?php echo escape($errors['password']); ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Confirm Password *</label>
                                <input type="password" name="confirm_password" class="form-control <?php echo isset($errors['confirm_password']) ? 'is-invalid' : ''; ?>" 
                                       required>
                                <?php if (isset($errors['confirm_password'])): ?>
                                    <div class="invalid-feedback"><?php echo escape($errors['confirm_password']); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="bi bi-person-plus"></i> Register
                        </button>
                    </form>
                    
                    <hr class="my-4">
                    
                    <div class="text-center">
                        <p class="mb-0">Already have an account? <a href="<?php echo SITE_URL; ?>/login.php">Login here</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>