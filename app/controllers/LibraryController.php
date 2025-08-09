<?php
namespace App\Controllers;

use Core\Controller;
use Core\Helper;
use Core\CsvExport;
use App\Models\Book;
use App\Models\Student;

class LibraryController extends Controller {
    
    public function index() {
        $this->redirect('/library/books');
    }
    
    public function books() {
        $search = $this->input('search');
        $category = $this->input('category');
        
        $bookModel = new Book();
        
        if ($search) {
            $books = $bookModel->search($search);
        } elseif ($category) {
            $books = $bookModel->getByCategory($category);
        } else {
            $books = $bookModel->getAllWithAvailability();
        }
        
        $categories = $bookModel->getCategories();
        
        $this->view('library/books', [
            'title' => 'Library Books',
            'books' => $books,
            'categories' => $categories,
            'search' => $search,
            'selected_category' => $category
        ]);
    }
    
    public function createBook() {
        if ($this->isPost()) {
            $bookData = [
                'title' => Helper::sanitize($this->input('title')),
                'author' => Helper::sanitize($this->input('author')),
                'isbn' => Helper::sanitize($this->input('isbn')),
                'category' => Helper::sanitize($this->input('category')),
                'publisher' => Helper::sanitize($this->input('publisher')),
                'publication_year' => $this->input('publication_year'),
                'pages' => $this->input('pages'),
                'language' => Helper::sanitize($this->input('language', 'English')),
                'price' => $this->input('price'),
                'total_copies' => $this->input('total_copies', 1),
                'available_copies' => $this->input('total_copies', 1),
                'shelf_location' => Helper::sanitize($this->input('shelf_location')),
                'description' => Helper::sanitize($this->input('description'))
            ];
            
            $errors = $this->validate($bookData, [
                'title' => 'required',
                'author' => 'required',
                'category' => 'required',
                'total_copies' => 'required|numeric'
            ]);
            
            // Check for duplicate ISBN
            if ($bookData['isbn']) {
                $bookModel = new Book();
                $existing = $bookModel->first('isbn', '=', $bookData['isbn']);
                if ($existing) {
                    $errors['isbn'] = 'Book with this ISBN already exists';
                }
            }
            
            if (empty($errors)) {
                try {
                    $bookModel = new Book();
                    $bookId = $bookModel->create($bookData);
                    
                    $_SESSION['success'] = 'Book added successfully';
                    Helper::logActivity("New book added: {$bookData['title']} by {$bookData['author']}");
                    
                    $this->redirect('/library/books');
                    
                } catch (\Exception $e) {
                    $_SESSION['error'] = 'Failed to add book: ' . $e->getMessage();
                }
            } else {
                $_SESSION['errors'] = $errors;
                $_SESSION['old_data'] = $bookData;
            }
        }
        
        $this->view('library/add-book', [
            'title' => 'Add New Book'
        ]);
    }
    
    public function editBook($id) {
        $bookModel = new Book();
        $book = $bookModel->find($id);
        
        if (!$book) {
            $_SESSION['error'] = 'Book not found';
            $this->redirect('/library/books');
        }
        
        if ($this->isPost()) {
            $bookData = [
                'title' => Helper::sanitize($this->input('title')),
                'author' => Helper::sanitize($this->input('author')),
                'isbn' => Helper::sanitize($this->input('isbn')),
                'category' => Helper::sanitize($this->input('category')),
                'publisher' => Helper::sanitize($this->input('publisher')),
                'publication_year' => $this->input('publication_year'),
                'pages' => $this->input('pages'),
                'language' => Helper::sanitize($this->input('language')),
                'price' => $this->input('price'),
                'total_copies' => $this->input('total_copies'),
                'shelf_location' => Helper::sanitize($this->input('shelf_location')),
                'description' => Helper::sanitize($this->input('description'))
            ];
            
            // Update available copies based on change in total copies
            $copyDifference = $bookData['total_copies'] - $book['total_copies'];
            $bookData['available_copies'] = $book['available_copies'] + $copyDifference;
            
            $errors = $this->validate($bookData, [
                'title' => 'required',
                'author' => 'required',
                'category' => 'required'
            ]);
            
            if (empty($errors)) {
                try {
                    $bookModel->update($id, $bookData);
                    
                    $_SESSION['success'] = 'Book updated successfully';
                    Helper::logActivity("Book updated: {$bookData['title']} (ID: $id)");
                    
                    $this->redirect('/library/books');
                    
                } catch (\Exception $e) {
                    $_SESSION['error'] = 'Failed to update book: ' . $e->getMessage();
                }
            } else {
                $_SESSION['errors'] = $errors;
            }
        }
        
        $this->view('library/edit-book', [
            'title' => 'Edit Book',
            'book' => $book
        ]);
    }
    
    public function issue() {
        if ($this->isPost()) {
            $bookId = $this->input('book_id');
            $studentId = $this->input('student_id');
            $daysLimit = $this->input('days_limit', 15);
            
            $errors = $this->validate([
                'book_id' => $bookId,
                'student_id' => $studentId
            ], [
                'book_id' => 'required',
                'student_id' => 'required'
            ]);
            
            if (empty($errors)) {
                try {
                    $bookModel = new Book();
                    
                    if ($bookModel->issueBook($bookId, $studentId, $_SESSION['user_id'], $daysLimit)) {
                        $_SESSION['success'] = 'Book issued successfully';
                        Helper::logActivity("Book issued: Book ID $bookId to Student ID $studentId");
                    } else {
                        $_SESSION['error'] = 'Failed to issue book. Book may not be available.';
                    }
                    
                } catch (\Exception $e) {
                    $_SESSION['error'] = 'Failed to issue book: ' . $e->getMessage();
                }
            } else {
                $_SESSION['errors'] = $errors;
            }
            
            $this->redirect('/library/issue');
        }
        
        $bookModel = new Book();
        $books = $bookModel->query("SELECT * FROM books WHERE available_copies > 0 ORDER BY title");
        
        $studentModel = new Student();
        $students = $studentModel->getAllWithDetails();
        
        $this->view('library/issue', [
            'title' => 'Issue Book',
            'books' => $books,
            'students' => $students
        ]);
    }
    
    public function return() {
        $bookModel = new Book();
        $issuedBooks = $bookModel->getIssuedBooks();
        
        $this->view('library/return', [
            'title' => 'Return Books',
            'issued_books' => $issuedBooks
        ]);
    }
    
    public function returnBook($issueId) {
        if ($this->isPost()) {
            $fineAmount = $this->input('fine_amount', 0);
            
            try {
                $bookModel = new Book();
                
                if ($bookModel->returnBook($issueId, $_SESSION['user_id'], $fineAmount)) {
                    $_SESSION['success'] = 'Book returned successfully';
                    Helper::logActivity("Book returned: Issue ID $issueId" . ($fineAmount > 0 ? " with fine ₹$fineAmount" : ""));
                } else {
                    $_SESSION['error'] = 'Failed to return book';
                }
                
            } catch (\Exception $e) {
                $_SESSION['error'] = 'Failed to return book: ' . $e->getMessage();
            }
        }
        
        $this->redirect('/library/return');
    }
    
    public function issuedBooks() {
        $bookModel = new Book();
        $issuedBooks = $bookModel->getIssuedBooks();
        
        $this->view('library/issued', [
            'title' => 'Currently Issued Books',
            'issued_books' => $issuedBooks
        ]);
    }
    
    public function overdueBooks() {
        $bookModel = new Book();
        $overdueBooks = $bookModel->getOverdueBooks();
        
        $this->view('library/overdue', [
            'title' => 'Overdue Books',
            'overdue_books' => $overdueBooks
        ]);
    }
    
    public function reports() {
        $bookModel = new Book();
        $stats = $bookModel->getLibraryStats();
        
        // Most issued books
        $mostIssued = $this->db->query(
            "SELECT b.title, b.author, COUNT(bi.id) as issue_count
             FROM books b
             JOIN book_issues bi ON b.id = bi.book_id
             GROUP BY b.id
             ORDER BY issue_count DESC
             LIMIT 10"
        );
        
        // Monthly stats
        $monthlyStats = $this->db->query(
            "SELECT MONTH(issue_date) as month, YEAR(issue_date) as year,
                    COUNT(*) as issues, COUNT(return_date) as returns
             FROM book_issues
             WHERE issue_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
             GROUP BY YEAR(issue_date), MONTH(issue_date)
             ORDER BY year DESC, month DESC"
        );
        
        $this->view('library/reports', [
            'title' => 'Library Reports',
            'stats' => $stats,
            'most_issued' => $mostIssued,
            'monthly_stats' => $monthlyStats
        ]);
    }
    
    public function export() {
        $type = $this->input('type', 'books');
        
        try {
            $bookModel = new Book();
            
            if ($type === 'issued') {
                $data = $bookModel->getIssuedBooks();
                $headers = ['Book Title', 'Author', 'Student Name', 'Roll Number', 'Issue Date', 'Due Date', 'Days Overdue'];
                $exportData = [];
                
                foreach ($data as $item) {
                    $exportData[] = [
                        $item['title'],
                        $item['author'],
                        $item['student_name'],
                        $item['roll_number'],
                        Helper::formatDate($item['issue_date']),
                        Helper::formatDate($item['due_date']),
                        $item['days_overdue']
                    ];
                }
                
                CsvExport::download('issued_books_' . date('Y-m-d') . '.csv', $headers, $exportData);
                
            } else {
                $data = $bookModel->getAllWithAvailability();
                $headers = ['Title', 'Author', 'ISBN', 'Category', 'Publisher', 'Total Copies', 'Available', 'Currently Issued'];
                $exportData = [];
                
                foreach ($data as $book) {
                    $exportData[] = [
                        $book['title'],
                        $book['author'],
                        $book['isbn'],
                        $book['category'],
                        $book['publisher'],
                        $book['total_copies'],
                        $book['available_now'],
                        $book['currently_issued']
                    ];
                }
                
                CsvExport::download('library_books_' . date('Y-m-d') . '.csv', $headers, $exportData);
            }
            
        } catch (\Exception $e) {
            $_SESSION['error'] = 'Export failed: ' . $e->getMessage();
            $this->redirect('/library/reports');
        }
    }
}
