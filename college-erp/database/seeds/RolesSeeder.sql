-- Roles Seeder
-- Insert default roles and permissions

INSERT INTO `roles` (`name`, `display_name`, `description`, `is_system`, `created_at`) VALUES
('super_admin', 'Super Administrator', 'Full system access with all permissions', 1, NOW()),
('admin', 'Administrator', 'System administration with most permissions', 1, NOW()),
('principal', 'Principal', 'College principal with academic and administrative oversight', 1, NOW()),
('hod', 'Head of Department', 'Department head with faculty and student management', 1, NOW()),
('teacher', 'Teacher', 'Teaching faculty with class and student management', 1, NOW()),
('staff', 'Staff', 'Non-teaching staff with limited administrative access', 1, NOW()),
('student', 'Student', 'Student access to personal information and academic records', 1, NOW()),
('parent', 'Parent/Guardian', 'Parent access to child information and communication', 1, NOW()),
('accountant', 'Accountant', 'Financial management and fee collection', 1, NOW()),
('librarian', 'Librarian', 'Library management and book operations', 1, NOW()),
('hostel_warden', 'Hostel Warden', 'Hostel management and student accommodation', 1, NOW()),
('transport_manager', 'Transport Manager', 'Transport and vehicle management', 1, NOW());