<?php
namespace App\Controllers;

use Core\Controller;
use Core\Helper;
use Core\CsvExport;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\ClassModel;
use App\Models\Attendance;
use App\Models\Result;
use App\Models\Fee;

class ReportController extends Controller {
    
    public function index() {
        // Dashboard with all report options
        $studentModel = new Student();
        $teacherModel = new Teacher();
        $classModel = new ClassModel();
        
        $data = [
            'title' => 'Reports & Analytics',
            'total_students' => $studentModel->count(),
            'total_teachers' => $teacherModel->count(),
            'total_classes' => $classModel->count("status = 'active'")
        ];
        
        // // Recent activity stats
        // $data['recent_stats'] = [
        //     'new_students_this_month' => $studentModel->count("DATE(created_at) >= DATE_SUB(NOW(), INTERVAL 1 MONTH)"),
        //     'attendance_today' => $this->db->query("SELECT COUNT(*) as count FROM attendance WHERE DATE(date) = CURDATE()",[0]['count'] ?? 0,
        //     'pending_fees' => count((new Fee())->getPendingFees(null, 100))
        // ];

        $data['recent_stats'] = [
    'new_students_this_month' => $studentModel->count("DATE(created_at) >= DATE_SUB(NOW(), INTERVAL 1 MONTH)"),
    
    'attendance_today' => ($this->db->query("SELECT COUNT(*) as count FROM attendance WHERE DATE(date) = CURDATE()")[0]['count']) ?? 0,
    
    'pending_fees' => count((new Fee())->getPendingFees(null, 100))
];

        
        $this->view('reports/index', $data);
    }
    
    public function attendance() {
        $classModel = new ClassModel();
        $classes = $classModel->getAllWithTeacher();
        
        $classId = $this->input('class_id');
        $fromDate = $this->input('from_date', date('Y-m-01'));
        $toDate = $this->input('to_date', date('Y-m-t'));
        $reportType = $this->input('type', 'summary');
        
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->exportAttendanceReport($classId, $fromDate, $toDate, $reportType);
            return;
        }
        
        $data = [
            'title' => 'Attendance Reports',
            'classes' => $classes,
            'selected_class' => $classId,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'report_type' => $reportType
        ];
        
        if ($classId) {
            $attendanceModel = new Attendance();
            
            if ($reportType === 'detailed') {
                $data['detailed_report'] = $this->getDetailedAttendanceReport($classId, $fromDate, $toDate);
            } else {
                $data['summary_report'] = $attendanceModel->getAttendanceReport($classId, $fromDate, $toDate);
            }
            
            // Calculate class average
            if (!empty($data['summary_report'])) {
                $totalPercentage = array_sum(array_column($data['summary_report'], 'attendance_percentage'));
                $data['class_average'] = round($totalPercentage / count($data['summary_report']), 2);
            }
        }
        
        $this->view('reports/attendance', $data);
    }
    
    public function results() {
        $classModel = new ClassModel();
        $classes = $classModel->getAllWithTeacher();
        
        $classId = $this->input('class_id');
        $examType = $this->input('exam_type');
        
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->exportResultsReport($classId, $examType);
            return;
        }
        
        $data = [
            'title' => 'Result Analysis',
            'classes' => $classes,
            'selected_class' => $classId,
            'exam_type' => $examType
        ];
        
        if ($classId) {
            // Get class performance report
            $sql = "SELECT 
                        e.id, e.name as exam_name, e.exam_type, e.total_marks, e.passing_marks,
                        COUNT(r.id) as total_students,
                        COALESCE(AVG(r.marks_obtained), 0) as average_marks,
                        COALESCE(MAX(r.marks_obtained), 0) as highest_marks,
                        COALESCE(MIN(r.marks_obtained), 0) as lowest_marks,
                        COUNT(CASE WHEN r.marks_obtained >= e.passing_marks THEN 1 END) as passed_students,
                        ROUND((COUNT(CASE WHEN r.marks_obtained >= e.passing_marks THEN 1 END) / COUNT(r.id)) * 100, 2) as pass_percentage
                    FROM exams e
                    LEFT JOIN results r ON e.id = r.exam_id AND r.is_published = 1
                    WHERE e.class_id = ?";
            
            $params = [$classId];
            
            if ($examType) {
                $sql .= " AND e.exam_type = ?";
                $params[] = $examType;
            }
            
            $sql .= " GROUP BY e.id ORDER BY e.exam_date DESC";
            
            $data['exam_performance'] = $this->db->query($sql, $params);
            
            // Subject-wise performance
            $subjectPerformance = $this->db->query(
                "SELECT s.name as subject_name, 
                        COUNT(r.id) as total_exams,
                        AVG(r.percentage) as average_percentage,
                        MAX(r.percentage) as highest_percentage,
                        MIN(r.percentage) as lowest_percentage
                 FROM subjects s
                 LEFT JOIN exams e ON s.id = e.subject_id
                 LEFT JOIN results r ON e.id = r.exam_id AND r.is_published = 1
                 WHERE s.class_id = ?
                 GROUP BY s.id
                 ORDER BY average_percentage DESC",
                [$classId]
            );
            
            $data['subject_performance'] = $subjectPerformance;
        }
        
        $this->view('reports/results', $data);
    }
    
    public function fees() {
        $classModel = new ClassModel();
        $classes = $classModel->getAllWithTeacher();
        
        $classId = $this->input('class_id');
        $fromDate = $this->input('from_date', date('Y-m-01'));
        $toDate = $this->input('to_date', date('Y-m-t'));
        $status = $this->input('status');
        
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->exportFeesReport($classId, $fromDate, $toDate, $status);
            return;
        }
        
        $data = [
            'title' => 'Fee Reports',
            'classes' => $classes,
            'selected_class' => $classId,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'status' => $status
        ];
        
        if ($classId) {
            $feeModel = new Fee();
            $data['fee_summary'] = $feeModel->getCollectionReport($fromDate, $toDate, $classId);
            
            // Calculate totals
            $totalAmount = array_sum(array_column($data['fee_summary'], 'total_amount'));
            $collectedAmount = array_sum(array_column($data['fee_summary'], 'collected_amount'));
            $pendingAmount = array_sum(array_column($data['fee_summary'], 'pending_amount'));
            
            $data['totals'] = [
                'total_amount' => $totalAmount,
                'collected_amount' => $collectedAmount,
                'pending_amount' => $pendingAmount,
                'collection_percentage' => $totalAmount > 0 ? round(($collectedAmount / $totalAmount) * 100, 2) : 0
            ];
        }
        
        $this->view('reports/fees', $data);
    }
    
    public function academic() {
        $academicYear = $this->input('academic_year', Helper::getCurrentAcademicYear());
        
        $data = [
            'title' => 'Academic Report',
            'academic_year' => $academicYear
        ];
        
        // Overall statistics
        $studentModel = new Student();
        $teacherModel = new Teacher();
        $classModel = new ClassModel();
        
        $data['overall_stats'] = [
            'total_students' => $studentModel->count(),
            'total_teachers' => $teacherModel->count(),
            'total_classes' => $classModel->count("status = 'active'")
        ];
        
        // Class-wise student distribution
        $data['class_distribution'] = $this->db->query(
            "SELECT c.name as class_name, c.section, COUNT(s.id) as student_count
             FROM classes c
             LEFT JOIN students s ON c.id = s.class_id
             JOIN users u ON s.user_id = u.id AND u.status = 'active'
             WHERE c.status = 'active'
             GROUP BY c.id
             ORDER BY c.name, c.section"
        );
        
        // Overall attendance percentage
        $attendanceStats = $this->db->query(
            "SELECT 
                COUNT(a.id) as total_attendance_records,
                SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
                ROUND((SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) / COUNT(a.id)) * 100, 2) as overall_attendance_percentage
             FROM attendance a
             WHERE YEAR(a.date) = ?",
            [date('Y')]
        );
        
        $data['attendance_stats'] = $attendanceStats[0] ?? ['overall_attendance_percentage' => 0];
        
        // Exam statistics
        $examStats = $this->db->query(
            "SELECT 
                COUNT(DISTINCT e.id) as total_exams,
                COUNT(r.id) as total_results,
                ROUND(AVG(r.percentage), 2) as overall_average_percentage,
                COUNT(CASE WHEN r.marks_obtained >= e.passing_marks THEN 1 END) as total_passed,
                ROUND((COUNT(CASE WHEN r.marks_obtained >= e.passing_marks THEN 1 END) / COUNT(r.id)) * 100, 2) as overall_pass_percentage
             FROM exams e
             LEFT JOIN results r ON e.id = r.exam_id AND r.is_published = 1"
        );
        
        $data['exam_stats'] = $examStats[0] ?? [];
        
        // Monthly trends
        $data['monthly_trends'] = $this->db->query(
            "SELECT 
                MONTH(created_at) as month,
                YEAR(created_at) as year,
                COUNT(*) as new_admissions
             FROM students s
             JOIN users u ON s.user_id = u.id
             WHERE u.created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
             GROUP BY YEAR(u.created_at), MONTH(u.created_at)
             ORDER BY year DESC, month DESC"
        );
        
        $this->view('reports/academic', $data);
    }
    
    public function studentPerformance() {
        $studentId = $this->input('student_id');
        $academicYear = $this->input('academic_year', Helper::getCurrentAcademicYear());
        
        $data = [
            'title' => 'Student Performance Analysis',
            'academic_year' => $academicYear
        ];
        
        if ($studentId) {
            $studentModel = new Student();
            $student = $studentModel->findWithDetails($studentId);
            
            if (!$student) {
                $_SESSION['error'] = 'Student not found';
                $this->redirect('/reports');
            }
            
            $data['student'] = $student;
            
            // Get all results
            $resultModel = new Result();
            $results = $resultModel->getByStudent($studentId, true);
            
            // Get attendance summary
            $attendanceModel = new Attendance();
            $attendance = $attendanceModel->getByStudent($studentId, date('Y-04-01'), date('Y-03-31'));
            
            $data['results'] = $results;
            $data['attendance_summary'] = $this->calculateAttendanceSummary($attendance);
            $data['performance_trends'] = $this->calculatePerformanceTrends($results);
        }
        
        // Get all students for selection
        $studentModel = new Student();
        $data['students'] = $studentModel->getAllWithDetails();
        
        $this->view('reports/student-performance', $data);
    }
    
    private function getDetailedAttendanceReport($classId, $fromDate, $toDate) {
        return $this->db->query(
            "SELECT 
                DATE(a.date) as attendance_date,
                COUNT(a.id) as total_marked,
                SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count,
                ROUND((SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) / COUNT(a.id)) * 100, 2) as daily_percentage
             FROM attendance a
             WHERE a.class_id = ? AND a.date BETWEEN ? AND ?
             GROUP BY DATE(a.date)
             ORDER BY a.date DESC",
            [$classId, $fromDate, $toDate]
        );
    }
    
    private function calculateAttendanceSummary($attendance) {
        if (empty($attendance)) {
            return ['total_days' => 0, 'present_days' => 0, 'percentage' => 0];
        }
        
        $totalDays = count($attendance);
        $presentDays = count(array_filter($attendance, function($a) {
            return in_array($a['status'], ['present', 'late']);
        }));
        
        return [
            'total_days' => $totalDays,
            'present_days' => $presentDays,
            'percentage' => $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 2) : 0
        ];
    }
    
    private function calculatePerformanceTrends($results) {
        if (empty($results)) {
            return [];
        }
        
        // Group by exam type and calculate averages
        $trends = [];
        foreach ($results as $result) {
            $examType = $result['exam_type'];
            if (!isset($trends[$examType])) {
                $trends[$examType] = ['results' => [], 'average' => 0];
            }
            $trends[$examType]['results'][] = $result['percentage'];
        }
        
        foreach ($trends as $type => &$trend) {
            $trend['average'] = array_sum($trend['results']) / count($trend['results']);
        }
        
        return $trends;
    }
    
    private function exportAttendanceReport($classId, $fromDate, $toDate, $type) {
        if (!$classId) {
            $_SESSION['error'] = 'Please select a class';
            $this->redirect('/reports/attendance');
        }
        
        try {
            if ($type === 'detailed') {
                $report = $this->getDetailedAttendanceReport($classId, $fromDate, $toDate);
                $headers = ['Date', 'Total Marked', 'Present', 'Absent', 'Late', 'Daily %'];
                
                $data = [];
                foreach ($report as $record) {
                    $data[] = [
                        Helper::formatDate($record['attendance_date']),
                        $record['total_marked'],
                        $record['present_count'],
                        $record['absent_count'],
                        $record['late_count'],
                        $record['daily_percentage'] . '%'
                    ];
                }
            } else {
                $attendanceModel = new Attendance();
                $report = $attendanceModel->getAttendanceReport($classId, $fromDate, $toDate);
                $headers = ['Roll Number', 'Student Name', 'Total Days', 'Present', 'Absent', 'Late', 'Percentage'];
                
                $data = [];
                foreach ($report as $record) {
                    $data[] = [
                        $record['roll_number'],
                        $record['student_name'],
                        $record['total_days'] ?: 0,
                        $record['present_days'] ?: 0,
                        $record['absent_days'] ?: 0,
                        $record['late_days'] ?: 0,
                        ($record['attendance_percentage'] ?: 0) . '%'
                    ];
                }
            }
            
            CsvExport::download('attendance_report_' . date('Y-m-d') . '.csv', $headers, $data);
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Export failed: ' . $e->getMessage();
            $this->redirect('/reports/attendance');
        }
    }
    
    private function exportResultsReport($classId, $examType) {
        // Implementation for results export
        $_SESSION['info'] = 'Results export feature will be implemented';
        $this->redirect('/reports/results');
    }
    
    private function exportFeesReport($classId, $fromDate, $toDate, $status) {
        // Implementation for fees export  
        $_SESSION['info'] = 'Fee export feature will be implemented';
        $this->redirect('/reports/fees');
    }
}
