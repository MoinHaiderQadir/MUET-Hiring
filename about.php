<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'About Us';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8 mx-auto text-center">
            <h1 class="fw-bold mb-4">About MUET Hire</h1>
            <p class="lead text-muted">Connecting MUET students with top employers through smart technology</p>
        </div>
    </div>
    
    <div class="row mt-5">
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-body text-center p-4">
                    <i class="bi bi-eye" style="font-size: 3rem; color: var(--primary);"></i>
                    <h4 class="mt-3">Our Mission</h4>
                    <p class="text-muted">To bridge the gap between talented students and employers by providing a smart, efficient, and user-friendly job portal.</p>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-body text-center p-4">
                    <i class="bi bi-robot" style="font-size: 3rem; color: var(--primary);"></i>
                    <h4 class="mt-3">AI-Powered Matching</h4>
                    <p class="text-muted">Our intelligent system analyzes resumes and matches candidates with the perfect opportunities based on their skills.</p>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-body text-center p-4">
                    <i class="bi bi-shield-check" style="font-size: 3rem; color: var(--primary);"></i>
                    <h4 class="mt-3">Secure & Reliable</h4>
                    <p class="text-muted">Your data is protected with industry-standard security measures and encryption.</p>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-body text-center p-4">
                    <i class="bi bi-graph-up" style="font-size: 3rem; color: var(--primary);"></i>
                    <h4 class="mt-3">Career Growth</h4>
                    <p class="text-muted">Join thousands of students who have found their dream jobs through our platform.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>