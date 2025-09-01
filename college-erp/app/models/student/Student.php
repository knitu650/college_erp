<?php

namespace App\Models\Student;

use Core\Classes\Model;
use App\Models\User;
use App\Models\Academic\Course;

class Student extends Model
{
    protected $table = 'students';
    
    protected $fillable = [
        'user_id', 'student_id', 'admission_number', 'roll_number',
        'course_id', 'batch_year', 'semester', 'section',
        'admission_date', 'status', 'date_of_birth', 'gender',
        'blood_group', 'religion', 'category', 'nationality',
        'mother_tongue', 'aadhaar_number', 'pan_number',
        'address', 'city', 'state', 'pincode', 'country',
        'emergency_contact_name', 'emergency_contact_phone',
        'emergency_contact_relation', 'medical_conditions',
        'allergies', 'photo'
    ];
    
    protected $casts = [
        'admission_date' => 'date',
        'date_of_birth' => 'date',
        'batch_year' => 'integer',
        'semester' => 'integer',
    ];
    
    protected $rules = [
        'user_id' => 'required|exists:users,id',
        'student_id' => 'required|unique:students,student_id',
        'course_id' => 'required|exists:courses,id',
        'batch_year' => 'required|integer|min:2000|max:2100',
        'admission_date' => 'required|date',
        'date_of_birth' => 'required|date|date_before:' . date('Y-m-d'),
        'gender' => 'required|in:male,female,other',
        'phone' => 'phone',
        'email' => 'required|email|unique:users,email',
        'aadhaar_number' => 'regex:/^[0-9]{12}$/',
        'pan_number' => 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/',
        'pincode' => 'regex:/^[0-9]{6}$/',
    ];
    
    public function user()
    {
        return User::find($this->user_id);
    }
    
    public function course()
    {
        return Course::find($this->course_id);
    }
    
    public function parents()
    {
        return $this->db->select(
            "SELECT p.*, u.first_name, u.last_name, u.email, u.phone 
             FROM student_parents sp
             INNER JOIN parents p ON sp.parent_id = p.id
             INNER JOIN users u ON p.user_id = u.id
             WHERE sp.student_id = :student_id",
            [':student_id' => $this->id]
        );
    }
    
    public function guardians()
    {
        return $this->db->select(
            "SELECT * FROM guardians WHERE student_id = :student_id",
            [':student_id' => $this->id]
        );
    }
    
    public function documents()
    {
        return $this->db->select(
            "SELECT * FROM student_documents WHERE student_id = :student_id ORDER BY created_at DESC",
            [':student_id' => $this->id]
        );
    }
    
    public function attendance()
    {
        return $this->db->select(
            "SELECT * FROM student_attendance WHERE student_id = :student_id ORDER BY date DESC",
            [':student_id' => $this->id]
        );
    }
    
    public function getAttendancePercentage($startDate = null, $endDate = null)
    {
        $whereClause = "student_id = :student_id";
        $params = [':student_id' => $this->id];
        
        if ($startDate) {
            $whereClause .= " AND date >= :start_date";
            $params[':start_date'] = $startDate;
        }
        
        if ($endDate) {
            $whereClause .= " AND date <= :end_date";
            $params[':end_date'] = $endDate;
        }
        
        $total = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM student_attendance WHERE $whereClause",
            $params
        );
        
        $present = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM student_attendance WHERE $whereClause AND status IN ('present', 'late')",
            $params
        );
        
        return calculateAttendancePercentage($present['count'], $total['count']);
    }
    
    public function fees()
    {
        return $this->db->select(
            "SELECT f.*, fs.amount as fee_amount, fs.due_date
             FROM student_fees sf
             INNER JOIN fees f ON sf.fee_id = f.id
             INNER JOIN fee_structures fs ON f.fee_structure_id = fs.id
             WHERE sf.student_id = :student_id
             ORDER BY fs.due_date DESC",
            [':student_id' => $this->id]
        );
    }
    
    public function payments()
    {
        return $this->db->select(
            "SELECT * FROM payments WHERE student_id = :student_id ORDER BY created_at DESC",
            [':student_id' => $this->id]
        );
    }
    
    public function getTotalFeesPaid()
    {
        $result = $this->db->selectOne(
            "SELECT SUM(amount) as total FROM payments WHERE student_id = :student_id AND status = 'success'",
            [':student_id' => $this->id]
        );
        
        return $result['total'] ?: 0;
    }
    
    public function getPendingFees()
    {
        return $this->db->select(
            "SELECT sf.*, f.name as fee_name, fs.amount, fs.due_date
             FROM student_fees sf
             INNER JOIN fees f ON sf.fee_id = f.id
             INNER JOIN fee_structures fs ON f.fee_structure_id = fs.id
             WHERE sf.student_id = :student_id AND sf.status = 'pending'
             ORDER BY fs.due_date ASC",
            [':student_id' => $this->id]
        );
    }
    
    public function exams()
    {
        return $this->db->select(
            "SELECT e.*, et.name as exam_type, s.name as subject_name
             FROM student_exams se
             INNER JOIN exams e ON se.exam_id = e.id
             INNER JOIN exam_types et ON e.exam_type_id = et.id
             INNER JOIN subjects s ON e.subject_id = s.id
             WHERE se.student_id = :student_id
             ORDER BY e.exam_date DESC",
            [':student_id' => $this->id]
        );
    }
    
    public function results()
    {
        return $this->db->select(
            "SELECT r.*, e.name as exam_name, s.name as subject_name, s.credits
             FROM results r
             INNER JOIN exams e ON r.exam_id = e.id
             INNER JOIN subjects s ON e.subject_id = s.id
             WHERE r.student_id = :student_id
             ORDER BY e.exam_date DESC",
            [':student_id' => $this->id]
        );
    }
    
    public function getCurrentSemesterResults()
    {
        $currentSemester = getCurrentSemester();
        
        return $this->db->select(
            "SELECT r.*, e.name as exam_name, s.name as subject_name, s.credits
             FROM results r
             INNER JOIN exams e ON r.exam_id = e.id
             INNER JOIN subjects s ON e.subject_id = s.id
             WHERE r.student_id = :student_id AND s.semester = :semester
             ORDER BY s.name ASC",
            [':student_id' => $this->id, ':semester' => $currentSemester['semester']]
        );
    }
    
    public function calculateGPA($semester = null)
    {
        $whereClause = "r.student_id = :student_id";
        $params = [':student_id' => $this->id];
        
        if ($semester) {
            $whereClause .= " AND s.semester = :semester";
            $params[':semester'] = $semester;
        }
        
        $results = $this->db->select(
            "SELECT r.marks, s.credits
             FROM results r
             INNER JOIN exams e ON r.exam_id = e.id
             INNER JOIN subjects s ON e.subject_id = s.id
             WHERE $whereClause AND r.status = 'pass'",
            $params
        );
        
        if (empty($results)) {
            return 0;
        }
        
        $marks = array_column($results, 'marks');
        $credits = array_column($results, 'credits');
        
        return calculateGPA($marks, $credits);
    }
    
    public function libraryBooks()
    {
        return $this->db->select(
            "SELECT bi.*, b.title, b.isbn, b.author
             FROM book_issues bi
             INNER JOIN books b ON bi.book_id = b.id
             WHERE bi.student_id = :student_id AND bi.status = 'issued'
             ORDER BY bi.issue_date DESC",
            [':student_id' => $this->id]
        );
    }
    
    public function hostelAllocation()
    {
        return $this->db->selectOne(
            "SELECT ha.*, h.name as hostel_name, r.room_number
             FROM hostel_allocations ha
             INNER JOIN hostels h ON ha.hostel_id = h.id
             INNER JOIN rooms r ON ha.room_id = r.id
             WHERE ha.student_id = :student_id AND ha.status = 'active'",
            [':student_id' => $this->id]
        );
    }
    
    public function transportAllocation()
    {
        return $this->db->selectOne(
            "SELECT ta.*, tr.route_name, v.vehicle_number
             FROM transport_allocations ta
             INNER JOIN transport_routes tr ON ta.route_id = tr.id
             INNER JOIN vehicles v ON tr.vehicle_id = v.id
             WHERE ta.student_id = :student_id AND ta.status = 'active'",
            [':student_id' => $this->id]
        );
    }
    
    public function getAge()
    {
        return calculateAge($this->date_of_birth);
    }
    
    public function getFullName()
    {
        $user = $this->user();
        return $user ? $user->getFullNameAttribute() : '';
    }
    
    public function getAvatarUrl()
    {
        return $this->photo ? asset($this->photo) : asset('images/default-avatar.png');
    }
    
    public function isActive()
    {
        return $this->status === STUDENT_ACTIVE;
    }
    
    public function isGraduated()
    {
        return $this->status === STUDENT_GRADUATED;
    }
    
    public function promote($newSemester, $newSection = null)
    {
        $updateData = ['semester' => $newSemester];
        
        if ($newSection) {
            $updateData['section'] = $newSection;
        }
        
        return $this->update($updateData);
    }
    
    public function transfer($newCourse, $newSemester = null)
    {
        $updateData = ['course_id' => $newCourse, 'status' => STUDENT_TRANSFERRED];
        
        if ($newSemester) {
            $updateData['semester'] = $newSemester;
        }
        
        return $this->update($updateData);
    }
    
    public function graduate()
    {
        return $this->update([
            'status' => STUDENT_GRADUATED,
            'graduation_date' => date('Y-m-d')
        ]);
    }
    
    public function dropout($reason = null)
    {
        $this->update(['status' => STUDENT_DROPPED]);
        
        // Log dropout reason
        if ($reason) {
            $this->db->insert('student_dropouts', [
                'student_id' => $this->id,
                'reason' => $reason,
                'dropout_date' => date('Y-m-d'),
                'recorded_by' => auth()->id()
            ]);
        }
        
        return true;
    }
    
    public static function generateStudentId($courseCode = 'GEN', $year = null)
    {
        return generateStudentId($courseCode, $year);
    }
    
    public static function getByClass($courseId, $semester, $section, $academicYear = null)
    {
        $instance = new static();
        $academicYear = $academicYear ?: getCurrentAcademicYear()['year'];
        
        return $instance->db->select(
            "SELECT s.*, u.first_name, u.last_name, u.email, u.phone, c.name as course_name
             FROM students s
             INNER JOIN users u ON s.user_id = u.id
             INNER JOIN courses c ON s.course_id = c.id
             WHERE s.course_id = :course_id 
             AND s.semester = :semester 
             AND s.section = :section
             AND s.batch_year = :batch_year
             AND s.status = 'active'
             ORDER BY u.first_name, u.last_name",
            [
                ':course_id' => $courseId,
                ':semester' => $semester,
                ':section' => $section,
                ':batch_year' => substr($academicYear, 0, 4)
            ]
        );
    }
    
    public static function searchStudents($query, $filters = [])
    {
        $instance = new static();
        $whereConditions = ["s.deleted_at IS NULL"];
        $params = [];
        
        if (!empty($query)) {
            $whereConditions[] = "(u.first_name LIKE :query OR u.last_name LIKE :query OR s.student_id LIKE :query OR u.email LIKE :query)";
            $params[':query'] = "%$query%";
        }
        
        if (isset($filters['course_id'])) {
            $whereConditions[] = "s.course_id = :course_id";
            $params[':course_id'] = $filters['course_id'];
        }
        
        if (isset($filters['semester'])) {
            $whereConditions[] = "s.semester = :semester";
            $params[':semester'] = $filters['semester'];
        }
        
        if (isset($filters['status'])) {
            $whereConditions[] = "s.status = :status";
            $params[':status'] = $filters['status'];
        }
        
        if (isset($filters['batch_year'])) {
            $whereConditions[] = "s.batch_year = :batch_year";
            $params[':batch_year'] = $filters['batch_year'];
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        
        return $instance->db->select(
            "SELECT s.*, u.first_name, u.last_name, u.email, u.phone, c.name as course_name, d.name as department_name
             FROM students s
             INNER JOIN users u ON s.user_id = u.id
             INNER JOIN courses c ON s.course_id = c.id
             LEFT JOIN departments d ON c.department_id = d.id
             WHERE $whereClause
             ORDER BY u.first_name, u.last_name",
            $params
        );
    }
    
    public function getClassmates()
    {
        return static::getByClass($this->course_id, $this->semester, $this->section, $this->batch_year);
    }
    
    public function getTimetable()
    {
        return $this->db->select(
            "SELECT t.*, s.name as subject_name, s.code as subject_code, 
                    f.first_name as faculty_first_name, f.last_name as faculty_last_name,
                    r.room_number, r.building
             FROM timetables t
             INNER JOIN subjects s ON t.subject_id = s.id
             LEFT JOIN faculty f ON t.faculty_id = f.id
             LEFT JOIN rooms r ON t.room_id = r.id
             WHERE t.course_id = :course_id 
             AND t.semester = :semester 
             AND t.section = :section
             AND t.status = 'active'
             ORDER BY t.day_of_week, t.start_time",
            [
                ':course_id' => $this->course_id,
                ':semester' => $this->semester,
                ':section' => $this->section
            ]
        );
    }
    
    public function getUpcomingExams($limit = 5)
    {
        return $this->db->select(
            "SELECT e.*, s.name as subject_name, et.name as exam_type
             FROM exams e
             INNER JOIN subjects s ON e.subject_id = s.id
             INNER JOIN exam_types et ON e.exam_type_id = et.id
             WHERE s.course_id = :course_id 
             AND s.semester = :semester
             AND e.exam_date >= CURDATE()
             AND e.status = 'scheduled'
             ORDER BY e.exam_date ASC
             LIMIT :limit",
            [
                ':course_id' => $this->course_id,
                ':semester' => $this->semester,
                ':limit' => $limit
            ]
        );
    }
    
    public function getRecentResults($limit = 10)
    {
        return $this->db->select(
            "SELECT r.*, e.name as exam_name, s.name as subject_name, s.credits
             FROM results r
             INNER JOIN exams e ON r.exam_id = e.id
             INNER JOIN subjects s ON e.subject_id = s.id
             WHERE r.student_id = :student_id
             ORDER BY e.exam_date DESC
             LIMIT :limit",
            [':student_id' => $this->id, ':limit' => $limit]
        );
    }
    
    public function getCurrentSemesterSubjects()
    {
        return $this->db->select(
            "SELECT s.*, f.first_name as faculty_first_name, f.last_name as faculty_last_name
             FROM subjects s
             LEFT JOIN faculty f ON s.faculty_id = f.id
             WHERE s.course_id = :course_id AND s.semester = :semester AND s.status = 'active'
             ORDER BY s.name",
            [':course_id' => $this->course_id, ':semester' => $this->semester]
        );
    }
    
    public function getAcademicProgress()
    {
        $totalSemesters = $this->course()->duration_semesters ?? 8;
        $completedSemesters = $this->semester - 1;
        $progressPercentage = ($completedSemesters / $totalSemesters) * 100;
        
        return [
            'total_semesters' => $totalSemesters,
            'completed_semesters' => $completedSemesters,
            'current_semester' => $this->semester,
            'progress_percentage' => round($progressPercentage, 2),
            'remaining_semesters' => $totalSemesters - $this->semester + 1
        ];
    }
    
    public function getOverallGPA()
    {
        return $this->calculateGPA();
    }
    
    public function getSemesterGPA($semester)
    {
        return $this->calculateGPA($semester);
    }
    
    public function getRank($scope = 'class')
    {
        switch ($scope) {
            case 'class':
                $whereClause = "s.course_id = :course_id AND s.semester = :semester AND s.section = :section";
                $params = [
                    ':course_id' => $this->course_id,
                    ':semester' => $this->semester,
                    ':section' => $this->section
                ];
                break;
                
            case 'course':
                $whereClause = "s.course_id = :course_id AND s.semester = :semester";
                $params = [
                    ':course_id' => $this->course_id,
                    ':semester' => $this->semester
                ];
                break;
                
            case 'batch':
                $whereClause = "s.batch_year = :batch_year";
                $params = [':batch_year' => $this->batch_year];
                break;
                
            default:
                return null;
        }
        
        // This would require a more complex query with GPA calculation
        // For now, returning a placeholder
        return [
            'rank' => 1,
            'total_students' => 1,
            'percentile' => 100
        ];
    }
}