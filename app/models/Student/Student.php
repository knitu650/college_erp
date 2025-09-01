<?php
namespace App\Models\Student;

use Core\Classes\Model;

/**
 * Student Model
 */
class Student extends Model
{
    protected string $table = 'students';
    protected array $fillable = [
        'user_id', 'roll_number', 'registration_number', 'first_name', 'last_name',
        'email', 'phone', 'date_of_birth', 'gender', 'blood_group', 'religion',
        'category', 'nationality', 'address', 'city', 'state', 'country',
        'postal_code', 'photo', 'course_id', 'batch_id', 'section_id',
        'admission_date', 'graduation_date', 'status', 'parent_id'
    ];
    protected array $casts = [
        'id' => 'integer',
        'user_id' => 'integer',
        'course_id' => 'integer',
        'batch_id' => 'integer',
        'section_id' => 'integer',
        'parent_id' => 'integer',
        'date_of_birth' => 'date',
        'admission_date' => 'date',
        'graduation_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    public function getByRollNumber(string $rollNumber): ?array
    {
        return $this->where('roll_number', $rollNumber)->first();
    }

    public function getByRegistrationNumber(string $registrationNumber): ?array
    {
        return $this->where('registration_number', $registrationNumber)->first();
    }

    public function getActiveStudents(): array
    {
        return $this->where('status', STUDENT_STATUS_ACTIVE)->get();
    }

    public function getStudentsByCourse(int $courseId): array
    {
        return $this->where('course_id', $courseId)
                   ->where('status', STUDENT_STATUS_ACTIVE)
                   ->get();
    }

    public function getStudentsByBatch(int $batchId): array
    {
        return $this->where('batch_id', $batchId)
                   ->where('status', STUDENT_STATUS_ACTIVE)
                   ->get();
    }

    public function getStudentsBySection(int $sectionId): array
    {
        return $this->where('section_id', $sectionId)
                   ->where('status', STUDENT_STATUS_ACTIVE)
                   ->get();
    }

    public function getFullName(array $student): string
    {
        return trim($student['first_name'] . ' ' . $student['last_name']);
    }

    public function getAge(array $student): int
    {
        $birthDate = new \DateTime($student['date_of_birth']);
        $today = new \DateTime();
        return $today->diff($birthDate)->y;
    }

    public function getAttendancePercentage(int $studentId, string $fromDate = null, string $toDate = null): float
    {
        $sql = "
            SELECT 
                COUNT(*) as total_days,
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days
            FROM student_attendance 
            WHERE student_id = :student_id
        ";
        
        $bindings = ['student_id' => $studentId];
        
        if ($fromDate) {
            $sql .= " AND date >= :from_date";
            $bindings['from_date'] = $fromDate;
        }
        
        if ($toDate) {
            $sql .= " AND date <= :to_date";
            $bindings['to_date'] = $toDate;
        }
        
        $result = $this->db->raw($sql, $bindings)[0] ?? [];
        $totalDays = $result['total_days'] ?? 0;
        $presentDays = $result['present_days'] ?? 0;
        
        return $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 2) : 0;
    }

    public function getFeeStatus(int $studentId): array
    {
        $sql = "
            SELECT 
                SUM(amount) as total_fees,
                SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as paid_fees,
                SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as pending_fees,
                SUM(CASE WHEN status = 'overdue' THEN amount ELSE 0 END) as overdue_fees
            FROM student_fees 
            WHERE student_id = :student_id
        ";
        
        $result = $this->db->raw($sql, ['student_id' => $studentId])[0] ?? [];
        
        return [
            'total_fees' => (float) ($result['total_fees'] ?? 0),
            'paid_fees' => (float) ($result['paid_fees'] ?? 0),
            'pending_fees' => (float) ($result['pending_fees'] ?? 0),
            'overdue_fees' => (float) ($result['overdue_fees'] ?? 0)
        ];
    }

    public function getRecentExamResults(int $studentId, int $limit = 5): array
    {
        $sql = "
            SELECT 
                e.name as exam_name,
                s.name as subject_name,
                m.marks_obtained,
                m.total_marks,
                m.grade,
                m.created_at
            FROM marks m
            JOIN exams e ON m.exam_id = e.id
            JOIN subjects s ON m.subject_id = s.id
            WHERE m.student_id = :student_id
            ORDER BY m.created_at DESC
            LIMIT :limit
        ";
        
        return $this->db->raw($sql, [
            'student_id' => $studentId,
            'limit' => $limit
        ]);
    }

    public function getDocuments(int $studentId): array
    {
        return $this->db->table('student_documents')
                       ->where('student_id', $studentId)
                       ->orderBy('created_at', 'DESC')
                       ->get();
    }

    public function search(string $query): array
    {
        $sql = "
            SELECT * FROM {$this->table}
            WHERE 
                first_name LIKE :query OR 
                last_name LIKE :query OR 
                roll_number LIKE :query OR 
                registration_number LIKE :query OR 
                email LIKE :query
            ORDER BY first_name, last_name
        ";
        
        return $this->db->raw($sql, ['query' => "%$query%"]);
    }
}
?>