<?php
namespace App\Controllers;

use Core\Controller;
use Core\Helper;
use Core\CsvExport;
use App\Models\Fee;
use App\Models\Student;
use App\Models\ClassModel;

class FeesController extends Controller {
    
    public function index() {
        $classModel = new ClassModel();
        $classes = $classModel->getAllWithTeacher();
        
        $classId = $this->input('class_id');
        $status = $this->input('status');
        
        $feeModel = new Fee();
        
        $data = [
            'title' => 'Fee Management',
            'classes' => $classes,
            'selected_class' => $classId,
            'selected_status' => $status
        ];
        
        if ($classId) {
            if ($status === 'pending') {
                $data['fees'] = $feeModel->getPendingFees($classId);
            } elseif ($status === 'overdue') {
                $data['fees'] = $feeModel->getOverdueFees();
                $data['fees'] = array_filter($data['fees'], function($fee) use ($classId) {
                    // Filter by class if overdue fees don't have class filter built-in
                    return true; // Modify based on your overdue fees method
                });
            } else {
                // All fees for class
                $data['fees'] = $this->db->query(
                    "SELECT sf.*, ft.name as fee_type_name, s.roll_number, u.name as student_name, c.name as class_name
                     FROM student_fees sf
                     JOIN fee_types ft ON sf.fee_type_id = ft.id
                     JOIN students s ON sf.student_id = s.id
                     JOIN users u ON s.user_id = u.id
                     JOIN classes c ON s.class_id = c.id
                     WHERE s.class_id = ?
                     ORDER BY sf.due_date DESC",
                    [$classId]
                );
            }
        } else {
            $data['pending_fees'] = $feeModel->getPendingFees(null, 20);
            $data['overdue_fees'] = array_slice($feeModel->getOverdueFees(), 0, 10);
        }
        
        $this->view('fees/index', $data);
    }
    
    public function structure() {
        $feeModel = new Fee();
        $feeTypes = $feeModel->getFeeTypes();
        
        if ($this->isPost()) {
            $feeTypeData = [
                'name' => Helper::sanitize($this->input('name')),
                'description' => Helper::sanitize($this->input('description')),
                'amount' => $this->input('amount'),
                'frequency' => $this->input('frequency'),
                'applicable_classes' => Helper::sanitize($this->input('applicable_classes')),
                'is_mandatory' => $this->input('is_mandatory') ? 1 : 0,
                'due_date_offset' => $this->input('due_date_offset', 0),
                'academic_year' => $this->input('academic_year') ?: Helper::getCurrentAcademicYear()
            ];
            
            $errors = $this->validate($feeTypeData, [
                'name' => 'required',
                'amount' => 'required|numeric',
                'frequency' => 'required'
            ]);
            
            if (empty($errors)) {
                try {
                    $feeModel->createFeeType($feeTypeData);
                    
                    $_SESSION['success'] = 'Fee type created successfully';
                    Helper::logActivity("New fee type created: {$feeTypeData['name']}");
                    
                } catch (\Exception $e) {
                    $_SESSION['error'] = 'Failed to create fee type: ' . $e->getMessage();
                }
            } else {
                $_SESSION['errors'] = $errors;
            }
            
            $this->redirect('/fees/structure');
        }
        
        $this->view('fees/structure', [
            'title' => 'Fee Structure Management',
            'fee_types' => $feeTypes
        ]);
    }
    
    public function collect() {
        $feeId = $this->input('fee_id');
        
        if ($this->isPost()) {
            $feeId = $this->input('fee_id');
            $amount = $this->input('amount');
            $paymentMethod = $this->input('payment_method', 'cash');
            $transactionId = Helper::sanitize($this->input('transaction_id'));
            $remarks = Helper::sanitize($this->input('remarks'));
            
            $errors = $this->validate([
                'fee_id' => $feeId,
                'amount' => $amount
            ], [
                'fee_id' => 'required',
                'amount' => 'required|numeric'
            ]);
            
            if (empty($errors)) {
                try {
                    $feeModel = new Fee();
                    
                    if ($feeModel->collectPayment($feeId, $amount, $paymentMethod, $transactionId, $remarks)) {
                        // Send payment confirmation
                        $this->sendPaymentConfirmation($feeId, $amount);
                        
                        $_SESSION['success'] = 'Payment collected successfully';
                        Helper::logActivity("Fee payment collected: ₹$amount for fee ID $feeId");
                        
                        $this->redirect('/fees/receipt/' . $feeId);
                    } else {
                        $_SESSION['error'] = 'Failed to process payment';
                    }
                    
                } catch (\Exception $e) {
                    $_SESSION['error'] = 'Payment processing failed: ' . $e->getMessage();
                    Helper::logActivity("Failed to collect payment: " . $e->getMessage(), 'error');
                }
            } else {
                $_SESSION['errors'] = $errors;
            }
        }
        
        $data = ['title' => 'Collect Payment'];
        
        if ($feeId) {
            $feeModel = new Fee();
            $fee = $this->db->query(
                "SELECT sf.*, ft.name as fee_type_name, s.roll_number, u.name as student_name, c.name as class_name
                 FROM student_fees sf
                 JOIN fee_types ft ON sf.fee_type_id = ft.id
                 JOIN students s ON sf.student_id = s.id
                 JOIN users u ON s.user_id = u.id
                 JOIN classes c ON s.class_id = c.id
                 WHERE sf.id = ?",
                [$feeId]
            );
            
            if (empty($fee)) {
                $_SESSION['error'] = 'Fee record not found';
                $this->redirect('/fees');
            }
            
            $data['fee'] = $fee[0];
        }
        
        $this->view('fees/collect', $data);
    }
    
    public function receipt($feeId) {
        $fee = $this->db->query(
            "SELECT sf.*, ft.name as fee_type_name, ft.description, s.roll_number, u.name as student_name, 
                    c.name as class_name, c.section
             FROM student_fees sf
             JOIN fee_types ft ON sf.fee_type_id = ft.id
             JOIN students s ON sf.student_id = s.id
             JOIN users u ON s.user_id = u.id
             JOIN classes c ON s.class_id = c.id
             WHERE sf.id = ?",
            [$feeId]
        );
        
        if (empty($fee)) {
            $_SESSION['error'] = 'Fee record not found';
            $this->redirect('/fees');
        }
        
        $this->view('fees/receipt', [
            'title' => 'Payment Receipt',
            'fee' => $fee[0],
            'institute_name' => $_SESSION['CLIENT_NAME'] ?? 'Institute Name'
        ]);
    }
    
    public function report() {
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->export(); // Call the existing export method instead of undefined exportReport
            return;
        }
        
        $classModel = new ClassModel();
        $classes = $classModel->getAllWithTeacher();
        
        $fromDate = $this->input('from_date', date('Y-m-01'));
        $toDate = $this->input('to_date', date('Y-m-t'));
        $classId = $this->input('class_id');
        $reportType = $this->input('report_type', 'collection');
        
        $data = [
            'title' => 'Fee Reports',
            'classes' => $classes,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'selected_class' => $classId,
            'report_type' => $reportType
        ];
        
        $feeModel = new Fee();
        
        if ($reportType === 'collection') {
            $data['collection_report'] = $feeModel->getCollectionReport($fromDate, $toDate, $classId);
        } else {
            // Detailed fee report
            $sql = "SELECT sf.*, ft.name as fee_type_name, s.roll_number, u.name as student_name, 
                           c.name as class_name
                    FROM student_fees sf
                    JOIN fee_types ft ON sf.fee_type_id = ft.id
                    JOIN students s ON sf.student_id = s.id
                    JOIN users u ON s.user_id = u.id
                    JOIN classes c ON s.class_id = c.id
                    WHERE sf.due_date BETWEEN ? AND ?";
            
            $params = [$fromDate, $toDate];
            
            if ($classId) {
                $sql .= " AND s.class_id = ?";
                $params[] = $classId;
            }
            
            $sql .= " ORDER BY sf.due_date DESC";
            
            $data['detailed_report'] = $this->db->query($sql, $params);
        }
        
        $this->view('fees/report', $data);
    }
    
    public function defaulters() {
        $days = $this->input('days', 30);
        
        $feeModel = new Fee();
        $defaulters = $feeModel->getOverdueFees($days);
        
        $this->view('fees/defaulters', [
            'title' => 'Fee Defaulters',
            'defaulters' => $defaulters,
            'days' => $days
        ]);
    }
    
    public function studentFees($studentId) {
        $studentModel = new Student();
        $student = $studentModel->findWithDetails($studentId);
        
        if (!$student) {
            $_SESSION['error'] = 'Student not found';
            $this->redirect('/students');
        }
        
        $academicYear = $this->input('academic_year', Helper::getCurrentAcademicYear());
        
        $feeModel = new Fee();
        $fees = $feeModel->getByStudent($studentId, $academicYear);
        
        // Calculate totals
        $totalAmount = array_sum(array_column($fees, 'amount'));
        $paidAmount = array_sum(array_column($fees, 'paid_amount'));
        $pendingAmount = $totalAmount - $paidAmount;
        
        $this->view('fees/student', [
            'title' => 'Fee Details - ' . $student['name'],
            'student' => $student,
            'fees' => $fees,
            'academic_year' => $academicYear,
            'totals' => [
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'pending_amount' => $pendingAmount
            ]
        ]);
    }
    
    public function generateFees($classId) {
        $classModel = new ClassModel();
        $class = $classModel->find($classId);
        
        if (!$class) {
            $_SESSION['error'] = 'Class not found';
            $this->redirect('/fees');
        }
        
        if ($this->isPost()) {
            $feeTypeId = $this->input('fee_type_id');
            $academicYear = $this->input('academic_year') ?: Helper::getCurrentAcademicYear();
            
            if (!$feeTypeId) {
                $_SESSION['error'] = 'Please select fee type';
                $this->redirect('/fees/generate/' . $classId);
            }
            
            try {
                $feeModel = new Fee();
                $generatedCount = $feeModel->generateFees($classId, $feeTypeId, $academicYear);
                
                if ($generatedCount > 0) {
                    $_SESSION['success'] = "$generatedCount fee records generated successfully";
                    Helper::logActivity("Fee records generated for class {$class['name']}: $generatedCount records");
                } else {
                    $_SESSION['warning'] = 'No new fee records were generated. Records may already exist.';
                }
                
            } catch (\Exception $e) {
                $_SESSION['error'] = 'Failed to generate fees: ' . $e->getMessage();
                Helper::logActivity("Failed to generate fees: " . $e->getMessage(), 'error');
            }
            
            $this->redirect('/fees?class_id=' . $classId);
        }
        
        $feeModel = new Fee();
        $feeTypes = $feeModel->getFeeTypes();
        
        $this->view('fees/generate', [
            'title' => 'Generate Fees - ' . $class['name'],
            'class' => $class,
            'fee_types' => $feeTypes
        ]);
    }
    
    public function sendReminders() {
        if (!$this->isPost()) {
            $_SESSION['error'] = 'Invalid request';
            $this->redirect('/fees');
        }
        
        $days = $this->input('days', 7); // Days before due date
        
        try {
            $feeModel = new Fee();
            $pendingFees = $feeModel->getPendingFees();
            
            $remindersSent = 0;
            $currentDate = date('Y-m-d');
            
            foreach ($pendingFees as $fee) {
                $daysUntilDue = (strtotime($fee['due_date']) - strtotime($currentDate)) / (60 * 60 * 24);
                
                if ($daysUntilDue <= $days && $daysUntilDue >= 0) {
                    $studentModel = new Student();
                    $student = $studentModel->findWithDetails($fee['student_id']);
                    
                    if ($student && $student['parent_email'] && Helper::isValidEmail($student['parent_email'])) {
                        $subject = "Fee Payment Reminder - " . ($_SESSION['CLIENT_NAME'] ?? 'Institute');
                        $body = "
                            <h3>Fee Payment Reminder</h3>
                            <p>Dear {$student['parent_name']},</p>
                            <p>This is a reminder that the following fee is due for payment:</p>
                            
                            <table border='1' style='border-collapse: collapse; margin: 20px 0;'>
                                <tr style='background-color: #f8f9fa;'>
                                    <th style='padding: 10px;'>Details</th>
                                    <th style='padding: 10px;'>Information</th>
                                </tr>
                                <tr>
                                    <td style='padding: 10px;'>Student Name</td>
                                    <td style='padding: 10px;'>{$student['name']}</td>
                                </tr>
                                <tr>
                                    <td style='padding: 10px;'>Roll Number</td>
                                    <td style='padding: 10px;'>{$student['roll_number']}</td>
                                </tr>
                                <tr>
                                    <td style='padding: 10px;'>Fee Type</td>
                                    <td style='padding: 10px;'>{$fee['fee_type_name']}</td>
                                </tr>
                                <tr>
                                    <td style='padding: 10px;'>Amount</td>
                                    <td style='padding: 10px;'>" . Helper::formatCurrency($fee['amount']) . "</td>
                                </tr>
                                <tr>
                                    <td style='padding: 10px;'>Due Date</td>
                                    <td style='padding: 10px;'>" . Helper::formatDate($fee['due_date']) . "</td>
                                </tr>
                            </table>
                            
                            <p><strong>Please make the payment before the due date to avoid late fees.</strong></p>
                            <p>For payment queries, contact the school office.</p>
                            
                            <p>Best regards,<br>
                            " . ($_SESSION['CLIENT_NAME'] ?? 'Institute Management') . "</p>
                        ";
                        
                        if (Helper::sendMail($student['parent_email'], $subject, $body)) {
                            $remindersSent++;
                        }
                    }
                }
            }
            
            $_SESSION['success'] = "$remindersSent payment reminders sent successfully";
            Helper::logActivity("Fee payment reminders sent: $remindersSent emails");
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Failed to send reminders: ' . $e->getMessage();
            Helper::logActivity("Failed to send fee reminders: " . $e->getMessage(), 'error');
        }
        
        $this->redirect('/fees');
    }
    
    public function export() {
        $fromDate = $this->input('from_date', date('Y-m-01'));
        $toDate = $this->input('to_date', date('Y-m-t'));
        $classId = $this->input('class_id');
        
        try {
            $sql = "SELECT s.roll_number, u.name as student_name, c.name as class_name,
                           ft.name as fee_type, sf.amount, sf.paid_amount, sf.payment_status,
                           sf.due_date, sf.payment_date, sf.payment_method
                    FROM student_fees sf
                    JOIN fee_types ft ON sf.fee_type_id = ft.id
                    JOIN students s ON sf.student_id = s.id
                    JOIN users u ON s.user_id = u.id
                    JOIN classes c ON s.class_id = c.id
                    WHERE sf.due_date BETWEEN ? AND ?";
            
            $params = [$fromDate, $toDate];
            
            if ($classId) {
                $sql .= " AND s.class_id = ?";
                $params[] = $classId;
            }
            
            $sql .= " ORDER BY sf.due_date DESC";
            
            $feeData = $this->db->query($sql, $params);
            
            $headers = [
                'Roll Number', 'Student Name', 'Class', 'Fee Type', 'Amount',
                'Paid Amount', 'Status', 'Due Date', 'Payment Date', 'Payment Method'
            ];
            
            $data = [];
            foreach ($feeData as $fee) {
                $data[] = [
                    $fee['roll_number'],
                    $fee['student_name'],
                    $fee['class_name'],
                    $fee['fee_type'],
                    Helper::formatCurrency($fee['amount']),
                    Helper::formatCurrency($fee['paid_amount']),
                    ucfirst($fee['payment_status']),
                    Helper::formatDate($fee['due_date']),
                    Helper::formatDate($fee['payment_date']),
                    ucfirst($fee['payment_method'] ?: '')
                ];
            }
            
            Helper::logActivity("Fee report exported (" . count($feeData) . " records)");
            CsvExport::download('fee_report_' . date('Y-m-d') . '.csv', $headers, $data);
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Export failed: ' . $e->getMessage();
            Helper::logActivity("Fee export failed: " . $e->getMessage(), 'error');
            $this->redirect('/fees/report');
        }
    }
    
    private function sendPaymentConfirmation($feeId, $amount) {
        try {
            $fee = $this->db->query(
                "SELECT sf.*, ft.name as fee_type_name, s.roll_number, u.name as student_name,
                        s.parent_name, s.parent_email
                 FROM student_fees sf
                 JOIN fee_types ft ON sf.fee_type_id = ft.id
                 JOIN students s ON sf.student_id = s.id
                 JOIN users u ON s.user_id = u.id
                 WHERE sf.id = ?",
                [$feeId]
            );
            
            if (!empty($fee) && $fee[0]['parent_email'] && Helper::isValidEmail($fee['parent_email'])) {
                $feeData = $fee;
                
                $subject = "Payment Confirmation - " . ($_SESSION['CLIENT_NAME'] ?? 'Institute');
                $body = "
                    <h3>Payment Received Successfully</h3>
                    <p>Dear {$feeData['parent_name']},</p>
                    <p>We have successfully received your payment. Here are the details:</p>
                    
                    <table border='1' style='border-collapse: collapse; margin: 20px 0;'>
                        <tr style='background-color: #f8f9fa;'>
                            <th style='padding: 10px;'>Payment Details</th>
                            <th style='padding: 10px;'>Information</th>
                        </tr>
                        <tr>
                            <td style='padding: 10px;'>Student Name</td>
                            <td style='padding: 10px;'>{$feeData['student_name']}</td>
                        </tr>
                        <tr>
                            <td style='padding: 10px;'>Roll Number</td>
                            <td style='padding: 10px;'>{$feeData['roll_number']}</td>
                        </tr>
                        <tr>
                            <td style='padding: 10px;'>Fee Type</td>
                            <td style='padding: 10px;'>{$feeData['fee_type_name']}</td>
                        </tr>
                        <tr>
                            <td style='padding: 10px;'>Amount Paid</td>
                            <td style='padding: 10px;'>" . Helper::formatCurrency($amount) . "</td>
                        </tr>
                        <tr>
                            <td style='padding: 10px;'>Payment Date</td>
                            <td style='padding: 10px;'>" . Helper::formatDate(date('Y-m-d')) . "</td>
                        </tr>
                        <tr>
                            <td style='padding: 10px;'>Payment Method</td>
                            <td style='padding: 10px;'>" . ucfirst($feeData['payment_method']) . "</td>
                        </tr>
                    </table>
                    
                    <p>Thank you for your payment. A receipt is available in the parent portal.</p>
                    
                    <p>Best regards,<br>
                    " . ($_SESSION['CLIENT_NAME'] ?? 'Institute Management') . "</p>
                ";
                
                Helper::sendMail($feeData['parent_email'], $subject, $body);
            }
            
        } catch (\Exception $e) {
            Helper::logActivity("Failed to send payment confirmation: " . $e->getMessage(), 'error');
        }
    }
}
