<?php
namespace App\Controllers\Student;

use Core\Classes\Controller;
use App\Models\Student\Student;

/**
 * Student Controller
 */
class StudentController extends Controller
{
    private Student $studentModel;

    public function __construct()
    {
        parent::__construct();
        $this->requireAuth();
        $this->studentModel = new Student();
    }

    public function dashboard(): void
    {
        $user = $this->getUser();
        $student = $this->studentModel->where('user_id', $user['id'])->first();
        
        if (!$student) {
            $this->session->flash('error', 'Student profile not found');
            $this->redirect('/login');
        }
        
        $this->setPageTitle('Student Dashboard');
        
        // Get dashboard data
        $attendancePercentage = $this->studentModel->getAttendancePercentage($student['id']);
        $feeStatus = $this->studentModel->getFeeStatus($student['id']);
        $recentResults = $this->studentModel->getRecentExamResults($student['id']);
        $upcomingExams = $this->getUpcomingExams($student['id']);
        $notifications = $this->getNotifications($student['id']);
        
        $this->view->setLayout('student');
        $this->render('student/dashboard', [
            'student' => $student,
            'attendance_percentage' => $attendancePercentage,
            'fee_status' => $feeStatus,
            'recent_results' => $recentResults,
            'upcoming_exams' => $upcomingExams,
            'notifications' => $notifications
        ]);
    }

    public function profile(): void
    {
        $user = $this->getUser();
        $student = $this->studentModel->where('user_id', $user['id'])->first();
        
        $this->setPageTitle('My Profile');
        $this->setBreadcrumb([
            ['title' => 'Dashboard', 'url' => '/student/dashboard'],
            ['title' => 'Profile', 'url' => '/student/profile']
        ]);
        
        // Get related data
        $documents = $this->studentModel->getDocuments($student['id']);
        $parents = $this->getParentDetails($student['id']);
        
        $this->view->setLayout('student');
        $this->render('student/profile', [
            'student' => $student,
            'documents' => $documents,
            'parents' => $parents
        ]);
    }

    public function updateProfile(): void
    {
        $user = $this->getUser();
        $student = $this->studentModel->where('user_id', $user['id'])->first();
        
        $data = $this->validate($_POST, [
            'phone' => 'required|regex:/^[0-9]{10}$/',
            'address' => 'required|max:500',
            'city' => 'required|max:100',
            'state' => 'required|max:100',
            'postal_code' => 'required|regex:/^[0-9]{6}$/'
        ]);
        
        // Handle photo upload
        $photoPath = $this->upload('photo', 'students/photos');
        if ($photoPath) {
            $data['photo'] = $photoPath;
        }
        
        if ($this->studentModel->update($student['id'], $data)) {
            $this->session->flash('success', 'Profile updated successfully');
        } else {
            $this->session->flash('error', 'Failed to update profile');
        }
        
        $this->redirectBack();
    }

    public function attendance(): void
    {
        $user = $this->getUser();
        $student = $this->studentModel->where('user_id', $user['id'])->first();
        
        $this->setPageTitle('My Attendance');
        $this->setBreadcrumb([
            ['title' => 'Dashboard', 'url' => '/student/dashboard'],
            ['title' => 'Attendance', 'url' => '/student/attendance']
        ]);
        
        // Get attendance data
        $currentMonth = date('Y-m');
        $attendanceData = $this->getStudentAttendance($student['id'], $currentMonth);
        $monthlyStats = $this->getMonthlyAttendanceStats($student['id']);
        
        $this->view->setLayout('student');
        $this->render('student/attendance', [
            'student' => $student,
            'attendance_data' => $attendanceData,
            'monthly_stats' => $monthlyStats,
            'current_month' => $currentMonth
        ]);
    }

    public function fees(): void
    {
        $user = $this->getUser();
        $student = $this->studentModel->where('user_id', $user['id'])->first();
        
        $this->setPageTitle('Fee Details');
        $this->setBreadcrumb([
            ['title' => 'Dashboard', 'url' => '/student/dashboard'],
            ['title' => 'Fees', 'url' => '/student/fees']
        ]);
        
        // Get fee data
        $feeStructure = $this->getFeeStructure($student['course_id']);
        $payments = $this->getPaymentHistory($student['id']);
        $feeStatus = $this->studentModel->getFeeStatus($student['id']);
        
        $this->view->setLayout('student');
        $this->render('student/fees', [
            'student' => $student,
            'fee_structure' => $feeStructure,
            'payments' => $payments,
            'fee_status' => $feeStatus
        ]);
    }

    public function results(): void
    {
        $user = $this->getUser();
        $student = $this->studentModel->where('user_id', $user['id'])->first();
        
        $this->setPageTitle('Exam Results');
        $this->setBreadcrumb([
            ['title' => 'Dashboard', 'url' => '/student/dashboard'],
            ['title' => 'Results', 'url' => '/student/results']
        ]);
        
        // Get results data
        $results = $this->getExamResults($student['id']);
        $semester_results = $this->getSemesterResults($student['id']);
        
        $this->view->setLayout('student');
        $this->render('student/results', [
            'student' => $student,
            'results' => $results,
            'semester_results' => $semester_results
        ]);
    }

    public function timetable(): void
    {
        $user = $this->getUser();
        $student = $this->studentModel->where('user_id', $user['id'])->first();
        
        $this->setPageTitle('My Timetable');
        $this->setBreadcrumb([
            ['title' => 'Dashboard', 'url' => '/student/dashboard'],
            ['title' => 'Timetable', 'url' => '/student/timetable']
        ]);
        
        // Get timetable data
        $timetable = $this->getStudentTimetable($student['section_id']);
        
        $this->view->setLayout('student');
        $this->render('student/timetable', [
            'student' => $student,
            'timetable' => $timetable
        ]);
    }

    private function getUpcomingExams(int $studentId): array
    {
        $sql = "
            SELECT 
                e.name,
                e.start_date,
                e.end_date,
                s.name as subject_name,
                e.total_marks
            FROM exams e
            JOIN exam_subjects es ON e.id = es.exam_id
            JOIN subjects s ON es.subject_id = s.id
            JOIN students st ON st.course_id = s.course_id
            WHERE st.id = :student_id
            AND e.start_date >= CURDATE()
            AND e.status = 'scheduled'
            ORDER BY e.start_date
            LIMIT 5
        ";
        
        return $this->db->raw($sql, ['student_id' => $studentId]);
    }

    private function getNotifications(int $studentId): array
    {
        $sql = "
            SELECT n.*
            FROM notifications n
            LEFT JOIN notification_recipients nr ON n.id = nr.notification_id
            WHERE (nr.recipient_id = :student_id AND nr.recipient_type = 'student')
            OR n.target_audience = 'all'
            OR n.target_audience = 'students'
            ORDER BY n.created_at DESC
            LIMIT 10
        ";
        
        return $this->db->raw($sql, ['student_id' => $studentId]);
    }

    private function getParentDetails(int $studentId): array
    {
        return $this->db->table('parents')
                       ->where('student_id', $studentId)
                       ->get();
    }

    private function getStudentAttendance(int $studentId, string $month): array
    {
        $sql = "
            SELECT 
                date,
                status,
                subject_name,
                faculty_name,
                remarks
            FROM student_attendance sa
            LEFT JOIN subjects s ON sa.subject_id = s.id
            LEFT JOIN faculty f ON sa.faculty_id = f.id
            WHERE sa.student_id = :student_id
            AND DATE_FORMAT(sa.date, '%Y-%m') = :month
            ORDER BY sa.date DESC
        ";
        
        return $this->db->raw($sql, [
            'student_id' => $studentId,
            'month' => $month
        ]);
    }

    private function getMonthlyAttendanceStats(int $studentId): array
    {
        $sql = "
            SELECT 
                DATE_FORMAT(date, '%Y-%m') as month,
                COUNT(*) as total_days,
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
                ROUND((SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as percentage
            FROM student_attendance
            WHERE student_id = :student_id
            AND date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(date, '%Y-%m')
            ORDER BY month DESC
        ";
        
        return $this->db->raw($sql, ['student_id' => $studentId]);
    }

    private function getFeeStructure(int $courseId): array
    {
        return $this->db->table('fee_structures')
                       ->where('course_id', $courseId)
                       ->where('status', 'active')
                       ->get();
    }

    private function getPaymentHistory(int $studentId): array
    {
        $sql = "
            SELECT 
                p.*,
                fs.fee_type,
                p.amount,
                p.payment_date,
                p.payment_method,
                p.transaction_id,
                p.status
            FROM payments p
            JOIN fee_structures fs ON p.fee_structure_id = fs.id
            WHERE p.student_id = :student_id
            ORDER BY p.payment_date DESC
        ";
        
        return $this->db->raw($sql, ['student_id' => $studentId]);
    }

    private function getExamResults(int $studentId): array
    {
        $sql = "
            SELECT 
                e.name as exam_name,
                s.name as subject_name,
                m.marks_obtained,
                m.total_marks,
                m.grade,
                ROUND((m.marks_obtained / m.total_marks) * 100, 2) as percentage,
                m.created_at
            FROM marks m
            JOIN exams e ON m.exam_id = e.id
            JOIN subjects s ON m.subject_id = s.id
            WHERE m.student_id = :student_id
            ORDER BY e.start_date DESC
        ";
        
        return $this->db->raw($sql, ['student_id' => $studentId]);
    }

    private function getSemesterResults(int $studentId): array
    {
        $sql = "
            SELECT 
                sem.name as semester_name,
                AVG(m.marks_obtained) as average_marks,
                AVG((m.marks_obtained / m.total_marks) * 100) as average_percentage,
                COUNT(DISTINCT s.id) as total_subjects
            FROM marks m
            JOIN exams e ON m.exam_id = e.id
            JOIN subjects s ON m.subject_id = s.id
            JOIN semesters sem ON e.semester_id = sem.id
            WHERE m.student_id = :student_id
            GROUP BY sem.id, sem.name
            ORDER BY sem.order_number
        ";
        
        return $this->db->raw($sql, ['student_id' => $studentId]);
    }

    private function getStudentTimetable(int $sectionId): array
    {
        $sql = "
            SELECT 
                tt.*,
                s.name as subject_name,
                s.code as subject_code,
                CONCAT(f.first_name, ' ', f.last_name) as faculty_name,
                c.name as class_name
            FROM timetables tt
            JOIN subjects s ON tt.subject_id = s.id
            JOIN faculty f ON tt.faculty_id = f.id
            JOIN classes c ON tt.class_id = c.id
            WHERE tt.section_id = :section_id
            AND tt.status = 'active'
            ORDER BY 
                FIELD(tt.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'),
                tt.start_time
        ";
        
        return $this->db->raw($sql, ['section_id' => $sectionId]);
    }
}
?>