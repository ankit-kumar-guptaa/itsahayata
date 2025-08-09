<?php
namespace App\Models;

use Core\Model;

class Fee extends Model {
    protected $table = 'student_fees';
    
    public function getByStudent($studentId, $academicYear = null) {
        $sql = "SELECT sf.*, ft.name as fee_type_name, ft.frequency, ft.description
                FROM student_fees sf
                JOIN fee_types ft ON sf.fee_type_id = ft.id
                WHERE sf.student_id = ?";
        
        $params = [$studentId];
        
        if ($academicYear) {
            $sql .= " AND sf.academic_year = ?";
            $params[] = $academicYear;
        }
        
        $sql .= " ORDER BY sf.due_date ASC";
        
        return $this->query($sql, $params);
    }
    
    public function getPendingFees($classId = null, $limit = null) {
        $sql = "SELECT sf.*, ft.name as fee_type_name, s.roll_number, 
                       u.name as student_name, c.name as class_name, c.section,
                       (sf.amount - sf.paid_amount) as pending_amount
                FROM student_fees sf
                JOIN fee_types ft ON sf.fee_type_id = ft.id
                JOIN students s ON sf.student_id = s.id
                JOIN users u ON s.user_id = u.id
                JOIN classes c ON s.class_id = c.id
                WHERE sf.payment_status IN ('pending', 'partial')";
        
        $params = [];
        
        if ($classId) {
            $sql .= " AND s.class_id = ?";
            $params[] = $classId;
        }
        
        $sql .= " ORDER BY sf.due_date ASC";
        
        if ($limit) {
            $sql .= " LIMIT ?";
            $params[] = $limit;
        }
        
        return $this->query($sql, $params);
    }
    
    public function getOverdueFees($days = 0) {
        $sql = "SELECT sf.*, ft.name as fee_type_name, s.roll_number, 
                       u.name as student_name, c.name as class_name,
                       DATEDIFF(CURDATE(), sf.due_date) as days_overdue
                FROM student_fees sf
                JOIN fee_types ft ON sf.fee_type_id = ft.id
                JOIN students s ON sf.student_id = s.id
                JOIN users u ON s.user_id = u.id
                JOIN classes c ON s.class_id = c.id
                WHERE sf.payment_status IN ('pending', 'partial')
                AND sf.due_date < DATE_SUB(CURDATE(), INTERVAL ? DAY)
                ORDER BY sf.due_date ASC";
        
        return $this->query($sql, [$days]);
    }
    
    public function collectPayment($feeId, $amount, $method = 'cash', $transactionId = null, $remarks = null) {
        $fee = $this->find($feeId);
        if (!$fee) {
            throw new \Exception("Fee record not found");
        }
        
        $newPaidAmount = $fee['paid_amount'] + $amount;
        $status = 'partial';
        
        if ($newPaidAmount >= $fee['amount']) {
            $status = 'paid';
            $newPaidAmount = $fee['amount'];
        }
        
        $updateData = [
            'paid_amount' => $newPaidAmount,
            'payment_status' => $status,
            'payment_date' => date('Y-m-d'),
            'payment_method' => $method,
            'transaction_id' => $transactionId,
            'remarks' => $remarks
        ];
        
        return $this->update($feeId, $updateData);
    }
    
    public function generateFees($classId, $feeTypeId, $academicYear) {
        // Get all students in the class
        $studentModel = new Student();
        $students = $studentModel->getByClass($classId);
        
        // Get fee type details
        $feeType = $this->db->prepare("SELECT * FROM fee_types WHERE id = ?");
        $feeType->execute([$feeTypeId]);
        $feeTypeData = $feeType->fetch();
        
        if (!$feeTypeData) {
            throw new \Exception("Fee type not found");
        }
        
        $generatedCount = 0;
        
        foreach ($students as $student) {
            // Check if fee already exists
            $existingFee = $this->query(
                "SELECT id FROM student_fees WHERE student_id = ? AND fee_type_id = ? AND academic_year = ?",
                [$student['id'], $feeTypeId, $academicYear]
            );
            
            if (empty($existingFee)) {
                $dueDate = $this->calculateDueDate($feeTypeData['frequency'], $feeTypeData['due_date_offset']);
                
                $feeData = [
                    'student_id' => $student['id'],
                    'fee_type_id' => $feeTypeId,
                    'academic_year' => $academicYear,
                    'period' => $this->getCurrentPeriod($feeTypeData['frequency']),
                    'amount' => $feeTypeData['amount'],
                    'due_date' => $dueDate,
                    'payment_status' => 'pending'
                ];
                
                if ($this->create($feeData)) {
                    $generatedCount++;
                }
            }
        }
        
        return $generatedCount;
    }
    
    public function getCollectionReport($fromDate, $toDate, $classId = null) {
        $sql = "SELECT 
                    ft.name as fee_type,
                    COUNT(sf.id) as total_fees,
                    SUM(sf.amount) as total_amount,
                    SUM(sf.paid_amount) as collected_amount,
                    SUM(sf.amount - sf.paid_amount) as pending_amount,
                    COUNT(CASE WHEN sf.payment_status = 'paid' THEN 1 END) as paid_count,
                    COUNT(CASE WHEN sf.payment_status = 'pending' THEN 1 END) as pending_count
                FROM student_fees sf
                JOIN fee_types ft ON sf.fee_type_id = ft.id
                JOIN students s ON sf.student_id = s.id
                WHERE sf.due_date BETWEEN ? AND ?";
        
        $params = [$fromDate, $toDate];
        
        if ($classId) {
            $sql .= " AND s.class_id = ?";
            $params[] = $classId;
        }
        
        $sql .= " GROUP BY sf.fee_type_id ORDER BY ft.name";
        
        return $this->query($sql, $params);
    }
    
    public function getFeeTypes() {
        return $this->query("SELECT * FROM fee_types ORDER BY name");
    }
    
    public function createFeeType($data) {
        return $this->execute(
            "INSERT INTO fee_types (name, description, amount, frequency, applicable_classes, is_mandatory, due_date_offset, academic_year) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $data['name'],
                $data['description'],
                $data['amount'],
                $data['frequency'],
                $data['applicable_classes'],
                $data['is_mandatory'],
                $data['due_date_offset'],
                $data['academic_year']
            ]
        );
    }
    
    private function calculateDueDate($frequency, $offset) {
        $date = new \DateTime();
        
        switch ($frequency) {
            case 'monthly':
                $date->modify('first day of this month');
                break;
            case 'quarterly':
                $month = ceil(date('n') / 3) * 3 - 2;
                $date->setDate(date('Y'), $month, 1);
                break;
            case 'half_yearly':
                $month = date('n') <= 6 ? 4 : 10;
                $date->setDate(date('Y'), $month, 1);
                break;
            case 'yearly':
                $date->setDate(date('Y'), 4, 1);
                break;
        }
        
        $date->modify("+$offset days");
        return $date->format('Y-m-d');
    }
    
    private function getCurrentPeriod($frequency) {
        switch ($frequency) {
            case 'monthly':
                return date('M-Y');
            case 'quarterly':
                $quarter = ceil(date('n') / 3);
                return "Q$quarter-" . date('Y');
            case 'half_yearly':
                $half = date('n') <= 6 ? 1 : 2;
                return "H$half-" . date('Y');
            case 'yearly':
                return date('Y') . '-' . (date('Y') + 1);
            default:
                return date('Y-m-d');
        }
    }
}
