<?php
return [
    // Default Database Connection
    'default' => 'tenant',
    
    // Core System Database (for multi-tenant management)
    'core' => [
        'driver' => 'mysql',
        'host' => $_ENV['DB_ROOT_HOST'] ?? 'localhost',
        'port' => $_ENV['DB_ROOT_PORT'] ?? 3306,
        'name' => $_ENV['CORE_DB_NAME'] ?? 'itsahayata_core',
        'user' => $_ENV['DB_ROOT_USER'] ?? 'root',
        'pass' => $_ENV['DB_ROOT_PASS'] ?? '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'prefix' => '',
        'strict' => true,
        'engine' => 'InnoDB',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false,
        ]
    ],
    
    // Tenant Database Configuration
    'tenant' => [
        'driver' => 'mysql',
        'host' => $_ENV['DB_ROOT_HOST'] ?? 'localhost',
        'port' => $_ENV['DB_ROOT_PORT'] ?? 3306,
        'name' => '', // Will be set dynamically by TenantManager
        'user' => $_ENV['DB_ROOT_USER'] ?? 'root',
        'pass' => $_ENV['DB_ROOT_PASS'] ?? '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'prefix' => '',
        'strict' => true,
        'engine' => 'InnoDB',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false,
        ]
    ],
    
    // Root Database Connection (for creating databases)
    'root' => [
        'driver' => 'mysql',
        'host' => $_ENV['DB_ROOT_HOST'] ?? 'localhost',
        'port' => $_ENV['DB_ROOT_PORT'] ?? 3306,
        'user' => $_ENV['DB_ROOT_USER'] ?? 'root',
        'pass' => $_ENV['DB_ROOT_PASS'] ?? '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    ],
    
    // Migration Configuration
    'migrations' => [
        'table' => 'migrations',
        'path' => 'storage/migrations'
    ],
    
    // Redis Configuration (if needed in future)
    'redis' => [
        'client' => 'predis',
        'default' => [
            'host' => $_ENV['REDIS_HOST'] ?? '127.0.0.1',
            'password' => $_ENV['REDIS_PASSWORD'] ?? null,
            'port' => $_ENV['REDIS_PORT'] ?? 6379,
            'database' => $_ENV['REDIS_DB'] ?? 0,
        ],
        'cache' => [
            'host' => $_ENV['REDIS_HOST'] ?? '127.0.0.1',
            'password' => $_ENV['REDIS_PASSWORD'] ?? null,
            'port' => $_ENV['REDIS_PORT'] ?? 6379,
            'database' => $_ENV['REDIS_CACHE_DB'] ?? 1,
        ],
        'session' => [
            'host' => $_ENV['REDIS_HOST'] ?? '127.0.0.1',
            'password' => $_ENV['REDIS_PASSWORD'] ?? null,
            'port' => $_ENV['REDIS_PORT'] ?? 6379,
            'database' => $_ENV['REDIS_SESSION_DB'] ?? 2,
        ]
    ],
    
    // Connection Pool Settings
    'pool' => [
        'max_connections' => 10,
        'min_connections' => 2,
        'connection_timeout' => 5,
        'idle_timeout' => 300
    ],
    
    // Backup Database Configuration
    'backup' => [
        'enabled' => true,
        'disk' => 'local',
        'gzip' => true,
        'exclude_tables' => [
            'sessions',
            'cache',
            'job_batches'
        ]
    ]
];
