<?php
namespace App\Models;

use Core\Model;

class Teacher extends Model {
    protected $table = 'teachers';
    
    public function getAllWithDetails() {
        $sql = "SELECT t.*, u.name, u.email, u.phone, u.status, u.created_at
                FROM teachers t
                JOIN users u ON t.user_id = u.id
                WHERE u.status = 'active'
                ORDER BY u.name";
        
        return $this->query($sql);
    }
    
    public function findWithDetails($id) {
        $sql = "SELECT t.*, u.name, u.email, u.phone, u.status, u.created_at
                FROM teachers t
                JOIN users u ON t.user_id = u.id
                WHERE t.id = ?";
        
        $result = $this->query($sql, [$id]);
        return $result[0] ?? null;
    }
    
    public function createWithUser($userData, $teacherData) {
        try {
            $this->db->beginTransaction();
            
            // Create user
            $userData['user_type'] = 'teacher';
            $userModel = new User();
            $userId = $userModel->createUser($userData);
            
            // Create teacher
            $teacherData['user_id'] = $userId;
            $teacherId = $this->create($teacherData);
            
            $this->db->commit();
            return $teacherId;
            
        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    public function updateWithUser($teacherId, $userData, $teacherData) {
        try {
            $this->db->beginTransaction();
            
            // Get teacher details
            $teacher = $this->find($teacherId);
            if (!$teacher) {
                throw new \Exception("Teacher not found");
            }
            
            // Update user
            $userModel = new User();
            $userModel->update($teacher['user_id'], $userData);
            
            // Update teacher
            $this->update($teacherId, $teacherData);
            
            $this->db->commit();
            return true;
            
        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    public function getSubjects($teacherId) {
        $sql = "SELECT s.*, c.name as class_name, c.section
                FROM subjects s
                JOIN classes c ON s.class_id = c.id
                JOIN teachers t ON s.teacher_id = t.user_id
                WHERE t.id = ?
                ORDER BY c.name, s.name";
        
        return $this->query($sql, [$teacherId]);
    }
    
    public function getClasses($teacherId) {
        $sql = "SELECT DISTINCT c.id, c.name, c.section
                FROM classes c
                LEFT JOIN subjects s ON c.id = s.class_id
                JOIN teachers t ON (c.class_teacher_id = t.user_id OR s.teacher_id = t.user_id)
                WHERE t.id = ?
                ORDER BY c.name";
        
        return $this->query($sql, [$teacherId]);
    }
    
    public function getForExport() {
        $sql = "SELECT 
                    t.employee_id,
                    u.name,
                    u.email,
                    u.phone,
                    t.qualification,
                    t.experience_years,
                    t.department,
                    t.salary,
                    t.date_of_joining,
                    u.status
                FROM teachers t
                JOIN users u ON t.user_id = u.id
                ORDER BY u.name";
        
        return $this->query($sql);
    }
}
