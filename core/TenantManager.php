<?php
namespace Core;

class TenantManager {
    
    // 🚩 ADDED: Missing boot method
    public static function boot() {
        // Initialize TenantManager
        // This method is called during application bootstrap
        
        // Register any necessary event listeners
        // Load configuration
        // Set up tenant context if needed
        
        Helper::logActivity("TenantManager initialized successfully", 'info');
    }
    
    public static function provision($clientData) {
        try {
            // Generate unique database name
            $dbName = self::generateDatabaseName($clientData['domain']);
            
            // Create client record first (so we have client_id)
            $clientId = self::createClientRecord($clientData, $dbName);
            
            // Create database
            self::createDatabase($dbName);
            
            // Import schema
            self::importSchema($dbName);
            
            // Create admin user
            $adminPassword = self::createAdminUser($dbName, $clientData);
            
            // Enable default features based on plan
            self::enablePlanFeatures($clientId, $clientData['plan']);
            
            Helper::logActivity("Client provisioned successfully: {$clientData['name']} with database: $dbName", 'info');
            
            return [
                'client_id' => $clientId,
                'database_name' => $dbName,
                'admin_password' => $adminPassword,
                'success' => true
            ];
            
        } catch (\Exception $e) {
            Helper::logActivity("Client provisioning failed: " . $e->getMessage(), 'error');
            
            // Cleanup on failure
            if (isset($clientId)) {
                self::cleanup($clientId, $dbName ?? null);
            }
            
            throw new \Exception("Failed to provision client: " . $e->getMessage());
        }
    }
    
    private static function generateDatabaseName($domain) {
        $cleanDomain = preg_replace('/[^a-z0-9]/', '_', strtolower($domain));
        $timestamp = time();
        return "client_{$cleanDomain}_{$timestamp}";
    }
    
    private static function createClientRecord($clientData, $dbName) {
        $coreDb = new Database();
        $db = $coreDb->connectCore();
        
        // Calculate next billing date
        $nextBillingDate = date('Y-m-d', strtotime('+1 month'));
        if (($clientData['billing_cycle'] ?? 'monthly') === 'quarterly') {
            $nextBillingDate = date('Y-m-d', strtotime('+3 months'));
        } elseif (($clientData['billing_cycle'] ?? 'monthly') === 'yearly') {
            $nextBillingDate = date('Y-m-d', strtotime('+1 year'));
        }
        
        // Set resource limits based on plan
        $planLimits = self::getPlanLimits($clientData['plan']);
        
        $stmt = $db->prepare("
            INSERT INTO clients (
                name, domain_name, database_name, plan, status,
                contact_email, contact_phone, admin_name, admin_email,
                billing_cycle, next_billing_date, expires_at,
                max_students, max_teachers, max_storage_mb,
                created_at
            ) VALUES (?, ?, ?, ?, 'active', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $clientData['name'],
            $clientData['domain'],
            $dbName,
            $clientData['plan'],
            $clientData['admin_email'] ?? $clientData['contact_email'] ?? null,
            $clientData['contact_phone'] ?? null,
            $clientData['admin_name'],
            $clientData['admin_email'],
            $clientData['billing_cycle'] ?? 'monthly',
            $nextBillingDate,
            date('Y-m-d', strtotime('+1 year')), // Default 1 year expiry
            $planLimits['students'],
            $planLimits['teachers'],
            $planLimits['storage']
        ]);
        
        return $db->lastInsertId();
    }
    
    private static function getPlanLimits($plan) {
        $limits = [
            'basic' => ['students' => 100, 'teachers' => 10, 'storage' => 1000],
            'standard' => ['students' => 500, 'teachers' => 50, 'storage' => 5000],
            'premium' => ['students' => 1000, 'teachers' => 100, 'storage' => 10000],
            'enterprise' => ['students' => 0, 'teachers' => 0, 'storage' => 50000] // 0 = unlimited
        ];
        
        return $limits[$plan] ?? $limits['basic'];
    }
    
    private static function createDatabase($dbName) {
        $rootUser = 'root';
        $rootPassword = ''; // Update with your MySQL root password
        
        $pdo = new \PDO('mysql:host=localhost', $rootUser, $rootPassword);
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        
        // Create database
        $pdo->exec("CREATE DATABASE `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        
        return true;
    }
    
    private static function importSchema($dbName) {
        $schemaPath = __DIR__ . '/../storage/sql/tenant_schema.sql';
        
        if (!file_exists($schemaPath)) {
            throw new \Exception("Schema file not found at: $schemaPath");
        }
        
        $schema = file_get_contents($schemaPath);
        
        if (empty($schema)) {
            throw new \Exception("Schema file is empty");
        }
        
        $rootUser = 'root';
        $rootPassword = ''; // Update with your MySQL root password
        
        $clientPdo = new \PDO("mysql:host=localhost;dbname=$dbName", $rootUser, $rootPassword);
        $clientPdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        
        // Split and execute statements
        $statements = array_filter(array_map('trim', explode(';', $schema)));
        
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                try {
                    $clientPdo->exec($statement);
                } catch (\PDOException $e) {
                    Helper::logActivity("Schema import error for statement: $statement - " . $e->getMessage(), 'error');
                    throw $e;
                }
            }
        }
        
        return true;
    }
    
    private static function createAdminUser($dbName, $clientData) {
        $password = $clientData['admin_password'] ?? self::generateSecurePassword();
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $rootUser = 'root';
        $rootPassword = ''; // Update with your MySQL root password
        
        $clientPdo = new \PDO("mysql:host=localhost;dbname=$dbName", $rootUser, $rootPassword);
        $clientPdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        
        // Insert admin user
        $stmt = $clientPdo->prepare("
            INSERT INTO users (user_type, name, email, password, status, created_at) 
            VALUES ('admin', ?, ?, ?, 'active', NOW())
        ");
        
        $stmt->execute([
            $clientData['admin_name'],
            $clientData['admin_email'],
            $hashedPassword
        ]);
        
        return $password;
    }
    
    private static function enablePlanFeatures($clientId, $plan) {
        $coreDb = new Database();
        $db = $coreDb->connectCore();
        
        // Get features available for this plan
        $planHierarchy = ['basic' => 1, 'standard' => 2, 'premium' => 3, 'enterprise' => 4];
        $clientPlanLevel = $planHierarchy[$plan] ?? 1;
        
        $stmt = $db->prepare("
            SELECT id, min_plan FROM features 
            WHERE is_active = 1
        ");
        $stmt->execute();
        $features = $stmt->fetchAll();
        
        foreach ($features as $feature) {
            $featurePlanLevel = $planHierarchy[$feature['min_plan']] ?? 1;
            
            if ($clientPlanLevel >= $featurePlanLevel) {
                // Enable this feature for client
                $stmt = $db->prepare("
                    INSERT INTO client_features (client_id, feature_id, is_enabled) 
                    VALUES (?, ?, 1)
                    ON DUPLICATE KEY UPDATE is_enabled = 1
                ");
                $stmt->execute([$clientId, $feature['id']]);
            }
        }
        
        return true;
    }
    
    private static function generateSecurePassword($length = 12) {
        $chars = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $password = '';
        for ($i = 0; $i < $length; $i++) {
            $password .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $password;
    }
    
    private static function cleanup($clientId, $dbName) {
        try {
            $coreDb = new Database();
            $db = $coreDb->connectCore();
            
            // Delete client record
            if ($clientId) {
                $stmt = $db->prepare("DELETE FROM clients WHERE id = ?");
                $stmt->execute([$clientId]);
            }
            
            // Drop database if created
            if ($dbName) {
                $rootUser = 'root';
                $rootPassword = '';
                
                $pdo = new \PDO('mysql:host=localhost', $rootUser, $rootPassword);
                $pdo->exec("DROP DATABASE IF EXISTS `$dbName`");
            }
            
        } catch (\Exception $e) {
            Helper::logActivity("Cleanup failed: " . $e->getMessage(), 'error');
        }
    }
    
    public static function getSchemaDocumentation() {
        return [
            'total_tables' => 15,
            'database_creation' => 'Automatic with unique naming',
            'naming_pattern' => 'client_{domain}_{timestamp}',
            'charset' => 'UTF8MB4 with emoji support',
            'auto_features' => 'Plan-based features enabled automatically',
            'admin_user' => 'Created with secure password',
            'billing_setup' => 'Next billing date calculated automatically',
            'resource_limits' => 'Set based on selected plan'
        ];
    }
}
