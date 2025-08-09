<?php
namespace App\Models;

use Core\Model;

class ClassModel extends Model {
    protected $table = 'classes';
    
    public function getAllWithTeacher() {
        $sql = "SELECT c.*, u.name as teacher_name, 
                       (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id) as student_count
                FROM classes c
                LEFT JOIN users u ON c.class_teacher_id = u.id
                WHERE c.status = 'active'
                ORDER BY c.name, c.section";
        
        return $this->query($sql);
    }
    
    public function getSubjects($classId) {
        $sql = "SELECT s.*, u.name as teacher_name
                FROM subjects s
                LEFT JOIN users u ON s.teacher_id = u.id
                WHERE s.class_id = ?
                ORDER BY s.name";
        
        return $this->query($sql, [$classId]);
    }
    
    public function getStudents($classId) {
        $sql = "SELECT s.*, u.name, u.email, u.phone
                FROM students s
                JOIN users u ON s.user_id = u.id
                WHERE s.class_id = ? AND u.status = 'active'
                ORDER BY s.roll_number";
        
        return $this->query($sql, [$classId]);
    }
    
    public function getStudentCount($classId) {
        $sql = "SELECT COUNT(*) as count 
                FROM students s 
                JOIN users u ON s.user_id = u.id 
                WHERE s.class_id = ? AND u.status = 'active'";
        
        $result = $this->query($sql, [$classId]);
        return $result[0]['count'] ?? 0;
    }
    
    public function getTimetable($classId) {
        $sql = "SELECT t.*, s.name as subject_name, u.name as teacher_name
                FROM timetable t
                JOIN subjects s ON t.subject_id = s.id
                LEFT JOIN users u ON t.teacher_id = u.id
                WHERE t.class_id = ?
                ORDER BY 
                    FIELD(t.day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'),
                    t.start_time";
        
        return $this->query($sql, [$classId]);
    }
    
    public function getAvailableTeachers() {
        $sql = "SELECT u.id, u.name, t.employee_id
                FROM users u
                JOIN teachers t ON u.id = t.user_id
                WHERE u.status = 'active'
                ORDER BY u.name";
        
        return $this->query($sql);
    }
}
