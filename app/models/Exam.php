<?php
namespace App\Models;

use Core\Model;

class Exam extends Model {
    protected $table = 'exams';
    
    public function getAllWithDetails() {
        $sql = "SELECT e.*, c.name as class_name, c.section, s.name as subject_name, 
                       u.name as created_by_name,
                       (SELECT COUNT(*) FROM exam_questions eq WHERE eq.exam_id = e.id) as question_count,
                       (SELECT COUNT(*) FROM results r WHERE r.exam_id = e.id) as result_count
                FROM exams e
                JOIN classes c ON e.class_id = c.id
                JOIN subjects s ON e.subject_id = s.id
                JOIN users u ON e.created_by = u.id
                ORDER BY e.exam_date DESC, e.created_at DESC";
        
        return $this->query($sql);
    }
    
    public function getByClass($classId) {
        $sql = "SELECT e.*, s.name as subject_name, u.name as created_by_name
                FROM exams e
                JOIN subjects s ON e.subject_id = s.id
                JOIN users u ON e.created_by = u.id
                WHERE e.class_id = ?
                ORDER BY e.exam_date DESC";
        
        return $this->query($sql, [$classId]);
    }
    
    public function getWithDetails($examId) {
        $sql = "SELECT e.*, c.name as class_name, c.section, s.name as subject_name, 
                       u.name as created_by_name
                FROM exams e
                JOIN classes c ON e.class_id = c.id
                JOIN subjects s ON e.subject_id = s.id
                JOIN users u ON e.created_by = u.id
                WHERE e.id = ?";
        
        $result = $this->query($sql, [$examId]);
        return $result[0] ?? null;
    }
    
    public function getQuestions($examId) {
        $sql = "SELECT * FROM exam_questions 
                WHERE exam_id = ? 
                ORDER BY question_order ASC, id ASC";
        
        return $this->query($sql, [$examId]);
    }
    
    public function addQuestion($examId, $questionData) {
        $questionData['exam_id'] = $examId;
        
        if (!isset($questionData['question_order'])) {
            $count = $this->getQuestionCount($examId);
            $questionData['question_order'] = $count + 1;
        }
        
        $sql = "INSERT INTO exam_questions (exam_id, question, question_type, options, correct_answer, marks, question_order)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        return $this->execute($sql, [
            $questionData['exam_id'],
            $questionData['question'],
            $questionData['question_type'],
            $questionData['options'],
            $questionData['correct_answer'],
            $questionData['marks'],
            $questionData['question_order']
        ]);
    }
    
    public function updateQuestion($questionId, $questionData) {
        $sql = "UPDATE exam_questions 
                SET question = ?, question_type = ?, options = ?, correct_answer = ?, marks = ?, question_order = ?
                WHERE id = ?";
        
        return $this->execute($sql, [
            $questionData['question'],
            $questionData['question_type'],
            $questionData['options'],
            $questionData['correct_answer'],
            $questionData['marks'],
            $questionData['question_order'],
            $questionId
        ]);
    }
    
    public function deleteQuestion($questionId) {
        $sql = "DELETE FROM exam_questions WHERE id = ?";
        return $this->execute($sql, [$questionId]);
    }
    
    public function getQuestion($questionId) {
        $sql = "SELECT * FROM exam_questions WHERE id = ?";
        $result = $this->query($sql, [$questionId]);
        return $result[0] ?? null;
    }
    
    public function getQuestionCount($examId) {
        $sql = "SELECT COUNT(*) as count FROM exam_questions WHERE exam_id = ?";
        $result = $this->query($sql, [$examId]);
        return $result[0]['count'] ?? 0;
    }
    
    public function getTotalMarks($examId) {
        $sql = "SELECT SUM(marks) as total_marks FROM exam_questions WHERE exam_id = ?";
        $result = $this->query($sql, [$examId]);
        return $result[0]['total_marks'] ?? 0;
    }
    
    public function getUpcomingExams($classId = null) {
        $sql = "SELECT e.*, c.name as class_name, s.name as subject_name
                FROM exams e
                JOIN classes c ON e.class_id = c.id
                JOIN subjects s ON e.subject_id = s.id
                WHERE e.exam_date >= CURDATE() AND e.status = 'scheduled'";
        
        $params = [];
        
        if ($classId) {
            $sql .= " AND e.class_id = ?";
            $params[] = $classId;
        }
        
        $sql .= " ORDER BY e.exam_date ASC";
        
        return $this->query($sql, $params);
    }
    
    public function startExam($examId) {
        return $this->update($examId, [
            'status' => 'ongoing'
        ]);
    }
    
    public function endExam($examId) {
        return $this->update($examId, [
            'status' => 'completed'
        ]);
    }
}
