<?php
return [
    // Application Settings
    'name' => $_ENV['APP_NAME'] ?? 'IT Sahayata - Institute Management',
    'url' => $_ENV['APP_URL'] ?? 'http://localhost/institute_management_app/itsahayata/',
    'debug' => filter_var($_ENV['DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'timezone' => 'Asia/Kolkata',
    'version' => '1.0.0',
    
    // Environment
    'env' => $_ENV['APP_ENV'] ?? 'production',
    
    // Encryption
    'key' => $_ENV['APP_KEY'] ?? 'base64:' . base64_encode('itsahayata_secret_key_32_chars'),
    'cipher' => 'AES-256-CBC',
    
    // Locale Settings
    'locale' => 'en',
    'fallback_locale' => 'en',
    'timezone' => 'Asia/Kolkata',
    
    // Mail Configuration
    'mail' => [
        'driver' => 'smtp',
        'host' => $_ENV['SMTP_HOST'] ?? 'smtp.hostinger.com',
        'port' => $_ENV['SMTP_PORT'] ?? 587,
        'username' => $_ENV['SMTP_USER'] ?? 'no-reply@itsahayata.com',
        'password' => $_ENV['SMTP_PASS'] ?? 'Support@',
        'encryption' => 'tls',
        'from' => [
            'address' => $_ENV['SMTP_USER'] ?? 'no-reply@itsahayata.com',
            'name' => $_ENV['APP_NAME'] ?? 'IT Sahayata'
        ],
        'reply_to' => [
            'address' => 'support@itsahayata.com',
            'name' => 'IT Sahayata Support'
        ]
    ],
    
    // File Upload Configuration
    'upload' => [
        'max_size' => ($_ENV['MAX_UPLOAD_SIZE'] ?? 2048) * 1024, // Convert KB to bytes
        'allowed_types' => explode(',', $_ENV['ALLOWED_EXTENSIONS'] ?? 'jpg,jpeg,png,pdf,doc,docx'),
        'paths' => [
            'students' => 'public/uploads/students/',
            'teachers' => 'public/uploads/teachers/',
            'documents' => 'public/uploads/documents/',
            'library' => 'public/uploads/library/',
            'temp' => 'public/uploads/temp/'
        ]
    ],
    
    // Session Configuration
    'session' => [
        'lifetime' => $_ENV['SESSION_LIFETIME'] ?? 120, // minutes
        'expire_on_close' => true,
        'encrypt' => filter_var($_ENV['SESSION_ENCRYPT'] ?? false, FILTER_VALIDATE_BOOLEAN),
        'files' => 'storage/sessions',
        'cookie' => 'itsahayata_session',
        'path' => '/',
        'domain' => null,
        'secure' => false,
        'http_only' => true,
        'same_site' => 'lax'
    ],
    
    // Cache Configuration
    'cache' => [
        'default' => 'file',
        'stores' => [
            'file' => [
                'driver' => 'file',
                'path' => 'storage/cache'
            ]
        ]
    ],
    
    // Logging Configuration
    'logging' => [
        'default' => 'single',
        'channels' => [
            'single' => [
                'driver' => 'single',
                'path' => 'storage/logs/itsahayata.log',
                'level' => $_ENV['LOG_LEVEL'] ?? 'debug',
            ],
            'daily' => [
                'driver' => 'daily',
                'path' => 'storage/logs/itsahayata.log',
                'level' => $_ENV['LOG_LEVEL'] ?? 'debug',
                'days' => 14,
            ]
        ]
    ],
    
    // Academic Configuration
    'academic' => [
        'current_year' => '2024-25',
        'year_start_month' => 4, // April
        'default_session_duration' => 180, // minutes for exams
        'attendance_deadline' => '10:30', // Daily attendance deadline
        'grade_system' => [
            'A+' => ['min' => 90, 'max' => 100],
            'A'  => ['min' => 80, 'max' => 89],
            'B+' => ['min' => 70, 'max' => 79],
            'B'  => ['min' => 60, 'max' => 69],
            'C+' => ['min' => 50, 'max' => 59],
            'C'  => ['min' => 40, 'max' => 49],
            'D'  => ['min' => 33, 'max' => 39],
            'F'  => ['min' => 0,  'max' => 32]
        ]
    ],
    
    // Feature Flags
    'features' => [
        'online_exams' => true,
        'email_notifications' => true,
        'sms_notifications' => false,
        'library_management' => true,
        'transport_management' => true,
        'fee_management' => true,
        'advanced_reports' => true,
        'api_access' => false,
        'multi_language' => false
    ],
    
    // Security Configuration
    'security' => [
        'password_min_length' => 6,
        'password_require_uppercase' => false,
        'password_require_numbers' => false,
        'password_require_symbols' => false,
        'login_attempts_limit' => 5,
        'login_lockout_duration' => 15, // minutes
        'session_regenerate' => true
    ],
    
    // Pagination
    'pagination' => [
        'per_page' => 20,
        'page_name' => 'page'
    ],
    
    // Date & Time Formats
    'formats' => [
        'date' => 'd/m/Y',
        'datetime' => 'd/m/Y H:i',
        'time' => 'H:i',
        'mysql_date' => 'Y-m-d',
        'mysql_datetime' => 'Y-m-d H:i:s'
    ],
    
    // Backup Configuration
    'backup' => [
        'enabled' => filter_var($_ENV['AUTO_BACKUP'] ?? true, FILTER_VALIDATE_BOOLEAN),
        'path' => $_ENV['BACKUP_PATH'] ?? 'storage/backups',
        'retention_days' => $_ENV['BACKUP_RETENTION_DAYS'] ?? 30,
        'schedule' => 'daily' // daily, weekly, monthly
    ],
    
    // Third Party Services
    'services' => [
        'google' => [
            'maps_api_key' => $_ENV['GOOGLE_MAPS_API_KEY'] ?? '',
            'analytics_id' => $_ENV['GOOGLE_ANALYTICS_ID'] ?? ''
        ],
        'razorpay' => [
            'key_id' => $_ENV['RAZORPAY_KEY_ID'] ?? '',
            'key_secret' => $_ENV['RAZORPAY_KEY_SECRET'] ?? '',
            'webhook_secret' => $_ENV['RAZORPAY_WEBHOOK_SECRET'] ?? ''
        ]
    ],
    
    // Application Providers
    'providers' => [
        'Core\\Database',
        'Core\\Router',
        'Core\\Auth',
        'Core\\TenantManager'
    ],
    
    // Application Aliases
    'aliases' => [
        'Auth' => 'Core\\Auth',
        'Helper' => 'Core\\Helper',
        'View' => 'Core\\View',
        'CsvExport' => 'Core\\CsvExport'
    ]
];
