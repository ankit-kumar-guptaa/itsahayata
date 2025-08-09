<?php
namespace App\Controllers;

use Core\Controller;
use Core\Helper;
use Core\CsvExport;
use App\Models\Teacher;
use App\Models\User;
use App\Models\Subject;

class TeacherController extends Controller {
    
    public function index() {
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->export();
            return;
        }
        
        $search = $this->input('search');
        $department = $this->input('department');
        
        $teacherModel = new Teacher();
        
        if ($search) {
            $teachers = $teacherModel->query(
                "SELECT t.*, u.name, u.email, u.phone, u.status FROM teachers t 
                 JOIN users u ON t.user_id = u.id 
                 WHERE (u.name LIKE ? OR t.employee_id LIKE ? OR u.email LIKE ?) 
                 AND u.status = 'active' ORDER BY u.name",
                ["%$search%", "%$search%", "%$search%"]
            );
        } elseif ($department) {
            $teachers = $teacherModel->query(
                "SELECT t.*, u.name, u.email, u.phone, u.status FROM teachers t 
                 JOIN users u ON t.user_id = u.id 
                 WHERE t.department = ? AND u.status = 'active' ORDER BY u.name",
                [$department]
            );
        } else {
            $teachers = $teacherModel->getAllWithDetails();
        }
        
        // Get unique departments
        $departments = $teacherModel->query("SELECT DISTINCT department FROM teachers WHERE department IS NOT NULL ORDER BY department");
        
        $this->view('teacher/index', [
            'title' => 'Teacher Management',
            'teachers' => $teachers,
            'departments' => $departments,
            'search' => $search,
            'selected_department' => $department
        ]);
    }
    
    public function create() {
        if ($this->isPost()) {
            $userData = [
                'name' => Helper::sanitize($this->input('name')),
                'email' => Helper::sanitize($this->input('email')),
                'phone' => Helper::sanitize($this->input('phone')),
                'password' => $this->input('password') ?: 'teacher123'
            ];
            
            $teacherData = [
                'employee_id' => Helper::sanitize($this->input('employee_id')),
                'qualification' => Helper::sanitize($this->input('qualification')),
                'experience_years' => $this->input('experience_years', 0),
                'date_of_joining' => $this->input('date_of_joining'),
                'salary' => $this->input('salary'),
                'department' => Helper::sanitize($this->input('department')),
                'specialization' => Helper::sanitize($this->input('specialization')),
                'address' => Helper::sanitize($this->input('address')),
                'emergency_contact' => Helper::sanitize($this->input('emergency_contact')),
                'blood_group' => $this->input('blood_group'),
                'date_of_birth' => $this->input('date_of_birth')
            ];
            
            // Validation
            $errors = $this->validate($userData, [
                'name' => 'required',
                'email' => 'required|email'
            ]);
            
            $errors = array_merge($errors, $this->validate($teacherData, [
                'employee_id' => 'required',
                'qualification' => 'required',
                'department' => 'required'
            ]));
            
            // Check for duplicate employee ID
            $teacherModel = new Teacher();
            $existingTeacher = $teacherModel->first('employee_id', '=', $teacherData['employee_id']);
            if ($existingTeacher) {
                $errors['employee_id'] = 'Employee ID already exists';
            }
            
            // Check for duplicate email
            $userModel = new User();
            $existingUser = $userModel->findByEmail($userData['email']);
            if ($existingUser) {
                $errors['email'] = 'Email already exists';
            }
            
            // Handle photo upload
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $photoName = Helper::uploadFile($_FILES['photo'], 'public/uploads/teachers', ['jpg', 'jpeg', 'png']);
                if ($photoName) {
                    $teacherData['photo'] = $photoName;
                } else {
                    $errors['photo'] = 'Failed to upload photo';
                }
            }
            
            if (empty($errors)) {
                try {
                    $teacherId = $teacherModel->createWithUser($userData, $teacherData);
                    
                    // Send welcome email
                    $subject = "Welcome to " . ($_SESSION['CLIENT_NAME'] ?? 'Our Institute');
                    $body = "
                        <h3>Welcome to our Teaching Team!</h3>
                        <p>Dear {$userData['name']},</p>
                        <p>Welcome to " . ($_SESSION['CLIENT_NAME'] ?? 'our institute') . "! We are excited to have you join our team.</p>
                        <p><strong>Your Details:</strong></p>
                        <ul>
                            <li>Employee ID: {$teacherData['employee_id']}</li>
                            <li>Department: {$teacherData['department']}</li>
                            <li>Joining Date: " . Helper::formatDate($teacherData['date_of_joining']) . "</li>
                        </ul>
                        <p><strong>Login Credentials:</strong></p>
                        <ul>
                            <li>Email: {$userData['email']}</li>
                            <li>Password: " . ($this->input('password') ?: 'teacher123') . "</li>
                        </ul>
                        <p>Please change your password after first login.</p>
                        <p>For any queries, contact the administration.</p>
                        <br>
                        <p>Best regards,<br>
                        " . ($_SESSION['CLIENT_NAME'] ?? 'Institute Management') . "</p>
                    ";
                    
                    Helper::sendMail($userData['email'], $subject, $body);
                    
                    $_SESSION['success'] = 'Teacher created successfully';
                    Helper::logActivity("New teacher created: {$userData['name']} (ID: {$teacherData['employee_id']})");
                    
                    $this->redirect('/teachers');
                    
                } catch (\Exception $e) {
                    $_SESSION['error'] = 'Failed to create teacher: ' . $e->getMessage();
                    Helper::logActivity("Failed to create teacher: " . $e->getMessage(), 'error');
                }
            } else {
                $_SESSION['errors'] = $errors;
                $_SESSION['old_data'] = array_merge($userData, $teacherData);
            }
        }
        
        $this->view('teacher/create', [
            'title' => 'Add New Teacher'
        ]);
    }
    
    public function show($id) {
        $teacherModel = new Teacher();
        $teacher = $teacherModel->findWithDetails($id);
        
        if (!$teacher) {
            $_SESSION['error'] = 'Teacher not found';
            $this->redirect('/teachers');
        }
        
        // Get teacher's subjects
        $subjects = $teacherModel->getSubjects($id);
        
        // Get teacher's classes
        $classes = $teacherModel->getClasses($id);
        
        $this->view('teacher/view', [
            'title' => 'Teacher Details - ' . $teacher['name'],
            'teacher' => $teacher,
            'subjects' => $subjects,
            'classes' => $classes
        ]);
    }
    
    public function edit($id) {
        $teacherModel = new Teacher();
        $teacher = $teacherModel->findWithDetails($id);
        
        if (!$teacher) {
            $_SESSION['error'] = 'Teacher not found';
            $this->redirect('/teachers');
        }
        
        if ($this->isPost()) {
            $userData = [
                'name' => Helper::sanitize($this->input('name')),
                'email' => Helper::sanitize($this->input('email')),
                'phone' => Helper::sanitize($this->input('phone'))
            ];
            
            $teacherData = [
                'qualification' => Helper::sanitize($this->input('qualification')),
                'experience_years' => $this->input('experience_years'),
                'salary' => $this->input('salary'),
                'department' => Helper::sanitize($this->input('department')),
                'specialization' => Helper::sanitize($this->input('specialization')),
                'address' => Helper::sanitize($this->input('address')),
                'emergency_contact' => Helper::sanitize($this->input('emergency_contact')),
                'blood_group' => $this->input('blood_group'),
                'date_of_birth' => $this->input('date_of_birth')
            ];
            
            // Validation
            $errors = $this->validate($userData, [
                'name' => 'required',
                'email' => 'required|email'
            ]);
            
            $errors = array_merge($errors, $this->validate($teacherData, [
                'qualification' => 'required',
                'department' => 'required'
            ]));
            
            // Check for duplicate email (excluding current user)
            $userModel = new User();
            $existingUser = $userModel->query(
                "SELECT id FROM users WHERE email = ? AND id != ?",
                [$userData['email'], $teacher['user_id']]
            );
            if (!empty($existingUser)) {
                $errors['email'] = 'Email already exists';
            }
            
            // Handle photo upload
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $photoName = Helper::uploadFile($_FILES['photo'], 'public/uploads/teachers', ['jpg', 'jpeg', 'png']);
                if ($photoName) {
                    // Delete old photo if exists
                    if ($teacher['photo'] && file_exists('public/uploads/teachers/' . $teacher['photo'])) {
                        unlink('public/uploads/teachers/' . $teacher['photo']);
                    }
                    $teacherData['photo'] = $photoName;
                } else {
                    $errors['photo'] = 'Failed to upload photo';
                }
            }
            
            if (empty($errors)) {
                try {
                    $teacherModel->updateWithUser($id, $userData, $teacherData);
                    
                    $_SESSION['success'] = 'Teacher updated successfully';
                    Helper::logActivity("Teacher updated: {$userData['name']} (ID: $id)");
                    
                    $this->redirect('/teachers/show/' . $id);
                    
                } catch (\Exception $e) {
                    $_SESSION['error'] = 'Failed to update teacher: ' . $e->getMessage();
                    Helper::logActivity("Failed to update teacher ID $id: " . $e->getMessage(), 'error');
                }
            } else {
                $_SESSION['errors'] = $errors;
            }
        }
        
        $this->view('teacher/edit', [
            'title' => 'Edit Teacher - ' . $teacher['name'],
            'teacher' => $teacher
        ]);
    }
    
    public function delete($id) {
        $teacherModel = new Teacher();
        $teacher = $teacherModel->findWithDetails($id);
        
        if (!$teacher) {
            $_SESSION['error'] = 'Teacher not found';
            $this->redirect('/teachers');
        }
        
        try {
            // Check if teacher is assigned to any subjects
            $subjectModel = new Subject();
            $assignedSubjects = $subjectModel->getByTeacher($teacher['user_id']);
            
            if (!empty($assignedSubjects)) {
                $_SESSION['warning'] = 'Cannot delete teacher. Please reassign their subjects first.';
                $this->redirect('/teachers');
            }
            
            // Soft delete - deactivate user
            $userModel = new User();
            $result = $userModel->update($teacher['user_id'], ['status' => 'inactive']);
            
            if ($result) {
                $_SESSION['success'] = 'Teacher deactivated successfully';
                Helper::logActivity("Teacher deactivated: {$teacher['name']} (ID: $id)");
            } else {
                $_SESSION['error'] = 'Failed to deactivate teacher';
            }
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Failed to delete teacher: ' . $e->getMessage();
            Helper::logActivity("Failed to delete teacher ID $id: " . $e->getMessage(), 'error');
        }
        
        $this->redirect('/teachers');
    }
    
    public function subjects($id) {
        $teacherModel = new Teacher();
        $teacher = $teacherModel->findWithDetails($id);
        
        if (!$teacher) {
            $_SESSION['error'] = 'Teacher not found';
            $this->redirect('/teachers');
        }
        
        $subjects = $teacherModel->getSubjects($id);
        
        $this->view('teacher/subjects', [
            'title' => 'Subjects - ' . $teacher['name'],
            'teacher' => $teacher,
            'subjects' => $subjects
        ]);
    }
    
    public function assignSubjects($id) {
        $teacherModel = new Teacher();
        $teacher = $teacherModel->findWithDetails($id);
        
        if (!$teacher) {
            $_SESSION['error'] = 'Teacher not found';
            $this->redirect('/teachers');
        }
        
        if ($this->isPost()) {
            $subjectIds = $this->input('subject_ids', []);
            
            try {
                $subjectModel = new Subject();
                
                // First, remove teacher from all current subjects
                $this->db->execute("UPDATE subjects SET teacher_id = NULL WHERE teacher_id = ?", [$teacher['user_id']]);
                
                // Then assign to selected subjects
                $assignedCount = 0;
                foreach ($subjectIds as $subjectId) {
                    if ($subjectModel->assignTeacher($subjectId, $teacher['user_id'])) {
                        $assignedCount++;
                    }
                }
                
                $_SESSION['success'] = "$assignedCount subjects assigned successfully";
                Helper::logActivity("Subjects assigned to teacher: {$teacher['name']} ($assignedCount subjects)");
                
                $this->redirect('/teachers/subjects/' . $id);
                
            } catch (\Exception $e) {
                $_SESSION['error'] = 'Failed to assign subjects: ' . $e->getMessage();
                Helper::logActivity("Failed to assign subjects to teacher ID $id: " . $e->getMessage(), 'error');
            }
        }
        
        // Get all unassigned subjects and current teacher subjects
        $subjectModel = new Subject();
        $allSubjects = $subjectModel->getAllWithDetails();
        $currentSubjects = $teacherModel->getSubjects($id);
        $currentSubjectIds = array_column($currentSubjects, 'id');
        
        $this->view('teacher/assign-subjects', [
            'title' => 'Assign Subjects - ' . $teacher['name'],
            'teacher' => $teacher,
            'all_subjects' => $allSubjects,
            'current_subject_ids' => $currentSubjectIds
        ]);
    }
    
    public function export() {
        try {
            $teacherModel = new Teacher();
            $teachers = $teacherModel->getForExport();
            
            $headers = [
                'Employee ID', 'Name', 'Email', 'Phone', 'Department',
                'Qualification', 'Experience (Years)', 'Salary', 'Joining Date', 
                'Specialization', 'Status'
            ];
            
            $data = [];
            foreach ($teachers as $teacher) {
                $data[] = [
                    $teacher['employee_id'],
                    $teacher['name'],
                    $teacher['email'],
                    $teacher['phone'] ?: '',
                    $teacher['department'],
                    $teacher['qualification'],
                    $teacher['experience_years'],
                    $teacher['salary'] ? Helper::formatCurrency($teacher['salary']) : '',
                    Helper::formatDate($teacher['date_of_joining']),
                    $teacher['specialization'] ?: '',
                    ucfirst($teacher['status'])
                ];
            }
            
            Helper::logActivity("Teacher data exported (" . count($teachers) . " records)");
            CsvExport::download('teachers_' . date('Y-m-d') . '.csv', $headers, $data);
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Export failed: ' . $e->getMessage();
            Helper::logActivity("Teacher export failed: " . $e->getMessage(), 'error');
            $this->redirect('/teachers');
        }
    }
}
