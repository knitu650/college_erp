<?php $this->setLayout('guest'); ?>

<?php $this->section('content'); ?>
<div class="min-vh-100">
    <!-- Hero Section -->
    <section class="hero-section bg-gradient-primary text-white py-5">
        <div class="container">
            <div class="row align-items-center min-vh-100">
                <div class="col-lg-6">
                    <div class="hero-content animated fadeInUp">
                        <h1 class="display-3 fw-bold mb-4">
                            Welcome to<br>
                            <span class="text-gradient"><?= config('app.name') ?></span>
                        </h1>
                        <p class="lead mb-4">
                            A comprehensive Education Management System designed to streamline 
                            college operations and enhance the learning experience for students, 
                            faculty, and administrators.
                        </p>
                        <div class="d-flex gap-3 mb-4">
                            <a href="/auth/login" class="btn btn-light btn-lg px-4">
                                <i class="fas fa-sign-in-alt me-2"></i>Login
                            </a>
                            <a href="/auth/register" class="btn btn-outline-light btn-lg px-4">
                                <i class="fas fa-user-plus me-2"></i>Register
                            </a>
                        </div>
                        
                        <!-- Quick Stats -->
                        <div class="row text-center mt-5">
                            <div class="col-3">
                                <div class="stat-item">
                                    <h3 class="fw-bold"><?= number_format($stats['total_students']) ?>+</h3>
                                    <p class="mb-0">Students</p>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="stat-item">
                                    <h3 class="fw-bold"><?= number_format($stats['total_faculty']) ?>+</h3>
                                    <p class="mb-0">Faculty</p>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="stat-item">
                                    <h3 class="fw-bold"><?= number_format($stats['total_courses']) ?>+</h3>
                                    <p class="mb-0">Courses</p>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="stat-item">
                                    <h3 class="fw-bold"><?= $stats['establishment_year'] ?></h3>
                                    <p class="mb-0">Est.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="hero-image text-center animated fadeInRight">
                        <img src="<?= asset('images/college-banner.jpg') ?>" 
                             alt="College Campus" 
                             class="img-fluid rounded-lg shadow-lg">
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Features Section -->
    <section class="features-section py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center mb-5">
                    <h2 class="display-5 fw-bold mb-3">Comprehensive ERP Solution</h2>
                    <p class="lead text-muted">Everything you need to manage your educational institution</p>
                </div>
            </div>
            
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                                <i class="fas fa-user-graduate fa-lg"></i>
                            </div>
                            <h5 class="fw-bold">Student Management</h5>
                            <p class="text-muted">Complete student lifecycle from admission to graduation with comprehensive profiles and tracking.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                                <i class="fas fa-chalkboard-teacher fa-lg"></i>
                            </div>
                            <h5 class="fw-bold">Faculty Management</h5>
                            <p class="text-muted">Manage teaching and non-teaching staff with role-based access and performance tracking.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon bg-info text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                                <i class="fas fa-calendar-check fa-lg"></i>
                            </div>
                            <h5 class="fw-bold">Attendance System</h5>
                            <p class="text-muted">Real-time attendance tracking with biometric integration and automated reporting.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon bg-warning text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                                <i class="fas fa-clipboard-list fa-lg"></i>
                            </div>
                            <h5 class="fw-bold">Examination System</h5>
                            <p class="text-muted">Complete exam management from scheduling to result processing and certificate generation.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon bg-danger text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                                <i class="fas fa-money-bill-wave fa-lg"></i>
                            </div>
                            <h5 class="fw-bold">Fee Management</h5>
                            <p class="text-muted">Integrated payment gateway support with automated fee collection and receipt generation.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon bg-secondary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                                <i class="fas fa-chart-bar fa-lg"></i>
                            </div>
                            <h5 class="fw-bold">Reports & Analytics</h5>
                            <p class="text-muted">Comprehensive reporting with data visualization and export capabilities.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Announcements Section -->
    <?php if (!empty($announcements)): ?>
    <section class="announcements-section py-5">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center mb-5">
                    <h2 class="display-6 fw-bold mb-3">Latest Announcements</h2>
                </div>
            </div>
            
            <div class="row g-4">
                <?php foreach ($announcements as $announcement): ?>
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <h5 class="card-title mb-0"><?= $announcement['title'] ?></h5>
                                <span class="badge bg-primary"><?= $announcement['type'] ?></span>
                            </div>
                            <p class="card-text text-muted"><?= str_limit($announcement['content'], 150) ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <i class="fas fa-calendar me-1"></i>
                                    <?= formatDate($announcement['created_at']) ?>
                                </small>
                                <a href="/announcements/<?= $announcement['id'] ?>" class="btn btn-sm btn-outline-primary">
                                    Read More
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
    
    <!-- Contact Section -->
    <section class="contact-section py-5 bg-dark text-white">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <h2 class="display-6 fw-bold mb-4">Get Started Today</h2>
                    <p class="lead mb-4">
                        Join thousands of educational institutions already using our ERP system 
                        to streamline their operations and improve student outcomes.
                    </p>
                    <div class="d-flex justify-content-center gap-3">
                        <a href="/auth/register" class="btn btn-primary btn-lg px-5">
                            <i class="fas fa-rocket me-2"></i>Get Started
                        </a>
                        <a href="/contact" class="btn btn-outline-light btn-lg px-5">
                            <i class="fas fa-envelope me-2"></i>Contact Us
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<style>
.hero-section {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    position: relative;
    overflow: hidden;
}

.hero-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('<?= asset('images/pattern.png') ?>') repeat;
    opacity: 0.1;
}

.text-gradient {
    background: linear-gradient(135deg, #ffeaa7 0%, #fab1a0 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.feature-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.feature-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15) !important;
}

.feature-icon {
    transition: transform 0.3s ease;
}

.feature-card:hover .feature-icon {
    transform: scale(1.1);
}

.stat-item h3 {
    font-size: 2rem;
    margin-bottom: 0.5rem;
}

.animated {
    animation-duration: 1s;
    animation-fill-mode: both;
}

.fadeInUp {
    animation-name: fadeInUp;
}

.fadeInRight {
    animation-name: fadeInRight;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translate3d(0, 40px, 0);
    }
    to {
        opacity: 1;
        transform: translate3d(0, 0, 0);
    }
}

@keyframes fadeInRight {
    from {
        opacity: 0;
        transform: translate3d(40px, 0, 0);
    }
    to {
        opacity: 1;
        transform: translate3d(0, 0, 0);
    }
}

@media (max-width: 768px) {
    .hero-section {
        padding: 3rem 0;
    }
    
    .display-3 {
        font-size: 2.5rem;
    }
    
    .stat-item h3 {
        font-size: 1.5rem;
    }
}
</style>
<?php $this->endSection(); ?>