<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Contact Us';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-6 mx-auto text-center mb-5">
            <h1 class="fw-bold">Contact Us</h1>
            <p class="text-muted">Have questions? We're here to help.</p>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card text-center h-100">
                <div class="card-body">
                    <i class="bi bi-geo-alt" style="font-size: 2rem; color: var(--primary);"></i>
                    <h5 class="mt-3">Visit Us</h5>
                    <p class="text-muted">Mehran University of Engineering & Technology<br>Jamshoro, Pakistan</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card text-center h-100">
                <div class="card-body">
                    <i class="bi bi-envelope" style="font-size: 2rem; color: var(--primary);"></i>
                    <h5 class="mt-3">Email Us</h5>
                    <p class="text-muted">info@muethire.com<br>support@muethire.com</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card text-center h-100">
                <div class="card-body">
                    <i class="bi bi-phone" style="font-size: 2rem; color: var(--primary);"></i>
                    <h5 class="mt-3">Call Us</h5>
                    <p class="text-muted">+92 22 123 4567<br>Mon-Fri, 9am-5pm</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row justify-content-center mt-4">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0 fw-bold">Send us a Message</h5>
                </div>
                <div class="card-body">
                    <form>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Name</label>
                                <input type="text" class="form-control" placeholder="Your name">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" placeholder="Your email">
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">Subject</label>
                                <input type="text" class="form-control" placeholder="Subject">
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">Message</label>
                                <textarea rows="5" class="form-control" placeholder="Your message..."></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">Send Message</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>