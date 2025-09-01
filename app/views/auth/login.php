<div class="auth-header">
    <h2 class="mb-0">
        <i class="fas fa-graduation-cap me-2"></i>
        Welcome Back
    </h2>
    <p class="mb-0 mt-2 opacity-75">Sign in to your account</p>
</div>

<div class="auth-body">
    <?php if ($session->hasFlash('error')): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?= $session->flash('error') ?>
        </div>
    <?php endif; ?>

    <?php if ($session->hasFlash('success')): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i>
            <?= $session->flash('success') ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="/login">
        <?= $this->csrf() ?>
        
        <div class="form-floating mb-3">
            <input type="email" class="form-control" id="email" name="email" 
                   placeholder="name@example.com" value="<?= $this->old('email') ?>" required>
            <label for="email">
                <i class="fas fa-envelope me-2"></i>Email Address
            </label>
            <?php if ($this->error('email')): ?>
                <div class="text-danger small mt-1"><?= $this->error('email') ?></div>
            <?php endif; ?>
        </div>

        <div class="form-floating mb-3">
            <input type="password" class="form-control" id="password" name="password" 
                   placeholder="Password" required>
            <label for="password">
                <i class="fas fa-lock me-2"></i>Password
            </label>
            <?php if ($this->error('password')): ?>
                <div class="text-danger small mt-1"><?= $this->error('password') ?></div>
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
                <a href="/forgot-password" class="text-primary text-decoration-none">
                    Forgot Password?
                </a>
            </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 mb-3">
            <i class="fas fa-sign-in-alt me-2"></i>
            Sign In
        </button>

        <div class="text-center">
            <span class="text-muted">Don't have an account?</span>
            <a href="/register" class="text-primary text-decoration-none ms-1">
                Register here
            </a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Demo login credentials info
    const demoInfo = document.createElement('div');
    demoInfo.className = 'alert alert-info mt-3';
    demoInfo.innerHTML = `
        <h6><i class="fas fa-info-circle me-2"></i>Demo Credentials</h6>
        <small>
            <strong>Admin:</strong> admin@college.edu / admin123<br>
            <strong>Student:</strong> student@college.edu / student123<br>
            <strong>Faculty:</strong> faculty@college.edu / faculty123
        </small>
    `;
    document.querySelector('.auth-body').appendChild(demoInfo);
});
</script>