-- Permissions Seeder
-- Insert system permissions

INSERT INTO `permissions` (`name`, `resource`, `description`, `created_at`) VALUES
-- User Management
('create', 'users', 'Create new users', NOW()),
('read', 'users', 'View user information', NOW()),
('update', 'users', 'Update user information', NOW()),
('delete', 'users', 'Delete users', NOW()),
('impersonate', 'users', 'Impersonate other users', NOW()),

-- Student Management
('create', 'students', 'Add new students', NOW()),
('read', 'students', 'View student information', NOW()),
('update', 'students', 'Update student information', NOW()),
('delete', 'students', 'Delete student records', NOW()),
('promote', 'students', 'Promote students to next semester', NOW()),
('transfer', 'students', 'Transfer students between courses', NOW()),
('graduate', 'students', 'Mark students as graduated', NOW()),
('suspend', 'students', 'Suspend student accounts', NOW()),

-- Faculty Management
('create', 'faculty', 'Add new faculty members', NOW()),
('read', 'faculty', 'View faculty information', NOW()),
('update', 'faculty', 'Update faculty information', NOW()),
('delete', 'faculty', 'Delete faculty records', NOW()),
('assign_subjects', 'faculty', 'Assign subjects to faculty', NOW()),

-- Academic Management
('create', 'courses', 'Create new courses', NOW()),
('read', 'courses', 'View course information', NOW()),
('update', 'courses', 'Update course information', NOW()),
('delete', 'courses', 'Delete courses', NOW()),

('create', 'subjects', 'Create new subjects', NOW()),
('read', 'subjects', 'View subject information', NOW()),
('update', 'subjects', 'Update subject information', NOW()),
('delete', 'subjects', 'Delete subjects', NOW()),

('create', 'classes', 'Create new classes', NOW()),
('read', 'classes', 'View class information', NOW()),
('update', 'classes', 'Update class information', NOW()),
('delete', 'classes', 'Delete classes', NOW()),

-- Attendance Management
('mark', 'attendance', 'Mark student attendance', NOW()),
('read', 'attendance', 'View attendance records', NOW()),
('update', 'attendance', 'Update attendance records', NOW()),
('delete', 'attendance', 'Delete attendance records', NOW()),
('bulk_mark', 'attendance', 'Mark attendance for multiple students', NOW()),

-- Examination Management
('create', 'exams', 'Create new examinations', NOW()),
('read', 'exams', 'View examination information', NOW()),
('update', 'exams', 'Update examination information', NOW()),
('delete', 'exams', 'Delete examinations', NOW()),
('schedule', 'exams', 'Schedule examinations', NOW()),

('create', 'results', 'Enter examination results', NOW()),
('read', 'results', 'View examination results', NOW()),
('update', 'results', 'Update examination results', NOW()),
('delete', 'results', 'Delete examination results', NOW()),
('publish', 'results', 'Publish examination results', NOW()),

-- Fee Management
('create', 'fees', 'Create fee structures', NOW()),
('read', 'fees', 'View fee information', NOW()),
('update', 'fees', 'Update fee information', NOW()),
('delete', 'fees', 'Delete fee records', NOW()),
('collect', 'fees', 'Collect fee payments', NOW()),
('waive', 'fees', 'Waive student fees', NOW()),
('refund', 'fees', 'Process fee refunds', NOW()),

-- Library Management
('create', 'library', 'Add new books', NOW()),
('read', 'library', 'View library information', NOW()),
('update', 'library', 'Update library information', NOW()),
('delete', 'library', 'Delete library records', NOW()),
('issue', 'library', 'Issue books to students', NOW()),
('return', 'library', 'Process book returns', NOW()),
('fine', 'library', 'Manage library fines', NOW()),

-- Communication
('create', 'announcements', 'Create announcements', NOW()),
('read', 'announcements', 'View announcements', NOW()),
('update', 'announcements', 'Update announcements', NOW()),
('delete', 'announcements', 'Delete announcements', NOW()),
('publish', 'announcements', 'Publish announcements', NOW()),

('send', 'notifications', 'Send notifications', NOW()),
('read', 'notifications', 'View notifications', NOW()),
('bulk_send', 'notifications', 'Send bulk notifications', NOW()),

-- Reports
('generate', 'reports', 'Generate reports', NOW()),
('read', 'reports', 'View reports', NOW()),
('export', 'reports', 'Export reports', NOW()),
('schedule', 'reports', 'Schedule automated reports', NOW()),

-- System Settings
('read', 'settings', 'View system settings', NOW()),
('update', 'settings', 'Update system settings', NOW()),
('backup', 'settings', 'Create system backups', NOW()),
('restore', 'settings', 'Restore system from backup', NOW()),

-- Hostel Management
('create', 'hostel', 'Create hostel records', NOW()),
('read', 'hostel', 'View hostel information', NOW()),
('update', 'hostel', 'Update hostel information', NOW()),
('delete', 'hostel', 'Delete hostel records', NOW()),
('allocate', 'hostel', 'Allocate rooms to students', NOW()),

-- Transport Management
('create', 'transport', 'Create transport records', NOW()),
('read', 'transport', 'View transport information', NOW()),
('update', 'transport', 'Update transport information', NOW()),
('delete', 'transport', 'Delete transport records', NOW()),
('allocate', 'transport', 'Allocate transport to students', NOW()),

-- HR Management
('create', 'hr', 'Create HR records', NOW()),
('read', 'hr', 'View HR information', NOW()),
('update', 'hr', 'Update HR information', NOW()),
('delete', 'hr', 'Delete HR records', NOW()),
('payroll', 'hr', 'Process payroll', NOW()),

-- Accounts Management
('create', 'accounts', 'Create account entries', NOW()),
('read', 'accounts', 'View account information', NOW()),
('update', 'accounts', 'Update account information', NOW()),
('delete', 'accounts', 'Delete account records', NOW()),
('approve', 'accounts', 'Approve financial transactions', NOW());