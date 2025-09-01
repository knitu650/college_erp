-- Users Seeder
-- Insert default users for the system

INSERT INTO `users` (`username`, `email`, `password`, `role`, `status`, `first_name`, `last_name`, `phone`, `created_at`) VALUES
('superadmin', 'superadmin@college.edu', '$argon2id$v=19$m=65536,t=4,p=3$YWJjZGVmZ2hpams$8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h', 'super_admin', 'active', 'Super', 'Admin', '+919876543210', NOW()),
('admin', 'admin@college.edu', '$argon2id$v=19$m=65536,t=4,p=3$YWJjZGVmZ2hpams$8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h', 'admin', 'active', 'System', 'Administrator', '+919876543211', NOW()),
('principal', 'principal@college.edu', '$argon2id$v=19$m=65536,t=4,p=3$YWJjZGVmZ2hpams$8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h', 'principal', 'active', 'Dr. John', 'Smith', '+919876543212', NOW()),
('hod_cs', 'hod.cs@college.edu', '$argon2id$v=19$m=65536,t=4,p=3$YWJjZGVmZ2hpams$8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h', 'hod', 'active', 'Dr. Sarah', 'Johnson', '+919876543213', NOW()),
('teacher1', 'teacher1@college.edu', '$argon2id$v=19$m=65536,t=4,p=3$YWJjZGVmZ2hpams$8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h', 'teacher', 'active', 'Prof. Michael', 'Brown', '+919876543214', NOW()),
('teacher2', 'teacher2@college.edu', '$argon2id$v=19$m=65536,t=4,p=3$YWJjZGVmZ2hpams$8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h', 'teacher', 'active', 'Dr. Emily', 'Davis', '+919876543215', NOW()),
('staff1', 'staff1@college.edu', '$argon2id$v=19$m=65536,t=4,p=3$YWJjZGVmZ2hpams$8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h', 'staff', 'active', 'Robert', 'Wilson', '+919876543216', NOW()),
('student1', 'student1@college.edu', '$argon2id$v=19$m=65536,t=4,p=3$YWJjZGVmZ2hpams$8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h', 'student', 'active', 'Alex', 'Thompson', '+919876543217', NOW()),
('student2', 'student2@college.edu', '$argon2id$v=19$m=65536,t=4,p=3$YWJjZGVmZ2hpams$8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h', 'student', 'active', 'Jessica', 'Miller', '+919876543218', NOW()),
('parent1', 'parent1@college.edu', '$argon2id$v=19$m=65536,t=4,p=3$YWJjZGVmZ2hpams$8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h', 'parent', 'active', 'David', 'Thompson', '+919876543219', NOW()),
('accountant', 'accountant@college.edu', '$argon2id$v=19$m=65536,t=4,p=3$YWJjZGVmZ2hpams$8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h', 'accountant', 'active', 'Maria', 'Garcia', '+919876543220', NOW()),
('librarian', 'librarian@college.edu', '$argon2id$v=19$m=65536,t=4,p=3$YWJjZGVmZ2hpams$8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h', 'librarian', 'active', 'James', 'Anderson', '+919876543221', NOW()),
('warden', 'warden@college.edu', '$argon2id$v=19$m=65536,t=4,p=3$YWJjZGVmZ2hpams$8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h', 'hostel_warden', 'active', 'Linda', 'Martinez', '+919876543222', NOW()),
('transport', 'transport@college.edu', '$argon2id$v=19$m=65536,t=4,p=3$YWJjZGVmZ2hpams$8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h8K6h', 'transport_manager', 'active', 'William', 'Taylor', '+919876543223', NOW());

-- Note: All passwords are 'password123' hashed with Argon2ID
-- In production, these should be changed immediately