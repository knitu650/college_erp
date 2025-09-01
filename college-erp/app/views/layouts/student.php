<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <title><?= $title ?? 'Student Portal' ?> - <?= config('app.name') ?></title>
    
    <!-- CSS -->
    <link href="<?= asset('css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= asset('css/student.css') ?>" rel="stylesheet">
    <link href="<?= asset('css/custom.css') ?>" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        .sidebar {
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
        }
        
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
        }
        
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: #fff;
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        .main-content {
            margin-left: 250px;
            min-height: 100vh;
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
            <div class="p-3 text-center border-bottom border-white-50">
                <img src="<?= asset('images/logo.png') ?>" alt="Logo" class="img-fluid" style="max-height: 50px;">
                <h5 class="text-white mt-2 mb-0">Student Portal</h5>
            </div>
            
            <ul class="nav nav-pills flex-column p-3">
                <li class="nav-item">
                    <a href="/student/dashboard" class="nav-link <?= request()->is('student/dashboard') ? 'active' : '' ?>">
                        <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="/student/profile" class="nav-link <?= request()->is('student/profile*') ? 'active' : '' ?>">
                        <i class="fas fa-user me-2"></i> My Profile
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="/student/attendance" class="nav-link <?= request()->is('student/attendance*') ? 'active' : '' ?>">
                        <i class="fas fa-calendar-check me-2"></i> Attendance
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="/student/timetable" class="nav-link <?= request()->is('student/timetable*') ? 'active' : '' ?>">
                        <i class="fas fa-clock me-2"></i> Timetable
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="/student/results" class="nav-link <?= request()->is('student/results*') ? 'active' : '' ?>">
                        <i class="fas fa-chart-bar me-2"></i> Results
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="/student/fees" class="nav-link <?= request()->is('student/fees*') ? 'active' : '' ?>">
                        <i class="fas fa-money-bill-wave me-2"></i> Fees
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="/student/library" class="nav-link <?= request()->is('student/library*') ? 'active' : '' ?>">
                        <i class="fas fa-book me-2"></i> Library
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="/student/documents" class="nav-link <?= request()->is('student/documents*') ? 'active' : '' ?>">
                        <i class="fas fa-folder-open me-2"></i> Documents
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="/student/exam-schedule" class="nav-link <?= request()->is('student/exam-schedule*') ? 'active' : '' ?>">
                        <i class="fas fa-clipboard-list me-2"></i> Exam Schedule
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="/student/notifications" class="nav-link <?= request()->is('student/notifications*') ? 'active' : '' ?>">
                        <i class="fas fa-bell me-2"></i> Notifications
                        <span class="notification-badge badge bg-danger ms-2" style="display: none;"></span>
                    </a>
                </li>
            </ul>
        </nav>
        
        <!-- Main Content -->
        <div class="main-content flex-grow-1">
            <!-- Top Navbar -->
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4">
                <div class="container-fluid">
                    <button class="btn btn-link d-md-none" id="sidebarToggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    
                    <div class="navbar-nav ms-auto">
                        <!-- Quick Links -->
                        <div class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-bolt"></i> Quick Actions
                            </a>
                            <div class="dropdown-menu dropdown-menu-end">
                                <a class="dropdown-item" href="/student/attendance">
                                    <i class="fas fa-calendar-check me-2"></i> View Attendance
                                </a>
                                <a class="dropdown-item" href="/student/fees">
                                    <i class="fas fa-money-bill-wave me-2"></i> Pay Fees
                                </a>
                                <a class="dropdown-item" href="/student/library">
                                    <i class="fas fa-book me-2"></i> Library Books
                                </a>
                                <a class="dropdown-item" href="/student/documents">
                                    <i class="fas fa-upload me-2"></i> Upload Documents
                                </a>
                            </div>
                        </div>
                        
                        <!-- Notifications -->
                        <div class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle position-relative" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-bell"></i>
                                <span class="notification-badge badge bg-danger position-absolute top-0 start-100 translate-middle" style="display: none;"></span>
                            </a>
                            <div class="dropdown-menu dropdown-menu-end" style="width: 300px;">
                                <h6 class="dropdown-header">Notifications</h6>
                                <div id="notificationList">
                                    <div class="text-center p-3">
                                        <div class="spinner-border spinner-border-sm" role="status"></div>
                                        <small class="d-block mt-2">Loading...</small>
                                    </div>
                                </div>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item text-center" href="/student/notifications">View All Notifications</a>
                            </div>
                        </div>
                        
                        <!-- User Menu -->
                        <div class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                                <img src="<?= user()->student()->getAvatarUrl() ?>" alt="Avatar" class="avatar avatar-sm me-2">
                                <span><?= user()->first_name ?></span>
                            </a>
                            <div class="dropdown-menu dropdown-menu-end">
                                <div class="dropdown-header">
                                    <strong><?= user()->student()->student_id ?></strong><br>
                                    <small class="text-muted"><?= user()->student()->course()->name ?? 'N/A' ?></small>
                                </div>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="/student/profile">
                                    <i class="fas fa-user me-2"></i> My Profile
                                </a>
                                <a class="dropdown-item" href="/student/settings">
                                    <i class="fas fa-cog me-2"></i> Settings
                                </a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="/auth/logout">
                                    <i class="fas fa-sign-out-alt me-2"></i> Logout
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </nav>
            
            <!-- Content -->
            <div class="container-fluid">
                <!-- Flash Messages -->
                <?php $this->include('components/alerts'); ?>
                
                <!-- Main Content -->
                <?= $this->yield('content') ?>
            </div>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script src="<?= asset('js/jquery.min.js') ?>"></script>
    <script src="<?= asset('js/bootstrap.min.js') ?>"></script>
    <script src="<?= asset('js/moment.js') ?>"></script>
    <script src="<?= asset('js/custom.js') ?>"></script>
    
    <script>
        // Student portal specific JavaScript
        $(document).ready(function() {
            loadNotifications();
            
            // Sidebar toggle for mobile
            $('#sidebarToggle').click(function() {
                $('.sidebar').toggleClass('show');
            });
        });
        
        function loadNotifications() {
            $.get('/api/notifications/recent')
                .done(function(response) {
                    if (response.success) {
                        updateNotificationDropdown(response.data);
                        updateNotificationBadge(response.unread_count);
                    }
                })
                .fail(function() {
                    $('#notificationList').html('<div class="text-center p-3 text-muted">Failed to load notifications</div>');
                });
        }
        
        function updateNotificationDropdown(notifications) {
            let html = '';
            
            if (notifications.length === 0) {
                html = '<div class="text-center p-3 text-muted">No notifications</div>';
            } else {
                notifications.forEach(function(notification) {
                    html += `
                        <div class="dropdown-item-text p-3 border-bottom">
                            <div class="d-flex justify-content-between">
                                <strong class="text-truncate">${notification.title}</strong>
                                <small class="text-muted">${timeAgo(notification.created_at)}</small>
                            </div>
                            <p class="mb-0 text-muted small">${notification.message.substring(0, 60)}...</p>
                        </div>
                    `;
                });
            }
            
            $('#notificationList').html(html);
        }
        
        function updateNotificationBadge(count) {
            const badge = $('.notification-badge');
            if (count > 0) {
                badge.text(count).show();
            } else {
                badge.hide();
            }
        }
        
        // Mark notification as read when clicked
        $(document).on('click', '.notification-item', function() {
            const notificationId = $(this).data('id');
            if (notificationId) {
                $.post('/student/notifications/' + notificationId + '/read');
            }
        });
    </script>
    
    <?= $this->yield('scripts') ?>
</body>
</html>