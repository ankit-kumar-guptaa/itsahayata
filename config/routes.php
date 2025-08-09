<?php
return [
    // Landing & Authentication
    '' => ['DashboardController', 'index'],
    'login' => ['AuthController', 'login'],
    'logout' => ['AuthController', 'logout'],
    'register' => ['AuthController', 'register'],
    'forgot-password' => ['AuthController', 'forgotPassword'],
    'reset-password' => ['AuthController', 'resetPassword'],
    
    // Dashboard
    'dashboard' => ['DashboardController', 'index'],
    'profile' => ['DashboardController', 'profile'],
    'settings' => ['DashboardController', 'settings'],
    
    // Student Management - 🚩 FIXED: view conflicts
    'students' => ['StudentController', 'index'],
    'students/create' => ['StudentController', 'create'],
    'students/edit/{id}' => ['StudentController', 'edit'],
    'students/show/{id}' => ['StudentController', 'show'], // 🚩 CHANGED from view to show
    'students/delete/{id}' => ['StudentController', 'delete'],
    'students/bulk-import' => ['StudentController', 'bulkImport'],
    'students/export' => ['StudentController', 'export'],
    'students/promote' => ['StudentController', 'promote'],
    
    // Teacher Management - 🚩 FIXED: view conflicts
    'teachers' => ['TeacherController', 'index'],
    'teachers/create' => ['TeacherController', 'create'],
    'teachers/edit/{id}' => ['TeacherController', 'edit'],
    'teachers/show/{id}' => ['TeacherController', 'show'], // 🚩 CHANGED from view to show
    'teachers/delete/{id}' => ['TeacherController', 'delete'],
    'teachers/export' => ['TeacherController', 'export'],
    'teachers/subjects/{id}' => ['TeacherController', 'subjects'],
    'teachers/assign-subjects/{id}' => ['TeacherController', 'assignSubjects'],
    
    // Class Management
    'classes' => ['ClassController', 'index'],
    'classes/create' => ['ClassController', 'create'],
    'classes/edit/{id}' => ['ClassController', 'edit'],
    'classes/delete/{id}' => ['ClassController', 'delete'],
    'classes/subjects/{id}' => ['ClassController', 'subjects'],
    'classes/students/{id}' => ['ClassController', 'students'],
    'classes/timetable/{id}' => ['ClassController', 'timetable'],
    
    // Subject Management
    'subjects' => ['SubjectController', 'index'],
    'subjects/create' => ['SubjectController', 'create'],
    'subjects/edit/{id}' => ['SubjectController', 'edit'],
    'subjects/delete/{id}' => ['SubjectController', 'delete'],
    'subjects/assign-teacher/{id}' => ['SubjectController', 'assignTeacher'],
    
    // Attendance Management
    'attendance' => ['AttendanceController', 'index'],
    'attendance/mark' => ['AttendanceController', 'mark'],
    'attendance/mark/{class_id}' => ['AttendanceController', 'markByClass'],
    'attendance/report' => ['AttendanceController', 'report'],
    'attendance/student/{id}' => ['AttendanceController', 'studentReport'],
    'attendance/class/{id}' => ['AttendanceController', 'classReport'],
    'attendance/export' => ['AttendanceController', 'export'],
    'attendance/summary' => ['AttendanceController', 'summary'],
    
    // Exam Management - 🚩 FIXED: view conflicts
    'exams' => ['ExamController', 'index'],
    'exams/create' => ['ExamController', 'create'],
    'exams/edit/{id}' => ['ExamController', 'edit'],
    'exams/show/{id}' => ['ExamController', 'show'], // 🚩 CHANGED from view to show
    'exams/delete/{id}' => ['ExamController', 'delete'],
    'exams/questions/{id}' => ['ExamController', 'questions'],
    'exams/add-question/{id}' => ['ExamController', 'addQuestion'],
    'exams/edit-question/{exam_id}/{question_id}' => ['ExamController', 'editQuestion'],
    'exams/delete-question/{exam_id}/{question_id}' => ['ExamController', 'deleteQuestion'],
    'exams/start/{id}' => ['ExamController', 'startExam'],
    'exams/take/{id}' => ['ExamController', 'takeExam'],
    'exams/submit/{id}' => ['ExamController', 'submitExam'],
    'exams/schedule' => ['ExamController', 'schedule'],
    
    // Result Management - 🚩 FIXED: view conflicts  
    'results' => ['ResultController', 'index'],
    'results/enter/{exam_id}' => ['ResultController', 'enter'],
    'results/show/{exam_id}' => ['ResultController', 'showExamResults'], // 🚩 CHANGED from view
    'results/student/{student_id}' => ['ResultController', 'studentResults'],
    'results/publish/{exam_id}' => ['ResultController', 'publish'],
    'results/unpublish/{exam_id}' => ['ResultController', 'unpublish'],
    'results/export/{exam_id}' => ['ResultController', 'export'],
    'results/rank-list/{exam_id}' => ['ResultController', 'rankList'],
    'results/statistics/{exam_id}' => ['ResultController', 'statistics'],
    'results/comparison' => ['ResultController', 'comparison'],
    
    // Fee Management
    'fees' => ['FeesController', 'index'],
    'fees/structure' => ['FeesController', 'structure'],
    'fees/create-structure' => ['FeesController', 'createStructure'],
    'fees/edit-structure/{id}' => ['FeesController', 'editStructure'],
    'fees/delete-structure/{id}' => ['FeesController', 'deleteStructure'],
    'fees/collect' => ['FeesController', 'collect'],
    'fees/collect/{id}' => ['FeesController', 'collectFee'],
    'fees/payment/{id}' => ['FeesController', 'payment'],
    'fees/receipt/{id}' => ['FeesController', 'receipt'],
    'fees/report' => ['FeesController', 'report'],
    'fees/defaulters' => ['FeesController', 'defaulters'],
    'fees/student/{id}' => ['FeesController', 'studentFees'],
    'fees/export' => ['FeesController', 'export'],
    'fees/generate/{class_id}' => ['FeesController', 'generateFees'],
    'fees/send-reminders' => ['FeesController', 'sendReminders'],
    
    // Library Management
    'library' => ['LibraryController', 'index'],
    'library/books' => ['LibraryController', 'books'],
    'library/books/create' => ['LibraryController', 'createBook'],
    'library/books/edit/{id}' => ['LibraryController', 'editBook'],
    'library/books/delete/{id}' => ['LibraryController', 'deleteBook'],
    'library/books/search' => ['LibraryController', 'searchBooks'],
    'library/issue' => ['LibraryController', 'issue'],
    'library/issue-book' => ['LibraryController', 'issueBook'],
    'library/return' => ['LibraryController', 'return'],
    'library/return-book/{id}' => ['LibraryController', 'returnBook'],
    'library/issued-books' => ['LibraryController', 'issuedBooks'],
    'library/overdue-books' => ['LibraryController', 'overdueBooks'],
    'library/reports' => ['LibraryController', 'reports'],
    'library/export' => ['LibraryController', 'export'],
    'library/fine-collection' => ['LibraryController', 'fineCollection'],
    
    // Transport Management
    'transport' => ['TransportController', 'index'],
    'transport/routes' => ['TransportController', 'routes'],
    'transport/routes/create' => ['TransportController', 'createRoute'],
    'transport/routes/edit/{id}' => ['TransportController', 'editRoute'],
    'transport/routes/delete/{id}' => ['TransportController', 'deleteRoute'],
    'transport/students' => ['TransportController', 'students'],
    'transport/assign-student' => ['TransportController', 'assignStudent'],
    'transport/remove-student/{id}' => ['TransportController', 'removeStudent'],
    'transport/vehicles' => ['TransportController', 'vehicles'],
    'transport/drivers' => ['TransportController', 'drivers'],
    'transport/reports' => ['TransportController', 'reports'],
    'transport/export' => ['TransportController', 'export'],
    
    // Reports & Analytics
    'reports' => ['ReportController', 'index'],
    'reports/attendance' => ['ReportController', 'attendance'],
    'reports/attendance/export' => ['ReportController', 'exportAttendance'],
    'reports/results' => ['ReportController', 'results'],
    'reports/results/export' => ['ReportController', 'exportResults'],
    'reports/fees' => ['ReportController', 'fees'],
    'reports/fees/export' => ['ReportController', 'exportFees'],
    'reports/academic' => ['ReportController', 'academic'],
    'reports/student-performance' => ['ReportController', 'studentPerformance'],
    'reports/class-analysis' => ['ReportController', 'classAnalysis'],
    'reports/teacher-workload' => ['ReportController', 'teacherWorkload'],
    'reports/custom' => ['ReportController', 'custom'],
    
    // Super Admin Routes
    'sa' => ['SuperAdminController', 'dashboard'],
    'sa/login' => ['SuperAdminController', 'login'],
    'sa/logout' => ['SuperAdminController', 'logout'],
    'sa/clients' => ['SuperAdminController', 'clients'],
    'sa/clients/create' => ['SuperAdminController', 'createClient'],
    'sa/clients/edit/{id}' => ['SuperAdminController', 'editClient'],
    'sa/clients/delete/{id}' => ['SuperAdminController', 'deleteClient'],
    'sa/clients/activate/{id}' => ['SuperAdminController', 'activateClient'],
    'sa/clients/deactivate/{id}' => ['SuperAdminController', 'deactivateClient'],
    'sa/clients/features/{id}' => ['SuperAdminController', 'clientFeatures'],
    'sa/features' => ['SuperAdminController', 'features'],
    'sa/system-info' => ['SuperAdminController', 'systemInfo'],
    'sa/logs' => ['SuperAdminController', 'logs'],
    'sa/backup' => ['SuperAdminController', 'backup'],
    'sa/maintenance' => ['SuperAdminController', 'maintenance'],
    
    // Error Pages
    '404' => ['ErrorController', 'notFound'],
    '403' => ['ErrorController', 'forbidden'],
    '500' => ['ErrorController', 'serverError']
];
