<?php

// Set timezone
date_default_timezone_set('Asia/Kolkata');

// Autoload app classes
spl_autoload_register(function ($class) {
    // Convert namespace to file path
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});

// Autoload core classes
spl_autoload_register(function ($class) {
    $prefix = 'Core\\';
    $baseDir = __DIR__ . '/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});

// Application class
class App {
    private $router;
    private $database;
    
    public function __construct() {
        $this->router = new Core\Router();
        $this->database = new Core\Database();
    }
    
    public function run() {
        $uri = trim($_SERVER['REQUEST_URI'], '/');
        
        // Remove query string
        if (($pos = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $pos);
        }
        
        // Check if it's super admin route
        if (strpos($uri, 'sa') === 0 || strpos($uri, 'sa/') === 0) {
            // Super admin routes - use core database
            $this->database->connectCore();
            $this->handleSuperAdminRoutes($uri);
        } else {
            // Regular tenant routes
            if ($uri !== 'login' && $uri !== '') {
                Core\TenantManager::boot();
            }
            $this->database->connectTenant();
            $this->handleTenantRoutes($uri);
        }
    }
    
    private function handleSuperAdminRoutes($uri) {
        // Apply tenant middleware for non-super admin routes
        if ($uri !== 'sa/login' && $uri !== 'sa') {
            App\Middleware\AuthMiddleware::superAdmin();
        }
        
        $this->router->dispatch();
    }
    
    private function handleTenantRoutes($uri) {
        // Skip tenant check for login page
        if ($uri !== 'login' && $uri !== '') {
            App\Middleware\TenantMiddleware::handle();
        }
        
        $this->router->dispatch();
    }
}
