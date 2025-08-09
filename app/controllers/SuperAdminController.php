<?php
namespace App\Controllers;

use Core\Controller;
use Core\Auth;
use Core\Helper;
use Core\TenantManager;
use Core\Database;
use App\Models\Client;
use Core\BillingCalculator;

class SuperAdminController extends Controller {
    
    public function __construct() {
        // Override parent constructor to use core database
        $coreDb = new Database();
        $this->db = $coreDb->connectCore();
    }
    
    public function login() {
        if (Auth::checkSuperAdmin()) {
            $this->redirect('/sa');
        }
        
        if ($this->isPost()) {
            $email = Helper::sanitize($this->input('email'));
            $password = $this->input('password');
            
            $stmt = $this->db->prepare("SELECT * FROM super_admins WHERE email = ?");
            $stmt->execute([$email]);
            $admin = $stmt->fetch();
            
            if ($admin && hash('sha256', $password) === $admin['password']) {
                Auth::superAdminLogin($admin);
                Helper::logActivity("Super admin logged in: $email", 'info');
                $this->redirect('/sa');
            } else {
                $_SESSION['error'] = 'Invalid credentials';
                Helper::logActivity("Failed super admin login attempt: $email", 'warning');
            }
        }
        
        $this->view('super-admin/login', ['title' => 'Super Admin Login']);
    }
    
    public function dashboard() {
        if (!Auth::checkSuperAdmin()) {
            $this->redirect('/sa/login');
        }
        
        try {
            $clientModel = new Client();
            
            // Get comprehensive stats with error handling
            $stats = $this->getDashboardStats($clientModel);
            $planDistribution = $this->getPlanDistribution();
            $recentActivities = $this->getRecentActivities();
            $systemHealth = $this->getSystemHealth();
            
            $data = [
                'title' => 'Super Admin Dashboard',
                'stats' => $stats,
                'plan_distribution' => $planDistribution,
                'recent_activities' => $recentActivities,
                'system_health' => $systemHealth,
                'breadcrumb' => [
                    ['title' => 'Dashboard']
                ]
            ];
            
            $this->view('super-admin/dashboard', $data);
            
        } catch (\Exception $e) {
            Helper::logActivity("Dashboard error: " . $e->getMessage(), 'error');
            
            // Fallback data
            $data = [
                'title' => 'Super Admin Dashboard',
                'stats' => [
                    'total_clients' => 0,
                    'active_clients' => 0,
                    'new_clients_this_month' => 0,
                    'monthly_revenue' => 0,
                    'revenue_growth' => 0,
                    'total_users' => 0
                ],
                'plan_distribution' => [],
                'recent_activities' => [],
                'system_health' => ['status' => 'error', 'message' => 'System check failed'],
                'error' => 'Unable to load dashboard data. Check system logs for details.'
            ];
            
            $this->view('super-admin/dashboard', $data);
        }
    }
    
    // 🚩 NEW: Get dashboard statistics safely
    private function getDashboardStats($clientModel) {
        try {
            $stats = [];
            
            // Total clients
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM clients");
            $result = $stmt->fetch();
            $stats['total_clients'] = $result['count'] ?? 0;
            
            // Active clients
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM clients WHERE status = 'active'");
            $result = $stmt->fetch();
            $stats['active_clients'] = $result['count'] ?? 0;
            
            // New clients this month
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM clients WHERE DATE_FORMAT(created_at, '%Y-%m') = '" . date('Y-m') . "'");
            $result = $stmt->fetch();
            $stats['new_clients_this_month'] = $result['count'] ?? 0;
            
            // Calculate monthly revenue based on plans
            $planRevenue = [
                'basic' => 2999,
                'standard' => 4999,
                'premium' => 7999,
                'enterprise' => 12999
            ];
            
            $stmt = $this->db->query("
                SELECT plan, COUNT(*) as count 
                FROM clients 
                WHERE status = 'active' 
                GROUP BY plan
            ");
            
            $monthlyRevenue = 0;
            while ($row = $stmt->fetch()) {
                $monthlyRevenue += ($planRevenue[$row['plan']] ?? 0) * $row['count'];
            }
            $stats['monthly_revenue'] = $monthlyRevenue;
            
            // Revenue growth (simplified - compare with last month's client count)
            $stmt = $this->db->query("
                SELECT plan, COUNT(*) as count 
                FROM clients 
                WHERE status = 'active' 
                AND created_at < DATE_FORMAT(NOW() - INTERVAL 1 MONTH, '%Y-%m-01')
                GROUP BY plan
            ");
            
            $lastMonthRevenue = 0;
            while ($row = $stmt->fetch()) {
                $lastMonthRevenue += ($planRevenue[$row['plan']] ?? 0) * $row['count'];
            }
            
            $stats['revenue_growth'] = $lastMonthRevenue > 0 ? 
                round((($monthlyRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100, 1) : 0;
            
            // Total system users (count from all tenant databases)
            $stats['total_users'] = $this->getTotalSystemUsers();
            
            return $stats;
            
        } catch (\Exception $e) {
            Helper::logActivity("Error getting dashboard stats: " . $e->getMessage(), 'error');
            return [
                'total_clients' => 0,
                'active_clients' => 0,
                'new_clients_this_month' => 0,
                'monthly_revenue' => 0,
                'revenue_growth' => 0,
                'total_users' => 0
            ];
        }
    }
    
    // 🚩 NEW: Get total users across all tenant databases
    private function getTotalSystemUsers() {
        try {
            $stmt = $this->db->query("SELECT database_name FROM clients WHERE status = 'active'");
            $clients = $stmt->fetchAll();
            
            $totalUsers = 0;
            foreach ($clients as $client) {
                try {
                    $tenantDb = new Database();
                    $tenantConnection = $tenantDb->connectCore($client['database_name']);
                    
                    $stmt = $tenantConnection->query("SELECT COUNT(*) as count FROM users");
                    $result = $stmt->fetch();
                    $totalUsers += $result['count'] ?? 0;
                } catch (\Exception $e) {
                    // Skip failed connections
                    continue;
                }
            }
            
            return $totalUsers;
        } catch (\Exception $e) {
            return 0;
        }
    }
    
    // 🚩 NEW: Get plan distribution
    private function getPlanDistribution() {
        try {
            $stmt = $this->db->query("
                SELECT plan, COUNT(*) as count 
                FROM clients 
                WHERE status = 'active' 
                GROUP BY plan
            ");
            
            $distribution = [];
            while ($row = $stmt->fetch()) {
                $distribution[] = [
                    'plan' => $row['plan'],
                    'count' => $row['count']
                ];
            }
            
            return $distribution;
        } catch (\Exception $e) {
            return [];
        }
    }
    
    // 🚩 NEW: Get recent activities
    private function getRecentActivities($limit = 10) {
        try {
            $stmt = $this->db->prepare("
                SELECT sl.*, c.name as client_name 
                FROM system_logs sl 
                LEFT JOIN clients c ON sl.client_id = c.id 
                ORDER BY sl.created_at DESC 
                LIMIT ?
            ");
            $stmt->execute([$limit]);
            
            $activities = [];
            while ($row = $stmt->fetch()) {
                $activities[] = [
                    'id' => $row['id'],
                    'title' => $this->getActivityTitle($row['level'], $row['message']),
                    'message' => $row['message'],
                    'level' => $row['level'],
                    'client_name' => $row['client_name'],
                    'created_at' => $row['created_at'],
                    'icon' => $this->getActivityIcon($row['level']),
                    'type' => $this->getActivityType($row['message'])
                ];
            }
            
            return $activities;
        } catch (\Exception $e) {
            return [];
        }
    }
    
    // 🚩 NEW: Get system health
    private function getSystemHealth() {
        try {
            $health = ['status' => 'healthy', 'message' => 'All systems operational'];
            
            // Check database connection
            if (!$this->db) {
                return ['status' => 'critical', 'message' => 'Database connection failed'];
            }
            
            // Check disk space
            $freeSpace = disk_free_space('/');
            $totalSpace = disk_total_space('/');
            $usagePercent = (($totalSpace - $freeSpace) / $totalSpace) * 100;
            
            if ($usagePercent > 90) {
                return ['status' => 'critical', 'message' => 'Disk space critically low'];
            } elseif ($usagePercent > 80) {
                return ['status' => 'warning', 'message' => 'Disk space running low'];
            }
            
            // Check recent errors
            $stmt = $this->db->query("
                SELECT COUNT(*) as error_count 
                FROM system_logs 
                WHERE level IN ('error', 'critical') 
                AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
            ");
            $result = $stmt->fetch();
            
            if ($result['error_count'] > 10) {
                return ['status' => 'warning', 'message' => 'High error rate detected'];
            }
            
            return $health;
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => 'Health check failed'];
        }
    }
    
    // 🚩 NEW: API endpoint for real-time stats
    public function getStatsApi() {
        if (!Auth::checkSuperAdmin()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            return;
        }
        
        header('Content-Type: application/json');
        
        try {
            $clientModel = new Client();
            $stats = $this->getDashboardStats($clientModel);
            
            echo json_encode(['success' => true, 'stats' => $stats]);
        } catch (\Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    // 🚩 NEW: Health check API
    public function healthCheck() {
        header('Content-Type: application/json');
        
        try {
            $health = $this->getSystemHealth();
            
            echo json_encode([
                'success' => true,
                'healthy' => $health['status'] === 'healthy',
                'status' => $health['status'],
                'message' => $health['message']
            ]);
        } catch (\Exception $e) {
            echo json_encode([
                'success' => false,
                'healthy' => false,
                'status' => 'error',
                'message' => 'Health check failed'
            ]);
        }
    }
    
    // Helper methods for activities
    private function getActivityTitle($level, $message) {
        switch ($level) {
            case 'error':
                return 'System Error';
            case 'warning':
                return 'System Warning';
            case 'info':
                return 'System Activity';
            default:
                return 'System Event';
        }
    }
    
    private function getActivityIcon($level) {
        switch ($level) {
            case 'error':
                return 'exclamation-triangle';
            case 'warning':
                return 'exclamation-circle';
            case 'info':
                return 'info-circle';
            default:
                return 'circle';
        }
    }
    
    private function getActivityType($message) {
        if (strpos($message, 'client') !== false) return 'client';
        if (strpos($message, 'user') !== false) return 'user';
        if (strpos($message, 'login') !== false) return 'auth';
        if (strpos($message, 'backup') !== false) return 'backup';
        return 'system';
    }
    
    public function clients() {
        if (!Auth::checkSuperAdmin()) {
            $this->redirect('/sa/login');
        }
        
        try {
            $clientModel = new Client();
            $clients = $clientModel->all();
            
            $this->view('super-admin/clients', [
                'title' => 'Client Management',
                'clients' => $clients
            ]);
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Failed to load clients: ' . $e->getMessage();
            $this->view('super-admin/clients', [
                'title' => 'Client Management',
                'clients' => []
            ]);
        }
    }
    
    public function createClient() {
    if (!Auth::checkSuperAdmin()) {
        $this->redirect('/sa/login');
    }
    
    if ($this->isPost()) {
        $clientData = [
            'name' => Helper::sanitize($this->input('name')),
            'domain' => Helper::sanitize($this->input('domain')),
            'plan' => $this->input('plan'),
            'admin_name' => Helper::sanitize($this->input('admin_name')),
            'admin_email' => Helper::sanitize($this->input('admin_email')),
            'admin_password' => $this->input('admin_password') ?: null,
            'billing_cycle' => $this->input('billing_cycle', 'monthly'),
            'contact_phone' => $this->input('contact_phone')
        ];
        
        $errors = $this->validate($clientData, [
            'name' => 'required',
            'domain' => 'required',
            'plan' => 'required',
            'admin_name' => 'required',
            'admin_email' => 'required|email'
        ]);
        
        // Check domain uniqueness
        $stmt = $this->db->prepare("SELECT id FROM clients WHERE domain_name = ?");
        $stmt->execute([$clientData['domain']]);
        if ($stmt->fetch()) {
            $errors['domain'] = 'Domain already exists';
        }
        
        if (empty($errors)) {
            try {
                // 🚩 FIXED: Provision client with error-free schema
                $result = TenantManager::provision($clientData);
                
                // Send welcome email
                $this->sendWelcomeEmail($clientData, $result);
                
                // Set success message with modal trigger
                $_SESSION['success'] = 'Client created successfully!';
                $_SESSION['show_schema_modal'] = true;
                $_SESSION['modal_data'] = [
                    'db_name' => $result['database_name'],
                    'client_url' => "http://{$clientData['domain']}",
                    'admin_email' => $clientData['admin_email'],
                    'admin_password' => $result['admin_password']
                ];
                
                Helper::logActivity("New client provisioned: {$clientData['name']} with database: {$result['database_name']}");
                
                $this->redirect('/sa/clients');
                
            } catch (\Exception $e) {
                $_SESSION['error'] = 'Failed to create client: ' . $e->getMessage();
                Helper::logActivity("Client creation failed: " . $e->getMessage(), 'error');
            }
        } else {
            $_SESSION['errors'] = $errors;
            $_SESSION['old_data'] = $clientData;
        }
    }
    
    $this->view('super-admin/create-client', [
        'title' => 'Create New Client'
    ]);
}

private function sendWelcomeEmail($clientData, $result) {
    $subject = "🎉 Your IT Sahayata System is Ready!";
    $body = "
        <h2>Welcome to IT Sahayata!</h2>
        <p>Dear {$clientData['admin_name']},</p>
        <p>Your institute management system is ready!</p>
        
        <div style='background: #f8f9fa; padding: 20px; border-radius: 8px;'>
            <h3>Login Details:</h3>
            <p><strong>URL:</strong> http://{$clientData['domain']}</p>
            <p><strong>Email:</strong> {$clientData['admin_email']}</p>
            <p><strong>Password:</strong> {$result['admin_password']}</p>
        </div>
        
        <p>Database '{$result['database_name']}' created with 15 tables and complete schema.</p>
        <p>Best regards,<br>IT Sahayata Team</p>
    ";
    
    Helper::sendMail($clientData['admin_email'], $subject, $body);
}


// private function sendWelcomeEmail($clientData, $result, $billingAmount) {
//     $planFeatures = BillingCalculator::getPlanFeatures($clientData['plan']);
    
//     $subject = "🎉 Your IT Sahayata System is Ready!";
//     $body = "
//         <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
//             <h2 style='color: #2563eb;'>🎉 Welcome to IT Sahayata!</h2>
            
//             <p>Dear {$clientData['admin_name']},</p>
            
//             <p>Congratulations! Your institute management system has been successfully set up and is ready to use.</p>
            
//             <div style='background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;'>
//                 <h3 style='color: #059669; margin-top: 0;'>🔐 Your Login Details</h3>
//                 <p><strong>Website URL:</strong> <a href='http://{$clientData['domain']}' style='color: #2563eb;'>http://{$clientData['domain']}</a></p>
//                 <p><strong>Admin Email:</strong> {$clientData['admin_email']}</p>
//                 <p><strong>Password:</strong> {$result['admin_password']}</p>
//                 <p style='color: #dc2626; font-size: 14px;'>⚠️ Please change your password after first login</p>
//             </div>
            
//             <div style='background: #e0f2fe; padding: 20px; border-radius: 8px; margin: 20px 0;'>
//                 <h3 style='color: #0891b2; margin-top: 0;'>📊 Your Plan Details</h3>
//                 <p><strong>Plan:</strong> " . ucfirst($clientData['plan']) . " Plan</p>
//                 <p><strong>Billing:</strong> ₹" . number_format($billingAmount) . " per " . $clientData['billing_cycle'] . "</p>
//                 <p><strong>Database:</strong> {$result['database_name']}</p>
//                 <p><strong>Max Students:</strong> {$planFeatures['students']}</p>
//                 <p><strong>Max Teachers:</strong> {$planFeatures['teachers']}</p>
//             </div>
            
//             <p><strong>Need Help?</strong><br>
//             📞 Support: +91-9999999999<br>
//             📧 Email: support@itsahayata.com</p>
            
//             <p>Best regards,<br><strong>IT Sahayata Team</strong></p>
//         </div>
//     ";
    
//     Helper::sendMail($clientData['admin_email'], $subject, $body);
// }


private function generateWelcomeEmail($clientData, $result, $billingAmount) {
    return "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <h2 style='color: #2563eb;'>🎉 Welcome to IT Sahayata!</h2>
            
            <p>Dear {$clientData['admin_name']},</p>
            
            <p>Congratulations! Your institute management system has been successfully set up and is ready to use.</p>
            
            <div style='background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                <h3 style='color: #059669; margin-top: 0;'>🔐 Your Login Details</h3>
                <p><strong>Website URL:</strong> <a href='http://{$clientData['domain']}' style='color: #2563eb;'>http://{$clientData['domain']}</a></p>
                <p><strong>Admin Email:</strong> {$clientData['admin_email']}</p>
                <p><strong>Password:</strong> {$result['admin_password']}</p>
                <p style='color: #dc2626; font-size: 14px;'>⚠️ Please change your password after first login</p>
            </div>
            
            <div style='background: #e0f2fe; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                <h3 style='color: #0891b2; margin-top: 0;'>📊 Your System Details</h3>
                <p><strong>Plan:</strong> " . ucfirst($clientData['plan']) . " (₹{$billingAmount}/month)</p>
                <p><strong>Database:</strong> {$result['database_name']}</p>
                <p><strong>Features Included:</strong> Student Management, Teacher Management, Attendance, Exams, Results, Fees</p>
            </div>
            
            <div style='background: #fff3cd; padding: 15px; border-radius: 8px; margin: 20px 0;'>
                <h4 style='color: #856404; margin-top: 0;'>📚 Quick Start Guide</h4>
                <ol style='color: #856404;'>
                    <li>Login to your admin panel</li>
                    <li>Add your first class sections</li>
                    <li>Import or add teachers</li>
                    <li>Import or add students</li>
                    <li>Start managing your institute!</li>
                </ol>
            </div>
            
            <p><strong>Need Help?</strong><br>
            📞 Support: +91-9999999999<br>
            📧 Email: support@itsahayata.com<br>
            📖 Documentation: <a href='#' style='color: #2563eb;'>User Guide</a></p>
            
            <p>Best regards,<br>
            <strong>IT Sahayata Team</strong></p>
            
            <hr style='margin: 30px 0; border: none; border-top: 1px solid #e2e8f0;'>
            <p style='font-size: 12px; color: #64748b; text-align: center;'>
                This email was sent automatically. Please do not reply to this email.
            </p>
        </div>
    ";
}

private function calculateBillingAmount($plan, $cycle) {
    $planPrices = [
        'basic' => 2999,
        'standard' => 4999,
        'premium' => 7999,
        'enterprise' => 12999
    ];
    
    return $planPrices[$plan] ?? 0;
}

    
    public function editClient($id) {
        if (!Auth::checkSuperAdmin()) {
            $this->redirect('/sa/login');
        }
        
        $clientModel = new Client();
        $client = $clientModel->find($id);
        
        if (!$client) {
            $_SESSION['error'] = 'Client not found';
            $this->redirect('/sa/clients');
        }
        
        if ($this->isPost()) {
            $clientData = [
                'name' => Helper::sanitize($this->input('name')),
                'domain_name' => Helper::sanitize($this->input('domain_name')),
                'plan' => $this->input('plan'),
                'status' => $this->input('status')
            ];
            
            $errors = $this->validate($clientData, [
                'name' => 'required',
                'domain_name' => 'required',
                'plan' => 'required',
                'status' => 'required'
            ]);
            
            if (empty($errors)) {
                if ($clientModel->update($id, $clientData)) {
                    $_SESSION['success'] = 'Client updated successfully';
                    Helper::logActivity("Client updated: {$clientData['name']} by " . $_SESSION['super_admin_name']);
                    $this->redirect('/sa/clients');
                } else {
                    $_SESSION['error'] = 'Failed to update client';
                }
            } else {
                $_SESSION['errors'] = $errors;
            }
        }
        
        $this->view('super-admin/edit-client', [
            'title' => 'Edit Client',
            'client' => $client
        ]);
    }
    
    public function deleteClient($id) {
        if (!Auth::checkSuperAdmin()) {
            $this->redirect('/sa/login');
        }
        
        $clientModel = new Client();
        $client = $clientModel->find($id);
        
        if (!$client) {
            $_SESSION['error'] = 'Client not found';
            $this->redirect('/sa/clients');
        }
        
        try {
            // First, backup client data (optional)
            // Then delete client database
            $root = Database::getRoot();
            $root->exec("DROP DATABASE IF EXISTS `{$client['database_name']}`");
            
            // Delete client record
            $clientModel->delete($id);
            
            $_SESSION['success'] = 'Client deleted successfully';
            Helper::logActivity("Client deleted: {$client['name']} by " . $_SESSION['super_admin_name']);
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Failed to delete client: ' . $e->getMessage();
            Helper::logActivity("Failed to delete client: " . $e->getMessage(), 'error');
        }
        
        $this->redirect('/sa/clients');
    }
    
    public function activateClient($id) {
        if (!Auth::checkSuperAdmin()) {
            $this->redirect('/sa/login');
        }
        
        $clientModel = new Client();
        if ($clientModel->activate($id)) {
            $_SESSION['success'] = 'Client activated successfully';
        } else {
            $_SESSION['error'] = 'Failed to activate client';
        }
        
        $this->redirect('/sa/clients');
    }
    
    public function deactivateClient($id) {
        if (!Auth::checkSuperAdmin()) {
            $this->redirect('/sa/login');
        }
        
        $clientModel = new Client();
        if ($clientModel->deactivate($id)) {
            $_SESSION['success'] = 'Client deactivated successfully';
        } else {
            $_SESSION['error'] = 'Failed to deactivate client';
        }
        
        $this->redirect('/sa/clients');
    }
    
    public function clientFeatures($id) {
        if (!Auth::checkSuperAdmin()) {
            $this->redirect('/sa/login');
        }
        
        $clientModel = new Client();
        $client = $clientModel->find($id);
        
        if (!$client) {
            $_SESSION['error'] = 'Client not found';
            $this->redirect('/sa/clients');
        }
        
        if ($this->isPost()) {
            $features = $this->input('features', []);
            
            try {
                $clientModel->updateFeatures($id, $features);
                $_SESSION['success'] = 'Client features updated successfully';
                $this->redirect('/sa/clients');
            } catch (\Exception $e) {
                $_SESSION['error'] = 'Failed to update features: ' . $e->getMessage();
            }
        }
        
        $features = $clientModel->getFeatures($id);
        
        $this->view('super-admin/client-features', [
            'title' => 'Client Features',
            'client' => $client,
            'features' => $features
        ]);
    }
    
    public function features() {
        if (!Auth::checkSuperAdmin()) {
            $this->redirect('/sa/login');
        }
        
        $stmt = $this->db->query("SELECT * FROM features ORDER BY name");
        $features = $stmt->fetchAll();
        
        $this->view('super-admin/features', [
            'title' => 'Feature Management',
            'features' => $features
        ]);
    }
    
    public function systemInfo() {
        if (!Auth::checkSuperAdmin()) {
            $this->redirect('/sa/login');
        }
        
        $systemInfo = [
            'php_version' => PHP_VERSION,
            'mysql_version' => $this->db->query("SELECT VERSION() as version")->fetch()['version'],
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'disk_free_space' => Helper::formatBytes(disk_free_space(__DIR__)),
            'total_clients' => $this->db->query("SELECT COUNT(*) as count FROM clients")->fetch()['count']
        ];
        
        $this->view('super-admin/system-info', [
            'title' => 'System Information',
            'system_info' => $systemInfo
        ]);
    }
    
    public function logout() {
        Helper::logActivity("Super admin logged out: " . ($_SESSION['super_admin_email'] ?? 'Unknown'));
        Auth::superAdminLogout();
        $this->redirect('/sa/login');
    }
}
