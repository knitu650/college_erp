<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <title><?= $title ?? 'Admin Dashboard' ?> - <?= config('app.name') ?></title>
    
    <!-- CSS -->
    <link href="<?= asset('css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= asset('css/admin.css') ?>" rel="stylesheet">
    <link href="<?= asset('css/datatables.css') ?>" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #007bff;
            --secondary-color: #6c757d;
            --success-color: #28a745;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
            --info-color: #17a2b8;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f6f9;
        }
        
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%);
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
        .sidebar .nav-link {
            color: #ecf0f1;
            padding: 12px 20px;
            border-radius: 8px;
            margin: 2px 10px;
            transition: all 0.3s ease;
        }
        
        .sidebar .nav-link:hover {
            background-color: rgba(255,255,255,0.1);
            color: #fff;
            transform: translateX(5px);
        }
        
        .sidebar .nav-link.active {
            background-color: var(--primary-color);
            color: #fff;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        
        .navbar {
            background: #fff;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-bottom: 1px solid #e9ecef;
        }
        
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        }
        
        .stats-card {
            background: linear-gradient(135deg, var(--primary-color) 0%, #0056b3 100%);
            color: white;
            border-radius: 15px;
        }
        
        .btn {
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        .table {
            border-radius: 12px;
            overflow: hidden;
        }
        
        .table thead th {
            background-color: var(--primary-color);
            color: white;
            border: none;
            font-weight: 600;
        }
        
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .breadcrumb {
            background: transparent;
            padding: 0;
        }
        
        .breadcrumb-item + .breadcrumb-item::before {
            content: ">";
            color: var(--secondary-color);
        }
        
        .notification-dropdown {
            max-height: 300px;
            overflow-y: auto;
        }
        
        .notification-item {
            padding: 10px 15px;
            border-bottom: 1px solid #f0f0f0;
            transition: background-color 0.3s ease;
        }
        
        .notification-item:hover {
            background-color: #f8f9fa;
        }
        
        .user-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                margin-left: -250px;
                position: fixed;
                z-index: 1000;
            }
            
            .sidebar.show {
                margin-left: 0;
            }
            
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="p-3 text-center border-bottom">
                <img src="<?= asset('images/logo.png') ?>" alt="Logo" class="img-fluid" style="max-height: 50px;">
                <h5 class="text-white mt-2 mb-0"><?= config('app.name') ?></h5>
            </div>
            
            <ul class="nav nav-pills flex-column p-3">
                <li class="nav-item">
                    <a href="/admin/dashboard" class="nav-link <?= request()->is('admin/dashboard') ? 'active' : '' ?>">
                        <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="#" class="nav-link" data-bs-toggle="collapse" data-bs-target="#studentMenu">
                        <i class="fas fa-user-graduate me-2"></i> Students
                        <i class="fas fa-chevron-down float-end"></i>
                    </a>
                    <div class="collapse" id="studentMenu">
                        <ul class="nav flex-column ms-3">
                            <li><a href="/admin/students" class="nav-link">All Students</a></li>
                            <li><a href="/admin/students/create" class="nav-link">Add Student</a></li>
                            <li><a href="/admin/admissions" class="nav-link">Admissions</a></li>
                            <li><a href="/admin/students/bulk-import" class="nav-link">Bulk Import</a></li>
                        </ul>
                    </div>
                </li>
                
                <li class="nav-item">
                    <a href="#" class="nav-link" data-bs-toggle="collapse" data-bs-target="#facultyMenu">
                        <i class="fas fa-chalkboard-teacher me-2"></i> Faculty
                        <i class="fas fa-chevron-down float-end"></i>
                    </a>
                    <div class="collapse" id="facultyMenu">
                        <ul class="nav flex-column ms-3">
                            <li><a href="/admin/faculty" class="nav-link">All Faculty</a></li>
                            <li><a href="/admin/faculty/create" class="nav-link">Add Faculty</a></li>
                            <li><a href="/admin/departments" class="nav-link">Departments</a></li>
                            <li><a href="/admin/designations" class="nav-link">Designations</a></li>
                        </ul>
                    </div>
                </li>
                
                <li class="nav-item">
                    <a href="#" class="nav-link" data-bs-toggle="collapse" data-bs-target="#academicMenu">
                        <i class="fas fa-graduation-cap me-2"></i> Academic
                        <i class="fas fa-chevron-down float-end"></i>
                    </a>
                    <div class="collapse" id="academicMenu">
                        <ul class="nav flex-column ms-3">
                            <li><a href="/admin/courses" class="nav-link">Courses</a></li>
                            <li><a href="/admin/subjects" class="nav-link">Subjects</a></li>
                            <li><a href="/admin/classes" class="nav-link">Classes</a></li>
                            <li><a href="/admin/timetable" class="nav-link">Timetable</a></li>
                        </ul>
                    </div>
                </li>
                
                <li class="nav-item">
                    <a href="/admin/attendance" class="nav-link <?= request()->is('admin/attendance*') ? 'active' : '' ?>">
                        <i class="fas fa-calendar-check me-2"></i> Attendance
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="/admin/examinations" class="nav-link <?= request()->is('admin/examinations*') ? 'active' : '' ?>">
                        <i class="fas fa-clipboard-list me-2"></i> Examinations
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="/admin/fees" class="nav-link <?= request()->is('admin/fees*') ? 'active' : '' ?>">
                        <i class="fas fa-money-bill-wave me-2"></i> Fees
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="/admin/library" class="nav-link <?= request()->is('admin/library*') ? 'active' : '' ?>">
                        <i class="fas fa-book me-2"></i> Library
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="/admin/reports" class="nav-link <?= request()->is('admin/reports*') ? 'active' : '' ?>">
                        <i class="fas fa-chart-bar me-2"></i> Reports
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="/admin/settings" class="nav-link <?= request()->is('admin/settings*') ? 'active' : '' ?>">
                        <i class="fas fa-cog me-2"></i> Settings
                    </a>
                </li>
            </ul>
        </nav>
        
        <!-- Main Content -->
        <div class="main-content flex-grow-1">
            <!-- Top Navbar -->
            <nav class="navbar navbar-expand-lg navbar-light bg-white mb-4">
                <div class="container-fluid">
                    <button class="btn btn-link d-md-none" id="sidebarToggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    
                    <div class="navbar-nav ms-auto">
                        <!-- Notifications -->
                        <div class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-bell"></i>
                                <span class="badge bg-danger badge-sm">3</span>
                            </a>
                            <div class="dropdown-menu dropdown-menu-end notification-dropdown">
                                <h6 class="dropdown-header">Notifications</h6>
                                <div class="notification-item">
                                    <small class="text-muted">New admission application</small>
                                </div>
                                <div class="notification-item">
                                    <small class="text-muted">Fee payment received</small>
                                </div>
                                <div class="notification-item">
                                    <small class="text-muted">System backup completed</small>
                                </div>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item text-center" href="/admin/notifications">View All</a>
                            </div>
                        </div>
                        
                        <!-- User Menu -->
                        <div class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                                <img src="<?= user()->avatar_url ?>" alt="Avatar" class="user-avatar me-2">
                                <span><?= user()->first_name ?></span>
                            </a>
                            <div class="dropdown-menu dropdown-menu-end">
                                <a class="dropdown-item" href="/admin/profile">
                                    <i class="fas fa-user me-2"></i> Profile
                                </a>
                                <a class="dropdown-item" href="/admin/settings">
                                    <i class="fas fa-cog me-2"></i> Settings
                                </a>
                                <div class="dropdown-divider"></div>
                                <?php if (auth()->isImpersonating()): ?>
                                <a class="dropdown-item" href="#" onclick="stopImpersonation()">
                                    <i class="fas fa-user-times me-2"></i> Stop Impersonation
                                </a>
                                <div class="dropdown-divider"></div>
                                <?php endif; ?>
                                <a class="dropdown-item" href="/auth/logout">
                                    <i class="fas fa-sign-out-alt me-2"></i> Logout
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </nav>
            
            <!-- Breadcrumb -->
            <?php if (isset($breadcrumb)): ?>
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <?php foreach ($breadcrumb as $item): ?>
                        <?php if (isset($item['url'])): ?>
                            <li class="breadcrumb-item">
                                <a href="<?= $item['url'] ?>"><?= $item['title'] ?></a>
                            </li>
                        <?php else: ?>
                            <li class="breadcrumb-item active"><?= $item['title'] ?></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ol>
            </nav>
            <?php endif; ?>
            
            <!-- Flash Messages -->
            <?php if ($this->session->hasFlash('success')): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?= $this->session->getFlash('success') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <?php if ($this->session->hasFlash('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?= $this->session->getFlash('error') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <?php if ($this->session->hasFlash('warning')): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?= $this->session->getFlash('warning') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <?php if ($this->session->hasFlash('info')): ?>
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <i class="fas fa-info-circle me-2"></i>
                <?= $this->session->getFlash('info') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <!-- Main Content -->
            <div class="content">
                <?= $this->yield('content') ?>
            </div>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script src="<?= asset('js/jquery.min.js') ?>"></script>
    <script src="<?= asset('js/bootstrap.min.js') ?>"></script>
    <script src="<?= asset('js/datatables.min.js') ?>"></script>
    <script src="<?= asset('js/chart.js') ?>"></script>
    <script src="<?= asset('js/moment.js') ?>"></script>
    <script src="<?= asset('js/custom.js') ?>"></script>
    
    <script>
        // Global JavaScript configurations
        window.APP = {
            baseUrl: '<?= url() ?>',
            csrfToken: '<?= csrf_token() ?>',
            user: <?= json_encode([
                'id' => user()->id,
                'name' => user()->first_name . ' ' . user()->last_name,
                'role' => user()->role,
                'avatar' => user()->avatar_url
            ]) ?>
        };
        
        // CSRF token setup for AJAX requests
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': window.APP.csrfToken
            }
        });
        
        // Sidebar toggle for mobile
        $('#sidebarToggle').click(function() {
            $('.sidebar').toggleClass('show');
        });
        
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            $('.alert').fadeOut();
        }, 5000);
        
        // Initialize DataTables
        $('.datatable').DataTable({
            responsive: true,
            pageLength: 25,
            order: [[0, 'desc']],
            language: {
                search: "Search:",
                lengthMenu: "Show _MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                paginate: {
                    first: "First",
                    last: "Last",
                    next: "Next",
                    previous: "Previous"
                }
            }
        });
        
        // Confirmation dialogs
        $('.btn-delete').click(function(e) {
            e.preventDefault();
            if (confirm('Are you sure you want to delete this item?')) {
                $(this).closest('form').submit();
            }
        });
        
        // Stop impersonation function
        function stopImpersonation() {
            $.post('/auth/stop-impersonation', {
                _token: window.APP.csrfToken
            }).done(function(response) {
                if (response.success) {
                    window.location.href = response.data.redirect;
                }
            });
        }
        
        // Real-time notifications (WebSocket would be implemented here)
        function initializeNotifications() {
            // Placeholder for WebSocket connection
            console.log('Notifications initialized');
        }
        
        $(document).ready(function() {
            initializeNotifications();
        });
    </script>
    
    <?= $this->yield('scripts') ?>
</body>
</html>