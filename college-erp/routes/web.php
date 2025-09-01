<?php

use Core\Classes\Router;

$router = new Router();

// Public routes
$router->get('/', 'HomeController@index', 'home');
$router->get('/about', 'HomeController@about', 'about');
$router->get('/contact', 'HomeController@contact', 'contact');
$router->post('/contact', 'HomeController@submitContact', 'contact.submit');

// Authentication routes
$router->group(['prefix' => '/auth'], function($router) {
    $router->get('/login', 'AuthController@showLogin', 'auth.login');
    $router->post('/login', 'AuthController@login', 'auth.login.submit');
    $router->get('/register', 'AuthController@showRegister', 'auth.register');
    $router->post('/register', 'AuthController@register', 'auth.register.submit');
    $router->get('/logout', 'AuthController@logout', 'auth.logout');
    $router->post('/logout', 'AuthController@logout', 'auth.logout.post');
    
    $router->get('/forgot-password', 'AuthController@showForgotPassword', 'auth.forgot');
    $router->post('/forgot-password', 'AuthController@sendPasswordReset', 'auth.forgot.submit');
    $router->get('/reset-password', 'AuthController@showResetPassword', 'auth.reset');
    $router->post('/reset-password', 'AuthController@resetPassword', 'auth.reset.submit');
    
    $router->get('/verify-email', 'AuthController@verifyEmail', 'auth.verify');
    $router->post('/resend-verification', 'AuthController@resendVerification', 'auth.resend');
    
    $router->get('/two-factor', 'AuthController@showTwoFactor', 'auth.2fa');
    $router->post('/two-factor', 'AuthController@verifyTwoFactor', 'auth.2fa.verify');
    $router->post('/two-factor/enable', 'AuthController@enableTwoFactor', 'auth.2fa.enable');
    $router->post('/two-factor/disable', 'AuthController@disableTwoFactor', 'auth.2fa.disable');
    
    $router->post('/impersonate', 'AuthController@impersonate', 'auth.impersonate');
    $router->post('/stop-impersonation', 'AuthController@stopImpersonation', 'auth.stop-impersonate');
});

// Dashboard routes (protected)
$router->group(['middleware' => ['auth']], function($router) {
    $router->get('/dashboard', 'HomeController@dashboard', 'dashboard');
    $router->get('/profile', 'ProfileController@show', 'profile.show');
    $router->post('/profile', 'ProfileController@update', 'profile.update');
    $router->post('/profile/avatar', 'ProfileController@updateAvatar', 'profile.avatar');
    $router->post('/profile/password', 'AuthController@changePassword', 'profile.password');
});

// Admin routes
$router->group(['prefix' => '/admin', 'middleware' => ['auth', 'role:super_admin,admin']], function($router) {
    $router->get('/dashboard', 'Admin\\DashboardController@index', 'admin.dashboard');
    
    // User management
    $router->resource('users', 'Admin\\UserController');
    $router->resource('roles', 'Admin\\RoleController');
    $router->resource('permissions', 'Admin\\PermissionController');
    
    // Student management
    $router->group(['prefix' => '/students'], function($router) {
        $router->get('/', 'Admin\\StudentController@index', 'admin.students.index');
        $router->get('/create', 'Admin\\StudentController@create', 'admin.students.create');
        $router->post('/', 'Admin\\StudentController@store', 'admin.students.store');
        $router->get('/{id}', 'Admin\\StudentController@show', 'admin.students.show');
        $router->get('/{id}/edit', 'Admin\\StudentController@edit', 'admin.students.edit');
        $router->put('/{id}', 'Admin\\StudentController@update', 'admin.students.update');
        $router->delete('/{id}', 'Admin\\StudentController@destroy', 'admin.students.destroy');
        
        $router->get('/bulk-import', 'Admin\\StudentController@showBulkImport', 'admin.students.bulk-import');
        $router->post('/bulk-import', 'Admin\\StudentController@bulkImport', 'admin.students.bulk-import.submit');
        $router->get('/export', 'Admin\\StudentController@export', 'admin.students.export');
        
        $router->post('/{id}/promote', 'Admin\\StudentController@promote', 'admin.students.promote');
        $router->post('/{id}/transfer', 'Admin\\StudentController@transfer', 'admin.students.transfer');
        $router->post('/{id}/graduate', 'Admin\\StudentController@graduate', 'admin.students.graduate');
        $router->post('/{id}/suspend', 'Admin\\StudentController@suspend', 'admin.students.suspend');
    });
    
    // Faculty management
    $router->resource('faculty', 'Admin\\FacultyController');
    $router->resource('departments', 'Admin\\DepartmentController');
    $router->resource('designations', 'Admin\\DesignationController');
    
    // Academic management
    $router->resource('courses', 'Admin\\CourseController');
    $router->resource('subjects', 'Admin\\SubjectController');
    $router->resource('classes', 'Admin\\ClassController');
    $router->resource('timetable', 'Admin\\TimetableController');
    $router->resource('academic-years', 'Admin\\AcademicYearController');
    $router->resource('semesters', 'Admin\\SemesterController');
    
    // Examination management
    $router->resource('exams', 'Admin\\ExamController');
    $router->resource('exam-types', 'Admin\\ExamTypeController');
    $router->resource('results', 'Admin\\ResultController');
    $router->resource('certificates', 'Admin\\CertificateController');
    
    // Attendance management
    $router->get('/attendance', 'Admin\\AttendanceController@index', 'admin.attendance.index');
    $router->get('/attendance/mark', 'Admin\\AttendanceController@mark', 'admin.attendance.mark');
    $router->post('/attendance/mark', 'Admin\\AttendanceController@store', 'admin.attendance.store');
    $router->get('/attendance/reports', 'Admin\\AttendanceController@reports', 'admin.attendance.reports');
    
    // Fee management
    $router->resource('fee-structures', 'Admin\\FeeStructureController');
    $router->resource('payments', 'Admin\\PaymentController');
    $router->resource('scholarships', 'Admin\\ScholarshipController');
    $router->resource('discounts', 'Admin\\DiscountController');
    
    // Library management
    $router->resource('library/books', 'Admin\\Library\\BookController');
    $router->resource('library/categories', 'Admin\\Library\\CategoryController');
    $router->resource('library/authors', 'Admin\\Library\\AuthorController');
    $router->resource('library/publishers', 'Admin\\Library\\PublisherController');
    $router->resource('library/issues', 'Admin\\Library\\IssueController');
    
    // Communication
    $router->resource('announcements', 'Admin\\AnnouncementController');
    $router->resource('notifications', 'Admin\\NotificationController');
    $router->resource('messages', 'Admin\\MessageController');
    $router->resource('events', 'Admin\\EventController');
    
    // Reports
    $router->get('/reports', 'Admin\\ReportController@index', 'admin.reports.index');
    $router->get('/reports/students', 'Admin\\ReportController@students', 'admin.reports.students');
    $router->get('/reports/faculty', 'Admin\\ReportController@faculty', 'admin.reports.faculty');
    $router->get('/reports/finance', 'Admin\\ReportController@finance', 'admin.reports.finance');
    $router->get('/reports/attendance', 'Admin\\ReportController@attendance', 'admin.reports.attendance');
    $router->get('/reports/academic', 'Admin\\ReportController@academic', 'admin.reports.academic');
    
    // Settings
    $router->get('/settings', 'Admin\\SettingsController@index', 'admin.settings.index');
    $router->post('/settings', 'Admin\\SettingsController@update', 'admin.settings.update');
    $router->get('/settings/backup', 'Admin\\BackupController@index', 'admin.settings.backup');
    $router->post('/settings/backup', 'Admin\\BackupController@create', 'admin.settings.backup.create');
    $router->get('/settings/logs', 'Admin\\LogController@index', 'admin.settings.logs');
});

// Student routes
$router->group(['prefix' => '/student', 'middleware' => ['auth', 'role:student']], function($router) {
    $router->get('/dashboard', 'Student\\StudentController@dashboard', 'student.dashboard');
    $router->get('/profile', 'Student\\ProfileController@show', 'student.profile');
    $router->post('/profile', 'Student\\ProfileController@update', 'student.profile.update');
    
    $router->get('/attendance', 'Student\\AttendanceController@index', 'student.attendance');
    $router->get('/timetable', 'Student\\TimetableController@index', 'student.timetable');
    $router->get('/results', 'Student\\ResultController@index', 'student.results');
    $router->get('/fees', 'Student\\FeeController@index', 'student.fees');
    $router->get('/library', 'Student\\LibraryController@index', 'student.library');
    $router->get('/documents', 'Student\\DocumentController@index', 'student.documents');
    $router->post('/documents', 'Student\\DocumentController@upload', 'student.documents.upload');
});

// Faculty routes
$router->group(['prefix' => '/faculty', 'middleware' => ['auth', 'role:teacher,staff,hod,principal']], function($router) {
    $router->get('/dashboard', 'Faculty\\FacultyController@dashboard', 'faculty.dashboard');
    $router->get('/profile', 'Faculty\\ProfileController@show', 'faculty.profile');
    $router->post('/profile', 'Faculty\\ProfileController@update', 'faculty.profile.update');
    
    $router->get('/classes', 'Faculty\\ClassController@index', 'faculty.classes');
    $router->get('/attendance', 'Faculty\\AttendanceController@index', 'faculty.attendance');
    $router->post('/attendance/mark', 'Faculty\\AttendanceController@mark', 'faculty.attendance.mark');
    
    $router->get('/students', 'Faculty\\StudentController@index', 'faculty.students');
    $router->get('/students/{id}', 'Faculty\\StudentController@show', 'faculty.students.show');
    
    $router->get('/exams', 'Faculty\\ExamController@index', 'faculty.exams');
    $router->get('/results', 'Faculty\\ResultController@index', 'faculty.results');
    $router->post('/results', 'Faculty\\ResultController@store', 'faculty.results.store');
    
    $router->get('/timetable', 'Faculty\\TimetableController@index', 'faculty.timetable');
    $router->get('/leave', 'Faculty\\LeaveController@index', 'faculty.leave');
    $router->post('/leave', 'Faculty\\LeaveController@apply', 'faculty.leave.apply');
});

// Parent routes
$router->group(['prefix' => '/parent', 'middleware' => ['auth', 'role:parent']], function($router) {
    $router->get('/dashboard', 'Parent\\ParentController@dashboard', 'parent.dashboard');
    $router->get('/children', 'Parent\\ChildController@index', 'parent.children');
    $router->get('/children/{id}', 'Parent\\ChildController@show', 'parent.children.show');
    $router->get('/attendance/{id}', 'Parent\\AttendanceController@show', 'parent.attendance');
    $router->get('/fees/{id}', 'Parent\\FeeController@show', 'parent.fees');
    $router->get('/results/{id}', 'Parent\\ResultController@show', 'parent.results');
    $router->get('/communication', 'Parent\\CommunicationController@index', 'parent.communication');
});

// API routes (separate file would be better)
$router->group(['prefix' => '/api/v1', 'middleware' => ['throttle:100,1']], function($router) {
    // Authentication
    $router->post('/auth/login', 'Api\\AuthApiController@login', 'api.auth.login');
    $router->post('/auth/logout', 'Api\\AuthApiController@logout', 'api.auth.logout');
    $router->post('/auth/refresh', 'Api\\AuthApiController@refresh', 'api.auth.refresh');
    
    // Protected API routes
    $router->group(['middleware' => ['auth:api']], function($router) {
        $router->get('/user', 'Api\\AuthApiController@user', 'api.user');
        $router->get('/students', 'Api\\StudentApiController@index', 'api.students.index');
        $router->get('/faculty', 'Api\\FacultyApiController@index', 'api.faculty.index');
        $router->post('/attendance/mark', 'Api\\AttendanceApiController@mark', 'api.attendance.mark');
        $router->get('/notifications', 'Api\\NotificationApiController@index', 'api.notifications.index');
    });
});

// Webhook routes
$router->group(['prefix' => '/webhooks'], function($router) {
    $router->post('/razorpay', 'WebhookController@razorpay', 'webhook.razorpay');
    $router->post('/paytm', 'WebhookController@paytm', 'webhook.paytm');
    $router->post('/stripe', 'WebhookController@stripe', 'webhook.stripe');
    $router->post('/sms-delivery', 'WebhookController@smsDelivery', 'webhook.sms');
});

// Error routes
$router->get('/errors/404', 'ErrorController@notFound', 'errors.404');
$router->get('/errors/403', 'ErrorController@forbidden', 'errors.403');
$router->get('/errors/500', 'ErrorController@serverError', 'errors.500');