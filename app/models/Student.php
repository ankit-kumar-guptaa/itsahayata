<?php
namespace App\Models;

use Core\Model;

class Student extends Model {
    protected $table = 'students';
    
    public function getAllWithDetails() {
        $sql = "SELECT s.*, u.name, u.email, u.phone, u.status, 
                       c.name as class_name, c.section
                FROM students s
                JOIN users u ON s.user_id = u.id
                JOIN classes c ON s.class_id = c.id
                WHERE u.status = 'active'
                ORDER BY c.name, s.roll_number";
        
        return $this->query($sql);
    }
    
    public function getByClass($classId) {
        $sql = "SELECT s.*, u.name, u.email, u.phone, u.status
                FROM students s
                JOIN users u ON s.user_id = u.id
                WHERE s.class_id = ? AND u.status = 'active'
                ORDER BY s.roll_number";
        
        return $this->query($sql, [$classId]);
    }
    
    public function findWithDetails($id) {
        $sql = "SELECT s.*, u.name, u.email, u.phone, u.status, u.created_at,
                       c.name as class_name, c.section
                FROM students s
                JOIN users u ON s.user_id = u.id
                JOIN classes c ON s.class_id = c.id
                WHERE s.id = ?";
        
        $result = $this->query($sql, [$id]);
        return $result[0] ?? null;
    }
    
    public function createWithUser($userData, $studentData) {
        try {
            $this->db->beginTransaction();
            
            // Create user
            $userData['user_type'] = 'student';
            $userModel = new User();
            $userId = $userModel->createUser($userData);
            
            // Create student
            $studentData['user_id'] = $userId;
            $studentId = $this->create($studentData);
            
            $this->db->commit();
            return $studentId;
            
        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    public function updateWithUser($studentId, $userData, $studentData) {
        try {
            $this->db->beginTransaction();
            
            // Get student details
            $student = $this->find($studentId);
            if (!$student) {
                throw new \Exception("Student not found");
            }
            
            // Update user
            $userModel = new User();
            $userModel->update($student['user_id'], $userData);
            
            // Update student
            $this->update($studentId, $studentData);
            
            $this->db->commit();
            return true;
            
        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    public function getForExport() {
        $sql = "SELECT 
                    s.roll_number,
                    u.name,
                    u.email,
                    u.phone,
                    c.name as class_name,
                    c.section,
                    s.admission_number,
                    s.admission_date,
                    s.date_of_birth,
                    s.gender,
                    s.parent_name,
                    s.parent_phone,
                    s.parent_email,
                    u.status
                FROM students s
                JOIN users u ON s.user_id = u.id
                JOIN classes c ON s.class_id = c.id
                ORDER BY c.name, s.roll_number";
        
        return $this->query($sql);
    }
    
    public function search($term) {
        $sql = "SELECT s.*, u.name, u.email, c.name as class_name, c.section
                FROM students s
                JOIN users u ON s.user_id = u.id
                JOIN classes c ON s.class_id = c.id
                WHERE (u.name LIKE ? OR s.roll_number LIKE ? OR s.admission_number LIKE ?)
                AND u.status = 'active'
                ORDER BY u.name";
        
        $searchTerm = "%$term%";
        return $this->query($sql, [$searchTerm, $searchTerm, $searchTerm]);
    }
    
    public function promoteToClass($studentIds, $newClassId) {
        try {
            $this->db->beginTransaction();
            
            foreach ($studentIds as $studentId) {
                $this->update($studentId, ['class_id' => $newClassId]);
            }
            
            $this->db->commit();
            return true;
            
        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
}
