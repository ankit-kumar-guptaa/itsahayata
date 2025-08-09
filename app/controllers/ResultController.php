<?php
namespace App\Controllers;

use Core\Controller;
use Core\Helper;
use Core\CsvExport;
use App\Models\Result;
use App\Models\Exam;
use App\Models\Student;

class ResultController extends Controller {
    
    public function index() {
        $examModel = new Exam();
        $exams = $examModel->getAllWithDetails();
        
        // Add result statistics to each exam
        $resultModel = new Result();
        foreach ($exams as &$exam) {
            $exam['result_count'] = count($resultModel->getByExam($exam['id']));
            $exam['has_results'] = $exam['result_count'] > 0;
        }
        
        $this->view('result/index', [
            'title' => 'Result Management',
            'exams' => $exams
        ]);
    }
    
    public function enter($examId) {
        $examModel = new Exam();
        $exam = $examModel->getWithDetails($examId);
        
        if (!$exam) {
            $_SESSION['error'] = 'Exam not found';
            $this->redirect('/results');
        }
        
        $studentModel = new Student();
        $students = $studentModel->getByClass($exam['class_id']);
        
        if ($this->isPost()) {
            $marks = $this->input('marks', []);
            $remarks = $this->input('remarks', []);
            
            try {
                $resultModel = new Result();
                $successCount = 0;
                $errors = [];
                
                foreach ($marks as $studentId => $mark) {
                    if (is_numeric($mark) && $mark >= 0 && $mark <= $exam['total_marks']) {
                        $studentRemarks = $remarks[$studentId] ?? '';
                        
                        if ($resultModel->enterMarks($examId, $studentId, $mark, $studentRemarks)) {
                            $successCount++;
                        } else {
                            $errors[] = "Failed to save marks for student ID: $studentId";
                        }
                    } elseif (!empty($mark)) {
                        $errors[] = "Invalid marks for student ID: $studentId";
                    }
                }
                
                if ($successCount > 0) {
                    // Recalculate ranks
                    $resultModel->calculateRanks($examId);
                    
                    $_SESSION['success'] = "Results entered for $successCount students";
                    Helper::logActivity("Results entered for exam: {$exam['name']} ($successCount students)");
                }
                
                if (!empty($errors)) {
                    $_SESSION['warning'] = implode('; ', array_slice($errors, 0, 3));
                }
                
                $this->redirect('/results/show/' . $examId);
                
            } catch (\Exception $e) {
                $_SESSION['error'] = 'Failed to save results: ' . $e->getMessage();
                Helper::logActivity("Failed to enter results: " . $e->getMessage(), 'error');
            }
        }
        
        // Get existing results
        $resultModel = new Result();
        $existingResults = $resultModel->getByExam($examId);
        $existingResultsMap = [];
        
        foreach ($existingResults as $result) {
            $existingResultsMap[$result['student_id']] = $result;
        }
        
        $this->view('result/enter', [
            'title' => 'Enter Results - ' . $exam['name'],
            'exam' => $exam,
            'students' => $students,
            'existing_results' => $existingResultsMap
        ]);
    }
    
    public function showExamResults($examId) {
        $examModel = new Exam();
        $exam = $examModel->getWithDetails($examId);
        
        if (!$exam) {
            $_SESSION['error'] = 'Exam not found';
            $this->redirect('/results');
        }
        
        $resultModel = new Result();
        $results = $resultModel->getByExam($examId);
        $statistics = $resultModel->getExamStatistics($examId);
        $gradeDistribution = $resultModel->getGradeDistribution($examId);
        $toppers = $resultModel->getToppers($examId, 5);
        
        $this->view('result/view', [
            'title' => 'Results - ' . $exam['name'],
            'exam' => $exam,
            'results' => $results,
            'statistics' => $statistics,
            'grade_distribution' => $gradeDistribution,
            'toppers' => $toppers
        ]);
    }
    
    public function studentResults($studentId) {
        $studentModel = new Student();
        $student = $studentModel->findWithDetails($studentId);
        
        if (!$student) {
            $_SESSION['error'] = 'Student not found';
            $this->redirect('/students');
        }
        
        $academicYear = $this->input('academic_year', Helper::getCurrentAcademicYear());
        $publishedOnly = $_SESSION['user_type'] === 'student';
        
        $resultModel = new Result();
        $results = $resultModel->getByStudent($studentId, $publishedOnly);
        
        // Group results by exam type
        $groupedResults = [];
        foreach ($results as $result) {
            $examType = $result['exam_type'];
            if (!isset($groupedResults[$examType])) {
                $groupedResults[$examType] = [];
            }
            $groupedResults[$examType][] = $result;
        }
        
        // Calculate overall performance
        $overallStats = $this->calculateOverallPerformance($results);
        
        $this->view('result/student', [
            'title' => 'Results - ' . $student['name'],
            'student' => $student,
            'grouped_results' => $groupedResults,
            'overall_stats' => $overallStats,
            'academic_year' => $academicYear
        ]);
    }
    
    public function publish($examId) {
        $examModel = new Exam();
        $exam = $examModel->find($examId);
        
        if (!$exam) {
            $_SESSION['error'] = 'Exam not found';
            $this->redirect('/results');
        }
        
        try {
            $resultModel = new Result();
            
            if ($resultModel->publishResults($examId)) {
                // Send notifications to parents/students
                $this->sendResultNotifications($examId);
                
                $_SESSION['success'] = 'Results published successfully. Notifications sent.';
                Helper::logActivity("Results published for exam: {$exam['name']}");
            } else {
                $_SESSION['error'] = 'Failed to publish results';
            }
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Failed to publish results: ' . $e->getMessage();
            Helper::logActivity("Failed to publish results: " . $e->getMessage(), 'error');
        }
        
        $this->redirect('/results/show/' . $examId);
    }
    
    public function unpublish($examId) {
        $examModel = new Exam();
        $exam = $examModel->find($examId);
        
        if (!$exam) {
            $_SESSION['error'] = 'Exam not found';
            $this->redirect('/results');
        }
        
        try {
            $resultModel = new Result();
            
            if ($resultModel->unpublishResults($examId)) {
                $_SESSION['success'] = 'Results unpublished successfully';
                Helper::logActivity("Results unpublished for exam: {$exam['name']}");
            } else {
                $_SESSION['error'] = 'Failed to unpublish results';
            }
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Failed to unpublish results: ' . $e->getMessage();
        }
        
        $this->redirect('/results/show/' . $examId);
    }
    
    public function export($examId) {
        $examModel = new Exam();
        $exam = $examModel->getWithDetails($examId);
        
        if (!$exam) {
            $_SESSION['error'] = 'Exam not found';
            $this->redirect('/results');
        }
        
        try {
            $resultModel = new Result();
            $results = $resultModel->getByExam($examId);
            
            $headers = [
                'Roll Number', 'Student Name', 'Class', 'Marks Obtained',
                'Total Marks', 'Percentage', 'Grade', 'Rank', 'Status', 'Remarks'
            ];
            
            $data = [];
            foreach ($results as $result) {
                $status = 'Fail';
                if ($result['marks_obtained'] >= ($exam['passing_marks'] ?? 0)) {
                    $status = 'Pass';
                }
                
                $data[] = [
                    $result['roll_number'],
                    $result['student_name'],
                    $result['class_name'],
                    $result['marks_obtained'],
                    $exam['total_marks'],
                    $result['percentage'] . '%',
                    $result['grade'],
                    $result['rank_in_class'] ?: 'N/A',
                    $status,
                    $result['remarks'] ?: ''
                ];
            }
            
            Helper::logActivity("Results exported for exam: {$exam['name']}");
            CsvExport::download($exam['name'] . '_results_' . date('Y-m-d') . '.csv', $headers, $data);
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Export failed: ' . $e->getMessage();
            Helper::logActivity("Result export failed: " . $e->getMessage(), 'error');
            $this->redirect('/results/show/' . $examId);
        }
    }
    
    public function rankList($examId) {
        $examModel = new Exam();
        $exam = $examModel->getWithDetails($examId);
        
        if (!$exam) {
            $_SESSION['error'] = 'Exam not found';
            $this->redirect('/results');
        }
        
        $resultModel = new Result();
        $results = $resultModel->getByExam($examId);
        
        // Filter only published results for non-admin users
        if ($_SESSION['user_type'] !== 'admin') {
            $results = array_filter($results, function($result) {
                return $result['is_published'];
            });
        }
        
        $this->view('result/rank-list', [
            'title' => 'Rank List - ' . $exam['name'],
            'exam' => $exam,
            'results' => $results
        ]);
    }
    
    public function statistics($examId) {
        $examModel = new Exam();
        $exam = $examModel->getWithDetails($examId);
        
        if (!$exam) {
            $_SESSION['error'] = 'Exam not found';
            $this->redirect('/results');
        }
        
        $resultModel = new Result();
        $statistics = $resultModel->getExamStatistics($examId);
        $gradeDistribution = $resultModel->getGradeDistribution($examId);
        $toppers = $resultModel->getToppers($examId, 10);
        
        // Additional statistics
        $results = $resultModel->getByExam($examId);
        $passingMarks = $exam['passing_marks'] ?? 0;
        
        $passCount = count(array_filter($results, function($r) use ($passingMarks) {
            return $r['marks_obtained'] >= $passingMarks;
        }));
        
        $failCount = count($results) - $passCount;
        $passPercentage = count($results) > 0 ? round(($passCount / count($results)) * 100, 2) : 0;
        
        $this->view('result/statistics', [
            'title' => 'Statistics - ' . $exam['name'],
            'exam' => $exam,
            'statistics' => $statistics,
            'grade_distribution' => $gradeDistribution,
            'toppers' => $toppers,
            'pass_count' => $passCount,
            'fail_count' => $failCount,
            'pass_percentage' => $passPercentage
        ]);
    }
    
    public function comparison() {
        $examModel = new Exam();
        $resultModel = new Result();
        
        $selectedExams = $this->input('exam_ids', []);
        $comparisonData = [];
        
        if (!empty($selectedExams) && count($selectedExams) >= 2) {
            foreach ($selectedExams as $examId) {
                $exam = $examModel->find($examId);
                $statistics = $resultModel->getExamStatistics($examId);
                
                if ($exam && $statistics) {
                    $comparisonData[] = array_merge($exam, $statistics);
                }
            }
        }
        
        $availableExams = $examModel->query(
            "SELECT e.*, COUNT(r.id) as result_count 
             FROM exams e 
             LEFT JOIN results r ON e.id = r.exam_id 
             GROUP BY e.id 
             HAVING result_count > 0 
             ORDER BY e.exam_date DESC"
        );
        
        $this->view('result/comparison', [
            'title' => 'Exam Comparison',
            'available_exams' => $availableExams,
            'selected_exams' => $selectedExams,
            'comparison_data' => $comparisonData
        ]);
    }
    
    private function calculateOverallPerformance($results) {
        if (empty($results)) {
            return [
                'total_exams' => 0,
                'average_percentage' => 0,
                'highest_percentage' => 0,
                'lowest_percentage' => 0,
                'total_marks_obtained' => 0,
                'total_marks_possible' => 0
            ];
        }
        
        $totalMarksObtained = array_sum(array_column($results, 'marks_obtained'));
        $totalMarksPossible = array_sum(array_column($results, 'total_marks'));
        $percentages = array_column($results, 'percentage');
        
        return [
            'total_exams' => count($results),
            'average_percentage' => round(array_sum($percentages) / count($percentages), 2),
            'highest_percentage' => max($percentages),
            'lowest_percentage' => min($percentages),
            'total_marks_obtained' => $totalMarksObtained,
            'total_marks_possible' => $totalMarksPossible,
            'overall_percentage' => $totalMarksPossible > 0 ? round(($totalMarksObtained / $totalMarksPossible) * 100, 2) : 0
        ];
    }
    
    private function sendResultNotifications($examId) {
        try {
            $resultModel = new Result();
            $examModel = new Exam();
            $studentModel = new Student();
            
            $exam = $examModel->getWithDetails($examId);
            $results = $resultModel->getByExam($examId);
            
            $sentCount = 0;
            
            foreach ($results as $result) {
                $student = $studentModel->findWithDetails($result['student_id']);
                
                if ($student && $student['parent_email'] && Helper::isValidEmail($student['parent_email'])) {
                    $status = $result['marks_obtained'] >= ($exam['passing_marks'] ?? 0) ? 'Pass' : 'Fail';
                    
                    $subject = "Exam Result Published - {$exam['name']}";
                    $body = "
                        <h3>Exam Result for {$student['name']}</h3>
                        <p>Dear Parent,</p>
                        <p>The results for <strong>{$exam['name']}</strong> have been published.</p>
                        
                        <table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>
                            <tr style='background-color: #f8f9fa;'>
                                <th style='padding: 10px; text-align: left;'>Detail</th>
                                <th style='padding: 10px; text-align: left;'>Value</th>
                            </tr>
                            <tr>
                                <td style='padding: 10px;'>Student Name</td>
                                <td style='padding: 10px;'>{$student['name']}</td>
                            </tr>
                            <tr>
                                <td style='padding: 10px;'>Roll Number</td>
                                <td style='padding: 10px;'>{$student['roll_number']}</td>
                            </tr>
                            <tr>
                                <td style='padding: 10px;'>Subject</td>
                                <td style='padding: 10px;'>{$exam['subject_name']}</td>
                            </tr>
                            <tr>
                                <td style='padding: 10px;'>Marks Obtained</td>
                                <td style='padding: 10px;'>{$result['marks_obtained']} / {$exam['total_marks']}</td>
                            </tr>
                            <tr>
                                <td style='padding: 10px;'>Percentage</td>
                                <td style='padding: 10px;'>{$result['percentage']}%</td>
                            </tr>
                            <tr>
                                <td style='padding: 10px;'>Grade</td>
                                <td style='padding: 10px;'>{$result['grade']}</td>
                            </tr>
                            <tr>
                                <td style='padding: 10px;'>Class Rank</td>
                                <td style='padding: 10px;'>" . ($result['rank_in_class'] ?: 'N/A') . "</td>
                            </tr>
                            <tr>
                                <td style='padding: 10px;'>Result</td>
                                <td style='padding: 10px;'><strong style='color: " . ($status === 'Pass' ? 'green' : 'red') . ";'>$status</strong></td>
                            </tr>
                        </table>
                        
                        " . ($result['remarks'] ? "<p><strong>Remarks:</strong> {$result['remarks']}</p>" : "") . "
                        
                        <p>For detailed results and analysis, please login to the parent portal.</p>
                        
                        <p>Best regards,<br>
                        " . ($_SESSION['CLIENT_NAME'] ?? 'Institute Management') . "</p>
                    ";
                    
                    if (Helper::sendMail($student['parent_email'], $subject, $body)) {
                        $sentCount++;
                    }
                }
            }
            
            Helper::logActivity("Result notifications sent: $sentCount emails for exam: {$exam['name']}");
            
        } catch (\Exception $e) {
            Helper::logActivity("Failed to send result notifications: " . $e->getMessage(), 'error');
        }
    }
}
