<?php

// Application Constants
define('APP_VERSION', '1.0.0');
define('APP_BUILD', '20241201');

// User Roles
define('ROLE_SUPER_ADMIN', 'super_admin');
define('ROLE_ADMIN', 'admin');
define('ROLE_PRINCIPAL', 'principal');
define('ROLE_HOD', 'hod');
define('ROLE_TEACHER', 'teacher');
define('ROLE_STAFF', 'staff');
define('ROLE_STUDENT', 'student');
define('ROLE_PARENT', 'parent');
define('ROLE_ACCOUNTANT', 'accountant');
define('ROLE_LIBRARIAN', 'librarian');
define('ROLE_HOSTEL_WARDEN', 'hostel_warden');
define('ROLE_TRANSPORT_MANAGER', 'transport_manager');

// User Status
define('STATUS_ACTIVE', 'active');
define('STATUS_INACTIVE', 'inactive');
define('STATUS_SUSPENDED', 'suspended');
define('STATUS_PENDING', 'pending');
define('STATUS_BLOCKED', 'blocked');

// Student Status
define('STUDENT_ACTIVE', 'active');
define('STUDENT_INACTIVE', 'inactive');
define('STUDENT_GRADUATED', 'graduated');
define('STUDENT_TRANSFERRED', 'transferred');
define('STUDENT_DROPPED', 'dropped');
define('STUDENT_SUSPENDED', 'suspended');

// Faculty Status
define('FACULTY_ACTIVE', 'active');
define('FACULTY_INACTIVE', 'inactive');
define('FACULTY_ON_LEAVE', 'on_leave');
define('FACULTY_TERMINATED', 'terminated');
define('FACULTY_RETIRED', 'retired');

// Attendance Status
define('ATTENDANCE_PRESENT', 'present');
define('ATTENDANCE_ABSENT', 'absent');
define('ATTENDANCE_LATE', 'late');
define('ATTENDANCE_HALF_DAY', 'half_day');
define('ATTENDANCE_MEDICAL_LEAVE', 'medical_leave');
define('ATTENDANCE_AUTHORIZED_LEAVE', 'authorized_leave');

// Fee Status
define('FEE_PAID', 'paid');
define('FEE_PENDING', 'pending');
define('FEE_PARTIAL', 'partial');
define('FEE_OVERDUE', 'overdue');
define('FEE_WAIVED', 'waived');
define('FEE_REFUNDED', 'refunded');

// Payment Status
define('PAYMENT_SUCCESS', 'success');
define('PAYMENT_PENDING', 'pending');
define('PAYMENT_FAILED', 'failed');
define('PAYMENT_CANCELLED', 'cancelled');
define('PAYMENT_REFUNDED', 'refunded');

// Exam Status
define('EXAM_SCHEDULED', 'scheduled');
define('EXAM_ONGOING', 'ongoing');
define('EXAM_COMPLETED', 'completed');
define('EXAM_CANCELLED', 'cancelled');
define('EXAM_POSTPONED', 'postponed');

// Result Status
define('RESULT_PASS', 'pass');
define('RESULT_FAIL', 'fail');
define('RESULT_ABSENT', 'absent');
define('RESULT_PENDING', 'pending');
define('RESULT_WITHHELD', 'withheld');

// Leave Types
define('LEAVE_SICK', 'sick');
define('LEAVE_CASUAL', 'casual');
define('LEAVE_EARNED', 'earned');
define('LEAVE_MATERNITY', 'maternity');
define('LEAVE_PATERNITY', 'paternity');
define('LEAVE_EMERGENCY', 'emergency');
define('LEAVE_STUDY', 'study');

// Leave Status
define('LEAVE_PENDING', 'pending');
define('LEAVE_APPROVED', 'approved');
define('LEAVE_REJECTED', 'rejected');
define('LEAVE_CANCELLED', 'cancelled');

// Library Status
define('BOOK_AVAILABLE', 'available');
define('BOOK_ISSUED', 'issued');
define('BOOK_RESERVED', 'reserved');
define('BOOK_LOST', 'lost');
define('BOOK_DAMAGED', 'damaged');

// Hostel Status
define('ROOM_AVAILABLE', 'available');
define('ROOM_OCCUPIED', 'occupied');
define('ROOM_MAINTENANCE', 'maintenance');
define('ROOM_RESERVED', 'reserved');

// Transport Status
define('VEHICLE_ACTIVE', 'active');
define('VEHICLE_MAINTENANCE', 'maintenance');
define('VEHICLE_OUT_OF_SERVICE', 'out_of_service');

// Notification Types
define('NOTIFICATION_INFO', 'info');
define('NOTIFICATION_SUCCESS', 'success');
define('NOTIFICATION_WARNING', 'warning');
define('NOTIFICATION_ERROR', 'error');
define('NOTIFICATION_URGENT', 'urgent');

// Notification Channels
define('CHANNEL_EMAIL', 'email');
define('CHANNEL_SMS', 'sms');
define('CHANNEL_PUSH', 'push');
define('CHANNEL_IN_APP', 'in_app');

// File Types
define('FILE_TYPE_IMAGE', 'image');
define('FILE_TYPE_DOCUMENT', 'document');
define('FILE_TYPE_SPREADSHEET', 'spreadsheet');
define('FILE_TYPE_PDF', 'pdf');
define('FILE_TYPE_VIDEO', 'video');
define('FILE_TYPE_AUDIO', 'audio');

// Academic Year Status
define('ACADEMIC_YEAR_ACTIVE', 'active');
define('ACADEMIC_YEAR_COMPLETED', 'completed');
define('ACADEMIC_YEAR_UPCOMING', 'upcoming');

// Semester Status
define('SEMESTER_ACTIVE', 'active');
define('SEMESTER_COMPLETED', 'completed');
define('SEMESTER_UPCOMING', 'upcoming');

// Grade Types
define('GRADE_LETTER', 'letter');
define('GRADE_PERCENTAGE', 'percentage');
define('GRADE_POINTS', 'points');
define('GRADE_PASS_FAIL', 'pass_fail');

// Report Types
define('REPORT_STUDENT', 'student');
define('REPORT_FACULTY', 'faculty');
define('REPORT_FINANCIAL', 'financial');
define('REPORT_ACADEMIC', 'academic');
define('REPORT_ATTENDANCE', 'attendance');
define('REPORT_CUSTOM', 'custom');

// Export Formats
define('EXPORT_PDF', 'pdf');
define('EXPORT_EXCEL', 'excel');
define('EXPORT_CSV', 'csv');
define('EXPORT_JSON', 'json');
define('EXPORT_XML', 'xml');

// Pagination
define('DEFAULT_PAGE_SIZE', 25);
define('MAX_PAGE_SIZE', 100);

// Date Formats
define('DATE_FORMAT', 'Y-m-d');
define('DATETIME_FORMAT', 'Y-m-d H:i:s');
define('DISPLAY_DATE_FORMAT', 'd/m/Y');
define('DISPLAY_DATETIME_FORMAT', 'd/m/Y H:i:s');

// Error Codes
define('ERROR_VALIDATION', 'VALIDATION_ERROR');
define('ERROR_AUTHENTICATION', 'AUTH_ERROR');
define('ERROR_AUTHORIZATION', 'AUTHZ_ERROR');
define('ERROR_NOT_FOUND', 'NOT_FOUND');
define('ERROR_SERVER', 'SERVER_ERROR');
define('ERROR_DATABASE', 'DATABASE_ERROR');
define('ERROR_UPLOAD', 'UPLOAD_ERROR');
define('ERROR_PAYMENT', 'PAYMENT_ERROR');

// Success Codes
define('SUCCESS_CREATED', 'CREATED');
define('SUCCESS_UPDATED', 'UPDATED');
define('SUCCESS_DELETED', 'DELETED');
define('SUCCESS_SENT', 'SENT');
define('SUCCESS_PROCESSED', 'PROCESSED');

// Cache Keys
define('CACHE_SETTINGS', 'app_settings');
define('CACHE_PERMISSIONS', 'user_permissions_');
define('CACHE_COURSES', 'courses_list');
define('CACHE_SUBJECTS', 'subjects_list');
define('CACHE_ACADEMIC_YEAR', 'current_academic_year');
define('CACHE_SEMESTER', 'current_semester');

// Session Keys
define('SESSION_USER_ID', 'user_id');
define('SESSION_USER_ROLE', 'user_role');
define('SESSION_USER_PERMISSIONS', 'user_permissions');
define('SESSION_LAST_ACTIVITY', 'last_activity');
define('SESSION_LOGIN_TIME', 'login_time');

// Default Values
define('DEFAULT_AVATAR', '/assets/images/default-avatar.png');
define('DEFAULT_LOGO', '/assets/images/logo.png');
define('DEFAULT_BANNER', '/assets/images/college-banner.jpg');

// API Response Codes
define('API_SUCCESS', 200);
define('API_CREATED', 201);
define('API_BAD_REQUEST', 400);
define('API_UNAUTHORIZED', 401);
define('API_FORBIDDEN', 403);
define('API_NOT_FOUND', 404);
define('API_VALIDATION_ERROR', 422);
define('API_SERVER_ERROR', 500);

// Validation Rules
define('MIN_PASSWORD_LENGTH', 8);
define('MAX_USERNAME_LENGTH', 50);
define('MAX_NAME_LENGTH', 100);
define('MAX_EMAIL_LENGTH', 255);
define('MAX_PHONE_LENGTH', 15);
define('MAX_ADDRESS_LENGTH', 500);

// File Size Limits (in bytes)
define('MAX_PHOTO_SIZE', 2097152); // 2MB
define('MAX_DOCUMENT_SIZE', 10485760); // 10MB
define('MAX_VIDEO_SIZE', 104857600); // 100MB

// Academic Constants
define('MIN_ATTENDANCE_PERCENTAGE', 75);
define('MAX_SUBJECTS_PER_SEMESTER', 10);
define('MAX_STUDENTS_PER_CLASS', 60);
define('MIN_PASSING_MARKS', 40);
define('MAX_MARKS', 100);

// Fee Constants
define('LATE_FEE_PERCENTAGE', 2);
define('REFUND_PROCESSING_DAYS', 7);
define('FEE_DUE_REMINDER_DAYS', [7, 3, 1]);

// Library Constants
define('MAX_BOOKS_PER_STUDENT', 3);
define('MAX_BOOKS_PER_FACULTY', 5);
define('BOOK_ISSUE_DAYS_STUDENT', 14);
define('BOOK_ISSUE_DAYS_FACULTY', 30);
define('FINE_PER_DAY', 2);

// Hostel Constants
define('MAX_STUDENTS_PER_ROOM', 4);
define('HOSTEL_CHECKOUT_TIME', '10:00:00');
define('HOSTEL_CHECKIN_TIME', '22:00:00');

// Transport Constants
define('MAX_STUDENTS_PER_VEHICLE', 50);
define('VEHICLE_MAINTENANCE_INTERVAL', 30); // days

// Communication Constants
define('MAX_MESSAGE_LENGTH', 1000);
define('MAX_ANNOUNCEMENT_LENGTH', 2000);
define('NOTIFICATION_RETENTION_DAYS', 90);

// Backup Constants
define('BACKUP_RETENTION_DAYS', 30);
define('BACKUP_COMPRESSION', true);
define('BACKUP_ENCRYPTION', true);

// Log Levels
define('LOG_EMERGENCY', 'emergency');
define('LOG_ALERT', 'alert');
define('LOG_CRITICAL', 'critical');
define('LOG_ERROR', 'error');
define('LOG_WARNING', 'warning');
define('LOG_NOTICE', 'notice');
define('LOG_INFO', 'info');
define('LOG_DEBUG', 'debug');

// Queue Constants
define('QUEUE_DEFAULT', 'default');
define('QUEUE_HIGH', 'high');
define('QUEUE_LOW', 'low');
define('QUEUE_EMAIL', 'email');
define('QUEUE_SMS', 'sms');
define('QUEUE_REPORTS', 'reports');

// Time Constants
define('SECONDS_PER_MINUTE', 60);
define('MINUTES_PER_HOUR', 60);
define('HOURS_PER_DAY', 24);
define('DAYS_PER_WEEK', 7);
define('WEEKS_PER_MONTH', 4);
define('MONTHS_PER_YEAR', 12);

// Academic Calendar
define('ACADEMIC_YEAR_START_MONTH', 7); // July
define('ACADEMIC_YEAR_END_MONTH', 6); // June
define('SEMESTER_1_MONTHS', [7, 8, 9, 10, 11, 12]); // July to December
define('SEMESTER_2_MONTHS', [1, 2, 3, 4, 5, 6]); // January to June

// System Limits
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_DURATION', 1800); // 30 minutes
define('SESSION_TIMEOUT', 7200); // 2 hours
define('PASSWORD_RESET_EXPIRY', 3600); // 1 hour
define('VERIFICATION_CODE_EXPIRY', 300); // 5 minutes

// Regex Patterns
define('REGEX_EMAIL', '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/');
define('REGEX_PHONE', '/^[+]?[0-9]{10,15}$/');
define('REGEX_USERNAME', '/^[a-zA-Z0-9_]{3,20}$/');
define('REGEX_NAME', '/^[a-zA-Z\s]{2,50}$/');
define('REGEX_ROLL_NUMBER', '/^[A-Z0-9]{6,12}$/');
define('REGEX_EMPLOYEE_ID', '/^[A-Z0-9]{4,10}$/');

// HTTP Methods
define('HTTP_GET', 'GET');
define('HTTP_POST', 'POST');
define('HTTP_PUT', 'PUT');
define('HTTP_DELETE', 'DELETE');
define('HTTP_PATCH', 'PATCH');

// Content Types
define('CONTENT_TYPE_JSON', 'application/json');
define('CONTENT_TYPE_XML', 'application/xml');
define('CONTENT_TYPE_HTML', 'text/html');
define('CONTENT_TYPE_PLAIN', 'text/plain');
define('CONTENT_TYPE_PDF', 'application/pdf');
define('CONTENT_TYPE_EXCEL', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

// Security Headers
define('HEADER_CONTENT_SECURITY_POLICY', 'Content-Security-Policy');
define('HEADER_X_FRAME_OPTIONS', 'X-Frame-Options');
define('HEADER_X_XSS_PROTECTION', 'X-XSS-Protection');
define('HEADER_X_CONTENT_TYPE_OPTIONS', 'X-Content-Type-Options');
define('HEADER_STRICT_TRANSPORT_SECURITY', 'Strict-Transport-Security');

// Default Permissions
define('PERMISSION_CREATE', 'create');
define('PERMISSION_READ', 'read');
define('PERMISSION_UPDATE', 'update');
define('PERMISSION_DELETE', 'delete');
define('PERMISSION_EXPORT', 'export');
define('PERMISSION_IMPORT', 'import');
define('PERMISSION_APPROVE', 'approve');
define('PERMISSION_REJECT', 'reject');

// Module Names
define('MODULE_STUDENTS', 'students');
define('MODULE_FACULTY', 'faculty');
define('MODULE_ACADEMIC', 'academic');
define('MODULE_EXAMINATION', 'examination');
define('MODULE_ATTENDANCE', 'attendance');
define('MODULE_FEES', 'fees');
define('MODULE_LIBRARY', 'library');
define('MODULE_HOSTEL', 'hostel');
define('MODULE_TRANSPORT', 'transport');
define('MODULE_COMMUNICATION', 'communication');
define('MODULE_HR', 'hr');
define('MODULE_ACCOUNTS', 'accounts');
define('MODULE_REPORTS', 'reports');
define('MODULE_SETTINGS', 'settings');

// Default Settings
define('DEFAULT_ACADEMIC_YEAR', date('Y') . '-' . (date('Y') + 1));
define('DEFAULT_SEMESTER', (date('n') >= 7) ? 1 : 2);
define('DEFAULT_LANGUAGE', 'en');
define('DEFAULT_CURRENCY', 'INR');
define('DEFAULT_DATE_FORMAT', 'd/m/Y');
define('DEFAULT_TIME_FORMAT', 'H:i:s');

// Encryption
define('ENCRYPTION_METHOD', 'AES-256-CBC');
define('HASH_ALGORITHM', 'sha256');
define('PASSWORD_HASH_ALGO', PASSWORD_ARGON2ID);

// API Rate Limiting
define('API_RATE_LIMIT_REQUESTS', 100);
define('API_RATE_LIMIT_WINDOW', 3600); // 1 hour

// File Upload
define('UPLOAD_PATH_STUDENTS', 'uploads/students/');
define('UPLOAD_PATH_FACULTY', 'uploads/faculty/');
define('UPLOAD_PATH_DOCUMENTS', 'uploads/documents/');
define('UPLOAD_PATH_LIBRARY', 'uploads/library/');
define('UPLOAD_PATH_REPORTS', 'uploads/reports/');
define('UPLOAD_PATH_TEMP', 'uploads/temp/');

// Image Dimensions
define('AVATAR_WIDTH', 200);
define('AVATAR_HEIGHT', 200);
define('THUMBNAIL_WIDTH', 150);
define('THUMBNAIL_HEIGHT', 150);
define('BANNER_WIDTH', 1200);
define('BANNER_HEIGHT', 400);

// Database Table Prefixes
define('TABLE_PREFIX', '');

// Cache TTL (Time To Live) in seconds
define('CACHE_TTL_SHORT', 300); // 5 minutes
define('CACHE_TTL_MEDIUM', 1800); // 30 minutes
define('CACHE_TTL_LONG', 3600); // 1 hour
define('CACHE_TTL_EXTENDED', 86400); // 24 hours

// Timezone
define('DEFAULT_TIMEZONE', 'Asia/Kolkata');

// Supported Languages
define('SUPPORTED_LANGUAGES', ['en', 'hi', 'ta', 'te', 'kn', 'ml', 'gu', 'bn', 'mr', 'pa']);

// Default Pagination
define('PAGINATION_PER_PAGE', 25);
define('PAGINATION_MAX_LINKS', 10);

// System Maintenance
define('MAINTENANCE_MODE', false);
define('MAINTENANCE_MESSAGE', 'System is under maintenance. Please try again later.');
define('MAINTENANCE_ALLOWED_IPS', ['127.0.0.1', '::1']);

// External API Timeouts
define('API_TIMEOUT', 30);
define('API_CONNECT_TIMEOUT', 10);

// Queue Job Priorities
define('PRIORITY_LOW', 1);
define('PRIORITY_NORMAL', 5);
define('PRIORITY_HIGH', 10);
define('PRIORITY_URGENT', 15);

// System Health Check
define('HEALTH_CHECK_INTERVAL', 300); // 5 minutes
define('HEALTH_CHECK_TIMEOUT', 10);

// Audit Trail
define('AUDIT_ENABLED', true);
define('AUDIT_RETENTION_DAYS', 365);

// Performance Monitoring
define('PERFORMANCE_MONITORING', true);
define('SLOW_QUERY_THRESHOLD', 2); // seconds
define('MEMORY_LIMIT_WARNING', 80); // percentage

// Feature Flags
define('FEATURE_REAL_TIME_NOTIFICATIONS', true);
define('FEATURE_ADVANCED_SEARCH', true);
define('FEATURE_BULK_OPERATIONS', true);
define('FEATURE_MOBILE_APP', true);
define('FEATURE_API_ACCESS', true);
define('FEATURE_MULTI_LANGUAGE', true);
define('FEATURE_DARK_MODE', true);
define('FEATURE_BIOMETRIC_ATTENDANCE', false);