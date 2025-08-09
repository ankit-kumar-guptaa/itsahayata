<?php
namespace App\Models;

use Core\Model;

class Transport extends Model {
    protected $table = 'transport_routes';
    
    public function getAllRoutes() {
        $sql = "SELECT tr.*, 
                       COUNT(st.id) as student_count,
                       SUM(CASE WHEN st.status = 'active' THEN st.monthly_fee ELSE 0 END) as monthly_revenue
                FROM transport_routes tr
                LEFT JOIN student_transport st ON tr.id = st.route_id AND st.status = 'active'
                WHERE tr.status = 'active'
                GROUP BY tr.id
                ORDER BY tr.route_name";
        
        return $this->query($sql);
    }
    
    public function getRouteWithDetails($routeId) {
        $sql = "SELECT tr.*, 
                       COUNT(st.id) as student_count,
                       SUM(CASE WHEN st.status = 'active' THEN st.monthly_fee ELSE 0 END) as monthly_revenue
                FROM transport_routes tr
                LEFT JOIN student_transport st ON tr.id = st.route_id AND st.status = 'active'
                WHERE tr.id = ? AND tr.status = 'active'
                GROUP BY tr.id";
        
        $result = $this->query($sql, [$routeId]);
        return $result[0] ?? null;
    }
    
    public function getRouteStudents($routeId) {
        $sql = "SELECT st.*, s.roll_number, u.name as student_name, 
                       c.name as class_name, c.section, s.parent_phone
                FROM student_transport st
                JOIN students s ON st.student_id = s.id
                JOIN users u ON s.user_id = u.id
                JOIN classes c ON s.class_id = c.id
                WHERE st.route_id = ? AND st.status = 'active'
                ORDER BY st.pickup_point, s.roll_number";
        
        return $this->query($sql, [$routeId]);
    }
    
    public function assignStudentToRoute($studentId, $routeId, $pickupPoint, $dropPoint = null, $pickupTime = null, $dropTime = null) {
        try {
            $this->db->beginTransaction();
            
            // Get route details
            $route = $this->find($routeId);
            if (!$route) {
                throw new \Exception("Route not found");
            }
            
            // Check if student is already assigned to any route
            $existing = $this->query(
                "SELECT * FROM student_transport WHERE student_id = ? AND status = 'active'",
                [$studentId]
            );
            
            if (!empty($existing)) {
                // Update existing assignment
                $this->execute(
                    "UPDATE student_transport SET route_id = ?, pickup_point = ?, drop_point = ?, pickup_time = ?, drop_time = ?, monthly_fee = ? WHERE student_id = ? AND status = 'active'",
                    [$routeId, $pickupPoint, $dropPoint, $pickupTime, $dropTime, $route['monthly_fee'], $studentId]
                );
            } else {
                // Create new assignment
                $this->execute(
                    "INSERT INTO student_transport (student_id, route_id, pickup_point, drop_point, pickup_time, drop_time, monthly_fee, start_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE(), 'active')",
                    [$studentId, $routeId, $pickupPoint, $dropPoint, $pickupTime, $dropTime, $route['monthly_fee']]
                );
            }
            
            $this->db->commit();
            return true;
            
        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    public function removeStudentFromRoute($studentId) {
        return $this->execute(
            "UPDATE student_transport SET status = 'inactive', end_date = CURDATE() WHERE student_id = ? AND status = 'active'",
            [$studentId]
        );
    }
    
    public function getUnassignedStudents() {
        $sql = "SELECT s.id, s.roll_number, u.name as student_name, 
                       c.name as class_name, c.section
                FROM students s
                JOIN users u ON s.user_id = u.id
                JOIN classes c ON s.class_id = c.id
                LEFT JOIN student_transport st ON s.id = st.student_id AND st.status = 'active'
                WHERE st.id IS NULL AND u.status = 'active'
                ORDER BY c.name, s.roll_number";
        
        return $this->query($sql);
    }
    
    public function getStudentTransport($studentId) {
        $sql = "SELECT st.*, tr.route_name, tr.vehicle_number, tr.driver_name, tr.driver_phone
                FROM student_transport st
                JOIN transport_routes tr ON st.route_id = tr.id
                WHERE st.student_id = ? AND st.status = 'active'";
        
        $result = $this->query($sql, [$studentId]);
        return $result[0] ?? null;
    }
    
    public function getRouteRevenue($routeId, $fromDate = null, $toDate = null) {
        $sql = "SELECT 
                    COUNT(st.id) as total_students,
                    SUM(st.monthly_fee) as monthly_revenue,
                    AVG(st.monthly_fee) as average_fee
                FROM student_transport st
                WHERE st.route_id = ? AND st.status = 'active'";
        
        $params = [$routeId];
        
        if ($fromDate && $toDate) {
            $sql .= " AND st.start_date BETWEEN ? AND ?";
            $params[] = $fromDate;
            $params[] = $toDate;
        }
        
        $result = $this->query($sql, $params);
        return $result[0] ?? null;
    }
    
    public function getTransportStatistics() {
        $stats = [];
        
        // Total routes
        $result = $this->query("SELECT COUNT(*) as count FROM transport_routes WHERE status = 'active'");
        $stats['total_routes'] = $result[0]['count'];
        
        // Total students using transport
        $result = $this->query("SELECT COUNT(*) as count FROM student_transport WHERE status = 'active'");
        $stats['total_transport_students'] = $result[0]['count'];
        
        // Total monthly revenue
        $result = $this->query("SELECT SUM(monthly_fee) as revenue FROM student_transport WHERE status = 'active'");
        $stats['monthly_revenue'] = $result[0]['revenue'] ?? 0;
        
        // Route utilization
        $sql = "SELECT 
                    tr.id,
                    tr.route_name,
                    tr.capacity,
                    COUNT(st.id) as current_students,
                    ROUND((COUNT(st.id) / tr.capacity) * 100, 2) as utilization_percentage
                FROM transport_routes tr
                LEFT JOIN student_transport st ON tr.id = st.route_id AND st.status = 'active'
                WHERE tr.status = 'active'
                GROUP BY tr.id
                ORDER BY utilization_percentage DESC";
        
        $stats['route_utilization'] = $this->query($sql);
        
        return $stats;
    }
    
    public function getPickupPoints($routeId) {
        $sql = "SELECT DISTINCT pickup_point 
                FROM student_transport 
                WHERE route_id = ? AND status = 'active' 
                ORDER BY pickup_point";
        
        return $this->query($sql, [$routeId]);
    }
    
    public function getRouteSchedule($routeId) {
        $sql = "SELECT st.pickup_point, st.pickup_time, st.drop_point, st.drop_time,
                       COUNT(*) as student_count
                FROM student_transport st
                WHERE st.route_id = ? AND st.status = 'active'
                GROUP BY st.pickup_point, st.pickup_time, st.drop_point, st.drop_time
                ORDER BY st.pickup_time";
        
        return $this->query($sql, [$routeId]);
    }
    
    public function updateRoute($routeId, $data) {
        return $this->update($routeId, $data);
    }
    
    public function createRoute($data) {
        $data['status'] = 'active';
        return $this->create($data);
    }
    
    public function deleteRoute($routeId) {
        try {
            $this->db->beginTransaction();
            
            // Check if any students are assigned to this route
            $students = $this->query(
                "SELECT COUNT(*) as count FROM student_transport WHERE route_id = ? AND status = 'active'",
                [$routeId]
            );
            
            if ($students[0]['count'] > 0) {
                throw new \Exception("Cannot delete route. Students are still assigned to this route.");
            }
            
            // Mark route as inactive instead of deleting
            $this->update($routeId, ['status' => 'inactive']);
            
            $this->db->commit();
            return true;
            
        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    public function getForExport() {
        $sql = "SELECT 
                    tr.route_name,
                    tr.start_point,
                    tr.end_point,
                    tr.distance_km,
                    tr.monthly_fee,
                    tr.driver_name,
                    tr.driver_phone,
                    tr.vehicle_number,
                    tr.vehicle_type,
                    tr.capacity,
                    COUNT(st.id) as current_students,
                    SUM(st.monthly_fee) as monthly_revenue
                FROM transport_routes tr
                LEFT JOIN student_transport st ON tr.id = st.route_id AND st.status = 'active'
                WHERE tr.status = 'active'
                GROUP BY tr.id
                ORDER BY tr.route_name";
        
        return $this->query($sql);
    }
}
