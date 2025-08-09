-- IT Sahayata Tenant Database Schema (Complete & Updated)
-- This schema is imported for each client's individual database

SET FOREIGN_KEY_CHECKS = 0;

-- Drop existing tables if they exist
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS library_issues;
DROP TABLE IF EXISTS library_books;
DROP TABLE IF EXISTS fee_payments;
DROP TABLE IF EXISTS student_fees;
DROP TABLE IF EXISTS fee_types;
DROP TABLE IF EXISTS transport_routes;
DROP TABLE IF EXISTS transport_students;
DROP TABLE IF EXISTS transport_vehicles;
DROP TABLE IF EXISTS attendance;
DROP TABLE IF EXISTS results;
DROP TABLE IF EXISTS exams;
DROP TABLE IF EXISTS subject_teachers;
DROP TABLE IF EXISTS subjects;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS teachers;
DROP TABLE IF EXISTS classes;
DROP TABLE IF EXISTS academic_years;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS system_settings;

-- Enable foreign key checks
SET FOREIGN_KEY_CHECKS = 1;

-- Academic Years table
CREATE TABLE academic_years (
    id INT AUTO_INCREMENT PRIMARY KEY,
    year_name VARCHAR(20) NOT NULL UNIQUE,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_current BOOLEAN DEFAULT FALSE,
    status ENUM('active', 'inactive', 'archived') DEFAULT 'active',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_year_status (is_current, status),
    INDEX idx_dates (start_date, end_date)
);

-- Users table (All system users)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_type ENUM('admin', 'teacher', 'student', 'parent', 'staff') NOT NULL,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE,
    phone VARCHAR(20),
    password VARCHAR(255) NOT NULL,
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    last_login TIMESTAMP NULL,
    login_attempts INT DEFAULT 0,
    locked_until TIMESTAMP NULL,
    profile_photo VARCHAR(255),
    two_factor_enabled BOOLEAN DEFAULT FALSE,
    email_verified BOOLEAN DEFAULT FALSE,
    phone_verified BOOLEAN DEFAULT FALSE,
    preferences JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_type_status (user_type, status),
    INDEX idx_email (email),
    INDEX idx_phone (phone)
);

-- Classes table
CREATE TABLE classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    section VARCHAR(10) DEFAULT 'A',
    class_teacher_id INT,
    academic_year_id INT,
    capacity INT DEFAULT 50,
    room_number VARCHAR(20),
    floor VARCHAR(20),
    building VARCHAR(50),
    status ENUM('active', 'inactive', 'archived') DEFAULT 'active',
    class_type ENUM('regular', 'special', 'remedial') DEFAULT 'regular',
    start_time TIME,
    end_time TIME,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (class_teacher_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE SET NULL,
    UNIQUE KEY unique_class_section_year (name, section, academic_year_id),
    INDEX idx_teacher (class_teacher_id),
    INDEX idx_status (status)
);

-- Subjects table
CREATE TABLE subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20) UNIQUE,
    class_id INT NOT NULL,
    teacher_id INT,
    credits INT DEFAULT 1,
    subject_type ENUM('core', 'elective', 'practical', 'activity') DEFAULT 'core',
    passing_marks INT DEFAULT 35,
    full_marks INT DEFAULT 100,
    is_practical BOOLEAN DEFAULT FALSE,
    syllabus TEXT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_class (class_id),
    INDEX idx_teacher (teacher_id),
    INDEX idx_type (subject_type)
);

-- Students table
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    roll_number VARCHAR(50) NOT NULL,
    admission_number VARCHAR(50) UNIQUE,
    class_id INT NOT NULL,
    admission_date DATE NOT NULL,
    date_of_birth DATE,
    gender ENUM('male', 'female', 'other'),
    blood_group VARCHAR(5),
    religion VARCHAR(50),
    caste VARCHAR(50),
    category ENUM('general', 'obc', 'sc', 'st', 'other'),
    nationality VARCHAR(50) DEFAULT 'Indian',
    mother_tongue VARCHAR(50),
    
    -- Address Information
    current_address TEXT,
    permanent_address TEXT,
    city VARCHAR(100),
    state VARCHAR(100),
    pincode VARCHAR(10),
    country VARCHAR(50) DEFAULT 'India',
    
    -- Parent/Guardian Information
    father_name VARCHAR(255),
    father_phone VARCHAR(20),
    father_email VARCHAR(255),
    father_occupation VARCHAR(100),
    mother_name VARCHAR(255),
    mother_phone VARCHAR(20),
    mother_email VARCHAR(255),
    mother_occupation VARCHAR(100),
    guardian_name VARCHAR(255),
    guardian_phone VARCHAR(20) NOT NULL,
    guardian_email VARCHAR(255),
    guardian_relation VARCHAR(50),
    
    -- Emergency Contact
    emergency_contact_name VARCHAR(255),
    emergency_contact_phone VARCHAR(20),
    emergency_contact_relation VARCHAR(50),
    
    -- Health Information
    medical_conditions TEXT,
    allergies TEXT,
    medications TEXT,
    doctor_name VARCHAR(255),
    doctor_phone VARCHAR(20),
    
    -- Transport Information
    transport_required BOOLEAN DEFAULT FALSE,
    route_id INT NULL,
    pickup_point VARCHAR(255),
    
    -- Other Information
    hostel_required BOOLEAN DEFAULT FALSE,
    previous_school VARCHAR(255),
    transfer_certificate_number VARCHAR(100),
    special_needs TEXT,
    hobbies TEXT,
    achievements TEXT,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_roll_class (roll_number, class_id),
    UNIQUE KEY unique_admission (admission_number),
    INDEX idx_class (class_id),
    INDEX idx_admission_date (admission_date),
    INDEX idx_guardian_phone (guardian_phone)
);

-- Teachers table
CREATE TABLE teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    employee_id VARCHAR(50) UNIQUE,
    qualification VARCHAR(255),
    specialization VARCHAR(255),
    experience_years INT DEFAULT 0,
    date_of_joining DATE,
    date_of_birth DATE,
    gender ENUM('male', 'female', 'other'),
    blood_group VARCHAR(5),
    marital_status ENUM('single', 'married', 'divorced', 'widowed'),
    
    -- Contact Information
    personal_email VARCHAR(255),
    alternate_phone VARCHAR(20),
    current_address TEXT,
    permanent_address TEXT,
    city VARCHAR(100),
    state VARCHAR(100),
    pincode VARCHAR(10),
    
    -- Emergency Contact
    emergency_contact_name VARCHAR(255),
    emergency_contact_phone VARCHAR(20),
    emergency_contact_relation VARCHAR(50),
    
    -- Professional Information
    department VARCHAR(100),
    designation VARCHAR(100),
    employment_type ENUM('permanent', 'temporary', 'contract', 'part_time') DEFAULT 'permanent',
    salary DECIMAL(10,2),
    bank_account_number VARCHAR(50),
    bank_name VARCHAR(100),
    ifsc_code VARCHAR(20),
    pan_number VARCHAR(20),
    aadhar_number VARCHAR(20),
    
    -- Documents
    resume_file VARCHAR(255),
    photo_file VARCHAR(255),
    id_proof_file VARCHAR(255),
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_employee_id (employee_id),
    INDEX idx_department (department),
    INDEX idx_employment_type (employment_type),
    INDEX idx_joining_date (date_of_joining)
);

-- Subject Teachers (Many-to-Many relationship)
CREATE TABLE subject_teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_id INT NOT NULL,
    teacher_id INT NOT NULL,
    academic_year_id INT NOT NULL,
    is_primary BOOLEAN DEFAULT TRUE,
    assigned_date DATE DEFAULT (CURRENT_DATE),
    
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE CASCADE,
    UNIQUE KEY unique_subject_teacher_year (subject_id, teacher_id, academic_year_id),
    INDEX idx_teacher_year (teacher_id, academic_year_id)
);

-- Exams table
CREATE TABLE exams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    exam_type ENUM('unit_test', 'mid_term', 'final', 'weekly_test', 'assignment', 'practical', 'project', 'oral') NOT NULL,
    class_id INT NOT NULL,
    subject_id INT NOT NULL,
    academic_year_id INT NOT NULL,
    total_marks INT NOT NULL,
    passing_marks INT DEFAULT 35,
    exam_date DATE NOT NULL,
    exam_time TIME,
    duration_minutes INT DEFAULT 180,
    instructions TEXT,
    syllabus_covered TEXT,
    is_online BOOLEAN DEFAULT FALSE,
    status ENUM('scheduled', 'ongoing', 'completed', 'cancelled', 'postponed') DEFAULT 'scheduled',
    room_number VARCHAR(50),
    invigilator_id INT,
    result_published BOOLEAN DEFAULT FALSE,
    result_published_at TIMESTAMP NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE CASCADE,
    FOREIGN KEY (invigilator_id) REFERENCES teachers(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_class_subject (class_id, subject_id),
    INDEX idx_exam_date (exam_date),
    INDEX idx_status (status)
);

-- Results table (Fixed - no GENERATED columns)
CREATE TABLE results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    student_id INT NOT NULL,
    marks_obtained DECIMAL(5,2) NOT NULL,
    percentage DECIMAL(5,2) DEFAULT NULL, -- Calculated in application
    grade VARCHAR(5),
    grade_points DECIMAL(3,2),
    rank_in_class INT,
    rank_in_subject INT,
    is_absent BOOLEAN DEFAULT FALSE,
    is_published BOOLEAN DEFAULT FALSE,
    published_at TIMESTAMP NULL,
    remarks TEXT,
    checked_by INT,
    checked_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (checked_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_exam_student (exam_id, student_id),
    INDEX idx_student_published (student_id, is_published),
    INDEX idx_exam_published (exam_id, is_published)
);

-- Attendance table
CREATE TABLE attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    class_id INT NOT NULL,
    subject_id INT NULL,
    attendance_date DATE NOT NULL,
    session ENUM('full_day', 'first_half', 'second_half', 'period_wise') DEFAULT 'full_day',
    period_number INT NULL,
    status ENUM('present', 'absent', 'late', 'half_day', 'sick', 'leave') NOT NULL,
    check_in_time TIME NULL,
    check_out_time TIME NULL,
    remarks TEXT,
    marked_by INT NOT NULL,
    location VARCHAR(100),
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (marked_by) REFERENCES users(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_student_date_session (student_id, attendance_date, session, period_number),
    INDEX idx_date_class (attendance_date, class_id),
    INDEX idx_student_date (student_id, attendance_date),
    INDEX idx_status (status)
);

-- Fee Types table
CREATE TABLE fee_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    amount DECIMAL(10,2) NOT NULL,
    frequency ENUM('monthly', 'quarterly', 'half_yearly', 'yearly', 'one_time') DEFAULT 'monthly',
    due_day INT DEFAULT 10, -- Day of month when fee is due
    is_mandatory BOOLEAN DEFAULT TRUE,
    is_refundable BOOLEAN DEFAULT FALSE,
    applicable_classes JSON, -- Store class IDs as JSON array
    late_fee_amount DECIMAL(10,2) DEFAULT 0,
    late_fee_days INT DEFAULT 30,
    academic_year_id INT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE SET NULL,
    INDEX idx_frequency (frequency),
    INDEX idx_mandatory (is_mandatory),
    INDEX idx_status (status)
);

-- Student Fees table
CREATE TABLE student_fees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    fee_type_id INT NOT NULL,
    academic_year_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    discount_amount DECIMAL(10,2) DEFAULT 0,
    discount_reason VARCHAR(255),
    due_date DATE NOT NULL,
    paid_amount DECIMAL(10,2) DEFAULT 0,
    late_fee DECIMAL(10,2) DEFAULT 0,
    adjustment_amount DECIMAL(10,2) DEFAULT 0,
    adjustment_reason VARCHAR(255),
    payment_status ENUM('pending', 'partial', 'paid', 'overdue', 'waived') DEFAULT 'pending',
    waived_by INT NULL,
    waived_reason TEXT,
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (fee_type_id) REFERENCES fee_types(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE CASCADE,
    FOREIGN KEY (waived_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_student_fee_year (student_id, fee_type_id, academic_year_id),
    INDEX idx_status_due (payment_status, due_date),
    INDEX idx_student_year (student_id, academic_year_id)
);

-- Fee Payments table
CREATE TABLE fee_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_fee_id INT NOT NULL,
    amount_paid DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash', 'card', 'online', 'bank_transfer', 'cheque', 'dd', 'upi') NOT NULL,
    transaction_id VARCHAR(255),
    reference_number VARCHAR(255),
    payment_date DATE NOT NULL,
    payment_time TIME DEFAULT (CURRENT_TIME),
    received_by INT NOT NULL,
    receipt_number VARCHAR(100) UNIQUE,
    bank_name VARCHAR(100),
    cheque_number VARCHAR(50),
    cheque_date DATE NULL,
    online_gateway VARCHAR(50),
    gateway_response JSON,
    status ENUM('success', 'pending', 'failed', 'cancelled', 'refunded') DEFAULT 'success',
    remarks TEXT,
    printed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_fee_id) REFERENCES student_fees(id) ON DELETE CASCADE,
    FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_receipt (receipt_number),
    INDEX idx_payment_date (payment_date),
    INDEX idx_method_status (payment_method, status),
    INDEX idx_transaction (transaction_id)
);

-- Transport Vehicles table
CREATE TABLE transport_vehicles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_number VARCHAR(20) UNIQUE NOT NULL,
    vehicle_type ENUM('bus', 'van', 'car', 'auto') DEFAULT 'bus',
    capacity INT NOT NULL,
    driver_name VARCHAR(255) NOT NULL,
    driver_phone VARCHAR(20) NOT NULL,
    driver_license VARCHAR(50),
    conductor_name VARCHAR(255),
    conductor_phone VARCHAR(20),
    insurance_number VARCHAR(100),
    insurance_expiry DATE,
    pollution_certificate VARCHAR(100),
    pollution_expiry DATE,
    fitness_certificate VARCHAR(100),
    fitness_expiry DATE,
    status ENUM('active', 'maintenance', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_status (status),
    INDEX idx_driver_phone (driver_phone)
);

-- Transport Routes table
CREATE TABLE transport_routes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    route_name VARCHAR(100) NOT NULL,
    route_code VARCHAR(20) UNIQUE,
    vehicle_id INT,
    start_point VARCHAR(255),
    end_point VARCHAR(255),
    total_distance DECIMAL(5,2),
    estimated_time INT, -- in minutes
    monthly_fee DECIMAL(10,2),
    stops JSON, -- Array of stop objects with name, time, coordinates
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (vehicle_id) REFERENCES transport_vehicles(id) ON DELETE SET NULL,
    UNIQUE KEY unique_route_code (route_code),
    INDEX idx_status (status)
);

-- Transport Students (Many-to-Many)
CREATE TABLE transport_students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    route_id INT NOT NULL,
    pickup_stop VARCHAR(255),
    drop_stop VARCHAR(255),
    monthly_fee DECIMAL(10,2),
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    start_date DATE DEFAULT (CURRENT_DATE),
    end_date DATE NULL,
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (route_id) REFERENCES transport_routes(id) ON DELETE CASCADE,
    UNIQUE KEY unique_student_route (student_id, route_id),
    INDEX idx_route_status (route_id, status)
);

-- Library Books table
CREATE TABLE library_books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    isbn VARCHAR(20),
    isbn13 VARCHAR(20),
    publisher VARCHAR(255),
    publication_year YEAR,
    edition VARCHAR(50),
    language VARCHAR(50) DEFAULT 'English',
    category VARCHAR(100),
    sub_category VARCHAR(100),
    total_copies INT DEFAULT 1,
    available_copies INT DEFAULT 1,
    shelf_location VARCHAR(100),
    rack_number VARCHAR(50),
    book_condition ENUM('new', 'good', 'fair', 'poor', 'damaged') DEFAULT 'good',
    purchase_date DATE,
    purchase_price DECIMAL(8,2),
    vendor VARCHAR(255),
    description TEXT,
    cover_image VARCHAR(255),
    status ENUM('active', 'inactive', 'lost', 'damaged') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_title (title),
    INDEX idx_author (author),
    INDEX idx_isbn (isbn),
    INDEX idx_category (category),
    INDEX idx_status (status),
    INDEX idx_available (available_copies)
);

-- Library Issues table
CREATE TABLE library_issues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    student_id INT NOT NULL,
    issue_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE NULL,
    return_condition ENUM('good', 'fair', 'poor', 'damaged') NULL,
    fine_amount DECIMAL(8,2) DEFAULT 0,
    fine_paid BOOLEAN DEFAULT FALSE,
    fine_waived BOOLEAN DEFAULT FALSE,
    fine_waived_by INT NULL,
    status ENUM('issued', 'returned', 'overdue', 'lost') DEFAULT 'issued',
    issued_by INT NOT NULL,
    returned_to INT NULL,
    renewal_count INT DEFAULT 0,
    max_renewals INT DEFAULT 2,
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (book_id) REFERENCES library_books(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (returned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (fine_waived_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_student_status (student_id, status),
    INDEX idx_due_date (due_date),
    INDEX idx_status (status),
    INDEX idx_book_status (book_id, status)
);

-- Notifications table
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    notification_type ENUM('general', 'academic', 'fee', 'event', 'urgent', 'holiday', 'exam', 'result') DEFAULT 'general',
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    target_audience ENUM('all', 'students', 'teachers', 'parents', 'staff', 'specific_class', 'specific_users') DEFAULT 'all',
    target_class_id INT NULL,
    target_users JSON, -- Array of user IDs for specific targeting
    delivery_methods JSON, -- Array: ['app', 'email', 'sms', 'push']
    scheduled_at TIMESTAMP NULL,
    expires_at TIMESTAMP NULL,
    status ENUM('draft', 'scheduled', 'sent', 'failed', 'cancelled') DEFAULT 'draft',
    sent_at TIMESTAMP NULL,
    read_count INT DEFAULT 0,
    total_recipients INT DEFAULT 0,
    attachment_file VARCHAR(255),
    is_pinned BOOLEAN DEFAULT FALSE,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (target_class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_type_status (notification_type, status),
    INDEX idx_audience (target_audience),
    INDEX idx_scheduled (scheduled_at),
    INDEX idx_priority (priority)
);

-- System Settings table (Tenant-specific settings)
CREATE TABLE system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    setting_type ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
    description TEXT,
    updated_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_key (setting_key)
);

-- Insert default academic year
INSERT INTO academic_years (year_name, start_date, end_date, is_current, description) VALUES 
('2024-25', '2024-04-01', '2025-03-31', TRUE, 'Academic Year 2024-2025'),
('2025-26', '2025-04-01', '2026-03-31', FALSE, 'Academic Year 2025-2026');

-- Insert default fee types
INSERT INTO fee_types (name, description, amount, frequency, is_mandatory, academic_year_id) VALUES 
('Tuition Fee', 'Monthly tuition charges', 5000.00, 'monthly', TRUE, 1),
('Development Fee', 'Annual development charges', 10000.00, 'yearly', TRUE, 1),
('Transport Fee', 'School bus service charges', 1500.00, 'monthly', FALSE, 1),
('Library Fee', 'Annual library membership', 500.00, 'yearly', FALSE, 1),
('Computer Lab Fee', 'Computer lab usage charges', 1000.00, 'quarterly', FALSE, 1),
('Sports Fee', 'Sports and physical education', 800.00, 'yearly', FALSE, 1),
('Activity Fee', 'Cultural and extracurricular activities', 1000.00, 'quarterly', FALSE, 1),
('Examination Fee', 'Exam and result processing charges', 2000.00, 'half_yearly', TRUE, 1);

-- Insert default system settings
INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
('institute_name', 'Demo Institute', 'string', 'Name of the institute'),
('institute_address', '', 'string', 'Complete address of institute'),
('institute_phone', '', 'string', 'Primary contact number'),
('institute_email', '', 'string', 'Primary email address'),
('institute_website', '', 'string', 'Institute website URL'),
('academic_year_start_month', '4', 'number', 'Month when academic year starts (1-12)'),
('default_attendance_marking_time', '09:00', 'string', 'Default time for attendance marking'),
('late_arrival_time', '09:30', 'string', 'Time after which student is marked late'),
('working_days', '["monday","tuesday","wednesday","thursday","friday","saturday"]', 'json', 'Working days of the week'),
('class_duration_minutes', '45', 'number', 'Duration of each class period in minutes'),
('break_duration_minutes', '15', 'number', 'Duration of break between classes'),
('library_max_books_per_student', '3', 'number', 'Maximum books a student can issue'),
('library_default_issue_days', '14', 'number', 'Default number of days for book issue'),
('library_fine_per_day', '2.00', 'number', 'Fine amount per day for overdue books'),
('result_grade_a_plus', '90', 'number', 'Minimum percentage for A+ grade'),
('result_grade_a', '80', 'number', 'Minimum percentage for A grade'),
('result_grade_b_plus', '70', 'number', 'Minimum percentage for B+ grade'),
('result_grade_b', '60', 'number', 'Minimum percentage for B grade'),
('result_grade_c_plus', '50', 'number', 'Minimum percentage for C+ grade'),
('result_grade_c', '40', 'number', 'Minimum percentage for C grade'),
('result_passing_percentage', '35', 'number', 'Minimum percentage required to pass'),
('fee_late_fine_per_day', '10.00', 'number', 'Late fee charged per day after due date'),
('fee_grace_period_days', '7', 'number', 'Grace period days before applying late fee'),
('notification_auto_delete_days', '30', 'number', 'Days after which old notifications are deleted'),
('backup_retention_days', '30', 'number', 'Days to keep automatic backups');

-- Enable foreign key checks
SET FOREIGN_KEY_CHECKS = 1;
