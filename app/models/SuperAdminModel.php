<?php
require_once __DIR__ . '/../../core/Database.php';

class SuperAdminModel {
    private $db;
    
    public function __construct() {
        $database = new Core\Database();
        $this->db = $database->connectCore();
    }
    
    public function getTotalClients() {
        try {
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM clients");
            $result = $stmt->fetch();
            return $result['count'] ?? 0;
        } catch (Exception $e) {
            Core\Helper::logActivity("Error getting total clients: " . $e->getMessage(), 'error');
            return 0;
        }
    }
    
    public function getActiveClients() {
        try {
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM clients WHERE status = 'active'");
            $result = $stmt->fetch();
            return $result['count'] ?? 0;
        } catch (Exception $e) {
            Core\Helper::logActivity("Error getting active clients: " . $e->getMessage(), 'error');
            return 0;
        }
    }
    
    public function getNewClientsThisMonth() {
        try {
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM clients WHERE DATE_FORMAT(created_at, '%Y-%m') = '" . date('Y-m') . "'");
            $result = $stmt->fetch();
            return $result['count'] ?? 0;
        } catch (Exception $e) {
            Core\Helper::logActivity("Error getting new clients: " . $e->getMessage(), 'error');
            return 0;
        }
    }
    
    public function getMonthlyRevenue() {
        try {
            // Simulate revenue calculation (you can implement actual payment tracking)
            $stmt = $this->db->query("
                SELECT COUNT(CASE WHEN plan = 'basic' THEN 1 END) * 2999 +
                       COUNT(CASE WHEN plan = 'standard' THEN 1 END) * 4999 +
                       COUNT(CASE WHEN plan = 'premium' THEN 1 END) * 7999 +
                       COUNT(CASE WHEN plan = 'enterprise' THEN 1 END) * 12999 as revenue
                FROM clients WHERE status = 'active'
            ");
            $result = $stmt->fetch();
            return $result['revenue'] ?? 0;
        } catch (Exception $e) {
            Core\Helper::logActivity("Error calculating revenue: " . $e->getMessage(), 'error');
            return 0;
        }
    }
    
    public function getRevenueGrowth() {
        try {
            $currentRevenue = $this->getMonthlyRevenue();
            
            // Get last month's revenue (simplified calculation)
            $stmt = $this->db->query("
                SELECT COUNT(CASE WHEN plan = 'basic' THEN 1 END) * 2999 +
                       COUNT(CASE WHEN plan = 'standard' THEN 1 END) * 4999 +
                       COUNT(CASE WHEN plan = 'premium' THEN 1 END) * 7999 +
                       COUNT(CASE WHEN plan = 'enterprise' THEN 1 END) * 12999 as revenue
                FROM clients 
                WHERE status = 'active' 
                AND created_at < DATE_FORMAT(NOW() - INTERVAL 1 MONTH, '%Y-%m-01')
            ");
            $result = $stmt->fetch();
            $lastMonthRevenue = $result['revenue'] ?? 0;
            
            if ($lastMonthRevenue > 0) {
                return round((($currentRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100, 1);
            }
            
            return 0;
        } catch (Exception $e) {
            Core\Helper::logActivity("Error calculating revenue growth: " . $e->getMessage(), 'error');
            return 0;
        }
    }
    
    public function getTotalSystemUsers() {
        try {
            // Count users across all tenant databases
            $clients = $this->getAllClients();
            $totalUsers = 0;
            
            foreach ($clients as $client) {
                try {
                    $tenantDb = new Core\Database();
                    $tenantConnection = $tenantDb->connect($client['database_name']);
                    
                    $stmt = $tenantConnection->query("SELECT COUNT(*) as count FROM users");
                    $result = $stmt->fetch();
                    $totalUsers += $result['count'] ?? 0;
                } catch (Exception $e) {
                    // Skip failed connections
                    continue;
                }
            }
            
            return $totalUsers;
        } catch (Exception $e) {
            Core\Helper::logActivity("Error getting total users: " . $e->getMessage(), 'error');
            return 0;
        }
    }
    
    public function getPlanDistribution() {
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
        } catch (Exception $e) {
            Core\Helper::logActivity("Error getting plan distribution: " . $e->getMessage(), 'error');
            return [];
        }
    }
    
    public function getRecentActivities($limit = 10) {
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
        } catch (Exception $e) {
            Core\Helper::logActivity("Error getting recent activities: " . $e->getMessage(), 'error');
            return [];
        }
    }
    
    public function getSystemHealth() {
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
        } catch (Exception $e) {
            return ['status' => 'error', 'message' => 'Health check failed'];
        }
    }
    
    private function getAllClients() {
        try {
            $stmt = $this->db->query("SELECT id, database_name FROM clients WHERE status = 'active'");
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }
    
    private function getActivityTitle($level, $message) {
        switch ($level) {
            case 'error':
                return 'System Error';
            case 'warning':
                return 'System Warning';
            case 'info':
                return 'System Info';
            default:
                return 'System Activity';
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
}
