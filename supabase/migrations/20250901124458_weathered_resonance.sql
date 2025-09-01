/*
  # Create users table and related authentication tables

  1. New Tables
    - `users` - Main users table for authentication
    - `roles` - User roles (admin, student, faculty, etc.)
    - `permissions` - System permissions
    - `user_roles` - User role assignments
    - `role_permissions` - Role permission assignments
    - `user_permissions` - Direct user permission assignments
    - `password_resets` - Password reset tokens

  2. Security
    - All tables have proper indexes
    - Password field is properly secured
    - Email verification system included
    - Password reset functionality

  3. Features
    - Role-based access control
    - Permission system
    - Email verification
    - Password reset
    - User activity tracking
*/

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    email_verified_at TIMESTAMP NULL,
    password VARCHAR(255) NOT NULL,
    user_type TINYINT NOT NULL DEFAULT 2 COMMENT '1=Admin, 2=Student, 3=Faculty, 4=Staff, 5=Parent',
    status TINYINT NOT NULL DEFAULT 1 COMMENT '0=Inactive, 1=Active, 2=Suspended, 3=Pending',
    phone VARCHAR(15) NULL,
    avatar VARCHAR(255) NULL,
    last_login_at TIMESTAMP NULL,
    last_login_ip VARCHAR(45) NULL,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_email (email),
    INDEX idx_user_type (user_type),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
);

-- Roles table
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    display_name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    is_system BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_name (name)
);

-- Permissions table
CREATE TABLE permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    display_name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    module VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_name (name),
    INDEX idx_module (module)
);

-- User roles junction table
CREATE TABLE user_roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    role_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_role (user_id, role_id),
    INDEX idx_user_id (user_id),
    INDEX idx_role_id (role_id)
);

-- Role permissions junction table
CREATE TABLE role_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE,
    UNIQUE KEY unique_role_permission (role_id, permission_id),
    INDEX idx_role_id (role_id),
    INDEX idx_permission_id (permission_id)
);

-- User permissions (direct assignments)
CREATE TABLE user_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    permission_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_permission (user_id, permission_id),
    INDEX idx_user_id (user_id),
    INDEX idx_permission_id (permission_id)
);

-- Password resets table
CREATE TABLE password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_email (email),
    INDEX idx_token (token),
    INDEX idx_expires_at (expires_at)
);

-- Insert default admin user
INSERT INTO users (name, email, password, user_type, status, created_at) VALUES
('Administrator', 'admin@college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 1, NOW());

-- Insert default roles
INSERT INTO roles (name, display_name, description, is_system) VALUES
('admin', 'Administrator', 'Full system access', TRUE),
('student', 'Student', 'Student portal access', TRUE),
('faculty', 'Faculty', 'Faculty portal access', TRUE),
('staff', 'Staff', 'Staff portal access', TRUE),
('parent', 'Parent', 'Parent portal access', TRUE);

-- Insert default permissions
INSERT INTO permissions (name, display_name, description, module) VALUES
-- User Management
('users.view', 'View Users', 'View user listings', 'users'),
('users.create', 'Create Users', 'Create new users', 'users'),
('users.edit', 'Edit Users', 'Edit user information', 'users'),
('users.delete', 'Delete Users', 'Delete users', 'users'),

-- Student Management
('students.view', 'View Students', 'View student listings', 'students'),
('students.create', 'Create Students', 'Create new students', 'students'),
('students.edit', 'Edit Students', 'Edit student information', 'students'),
('students.delete', 'Delete Students', 'Delete students', 'students'),

-- Faculty Management
('faculty.view', 'View Faculty', 'View faculty listings', 'faculty'),
('faculty.create', 'Create Faculty', 'Create new faculty', 'faculty'),
('faculty.edit', 'Edit Faculty', 'Edit faculty information', 'faculty'),
('faculty.delete', 'Delete Faculty', 'Delete faculty', 'faculty'),

-- Academic Management
('courses.view', 'View Courses', 'View course listings', 'courses'),
('courses.create', 'Create Courses', 'Create new courses', 'courses'),
('courses.edit', 'Edit Courses', 'Edit course information', 'courses'),
('courses.delete', 'Delete Courses', 'Delete courses', 'courses'),

-- Examination Management
('exams.view', 'View Exams', 'View exam listings', 'exams'),
('exams.create', 'Create Exams', 'Create new exams', 'exams'),
('exams.edit', 'Edit Exams', 'Edit exam information', 'exams'),
('exams.delete', 'Delete Exams', 'Delete exams', 'exams'),

-- Attendance Management
('attendance.view', 'View Attendance', 'View attendance records', 'attendance'),
('attendance.mark', 'Mark Attendance', 'Mark student attendance', 'attendance'),
('attendance.edit', 'Edit Attendance', 'Edit attendance records', 'attendance'),

-- Fee Management
('fees.view', 'View Fees', 'View fee records', 'fees'),
('fees.create', 'Create Fees', 'Create fee structures', 'fees'),
('fees.collect', 'Collect Fees', 'Collect fee payments', 'fees'),
('fees.refund', 'Refund Fees', 'Process fee refunds', 'fees'),

-- Reports
('reports.view', 'View Reports', 'View system reports', 'reports'),
('reports.export', 'Export Reports', 'Export reports to various formats', 'reports'),

-- System Settings
('settings.view', 'View Settings', 'View system settings', 'settings'),
('settings.edit', 'Edit Settings', 'Modify system settings', 'settings');

-- Assign permissions to admin role
INSERT INTO role_permissions (role_id, permission_id)
SELECT 1, id FROM permissions;

-- Assign admin role to admin user
INSERT INTO user_roles (user_id, role_id) VALUES (1, 1);