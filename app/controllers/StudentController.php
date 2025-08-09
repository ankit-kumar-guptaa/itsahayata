<?php
namespace App\Controllers;

use Core\Controller;
use Core\Helper;
use Core\CsvExport;
use App\Models\Student;
use App\Models\ClassModel;
use App\Models\User;

class StudentController extends Controller {
    
    public function index() {
        // Check for CSV export
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->export();
            return;
        }
        
        $search = $this->input('search');
        $classId = $this->input('class_id');
        
        $studentModel = new Student();
        
        if ($search) {
            $students = $studentModel->search($search);
        } elseif ($classId) {
            $students = $studentModel->getByClass($classId);
        } else {
            $students = $studentModel->getAllWithDetails();
        }
        
        $classModel = new ClassModel();
        $classes = $classModel->getAllWithTeacher();
        
        $this->view('student/index', [
            'title' => 'Student Management',
            'students' => $students,
            'classes' => $classes,
            'search' => $search,
            'selected_class' => $classId
        ]);
    }
    
    public function create() {
        $classModel = new ClassModel();
        $classes = $classModel->getAllWithTeacher();
        
        if ($this->isPost()) {
            // Collect user data
            $userData = [
                'name' => Helper::sanitize($this->input('name')),
                'email' => Helper::sanitize($this->input('email')),
                'phone' => Helper::sanitize($this->input('phone')),
                'password' => $this->input('password') ?: 'student123'
            ];
            
            // Collect student data
            $studentData = [
                'roll_number' => Helper::sanitize($this->input('roll_number')),
                'admission_number' => Helper::sanitize($this->input('admission_number')),
                'class_id' => $this->input('class_id'),
                'admission_date' => $this->input('admission_date'),
                'date_of_birth' => $this->input('date_of_birth'),
                'gender' => $this->input('gender'),
                'blood_group' => $this->input('blood_group'),
                'address' => Helper::sanitize($this->input('address')),
                'parent_name' => Helper::sanitize($this->input('parent_name')),
                'parent_phone' => Helper::sanitize($this->input('parent_phone')),
                'parent_email' => Helper::sanitize($this->input('parent_email')),
                'emergency_contact' => Helper::sanitize($this->input('emergency_contact')),
                'medical_info' => Helper::sanitize($this->input('medical_info')),
                'transport_required' => $this->input('transport_required') ? 1 : 0,
                'hostel_required' => $this->input('hostel_required') ? 1 : 0
            ];
            
            // Validation
            $errors = $this->validate($userData, [
                'name' => 'required',
                'email' => 'email'
            ]);
            
            $errors = array_merge($errors, $this->validate($studentData, [
                'roll_number' => 'required',
                'class_id' => 'required',
                'parent_name' => 'required',
                'parent_phone' => 'required'
            ]));
            
            // Check for duplicate roll number
            $studentModel = new Student();
            $existingStudent = $studentModel->query(
                "SELECT s.id FROM students s JOIN classes c ON s.class_id = c.id WHERE s.roll_number = ? AND c.academic_year = ?",
                [$studentData['roll_number'], Helper::getCurrentAcademicYear()]
            );
            
            if (!empty($existingStudent)) {
                $errors['roll_number'] = 'Roll number already exists for current academic year';
            }
            
            // Check for duplicate email
            if (!empty($userData['email'])) {
                $userModel = new User();
                $existingUser = $userModel->findByEmail($userData['email']);
                if ($existingUser) {
                    $errors['email'] = 'Email already exists';
                }
            }
            
            // Handle photo upload
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $photoName = Helper::uploadFile($_FILES['photo'], 'public/uploads/students', ['jpg', 'jpeg', 'png']);
                if ($photoName) {
                    $studentData['photo'] = $photoName;
                } else {
                    $errors['photo'] = 'Failed to upload photo';
                }
            }
            
            if (empty($errors)) {
                try {
                    $studentId = $studentModel->createWithUser($userData, $studentData);
                    
                    // Send welcome email to parents if email provided
                    if ($studentData['parent_email'] && Helper::isValidEmail($studentData['parent_email'])) {
                        $subject = "Student Admission Confirmation - " . ($_SESSION['CLIENT_NAME'] ?? 'Institute');
                        $body = "
                            <h3>Welcome to " . ($_SESSION['CLIENT_NAME'] ?? 'Our Institute') . "</h3>
                            <p>Dear {$studentData['parent_name']},</p>
                            <p>Your child <strong>{$userData['name']}</strong> has been successfully enrolled in our institute.</p>
                            <p><strong>Student Details:</strong></p>
                            <ul>
                                <li>Roll Number: {$studentData['roll_number']}</li>
                                <li>Admission Number: " . ($studentData['admission_number'] ?: 'Will be assigned') . "</li>
                                <li>Admission Date: " . Helper::formatDate($studentData['admission_date']) . "</li>
                                <li>Class: Selected Class</li>
                            </ul>
                            <p><strong>Important Notes:</strong></p>
                            <ul>
                                <li>Student portal login credentials will be shared separately</li>
                                <li>Please keep the roll number for future reference</li>
                                <li>Contact us for any queries</li>
                            </ul>
                            <p>Thank you for choosing our institute.</p>
                            <br>
                            <p>Best regards,<br>
                            " . ($_SESSION['CLIENT_NAME'] ?? 'Institute Management') . "</p>
                        ";
                        
                        Helper::sendMail($studentData['parent_email'], $subject, $body);
                    }
                    
                    $_SESSION['success'] = 'Student created successfully';
                    Helper::logActivity("New student created: {$userData['name']} (Roll: {$studentData['roll_number']})");
                    
                    $this->redirect('/students');
                    
                } catch (\Exception $e) {
                    $_SESSION['error'] = 'Failed to create student: ' . $e->getMessage();
                    Helper::logActivity("Failed to create student: " . $e->getMessage(), 'error');
                }
            } else {
                $_SESSION['errors'] = $errors;
                $_SESSION['old_data'] = array_merge($userData, $studentData);
            }
        }
        
        $this->view('student/create', [
            'title' => 'Add New Student',
            'classes' => $classes
        ]);
    }
    
    // 🚩 CHANGED: view() method renamed to show() to avoid parent method conflict
    public function show($id) {
        $studentModel = new Student();
        $student = $studentModel->findWithDetails($id);
        
        if (!$student) {
            $_SESSION['error'] = 'Student not found';
            $this->redirect('/students');
        }
        
        // Get additional information
        $attendanceModel = new \App\Models\Attendance();
        $recentAttendance = $attendanceModel->getByStudent($id, date('Y-m-01'), date('Y-m-t'));
        
        $feeModel = new \App\Models\Fee();
        $pendingFees = $feeModel->getByStudent($id);
        
        $transportModel = new \App\Models\Transport();
        $transportInfo = $transportModel->getStudentTransport($id);
        
        $this->view('student/view', [
            'title' => 'Student Details - ' . $student['name'],
            'student' => $student,
            'recent_attendance' => array_slice($recentAttendance, 0, 10),
            'pending_fees' => array_filter($pendingFees, function($fee) {
                return $fee['payment_status'] !== 'paid';
            }),
            'transport_info' => $transportInfo
        ]);
    }
    
    public function edit($id) {
        $studentModel = new Student();
        $student = $studentModel->findWithDetails($id);
        
        if (!$student) {
            $_SESSION['error'] = 'Student not found';
            $this->redirect('/students');
        }
        
        $classModel = new ClassModel();
        $classes = $classModel->getAllWithTeacher();
        
        if ($this->isPost()) {
            // Collect user data
            $userData = [
                'name' => Helper::sanitize($this->input('name')),
                'email' => Helper::sanitize($this->input('email')),
                'phone' => Helper::sanitize($this->input('phone'))
            ];
            
            // Collect student data
            $studentData = [
                'roll_number' => Helper::sanitize($this->input('roll_number')),
                'admission_number' => Helper::sanitize($this->input('admission_number')),
                'class_id' => $this->input('class_id'),
                'admission_date' => $this->input('admission_date'),
                'date_of_birth' => $this->input('date_of_birth'),
                'gender' => $this->input('gender'),
                'blood_group' => $this->input('blood_group'),
                'address' => Helper::sanitize($this->input('address')),
                'parent_name' => Helper::sanitize($this->input('parent_name')),
                'parent_phone' => Helper::sanitize($this->input('parent_phone')),
                'parent_email' => Helper::sanitize($this->input('parent_email')),
                'emergency_contact' => Helper::sanitize($this->input('emergency_contact')),
                'medical_info' => Helper::sanitize($this->input('medical_info')),
                'transport_required' => $this->input('transport_required') ? 1 : 0,
                'hostel_required' => $this->input('hostel_required') ? 1 : 0
            ];
            
            // Validation
            $errors = $this->validate($userData, [
                'name' => 'required',
                'email' => 'email'
            ]);
            
            $errors = array_merge($errors, $this->validate($studentData, [
                'roll_number' => 'required',
                'class_id' => 'required',
                'parent_name' => 'required'
            ]));
            
            // Check for duplicate roll number (excluding current student)
            $existingStudent = $studentModel->query(
                "SELECT s.id FROM students s WHERE s.roll_number = ? AND s.id != ?",
                [$studentData['roll_number'], $id]
            );
            
            if (!empty($existingStudent)) {
                $errors['roll_number'] = 'Roll number already exists';
            }
            
            // Check for duplicate email (excluding current user)
            if (!empty($userData['email'])) {
                $userModel = new User();
                $existingUser = $userModel->query(
                    "SELECT id FROM users WHERE email = ? AND id != ?",
                    [$userData['email'], $student['user_id']]
                );
                if (!empty($existingUser)) {
                    $errors['email'] = 'Email already exists';
                }
            }
            
            // Handle photo upload
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $photoName = Helper::uploadFile($_FILES['photo'], 'public/uploads/students', ['jpg', 'jpeg', 'png']);
                if ($photoName) {
                    // Delete old photo if exists
                    if ($student['photo'] && file_exists('public/uploads/students/' . $student['photo'])) {
                        unlink('public/uploads/students/' . $student['photo']);
                    }
                    $studentData['photo'] = $photoName;
                } else {
                    $errors['photo'] = 'Failed to upload photo';
                }
            }
            
            if (empty($errors)) {
                try {
                    $studentModel->updateWithUser($id, $userData, $studentData);
                    
                    $_SESSION['success'] = 'Student updated successfully';
                    Helper::logActivity("Student updated: {$userData['name']} (ID: $id)");
                    
                    $this->redirect('/students/show/' . $id);
                    
                } catch (\Exception $e) {
                    $_SESSION['error'] = 'Failed to update student: ' . $e->getMessage();
                    Helper::logActivity("Failed to update student ID $id: " . $e->getMessage(), 'error');
                }
            } else {
                $_SESSION['errors'] = $errors;
            }
        }
        
        $this->view('student/edit', [
            'title' => 'Edit Student - ' . $student['name'],
            'student' => $student,
            'classes' => $classes
        ]);
    }
    
    public function delete($id) {
        $studentModel = new Student();
        $student = $studentModel->findWithDetails($id);
        
        if (!$student) {
            $_SESSION['error'] = 'Student not found';
            $this->redirect('/students');
        }
        
        try {
            // Soft delete - deactivate user instead of hard deleting
            $userModel = new User();
            $result = $userModel->update($student['user_id'], ['status' => 'inactive']);
            
            if ($result) {
                $_SESSION['success'] = 'Student deactivated successfully';
                Helper::logActivity("Student deactivated: {$student['name']} (ID: $id)");
            } else {
                $_SESSION['error'] = 'Failed to deactivate student';
            }
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Failed to delete student: ' . $e->getMessage();
            Helper::logActivity("Failed to delete student ID $id: " . $e->getMessage(), 'error');
        }
        
        $this->redirect('/students');
    }
    
    public function promote() {
        if (!$this->isPost()) {
            $_SESSION['error'] = 'Invalid request method';
            $this->redirect('/students');
        }
        
        $studentIds = $this->input('student_ids', []);
        $newClassId = $this->input('new_class_id');
        
        if (empty($studentIds) || !$newClassId) {
            $_SESSION['error'] = 'Please select students and target class';
            $this->redirect('/students');
        }
        
        try {
            $studentModel = new Student();
            $classModel = new ClassModel();
            
            // Verify target class exists
            $targetClass = $classModel->find($newClassId);
            if (!$targetClass) {
                $_SESSION['error'] = 'Target class not found';
                $this->redirect('/students');
            }
            
            $promoted = $studentModel->promoteToClass($studentIds, $newClassId);
            
            if ($promoted) {
                $count = count($studentIds);
                $_SESSION['success'] = "$count students promoted to {$targetClass['name']} successfully";
                Helper::logActivity("$count students promoted to class: {$targetClass['name']}");
            } else {
                $_SESSION['error'] = 'Failed to promote students';
            }
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Failed to promote students: ' . $e->getMessage();
            Helper::logActivity("Failed to promote students: " . $e->getMessage(), 'error');
        }
        
        $this->redirect('/students');
    }
    
    public function bulkImport() {
        if (!$this->isPost() || !isset($_FILES['import_file'])) {
            $_SESSION['error'] = 'Please select a CSV file to import';
            $this->redirect('/students');
        }
        
        $file = $_FILES['import_file'];
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['error'] = 'File upload failed';
            $this->redirect('/students');
        }
        
        if (pathinfo($file['name'], PATHINFO_EXTENSION) !== 'csv') {
            $_SESSION['error'] = 'Please upload a CSV file';
            $this->redirect('/students');
        }
        
        try {
            $handle = fopen($file['tmp_name'], 'r');
            if (!$handle) {
                throw new \Exception('Failed to open CSV file');
            }
            
            // Skip header row
            $header = fgetcsv($handle);
            
            $imported = 0;
            $errors = [];
            $lineNumber = 2; // Start from line 2 (after header)
            
            $studentModel = new Student();
            
            while (($row = fgetcsv($handle)) !== FALSE) {
                try {
                    // Map CSV columns - adjust based on your CSV format
                    if (count($row) < 6) {
                        $errors[] = "Line $lineNumber: Insufficient data columns";
                        $lineNumber++;
                        continue;
                    }
                    
                    $userData = [
                        'name' => trim($row[0]),
                        'email' => trim($row[1]),
                        'phone' => trim($row[2]),
                        'password' => 'student123'
                    ];
                    
                    $studentData = [
                        'roll_number' => trim($row[3]),
                        'class_id' => trim($row[3]),
                        'parent_name' => trim($row[4]),
                        'parent_phone' => trim($row[5]) ?? '',
                        'parent_email' => trim($row[6]) ?? '',
                        'admission_date' => date('Y-m-d'),
                        'gender' => trim($row[7]) ?? '',
                        'date_of_birth' => trim($row[8]) ?? null,
                        'address' => trim($row[9]) ?? ''
                    ];
                    
                    // Basic validation
                    if (empty($userData['name']) || empty($studentData['roll_number']) || empty($studentData['class_id'])) {
                        $errors[] = "Line $lineNumber: Missing required fields (name, roll_number, class_id)";
                        $lineNumber++;
                        continue;
                    }
                    
                    // Check if roll number already exists
                    $existingStudent = $studentModel->query(
                        "SELECT id FROM students WHERE roll_number = ?",
                        [$studentData['roll_number']]
                    );
                    
                    if (!empty($existingStudent)) {
                        $errors[] = "Line $lineNumber: Roll number {$studentData['roll_number']} already exists";
                        $lineNumber++;
                        continue;
                    }
                    
                    $studentModel->createWithUser($userData, $studentData);
                    $imported++;
                    
                } catch (\Exception $e) {
                    $errors[] = "Line $lineNumber: " . $e->getMessage();
                }
                
                $lineNumber++;
            }
            
            fclose($handle);
            
            if ($imported > 0) {
                $_SESSION['success'] = "$imported students imported successfully";
                Helper::logActivity("Bulk import: $imported students imported");
                
                if (!empty($errors) && count($errors) <= 5) {
                    $_SESSION['warning'] = 'Some errors occurred: ' . implode('; ', $errors);
                } elseif (!empty($errors)) {
                    $_SESSION['warning'] = count($errors) . ' errors occurred during import';
                }
            } else {
                $_SESSION['error'] = 'No students were imported. Errors: ' . implode('; ', array_slice($errors, 0, 3));
            }
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Import failed: ' . $e->getMessage();
            Helper::logActivity("Bulk import failed: " . $e->getMessage(), 'error');
        }
        
        $this->redirect('/students');
    }
    
    public function export() {
        try {
            $studentModel = new Student();
            $students = $studentModel->getForExport();
            
            $headers = [
                'Roll Number', 'Name', 'Email', 'Phone', 'Class', 'Section',
                'Admission Number', 'Admission Date', 'Date of Birth', 'Gender',
                'Parent Name', 'Parent Phone', 'Parent Email', 'Status'
            ];
            
            $data = [];
            foreach ($students as $student) {
                $data[] = [
                    $student['roll_number'],
                    $student['name'],
                    $student['email'] ?: '',
                    $student['phone'] ?: '',
                    $student['class_name'],
                    $student['section'] ?: '',
                    $student['admission_number'] ?: '',
                    Helper::formatDate($student['admission_date']),
                    Helper::formatDate($student['date_of_birth']),
                    ucfirst($student['gender'] ?: ''),
                    $student['parent_name'],
                    $student['parent_phone'],
                    $student['parent_email'] ?: '',
                    ucfirst($student['status'])
                ];
            }
            
            Helper::logActivity("Student data exported (" . count($students) . " records)");
            CsvExport::download('students_' . date('Y-m-d') . '.csv', $headers, $data);
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Export failed: ' . $e->getMessage();
            Helper::logActivity("Student export failed: " . $e->getMessage(), 'error');
            $this->redirect('/students');
        }
    }
}
