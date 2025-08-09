<?php
namespace App\Models;

use Core\Database;

class Client {
    private $db;
    
    public function __construct() {
        $coreDb = new Database();
        $this->db = $coreDb->connectCore();
    }
    
    public function all() {
        $stmt = $this->db->query("SELECT * FROM clients ORDER BY created_at DESC");
        return $stmt->fetchAll();
    }
    
    public function find($id) {
        $stmt = $this->db->prepare("SELECT * FROM clients WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    public function findByDomain($domain) {
        $stmt = $this->db->prepare("SELECT * FROM clients WHERE domain_name = ? AND status = 'active'");
        $stmt->execute([$domain]);
        return $stmt->fetch();
    }
    
    public function create($data) {
        $sql = "INSERT INTO clients (name, domain_name, database_name, plan, status, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())";
        
        $stmt = $this->db->prepare($sql);
        $success = $stmt->execute([
            $data['name'],
            $data['domain_name'],
            $data['database_name'],
            $data['plan'],
            $data['status'] ?? 'active'
        ]);
        
        if ($success) {
            return $this->db->lastInsertId();
        }
        
        return false;
    }
    
    public function update($id, $data) {
        $setParts = [];
        $values = [];
        
        foreach ($data as $key => $value) {
            $setParts[] = "$key = ?";
            $values[] = $value;
        }
        
        $values[] = $id;
        $sql = "UPDATE clients SET " . implode(', ', $setParts) . " WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($values);
    }
    
    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM clients WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    public function activate($id) {
        return $this->update($id, ['status' => 'active']);
    }
    
    public function deactivate($id) {
        return $this->update($id, ['status' => 'inactive']);
    }
    
    public function getStats() {
        $stats = [];
        
        // Total clients
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM clients");
        $stats['total'] = $stmt->fetch()['total'];
        
        // Active clients
        $stmt = $this->db->query("SELECT COUNT(*) as active FROM clients WHERE status = 'active'");
        $stats['active'] = $stmt->fetch()['active'];
        
        // Inactive clients
        $stmt = $this->db->query("SELECT COUNT(*) as inactive FROM clients WHERE status = 'inactive'");
        $stats['inactive'] = $stmt->fetch()['inactive'];
        
        // Plan distribution
        $stmt = $this->db->query("SELECT plan, COUNT(*) as count FROM clients GROUP BY plan");
        $plans = $stmt->fetchAll();
        $stats['plans'] = [];
        foreach ($plans as $plan) {
            $stats['plans'][$plan['plan']] = $plan['count'];
        }
        
        // Recent clients
        $stmt = $this->db->query("SELECT * FROM clients ORDER BY created_at DESC LIMIT 5");
        $stats['recent'] = $stmt->fetchAll();
        
        return $stats;
    }
    
    public function getFeatures($clientId) {
        $sql = "SELECT f.id, f.feature_code, f.name, f.min_plan, 
                       COALESCE(cf.is_enabled, 0) as is_enabled
                FROM features f
                LEFT JOIN client_features cf ON f.id = cf.feature_id AND cf.client_id = ?
                ORDER BY f.name";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$clientId]);
        return $stmt->fetchAll();
    }
    
    public function updateFeatures($clientId, $features) {
        try {
            $this->db->beginTransaction();
            
            // Delete existing features
            $stmt = $this->db->prepare("DELETE FROM client_features WHERE client_id = ?");
            $stmt->execute([$clientId]);
            
            // Insert new features
            foreach ($features as $featureId => $enabled) {
                if ($enabled) {
                    $stmt = $this->db->prepare("INSERT INTO client_features (client_id, feature_id, is_enabled) VALUES (?, ?, 1)");
                    $stmt->execute([$clientId, $featureId]);
                }
            }
            
            $this->db->commit();
            return true;
            
        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    public function hasFeature($clientId, $featureCode) {
        $sql = "SELECT cf.is_enabled 
                FROM client_features cf 
                JOIN features f ON cf.feature_id = f.id 
                WHERE cf.client_id = ? AND f.feature_code = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$clientId, $featureCode]);
        $result = $stmt->fetch();
        
        return $result && $result['is_enabled'];
    }
    
    public function searchClients($term) {
        $sql = "SELECT * FROM clients 
                WHERE name LIKE ? OR domain_name LIKE ? 
                ORDER BY name";
        
        $searchTerm = "%$term%";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$searchTerm, $searchTerm]);
        return $stmt->fetchAll();
    }
    
    public function getByPlan($plan) {
        $stmt = $this->db->prepare("SELECT * FROM clients WHERE plan = ? ORDER BY name");
        $stmt->execute([$plan]);
        return $stmt->fetchAll();
    }
    
    public function getActiveClients() {
        $stmt = $this->db->query("SELECT * FROM clients WHERE status = 'active' ORDER BY name");
        return $stmt->fetchAll();
    }
    
    public function getDatabaseSize($databaseName) {
        try {
            $sql = "SELECT 
                        ROUND(SUM(data_length + index_length) / 1024 / 1024, 1) AS db_size_mb
                    FROM information_schema.tables 
                    WHERE table_schema = ?
                    GROUP BY table_schema";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$databaseName]);
            $result = $stmt->fetch();
            
            return $result['db_size_mb'] ?? 0;
        } catch (\Exception $e) {
            return 0;
        }
    }
    
    public function getClientUsage($clientId) {
        $client = $this->find($clientId);
        if (!$client) {
            return null;
        }
        
        try {
            // Switch to client database temporarily
            $tenantDb = new Database();
            $tenantDb->connectTenant();
            
            $_SESSION['TENANT_DB'] = $client['database_name'];
            $db = $tenantDb->connectTenant();
            
            $usage = [];
            
            // Get counts for different entities
            $tables = [
                'students' => 'Total Students',
                'teachers' => 'Total Teachers',
                'classes' => 'Total Classes',
                'exams' => 'Total Exams',
                'results' => 'Total Results',
                'attendance' => 'Attendance Records',
                'books' => 'Library Books',
                'student_fees' => 'Fee Records'
            ];
            
            foreach ($tables as $table => $label) {
                $stmt = $db->query("SELECT COUNT(*) as count FROM $table");
                $count = $stmt->fetch()['count'] ?? 0;
                $usage[$table] = ['label' => $label, 'count' => $count];
            }
            
            $usage['database_size'] = $this->getDatabaseSize($client['database_name']);
            
            return $usage;
            
        } catch (\Exception $e) {
            return null;
        }
    }
}
