<?php
namespace Core;

class Database {
    private static $coreConnection = null;
    private static $tenantConnection = null;
    
    public function connectCore() {
        if (self::$coreConnection === null) {
            $config = include __DIR__ . '/../config/database.php';
            $core = $config['core'];
            
            try {
                $dsn = "mysql:host={$core['host']};dbname={$core['name']};charset={$core['charset']}";
                self::$coreConnection = new \PDO($dsn, $core['user'], $core['pass'], $core['options']);
            } catch (\PDOException $e) {
                throw new \Exception("Core Database connection failed: " . $e->getMessage());
            }
        }
        return self::$coreConnection;
    }
    
    public function connectTenant() {
    if (!isset($_SESSION['TENANT_DB'])) {
        // For development, set default tenant database
        $_SESSION['TENANT_DB'] = 'demo_institute_db';
    }
    
    if (self::$tenantConnection === null) {
        $config = include __DIR__ . '/../config/database.php';
        $tenant = $config['tenant'];
        
        try {
            $dsn = "mysql:host={$tenant['host']};dbname={$_SESSION['TENANT_DB']};charset={$tenant['charset']}";
            self::$tenantConnection = new \PDO($dsn, $tenant['user'], $tenant['pass'], $tenant['options']);
        } catch (\PDOException $e) {
            throw new \Exception("Tenant Database connection failed: " . $e->getMessage());
        }
    }
    return self::$tenantConnection;
}

    public static function getCore() {
        return self::$coreConnection;
    }
    
    public static function getTenant() {
        return self::$tenantConnection;
    }
    
    public static function getRoot() {
        $host = $_ENV['DB_ROOT_HOST'] ?? 'localhost';
        $user = $_ENV['DB_ROOT_USER'] ?? 'root';
        $pass = $_ENV['DB_ROOT_PASS'] ?? '';
        
        try {
            return new \PDO(
                "mysql:host=$host;charset=utf8mb4",
                $user, $pass,
                [
                    \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC
                ]
            );
        } catch (\PDOException $e) {
            throw new \Exception("Root Database connection failed: " . $e->getMessage());
        }
    }
}
