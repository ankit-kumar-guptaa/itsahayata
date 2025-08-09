<?php
namespace App\Controllers;

use Core\Controller;
use Core\Helper;
use App\Models\ClassModel;
use App\Models\Subject;
use App\Models\User;

class ClassController extends Controller {
    
    public function index() {
        $classModel = new ClassModel();
        $classes = $classModel->getAllWithTeacher();
        
        $this->view('class/index', [
            'title' => 'Class Management',
            'classes' => $classes
        ]);
    }
    
    public function create() {
        if ($this->isPost()) {
            $classData = [
                'name' => Helper::sanitize($this->input('name')),
                'section' => Helper::sanitize($this->input('section')),
                'class_teacher_id' => $this->input('class_teacher_id'),
                'academic_year' => $this->input('academic_year') ?: Helper::getCurrentAcademicYear(),
                'capacity' => $this->input('capacity', 50),
                'room_number' => Helper::sanitize($this->input('room_number')),
                'description' => Helper::sanitize($this->input('description'))
            ];
            
            // Validation
            $errors = $this->validate($classData, [
                'name' => 'required',
                'academic_year' => 'required'
            ]);
            
            // Check for duplicate class name + section combination
            $classModel = new ClassModel();
            $existing = $classModel->query(
                "SELECT id FROM classes WHERE name = ? AND section = ? AND academic_year = ?",
                [$classData['name'], $classData['section'], $classData['academic_year']]
            );
            
            if (!empty($existing)) {
                $errors['name'] = 'Class with this name and section already exists for the academic year';
            }
            
            if (empty($errors)) {
                try {
                    $classId = $classModel->create($classData);
                    
                    $_SESSION['success'] = 'Class created successfully';
                    Helper::logActivity("New class created: {$classData['name']} {$classData['section']}");
                    
                    $this->redirect('/classes');
                    
                } catch (\Exception $e) {
                    $_SESSION['error'] = 'Failed to create class: ' . $e->getMessage();
                    Helper::logActivity("Failed to create class: " . $e->getMessage(), 'error');
                }
            } else {
                $_SESSION['errors'] = $errors;
                $_SESSION['old_data'] = $classData;
            }
        }
        
        // Get available teachers
        $userModel = new User();
        $availableTeachers = $userModel->getByType('teacher');
        
        $this->view('class/create', [
            'title' => 'Add New Class',
            'available_teachers' => $availableTeachers
        ]);
    }
    
    public function edit($id) {
        $classModel = new ClassModel();
        $class = $classModel->find($id);
        
        if (!$class) {
            $_SESSION['error'] = 'Class not found';
            $this->redirect('/classes');
        }
        
        if ($this->isPost()) {
            $classData = [
                'name' => Helper::sanitize($this->input('name')),
                'section' => Helper::sanitize($this->input('section')),
                'class_teacher_id' => $this->input('class_teacher_id'),
                'capacity' => $this->input('capacity'),
                'room_number' => Helper::sanitize($this->input('room_number')),
                'description' => Helper::sanitize($this->input('description'))
            ];
            
            // Validation
            $errors = $this->validate($classData, [
                'name' => 'required'
            ]);
            
            // Check for duplicate class name (excluding current)
            $existing = $classModel->query(
                "SELECT id FROM classes WHERE name = ? AND section = ? AND academic_year = ? AND id != ?",
                [$classData['name'], $classData['section'], $class['academic_year'], $id]
            );
            
            if (!empty($existing)) {
                $errors['name'] = 'Class with this name and section already exists';
            }
            
            if (empty($errors)) {
                try {
                    $classModel->update($id, $classData);
                    
                    $_SESSION['success'] = 'Class updated successfully';
                    Helper::logActivity("Class updated: {$classData['name']} {$classData['section']} (ID: $id)");
                    
                    $this->redirect('/classes');
                    
                } catch (\Exception $e) {
                    $_SESSION['error'] = 'Failed to update class: ' . $e->getMessage();
                    Helper::logActivity("Failed to update class ID $id: " . $e->getMessage(), 'error');
                }
            } else {
                $_SESSION['errors'] = $errors;
            }
        }
        
        // Get available teachers
        $userModel = new User();
        $availableTeachers = $userModel->getByType('teacher');
        
        $this->view('class/edit', [
            'title' => 'Edit Class - ' . $class['name'],
            'class' => $class,
            'available_teachers' => $availableTeachers
        ]);
    }
    
    public function delete($id) {
        $classModel = new ClassModel();
        $class = $classModel->find($id);
        
        if (!$class) {
            $_SESSION['error'] = 'Class not found';
            $this->redirect('/classes');
        }
        
        try {
            // Check if class has students
            $studentCount = $classModel->getStudentCount($id);
            
            if ($studentCount > 0) {
                $_SESSION['warning'] = "Cannot delete class. It has $studentCount students enrolled. Please move students first.";
                $this->redirect('/classes');
            }
            
            // Mark class as inactive instead of deleting
            $result = $classModel->update($id, ['status' => 'inactive']);
            
            if ($result) {
                $_SESSION['success'] = 'Class deactivated successfully';
                Helper::logActivity("Class deactivated: {$class['name']} {$class['section']} (ID: $id)");
            } else {
                $_SESSION['error'] = 'Failed to deactivate class';
            }
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Failed to delete class: ' . $e->getMessage();
            Helper::logActivity("Failed to delete class ID $id: " . $e->getMessage(), 'error');
        }
        
        $this->redirect('/classes');
    }
    
    public function subjects($id) {
        $classModel = new ClassModel();
        $class = $classModel->find($id);
        
        if (!$class) {
            $_SESSION['error'] = 'Class not found';
            $this->redirect('/classes');
        }
        
        $subjects = $classModel->getSubjects($id);
        
        if ($this->isPost()) {
            $subjectData = [
                'name' => Helper::sanitize($this->input('name')),
                'code' => Helper::sanitize($this->input('code')),
                'class_id' => $id,
                'teacher_id' => $this->input('teacher_id'),
                'credits' => $this->input('credits', 1),
                'description' => Helper::sanitize($this->input('description'))
            ];
            
            $errors = $this->validate($subjectData, [
                'name' => 'required',
                'code' => 'required'
            ]);
            
            // Check for duplicate subject code in class
            $subjectModel = new Subject();
            $existing = $subjectModel->query(
                "SELECT id FROM subjects WHERE code = ? AND class_id = ?",
                [$subjectData['code'], $id]
            );
            
            if (!empty($existing)) {
                $errors['code'] = 'Subject code already exists in this class';
            }
            
            if (empty($errors)) {
                try {
                    $subjectModel->create($subjectData);
                    
                    $_SESSION['success'] = 'Subject added successfully';
                    Helper::logActivity("Subject added to class: {$subjectData['name']} in {$class['name']}");
                    
                } catch (\Exception $e) {
                    $_SESSION['error'] = 'Failed to add subject: ' . $e->getMessage();
                }
            } else {
                $_SESSION['errors'] = $errors;
            }
            
            $this->redirect('/classes/subjects/' . $id);
        }
        
        // Get available teachers
        $userModel = new User();
        $availableTeachers = $userModel->getByType('teacher');
        
        $this->view('class/subjects', [
            'title' => 'Subjects - ' . $class['name'] . ' ' . $class['section'],
            'class' => $class,
            'subjects' => $subjects,
            'available_teachers' => $availableTeachers
        ]);
    }
    
    public function students($id) {
        $classModel = new ClassModel();
        $class = $classModel->find($id);
        
        if (!$class) {
            $_SESSION['error'] = 'Class not found';
            $this->redirect('/classes');
        }
        
        $students = $classModel->getStudents($id);
        
        $this->view('class/students', [
            'title' => 'Students - ' . $class['name'] . ' ' . $class['section'],
            'class' => $class,
            'students' => $students
        ]);
    }
    
    public function timetable($id) {
        $classModel = new ClassModel();
        $class = $classModel->find($id);
        
        if (!$class) {
            $_SESSION['error'] = 'Class not found';
            $this->redirect('/classes');
        }
        
        $timetable = $classModel->getTimetable($id);
        
        $this->view('class/timetable', [
            'title' => 'Timetable - ' . $class['name'] . ' ' . $class['section'],
            'class' => $class,
            'timetable' => $timetable
        ]);
    }
}
