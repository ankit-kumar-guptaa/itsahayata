<?php
namespace App\Controllers;

use Core\Controller;
use Core\Helper;
use Core\CsvExport;
use App\Models\Attendance;
use App\Models\ClassModel;
use App\Models\Student;

class AttendanceController extends Controller {
    
    public function index() {
        $classModel = new ClassModel();
        $classes = $classModel->getAllWithTeacher();
        
        $classId = $this->input('class_id');
        $date = $this->input('date', date('Y-m-d'));
        
        $data = [
            'title' => 'Attendance Management',
            'classes' => $classes,
            'selected_class' => $classId,
            'selected_date' => $date
        ];
        
        if ($classId) {
            $attendanceModel = new Attendance();
            $data['attendance_records'] = $attendanceModel->getByClass($classId, $date);
            $data['attendance_summary'] = $attendanceModel->getClassAttendanceSummary($classId, $date);
        }
        
        $this->view('attendance/index', $data);
    }
    
    public function mark() {
        $classModel = new ClassModel();
        $classes = $classModel->getAllWithTeacher();
        
        $classId = $this->input('class_id');
        $date = $this->input('date', date('Y-m-d'));
        
        if ($this->isPost() && isset($_POST['attendance'])) {
            $attendanceData = $_POST['attendance'];
            $attendanceModel = new Attendance();
            
            try {
                $markedCount = 0;
                $errors = [];
                
                foreach ($attendanceData as $studentId => $attendanceInfo) {
                    $status = $attendanceInfo['status'] ?? 'absent';
                    $remarks = Helper::sanitize($attendanceInfo['remarks'] ?? '');
                    
                    if ($attendanceModel->markAttendance($studentId, $classId, $date, $status, $_SESSION['user_id'], null, $remarks)) {
                        $markedCount++;
                    } else {
                        $errors[] = "Failed to mark attendance for student ID: $studentId";
                    }
                }
                
                if ($markedCount > 0) {
                    $_SESSION['success'] = "Attendance marked for $markedCount students";
                    Helper::logActivity("Attendance marked for class ID $classId on $date ($markedCount students)");
                }
                
                if (!empty($errors)) {
                    $_SESSION['warning'] = implode(', ', array_slice($errors, 0, 3));
                }
                
            } catch (\Exception $e) {
                $_SESSION['error'] = 'Failed to mark attendance: ' . $e->getMessage();
                Helper::logActivity("Failed to mark attendance: " . $e->getMessage(), 'error');
            }
            
            $this->redirect('/attendance/mark?class_id=' . $classId . '&date=' . $date);
        }
        
        $data = [
            'title' => 'Mark Attendance',
            'classes' => $classes,
            'selected_class' => $classId,
            'selected_date' => $date
        ];
        
        if ($classId) {
            $attendanceModel = new Attendance();
            $data['students'] = $attendanceModel->getStudentsForAttendance($classId, $date);
        }
        
        $this->view('attendance/mark', $data);
    }
    
    public function report() {
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $classId = $this->input('class_id');
            $fromDate = $this->input('from_date', date('Y-m-01')); 
            $toDate = $this->input('to_date', date('Y-m-t'));
            $reportType = $this->input('report_type', 'summary');
            
            if ($reportType === 'detailed') {
                $this->exportDetailedReport($classId, $fromDate, $toDate);
            } else {
                $this->exportSummaryReport($classId, $fromDate, $toDate);
            }
            return;
        }
        
        $classModel = new ClassModel();
        $classes = $classModel->getAllWithTeacher();
        
        $classId = $this->input('class_id');
        $fromDate = $this->input('from_date', date('Y-m-01'));
        $toDate = $this->input('to_date', date('Y-m-t'));
        $reportType = $this->input('report_type', 'summary');
        
        $data = [
            'title' => 'Attendance Report',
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
        }
        
        $this->view('attendance/report', $data);
    }
    
    public function studentReport($id) {
        $studentModel = new Student();
        $student = $studentModel->findWithDetails($id);
        
        if (!$student) {
            $_SESSION['error'] = 'Student not found';
            $this->redirect('/students');
        }
        
        $fromDate = $this->input('from_date', date('Y-m-01'));
        $toDate = $this->input('to_date', date('Y-m-t'));
        
        $attendanceModel = new Attendance();
        $attendance = $attendanceModel->getByStudent($id, $fromDate, $toDate);
        
        // Calculate statistics
        $totalDays = count($attendance);
        $presentDays = count(array_filter($attendance, function($a) { return $a['status'] === 'present'; }));
        $absentDays = count(array_filter($attendance, function($a) { return $a['status'] === 'absent'; }));
        $lateDays = count(array_filter($attendance, function($a) { return $a['status'] === 'late'; }));
        $attendancePercentage = $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 2) : 0;
        
        $this->view('attendance/student', [
            'title' => 'Attendance Report - ' . $student['name'],
            'student' => $student,
            'attendance' => $attendance,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'statistics' => [
                'total_days' => $totalDays,
                'present_days' => $presentDays,
                'absent_days' => $absentDays,
                'late_days' => $lateDays,
                'attendance_percentage' => $attendancePercentage
            ]
        ]);
    }
    
    public function classReport($id) {
        $classModel = new ClassModel();
        $class = $classModel->find($id);
        
        if (!$class) {
            $_SESSION['error'] = 'Class not found';
            $this->redirect('/classes');
        }
        
        $fromDate = $this->input('from_date', date('Y-m-01'));
        $toDate = $this->input('to_date', date('Y-m-t'));
        
        $attendanceModel = new Attendance();
        $report = $attendanceModel->getAttendanceReport($id, $fromDate, $toDate);
        
        $this->view('attendance/class-report', [
            'title' => 'Class Attendance Report - ' . $class['name'],
            'class' => $class,
            'report' => $report,
            'from_date' => $fromDate,
            'to_date' => $toDate
        ]);
    }
    
    public function summary() {
        $today = date('Y-m-d');
        $classModel = new ClassModel();
        $classes = $classModel->getAllWithTeacher();
        
        $attendanceModel = new Attendance();
        $summaryData = [];
        
        foreach ($classes as $class) {
            $summary = $attendanceModel->getClassAttendanceSummary($class['id'], $today);
            if ($summary && $summary['total_students'] > 0) {
                $summaryData[] = array_merge($class, $summary);
            }
        }
        
        $this->view('attendance/summary', [
            'title' => 'Today\'s Attendance Summary',
            'summary_data' => $summaryData,
            'date' => $today
        ]);
    }
    
    public function export() {
        $classId = $this->input('class_id');
        $fromDate = $this->input('from_date', date('Y-m-01'));
        $toDate = $this->input('to_date', date('Y-m-t'));
        $reportType = $this->input('report_type', 'summary');
        
        if (!$classId) {
            $_SESSION['error'] = 'Please select a class';
            $this->redirect('/attendance/report');
        }
        
        try {
            $attendanceModel = new Attendance();
            
            if ($reportType === 'detailed') {
                $this->exportDetailedReport($classId, $fromDate, $toDate);
            } else {
                $this->exportSummaryReport($classId, $fromDate, $toDate);
            }
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Export failed: ' . $e->getMessage();
            Helper::logActivity("Attendance export failed: " . $e->getMessage(), 'error');
            $this->redirect('/attendance/report');
        }
    }
    
    private function getDetailedAttendanceReport($classId, $fromDate, $toDate) {
        $sql = "SELECT 
                    DATE(a.date) as attendance_date,
                    COUNT(a.id) as total_marked,
                    SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
                    SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                    SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count,
                    ROUND((SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) / COUNT(a.id)) * 100, 2) as daily_percentage
                FROM attendance a
                WHERE a.class_id = ? AND a.date BETWEEN ? AND ?
                GROUP BY DATE(a.date)
                ORDER BY a.date DESC";
        
        return $this->db->query($sql, [$classId, $fromDate, $toDate]);
    }
    
    private function exportSummaryReport($classId, $fromDate, $toDate) {
        $attendanceModel = new Attendance();
        $report = $attendanceModel->getAttendanceReport($classId, $fromDate, $toDate);
        
        $headers = [
            'Roll Number', 'Student Name', 'Total Days', 'Present Days',
            'Absent Days', 'Late Days', 'Attendance %'
        ];
        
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
        
        Helper::logActivity("Attendance summary exported for class ID $classId");
        CsvExport::download('attendance_summary_' . date('Y-m-d') . '.csv', $headers, $data);
    }
    
    private function exportDetailedReport($classId, $fromDate, $toDate) {
        $report = $this->getDetailedAttendanceReport($classId, $fromDate, $toDate);
        
        $headers = [
            'Date', 'Total Marked', 'Present', 'Absent', 'Late', 'Daily %'
        ];
        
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
        
        Helper::logActivity("Detailed attendance exported for class ID $classId");
        CsvExport::download('attendance_detailed_' . date('Y-m-d') . '.csv', $headers, $data);
    }
}
