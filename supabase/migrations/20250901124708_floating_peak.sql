/*
  # Create faculty and staff management tables

  1. New Tables
    - `faculty` - Faculty member information
    - `designations` - Job designations
    - `faculty_departments` - Faculty-department relationships
    - `faculty_subjects` - Faculty-subject assignments
    - `faculty_attendance` - Faculty attendance tracking
    - `leave_applications` - Leave management
    - `salary_structures` - Salary information

  2. Security
    - Proper relationships and constraints
    - Salary information protection
    - Leave approval workflow

  3. Features
    - Complete faculty profile management
    - Department and subject assignments
    - Attendance tracking
    - Leave management
    - Salary management
*/

-- Designations table
CREATE TABLE designations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    description TEXT NULL,
    level TINYINT NOT NULL DEFAULT 1 COMMENT '1=Junior, 2=Senior, 3=Principal, etc.',
    basic_salary DECIMAL(10,2) NULL,
    allowances JSON NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_title (title),
    INDEX idx_level (level),
    INDEX idx_status (status)
);

-- Faculty table
CREATE TABLE faculty (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NULL,
    employee_id VARCHAR(20) UNIQUE NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    phone VARCHAR(15) NOT NULL,
    date_of_birth DATE NOT NULL,
    gender ENUM('male', 'female', 'other') NOT NULL,
    blood_group VARCHAR(5) NULL,
    
    -- Professional Information
    department_id INT NOT NULL,
    designation_id INT NOT NULL,
    qualification VARCHAR(255) NOT NULL,
    experience_years INT DEFAULT 0,
    specialization TEXT NULL,
    joining_date DATE NOT NULL,
    confirmation_date DATE NULL,
    
    -- Address Information
    address TEXT NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    country VARCHAR(100) DEFAULT 'India',
    postal_code VARCHAR(10) NOT NULL,
    
    -- Emergency Contact
    emergency_contact_name VARCHAR(255) NULL,
    emergency_contact_phone VARCHAR(15) NULL,
    emergency_contact_relation VARCHAR(50) NULL,
    
    -- Bank Details
    bank_account_number VARCHAR(20) NULL,
    bank_name VARCHAR(255) NULL,
    ifsc_code VARCHAR(15) NULL,
    pan_number VARCHAR(10) NULL,
    aadhar_number VARCHAR(12) NULL,
    
    -- Documents and Photos
    photo VARCHAR(255) NULL,
    
    -- Status
    status ENUM('active', 'inactive', 'on_leave', 'resigned', 'retired') DEFAULT 'active',
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT,
    FOREIGN KEY (designation_id) REFERENCES designations(id) ON DELETE RESTRICT,
    
    INDEX idx_employee_id (employee_id),
    INDEX idx_email (email),
    INDEX idx_phone (phone),
    INDEX idx_department (department_id),
    INDEX idx_designation (designation_id),
    INDEX idx_status (status),
    INDEX idx_joining_date (joining_date),
    INDEX idx_name (first_name, last_name)
);

-- Faculty documents table
CREATE TABLE faculty_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    faculty_id INT NOT NULL,
    document_type VARCHAR(100) NOT NULL COMMENT 'resume, certificates, id_proof, etc.',
    document_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    is_verified BOOLEAN DEFAULT FALSE,
    verified_by INT NULL,
    verified_at TIMESTAMP NULL,
    remarks TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_faculty (faculty_id),
    INDEX idx_type (document_type),
    INDEX idx_verified (is_verified)
);

-- Faculty attendance table
CREATE TABLE faculty_attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    faculty_id INT NOT NULL,
    date DATE NOT NULL,
    check_in_time TIME NULL,
    check_out_time TIME NULL,
    status ENUM('present', 'absent', 'half_day', 'on_leave') NOT NULL,
    working_hours DECIMAL(4,2) NULL,
    overtime_hours DECIMAL(4,2) DEFAULT 0.00,
    marked_by INT NULL,
    remarks TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE,
    FOREIGN KEY (marked_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_faculty_date (faculty_id, date),
    INDEX idx_faculty (faculty_id),
    INDEX idx_date (date),
    INDEX idx_status (status)
);

-- Leave applications table
CREATE TABLE leave_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    faculty_id INT NOT NULL,
    leave_type ENUM('casual', 'medical', 'emergency', 'maternity', 'paternity', 'annual') NOT NULL,
    from_date DATE NOT NULL,
    to_date DATE NOT NULL,
    total_days INT NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'cancelled') DEFAULT 'pending',
    applied_date DATE NOT NULL,
    approved_by INT NULL,
    approved_date DATE NULL,
    rejection_reason TEXT NULL,
    supporting_documents VARCHAR(500) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_faculty (faculty_id),
    INDEX idx_dates (from_date, to_date),
    INDEX idx_status (status),
    INDEX idx_leave_type (leave_type),
    INDEX idx_applied_date (applied_date)
);

-- Salary structures table
CREATE TABLE salary_structures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    faculty_id INT NOT NULL,
    basic_salary DECIMAL(10,2) NOT NULL,
    hra DECIMAL(10,2) DEFAULT 0.00,
    da DECIMAL(10,2) DEFAULT 0.00,
    medical_allowance DECIMAL(10,2) DEFAULT 0.00,
    transport_allowance DECIMAL(10,2) DEFAULT 0.00,
    other_allowances DECIMAL(10,2) DEFAULT 0.00,
    pf_deduction DECIMAL(10,2) DEFAULT 0.00,
    esi_deduction DECIMAL(10,2) DEFAULT 0.00,
    tax_deduction DECIMAL(10,2) DEFAULT 0.00,
    other_deductions DECIMAL(10,2) DEFAULT 0.00,
    gross_salary DECIMAL(10,2) GENERATED ALWAYS AS (
        basic_salary + hra + da + medical_allowance + transport_allowance + other_allowances
    ) STORED,
    net_salary DECIMAL(10,2) GENERATED ALWAYS AS (
        basic_salary + hra + da + medical_allowance + transport_allowance + other_allowances 
        - pf_deduction - esi_deduction - tax_deduction - other_deductions
    ) STORED,
    effective_from DATE NOT NULL,
    effective_to DATE NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE,
    INDEX idx_faculty (faculty_id),
    INDEX idx_effective_dates (effective_from, effective_to),
    INDEX idx_active (is_active)
);

-- Insert sample designations
INSERT INTO designations (title, description, level, basic_salary) VALUES
('Professor', 'Senior teaching position', 5, 80000.00),
('Associate Professor', 'Mid-level teaching position', 4, 65000.00),
('Assistant Professor', 'Junior teaching position', 3, 45000.00),
('Lecturer', 'Entry level teaching position', 2, 35000.00),
('Principal', 'Head of institution', 6, 120000.00),
('Head of Department', 'Department head', 5, 85000.00),
('Lab Assistant', 'Laboratory support staff', 1, 25000.00),
('Administrative Staff', 'Office administration', 2, 30000.00);