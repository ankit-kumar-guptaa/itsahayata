<?php
namespace App\Controllers;

use Core\Controller;
use Core\Auth;
use Core\Helper;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\ClassModel;
use App\Models\Exam;
use App\Models\Attendance;
use App\Models\Fee;
use App\Models\User;


class DashboardController extends Controller {
    
    public function index() {
        if (!Auth::check()) {
            $this->redirect('/login');
        }
        
        $userType = $_SESSION['user_type'];
        $data = ['title' => 'Dashboard'];
        
        switch ($userType) {
            case 'admin':
                $data = array_merge($data, $this->getAdminDashboardData());
                break;
            case 'teacher':
                $data = array_merge($data, $this->getTeacherDashboardData());
                break;
            case 'student':
                $data = array_merge($data, $this->getStudentDashboardData());
                break;
        }
        
        $this->view('dashboard/index', $data);
    }
    
    private function getAdminDashboardData() {
        $studentModel = new Student();
        $teacherModel = new Teacher();
        $classModel = new ClassModel();
        $examModel = new Exam();
        $attendanceModel = new Attendance();
        $feeModel = new Fee();
        
        $data = [
            'total_students' => $studentModel->count(),
            'total_teachers' => $teacherModel->count(),
            'total_classes' => $classModel->count("status = 'active'"),
            'total_exams' => $examModel->count(),
        ];
        
        // Recent activities
        $data['recent_students'] = array_slice($studentModel->getAllWithDetails(), 0, 5);
        $data['recent_exams'] = array_slice($examModel->getAllWithDetails(), 0, 5);
        
        // Pending fees
        $data['pending_fees_count'] = count($feeModel->getPendingFees(null, 10));
        
        // Today's attendance summary
        $today = date('Y-m-d');
        $classes = $classModel->getAllWithTeacher();
        $attendanceSummary = [];
        
        foreach (array_slice($classes, 0, 5) as $class) {
            $summary = $attendanceModel->getClassAttendanceSummary($class['id'], $today);
            if ($summary) {
                $attendanceSummary[] = array_merge($class, $summary);
            }
        }
        
        $data['attendance_summary'] = $attendanceSummary;
        
        return $data;
    }
    
    private function getTeacherDashboardData() {
        $teacherModel = new Teacher();
        $classModel = new ClassModel();
        $examModel = new Exam();
        
        // Get teacher's details
        $teacher = $teacherModel->findWithDetails($_SESSION['user_id']);
        
        $data = [
            'teacher' => $teacher,
            'my_subjects' => $teacherModel->getSubjects($teacher['id'] ?? 0),
            'my_classes' => $teacherModel->getClasses($teacher['id'] ?? 0),
        ];
        
        // Upcoming exams for teacher's subjects
        $data['upcoming_exams'] = [];
        
        return $data;
    }
    
    private function getStudentDashboardData() {
        $studentModel = new Student();
        $examModel = new Exam();
        $attendanceModel = new Attendance();
        $feeModel = new Fee();
        
        // Get student details
        $student = $studentModel->findWithDetails($_SESSION['user_id']);
        
        $data = [
            'student' => $student,
        ];
        
        if ($student) {
            // Upcoming exams
            $data['upcoming_exams'] = $examModel->getUpcomingExams($student['class_id']);
            
            // Recent attendance
            $data['recent_attendance'] = array_slice(
                $attendanceModel->getByStudent($student['id'], date('Y-m-01'), date('Y-m-t')), 
                0, 10
            );
            
            // Pending fees
            $data['pending_fees'] = $feeModel->getByStudent($student['id']);
        }
        
        return $data;
    }
    
    public function profile() {
        if (!Auth::check()) {
            $this->redirect('/login');
        }
        
        $userModel = new User();
        $user = $userModel->find($_SESSION['user_id']);
        
        if ($this->isPost()) {
            $userData = [
                'name' => Helper::sanitize($this->input('name')),
                'email' => Helper::sanitize($this->input('email')),
                'phone' => Helper::sanitize($this->input('phone'))
            ];
            
            $errors = $this->validate($userData, [
                'name' => 'required',
                'email' => 'required|email'
            ]);
            
            if (empty($errors)) {
                if ($userModel->update($_SESSION['user_id'], $userData)) {
                    $_SESSION['user_name'] = $userData['name'];
                    $_SESSION['user_email'] = $userData['email'];
                    $_SESSION['success'] = 'Profile updated successfully';
                } else {
                    $_SESSION['error'] = 'Failed to update profile';
                }
            } else {
                $_SESSION['errors'] = $errors;
            }
            
            $this->redirect('/profile');
        }
        
        $this->view('dashboard/profile', [
            'title' => 'My Profile',
            'user' => $user
        ]);
    }
    
    public function settings() {
        if (!Auth::check() || $_SESSION['user_type'] !== 'admin') {
            $this->redirect('/dashboard');
        }
        
        $this->view('dashboard/settings', ['title' => 'Settings']);
    }
}
