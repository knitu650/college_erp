<?php

namespace App\Controllers\Student;

use Core\Classes\Controller;
use App\Models\Student\Student;

class StudentController extends Controller
{
    private $student;
    
    public function __construct()
    {
        parent::__construct();
        $this->middleware('auth');
        $this->middleware('role:student');
        
        // Load current student
        $user = $this->getUser();
        $this->student = $user->student();
        
        if (!$this->student) {
            redirect('/auth/logout');
        }
    }
    
    public function dashboard()
    {
        // Get student statistics
        $stats = [
            'attendance_percentage' => $this->student->getAttendancePercentage(),
            'current_semester_gpa' => $this->student->getSemesterGPA($this->student->semester),
            'overall_gpa' => $this->student->getOverallGPA(),
            'pending_fees' => count($this->student->getPendingFees()),
            'library_books_issued' => count($this->student->libraryBooks()),
            'academic_progress' => $this->student->getAcademicProgress()
        ];
        
        // Get upcoming exams
        $upcomingExams = $this->student->getUpcomingExams(5);
        
        // Get recent results
        $recentResults = $this->student->getRecentResults(5);
        
        // Get today's timetable
        $todayTimetable = $this->getTodayTimetable();
        
        // Get notifications
        $notifications = $this->getUser()->unreadNotifications();
        
        // Get announcements
        $announcements = $this->getRecentAnnouncements();
        
        return $this->view('student/dashboard', [
            'title' => 'Student Dashboard',
            'breadcrumb' => [
                ['title' => 'Dashboard']
            ],
            'student' => $this->student,
            'stats' => $stats,
            'upcoming_exams' => $upcomingExams,
            'recent_results' => $recentResults,
            'today_timetable' => $todayTimetable,
            'notifications' => $notifications,
            'announcements' => $announcements
        ]);
    }
    
    private function getTodayTimetable()
    {
        $today = date('N'); // 1 = Monday, 7 = Sunday
        
        return $this->db->select(
            "SELECT t.*, s.name as subject_name, s.code as subject_code,
                    CONCAT(u.first_name, ' ', u.last_name) as faculty_name,
                    r.room_number, r.building
             FROM timetables t
             INNER JOIN subjects s ON t.subject_id = s.id
             LEFT JOIN faculty f ON t.faculty_id = f.id
             LEFT JOIN users u ON f.user_id = u.id
             LEFT JOIN rooms r ON t.room_id = r.id
             WHERE t.course_id = :course_id 
             AND t.semester = :semester 
             AND t.section = :section
             AND t.day_of_week = :day
             AND t.status = 'active'
             ORDER BY t.start_time",
            [
                ':course_id' => $this->student->course_id,
                ':semester' => $this->student->semester,
                ':section' => $this->student->section,
                ':day' => $today
            ]
        );
    }
    
    private function getRecentAnnouncements($limit = 5)
    {
        return $this->db->select(
            "SELECT a.* FROM announcements a
             WHERE a.status = 'published' 
             AND (a.target_audience = 'all' OR a.target_audience = 'students')
             AND (a.course_id IS NULL OR a.course_id = :course_id)
             ORDER BY a.created_at DESC
             LIMIT :limit",
            [
                ':course_id' => $this->student->course_id,
                ':limit' => $limit
            ]
        );
    }
    
    public function profile()
    {
        return $this->view('student/profile', [
            'title' => 'My Profile',
            'breadcrumb' => [
                ['title' => 'Dashboard', 'url' => '/student/dashboard'],
                ['title' => 'Profile']
            ],
            'student' => $this->student,
            'user' => $this->getUser()
        ]);
    }
    
    public function updateProfile()
    {
        $this->verifyCsrfToken();
        
        $data = $this->validate([
            'first_name' => 'required|max:100',
            'last_name' => 'required|max:100',
            'phone' => 'phone',
            'emergency_contact_name' => 'max:100',
            'emergency_contact_phone' => 'phone',
            'emergency_contact_relation' => 'max:50',
            'address' => 'max:500',
            'city' => 'max:100',
            'state' => 'max:100',
            'pincode' => 'regex:/^[0-9]{6}$/',
            'medical_conditions' => 'max:1000',
            'allergies' => 'max:1000'
        ]);
        
        // Update user data
        $userData = [
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'phone' => $data['phone']
        ];
        
        $this->getUser()->update($userData);
        
        // Update student data
        $studentData = array_intersect_key($data, array_flip([
            'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_relation',
            'address', 'city', 'state', 'pincode', 'medical_conditions', 'allergies'
        ]));
        
        $this->student->update($studentData);
        
        $this->logActivity('profile_updated', 'Student updated profile information');
        
        if ($this->request->isAjax()) {
            return $this->jsonSuccess('Profile updated successfully');
        }
        
        return $this->redirectWithSuccess('/student/profile', 'Profile updated successfully');
    }
    
    public function attendance()
    {
        $startDate = $this->request->get('start_date', date('Y-m-01'));
        $endDate = $this->request->get('end_date', date('Y-m-t'));
        
        // Get attendance records
        $attendance = $this->db->select(
            "SELECT sa.*, s.name as subject_name, s.code as subject_code
             FROM student_attendance sa
             LEFT JOIN subjects s ON sa.subject_id = s.id
             WHERE sa.student_id = :student_id 
             AND sa.date BETWEEN :start_date AND :end_date
             ORDER BY sa.date DESC, sa.created_at DESC",
            [
                ':student_id' => $this->student->id,
                ':start_date' => $startDate,
                ':end_date' => $endDate
            ]
        );
        
        // Calculate statistics
        $totalClasses = count($attendance);
        $presentClasses = count(array_filter($attendance, function($record) {
            return in_array($record['status'], ['present', 'late']);
        }));
        
        $attendancePercentage = $totalClasses > 0 ? round(($presentClasses / $totalClasses) * 100, 2) : 0;
        
        // Get subject-wise attendance
        $subjectAttendance = $this->getSubjectWiseAttendance($startDate, $endDate);
        
        return $this->view('student/attendance', [
            'title' => 'My Attendance',
            'breadcrumb' => [
                ['title' => 'Dashboard', 'url' => '/student/dashboard'],
                ['title' => 'Attendance']
            ],
            'attendance' => $attendance,
            'stats' => [
                'total_classes' => $totalClasses,
                'present_classes' => $presentClasses,
                'absent_classes' => $totalClasses - $presentClasses,
                'percentage' => $attendancePercentage
            ],
            'subject_attendance' => $subjectAttendance,
            'start_date' => $startDate,
            'end_date' => $endDate
        ]);
    }
    
    private function getSubjectWiseAttendance($startDate, $endDate)
    {
        return $this->db->select(
            "SELECT s.name as subject_name, s.code as subject_code,
                    COUNT(*) as total_classes,
                    SUM(CASE WHEN sa.status IN ('present', 'late') THEN 1 ELSE 0 END) as present_classes,
                    ROUND((SUM(CASE WHEN sa.status IN ('present', 'late') THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as percentage
             FROM student_attendance sa
             INNER JOIN subjects s ON sa.subject_id = s.id
             WHERE sa.student_id = :student_id 
             AND sa.date BETWEEN :start_date AND :end_date
             GROUP BY s.id, s.name, s.code
             ORDER BY s.name",
            [
                ':student_id' => $this->student->id,
                ':start_date' => $startDate,
                ':end_date' => $endDate
            ]
        );
    }
    
    public function results()
    {
        $semester = $this->request->get('semester', $this->student->semester);
        
        // Get results for specified semester
        $results = $this->db->select(
            "SELECT r.*, e.name as exam_name, e.exam_date, e.max_marks,
                    s.name as subject_name, s.code as subject_code, s.credits,
                    et.name as exam_type
             FROM results r
             INNER JOIN exams e ON r.exam_id = e.id
             INNER JOIN subjects s ON e.subject_id = s.id
             INNER JOIN exam_types et ON e.exam_type_id = et.id
             WHERE r.student_id = :student_id AND s.semester = :semester
             ORDER BY e.exam_date DESC, s.name",
            [
                ':student_id' => $this->student->id,
                ':semester' => $semester
            ]
        );
        
        // Calculate semester statistics
        $semesterStats = $this->calculateSemesterStats($results);
        
        // Get all semesters for dropdown
        $semesters = $this->getStudentSemesters();
        
        return $this->view('student/results', [
            'title' => 'My Results',
            'breadcrumb' => [
                ['title' => 'Dashboard', 'url' => '/student/dashboard'],
                ['title' => 'Results']
            ],
            'results' => $results,
            'semester_stats' => $semesterStats,
            'semesters' => $semesters,
            'current_semester' => $semester
        ]);
    }
    
    private function calculateSemesterStats($results)
    {
        if (empty($results)) {
            return [
                'total_subjects' => 0,
                'total_marks' => 0,
                'obtained_marks' => 0,
                'percentage' => 0,
                'gpa' => 0,
                'grade' => 'N/A'
            ];
        }
        
        $totalMarks = array_sum(array_column($results, 'max_marks'));
        $obtainedMarks = array_sum(array_column($results, 'marks'));
        $percentage = $totalMarks > 0 ? round(($obtainedMarks / $totalMarks) * 100, 2) : 0;
        
        $marks = array_column($results, 'marks');
        $credits = array_column($results, 'credits');
        $gpa = calculateGPA($marks, $credits);
        
        return [
            'total_subjects' => count($results),
            'total_marks' => $totalMarks,
            'obtained_marks' => $obtainedMarks,
            'percentage' => $percentage,
            'gpa' => $gpa,
            'grade' => getGradeLetter($percentage)
        ];
    }
    
    private function getStudentSemesters()
    {
        $course = $this->student->course();
        $semesters = [];
        
        for ($i = 1; $i <= ($course['duration_semesters'] ?? 8); $i++) {
            if ($i <= $this->student->semester) {
                $semesters[] = [
                    'number' => $i,
                    'name' => "Semester $i"
                ];
            }
        }
        
        return $semesters;
    }
    
    public function timetable()
    {
        $week = $this->request->get('week', date('Y-W'));
        
        // Get timetable for the week
        $timetable = $this->student->getTimetable();
        
        // Group by day
        $weeklyTimetable = [];
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        
        foreach ($days as $index => $day) {
            $dayNumber = $index + 1;
            $weeklyTimetable[$day] = array_filter($timetable, function($class) use ($dayNumber) {
                return $class['day_of_week'] == $dayNumber;
            });
            
            // Sort by start time
            usort($weeklyTimetable[$day], function($a, $b) {
                return strcmp($a['start_time'], $b['start_time']);
            });
        }
        
        return $this->view('student/timetable', [
            'title' => 'My Timetable',
            'breadcrumb' => [
                ['title' => 'Dashboard', 'url' => '/student/dashboard'],
                ['title' => 'Timetable']
            ],
            'timetable' => $weeklyTimetable,
            'current_week' => $week,
            'student' => $this->student
        ]);
    }
    
    public function fees()
    {
        // Get fee structure
        $feeStructure = $this->student->fees();
        
        // Get payment history
        $payments = $this->student->payments();
        
        // Get pending fees
        $pendingFees = $this->student->getPendingFees();
        
        // Calculate totals
        $totalFees = array_sum(array_column($feeStructure, 'fee_amount'));
        $totalPaid = $this->student->getTotalFeesPaid();
        $totalPending = $totalFees - $totalPaid;
        
        return $this->view('student/fees', [
            'title' => 'My Fees',
            'breadcrumb' => [
                ['title' => 'Dashboard', 'url' => '/student/dashboard'],
                ['title' => 'Fees']
            ],
            'fee_structure' => $feeStructure,
            'payments' => $payments,
            'pending_fees' => $pendingFees,
            'totals' => [
                'total_fees' => $totalFees,
                'total_paid' => $totalPaid,
                'total_pending' => $totalPending
            ]
        ]);
    }
    
    public function library()
    {
        // Get issued books
        $issuedBooks = $this->student->libraryBooks();
        
        // Get library history
        $libraryHistory = $this->db->select(
            "SELECT bi.*, b.title, b.isbn, b.author, b.publisher
             FROM book_issues bi
             INNER JOIN books b ON bi.book_id = b.id
             WHERE bi.student_id = :student_id
             ORDER BY bi.issue_date DESC
             LIMIT 20",
            [':student_id' => $this->student->id]
        );
        
        // Get fines
        $fines = $this->db->select(
            "SELECT f.*, b.title as book_title
             FROM library_fines f
             INNER JOIN book_issues bi ON f.issue_id = bi.id
             INNER JOIN books b ON bi.book_id = b.id
             WHERE bi.student_id = :student_id AND f.status = 'pending'
             ORDER BY f.created_at DESC",
            [':student_id' => $this->student->id]
        );
        
        $totalFines = array_sum(array_column($fines, 'amount'));
        
        return $this->view('student/library', [
            'title' => 'Library',
            'breadcrumb' => [
                ['title' => 'Dashboard', 'url' => '/student/dashboard'],
                ['title' => 'Library']
            ],
            'issued_books' => $issuedBooks,
            'library_history' => $libraryHistory,
            'fines' => $fines,
            'total_fines' => $totalFines
        ]);
    }
    
    public function documents()
    {
        // Get uploaded documents
        $documents = $this->student->documents();
        
        // Get required document types
        $requiredDocuments = $this->getRequiredDocuments();
        
        return $this->view('student/documents', [
            'title' => 'My Documents',
            'breadcrumb' => [
                ['title' => 'Dashboard', 'url' => '/student/dashboard'],
                ['title' => 'Documents']
            ],
            'documents' => $documents,
            'required_documents' => $requiredDocuments
        ]);
    }
    
    private function getRequiredDocuments()
    {
        return [
            'photo' => 'Passport Size Photo',
            'birth_certificate' => 'Birth Certificate',
            'mark_sheet_10' => '10th Mark Sheet',
            'mark_sheet_12' => '12th Mark Sheet',
            'transfer_certificate' => 'Transfer Certificate',
            'character_certificate' => 'Character Certificate',
            'caste_certificate' => 'Caste Certificate (if applicable)',
            'income_certificate' => 'Income Certificate',
            'aadhaar_card' => 'Aadhaar Card',
            'pan_card' => 'PAN Card (if available)',
            'passport' => 'Passport (if available)'
        ];
    }
    
    public function uploadDocument()
    {
        $this->verifyCsrfToken();
        
        $data = $this->validate([
            'document_type' => 'required|in:' . implode(',', array_keys($this->getRequiredDocuments())),
            'document' => 'required|file|mimes:jpg,jpeg,png,pdf|size:5120' // 5MB
        ]);
        
        // Handle file upload
        $uploadResult = $this->upload(
            $this->request->file('document'),
            "uploads/students/{$this->student->student_id}/documents/",
            ['jpg', 'jpeg', 'png', 'pdf']
        );
        
        if (!$uploadResult['success']) {
            return $this->jsonError('File upload failed');
        }
        
        // Save document record
        $this->db->insert('student_documents', [
            'student_id' => $this->student->id,
            'document_type' => $data['document_type'],
            'document_name' => $this->getRequiredDocuments()[$data['document_type']],
            'file_path' => $uploadResult['path'],
            'file_size' => $uploadResult['size'],
            'mime_type' => $uploadResult['type'],
            'uploaded_by' => $this->getUserId()
        ]);
        
        $this->logActivity('document_uploaded', "Uploaded {$data['document_type']} document");
        
        return $this->jsonSuccess('Document uploaded successfully');
    }
    
    public function downloadDocument($documentId)
    {
        $document = $this->db->selectOne(
            "SELECT * FROM student_documents WHERE id = :id AND student_id = :student_id",
            [':id' => $documentId, ':student_id' => $this->student->id]
        );
        
        if (!$document) {
            abort(404, 'Document not found');
        }
        
        $filePath = public_path($document['file_path']);
        
        if (!file_exists($filePath)) {
            abort(404, 'File not found');
        }
        
        return response()->download($filePath, $document['document_name']);
    }
    
    public function examSchedule()
    {
        $upcomingExams = $this->student->getUpcomingExams(20);
        
        return $this->view('student/exam-schedule', [
            'title' => 'Exam Schedule',
            'breadcrumb' => [
                ['title' => 'Dashboard', 'url' => '/student/dashboard'],
                ['title' => 'Exam Schedule']
            ],
            'exams' => $upcomingExams
        ]);
    }
    
    public function notifications()
    {
        $page = (int) $this->request->get('page', 1);
        $perPage = 20;
        
        $notifications = $this->paginate(
            "SELECT * FROM notifications WHERE user_id = {$this->getUserId()} ORDER BY created_at DESC",
            $page,
            $perPage
        );
        
        return $this->view('student/notifications', [
            'title' => 'Notifications',
            'breadcrumb' => [
                ['title' => 'Dashboard', 'url' => '/student/dashboard'],
                ['title' => 'Notifications']
            ],
            'notifications' => $notifications
        ]);
    }
    
    public function markNotificationRead($notificationId)
    {
        $this->getUser()->markNotificationAsRead($notificationId);
        
        return $this->jsonSuccess('Notification marked as read');
    }
    
    public function markAllNotificationsRead()
    {
        $this->getUser()->markAllNotificationsAsRead();
        
        return $this->jsonSuccess('All notifications marked as read');
    }
}