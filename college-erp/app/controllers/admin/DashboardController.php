<?php

namespace App\Controllers\Admin;

use Core\Classes\Controller;
use App\Models\User;
use App\Models\Student\Student;
use App\Models\Faculty\Faculty;
use App\Models\Academic\Course;

class DashboardController extends Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->middleware('auth');
        $this->middleware('role:super_admin,admin,principal');
    }
    
    public function index()
    {
        // Get dashboard statistics
        $stats = $this->getDashboardStats();
        
        // Get charts data
        $chartsData = $this->getChartsData();
        
        // Get recent activities
        $recentActivities = $this->getRecentActivities();
        
        // Get pending approvals
        $pendingApprovals = $this->getPendingApprovals();
        
        // Get upcoming events
        $upcomingEvents = $this->getUpcomingEvents();
        
        // Get system alerts
        $systemAlerts = $this->getSystemAlerts();
        
        return $this->view('admin/dashboard', [
            'title' => 'Admin Dashboard',
            'breadcrumb' => [
                ['title' => 'Dashboard']
            ],
            'stats' => $stats,
            'charts_data' => $chartsData,
            'recent_activities' => $recentActivities,
            'pending_approvals' => $pendingApprovals,
            'upcoming_events' => $upcomingEvents,
            'system_alerts' => $systemAlerts
        ]);
    }
    
    private function getDashboardStats()
    {
        $currentYear = date('Y');
        $currentMonth = date('Y-m');
        $today = date('Y-m-d');
        
        return [
            'total_students' => $this->db->selectOne(
                "SELECT COUNT(*) as count FROM students WHERE status = 'active'"
            )['count'],
            
            'total_faculty' => $this->db->selectOne(
                "SELECT COUNT(*) as count FROM faculty WHERE status = 'active'"
            )['count'],
            
            'total_courses' => $this->db->selectOne(
                "SELECT COUNT(*) as count FROM courses WHERE status = 'active'"
            )['count'],
            
            'total_departments' => $this->db->selectOne(
                "SELECT COUNT(*) as count FROM departments WHERE status = 'active'"
            )['count'],
            
            'new_admissions_this_month' => $this->db->selectOne(
                "SELECT COUNT(*) as count FROM students WHERE DATE_FORMAT(admission_date, '%Y-%m') = :month",
                [':month' => $currentMonth]
            )['count'],
            
            'today_attendance' => $this->getTodayAttendanceStats(),
            
            'monthly_revenue' => $this->db->selectOne(
                "SELECT COALESCE(SUM(amount), 0) as total FROM payments 
                 WHERE status = 'success' AND DATE_FORMAT(created_at, '%Y-%m') = :month",
                [':month' => $currentMonth]
            )['total'],
            
            'pending_fees' => $this->db->selectOne(
                "SELECT COUNT(*) as count FROM student_fees WHERE status = 'pending'"
            )['count'],
            
            'library_books_issued' => $this->db->selectOne(
                "SELECT COUNT(*) as count FROM book_issues WHERE status = 'issued'"
            )['count'],
            
            'hostel_occupancy' => $this->getHostelOccupancyStats(),
            
            'transport_utilization' => $this->getTransportUtilizationStats(),
            
            'system_health' => $this->getSystemHealthStats()
        ];
    }
    
    private function getTodayAttendanceStats()
    {
        $today = date('Y-m-d');
        
        $total = $this->db->selectOne(
            "SELECT COUNT(DISTINCT student_id) as count FROM student_attendance WHERE date = :date",
            [':date' => $today]
        )['count'];
        
        $present = $this->db->selectOne(
            "SELECT COUNT(DISTINCT student_id) as count FROM student_attendance 
             WHERE date = :date AND status IN ('present', 'late')",
            [':date' => $today]
        )['count'];
        
        return [
            'total' => $total,
            'present' => $present,
            'absent' => $total - $present,
            'percentage' => $total > 0 ? round(($present / $total) * 100, 2) : 0
        ];
    }
    
    private function getHostelOccupancyStats()
    {
        $totalRooms = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM rooms WHERE status = 'active'"
        )['count'];
        
        $occupiedRooms = $this->db->selectOne(
            "SELECT COUNT(DISTINCT room_id) as count FROM hostel_allocations WHERE status = 'active'"
        )['count'];
        
        return [
            'total_rooms' => $totalRooms,
            'occupied_rooms' => $occupiedRooms,
            'available_rooms' => $totalRooms - $occupiedRooms,
            'occupancy_percentage' => $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 2) : 0
        ];
    }
    
    private function getTransportUtilizationStats()
    {
        $totalSeats = $this->db->selectOne(
            "SELECT SUM(capacity) as total FROM vehicles WHERE status = 'active'"
        )['total'] ?: 0;
        
        $occupiedSeats = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM transport_allocations WHERE status = 'active'"
        )['count'];
        
        return [
            'total_seats' => $totalSeats,
            'occupied_seats' => $occupiedSeats,
            'available_seats' => $totalSeats - $occupiedSeats,
            'utilization_percentage' => $totalSeats > 0 ? round(($occupiedSeats / $totalSeats) * 100, 2) : 0
        ];
    }
    
    private function getSystemHealthStats()
    {
        $diskUsage = disk_free_space('/') / disk_total_space('/') * 100;
        $memoryUsage = memory_get_usage(true) / (1024 * 1024); // MB
        
        return [
            'disk_usage' => round(100 - $diskUsage, 2),
            'memory_usage' => round($memoryUsage, 2),
            'database_size' => $this->getDatabaseSize(),
            'uptime' => $this->getSystemUptime()
        ];
    }
    
    private function getDatabaseSize()
    {
        $result = $this->db->selectOne(
            "SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as size_mb
             FROM information_schema.tables 
             WHERE table_schema = DATABASE()"
        );
        
        return $result['size_mb'] ?: 0;
    }
    
    private function getSystemUptime()
    {
        if (function_exists('sys_getloadavg')) {
            $uptime = file_get_contents('/proc/uptime');
            $uptime = explode(' ', $uptime)[0];
            return round($uptime / 86400, 1); // Days
        }
        
        return 'N/A';
    }
    
    private function getChartsData()
    {
        return [
            'student_enrollment' => $this->getStudentEnrollmentChart(),
            'attendance_trends' => $this->getAttendanceTrendsChart(),
            'revenue_trends' => $this->getRevenueTrendsChart(),
            'course_popularity' => $this->getCoursePopularityChart(),
            'department_wise_students' => $this->getDepartmentWiseStudentsChart()
        ];
    }
    
    private function getStudentEnrollmentChart()
    {
        $data = $this->db->select(
            "SELECT DATE_FORMAT(admission_date, '%Y-%m') as month, COUNT(*) as count
             FROM students 
             WHERE admission_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
             GROUP BY DATE_FORMAT(admission_date, '%Y-%m')
             ORDER BY month"
        );
        
        return [
            'labels' => array_column($data, 'month'),
            'data' => array_column($data, 'count')
        ];
    }
    
    private function getAttendanceTrendsChart()
    {
        $data = $this->db->select(
            "SELECT date, 
                    COUNT(*) as total,
                    SUM(CASE WHEN status IN ('present', 'late') THEN 1 ELSE 0 END) as present
             FROM student_attendance 
             WHERE date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             GROUP BY date
             ORDER BY date"
        );
        
        $labels = [];
        $percentages = [];
        
        foreach ($data as $row) {
            $labels[] = date('M d', strtotime($row['date']));
            $percentages[] = $row['total'] > 0 ? round(($row['present'] / $row['total']) * 100, 2) : 0;
        }
        
        return [
            'labels' => $labels,
            'data' => $percentages
        ];
    }
    
    private function getRevenueTrendsChart()
    {
        $data = $this->db->select(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(amount) as total
             FROM payments 
             WHERE status = 'success' AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
             GROUP BY DATE_FORMAT(created_at, '%Y-%m')
             ORDER BY month"
        );
        
        return [
            'labels' => array_column($data, 'month'),
            'data' => array_column($data, 'total')
        ];
    }
    
    private function getCoursePopularityChart()
    {
        $data = $this->db->select(
            "SELECT c.name, COUNT(s.id) as student_count
             FROM courses c
             LEFT JOIN students s ON c.id = s.course_id AND s.status = 'active'
             WHERE c.status = 'active'
             GROUP BY c.id, c.name
             ORDER BY student_count DESC
             LIMIT 10"
        );
        
        return [
            'labels' => array_column($data, 'name'),
            'data' => array_column($data, 'student_count')
        ];
    }
    
    private function getDepartmentWiseStudentsChart()
    {
        $data = $this->db->select(
            "SELECT d.name, COUNT(s.id) as student_count
             FROM departments d
             LEFT JOIN courses c ON d.id = c.department_id
             LEFT JOIN students s ON c.id = s.course_id AND s.status = 'active'
             WHERE d.status = 'active'
             GROUP BY d.id, d.name
             ORDER BY student_count DESC"
        );
        
        return [
            'labels' => array_column($data, 'name'),
            'data' => array_column($data, 'student_count')
        ];
    }
    
    private function getRecentActivities($limit = 10)
    {
        return $this->db->select(
            "SELECT ua.*, u.first_name, u.last_name, u.avatar
             FROM user_activities ua
             INNER JOIN users u ON ua.user_id = u.id
             ORDER BY ua.created_at DESC
             LIMIT :limit",
            [':limit' => $limit]
        );
    }
    
    private function getPendingApprovals()
    {
        return [
            'admissions' => $this->db->selectOne(
                "SELECT COUNT(*) as count FROM admissions WHERE status = 'pending'"
            )['count'],
            
            'leave_applications' => $this->db->selectOne(
                "SELECT COUNT(*) as count FROM leave_applications WHERE status = 'pending'"
            )['count'],
            
            'fee_waivers' => $this->db->selectOne(
                "SELECT COUNT(*) as count FROM fee_waivers WHERE status = 'pending'"
            )['count'],
            
            'document_verifications' => $this->db->selectOne(
                "SELECT COUNT(*) as count FROM student_documents WHERE verified = 0"
            )['count'],
            
            'complaints' => $this->db->selectOne(
                "SELECT COUNT(*) as count FROM complaints WHERE status = 'open'"
            )['count']
        ];
    }
    
    private function getUpcomingEvents($limit = 5)
    {
        return $this->db->select(
            "SELECT * FROM events 
             WHERE status = 'published' AND event_date >= CURDATE()
             ORDER BY event_date ASC
             LIMIT :limit",
            [':limit' => $limit]
        );
    }
    
    private function getSystemAlerts()
    {
        $alerts = [];
        
        // Check for low attendance
        $lowAttendanceStudents = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM (
                SELECT student_id, 
                       (SUM(CASE WHEN status IN ('present', 'late') THEN 1 ELSE 0 END) / COUNT(*)) * 100 as percentage
                FROM student_attendance 
                WHERE date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                GROUP BY student_id
                HAVING percentage < 75
            ) as low_attendance"
        )['count'];
        
        if ($lowAttendanceStudents > 0) {
            $alerts[] = [
                'type' => 'warning',
                'message' => "$lowAttendanceStudents students have attendance below 75%",
                'action_url' => '/admin/reports/attendance?filter=low'
            ];
        }
        
        // Check for overdue fees
        $overdueFeesCount = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM student_fees sf
             INNER JOIN fee_structures fs ON sf.fee_structure_id = fs.id
             WHERE sf.status = 'pending' AND fs.due_date < CURDATE()"
        )['count'];
        
        if ($overdueFeesCount > 0) {
            $alerts[] = [
                'type' => 'danger',
                'message' => "$overdueFeesCount fee payments are overdue",
                'action_url' => '/admin/fees?filter=overdue'
            ];
        }
        
        // Check for upcoming exams
        $upcomingExams = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM exams 
             WHERE status = 'scheduled' AND exam_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)"
        )['count'];
        
        if ($upcomingExams > 0) {
            $alerts[] = [
                'type' => 'info',
                'message' => "$upcomingExams exams scheduled in the next 7 days",
                'action_url' => '/admin/examinations?filter=upcoming'
            ];
        }
        
        // Check for system maintenance
        $lastBackup = $this->db->selectOne(
            "SELECT created_at FROM backups ORDER BY created_at DESC LIMIT 1"
        );
        
        if (!$lastBackup || strtotime($lastBackup['created_at']) < strtotime('-7 days')) {
            $alerts[] = [
                'type' => 'warning',
                'message' => 'System backup is overdue',
                'action_url' => '/admin/settings/backup'
            ];
        }
        
        return $alerts;
    }
    
    public function getQuickStats()
    {
        $this->requireAuth();
        
        if (!$this->request->isAjax()) {
            return $this->jsonError('Invalid request');
        }
        
        $stats = $this->getDashboardStats();
        
        return $this->jsonSuccess('Stats retrieved', $stats);
    }
    
    public function getAttendanceChart()
    {
        $this->requireAuth();
        
        if (!$this->request->isAjax()) {
            return $this->jsonError('Invalid request');
        }
        
        $period = $this->request->get('period', '30'); // days
        $data = $this->getAttendanceTrendsChart();
        
        return $this->jsonSuccess('Chart data retrieved', $data);
    }
    
    public function getRevenueChart()
    {
        $this->requireAuth();
        
        if (!$this->request->isAjax()) {
            return $this->jsonError('Invalid request');
        }
        
        $period = $this->request->get('period', '12'); // months
        $data = $this->getRevenueTrendsChart();
        
        return $this->jsonSuccess('Chart data retrieved', $data);
    }
    
    public function exportDashboard()
    {
        $this->requireAuth();
        
        $format = $this->request->get('format', 'pdf');
        $stats = $this->getDashboardStats();
        $chartsData = $this->getChartsData();
        
        $data = [
            'title' => 'Dashboard Report',
            'generated_at' => date('Y-m-d H:i:s'),
            'generated_by' => $this->getUser()->getFullNameAttribute(),
            'stats' => $stats,
            'charts' => $chartsData
        ];
        
        return $this->export($data, 'dashboard_report_' . date('Y-m-d'), $format);
    }
    
    public function refreshStats()
    {
        $this->requireAuth();
        
        if (!$this->request->isAjax()) {
            return $this->jsonError('Invalid request');
        }
        
        // Clear dashboard cache
        $this->clearCache('dashboard_stats');
        
        $stats = $this->getDashboardStats();
        
        return $this->jsonSuccess('Stats refreshed', $stats);
    }
}