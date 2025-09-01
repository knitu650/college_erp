<?php
/**
 * System Constants
 */

// User Types
define('USER_TYPE_ADMIN', 1);
define('USER_TYPE_STUDENT', 2);
define('USER_TYPE_FACULTY', 3);
define('USER_TYPE_STAFF', 4);
define('USER_TYPE_PARENT', 5);

// User Status
define('USER_STATUS_ACTIVE', 1);
define('USER_STATUS_INACTIVE', 0);
define('USER_STATUS_SUSPENDED', 2);
define('USER_STATUS_PENDING', 3);

// Student Status
define('STUDENT_STATUS_ACTIVE', 'active');
define('STUDENT_STATUS_INACTIVE', 'inactive');
define('STUDENT_STATUS_GRADUATED', 'graduated');
define('STUDENT_STATUS_TRANSFERRED', 'transferred');
define('STUDENT_STATUS_SUSPENDED', 'suspended');

// Faculty Status
define('FACULTY_STATUS_ACTIVE', 'active');
define('FACULTY_STATUS_INACTIVE', 'inactive');
define('FACULTY_STATUS_ON_LEAVE', 'on_leave');
define('FACULTY_STATUS_RESIGNED', 'resigned');

// Attendance Status
define('ATTENDANCE_PRESENT', 'present');
define('ATTENDANCE_ABSENT', 'absent');
define('ATTENDANCE_LATE', 'late');
define('ATTENDANCE_EXCUSED', 'excused');

// Fee Status
define('FEE_STATUS_PENDING', 'pending');
define('FEE_STATUS_PAID', 'paid');
define('FEE_STATUS_PARTIAL', 'partial');
define('FEE_STATUS_OVERDUE', 'overdue');
define('FEE_STATUS_CANCELLED', 'cancelled');

// Exam Status
define('EXAM_STATUS_SCHEDULED', 'scheduled');
define('EXAM_STATUS_ONGOING', 'ongoing');
define('EXAM_STATUS_COMPLETED', 'completed');
define('EXAM_STATUS_CANCELLED', 'cancelled');

// Book Status
define('BOOK_STATUS_AVAILABLE', 'available');
define('BOOK_STATUS_ISSUED', 'issued');
define('BOOK_STATUS_RESERVED', 'reserved');
define('BOOK_STATUS_DAMAGED', 'damaged');
define('BOOK_STATUS_LOST', 'lost');

// Hostel Room Status
define('ROOM_STATUS_AVAILABLE', 'available');
define('ROOM_STATUS_OCCUPIED', 'occupied');
define('ROOM_STATUS_MAINTENANCE', 'maintenance');
define('ROOM_STATUS_RESERVED', 'reserved');

// Transport Status
define('TRANSPORT_STATUS_ACTIVE', 'active');
define('TRANSPORT_STATUS_INACTIVE', 'inactive');
define('TRANSPORT_STATUS_MAINTENANCE', 'maintenance');

// Payment Methods
define('PAYMENT_METHOD_CASH', 'cash');
define('PAYMENT_METHOD_BANK', 'bank_transfer');
define('PAYMENT_METHOD_CARD', 'credit_card');
define('PAYMENT_METHOD_ONLINE', 'online');
define('PAYMENT_METHOD_CHEQUE', 'cheque');

// Notification Types
define('NOTIFICATION_TYPE_INFO', 'info');
define('NOTIFICATION_TYPE_SUCCESS', 'success');
define('NOTIFICATION_TYPE_WARNING', 'warning');
define('NOTIFICATION_TYPE_ERROR', 'error');

// File Types
define('FILE_TYPE_IMAGE', 'image');
define('FILE_TYPE_DOCUMENT', 'document');
define('FILE_TYPE_VIDEO', 'video');
define('FILE_TYPE_AUDIO', 'audio');

// Academic Year Status
define('ACADEMIC_YEAR_ACTIVE', 'active');
define('ACADEMIC_YEAR_UPCOMING', 'upcoming');
define('ACADEMIC_YEAR_COMPLETED', 'completed');

// Pagination
define('DEFAULT_PAGE_SIZE', 20);
define('MAX_PAGE_SIZE', 100);

// Cache Durations (in seconds)
define('CACHE_DURATION_SHORT', 300);    // 5 minutes
define('CACHE_DURATION_MEDIUM', 1800);  // 30 minutes
define('CACHE_DURATION_LONG', 3600);    // 1 hour
define('CACHE_DURATION_DAILY', 86400);  // 24 hours

// API Rate Limits
define('API_RATE_LIMIT_GUEST', 100);    // requests per hour
define('API_RATE_LIMIT_USER', 1000);    // requests per hour
define('API_RATE_LIMIT_ADMIN', 10000);  // requests per hour

// System Settings
define('SYSTEM_NAME', 'College ERP System');
define('SYSTEM_VERSION', '1.0.0');
define('SYSTEM_AUTHOR', 'College ERP Team');
?>