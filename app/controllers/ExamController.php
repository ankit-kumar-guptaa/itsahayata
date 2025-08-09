<?php
namespace App\Controllers;

use Core\Controller;
use Core\Helper;
use App\Models\Exam;
use App\Models\ClassModel;
use App\Models\Subject;
use App\Models\Student;

class ExamController extends Controller {
    
    public function index() {
        $examModel = new Exam();
        $exams = $examModel->getAllWithDetails();
        
        $this->view('exam/index', [
            'title' => 'Exam Management',
            'exams' => $exams
        ]);
    }
    
    public function create() {
        if ($this->isPost()) {
            $examData = [
                'name' => Helper::sanitize($this->input('name')),
                'exam_type' => $this->input('exam_type'),
                'class_id' => $this->input('class_id'),
                'subject_id' => $this->input('subject_id'),
                'total_marks' => $this->input('total_marks'),
                'passing_marks' => $this->input('passing_marks'),
                'exam_date' => $this->input('exam_date'),
                'exam_time' => $this->input('exam_time'),
                'duration_minutes' => $this->input('duration_minutes'),
                'instructions' => Helper::sanitize($this->input('instructions')),
                'is_online' => $this->input('is_online') ? 1 : 0,
                'status' => 'scheduled',
                'created_by' => $_SESSION['user_id']
            ];
            
            $errors = $this->validate($examData, [
                'name' => 'required',
                'exam_type' => 'required',
                'class_id' => 'required',
                'subject_id' => 'required',
                'total_marks' => 'required|numeric',
                'exam_date' => 'required'
            ]);
            
            // Validate passing marks
            if ($examData['passing_marks'] && $examData['passing_marks'] > $examData['total_marks']) {
                $errors['passing_marks'] = 'Passing marks cannot be greater than total marks';
            }
            
            // Check for duplicate exam
            $examModel = new Exam();
            $existing = $examModel->query(
                "SELECT id FROM exams WHERE name = ? AND class_id = ? AND subject_id = ? AND exam_date = ?",
                [$examData['name'], $examData['class_id'], $examData['subject_id'], $examData['exam_date']]
            );
            
            if (!empty($existing)) {
                $errors['name'] = 'Exam with same name already exists for this class and subject on this date';
            }
            
            if (empty($errors)) {
                try {
                    $examId = $examModel->create($examData);
                    
                    $_SESSION['success'] = 'Exam created successfully';
                    Helper::logActivity("New exam created: {$examData['name']} for class ID {$examData['class_id']}");
                    
                    $this->redirect('/exams/questions/' . $examId);
                    
                } catch (\Exception $e) {
                    $_SESSION['error'] = 'Failed to create exam: ' . $e->getMessage();
                    Helper::logActivity("Failed to create exam: " . $e->getMessage(), 'error');
                }
            } else {
                $_SESSION['errors'] = $errors;
                $_SESSION['old_data'] = $examData;
            }
        }
        
        $classModel = new ClassModel();
        $classes = $classModel->getAllWithTeacher();
        
        $this->view('exam/create', [
            'title' => 'Create New Exam',
            'classes' => $classes
        ]);
    }
    
    public function show($id) {
        $examModel = new Exam();
        $exam = $examModel->getWithDetails($id);
        
        if (!$exam) {
            $_SESSION['error'] = 'Exam not found';
            $this->redirect('/exams');
        }
        
        $questions = $examModel->getQuestions($id);
        $totalMarks = $examModel->getTotalMarks($id);
        
        $this->view('exam/view', [
            'title' => 'Exam Details - ' . $exam['name'],
            'exam' => $exam,
            'questions' => $questions,
            'total_marks' => $totalMarks
        ]);
    }
    
    public function edit($id) {
        $examModel = new Exam();
        $exam = $examModel->find($id);
        
        if (!$exam) {
            $_SESSION['error'] = 'Exam not found';
            $this->redirect('/exams');
        }
        
        // Prevent editing if exam is completed or ongoing
        if (in_array($exam['status'], ['ongoing', 'completed'])) {
            $_SESSION['warning'] = 'Cannot edit exam that is ongoing or completed';
            $this->redirect('/exams/show/' . $id);
        }
        
        if ($this->isPost()) {
            $examData = [
                'name' => Helper::sanitize($this->input('name')),
                'exam_type' => $this->input('exam_type'),
                'class_id' => $this->input('class_id'),
                'subject_id' => $this->input('subject_id'),
                'total_marks' => $this->input('total_marks'),
                'passing_marks' => $this->input('passing_marks'),
                'exam_date' => $this->input('exam_date'),
                'exam_time' => $this->input('exam_time'),
                'duration_minutes' => $this->input('duration_minutes'),
                'instructions' => Helper::sanitize($this->input('instructions')),
                'is_online' => $this->input('is_online') ? 1 : 0
            ];
            
            $errors = $this->validate($examData, [
                'name' => 'required',
                'exam_type' => 'required',
                'class_id' => 'required',
                'subject_id' => 'required',
                'total_marks' => 'required|numeric',
                'exam_date' => 'required'
            ]);
            
            if (empty($errors)) {
                try {
                    $examModel->update($id, $examData);
                    
                    $_SESSION['success'] = 'Exam updated successfully';
                    Helper::logActivity("Exam updated: {$examData['name']} (ID: $id)");
                    
                    $this->redirect('/exams/show/' . $id);
                    
                } catch (\Exception $e) {
                    $_SESSION['error'] = 'Failed to update exam: ' . $e->getMessage();
                }
            } else {
                $_SESSION['errors'] = $errors;
            }
        }
        
        $classModel = new ClassModel();
        $classes = $classModel->getAllWithTeacher();
        
        $subjectModel = new Subject();
        $subjects = $subjectModel->getByClass($exam['class_id']);
        
        $this->view('exam/edit', [
            'title' => 'Edit Exam - ' . $exam['name'],
            'exam' => $exam,
            'classes' => $classes,
            'subjects' => $subjects
        ]);
    }
    
    public function delete($id) {
        $examModel = new Exam();
        $exam = $examModel->find($id);
        
        if (!$exam) {
            $_SESSION['error'] = 'Exam not found';
            $this->redirect('/exams');
        }
        
        // Prevent deletion if results exist
        $resultCount = $this->db->query("SELECT COUNT(*) as count FROM results WHERE exam_id = ?", [$id]);
        if ($resultCount && $resultCount[0]['count'] > 0) {
            $_SESSION['warning'] = 'Cannot delete exam. Results already exist for this exam.';
            $this->redirect('/exams');
        }
        
        try {
            // Delete questions first
            $this->db->execute("DELETE FROM exam_questions WHERE exam_id = ?", [$id]);
            
            // Delete exam
            $examModel->delete($id);
            
            $_SESSION['success'] = 'Exam deleted successfully';
            Helper::logActivity("Exam deleted: {$exam['name']} (ID: $id)");
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Failed to delete exam: ' . $e->getMessage();
            Helper::logActivity("Failed to delete exam ID $id: " . $e->getMessage(), 'error');
        }
        
        $this->redirect('/exams');
    }
    
    public function questions($id) {
        $examModel = new Exam();
        $exam = $examModel->find($id);
        
        if (!$exam) {
            $_SESSION['error'] = 'Exam not found';
            $this->redirect('/exams');
        }
        
        if ($this->isPost()) {
            $questionData = [
                'question' => Helper::sanitize($this->input('question')),
                'question_type' => $this->input('question_type'),
                'marks' => $this->input('marks', 1),
                'question_order' => $this->input('question_order', 0)
            ];
            
            // Handle options based on question type
            if ($questionData['question_type'] === 'mcq') {
                $options = [
                    'A' => Helper::sanitize($this->input('option_a')),
                    'B' => Helper::sanitize($this->input('option_b')),
                    'C' => Helper::sanitize($this->input('option_c')),
                    'D' => Helper::sanitize($this->input('option_d'))
                ];
                $questionData['options'] = json_encode($options);
                $questionData['correct_answer'] = $this->input('correct_answer');
            } elseif ($questionData['question_type'] === 'true_false') {
                $questionData['options'] = json_encode(['True', 'False']);
                $questionData['correct_answer'] = $this->input('correct_answer');
            } else {
                $questionData['options'] = null;
                $questionData['correct_answer'] = Helper::sanitize($this->input('sample_answer'));
            }
            
            $errors = $this->validate($questionData, [
                'question' => 'required',
                'question_type' => 'required',
                'marks' => 'required|numeric'
            ]);
            
            if ($questionData['question_type'] === 'mcq' && empty($questionData['correct_answer'])) {
                $errors['correct_answer'] = 'Please select correct answer for MCQ';
            }
            
            if (empty($errors)) {
                try {
                    $examModel->addQuestion($id, $questionData);
                    
                    $_SESSION['success'] = 'Question added successfully';
                    Helper::logActivity("Question added to exam: {$exam['name']}");
                    
                } catch (\Exception $e) {
                    $_SESSION['error'] = 'Failed to add question: ' . $e->getMessage();
                }
            } else {
                $_SESSION['errors'] = $errors;
            }
            
            $this->redirect('/exams/questions/' . $id);
        }
        
        $questions = $examModel->getQuestions($id);
        
        $this->view('exam/questions', [
            'title' => 'Manage Questions - ' . $exam['name'],
            'exam' => $exam,
            'questions' => $questions
        ]);
    }
    
    public function editQuestion($examId, $questionId) {
        $examModel = new Exam();
        $exam = $examModel->find($examId);
        $question = $examModel->getQuestion($questionId);
        
        if (!$exam || !$question) {
            $_SESSION['error'] = 'Exam or question not found';
            $this->redirect('/exams');
        }
        
        if ($this->isPost()) {
            $questionData = [
                'question' => Helper::sanitize($this->input('question')),
                'question_type' => $this->input('question_type'),
                'marks' => $this->input('marks'),
                'question_order' => $this->input('question_order')
            ];
            
            // Handle options based on question type
            if ($questionData['question_type'] === 'mcq') {
                $options = [
                    'A' => Helper::sanitize($this->input('option_a')),
                    'B' => Helper::sanitize($this->input('option_b')),
                    'C' => Helper::sanitize($this->input('option_c')),
                    'D' => Helper::sanitize($this->input('option_d'))
                ];
                $questionData['options'] = json_encode($options);
                $questionData['correct_answer'] = $this->input('correct_answer');
            } elseif ($questionData['question_type'] === 'true_false') {
                $questionData['options'] = json_encode(['True', 'False']);
                $questionData['correct_answer'] = $this->input('correct_answer');
            } else {
                $questionData['options'] = null;
                $questionData['correct_answer'] = Helper::sanitize($this->input('sample_answer'));
            }
            
            try {
                $examModel->updateQuestion($questionId, $questionData);
                
                $_SESSION['success'] = 'Question updated successfully';
                $this->redirect('/exams/questions/' . $examId);
                
            } catch (\Exception $e) {
                $_SESSION['error'] = 'Failed to update question: ' . $e->getMessage();
            }
        }
        
        $this->view('exam/edit-question', [
            'title' => 'Edit Question',
            'exam' => $exam,
            'question' => $question
        ]);
    }
    
    public function deleteQuestion($examId, $questionId) {
        $examModel = new Exam();
        
        try {
            $examModel->deleteQuestion($questionId);
            $_SESSION['success'] = 'Question deleted successfully';
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Failed to delete question: ' . $e->getMessage();
        }
        
        $this->redirect('/exams/questions/' . $examId);
    }
    
    public function startExam($id) {
        $examModel = new Exam();
        $exam = $examModel->find($id);
        
        if (!$exam) {
            $_SESSION['error'] = 'Exam not found';
            $this->redirect('/exams');
        }
        
        if ($exam['status'] !== 'scheduled') {
            $_SESSION['warning'] = 'Exam is not in scheduled status';
            $this->redirect('/exams');
        }
        
        try {
            $examModel->startExam($id);
            $_SESSION['success'] = 'Exam started successfully';
            Helper::logActivity("Exam started: {$exam['name']}");
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Failed to start exam: ' . $e->getMessage();
        }
        
        $this->redirect('/exams/show/' . $id);
    }
    
    public function takeExam($id) {
        // For students to take online exam
        if ($_SESSION['user_type'] !== 'student') {
            $_SESSION['error'] = 'Only students can take exams';
            $this->redirect('/dashboard');
        }
        
        $examModel = new Exam();
        $exam = $examModel->getWithDetails($id);
        
        if (!$exam || !$exam['is_online']) {
            $_SESSION['error'] = 'Online exam not found or not available';
            $this->redirect('/dashboard');
        }
        
        if ($exam['status'] !== 'ongoing') {
            $_SESSION['error'] = 'Exam is not currently active';
            $this->redirect('/dashboard');
        }
        
        // Check if student belongs to exam class
        $studentModel = new Student();
        $student = $studentModel->query(
            "SELECT s.* FROM students s JOIN users u ON s.user_id = u.id WHERE u.id = ? AND s.class_id = ?",
            [$_SESSION['user_id'], $exam['class_id']]
        );
        
        if (empty($student)) {
            $_SESSION['error'] = 'You are not enrolled in this exam class';
            $this->redirect('/dashboard');
        }
        
        // Check if already submitted
        $existingResult = $this->db->query(
            "SELECT id FROM results WHERE exam_id = ? AND student_id = ?",
            [$id, $student[0]['id']]
        );
        
        if (!empty($existingResult)) {
            $_SESSION['warning'] = 'You have already submitted this exam';
            $this->redirect('/dashboard');
        }
        
        $questions = $examModel->getQuestions($id);
        
        $this->view('exam/take-online', [
            'title' => 'Online Exam - ' . $exam['name'],
            'exam' => $exam,
            'questions' => $questions,
            'student' => $student[0]
        ]);
    }
    
    public function submitExam($id) {
        if (!$this->isPost() || $_SESSION['user_type'] !== 'student') {
            $_SESSION['error'] = 'Invalid submission';
            $this->redirect('/dashboard');
        }
        
        $answers = $this->input('answers', []);
        
        try {
            $examModel = new Exam();
            $exam = $examModel->find($id);
            $questions = $examModel->getQuestions($id);
            
            // Get student
            $studentModel = new Student();
            $student = $studentModel->query(
                "SELECT s.* FROM students s JOIN users u ON s.user_id = u.id WHERE u.id = ?",
                [$_SESSION['user_id']]
            );
            
            if (empty($student)) {
                throw new \Exception('Student not found');
            }
            
            // Calculate marks
            $totalMarks = 0;
            $obtainedMarks = 0;
            
            foreach ($questions as $question) {
                $totalMarks += $question['marks'];
                
                if (isset($answers[$question['id']])) {
                    $studentAnswer = $answers[$question['id']];
                    
                    if ($question['question_type'] === 'mcq' || $question['question_type'] === 'true_false') {
                        if (strtolower($studentAnswer) === strtolower($question['correct_answer'])) {
                            $obtainedMarks += $question['marks'];
                        }
                    }
                    // For subjective questions, manual evaluation needed
                }
            }
            
            // Save result
            $resultModel = new \App\Models\Result();
            $resultModel->enterMarks($id, $student[0]['id'], $obtainedMarks);
            
            $_SESSION['success'] = 'Exam submitted successfully';
            Helper::logActivity("Online exam submitted: {$exam['name']} by student ID {$student[0]['id']}");
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Failed to submit exam: ' . $e->getMessage();
            Helper::logActivity("Failed to submit exam: " . $e->getMessage(), 'error');
        }
        
        $this->redirect('/dashboard');
    }
    
    public function schedule() {
        $examModel = new Exam();
        $upcomingExams = $examModel->getUpcomingExams();
        
        $this->view('exam/schedule', [
            'title' => 'Exam Schedule',
            'upcoming_exams' => $upcomingExams
        ]);
    }
}
