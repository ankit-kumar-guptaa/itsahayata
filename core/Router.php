<?php
namespace Core;

class Router {
    private $routes = [];
    private $middlewares = [];
    
    public function __construct() {
        $this->loadRoutes();
        $this->loadMiddlewares();
    }
    
    private function loadRoutes() {
        $this->routes = include __DIR__ . '/../config/routes.php';
    }
    
    private function loadMiddlewares() {
        $this->middlewares = [
            // Guest routes (no auth required)
            'login' => ['guest'],
            
            // Auth required routes
            'dashboard' => ['auth'],
            'logout' => ['auth'],
            
            // Admin only routes
            'students' => ['auth', 'admin'],
            'students/*' => ['auth', 'admin'],
            'teachers' => ['auth', 'admin'],
            'teachers/*' => ['auth', 'admin'],
            'classes' => ['auth', 'admin'],
            'classes/*' => ['auth', 'admin'],
            'fees' => ['auth', 'admin'],
            'fees/*' => ['auth', 'admin'],
            'reports' => ['auth', 'admin_teacher'],
            'reports/*' => ['auth', 'admin_teacher'],
            
            // Admin or Teacher routes
            'exams' => ['auth', 'admin_teacher'],
            'exams/*' => ['auth', 'admin_teacher'],
            'results' => ['auth', 'admin_teacher'],
            'results/*' => ['auth', 'admin_teacher'],
            'attendance' => ['auth', 'admin_teacher'],
            'attendance/*' => ['auth', 'admin_teacher'],
            'library' => ['auth', 'admin_teacher'],
            'library/*' => ['auth', 'admin_teacher'],
            'transport' => ['auth', 'admin'],
            'transport/*' => ['auth', 'admin'],
            
            // Super admin routes
            'sa' => ['super_admin'],
            'sa/*' => ['super_admin'],
            'sa/login' => ['super_guest'],
        ];
    }
    
    public function dispatch() {
        $uri = $this->getCurrentUri();
        
        // Apply middlewares
        $this->applyMiddlewares($uri);
        
        // Find and execute route
        if (isset($this->routes[$uri])) {
            $this->handleRoute($this->routes[$uri]);
        } else {
            // Try dynamic routes
            foreach ($this->routes as $route => $handler) {
                if ($this->matchDynamicRoute($route, $uri)) {
                    $this->handleRoute($handler, $this->extractParameters($route, $uri));
                    return;
                }
            }
            
            $this->show404();
        }
    }
    
    private function getCurrentUri() {
        $uri = trim($_SERVER['REQUEST_URI'], '/');
        
        // Remove query string
        if (($pos = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $pos);
        }
        
        return $uri;
    }
    
    private function applyMiddlewares($uri) {
        $middlewaresToApply = [];
        
        // Exact match
        if (isset($this->middlewares[$uri])) {
            $middlewaresToApply = $this->middlewares[$uri];
        } else {
            // Pattern match with wildcards
            foreach ($this->middlewares as $pattern => $middlewares) {
                if (str_ends_with($pattern, '/*')) {
                    $prefix = rtrim($pattern, '/*');
                    if (str_starts_with($uri, $prefix)) {
                        $middlewaresToApply = array_merge($middlewaresToApply, $middlewares);
                    }
                }
            }
        }
        
        // Execute middlewares
        foreach (array_unique($middlewaresToApply) as $middleware) {
            $this->executeMiddleware($middleware);
        }
    }
    
    private function executeMiddleware($middleware) {
        switch ($middleware) {
            case 'auth':
                \App\Middleware\AuthMiddleware::handle();
                break;
            case 'guest':
                \App\Middleware\AuthMiddleware::guest();
                break;
            case 'admin':
                \App\Middleware\RoleMiddleware::admin();
                break;
            case 'teacher':
                \App\Middleware\RoleMiddleware::teacher();
                break;
            case 'student':
                \App\Middleware\RoleMiddleware::student();
                break;
            case 'admin_teacher':
                \App\Middleware\RoleMiddleware::adminOrTeacher();
                break;
            case 'super_admin':
                \App\Middleware\AuthMiddleware::superAdmin();
                break;
            case 'super_guest':
                // Allow super admin login page access
                break;
            case 'tenant':
                \App\Middleware\TenantMiddleware::handle();
                break;
        }
    }
    
    private function matchDynamicRoute($route, $uri) {
        $pattern = preg_replace('/\{[^}]+\}/', '([^/]+)', $route);
        return preg_match('#^' . $pattern . '$#', $uri);
    }
    
    private function extractParameters($route, $uri) {
        $pattern = preg_replace('/\{[^}]+\}/', '([^/]+)', $route);
        preg_match('#^' . $pattern . '$#', $uri, $matches);
        array_shift($matches);
        return $matches;
    }
    
    private function handleRoute($handler, $params = []) {
        if (is_array($handler)) {
            list($controller, $method) = $handler;
        } else {
            list($controller, $method) = explode('@', $handler);
        }
        
        $controllerClass = "App\\Controllers\\$controller";
        
        if (!class_exists($controllerClass)) {
            throw new \Exception("Controller $controllerClass not found");
        }
        
        $controllerInstance = new $controllerClass();
        
        if (!method_exists($controllerInstance, $method)) {
            throw new \Exception("Method $method not found in $controllerClass");
        }
        
        call_user_func_array([$controllerInstance, $method], $params);
    }
    
    private function show404() {
        http_response_code(404);
        if (file_exists(__DIR__ . '/../app/views/errors/404.php')) {
            include __DIR__ . '/../app/views/errors/404.php';
        } else {
            echo "<h1>404 - Page Not Found</h1>";
        }
        exit;
    }
}
