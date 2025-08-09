<?php
namespace Core;

class Auth {
    
    public static function check() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
    
    public static function user() {
        if (!self::check()) {
            return null;
        }
        
        $userModel = new \App\Models\User();
        return $userModel->find($_SESSION['user_id']);
    }
    
    public static function id() {
        return $_SESSION['user_id'] ?? null;
    }
    
    public static function login($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_type'] = $user['user_type'];
        $_SESSION['user_email'] = $user['email'];
        
        // Update last login
        $userModel = new \App\Models\User();
        $userModel->update($user['id'], ['last_login' => date('Y-m-d H:i:s')]);
        
        return true;
    }
    
    public static function logout() {
        $keys = ['user_id', 'user_name', 'user_type', 'user_email'];
        
        foreach ($keys as $key) {
            unset($_SESSION[$key]);
        }
        
        return true;
    }
    
    public static function hasRole($role) {
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] === $role;
    }
    
    public static function hasAnyRole($roles) {
        if (!isset($_SESSION['user_type'])) {
            return false;
        }
        
        return in_array($_SESSION['user_type'], $roles);
    }
    
    public static function attempt($email, $password) {
        $userModel = new \App\Models\User();
        $user = $userModel->authenticate($email, $password);
        
        if ($user && $user['status'] === 'active') {
            self::login($user);
            return true;
        }
        
        return false;
    }
    
    public static function checkSuperAdmin() {
        return isset($_SESSION['super_admin_id']) && !empty($_SESSION['super_admin_id']);
    }
    
    public static function superAdminLogin($admin) {
        $_SESSION['super_admin_id'] = $admin['id'];
        $_SESSION['super_admin_name'] = $admin['name'];
        $_SESSION['super_admin_email'] = $admin['email'];
        
        return true;
    }
    
    public static function superAdminLogout() {
        $keys = ['super_admin_id', 'super_admin_name', 'super_admin_email'];
        
        foreach ($keys as $key) {
            unset($_SESSION[$key]);
        }
        
        return true;
    }
    
    public static function superAdmin() {
        if (!self::checkSuperAdmin()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['super_admin_id'],
            'name' => $_SESSION['super_admin_name'],
            'email' => $_SESSION['super_admin_email']
        ];
    }
}
