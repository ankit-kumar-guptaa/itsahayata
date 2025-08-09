<?php
namespace App\Middleware;

use Core\TenantManager;
use Core\Helper;
use Core\Database;

class TenantMiddleware {
    
    /**
     * Boot tenant system and validate domain
     */
    public static function handle() {
        // Check if tenant is already identified
        if (!isset($_SESSION['CLIENT_ID']) || !isset($_SESSION['TENANT_DB'])) {
            try {
                TenantManager::boot();
            } catch (\Exception $e) {
                self::showTenantError('Tenant identification failed: ' . $e->getMessage());
            }
        }
        
        // Validate tenant is still active
        self::validateTenantStatus();
        
        return true;
    }
    
    /**
     * Validate tenant domain and status
     */
    public static function validateTenant() {
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        
        // Remove www. prefix if present
        $host = str_replace('www.', '', $host);
        
        // Skip validation for super admin routes
        $uri = trim($_SERVER['REQUEST_URI'], '/');
        if (strpos($uri, 'sa') === 0 || strpos($uri, 'sa/') === 0) {
            return true;
        }
        
        try {
            // Check if current domain matches any active client
            $coreDb = new Database();
            $db = $coreDb->connectCore();
            
            $stmt = $db->prepare("SELECT * FROM clients WHERE domain_name = ?");
            $stmt->execute([$host]);
            $client = $stmt->fetch();
            
            if (!$client) {
                self::showTenantError("Domain '$host' is not registered in our system");
            }
            
            if ($client['status'] !== 'active') {
                self::showTenantError("This domain has been deactivated. Please contact support.");
            }
            
            // Set client information in session
            $_SESSION['CLIENT_ID'] = $client['id'];
            $_SESSION['CLIENT_NAME'] = $client['name'];
            $_SESSION['TENANT_DB'] = $client['database_name'];
            $_SESSION['CLIENT_PLAN'] = $client['plan'];
            $_SESSION['CLIENT_DOMAIN'] = $client['domain_name'];
            
            return true;
            
        } catch (\Exception $e) {
            self::showTenantError('Tenant validation failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Check if tenant database is accessible
     */
    public static function checkDatabaseAccess() {
        if (!isset($_SESSION['TENANT_DB'])) {
            self::showTenantError('Tenant database not identified');
        }
        
        try {
            $db = new Database();
            $connection = $db->connectTenant();
            
            // Test database connection with a simple query
            $stmt = $connection->query("SELECT 1");
            
            if (!$stmt) {
                throw new \Exception('Database connection test failed');
            }
            
            return true;
            
        } catch (\Exception $e) {
            self::showTenantError('Database access failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Validate that tenant is still active
     */
    private static function validateTenantStatus() {
        if (!isset($_SESSION['CLIENT_ID'])) {
            return;
        }
        
        // Check status every 15 minutes
        $lastCheck = $_SESSION['tenant_status_check'] ?? 0;
        if ((time() - $lastCheck) < 900) { // 15 minutes
            return;
        }
        
        try {
            $coreDb = new Database();
            $db = $coreDb->connectCore();
            
            $stmt = $db->prepare("SELECT status FROM clients WHERE id = ?");
            $stmt->execute([$_SESSION['CLIENT_ID']]);
            $client = $stmt->fetch();
            
            if (!$client || $client['status'] !== 'active') {
                // Clear tenant session data
                unset($_SESSION['CLIENT_ID'], $_SESSION['CLIENT_NAME'], 
                      $_SESSION['TENANT_DB'], $_SESSION['CLIENT_PLAN']);
                
                self::showTenantError('Your account has been deactivated. Please contact support.');
            }
            
            $_SESSION['tenant_status_check'] = time();
            
        } catch (\Exception $e) {
            Helper::logActivity("Tenant status check failed: " . $e->getMessage(), 'error');
        }
    }
    
    /**
     * Check if tenant has access to specific feature
     */
    public static function requireFeature($feature) {
        if (!TenantManager::hasFeature($feature)) {
            self::showFeatureError($feature);
        }
        
        return true;
    }
    
    /**
     * Check multiple features (user needs at least one)
     */
    public static function requireAnyFeature($features) {
        $hasAccess = false;
        
        foreach ($features as $feature) {
            if (TenantManager::hasFeature($feature)) {
                $hasAccess = true;
                break;
            }
        }
        
        if (!$hasAccess) {
            self::showFeatureError(implode(' or ', $features));
        }
        
        return true;
    }
    
    /**
     * Check plan-based access
     */
    public static function requirePlan($requiredPlans) {
        if (!is_array($requiredPlans)) {
            $requiredPlans = [$requiredPlans];
        }
        
        $currentPlan = $_SESSION['CLIENT_PLAN'] ?? 'basic';
        
        if (!in_array($currentPlan, $requiredPlans)) {
            self::showPlanUpgradeError($requiredPlans);
        }
        
        return true;
    }
    
    /**
     * Enforce tenant data isolation
     */
    public static function enforceDataIsolation() {
        // Ensure tenant database is properly set
        if (!isset($_SESSION['TENANT_DB'])) {
            self::showTenantError('Data isolation error: Tenant not properly identified');
        }
        
        // Log data access for audit
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $clientId = $_SESSION['CLIENT_ID'] ?? 'unknown';
        
        Helper::logActivity("Data access: Client ID $clientId - $method $uri");
        
        return true;
    }
    
    /**
     * Check tenant resource limits
     */
    public static function checkResourceLimits($resourceType) {
        $clientPlan = $_SESSION['CLIENT_PLAN'] ?? 'basic';
        $clientId = $_SESSION['CLIENT_ID'] ?? null;
        
        if (!$clientId) {
            return true; // Skip if not properly identified
        }
        
        $limits = [
            'basic' => [
                'students' => 100,
                'teachers' => 10,
                'classes' => 10,
                'storage_mb' => 100
            ],
            'standard' => [
                'students' => 500,
                'teachers' => 50,
                'classes' => 25,
                'storage_mb' => 500
            ],
            'premium' => [
                'students' => 1000,
                'teachers' => 100,
                'classes' => 50,
                'storage_mb' => 1000
            ],
            'enterprise' => [
                'students' => -1, // Unlimited
                'teachers' => -1,
                'classes' => -1,
                'storage_mb' => -1
            ]
        ];
        
        $planLimits = $limits[$clientPlan] ?? $limits['basic'];
        
        if (!isset($planLimits[$resourceType]) || $planLimits[$resourceType] === -1) {
            return true; // No limit or unlimited
        }
        
        try {
            $db = new Database();
            $connection = $db->connectTenant();
            
            $count = 0;
            
            switch ($resourceType) {
                case 'students':
                    $stmt = $connection->query("SELECT COUNT(*) as count FROM students s JOIN users u ON s.user_id = u.id WHERE u.status = 'active'");
                    $count = $stmt->fetch()['count'] ?? 0;
                    break;
                    
                case 'teachers':
                    $stmt = $connection->query("SELECT COUNT(*) as count FROM teachers t JOIN users u ON t.user_id = u.id WHERE u.status = 'active'");
                    $count = $stmt->fetch()['count'] ?? 0;
                    break;
                    
                case 'classes':
                    $stmt = $connection->query("SELECT COUNT(*) as count FROM classes WHERE status = 'active'");
                    $count = $stmt->fetch()['count'] ?? 0;
                    break;
            }
            
            if ($count >= $planLimits[$resourceType]) {
                self::showResourceLimitError($resourceType, $planLimits[$resourceType], $clientPlan);
            }
            
            return true;
            
        } catch (\Exception $e) {
            Helper::logActivity("Resource limit check failed: " . $e->getMessage(), 'error');
            return true; // Allow on error
        }
    }
    
    /**
     * Show tenant error page
     */
    private static function showTenantError($message) {
        http_response_code(404);
        
        $errorPage = __DIR__ . '/../views/errors/tenant-error.php';
        if (file_exists($errorPage)) {
            include $errorPage;
        } else {
            echo self::getDefaultTenantErrorPage($message);
        }
        
        Helper::logActivity("Tenant error: $message", 'error');
        exit;
    }
    
    /**
     * Show feature access error
     */
    private static function showFeatureError($feature) {
        $_SESSION['error'] = "This feature ($feature) is not available in your current plan. Please upgrade to access this feature.";
        
        $currentPlan = $_SESSION['CLIENT_PLAN'] ?? 'basic';
        Helper::logActivity("Feature access denied: $feature for plan $currentPlan", 'warning');
        
        Helper::redirect('/dashboard');
    }
    
    /**
     * Show plan upgrade error
     */
    private static function showPlanUpgradeError($requiredPlans) {
        $currentPlan = $_SESSION['CLIENT_PLAN'] ?? 'basic';
        $requiredPlanText = implode(' or ', $requiredPlans);
        
        $_SESSION['error'] = "This feature requires $requiredPlanText plan. Your current plan is $currentPlan. Please upgrade your plan.";
        
        Helper::logActivity("Plan upgrade required: Current $currentPlan, Required: $requiredPlanText", 'warning');
        Helper::redirect('/dashboard');
    }
    
    /**
     * Show resource limit error
     */
    private static function showResourceLimitError($resourceType, $limit, $plan) {
        $_SESSION['error'] = "You have reached the limit of $limit $resourceType for your $plan plan. Please upgrade your plan to add more $resourceType.";
        
        Helper::logActivity("Resource limit reached: $resourceType limit $limit for plan $plan", 'warning');
        Helper::redirect('/dashboard');
    }
    
    /**
     * Get default tenant error page HTML
     */
    private static function getDefaultTenantErrorPage($message) {
        $supportEmail = 'support@itsahayata.com';
        $supportPhone = '+91 9876543210';
        
        return "
        <!DOCTYPE html>
        <html lang='en'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Domain Error - IT Sahayata</title>
            <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css' rel='stylesheet'>
            <link href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css' rel='stylesheet'>
            <style>
                body { 
                    background: linear-gradient(135deg, #dc3545 0%, #6f1319 100%); 
                    min-height: 100vh; 
                    display: flex; 
                    align-items: center; 
                    justify-content: center; 
                    color: white;
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                }
                .error-container { 
                    text-align: center; 
                    max-width: 600px; 
                    padding: 3rem 2rem; 
                    background: rgba(255, 255, 255, 0.1);
                    border-radius: 15px;
                    backdrop-filter: blur(10px);
                    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
                }
                .error-icon { 
                    font-size: 5rem; 
                    margin-bottom: 1.5rem; 
                    color: #ffc107;
                    text-shadow: 0 2px 4px rgba(0,0,0,0.3);
                }
                .error-title {
                    font-size: 2.5rem;
                    font-weight: bold;
                    margin-bottom: 1rem;
                    text-shadow: 0 2px 4px rgba(0,0,0,0.3);
                }
                .error-message {
                    font-size: 1.1rem;
                    margin-bottom: 2rem;
                    line-height: 1.6;
                }
                .support-info {
                    background: rgba(255, 255, 255, 0.2);
                    padding: 1.5rem;
                    border-radius: 10px;
                    margin-top: 2rem;
                }
                .support-item {
                    margin: 0.5rem 0;
                    font-size: 1rem;
                }
                .support-item i {
                    margin-right: 0.5rem;
                    width: 20px;
                }
                .btn-support {
                    background: #ffc107;
                    color: #000;
                    border: none;
                    padding: 0.75rem 2rem;
                    border-radius: 25px;
                    text-decoration: none;
                    font-weight: bold;
                    display: inline-block;
                    margin-top: 1rem;
                    transition: all 0.3s ease;
                }
                .btn-support:hover {
                    background: #e6ac00;
                    color: #000;
                    transform: translateY(-2px);
                    box-shadow: 0 4px 15px rgba(0,0,0,0.3);
                }
            </style>
        </head>
        <body>
            <div class='error-container'>
                <div class='error-icon'>
                    <i class='fas fa-exclamation-triangle'></i>
                </div>
                <h1 class='error-title'>Domain Error</h1>
                <div class='error-message'>
                    <p><strong>$message</strong></p>
                    <p>This domain is not properly configured or has been deactivated. Please contact our support team for assistance.</p>
                </div>
                
                <div class='support-info'>
                    <h4><i class='fas fa-life-ring'></i> Need Help?</h4>
                    <div class='support-item'>
                        <i class='fas fa-envelope'></i>
                        Email: <a href='mailto:$supportEmail' class='text-light'>$supportEmail</a>
                    </div>
                    <div class='support-item'>
                        <i class='fas fa-phone'></i>
                        Phone: <a href='tel:$supportPhone' class='text-light'>$supportPhone</a>
                    </div>
                    <div class='support-item'>
                        <i class='fas fa-clock'></i>
                        Support Hours: 9:00 AM - 6:00 PM (Mon-Fri)
                    </div>
                    
                    <a href='mailto:$supportEmail' class='btn-support'>
                        <i class='fas fa-envelope'></i> Contact Support
                    </a>
                </div>
            </div>
        </body>
        </html>";
    }
}
