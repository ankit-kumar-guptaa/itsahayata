<?php
namespace App\Models;

use Core\Model;

class Result extends Model {
    protected $table = 'results';
    
    public function getByExam($examId) {
        $sql = "SELECT r.*, s.roll_number, u.name as student_name, 
                       c.name as class_name, e.total_marks
                FROM results r
                JOIN students s ON r.student_id = s.id
                JOIN users u ON s.user_id = u.id
                JOIN classes c ON s.class_id = c.id
                JOIN exams e ON r.exam_id = e.id
                WHERE r.exam_id = ?
                ORDER BY r.marks_obtained DESC, s.roll_number ASC";
        
        return $this->query($sql, [$examId]);
    }
    
    public function getByStudent($studentId, $publishedOnly = true) {
        $sql = "SELECT r.*, e.name as exam_name, e.exam_type, e.total_marks, 
                       e.exam_date, sub.name as subject_name
                FROM results r
                JOIN exams e ON r.exam_id = e.id
                JOIN subjects sub ON e.subject_id = sub.id
                WHERE r.student_id = ?";
        
        $params = [$studentId];
        
        if ($publishedOnly) {
            $sql .= " AND r.is_published = 1";
        }
        
        $sql .= " ORDER BY e.exam_date DESC";
        
        return $this->query($sql, $params);
    }
    
  public function enterMarks($examId, $studentId, $marks, $remarks = null) {
    // Get exam details to calculate percentage
    $examModel = new \App\Models\Exam();
    $exam = $examModel->find($examId);
    
    if (!$exam) {
        throw new \Exception("Exam not found");
    }
    
    // Calculate percentage manually
    $percentage = ($exam['total_marks'] > 0) ? ($marks / $exam['total_marks']) * 100 : 0;
    $grade = $this->calculateGrade($percentage);
    
    $data = [
        'exam_id' => $examId,
        'student_id' => $studentId,
        'marks_obtained' => $marks,
        'percentage' => round($percentage, 2), // Store calculated percentage
        'grade' => $grade,
        'remarks' => $remarks
    ];
    
    // Check if result already exists
    $existing = $this->getStudentExamResult($examId, $studentId);
    
    if ($existing) {
        return $this->update($existing['id'], $data);
    } else {
        return $this->create($data);
    }
}

    
    public function getStudentExamResult($examId, $studentId) {
        $sql = "SELECT * FROM results WHERE exam_id = ? AND student_id = ?";
        $result = $this->query($sql, [$examId, $studentId]);
        return $result[0] ?? null;
    }
    
    public function publishResults($examId) {
        $success = $this->execute("UPDATE results SET is_published = 1, published_at = NOW() WHERE exam_id = ?", [$examId]);
        
        if ($success) {
            $this->calculateRanks($examId);
        }
        
        return $success;
    }
    
    public function unpublishResults($examId) {
        return $this->execute("UPDATE results SET is_published = 0, published_at = NULL WHERE exam_id = ?", [$examId]);
    }
    
    public function calculateRanks($examId) {
        // Get all results for this exam sorted by marks
        $results = $this->getByExam($examId);
        
        $rank = 1;
        $prevMarks = null;
        $actualRank = 1;
        
        foreach ($results as $result) {
            if ($prevMarks !== null && $result['marks_obtained'] < $prevMarks) {
                $rank = $actualRank;
            }
            
            $this->update($result['id'], ['rank_in_class' => $rank]);
            
            $prevMarks = $result['marks_obtained'];
            $actualRank++;
        }
    }
    
    public function getExamStatistics($examId) {
        $sql = "SELECT 
                    COUNT(*) as total_students,
                    AVG(marks_obtained) as average_marks,
                    MAX(marks_obtained) as highest_marks,
                    MIN(marks_obtained) as lowest_marks,
                    COUNT(CASE WHEN marks_obtained >= (SELECT passing_marks FROM exams WHERE id = ?) THEN 1 END) as passed_students
                FROM results 
                WHERE exam_id = ?";
        
        $result = $this->query($sql, [$examId, $examId]);
        return $result[0] ?? null;
    }
    
    public function getGradeDistribution($examId) {
        $sql = "SELECT grade, COUNT(*) as count 
                FROM results 
                WHERE exam_id = ? 
                GROUP BY grade 
                ORDER BY 
                    FIELD(grade, 'A+', 'A', 'B+', 'B', 'C+', 'C', 'D', 'F')";
        
        return $this->query($sql, [$examId]);
    }
    
    public function getToppers($examId, $limit = 10) {
        $sql = "SELECT r.*, s.roll_number, u.name as student_name
                FROM results r
                JOIN students s ON r.student_id = s.id
                JOIN users u ON s.user_id = u.id
                WHERE r.exam_id = ? AND r.is_published = 1
                ORDER BY r.marks_obtained DESC
                LIMIT ?";
        
        return $this->query($sql, [$examId, $limit]);
    }
    
    private function calculateGrade($percentage) {
        if ($percentage >= 90) return 'A+';
        if ($percentage >= 80) return 'A';
        if ($percentage >= 70) return 'B+';
        if ($percentage >= 60) return 'B';
        if ($percentage >= 50) return 'C+';
        if ($percentage >= 40) return 'C';
        if ($percentage >= 33) return 'D';
        return 'F';
    }
}
