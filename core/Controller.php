<?php
namespace Core;

class Controller {
    protected $db;
    
    public function __construct() {
        // Get current database connection (core or tenant)
        $this->db = Database::getTenant() ?? Database::getCore();
    }
    
    protected function view($viewFile, $data = []) {
        // Extract data array to variables
        extract($data);
        
        // Start output buffering
        ob_start();
        
        // Check if view file exists
        $viewPath = __DIR__ . "/../app/views/$viewFile.php";
        if (!file_exists($viewPath)) {
            throw new \Exception("View file not found: $viewFile");
        }
        
        // Include the view file
        include $viewPath;
        
        // Get content and clean buffer
        $content = ob_get_clean();
        
        // Include main layout
        $layoutPath = __DIR__ . '/../app/views/layouts/main.php';
        if (file_exists($layoutPath)) {
            include $layoutPath;
        } else {
            echo $content;
        }
    }
    
    protected function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
    
    protected function redirect($url) {
        header("Location: $url");
        exit;
    }
    
    protected function isPost() {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }
    
    protected function isGet() {
        return $_SERVER['REQUEST_METHOD'] === 'GET';
    }
    
    protected function input($key, $default = null) {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }
    
    protected function validate($data, $rules) {
        $errors = [];
        
        foreach ($rules as $field => $ruleString) {
            $ruleArray = explode('|', $ruleString);
            $value = $data[$field] ?? '';
            
            foreach ($ruleArray as $rule) {
                if ($rule === 'required' && empty($value)) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
                    break;
                }
                
                if (strpos($rule, 'min:') === 0) {
                    $min = intval(substr($rule, 4));
                    if (strlen($value) < $min) {
                        $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . " must be at least $min characters";
                        break;
                    }
                }
                
                if (strpos($rule, 'max:') === 0) {
                    $max = intval(substr($rule, 4));
                    if (strlen($value) > $max) {
                        $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . " must not exceed $max characters";
                        break;
                    }
                }
                
                if ($rule === 'email' && !empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' must be a valid email';
                    break;
                }
                
                if ($rule === 'numeric' && !empty($value) && !is_numeric($value)) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' must be a number';
                    break;
                }
            }
        }
        
        return $errors;
    }
}
