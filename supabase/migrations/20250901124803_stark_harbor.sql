/*
  # Create academic management tables

  1. New Tables
    - `subjects` - Subject information
    - `syllabi` - Course syllabi
    - `academic_sessions` - Academic year sessions
    - `semesters` - Semester information
    - `classes` - Class information
    - `timetables` - Class timetables
    - `academic_calendar` - Academic events calendar

  2. Features
    - Complete academic structure
    - Timetable management
    - Syllabus tracking
    - Academic calendar
    - Session management
*/

-- Academic sessions table
CREATE TABLE academic_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status ENUM('active', 'upcoming', 'completed') DEFAULT 'upcoming',
    is_current BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_dates (start_date, end_date),
    INDEX idx_status (status),
    INDEX idx_current (is_current)
);

-- Semesters table
CREATE TABLE semesters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    number INT NOT NULL,
    course_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_current BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    INDEX idx_course (course_id),
    INDEX idx_number (number),
    INDEX idx_dates (start_date, end_date),
    INDEX idx_current (is_current)
);

-- Subjects table
CREATE TABLE subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(20) UNIQUE NOT NULL,
    description TEXT NULL,
    course_id INT NOT NULL,
    semester_id INT NOT NULL,
    department_id INT NOT NULL,
    credits INT NOT NULL DEFAULT 3,
    theory_hours INT DEFAULT 0,
    practical_hours INT DEFAULT 0,
    tutorial_hours INT DEFAULT 0,
    is_elective BOOLEAN DEFAULT FALSE,
    prerequisite_subjects JSON NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (semester_id) REFERENCES semesters(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT,
    INDEX idx_code (code),
    INDEX idx_course (course_id),
    INDEX idx_semester (semester_id),
    INDEX idx_department (department_id),
    INDEX idx_status (status)
);

-- Faculty subject assignments
CREATE TABLE faculty_subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    faculty_id INT NOT NULL,
    subject_id INT NOT NULL,
    academic_session_id INT NOT NULL,
    is_coordinator BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_session_id) REFERENCES academic_sessions(id) ON DELETE CASCADE,
    UNIQUE KEY unique_assignment (faculty_id, subject_id, academic_session_id),
    INDEX idx_faculty (faculty_id),
    INDEX idx_subject (subject_id),
    INDEX idx_session (academic_session_id)
);

-- Classes table
CREATE TABLE classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    course_id INT NOT NULL,
    semester_id INT NOT NULL,
    section_id INT NOT NULL,
    room_number VARCHAR(20) NULL,
    capacity INT NOT NULL DEFAULT 60,
    class_teacher_id INT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (semester_id) REFERENCES semesters(id) ON DELETE CASCADE,
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
    FOREIGN KEY (class_teacher_id) REFERENCES faculty(id) ON DELETE SET NULL,
    INDEX idx_course (course_id),
    INDEX idx_semester (semester_id),
    INDEX idx_section (section_id),
    INDEX idx_teacher (class_teacher_id),
    INDEX idx_status (status)
);

-- Timetables table
CREATE TABLE timetables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    subject_id INT NOT NULL,
    faculty_id INT NOT NULL,
    day_of_week ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    room_number VARCHAR(20) NULL,
    session_type ENUM('theory', 'practical', 'tutorial') DEFAULT 'theory',
    academic_session_id INT NOT NULL,
    status ENUM('active', 'inactive', 'cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_session_id) REFERENCES academic_sessions(id) ON DELETE CASCADE,
    INDEX idx_class (class_id),
    INDEX idx_subject (subject_id),
    INDEX idx_faculty (faculty_id),
    INDEX idx_day_time (day_of_week, start_time),
    INDEX idx_session (academic_session_id),
    INDEX idx_status (status)
);

-- Syllabi table
CREATE TABLE syllabi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    content LONGTEXT NULL,
    learning_outcomes TEXT NULL,
    assessment_criteria TEXT NULL,
    reference_books TEXT NULL,
    version VARCHAR(10) DEFAULT '1.0',
    effective_from DATE NOT NULL,
    effective_to DATE NULL,
    approved_by INT NULL,
    approved_at TIMESTAMP NULL,
    status ENUM('draft', 'approved', 'archived') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES faculty(id) ON DELETE SET NULL,
    INDEX idx_subject (subject_id),
    INDEX idx_effective_dates (effective_from, effective_to),
    INDEX idx_status (status)
);

-- Academic calendar table
CREATE TABLE academic_calendar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    event_type VARCHAR(100) NOT NULL COMMENT 'exam, holiday, seminar, etc.',
    start_date DATE NOT NULL,
    end_date DATE NULL,
    start_time TIME NULL,
    end_time TIME NULL,
    location VARCHAR(255) NULL,
    target_audience ENUM('all', 'students', 'faculty', 'staff', 'parents') DEFAULT 'all',
    is_holiday BOOLEAN DEFAULT FALSE,
    color VARCHAR(7) DEFAULT '#3b82f6',
    academic_session_id INT NOT NULL,
    created_by INT NOT NULL,
    status ENUM('scheduled', 'ongoing', 'completed', 'cancelled') DEFAULT 'scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (academic_session_id) REFERENCES academic_sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_dates (start_date, end_date),
    INDEX idx_type (event_type),
    INDEX idx_audience (target_audience),
    INDEX idx_session (academic_session_id),
    INDEX idx_status (status)
);

-- Insert sample academic data
INSERT INTO academic_sessions (name, start_date, end_date, status, is_current) VALUES
('2024-25', '2024-07-01', '2025-06-30', 'active', TRUE),
('2025-26', '2025-07-01', '2026-06-30', 'upcoming', FALSE);

INSERT INTO semesters (name, number, course_id, start_date, end_date, is_current) VALUES
-- B.Tech CSE semesters
('Semester 1', 1, 1, '2024-07-01', '2024-12-15', TRUE),
('Semester 2', 2, 1, '2025-01-01', '2025-06-15', FALSE),
('Semester 3', 3, 1, '2025-07-01', '2025-12-15', FALSE),
('Semester 4', 4, 1, '2026-01-01', '2026-06-15', FALSE),

-- B.Tech ECE semesters
('Semester 1', 1, 2, '2024-07-01', '2024-12-15', TRUE),
('Semester 2', 2, 2, '2025-01-01', '2025-06-15', FALSE);

INSERT INTO subjects (name, code, description, course_id, semester_id, department_id, credits, theory_hours, practical_hours) VALUES
-- CSE First Semester
('Programming Fundamentals', 'CS101', 'Introduction to programming concepts', 1, 1, 1, 4, 3, 2),
('Mathematics I', 'MA101', 'Calculus and Linear Algebra', 1, 1, 1, 4, 4, 0),
('Physics', 'PH101', 'Engineering Physics', 1, 1, 1, 3, 2, 2),
('English Communication', 'EN101', 'Technical communication skills', 1, 1, 1, 2, 2, 0),
('Engineering Drawing', 'ED101', 'Technical drawing and CAD', 1, 1, 1, 3, 1, 4),

-- CSE Second Semester
('Data Structures', 'CS201', 'Data structures and algorithms', 1, 2, 1, 4, 3, 2),
('Mathematics II', 'MA201', 'Discrete Mathematics and Statistics', 1, 2, 1, 4, 4, 0),
('Digital Logic Design', 'CS202', 'Digital circuits and logic', 1, 2, 1, 3, 2, 2);

INSERT INTO designations (title, description, level, basic_salary) VALUES
('Professor', 'Senior teaching faculty', 5, 80000.00),
('Associate Professor', 'Mid-level teaching faculty', 4, 60000.00),
('Assistant Professor', 'Junior teaching faculty', 3, 45000.00),
('Lecturer', 'Teaching faculty', 2, 35000.00);

-- Sample academic calendar events
INSERT INTO academic_calendar (title, description, event_type, start_date, end_date, target_audience, academic_session_id, created_by) VALUES
('Semester Begins', 'Start of odd semester 2024-25', 'academic', '2024-07-01', '2024-07-01', 'all', 1, 1),
('Mid-semester Exams', 'Mid-semester examinations', 'exam', '2024-09-15', '2024-09-25', 'students', 1, 1),
('Diwali Holiday', 'Festival holiday', 'holiday', '2024-10-31', '2024-11-02', 'all', 1, 1),
('End Semester Exams', 'Final examinations', 'exam', '2024-12-01', '2024-12-15', 'students', 1, 1),
('Winter Break', 'Semester break', 'holiday', '2024-12-16', '2024-12-31', 'all', 1, 1);