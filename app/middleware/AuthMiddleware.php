<?php
namespace App\Middleware;

use Core\Helper;
use Core\Auth;

class AuthMiddleware {
    
    /**
     * Check if user is authenticated
     */
    public static function handle() {
        if (!Auth::check()) {
            $_SESSION['error'] = 'Please login to access this page';
            $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'];
            Helper::redirect('/login');
        }
        
        // Check if user account is active
        $user = Auth::user();
        if ($user && $user['status'] !== 'active') {
            Auth::logout();
            $_SESSION['error'] = 'Your account has been deactivated. Please contact administrator.';
            Helper::redirect('/login');
        }
        
        return true;
    }
    
    /**
     * Redirect authenticated users away from guest pages
     */
    public static function guest() {
        if (Auth::check()) {
            $redirectUrl = $_SESSION['intended_url'] ?? '/dashboard';
            unset($_SESSION['intended_url']);
            Helper::redirect($redirectUrl);
        }
        
        return true;
    }
    
    /**
     * Check if super admin is authenticated
     */
    public static function superAdmin() {
        if (!Auth::checkSuperAdmin()) {
            $_SESSION['error'] = 'Super admin access required';
            $_SESSION['sa_intended_url'] = $_SERVER['REQUEST_URI'];
            Helper::redirect('/sa/login');
        }
        
        return true;
    }
    
    /**
     * Redirect authenticated super admin away from login page
     */
    public static function superAdminGuest() {
        if (Auth::checkSuperAdmin()) {
            $redirectUrl = $_SESSION['sa_intended_url'] ?? '/sa';
            unset($_SESSION['sa_intended_url']);
            Helper::redirect($redirectUrl);
        }
        
        return true;
    }
    
    /**
     * Check if user has valid session and not expired
     */
    public static function checkSession() {
        // Check session lifetime
        $sessionLifetime = ($_ENV['SESSION_LIFETIME'] ?? 120) * 60; // Convert to seconds
        
        if (isset($_SESSION['last_activity'])) {
            $inactiveTime = time() - $_SESSION['last_activity'];
            
            if ($inactiveTime > $sessionLifetime) {
                Auth::logout();
                $_SESSION['error'] = 'Your session has expired. Please login again.';
                Helper::redirect('/login');
            }
        }
        
        $_SESSION['last_activity'] = time();
        return true;
    }
    
    /**
     * Verify user identity for sensitive operations
     */
    public static function verifyIdentity() {
        // Check if identity verification is required
        if (!isset($_SESSION['identity_verified']) || 
            (time() - $_SESSION['identity_verified']) > 900) { // 15 minutes
            
            $_SESSION['error'] = 'Please verify your identity to continue';
            $_SESSION['verify_redirect'] = $_SERVER['REQUEST_URI'];
            Helper::redirect('/verify-identity');
        }
        
        return true;
    }
    
    /**
     * Rate limiting for authentication attempts
     */
    public static function rateLimiter($maxAttempts = 5, $timeWindow = 300) {
        $clientIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $cacheKey = 'auth_attempts_' . $clientIp;
        
        // Simple file-based rate limiting
        $attemptsFile = __DIR__ . '/../../storage/cache/' . $cacheKey;
        
        if (file_exists($attemptsFile)) {
            $attempts = json_decode(file_get_contents($attemptsFile), true);
            
            // Clean old attempts
            $attempts = array_filter($attempts, function($timestamp) use ($timeWindow) {
                return (time() - $timestamp) < $timeWindow;
            });
            
            if (count($attempts) >= $maxAttempts) {
                $_SESSION['error'] = 'Too many login attempts. Please try again later.';
                Helper::redirect('/login');
            }
        }
        
        return true;
    }
    
    /**
     * Record failed authentication attempt
     */
    public static function recordFailedAttempt() {
        $clientIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $cacheKey = 'auth_attempts_' . $clientIp;
        $attemptsFile = __DIR__ . '/../../storage/cache/' . $cacheKey;
        
        // Create cache directory if not exists
        $cacheDir = dirname($attemptsFile);
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }
        
        $attempts = [];
        if (file_exists($attemptsFile)) {
            $attempts = json_decode(file_get_contents($attemptsFile), true) ?: [];
        }
        
        $attempts[] = time();
        file_put_contents($attemptsFile, json_encode($attempts));
        
        Helper::logActivity("Failed login attempt from IP: $clientIp", 'warning');
    }
    
    /**
     * Clear authentication attempts on successful login
     */
    public static function clearAttempts() {
        $clientIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $cacheKey = 'auth_attempts_' . $clientIp;
        $attemptsFile = __DIR__ . '/../../storage/cache/' . $cacheKey;
        
        if (file_exists($attemptsFile)) {
            unlink($attemptsFile);
        }
    }
}
