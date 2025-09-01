<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Server Error - <?= config('app.name') ?></title>
    <link href="<?= asset('css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .error-container {
            text-align: center;
            color: white;
            max-width: 600px;
            padding: 2rem;
        }
        
        .error-code {
            font-size: 8rem;
            font-weight: bold;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            margin-bottom: 1rem;
        }
        
        .error-message {
            font-size: 1.5rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }
        
        .btn-home {
            background: rgba(255,255,255,0.2);
            border: 2px solid rgba(255,255,255,0.3);
            color: white;
            padding: 12px 30px;
            border-radius: 50px;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .btn-home:hover {
            background: rgba(255,255,255,0.3);
            color: white;
            transform: translateY(-2px);
        }
        
        .floating-icon {
            font-size: 12rem;
            opacity: 0.1;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: -1;
        }
        
        .error-details {
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            padding: 1rem;
            margin-top: 2rem;
            text-align: left;
            font-family: monospace;
            font-size: 0.875rem;
        }
    </style>
</head>
<body>
    <div class="floating-icon">
        <i class="fas fa-exclamation-triangle"></i>
    </div>
    
    <div class="error-container">
        <div class="error-code">500</div>
        <div class="error-message">Internal Server Error</div>
        <p class="mb-4">
            We're experiencing some technical difficulties. Our team has been notified and is working to fix the issue.
        </p>
        
        <div class="d-flex justify-content-center gap-3">
            <a href="/" class="btn-home">
                <i class="fas fa-home me-2"></i>Go Home
            </a>
            <a href="javascript:location.reload()" class="btn-home">
                <i class="fas fa-redo me-2"></i>Try Again
            </a>
        </div>
        
        <?php if (config('app.debug') && isset($error)): ?>
        <div class="error-details">
            <strong>Error Details:</strong><br>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>
        
        <div class="mt-4">
            <small class="opacity-75">
                Error ID: <?= uniqid() ?> | 
                Time: <?= date('Y-m-d H:i:s') ?><br>
                Please include this information when contacting support at 
                <a href="mailto:support@college.edu" class="text-white">support@college.edu</a>
            </small>
        </div>
    </div>
</body>
</html>