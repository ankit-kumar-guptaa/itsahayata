<?php
namespace App\Models;

use Core\Model;

class Attendance extends Model {
    protected $table = 'attendance';
    
    public function markAttendance($studentId, $classId, $date, $status, $markedBy, $subjectId = null, $remarks = null) {
        $data = [
            'student_id' => $studentId,
            'class_id' => $classId,
            'subject_id' => $subjectId,
            'date' => $date,
            'status' => $status,
            'marked_by' => $markedBy,
            'remarks' => $remarks
        ];
        
        // Check if attendance already exists
        $existing = $this->checkExisting($studentId, $date, $subjectId);
        
        if ($existing) {
            return $this->update($existing['id'], $data);
        } else {
            return $this->create($data);
        }
    }
    
    public function getByClass($classId, $date) {
        $sql = "SELECT a.*, s.roll_number, u.name as student_name, s.id as student_id
                FROM students s
                JOIN users u ON s.user_id = u.id
                LEFT JOIN attendance a ON s.id = a.student_id AND a.date = ?
                WHERE s.class_id = ? AND u.status = 'active'
                ORDER BY s.roll_number";
        
        return $this->query($sql, [$date, $classId]);
    }
    
    public function getByStudent($studentId, $fromDate = null, $toDate = null) {
        $sql = "SELECT a.*, sub.name as subject_name, c.name as class_name
                FROM attendance a
                LEFT JOIN subjects sub ON a.subject_id = sub.id
                LEFT JOIN classes c ON a.class_id = c.id
                WHERE a.student_id = ?";
        
        $params = [$studentId];
        
        if ($fromDate) {
            $sql .= " AND a.date >= ?";
            $params[] = $fromDate;
        }
        
        if ($toDate) {
            $sql .= " AND a.date <= ?";
            $params[] = $toDate;
        }
        
        $sql .= " ORDER BY a.date DESC";
        
        return $this->query($sql, $params);
    }
    
    public function getAttendanceReport($classId, $fromDate, $toDate) {
        $sql = "SELECT 
                    s.id as student_id,
                    s.roll_number,
                    u.name as student_name,
                    COUNT(DISTINCT a.date) as total_days,
                    SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_days,
                    SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_days,
                    SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_days,
                    SUM(CASE WHEN a.status = 'half_day' THEN 1 ELSE 0 END) as half_days,
                    ROUND(
                        (SUM(CASE WHEN a.status IN ('present', 'late') THEN 1 ELSE 0 END) / 
                         COUNT(DISTINCT a.date)) * 100, 2
                    ) as attendance_percentage
                FROM students s
                JOIN users u ON s.user_id = u.id
                LEFT JOIN attendance a ON s.id = a.student_id 
                    AND a.date BETWEEN ? AND ?
                WHERE s.class_id = ? AND u.status = 'active'
                GROUP BY s.id, s.roll_number, u.name
                ORDER BY s.roll_number";
        
        return $this->query($sql, [$fromDate, $toDate, $classId]);
    }
    
    public function getStudentsForAttendance($classId, $date) {
        $sql = "SELECT 
                    s.id,
                    s.roll_number,
                    u.name,
                    COALESCE(a.status, 'not_marked') as attendance_status,
                    a.id as attendance_id,
                    a.remarks
                FROM students s
                JOIN users u ON s.user_id = u.id
                LEFT JOIN attendance a ON s.id = a.student_id AND a.date = ?
                WHERE s.class_id = ? AND u.status = 'active'
                ORDER BY s.roll_number";
        
        return $this->query($sql, [$date, $classId]);
    }
    
    public function getClassAttendanceSummary($classId, $date) {
        $sql = "SELECT 
                    COUNT(*) as total_students,
                    SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
                    SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                    SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count,
                    SUM(CASE WHEN a.status IS NULL THEN 1 ELSE 0 END) as not_marked_count
                FROM students s
                JOIN users u ON s.user_id = u.id
                LEFT JOIN attendance a ON s.id = a.student_id AND a.date = ?
                WHERE s.class_id = ? AND u.status = 'active'";
        
        $result = $this->query($sql, [$date, $classId]);
        return $result[0] ?? null;
    }
    
    private function checkExisting($studentId, $date, $subjectId = null) {
        $sql = "SELECT * FROM attendance WHERE student_id = ? AND date = ?";
        $params = [$studentId, $date];
        
        if ($subjectId) {
            $sql .= " AND subject_id = ?";
            $params[] = $subjectId;
        } else {
            $sql .= " AND subject_id IS NULL";
        }
        
        $result = $this->query($sql, $params);
        return $result[0] ?? null;
    }
}
