<?php
namespace App\Models;

use Core\Model;

class Book extends Model {
    protected $table = 'books';
    
    public function getAllWithAvailability() {
        $sql = "SELECT b.*, 
                       (b.total_copies - COALESCE(issued.count, 0)) as available_now,
                       COALESCE(issued.count, 0) as currently_issued
                FROM books b
                LEFT JOIN (
                    SELECT book_id, COUNT(*) as count 
                    FROM book_issues 
                    WHERE status = 'issued' 
                    GROUP BY book_id
                ) issued ON b.id = issued.book_id
                ORDER BY b.title";
        
        return $this->query($sql);
    }
    
    public function search($query) {
        $sql = "SELECT b.*, 
                       (b.total_copies - COALESCE(issued.count, 0)) as available_now
                FROM books b
                LEFT JOIN (
                    SELECT book_id, COUNT(*) as count 
                    FROM book_issues 
                    WHERE status = 'issued' 
                    GROUP BY book_id
                ) issued ON b.id = issued.book_id
                WHERE (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ? OR b.category LIKE ?)
                ORDER BY b.title";
        
        $searchTerm = "%$query%";
        return $this->query($sql, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    }
    
    public function getByCategory($category) {
        $sql = "SELECT b.*, 
                       (b.total_copies - COALESCE(issued.count, 0)) as available_now
                FROM books b
                LEFT JOIN (
                    SELECT book_id, COUNT(*) as count 
                    FROM book_issues 
                    WHERE status = 'issued' 
                    GROUP BY book_id
                ) issued ON b.id = issued.book_id
                WHERE b.category = ?
                ORDER BY b.title";
        
        return $this->query($sql, [$category]);
    }
    
    public function issueBook($bookId, $studentId, $issuedBy, $daysLimit = 15) {
        try {
            $this->db->beginTransaction();
            
            // Check if book is available
            $book = $this->find($bookId);
            if (!$book || $book['available_copies'] <= 0) {
                throw new \Exception("Book not available");
            }
            
            // Check if student already has this book
            $existingIssue = $this->query(
                "SELECT * FROM book_issues WHERE book_id = ? AND student_id = ? AND status = 'issued'",
                [$bookId, $studentId]
            );
            
            if (!empty($existingIssue)) {
                throw new \Exception("Student already has this book issued");
            }
            
            // Create issue record
            $issueDate = date('Y-m-d');
            $dueDate = date('Y-m-d', strtotime("+$daysLimit days"));
            
            $this->execute(
                "INSERT INTO book_issues (book_id, student_id, issue_date, due_date, issued_by, status) VALUES (?, ?, ?, ?, ?, 'issued')",
                [$bookId, $studentId, $issueDate, $dueDate, $issuedBy]
            );
            
            // Update available copies
            $this->update($bookId, ['available_copies' => $book['available_copies'] - 1]);
            
            $this->db->commit();
            return true;
            
        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    public function returnBook($issueId, $returnedTo, $fineAmount = 0) {
        try {
            $this->db->beginTransaction();
            
            // Get issue details
            $issue = $this->query("SELECT * FROM book_issues WHERE id = ?", [$issueId]);
            if (empty($issue)) {
                throw new \Exception("Issue record not found");
            }
            
            $issue = $issue[0];
            
            // Update issue record
            $this->execute(
                "UPDATE book_issues SET return_date = ?, returned_to = ?, fine_amount = ?, status = 'returned' WHERE id = ?",
                [date('Y-m-d'), $returnedTo, $fineAmount, $issueId]
            );
            
            // Update available copies
            $book = $this->find($issue['book_id']);
            $this->update($issue['book_id'], ['available_copies' => $book['available_copies'] + 1]);
            
            $this->db->commit();
            return true;
            
        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    public function getIssuedBooks() {
        $sql = "SELECT bi.*, b.title, b.author, b.isbn, s.roll_number, u.name as student_name,
                       DATEDIFF(CURDATE(), bi.due_date) as days_overdue,
                       CASE WHEN bi.due_date < CURDATE() THEN 1 ELSE 0 END as is_overdue
                FROM book_issues bi
                JOIN books b ON bi.book_id = b.id
                JOIN students s ON bi.student_id = s.id
                JOIN users u ON s.user_id = u.id
                WHERE bi.status = 'issued'
                ORDER BY bi.due_date ASC";
        
        return $this->query($sql);
    }
    
    public function getOverdueBooks() {
        $sql = "SELECT bi.*, b.title, b.author, s.roll_number, u.name as student_name,
                       DATEDIFF(CURDATE(), bi.due_date) as days_overdue
                FROM book_issues bi
                JOIN books b ON bi.book_id = b.id
                JOIN students s ON bi.student_id = s.id
                JOIN users u ON s.user_id = u.id
                WHERE bi.status = 'issued' AND bi.due_date < CURDATE()
                ORDER BY bi.due_date ASC";
        
        return $this->query($sql);
    }
    
    public function getStudentIssues($studentId) {
        $sql = "SELECT bi.*, b.title, b.author, b.isbn
                FROM book_issues bi
                JOIN books b ON bi.book_id = b.id
                WHERE bi.student_id = ?
                ORDER BY bi.issue_date DESC";
        
        return $this->query($sql, [$studentId]);
    }
    
    public function getBookHistory($bookId) {
        $sql = "SELECT bi.*, s.roll_number, u.name as student_name,
                       iu.name as issued_by_name, ru.name as returned_to_name
                FROM book_issues bi
                JOIN students s ON bi.student_id = s.id
                JOIN users u ON s.user_id = u.id
                LEFT JOIN users iu ON bi.issued_by = iu.id
                LEFT JOIN users ru ON bi.returned_to = ru.id
                WHERE bi.book_id = ?
                ORDER BY bi.issue_date DESC";
        
        return $this->query($sql, [$bookId]);
    }
    
    public function getCategories() {
        $sql = "SELECT DISTINCT category FROM books WHERE category IS NOT NULL ORDER BY category";
        return $this->query($sql);
    }
    
    public function getLibraryStats() {
        $sql = "SELECT 
                    COUNT(*) as total_books,
                    SUM(total_copies) as total_copies,
                    SUM(available_copies) as available_copies,
                    (SUM(total_copies) - SUM(available_copies)) as issued_copies,
                    COUNT(DISTINCT category) as total_categories
                FROM books";
        
        $result = $this->query($sql);
        return $result[0] ?? null;
    }
}
