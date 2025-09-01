/*
  # Create student management tables

  1. New Tables
    - `students` - Main student information
    - `courses` - Academic courses
    - `departments` - Academic departments
    - `batches` - Student batches/years
    - `sections` - Class sections
    - `student_documents` - Student document uploads
    - `parents` - Parent/guardian information
    - `student_fees` - Fee structure for students
    - `admissions` - Admission applications

  2. Security
    - Proper foreign key constraints
    - Indexes for performance
    - Data validation constraints

  3. Features
    - Complete student profile management
    - Parent/guardian tracking
    - Document management
    - Fee tracking
    - Admission workflow
*/

-- Departments table
CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(10) UNIQUE NOT NULL,
    description TEXT NULL,
    head_of_department_id INT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_code (code),
    INDEX idx_status (status),
    INDEX idx_hod (head_of_department_id)
);

-- Courses table
CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(20) UNIQUE NOT NULL,
    description TEXT NULL,
    department_id INT NOT NULL,
    duration_years INT NOT NULL DEFAULT 4,
    total_semesters INT NOT NULL DEFAULT 8,
    total_credits INT NOT NULL DEFAULT 120,
    eligibility TEXT NULL,
    fees DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT,
    INDEX idx_code (code),
    INDEX idx_department (department_id),
    INDEX idx_status (status)
);

-- Batches table
CREATE TABLE batches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    start_year YEAR NOT NULL,
    end_year YEAR NOT NULL,
    course_id INT NOT NULL,
    status ENUM('active', 'completed', 'upcoming') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE RESTRICT,
    INDEX idx_course (course_id),
    INDEX idx_years (start_year, end_year),
    INDEX idx_status (status)
);

-- Sections table
CREATE TABLE sections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(10) NOT NULL,
    batch_id INT NOT NULL,
    capacity INT NOT NULL DEFAULT 60,
    class_teacher_id INT NULL,
    room_number VARCHAR(20) NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (batch_id) REFERENCES batches(id) ON DELETE RESTRICT,
    INDEX idx_batch (batch_id),
    INDEX idx_teacher (class_teacher_id),
    INDEX idx_status (status)
);

-- Students table
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NULL,
    roll_number VARCHAR(20) UNIQUE NOT NULL,
    registration_number VARCHAR(30) UNIQUE NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    phone VARCHAR(15) NOT NULL,
    date_of_birth DATE NOT NULL,
    gender ENUM('male', 'female', 'other') NOT NULL,
    blood_group VARCHAR(5) NULL,
    religion VARCHAR(50) NULL,
    category VARCHAR(20) NULL COMMENT 'General, OBC, SC, ST, etc.',
    nationality VARCHAR(50) DEFAULT 'Indian',
    
    -- Address Information
    address TEXT NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    country VARCHAR(100) DEFAULT 'India',
    postal_code VARCHAR(10) NOT NULL,
    
    -- Academic Information
    course_id INT NOT NULL,
    batch_id INT NOT NULL,
    section_id INT NULL,
    admission_date DATE NOT NULL,
    graduation_date DATE NULL,
    
    -- Documents and Photos
    photo VARCHAR(255) NULL,
    
    -- Status and Tracking
    status ENUM('active', 'inactive', 'graduated', 'transferred', 'suspended') DEFAULT 'active',
    parent_id INT NULL,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE RESTRICT,
    FOREIGN KEY (batch_id) REFERENCES batches(id) ON DELETE RESTRICT,
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE SET NULL,
    
    INDEX idx_roll_number (roll_number),
    INDEX idx_registration_number (registration_number),
    INDEX idx_email (email),
    INDEX idx_phone (phone),
    INDEX idx_course (course_id),
    INDEX idx_batch (batch_id),
    INDEX idx_section (section_id),
    INDEX idx_status (status),
    INDEX idx_admission_date (admission_date),
    INDEX idx_name (first_name, last_name)
);

-- Parents/Guardians table
CREATE TABLE parents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    type ENUM('father', 'mother', 'guardian') NOT NULL,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NULL,
    phone VARCHAR(15) NOT NULL,
    occupation VARCHAR(100) NULL,
    annual_income DECIMAL(12,2) NULL,
    address TEXT NULL,
    relationship VARCHAR(50) NULL,
    is_emergency_contact BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    INDEX idx_student (student_id),
    INDEX idx_type (type),
    INDEX idx_phone (phone),
    INDEX idx_email (email)
);

-- Student documents table
CREATE TABLE student_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    document_type VARCHAR(100) NOT NULL COMMENT 'photo, birth_certificate, marksheet, etc.',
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
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_student (student_id),
    INDEX idx_type (document_type),
    INDEX idx_verified (is_verified)
);

-- Student fees table
CREATE TABLE student_fees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    fee_type VARCHAR(100) NOT NULL COMMENT 'tuition, library, hostel, transport, etc.',
    amount DECIMAL(10,2) NOT NULL,
    due_date DATE NOT NULL,
    status ENUM('pending', 'paid', 'partial', 'overdue', 'cancelled') DEFAULT 'pending',
    academic_year VARCHAR(10) NOT NULL,
    semester INT NULL,
    late_fee DECIMAL(10,2) DEFAULT 0.00,
    discount DECIMAL(10,2) DEFAULT 0.00,
    remarks TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    INDEX idx_student (student_id),
    INDEX idx_fee_type (fee_type),
    INDEX idx_status (status),
    INDEX idx_due_date (due_date),
    INDEX idx_academic_year (academic_year)
);

-- Fee payments table
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    fee_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_method ENUM('cash', 'bank_transfer', 'credit_card', 'online', 'cheque') NOT NULL,
    transaction_id VARCHAR(255) NULL,
    reference_number VARCHAR(255) NULL,
    bank_name VARCHAR(255) NULL,
    status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'completed',
    gateway_response TEXT NULL,
    processed_by INT NULL,
    remarks TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE RESTRICT,
    FOREIGN KEY (fee_id) REFERENCES student_fees(id) ON DELETE RESTRICT,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_student (student_id),
    INDEX idx_fee (fee_id),
    INDEX idx_payment_date (payment_date),
    INDEX idx_transaction_id (transaction_id),
    INDEX idx_status (status)
);

-- Admissions table
CREATE TABLE admissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_number VARCHAR(20) UNIQUE NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(15) NOT NULL,
    date_of_birth DATE NOT NULL,
    gender ENUM('male', 'female', 'other') NOT NULL,
    
    -- Academic Information
    course_id INT NOT NULL,
    previous_qualification VARCHAR(255) NOT NULL,
    previous_marks DECIMAL(5,2) NULL,
    previous_institution VARCHAR(255) NULL,
    
    -- Address
    address TEXT NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    postal_code VARCHAR(10) NOT NULL,
    
    -- Application Status
    status ENUM('pending', 'approved', 'rejected', 'cancelled') DEFAULT 'pending',
    application_date DATE NOT NULL,
    interview_date DATE NULL,
    admission_date DATE NULL,
    rejection_reason TEXT NULL,
    processed_by INT NULL,
    
    -- Documents
    documents_verified BOOLEAN DEFAULT FALSE,
    fees_paid BOOLEAN DEFAULT FALSE,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE RESTRICT,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_application_number (application_number),
    INDEX idx_email (email),
    INDEX idx_phone (phone),
    INDEX idx_course (course_id),
    INDEX idx_status (status),
    INDEX idx_application_date (application_date)
);

-- Insert sample data
INSERT INTO departments (name, code, description) VALUES
('Computer Science & Engineering', 'CSE', 'Department of Computer Science and Engineering'),
('Electronics & Communication', 'ECE', 'Department of Electronics and Communication Engineering'),
('Mechanical Engineering', 'MECH', 'Department of Mechanical Engineering'),
('Civil Engineering', 'CIVIL', 'Department of Civil Engineering'),
('Electrical Engineering', 'EEE', 'Department of Electrical and Electronics Engineering');

INSERT INTO courses (name, code, description, department_id, duration_years, total_semesters, fees) VALUES
('Bachelor of Technology in Computer Science', 'B.Tech CSE', 'Four year undergraduate program in Computer Science', 1, 4, 8, 400000.00),
('Bachelor of Technology in Electronics', 'B.Tech ECE', 'Four year undergraduate program in Electronics', 2, 4, 8, 380000.00),
('Bachelor of Technology in Mechanical', 'B.Tech MECH', 'Four year undergraduate program in Mechanical', 3, 4, 8, 350000.00),
('Bachelor of Technology in Civil', 'B.Tech CIVIL', 'Four year undergraduate program in Civil', 4, 4, 8, 340000.00),
('Master of Technology in Computer Science', 'M.Tech CSE', 'Two year postgraduate program in Computer Science', 1, 2, 4, 200000.00);

INSERT INTO batches (name, start_year, end_year, course_id) VALUES
('CSE 2024-28', 2024, 2028, 1),
('ECE 2024-28', 2024, 2028, 2),
('MECH 2024-28', 2024, 2028, 3),
('CIVIL 2024-28', 2024, 2028, 4);

INSERT INTO sections (name, batch_id, capacity) VALUES
('A', 1, 60),
('B', 1, 60),
('A', 2, 60),
('A', 3, 60),
('A', 4, 60);