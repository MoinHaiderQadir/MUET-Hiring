<?php
// =====================================================
// MUET HIRE - Browse Jobs with Search & Filters
// =====================================================

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

$db = getDB();

// Get filter parameters
$search = $_GET['search'] ?? '';
$job_type = $_GET['job_type'] ?? '';
$location = $_GET['location'] ?? '';

// Build query
$sql = "
    SELECT j.*, ep.company_name 
    FROM jobs j 
    JOIN employer_profiles ep ON ep.user_id = j.employer_id 
    WHERE j.is_active = 1 AND j.deadline >= CURDATE()
";
$params = [];

if (!empty($search)) {
    $sql .= " AND (j.title LIKE ? OR j.description LIKE ? OR j.skills_required LIKE ? OR ep.company_name LIKE ?)";
    $searchParam = "%$search%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam]);
}

if (!empty($job_type)) {
    $sql .= " AND j.job_type = ?";
    $params[] = $job_type;
}

if (!empty($location)) {
    $sql .= " AND j.location LIKE ?";
    $params[] = "%$location%";
}

$sql .= " ORDER BY j.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$pageTitle = 'Browse Jobs';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="row">
        <!-- Sidebar Filters -->
        <div class="col-lg-3 mb-4">
            <div class="sidebar">
                <h5 class="fw-bold mb-3">
                    <i class="bi bi-funnel"></i> Filter Jobs
                </h5>
                <form method="GET" action="">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Search Keywords</label>
                        <input type="text" name="search" class="form-control" 
                               placeholder="Job title, skills, company..." 
                               value="<?php echo escape($search); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Job Type</label>
                        <select name="job_type" class="form-select">
                            <option value="">All Types</option>
                            <option value="full-time" <?php echo $job_type == 'full-time' ? 'selected' : ''; ?>>Full Time</option>
                            <option value="part-time" <?php echo $job_type == 'part-time' ? 'selected' : ''; ?>>Part Time</option>
                            <option value="internship" <?php echo $job_type == 'internship' ? 'selected' : ''; ?>>Internship</option>
                            <option value="contract" <?php echo $job_type == 'contract' ? 'selected' : ''; ?>>Contract</option>
                            <option value="remote" <?php echo $job_type == 'remote' ? 'selected' : ''; ?>>Remote</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Location</label>
                        <input type="text" name="location" class="form-control" 
                               placeholder="City or Remote" 
                               value="<?php echo escape($location); ?>">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Apply Filters
                    </button>
                    <?php if ($search || $job_type || $location): ?>
                        <a href="<?php echo SITE_URL; ?>/jobs.php" class="btn btn-link w-100 mt-2">
                            <i class="bi bi-x-circle"></i> Clear Filters
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        
        <!-- Job Listings -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold">
                    <?php echo count($jobs); ?> Jobs Found
                </h4>
                <span class="text-muted">
                    <i class="bi bi-clock"></i> Latest opportunities
                </span>
            </div>
            
            <?php if (empty($jobs)): ?>
                <div class="alert alert-info text-center py-5">
                    <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                    <h5 class="mt-3">No jobs found</h5>
                    <p>Try adjusting your search filters or check back later for new opportunities.</p>
                </div>
            <?php else: ?>
                <?php foreach ($jobs as $job): ?>
                    <div class="job-card">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="d-flex gap-3">
                                    <div class="job-company-logo" style="width: 50px; height: 50px; font-size: 1.2rem;">
                                        <?php echo strtoupper(substr($job['company_name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <h5 class="fw-bold mb-1">
                                            <a href="<?php echo SITE_URL; ?>/job-details.php?id=<?php echo $job['id']; ?>" 
                                               class="text-dark text-decoration-none">
                                                <?php echo escape($job['title']); ?>
                                            </a>
                                        </h5>
                                        <p class="text-muted small mb-2">
                                            <i class="bi bi-building"></i> <?php echo escape($job['company_name']); ?>
                                        </p>
                                        <div class="d-flex flex-wrap gap-2 mb-2">
                                            <span class="badge badge-primary">
                                                <i class="bi bi-briefcase"></i> <?php echo ucfirst($job['job_type']); ?>
                                            </span>
                                            <span class="badge badge-secondary">
                                                <i class="bi bi-geo-alt"></i> <?php echo escape($job['location']); ?>
                                            </span>
                                            <?php if ($job['salary']): ?>
                                                <span class="badge badge-success">
                                                    <i class="bi bi-cash"></i> <?php echo escape($job['salary']); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="small text-muted mb-0">
                                            <?php echo substr(escape($job['description']), 0, 150) . '...'; ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                                <div class="small text-muted mb-2">
                                    <i class="bi bi-calendar"></i> Deadline: <?php echo date('d M Y', strtotime($job['deadline'])); ?>
                                </div>
                                <div class="small text-muted mb-3">
                                    <i class="bi bi-clock"></i> Posted: <?php echo timeAgo($job['created_at']); ?>
                                </div>
                                <a href="<?php echo SITE_URL; ?>/job-details.php?id=<?php echo $job['id']; ?>" 
                                   class="btn btn-primary btn-sm">
                                    View Details <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>