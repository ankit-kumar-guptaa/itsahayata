<?php
namespace Core;

class View {
    private static $data = [];
    private static $sections = [];
    private static $currentSection = null;
    
    public static function render($view, $data = []) {
        self::$data = array_merge(self::$data, $data);
        
        $viewFile = self::getViewPath($view);
        
        if (!file_exists($viewFile)) {
            throw new \Exception("View file not found: $view");
        }
        
        // Extract data to variables
        extract(self::$data);
        
        ob_start();
        include $viewFile;
        $content = ob_get_clean();
        
        echo $content;
    }
    
    public static function make($view, $data = []) {
        self::$data = array_merge(self::$data, $data);
        
        $viewFile = self::getViewPath($view);
        
        if (!file_exists($viewFile)) {
            throw new \Exception("View file not found: $view");
        }
        
        // Extract data to variables
        extract(self::$data);
        
        ob_start();
        include $viewFile;
        return ob_get_clean();
    }
    
    public static function section($name) {
        self::$currentSection = $name;
        ob_start();
    }
    
    public static function endSection() {
        if (self::$currentSection) {
            self::$sections[self::$currentSection] = ob_get_clean();
            self::$currentSection = null;
        }
    }
    
    public static function yield($section, $default = '') {
        return self::$sections[$section] ?? $default;
    }
    
    public static function include($view, $data = []) {
        $tempData = self::$data;
        self::$data = array_merge(self::$data, $data);
        
        $viewFile = self::getViewPath($view);
        
        if (file_exists($viewFile)) {
            extract(self::$data);
            include $viewFile;
        }
        
        self::$data = $tempData;
    }
    
    private static function getViewPath($view) {
        return __DIR__ . '/../app/views/' . str_replace('.', '/', $view) . '.php';
    }
    
    public static function asset($path) {
        $baseUrl = $_ENV['APP_URL'] ?? '';
        return rtrim($baseUrl, '/') . '/public/' . ltrim($path, '/');
    }
    
    public static function url($path = '') {
        $baseUrl = $_ENV['APP_URL'] ?? '';
        return rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
    }
    
    public static function escape($value) {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
