<?php
namespace App\Controllers\Admin;

use Core\Classes\Controller;
use App\Models\User;
use App\Models\Student\Student;

/**
 * Admin Dashboard Controller
 */
class DashboardController extends Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->requireRole('admin');
    }

    public function index(): void
    {
        $this->setPageTitle('Admin Dashboard');
        $this->setBreadcrumb([
            ['title' => 'Dashboard', 'url' => '/admin/dashboard']
        ]);
        
        // Get dashboard statistics
        $stats = $this->getDashboardStats();
        
        // Get recent activities
        $recentActivities = $this->getRecentActivities();
        
        // Get pending approvals
        $pendingApprovals = $this->getPendingApprovals();
        
        $this->view->setLayout('admin');
        $this->render('admin/dashboard', [
            'stats' => $stats,
            'recent_activities' => $recentActivities,
            'pending_approvals' => $pendingApprovals
        ]);
    }

    private function getDashboardStats(): array
    {
        $userModel = new User();
        $studentModel = new Student();
        
        return [
            'total_students' => $studentModel->where('status', STUDENT_STATUS_ACTIVE)->count(),
            'total_faculty' => $userModel->where('user_type', USER_TYPE_FACULTY)
                                       ->where('status', USER_STATUS_ACTIVE)
                                       ->count(),
            'total_staff' => $userModel->where('user_type', USER_TYPE_STAFF)
                                     ->where('status', USER_STATUS_ACTIVE)
                                     ->count(),
            'total_courses' => $this->db->table('courses')->where('status', 'active')->count(),
            'new_admissions_today' => $studentModel->where('admission_date', date('Y-m-d'))->count(),
            'pending_fees' => $this->db->table('student_fees')
                                     ->where('status', FEE_STATUS_PENDING)
                                     ->count(),
            'library_books_issued' => $this->db->table('book_issues')
                                            ->where('status', 'issued')
                                            ->count(),
            'upcoming_exams' => $this->db->table('exams')
                                        ->where('start_date', '>=', date('Y-m-d'))
                                        ->where('status', EXAM_STATUS_SCHEDULED)
                                        ->count()
        ];
    }

    private function getRecentActivities(): array
    {
        $sql = "
            SELECT 
                'student_admission' as type,
                CONCAT(s.first_name, ' ', s.last_name) as title,
                'New student admission' as description,
                s.created_at as timestamp
            FROM students s
            WHERE s.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            
            UNION ALL
            
            SELECT 
                'faculty_joining' as type,
                CONCAT(f.first_name, ' ', f.last_name) as title,
                'New faculty joined' as description,
                f.created_at as timestamp
            FROM faculty f
            WHERE f.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            
            UNION ALL
            
            SELECT 
                'fee_payment' as type,
                CONCAT('Payment of ₹', p.amount) as title,
                CONCAT('Fee payment by ', s.first_name, ' ', s.last_name) as description,
                p.created_at as timestamp
            FROM payments p
            JOIN students s ON p.student_id = s.id
            WHERE p.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            
            ORDER BY timestamp DESC
            LIMIT 10
        ";
        
        return $this->db->raw($sql);
    }

    private function getPendingApprovals(): array
    {
        return [
            'student_admissions' => $this->db->table('students')
                                           ->where('status', 'pending')
                                           ->count(),
            'leave_applications' => $this->db->table('leave_applications')
                                           ->where('status', 'pending')
                                           ->count(),
            'fee_refunds' => $this->db->table('fee_refunds')
                                    ->where('status', 'pending')
                                    ->count(),
            'faculty_applications' => $this->db->table('faculty')
                                             ->where('status', 'pending')
                                             ->count()
        ];
    }

    public function getStats(): void
    {
        $this->json($this->getDashboardStats());
    }

    public function getChartData(): void
    {
        $type = $_GET['type'] ?? 'admissions';
        
        switch ($type) {
            case 'admissions':
                $data = $this->getAdmissionChartData();
                break;
            case 'attendance':
                $data = $this->getAttendanceChartData();
                break;
            case 'fees':
                $data = $this->getFeeChartData();
                break;
            default:
                $data = [];
        }
        
        $this->json($data);
    }

    private function getAdmissionChartData(): array
    {
        $sql = "
            SELECT 
                DATE_FORMAT(admission_date, '%Y-%m') as month,
                COUNT(*) as count
            FROM students
            WHERE admission_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
            GROUP BY DATE_FORMAT(admission_date, '%Y-%m')
            ORDER BY month
        ";
        
        return $this->db->raw($sql);
    }

    private function getAttendanceChartData(): array
    {
        $sql = "
            SELECT 
                DATE_FORMAT(date, '%Y-%m-%d') as date,
                ROUND(AVG(CASE WHEN status = 'present' THEN 100 ELSE 0 END), 2) as percentage
            FROM student_attendance
            WHERE date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY DATE_FORMAT(date, '%Y-%m-%d')
            ORDER BY date
        ";
        
        return $this->db->raw($sql);
    }

    private function getFeeChartData(): array
    {
        $sql = "
            SELECT 
                DATE_FORMAT(p.payment_date, '%Y-%m') as month,
                SUM(p.amount) as amount
            FROM payments p
            WHERE p.payment_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
            GROUP BY DATE_FORMAT(p.payment_date, '%Y-%m')
            ORDER BY month
        ";
        
        return $this->db->raw($sql);
    }
}
?>