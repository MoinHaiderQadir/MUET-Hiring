<?php
// =====================================================
// MUET HIRE - Home Page
// =====================================================

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$db = getDB();

// Get statistics
$totalJobs = getTotalJobs();
$totalEmployers = getTotalEmployers();
$totalStudents = getTotalStudents();
$totalApplications = getTotalApplications();

// Get latest jobs
$stmt = $db->prepare("
    SELECT j.*, ep.company_name 
    FROM jobs j 
    JOIN employer_profiles ep ON ep.user_id = j.employer_id 
    WHERE j.is_active = 1 AND j.deadline >= CURDATE() 
    ORDER BY j.created_at DESC 
    LIMIT 6
");
$stmt->execute();
$latestJobs = $stmt->fetchAll();

$pageTitle = 'Home';
include __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7 mb-4 mb-lg-0">
                <h1 class="animate-fadeInUp">
                    Find Your Dream <span>Job or Internship</span>
                </h1>
                <p class="lead animate-fadeInUp" style="animation-delay: 0.1s;">
                    MUET Hire connects talented students with top employers. 
                    Smart matching, AI-powered resume analysis, and seamless application tracking.
                </p>
                <div class="d-flex gap-3 flex-wrap animate-fadeInUp" style="animation-delay: 0.2s;">
                    <a href="<?php echo SITE_URL; ?>/jobs.php" class="btn btn-primary btn-lg">
                        <i class="bi bi-search"></i> Browse Jobs
                    </a>
                    <?php if (!isLoggedIn()): ?>
                        <a href="<?php echo SITE_URL; ?>/register.php" class="btn btn-outline-light btn-lg">
                            <i class="bi bi-person-plus"></i> Get Started
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-5 text-center animate-fadeInUp" style="animation-delay: 0.15s;">
                <div class="bg-white p-4 rounded-4 shadow-lg">
                    <i class="bi bi-robot" style="font-size: 3rem; color: var(--primary);"></i>
                    <h4 class="mt-3">AI-Powered Matching</h4>
                    <p class="text-muted">Get personalized job recommendations based on your skills</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Stats Section -->
<section class="py-5 bg-white">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-3 col-6">
                <div class="stat-card text-center">
                    <div class="stat-icon mx-auto mb-3">
                        <i class="bi bi-briefcase-fill"></i>
                    </div>
                    <div class="stat-value"><?php echo number_format($totalJobs); ?></div>
                    <div class="stat-label">Active Jobs</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card text-center">
                    <div class="stat-icon mx-auto mb-3">
                        <i class="bi bi-building"></i>
                    </div>
                    <div class="stat-value"><?php echo number_format($totalEmployers); ?></div>
                    <div class="stat-label">Employers</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card text-center">
                    <div class="stat-icon mx-auto mb-3">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div class="stat-value"><?php echo number_format($totalStudents); ?></div>
                    <div class="stat-label">Students</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card text-center">
                    <div class="stat-icon mx-auto mb-3">
                        <i class="bi bi-send-check"></i>
                    </div>
                    <div class="stat-value"><?php echo number_format($totalApplications); ?></div>
                    <div class="stat-label">Applications</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Latest Jobs Section -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold">Latest Opportunities</h2>
            <p class="text-muted">Discover the newest jobs and internships from top companies</p>
        </div>
        
        <div class="row">
            <?php if (empty($latestJobs)): ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <i class="bi bi-info-circle"></i> No jobs available at the moment. Please check back later.
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($latestJobs as $job): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="job-card h-100">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="job-company-logo">
                                    <?php echo strtoupper(substr($job['company_name'], 0, 1)); ?>
                                </div>
                                <span class="badge badge-primary"><?php echo ucfirst($job['job_type']); ?></span>
                            </div>
                            <h5 class="fw-bold mb-2"><?php echo escape($job['title']); ?></h5>
                            <p class="text-muted small mb-2">
                                <i class="bi bi-building"></i> <?php echo escape($job['company_name']); ?>
                            </p>
                            <p class="text-muted small mb-2">
                                <i class="bi bi-geo-alt"></i> <?php echo escape($job['location']); ?>
                            </p>
                            <p class="text-muted small mb-3">
                                <i class="bi bi-cash"></i> <?php echo escape($job['salary'] ?: 'Negotiable'); ?>
                            </p>
                            <p class="small text-muted mb-3">
                                <?php echo substr(escape($job['description']), 0, 100) . '...'; ?>
                            </p>
                            <div class="d-flex gap-2">
                                <a href="<?php echo SITE_URL; ?>/job-details.php?id=<?php echo $job['id']; ?>" 
                                   class="btn btn-primary btn-sm flex-grow-1">
                                    <i class="bi bi-eye"></i> View Details
                                </a>
                                <?php if (isStudent()): ?>
                                    <a href="<?php echo SITE_URL; ?>/job-details.php?id=<?php echo $job['id']; ?>#apply" 
                                       class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-send"></i> Apply
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <div class="text-center mt-4">
            <a href="<?php echo SITE_URL; ?>/jobs.php" class="btn btn-outline-primary btn-lg">
                View All Jobs <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>
</section>

<!-- How It Works Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold">How It Works</h2>
            <p class="text-muted">Simple steps to start your career journey</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4 text-center">
                <div class="bg-white p-4 rounded-4 shadow-sm">
                    <div class="stat-icon mx-auto mb-3" style="width: 70px; height: 70px;">
                        <i class="bi bi-person-plus" style="font-size: 2rem;"></i>
                    </div>
                    <h5 class="fw-bold">1. Create Account</h5>
                    <p class="text-muted">Sign up as a student or employer in just 2 minutes</p>
                </div>
            </div>
            <div class="col-md-4 text-center">
                <div class="bg-white p-4 rounded-4 shadow-sm">
                    <div class="stat-icon mx-auto mb-3" style="width: 70px; height: 70px;">
                        <i class="bi bi-search" style="font-size: 2rem;"></i>
                    </div>
                    <h5 class="fw-bold">2. Find Opportunities</h5>
                    <p class="text-muted">Search and filter jobs that match your skills</p>
                </div>
            </div>
            <div class="col-md-4 text-center">
                <div class="bg-white p-4 rounded-4 shadow-sm">
                    <div class="stat-icon mx-auto mb-3" style="width: 70px; height: 70px;">
                        <i class="bi bi-send-check" style="font-size: 2rem;"></i>
                    </div>
                    <h5 class="fw-bold">3. Apply & Get Hired</h5>
                    <p class="text-muted">Submit applications and track your status</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-5" style="background: linear-gradient(135deg, var(--primary), var(--secondary));">
    <div class="container text-center text-white">
        <h2 class="fw-bold mb-3">Ready to Start Your Journey?</h2>
        <p class="mb-4 opacity-75">Join thousands of students already using MUET Hire</p>
        <?php if (!isLoggedIn()): ?>
            <div class="d-flex gap-3 justify-content-center flex-wrap">
                <a href="<?php echo SITE_URL; ?>/register.php?role=student" class="btn btn-light btn-lg">
                    <i class="bi bi-mortarboard"></i> Register as Student
                </a>
                <a href="<?php echo SITE_URL; ?>/register.php?role=employer" class="btn btn-outline-light btn-lg">
                    <i class="bi bi-building"></i> Register as Employer
                </a>
            </div>
        <?php else: ?>
            <a href="<?php echo SITE_URL; ?>/jobs.php" class="btn btn-light btn-lg">
                <i class="bi bi-search"></i> Explore Jobs Now
            </a>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>