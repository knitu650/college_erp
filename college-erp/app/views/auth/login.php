<?php $this->setLayout('guest'); ?>

<?php $this->section('content'); ?>
<div class="container-fluid vh-100">
    <div class="row h-100">
        <!-- Left Side - Branding -->
        <div class="col-lg-6 d-none d-lg-flex align-items-center justify-content-center bg-primary">
            <div class="text-center text-white">
                <img src="<?= asset('images/logo.png') ?>" alt="Logo" class="img-fluid mb-4" style="max-height: 100px;">
                <h1 class="display-4 fw-bold mb-3"><?= config('app.name') ?></h1>
                <p class="lead mb-4">Comprehensive Education Management System</p>
                <div class="row text-center">
                    <div class="col-4">
                        <h3 class="fw-bold">1000+</h3>
                        <p>Students</p>
                    </div>
                    <div class="col-4">
                        <h3 class="fw-bold">50+</h3>
                        <p>Faculty</p>
                    </div>
                    <div class="col-4">
                        <h3 class="fw-bold">25+</h3>
                        <p>Courses</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Side - Login Form -->
        <div class="col-lg-6 d-flex align-items-center justify-content-center">
            <div class="w-100" style="max-width: 400px;">
                <div class="card border-0 shadow-lg">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <h2 class="fw-bold text-dark">Welcome Back</h2>
                            <p class="text-muted">Please sign in to your account</p>
                        </div>
                        
                        <?php if (isset($expired) && $expired): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-clock me-2"></i>
                            Your session has expired. Please login again.
                        </div>
                        <?php endif; ?>
                        
                        <?php if (isset($message)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <?= $message ?>
                        </div>
                        <?php endif; ?>
                        
                        <form id="loginForm" method="POST" action="/auth/login">
                            <?= csrf_field() ?>
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">Email or Username</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-envelope"></i>
                                    </span>
                                    <input type="text" 
                                           class="form-control <?= hasError('email') ? 'is-invalid' : '' ?>" 
                                           id="email" 
                                           name="email" 
                                           value="<?= old('email') ?>" 
                                           placeholder="Enter your email or username"
                                           required>
                                </div>
                                <?php if (hasError('email')): ?>
                                <div class="invalid-feedback d-block">
                                    <?= errors('email')[0] ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-lock"></i>
                                    </span>
                                    <input type="password" 
                                           class="form-control <?= hasError('password') ? 'is-invalid' : '' ?>" 
                                           id="password" 
                                           name="password" 
                                           placeholder="Enter your password"
                                           required>
                                    <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <?php if (hasError('password')): ?>
                                <div class="invalid-feedback d-block">
                                    <?= errors('password')[0] ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="remember" name="remember">
                                        <label class="form-check-label" for="remember">
                                            Remember me
                                        </label>
                                    </div>
                                </div>
                                <div class="col text-end">
                                    <a href="/auth/forgot-password" class="text-decoration-none">
                                        Forgot Password?
                                    </a>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100 py-2 mb-3" id="loginBtn">
                                <i class="fas fa-sign-in-alt me-2"></i>
                                Sign In
                            </button>
                        </form>
                        
                        <div class="text-center">
                            <p class="text-muted">Don't have an account? 
                                <a href="/auth/register" class="text-decoration-none">Register here</a>
                            </p>
                        </div>
                        
                        <!-- Demo Credentials -->
                        <div class="mt-4 p-3 bg-light rounded">
                            <h6 class="text-muted mb-2">Demo Credentials:</h6>
                            <div class="row">
                                <div class="col-6">
                                    <small class="d-block"><strong>Admin:</strong></small>
                                    <small>admin@college.edu</small><br>
                                    <small>password123</small>
                                </div>
                                <div class="col-6">
                                    <small class="d-block"><strong>Student:</strong></small>
                                    <small>student@college.edu</small><br>
                                    <small>password123</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Toggle password visibility
    $('#togglePassword').click(function() {
        const passwordField = $('#password');
        const icon = $(this).find('i');
        
        if (passwordField.attr('type') === 'password') {
            passwordField.attr('type', 'text');
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            passwordField.attr('type', 'password');
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });
    
    // Form submission
    $('#loginForm').submit(function(e) {
        e.preventDefault();
        
        const form = $(this);
        const submitBtn = $('#loginBtn');
        const originalText = submitBtn.html();
        
        // Disable button and show loading
        submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Signing In...');
        
        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    window.location.href = response.data.redirect;
                } else {
                    showAlert('error', response.message);
                    submitBtn.prop('disabled', false).html(originalText);
                }
            },
            error: function(xhr) {
                const response = xhr.responseJSON;
                if (response && response.errors) {
                    showValidationErrors(response.errors);
                } else {
                    showAlert('error', response?.message || 'Login failed. Please try again.');
                }
                submitBtn.prop('disabled', false).html(originalText);
            }
        });
    });
    
    function showAlert(type, message) {
        const alertClass = type === 'error' ? 'alert-danger' : 'alert-success';
        const icon = type === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle';
        
        const alert = `
            <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
                <i class="fas ${icon} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        $('.card-body').prepend(alert);
        
        setTimeout(function() {
            $('.alert').fadeOut();
        }, 5000);
    }
    
    function showValidationErrors(errors) {
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').remove();
        
        $.each(errors, function(field, messages) {
            const input = $(`[name="${field}"]`);
            input.addClass('is-invalid');
            
            const errorHtml = `<div class="invalid-feedback d-block">${messages[0]}</div>`;
            input.closest('.input-group').length ? 
                input.closest('.input-group').after(errorHtml) : 
                input.after(errorHtml);
        });
    }
});
</script>
<?php $this->endSection(); ?>