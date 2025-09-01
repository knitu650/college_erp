/*
  # Create attendance management tables

  1. New Tables
    - `student_attendance` - Daily student attendance
    - `attendance_sessions` - Class session tracking
    - `biometric_logs` - Biometric device logs
    - `attendance_reports` - Generated attendance reports

  2. Features
    - Daily attendance tracking
    - Subject-wise attendance
    - Biometric integration
    - Automated reporting
    - Leave management integration
*/

-- Student attendance table
CREATE TABLE student_attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    class_id INT NOT NULL,
    subject_id INT NOT NULL,
    faculty_id INT NOT NULL,
    date DATE NOT NULL,
    session_time TIME NOT NULL,
    status ENUM('present', 'absent', 'late', 'excused') NOT NULL DEFAULT 'absent',
    marked_at TIMESTAMP NOT NULL,
    marked_by INT NOT NULL,
    device_id VARCHAR(50) NULL COMMENT 'Biometric device ID',
    latitude DECIMAL(10, 8) NULL,
    longitude DECIMAL(11, 8) NULL,
    remarks TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE,
    FOREIGN KEY (marked_by) REFERENCES users(id) ON DELETE RESTRICT,
    
    UNIQUE KEY unique_attendance (student_id, class_id, subject_id, date, session_time),
    INDEX idx_student (student_id),
    INDEX idx_class (class_id),
    INDEX idx_subject (subject_id),
    INDEX idx_faculty (faculty_id),
    INDEX idx_date (date),
    INDEX idx_status (status),
    INDEX idx_marked_by (marked_by)
);

-- Attendance sessions table (for tracking class sessions)
CREATE TABLE attendance_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    subject_id INT NOT NULL,
    faculty_id INT NOT NULL,
    date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    session_type ENUM('theory', 'practical', 'tutorial') NOT NULL,
    topic VARCHAR(255) NULL,
    room_number VARCHAR(20) NULL,
    total_students INT DEFAULT 0,
    present_students INT DEFAULT 0,
    absent_students INT DEFAULT 0,
    attendance_percentage DECIMAL(5,2) DEFAULT 0.00,
    session_status ENUM('scheduled', 'ongoing', 'completed', 'cancelled') DEFAULT 'scheduled',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    
    INDEX idx_class (class_id),
    INDEX idx_subject (subject_id),
    INDEX idx_faculty (faculty_id),
    INDEX idx_date (date),
    INDEX idx_session_type (session_type),
    INDEX idx_status (session_status)
);

-- Biometric logs table
CREATE TABLE biometric_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    device_id VARCHAR(50) NOT NULL,
    user_id INT NOT NULL,
    biometric_id VARCHAR(100) NOT NULL COMMENT 'Fingerprint ID or card ID',
    timestamp TIMESTAMP NOT NULL,
    log_type ENUM('check_in', 'check_out', 'attendance') NOT NULL,
    location VARCHAR(255) NULL,
    device_info JSON NULL,
    processed BOOLEAN DEFAULT FALSE,
    processed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_device (device_id),
    INDEX idx_user (user_id),
    INDEX idx_biometric (biometric_id),
    INDEX idx_timestamp (timestamp),
    INDEX idx_type (log_type),
    INDEX idx_processed (processed)
);

-- Attendance summary table (for quick reporting)
CREATE TABLE attendance_summary (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    month CHAR(7) NOT NULL COMMENT 'YYYY-MM format',
    total_classes INT DEFAULT 0,
    classes_attended INT DEFAULT 0,
    classes_absent INT DEFAULT 0,
    attendance_percentage DECIMAL(5,2) DEFAULT 0.00,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    
    UNIQUE KEY unique_summary (student_id, subject_id, month),
    INDEX idx_student (student_id),
    INDEX idx_subject (subject_id),
    INDEX idx_month (month),
    INDEX idx_percentage (attendance_percentage)
);

-- Attendance reports table
CREATE TABLE attendance_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    report_type ENUM('daily', 'weekly', 'monthly', 'semester', 'custom') NOT NULL,
    filters JSON NOT NULL COMMENT 'Report filters and parameters',
    generated_by INT NOT NULL,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    file_path VARCHAR(500) NULL,
    file_size INT NULL,
    status ENUM('generating', 'completed', 'failed') DEFAULT 'generating',
    error_message TEXT NULL,
    expires_at TIMESTAMP NULL,
    
    FOREIGN KEY (generated_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_type (report_type),
    INDEX idx_generated_by (generated_by),
    INDEX idx_generated_at (generated_at),
    INDEX idx_status (status)
);

-- Student leave applications table
CREATE TABLE student_leave_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    leave_type ENUM('sick', 'personal', 'emergency', 'family', 'other') NOT NULL,
    from_date DATE NOT NULL,
    to_date DATE NOT NULL,
    total_days INT NOT NULL,
    reason TEXT NOT NULL,
    supporting_documents VARCHAR(500) NULL,
    status ENUM('pending', 'approved', 'rejected', 'cancelled') DEFAULT 'pending',
    applied_date DATE NOT NULL,
    approved_by INT NULL,
    approved_date DATE NULL,
    rejection_reason TEXT NULL,
    parent_approval BOOLEAN DEFAULT FALSE,
    parent_approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_student (student_id),
    INDEX idx_dates (from_date, to_date),
    INDEX idx_status (status),
    INDEX idx_leave_type (leave_type),
    INDEX idx_applied_date (applied_date)
);

-- Attendance rules table
CREATE TABLE attendance_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rule_name VARCHAR(100) NOT NULL,
    rule_type ENUM('minimum_percentage', 'consecutive_absence', 'late_penalty') NOT NULL,
    course_id INT NULL,
    subject_id INT NULL,
    rule_value DECIMAL(5,2) NOT NULL,
    action ENUM('warning', 'detention', 'parent_notification', 'debarment') NOT NULL,
    description TEXT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    INDEX idx_rule_type (rule_type),
    INDEX idx_course (course_id),
    INDEX idx_subject (subject_id),
    INDEX idx_active (is_active)
);

-- Attendance violations table
CREATE TABLE attendance_violations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    rule_id INT NOT NULL,
    subject_id INT NULL,
    violation_date DATE NOT NULL,
    current_percentage DECIMAL(5,2) NULL,
    action_taken ENUM('warning_sent', 'parent_notified', 'detention_assigned', 'debarment_initiated') NOT NULL,
    resolved BOOLEAN DEFAULT FALSE,
    resolved_at TIMESTAMP NULL,
    resolved_by INT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (rule_id) REFERENCES attendance_rules(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_student (student_id),
    INDEX idx_rule (rule_id),
    INDEX idx_subject (subject_id),
    INDEX idx_violation_date (violation_date),
    INDEX idx_resolved (resolved)
);

-- Insert default attendance rules
INSERT INTO attendance_rules (rule_name, rule_type, rule_value, action, description, is_active) VALUES
('Minimum 75% Attendance', 'minimum_percentage', 75.00, 'warning', 'Students must maintain at least 75% attendance', TRUE),
('Consecutive Absence Warning', 'consecutive_absence', 3.00, 'parent_notification', 'Alert when student is absent for 3 consecutive days', TRUE),
('Debarment Rule', 'minimum_percentage', 65.00, 'debarment', 'Students with less than 65% attendance may be debarred from exams', TRUE);

-- Create triggers for automatic attendance summary updates
DELIMITER //

CREATE TRIGGER update_attendance_summary_after_insert
AFTER INSERT ON student_attendance
FOR EACH ROW
BEGIN
    INSERT INTO attendance_summary (student_id, subject_id, month, total_classes, classes_attended, classes_absent, attendance_percentage)
    VALUES (
        NEW.student_id,
        NEW.subject_id,
        DATE_FORMAT(NEW.date, '%Y-%m'),
        1,
        CASE WHEN NEW.status = 'present' THEN 1 ELSE 0 END,
        CASE WHEN NEW.status = 'absent' THEN 1 ELSE 0 END,
        CASE WHEN NEW.status = 'present' THEN 100.00 ELSE 0.00 END
    )
    ON DUPLICATE KEY UPDATE
        total_classes = total_classes + 1,
        classes_attended = classes_attended + CASE WHEN NEW.status = 'present' THEN 1 ELSE 0 END,
        classes_absent = classes_absent + CASE WHEN NEW.status = 'absent' THEN 1 ELSE 0 END,
        attendance_percentage = ROUND((classes_attended / total_classes) * 100, 2);
END//

CREATE TRIGGER update_attendance_summary_after_update
AFTER UPDATE ON student_attendance
FOR EACH ROW
BEGIN
    DECLARE old_attended INT DEFAULT 0;
    DECLARE old_absent INT DEFAULT 0;
    DECLARE new_attended INT DEFAULT 0;
    DECLARE new_absent INT DEFAULT 0;
    
    SET old_attended = CASE WHEN OLD.status = 'present' THEN 1 ELSE 0 END;
    SET old_absent = CASE WHEN OLD.status = 'absent' THEN 1 ELSE 0 END;
    SET new_attended = CASE WHEN NEW.status = 'present' THEN 1 ELSE 0 END;
    SET new_absent = CASE WHEN NEW.status = 'absent' THEN 1 ELSE 0 END;
    
    UPDATE attendance_summary 
    SET 
        classes_attended = classes_attended - old_attended + new_attended,
        classes_absent = classes_absent - old_absent + new_absent,
        attendance_percentage = ROUND((classes_attended / total_classes) * 100, 2)
    WHERE 
        student_id = NEW.student_id 
        AND subject_id = NEW.subject_id 
        AND month = DATE_FORMAT(NEW.date, '%Y-%m');
END//

DELIMITER ;