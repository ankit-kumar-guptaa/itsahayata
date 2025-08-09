<?php
namespace App\Models;

use Core\Model;

class Subject extends Model {
    protected $table = 'subjects';
    
    public function getAllWithDetails() {
        $sql = "SELECT s.*, c.name as class_name, c.section, u.name as teacher_name
                FROM subjects s
                JOIN classes c ON s.class_id = c.id
                LEFT JOIN users u ON s.teacher_id = u.id
                ORDER BY c.name, c.section, s.name";
        
        return $this->query($sql);
    }
    
    public function getByClass($classId) {
        $sql = "SELECT s.*, u.name as teacher_name
                FROM subjects s
                LEFT JOIN users u ON s.teacher_id = u.id
                WHERE s.class_id = ?
                ORDER BY s.name";
        
        return $this->query($sql, [$classId]);
    }
    
    public function getByTeacher($teacherId) {
        $sql = "SELECT s.*, c.name as class_name, c.section
                FROM subjects s
                JOIN classes c ON s.class_id = c.id
                WHERE s.teacher_id = ?
                ORDER BY c.name, s.name";
        
        return $this->query($sql, [$teacherId]);
    }
    
    public function assignTeacher($subjectId, $teacherId) {
        return $this->update($subjectId, ['teacher_id' => $teacherId]);
    }
    
    public function getUnassignedSubjects() {
        $sql = "SELECT s.*, c.name as class_name, c.section
                FROM subjects s
                JOIN classes c ON s.class_id = c.id
                WHERE s.teacher_id IS NULL
                ORDER BY c.name, s.name";
        
        return $this->query($sql);
    }
    
    public function getWithClassInfo($subjectId) {
        $sql = "SELECT s.*, c.name as class_name, c.section, u.name as teacher_name
                FROM subjects s
                JOIN classes c ON s.class_id = c.id
                LEFT JOIN users u ON s.teacher_id = u.id
                WHERE s.id = ?";
        
        $result = $this->query($sql, [$subjectId]);
        return $result[0] ?? null;
    }
}
