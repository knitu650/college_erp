<?php

namespace App\Controllers;

use Core\Classes\Controller;

class HomeController extends Controller
{
    public function index()
    {
        if ($this->auth->check()) {
            return $this->redirectToDashboard();
        }
        
        // Get public information
        $stats = $this->getPublicStats();
        $announcements = $this->getPublicAnnouncements();
        $events = $this->getUpcomingEvents();
        
        return $this->view('home', [
            'title' => config('app.name'),
            'stats' => $stats,
            'announcements' => $announcements,
            'events' => $events
        ]);
    }
    
    public function dashboard()
    {
        $this->requireAuth();
        
        $user = $this->getUser();
        
        switch ($user->role) {
            case ROLE_SUPER_ADMIN:
            case ROLE_ADMIN:
                return $this->adminDashboard();
                
            case ROLE_PRINCIPAL:
            case ROLE_HOD:
            case ROLE_TEACHER:
            case ROLE_STAFF:
                return $this->facultyDashboard();
                
            case ROLE_STUDENT:
                return $this->studentDashboard();
                
            case ROLE_PARENT:
                return $this->parentDashboard();
                
            case ROLE_ACCOUNTANT:
                return $this->accountantDashboard();
                
            case ROLE_LIBRARIAN:
                return $this->librarianDashboard();
                
            case ROLE_HOSTEL_WARDEN:
                return $this->hostelDashboard();
                
            case ROLE_TRANSPORT_MANAGER:
                return $this->transportDashboard();
                
            default:
                return $this->view('dashboard/default', [
                    'title' => 'Dashboard',
                    'user' => $user
                ]);
        }
    }
    
    private function adminDashboard()
    {
        $stats = [
            'total_students' => $this->getTotalStudents(),
            'total_faculty' => $this->getTotalFaculty(),
            'total_courses' => $this->getTotalCourses(),
            'total_revenue' => $this->getTotalRevenue(),
            'pending_admissions' => $this->getPendingAdmissions(),
            'today_attendance' => $this->getTodayAttendance(),
        ];
        
        $recentActivities = $this->getRecentActivities();
        $upcomingEvents = $this->getUpcomingEvents();
        $pendingApprovals = $this->getPendingApprovals();
        
        return $this->view('admin/dashboard', [
            'title' => 'Admin Dashboard',
            'stats' => $stats,
            'recent_activities' => $recentActivities,
            'upcoming_events' => $upcomingEvents,
            'pending_approvals' => $pendingApprovals
        ]);
    }
    
    private function studentDashboard()
    {
        $user = $this->getUser();
        $student = $user->student();
        
        if (!$student) {
            return $this->redirect('/auth/logout');
        }
        
        $stats = [
            'attendance_percentage' => $student->getAttendancePercentage(),
            'current_gpa' => $student->getSemesterGPA($student->semester),
            'overall_gpa' => $student->getOverallGPA(),
            'pending_fees' => count($student->getPendingFees()),
            'library_books' => count($student->libraryBooks()),
        ];
        
        $upcomingExams = $student->getUpcomingExams();
        $recentResults = $student->getRecentResults(5);
        $timetable = $student->getTimetable();
        $notifications = $user->unreadNotifications();
        
        return $this->view('student/dashboard', [
            'title' => 'Student Dashboard',
            'student' => $student,
            'stats' => $stats,
            'upcoming_exams' => $upcomingExams,
            'recent_results' => $recentResults,
            'timetable' => $timetable,
            'notifications' => $notifications
        ]);
    }
    
    private function facultyDashboard()
    {
        $user = $this->getUser();
        $faculty = $user->faculty();
        
        if (!$faculty) {
            return $this->redirect('/auth/logout');
        }
        
        $stats = [
            'classes_today' => $this->getClassesToday($faculty->id),
            'total_students' => $this->getFacultyStudentCount($faculty->id),
            'pending_evaluations' => $this->getPendingEvaluations($faculty->id),
            'attendance_marked' => $this->getTodayAttendanceMarked($faculty->id),
        ];
        
        $todaySchedule = $this->getTodaySchedule($faculty->id);
        $upcomingExams = $this->getFacultyUpcomingExams($faculty->id);
        $notifications = $user->unreadNotifications();
        
        return $this->view('faculty/dashboard', [
            'title' => 'Faculty Dashboard',
            'faculty' => $faculty,
            'stats' => $stats,
            'today_schedule' => $todaySchedule,
            'upcoming_exams' => $upcomingExams,
            'notifications' => $notifications
        ]);
    }
    
    private function redirectToDashboard()
    {
        $user = $this->auth->user();
        
        switch ($user->role) {
            case ROLE_SUPER_ADMIN:
            case ROLE_ADMIN:
                return $this->redirect('/admin/dashboard');
            case ROLE_STUDENT:
                return $this->redirect('/student/dashboard');
            case ROLE_TEACHER:
            case ROLE_STAFF:
                return $this->redirect('/faculty/dashboard');
            case ROLE_PARENT:
                return $this->redirect('/parent/dashboard');
            default:
                return $this->redirect('/dashboard');
        }
    }
    
    // Helper methods for dashboard data
    
    private function getTotalStudents()
    {
        return $this->db->selectOne("SELECT COUNT(*) as count FROM students WHERE status = 'active'")['count'];
    }
    
    private function getTotalFaculty()
    {
        return $this->db->selectOne("SELECT COUNT(*) as count FROM faculty WHERE status = 'active'")['count'];
    }
    
    private function getTotalCourses()
    {
        return $this->db->selectOne("SELECT COUNT(*) as count FROM courses WHERE status = 'active'")['count'];
    }
    
    private function getTotalRevenue()
    {
        $result = $this->db->selectOne(
            "SELECT SUM(amount) as total FROM payments WHERE status = 'success' AND YEAR(created_at) = YEAR(NOW())"
        );
        return $result['total'] ?: 0;
    }
    
    private function getPendingAdmissions()
    {
        return $this->db->selectOne("SELECT COUNT(*) as count FROM admissions WHERE status = 'pending'")['count'];
    }
    
    private function getTodayAttendance()
    {
        $today = date('Y-m-d');
        $total = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM student_attendance WHERE date = :date",
            [':date' => $today]
        )['count'];
        
        $present = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM student_attendance WHERE date = :date AND status IN ('present', 'late')",
            [':date' => $today]
        )['count'];
        
        return [
            'total' => $total,
            'present' => $present,
            'percentage' => $total > 0 ? round(($present / $total) * 100, 2) : 0
        ];
    }
    
    private function getPublicStats()
    {
        return [
            'total_students' => $this->getTotalStudents(),
            'total_faculty' => $this->getTotalFaculty(),
            'total_courses' => $this->getTotalCourses(),
            'establishment_year' => config('app.establishment_year', '2000')
        ];
    }
    
    private function getPublicAnnouncements($limit = 5)
    {
        return $this->db->select(
            "SELECT * FROM announcements WHERE status = 'published' AND visibility = 'public' 
             ORDER BY created_at DESC LIMIT :limit",
            [':limit' => $limit]
        );
    }
    
    private function getUpcomingEvents($limit = 5)
    {
        return $this->db->select(
            "SELECT * FROM events WHERE status = 'published' AND event_date >= CURDATE() 
             ORDER BY event_date ASC LIMIT :limit",
            [':limit' => $limit]
        );
    }
    
    private function getRecentActivities($limit = 10)
    {
        return $this->db->select(
            "SELECT ua.*, u.first_name, u.last_name 
             FROM user_activities ua
             INNER JOIN users u ON ua.user_id = u.id
             ORDER BY ua.created_at DESC LIMIT :limit",
            [':limit' => $limit]
        );
    }
    
    private function getPendingApprovals()
    {
        return [
            'leave_applications' => $this->db->selectOne("SELECT COUNT(*) as count FROM leave_applications WHERE status = 'pending'")['count'],
            'fee_waivers' => $this->db->selectOne("SELECT COUNT(*) as count FROM fee_waivers WHERE status = 'pending'")['count'],
            'document_verifications' => $this->db->selectOne("SELECT COUNT(*) as count FROM student_documents WHERE verified = 0")['count'],
        ];
    }
}