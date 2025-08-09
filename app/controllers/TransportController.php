<?php
namespace App\Controllers;

use Core\Controller;
use Core\Helper;
use Core\CsvExport;
use App\Models\Transport;
use App\Models\Student;

class TransportController extends Controller {
    
    public function index() {
        $transportModel = new Transport();
        $routes = $transportModel->getAllRoutes();
        $stats = $transportModel->getTransportStatistics();
        
        $this->view('transport/index', [
            'title' => 'Transport Management',
            'routes' => $routes,
            'stats' => $stats
        ]);
    }
    
    public function routes() {
        $transportModel = new Transport();
        
        if ($this->isPost()) {
            $routeData = [
                'route_name' => Helper::sanitize($this->input('route_name')),
                'start_point' => Helper::sanitize($this->input('start_point')),
                'end_point' => Helper::sanitize($this->input('end_point')),
                'distance_km' => $this->input('distance_km'),
                'monthly_fee' => $this->input('monthly_fee'),
                'driver_name' => Helper::sanitize($this->input('driver_name')),
                'driver_phone' => Helper::sanitize($this->input('driver_phone')),
                'driver_license' => Helper::sanitize($this->input('driver_license')),
                'vehicle_number' => Helper::sanitize($this->input('vehicle_number')),
                'vehicle_type' => $this->input('vehicle_type'),
                'capacity' => $this->input('capacity', 50),
                'pickup_points' => Helper::sanitize($this->input('pickup_points')),
                'timings' => Helper::sanitize($this->input('timings'))
            ];
            
            $errors = $this->validate($routeData, [
                'route_name' => 'required',
                'start_point' => 'required',
                'end_point' => 'required',
                'monthly_fee' => 'required|numeric',
                'driver_name' => 'required',
                'vehicle_number' => 'required'
            ]);
            
            // Check for duplicate route name
            $existing = $transportModel->first('route_name', '=', $routeData['route_name']);
            if ($existing && $existing['status'] === 'active') {
                $errors['route_name'] = 'Route name already exists';
            }
            
            if (empty($errors)) {
                try {
                    $transportModel->createRoute($routeData);
                    
                    $_SESSION['success'] = 'Transport route created successfully';
                    Helper::logActivity("New transport route created: {$routeData['route_name']}");
                    
                } catch (\Exception $e) {
                    $_SESSION['error'] = 'Failed to create route: ' . $e->getMessage();
                }
            } else {
                $_SESSION['errors'] = $errors;
                $_SESSION['old_data'] = $routeData;
            }
            
            $this->redirect('/transport/routes');
        }
        
        $routes = $transportModel->all('route_name');
        
        $this->view('transport/routes', [
            'title' => 'Transport Routes',
            'routes' => $routes
        ]);
    }
    
    public function editRoute($id) {
        $transportModel = new Transport();
        $route = $transportModel->find($id);
        
        if (!$route) {
            $_SESSION['error'] = 'Route not found';
            $this->redirect('/transport/routes');
        }
        
        if ($this->isPost()) {
            $routeData = [
                'route_name' => Helper::sanitize($this->input('route_name')),
                'start_point' => Helper::sanitize($this->input('start_point')),
                'end_point' => Helper::sanitize($this->input('end_point')),
                'distance_km' => $this->input('distance_km'),
                'monthly_fee' => $this->input('monthly_fee'),
                'driver_name' => Helper::sanitize($this->input('driver_name')),
                'driver_phone' => Helper::sanitize($this->input('driver_phone')),
                'driver_license' => Helper::sanitize($this->input('driver_license')),
                'vehicle_number' => Helper::sanitize($this->input('vehicle_number')),
                'vehicle_type' => $this->input('vehicle_type'),
                'capacity' => $this->input('capacity'),
                'pickup_points' => Helper::sanitize($this->input('pickup_points')),
                'timings' => Helper::sanitize($this->input('timings'))
            ];
            
            try {
                $transportModel->updateRoute($id, $routeData);
                
                $_SESSION['success'] = 'Route updated successfully';
                Helper::logActivity("Transport route updated: {$routeData['route_name']} (ID: $id)");
                
                $this->redirect('/transport/routes');
                
            } catch (\Exception $e) {
                $_SESSION['error'] = 'Failed to update route: ' . $e->getMessage();
            }
        }
        
        $this->view('transport/edit-route', [
            'title' => 'Edit Route',
            'route' => $route
        ]);
    }
    
    public function students() {
        $routeId = $this->input('route_id');
        $transportModel = new Transport();
        
        if ($this->isPost()) {
            $studentId = $this->input('student_id');
            $routeId = $this->input('route_id');
            $pickupPoint = Helper::sanitize($this->input('pickup_point'));
            $dropPoint = Helper::sanitize($this->input('drop_point'));
            $pickupTime = $this->input('pickup_time');
            $dropTime = $this->input('drop_time');
            
            $errors = $this->validate([
                'student_id' => $studentId,
                'route_id' => $routeId,
                'pickup_point' => $pickupPoint
            ], [
                'student_id' => 'required',
                'route_id' => 'required',
                'pickup_point' => 'required'
            ]);
            
            if (empty($errors)) {
                try {
                    if ($transportModel->assignStudentToRoute($studentId, $routeId, $pickupPoint, $dropPoint, $pickupTime, $dropTime)) {
                        $_SESSION['success'] = 'Student assigned to route successfully';
                        Helper::logActivity("Student assigned to transport route: Student ID $studentId to Route ID $routeId");
                    } else {
                        $_SESSION['error'] = 'Failed to assign student to route';
                    }
                    
                } catch (\Exception $e) {
                    $_SESSION['error'] = 'Assignment failed: ' . $e->getMessage();
                }
            } else {
                $_SESSION['errors'] = $errors;
            }
            
            $this->redirect('/transport/students?route_id=' . $routeId);
        }
        
        $data = [
            'title' => 'Transport Students',
            'routes' => $transportModel->all('route_name')
        ];
        
        if ($routeId) {
            $data['route_students'] = $transportModel->getRouteStudents($routeId);
            $data['selected_route'] = $routeId;
            $data['route_details'] = $transportModel->find($routeId);
            
            // Get unassigned students
            $data['unassigned_students'] = $transportModel->getUnassignedStudents();
        }
        
        $this->view('transport/students', $data);
    }
    
    public function removeStudent($studentId) {
        try {
            $transportModel = new Transport();
            
            if ($transportModel->removeStudentFromRoute($studentId)) {
                $_SESSION['success'] = 'Student removed from route successfully';
                Helper::logActivity("Student removed from transport: Student ID $studentId");
            } else {
                $_SESSION['error'] = 'Failed to remove student from route';
            }
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Failed to remove student: ' . $e->getMessage();
        }
        
        $this->redirect('/transport/students');
    }
    
    public function reports() {
        $transportModel = new Transport();
        $stats = $transportModel->getTransportStatistics();
        
        // Route-wise collection report
        $routeRevenue = $this->db->query(
            "SELECT tr.route_name, tr.monthly_fee, COUNT(st.id) as student_count,
                    (tr.monthly_fee * COUNT(st.id)) as monthly_revenue
             FROM transport_routes tr
             LEFT JOIN student_transport st ON tr.id = st.route_id AND st.status = 'active'
             WHERE tr.status = 'active'
             GROUP BY tr.id
             ORDER BY monthly_revenue DESC"
        );
        
        // Monthly transport statistics
        $monthlyStats = $this->db->query(
            "SELECT MONTH(start_date) as month, YEAR(start_date) as year,
                    COUNT(*) as new_registrations,
                    SUM(monthly_fee) as monthly_collection
             FROM student_transport
             WHERE start_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
             GROUP BY YEAR(start_date), MONTH(start_date)
             ORDER BY year DESC, month DESC
             LIMIT 12"
        );
        
        $this->view('transport/reports', [
            'title' => 'Transport Reports',
            'stats' => $stats,
            'route_revenue' => $routeRevenue,
            'monthly_stats' => $monthlyStats
        ]);
    }
    
    public function export() {
        $type = $this->input('type', 'routes');
        $routeId = $this->input('route_id');
        
        try {
            $transportModel = new Transport();
            
            if ($type === 'students' && $routeId) {
                $students = $transportModel->getRouteStudents($routeId);
                $headers = ['Roll Number', 'Student Name', 'Class', 'Pickup Point', 'Drop Point', 'Pickup Time', 'Monthly Fee', 'Parent Phone'];
                
                $data = [];
                foreach ($students as $student) {
                    $data[] = [
                        $student['roll_number'],
                        $student['student_name'],
                        $student['class_name'] . ' ' . $student['section'],
                        $student['pickup_point'],
                        $student['drop_point'] ?? $student['pickup_point'],
                        $student['pickup_time'] ?? 'N/A',
                        Helper::formatCurrency($student['monthly_fee']),
                        $student['parent_phone'] ?? 'N/A'
                    ];
                }
                
                $route = $transportModel->find($routeId);
                $filename = 'route_students_' . preg_replace('/[^a-zA-Z0-9]/', '_', $route['route_name']) . '_' . date('Y-m-d') . '.csv';
                
            } else {
                $routes = $transportModel->getForExport();
                $headers = ['Route Name', 'Start Point', 'End Point', 'Distance (km)', 'Monthly Fee', 'Driver Name', 'Driver Phone', 'Vehicle Number', 'Capacity', 'Current Students', 'Monthly Revenue'];
                
                $data = [];
                foreach ($routes as $route) {
                    $data[] = [
                        $route['route_name'],
                        $route['start_point'],
                        $route['end_point'],
                        $route['distance_km'],
                        Helper::formatCurrency($route['monthly_fee']),
                        $route['driver_name'],
                        $route['driver_phone'],
                        $route['vehicle_number'],
                        $route['capacity'],
                        $route['current_students'],
                        Helper::formatCurrency($route['monthly_revenue'])
                    ];
                }
                
                $filename = 'transport_routes_' . date('Y-m-d') . '.csv';
            }
            
            Helper::logActivity("Transport data exported: $type");
            CsvExport::download($filename, $headers, $data);
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Export failed: ' . $e->getMessage();
            $this->redirect('/transport/reports');
        }
    }
}
