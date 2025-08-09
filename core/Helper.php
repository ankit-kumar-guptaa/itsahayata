<?php
namespace Core;

class Helper {
    
    /**
     * Truncate text to specified length
     */
    public static function truncate($text, $maxLength = 100) {
        if (strlen($text) <= $maxLength) {
            return $text;
        }
        return substr($text, 0, $maxLength) . '...';
    }
    
    /**
     * Time ago helper
     */
    public static function timeAgo($datetime) {
        $time = strtotime($datetime);
        $diff = time() - $time;
        
        if ($diff < 60) return $diff . ' seconds ago';
        elseif ($diff < 3600) return floor($diff/60) . ' minutes ago';
        elseif ($diff < 86400) return floor($diff/3600) . ' hours ago';
        elseif ($diff < 604800) return floor($diff/86400) . ' days ago';
        elseif ($diff < 2419200) return floor($diff/604800) . ' weeks ago';
        else return date('M d, Y', $time);
    }
    
    /**
     * Format bytes to human readable
     */
    public static function formatBytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= pow(1024, $pow);
        
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
    
    /**
     * Redirect helper
     */
    public static function redirect($url) {
        header("Location: $url");
        exit;
    }
    
    /**
     * Log activity
     */
    public static function logActivity($message, $level = 'info', $context = []) {
        try {
            // Ensure logs directory exists
            $logDir = __DIR__ . '/../storage/logs';
            if (!is_dir($logDir)) {
                mkdir($logDir, 0755, true);
            }
            
            $logFile = $logDir . '/app.log';
            $timestamp = date('Y-m-d H:i:s');
            $userId = $_SESSION['user_id'] ?? 'guest';
            $clientId = $_SESSION['CLIENT_ID'] ?? null;
            
            $entry = sprintf(
                "[%s] [%s] [User:%s] [Client:%s] %s %s\n",
                $timestamp,
                strtoupper($level),
                $userId,
                $clientId,
                $message,
                !empty($context) ? json_encode($context) : ''
            );
            
            file_put_contents($logFile, $entry, FILE_APPEND);
            
            // Also log to database if available
            if ($clientId) {
                self::logToDatabase($message, $level, $context, $clientId);
            }
            
        } catch (\Exception $e) {
            error_log("Logging failed: " . $e->getMessage());
        }
    }
    
    /**
     * Log to database
     */
    private static function logToDatabase($message, $level, $context, $clientId) {
        try {
            $coreDb = new Database();
            $db = $coreDb->connectCore();
            
            $stmt = $db->prepare("INSERT INTO system_logs (client_id, level, message, context, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([
                $clientId,
                $level,
                $message,
                !empty($context) ? json_encode($context) : null,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
        } catch (\Exception $e) {
            // Silent fail for database logging
        }
    }
    
    /**
     * Format currency
     */
    public static function formatCurrency($amount, $currency = '₹') {
        return $currency . number_format($amount, 2);
    }
    
    /**
     * Format date
     */
    public static function formatDate($date, $format = 'M d, Y') {
        if (empty($date) || $date === '0000-00-00') {
            return 'N/A';
        }
        return date($format, strtotime($date));
    }
    
    /**
     * Get current academic year
     */
    public static function getCurrentAcademicYear() {
        $currentMonth = date('n');
        $currentYear = date('Y');
        
        if ($currentMonth >= 4) { // April onwards is new academic year
            return $currentYear . '-' . ($currentYear + 1);
        } else {
            return ($currentYear - 1) . '-' . $currentYear;
        }
    }
    
    /**
     * Sanitize input
     */
    public static function sanitize($input) {
        if (is_array($input)) {
            return array_map([self::class, 'sanitize'], $input);
        }
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Validate email
     */
    public static function isValidEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Send email (basic implementation)
     */
    public static function sendMail($to, $subject, $body, $from = null) {
        $from = $from ?: ($_ENV['SMTP_FROM'] ?? 'noreply@itsahayata.com');
        
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=utf-8',
            'From: ' . $from,
            'Reply-To: ' . $from,
            'X-Mailer: PHP/' . phpversion()
        ];
        
        return mail($to, $subject, $body, implode("\r\n", $headers));
    }
    
    /**
     * Generate random string
     */
    public static function generateRandomString($length = 10) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }
        
        return $randomString;
    }
    
    /**
     * Calculate grade based on percentage
     */
    public static function calculateGrade($percentage) {
        if ($percentage >= 90) return 'A+';
        if ($percentage >= 80) return 'A';
        if ($percentage >= 70) return 'B+';
        if ($percentage >= 60) return 'B';
        if ($percentage >= 50) return 'C+';
        if ($percentage >= 40) return 'C';
        if ($percentage >= 35) return 'D';
        return 'F';
    }
    
    /**
     * Check if user has permission
     */
    public static function hasPermission($permission) {
        $userType = $_SESSION['user_type'] ?? '';
        
        $permissions = [
            'admin' => ['all'],
            'teacher' => ['view_students', 'mark_attendance', 'enter_results', 'create_exams'],
            'student' => ['view_profile', 'view_results', 'take_exams']
        ];
        
        $userPermissions = $permissions[$userType] ?? [];
        
        return in_array('all', $userPermissions) || in_array($permission, $userPermissions);
    }
    
    /**
     * Get asset URL
     */
    public static function asset($path) {
        $baseUrl = $_ENV['APP_URL'] ?? '';
        return rtrim($baseUrl, '/') . '/public/' . ltrim($path, '/');
    }
    
    /**
     * Get upload path
     */
    public static function getUploadPath($type = 'general') {
        $basePath = __DIR__ . '/../public/uploads/';
        
        switch ($type) {
            case 'students':
                return $basePath . 'students/';
            case 'teachers':
                return $basePath . 'teachers/';
            case 'documents':
                return $basePath . 'documents/';
            default:
                return $basePath;
        }
    }
    
    /**
     * Upload file
     */
    public static function uploadFile($file, $type = 'general', $allowedTypes = ['jpg', 'jpeg', 'png', 'pdf']) {
        if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
            return false;
        }
        
        $uploadPath = self::getUploadPath($type);
        
        // Create directory if not exists
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }
        
        // Validate file type
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($fileExtension, $allowedTypes)) {
            return false;
        }
        
        // Generate unique filename
        $fileName = uniqid() . '_' . time() . '.' . $fileExtension;
        $filePath = $uploadPath . $fileName;
        
        if (move_uploaded_file($file['tmp_name'], $filePath)) {
            return $fileName;
        }
        
        return false;
    }
    
    /**
     * Delete file
     */
    public static function deleteFile($fileName, $type = 'general') {
        $filePath = self::getUploadPath($type) . $fileName;
        
        if (file_exists($filePath)) {
            return unlink($filePath);
        }
        
        return false;
    }
    
    /**
     * Generate slug from text
     */
    public static function slug($text) {
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
        $text = preg_replace('~[^-\w]+~', '', $text);
        $text = trim($text, '-');
        $text = preg_replace('~-+~', '-', $text);
        $text = strtolower($text);
        
        if (empty($text)) {
            return 'n-a';
        }
        
        return $text;
    }
}
