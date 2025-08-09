<?php
namespace App\Middleware;

use Core\Helper;
use Core\Auth;

class RoleMiddleware {
    
    /**
     * Check if user has admin role
     */
    public static function admin() {
        self::ensureAuthenticated();
        
        if (!Auth::hasRole('admin')) {
            $_SESSION['error'] = 'Administrator access required';
            Helper::logActivity("Unauthorized admin access attempt by user ID: " . Auth::id(), 'warning');
            Helper::redirect('/dashboard');
        }
        
        return true;
    }
    
    /**
     * Check if user has teacher role
     */
    public static function teacher() {
        self::ensureAuthenticated();
        
        if (!Auth::hasRole('teacher')) {
            $_SESSION['error'] = 'Teacher access required';
            Helper::logActivity("Unauthorized teacher access attempt by user ID: " . Auth::id(), 'warning');
            Helper::redirect('/dashboard');
        }
        
        return true;
    }
    
    /**
     * Check if user has student role
     */
    public static function student() {
        self::ensureAuthenticated();
        
        if (!Auth::hasRole('student')) {
            $_SESSION['error'] = 'Student access required';
            Helper::logActivity("Unauthorized student access attempt by user ID: " . Auth::id(), 'warning');
            Helper::redirect('/dashboard');
        }
        
        return true;
    }
    
    /**
     * Check if user is admin or teacher
     */
    public static function adminOrTeacher() {
        self::ensureAuthenticated();
        
        if (!Auth::hasAnyRole(['admin', 'teacher'])) {
            $_SESSION['error'] = 'Administrator or Teacher access required';
            Helper::logActivity("Unauthorized admin/teacher access attempt by user ID: " . Auth::id(), 'warning');
            Helper::redirect('/dashboard');
        }
        
        return true;
    }
    
    /**
     * Check if user is teacher or student
     */
    public static function teacherOrStudent() {
        self::ensureAuthenticated();
        
        if (!Auth::hasAnyRole(['teacher', 'student'])) {
            $_SESSION['error'] = 'Teacher or Student access required';
            Helper::redirect('/dashboard');
        }
        
        return true;
    }
    
    /**
     * Check specific roles dynamically
     */
    public static function check($allowedRoles = []) {
        self::ensureAuthenticated();
        
        if (!empty($allowedRoles) && !Auth::hasAnyRole($allowedRoles)) {
            $_SESSION['error'] = 'Access denied. Insufficient privileges.';
            Helper::logActivity("Access denied for user ID: " . Auth::id() . " - Required roles: " . implode(', ', $allowedRoles), 'warning');
            Helper::redirect('/dashboard');
        }
        
        return true;
    }
    
    /**
     * Check if user can manage specific resource
     */
    public static function canManage($resource, $resourceId = null) {
        self::ensureAuthenticated();
        
        $userRole = $_SESSION['user_type'];
        $userId = Auth::id();
        
        switch ($resource) {
            case 'students':
                return self::adminOrTeacher();
                
            case 'teachers':
                return self::admin();
                
            case 'exams':
                return self::adminOrTeacher();
                
            case 'results':
                return self::adminOrTeacher();
                
            case 'fees':
                return self::admin();
                
            case 'attendance':
                return self::adminOrTeacher();
                
            case 'library':
                return self::adminOrTeacher();
                
            case 'transport':
                return self::admin();
                
            case 'reports':
                return self::adminOrTeacher();
                
            case 'own_profile':
                // Users can manage their own profile
                if ($resourceId && $resourceId != $userId) {
                    $_SESSION['error'] = 'You can only manage your own profile';
                    Helper::redirect('/dashboard');
                }
                return true;
                
            case 'student_results':
                // Students can only view their own results
                if ($userRole === 'student' && $resourceId) {
                    $studentModel = new \App\Models\Student();
                    $student = $studentModel->query(
                        "SELECT id FROM students WHERE user_id = ?", 
                        [$userId]
                    );
                    
                    if (empty($student) || $student[0]['id'] != $resourceId) {
                        $_SESSION['error'] = 'You can only view your own results';
                        Helper::redirect('/dashboard');
                    }
                }
                return self::teacherOrStudent();
                
            case 'class_data':
                // Teachers can only manage their assigned classes
                if ($userRole === 'teacher' && $resourceId) {
                    $teacherClasses = self::getTeacherClasses($userId);
                    if (!in_array($resourceId, $teacherClasses)) {
                        $_SESSION['error'] = 'You can only manage your assigned classes';
                        Helper::redirect('/dashboard');
                    }
                }
                return self::adminOrTeacher();
                
            default:
                $_SESSION['error'] = 'Access denied';
                Helper::redirect('/dashboard');
        }
    }
    
    /**
     * Check if user owns the resource or has permission
     */
    public static function ownsResourceOrAdmin($resourceType, $resourceId, $ownerField = 'user_id') {
        self::ensureAuthenticated();
        
        $userRole = $_SESSION['user_type'];
        $userId = Auth::id();
        
        // Admins have access to everything
        if ($userRole === 'admin') {
            return true;
        }
        
        // Check if user owns the resource
        try {
            $db = \Core\Database::getTenant();
            $stmt = $db->prepare("SELECT $ownerField FROM $resourceType WHERE id = ?");
            $stmt->execute([$resourceId]);
            $resource = $stmt->fetch();
            
            if (!$resource || $resource[$ownerField] != $userId) {
                $_SESSION['error'] = 'Access denied. You can only manage your own resources.';
                Helper::redirect('/dashboard');
            }
            
            return true;
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Access verification failed';
            Helper::redirect('/dashboard');
        }
    }
    
    /**
     * Ensure user is authenticated before role checking
     */
    private static function ensureAuthenticated() {
        if (!Auth::check()) {
            $_SESSION['error'] = 'Authentication required';
            Helper::redirect('/login');
        }
    }
    
    /**
     * Get classes assigned to a teacher
     */
    private static function getTeacherClasses($userId) {
        try {
            $db = \Core\Database::getTenant();
            
            // Get classes where teacher is class teacher or teaches subjects
            $stmt = $db->prepare("
                SELECT DISTINCT c.id 
                FROM classes c 
                LEFT JOIN subjects s ON c.id = s.class_id 
                WHERE c.class_teacher_id = ? OR s.teacher_id = ?
            ");
            $stmt->execute([$userId, $userId]);
            $results = $stmt->fetchAll();
            
            return array_column($results, 'id');
            
        } catch (\Exception $e) {
            return [];
        }
    }
    
    /**
     * Check permission based on user role and context
     */
    public static function checkPermission($permission, $context = null) {
        self::ensureAuthenticated();
        
        $userRole = $_SESSION['user_type'];
        $userId = Auth::id();
        
        $permissions = [
            'admin' => [
                'view_all_students', 'create_student', 'edit_student', 'delete_student',
                'view_all_teachers', 'create_teacher', 'edit_teacher', 'delete_teacher',
                'manage_classes', 'manage_subjects', 'manage_fees', 'manage_transport',
                'view_all_results', 'publish_results', 'manage_exams',
                'view_all_attendance', 'mark_attendance', 'generate_reports',
                'manage_library', 'system_settings', 'user_management'
            ],
            
            'teacher' => [
                'view_assigned_students', 'view_student_details',
                'view_assigned_classes', 'mark_attendance', 'view_attendance',
                'create_exam', 'edit_own_exams', 'view_results', 'enter_results',
                'manage_library', 'view_reports', 'view_own_profile'
            ],
            
            'student' => [
                'view_own_profile', 'view_own_results', 'view_own_attendance',
                'take_online_exams', 'view_exam_schedule', 'view_own_fees',
                'search_library', 'view_transport_info'
            ]
        ];
        
        $allowedPermissions = $permissions[$userRole] ?? [];
        
        if (!in_array($permission, $allowedPermissions)) {
            $_SESSION['error'] = 'Permission denied: ' . $permission;
            Helper::logActivity("Permission denied for user ID $userId: $permission", 'warning');
            Helper::redirect('/dashboard');
        }
        
        return true;
    }
    
    /**
     * Check if current user can access specific student data
     */
    public static function canAccessStudent($studentId) {
        self::ensureAuthenticated();
        
        $userRole = $_SESSION['user_type'];
        $userId = Auth::id();
        
        // Admins can access all students
        if ($userRole === 'admin') {
            return true;
        }
        
        // Students can only access their own data
        if ($userRole === 'student') {
            $studentModel = new \App\Models\Student();
            $student = $studentModel->query(
                "SELECT id FROM students WHERE user_id = ? AND id = ?",
                [$userId, $studentId]
            );
            
            if (empty($student)) {
                $_SESSION['error'] = 'You can only access your own data';
                Helper::redirect('/dashboard');
            }
            return true;
        }
        
        // Teachers can access students from their classes
        if ($userRole === 'teacher') {
            $teacherClasses = self::getTeacherClasses($userId);
            
            if (!empty($teacherClasses)) {
                $db = \Core\Database::getTenant();
                $placeholders = str_repeat('?,', count($teacherClasses) - 1) . '?';
                $stmt = $db->prepare("SELECT id FROM students WHERE class_id IN ($placeholders) AND id = ?");
                $stmt->execute(array_merge($teacherClasses, [$studentId]));
                
                if ($stmt->fetch()) {
                    return true;
                }
            }
            
            $_SESSION['error'] = 'You can only access students from your assigned classes';
            Helper::redirect('/dashboard');
        }
        
        return false;
    }
}
