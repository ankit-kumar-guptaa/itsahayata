<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">System Information</h4>
        <p class="text-muted mb-0">Server and application status</p>
    </div>
    <button class="btn btn-outline-primary" onclick="location.reload()">
        <i class="fas fa-sync-alt me-2"></i>Refresh
    </button>
</div>

<div class="row">
    <!-- Server Info -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-server me-2"></i>Server Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6 mb-3">
                        <small class="text-muted">Operating System</small>
                        <p class="mb-0 fw-bold"><?php echo php_uname('s'); ?> <?php echo php_uname('r'); ?></p>
                    </div>
                    <div class="col-6 mb-3">
                        <small class="text-muted">Server Software</small>
                        <p class="mb-0 fw-bold"><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></p>
                    </div>
                    <div class="col-6 mb-3">
                        <small class="text-muted">PHP Version</small>
                        <p class="mb-0 fw-bold"><?php echo phpversion(); ?></p>
                    </div>
                    <div class="col-6 mb-3">
                        <small class="text-muted">Memory Limit</small>
                        <p class="mb-0 fw-bold"><?php echo ini_get('memory_limit'); ?></p>
                    </div>
                    <div class="col-6 mb-3">
                        <small class="text-muted">Max Upload Size</small>
                        <p class="mb-0 fw-bold"><?php echo ini_get('upload_max_filesize'); ?></p>
                    </div>
                    <div class="col-6 mb-3">
                        <small class="text-muted">Max Execution Time</small>
                        <p class="mb-0 fw-bold"><?php echo ini_get('max_execution_time'); ?>s</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Database Info -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-database me-2"></i>Database Information</h5>
            </div>
            <div class="card-body">
                <?php
                try {
                    $db = new PDO("mysql:host=localhost", 'root', '');
                    $version = $db->query('SELECT VERSION()')->fetchColumn();
                    $databases = $db->query('SHOW DATABASES')->fetchAll(PDO::FETCH_COLUMN);
                    $dbCount = count($databases);
                ?>
                <div class="row">
                    <div class="col-6 mb-3">
                        <small class="text-muted">MySQL Version</small>
                        <p class="mb-0 fw-bold"><?php echo $version; ?></p>
                    </div>
                    <div class="col-6 mb-3">
                        <small class="text-muted">Total Databases</small>
                        <p class="mb-0 fw-bold"><?php echo $dbCount; ?></p>
                    </div>
                    <div class="col-6 mb-3">
                        <small class="text-muted">Core Database</small>
                        <p class="mb-0 fw-bold">
                            <?php echo in_array('itsahayata_core', $databases) ? 
                                '<span class="text-success">Connected</span>' : 
                                '<span class="text-danger">Not Found</span>'; ?>
                        </p>
                    </div>
                    <div class="col-6 mb-3">
                        <small class="text-muted">Client Databases</small>
                        <p class="mb-0 fw-bold"><?php echo count(array_filter($databases, fn($db) => strpos($db, 'client_') === 0)); ?></p>
                    </div>
                </div>
                <?php } catch (Exception $e) { ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Database connection failed: <?php echo $e->getMessage(); ?>
                </div>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- System Status -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>System Status</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <!-- PHP Extensions -->
                    <div class="col-md-6 mb-4">
                        <h6>Required PHP Extensions</h6>
                        <?php
                        $required_extensions = ['pdo', 'pdo_mysql', 'json', 'mbstring', 'openssl', 'zip', 'gd'];
                        foreach ($required_extensions as $ext):
                        ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span><?php echo strtoupper($ext); ?></span>
                            <?php if (extension_loaded($ext)): ?>
                                <span class="badge bg-success">Loaded</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Missing</span>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Directory Permissions -->
                    <div class="col-md-6 mb-4">
                        <h6>Directory Permissions</h6>
                        <?php
                        $directories = [
                            'storage/logs' => __DIR__ . '/../../../storage/logs',
                            'storage/cache' => __DIR__ . '/../../../storage/cache',
                            'public/uploads' => __DIR__ . '/../../../public/uploads'
                        ];
                        
                        foreach ($directories as $name => $path):
                        ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span><?php echo $name; ?></span>
                            <?php if (is_writable($path)): ?>
                                <span class="badge bg-success">Writable</span>
                            <?php elseif (file_exists($path)): ?>
                                <span class="badge bg-warning">Read Only</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Not Found</span>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Application Info -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Application Info</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <small class="text-muted">Application Name</small>
                    <p class="mb-0 fw-bold">IT Sahayata</p>
                </div>
                <div class="mb-3">
                    <small class="text-muted">Version</small>
                    <p class="mb-0 fw-bold">1.0.0</p>
                </div>
                <div class="mb-3">
                    <small class="text-muted">Environment</small>
                    <p class="mb-0 fw-bold">
                        <span class="badge bg-<?php echo ($_ENV['DEBUG'] ?? false) ? 'warning' : 'success'; ?>">
                            <?php echo ($_ENV['DEBUG'] ?? false) ? 'Development' : 'Production'; ?>
                        </span>
                    </p>
                </div>
                <div class="mb-3">
                    <small class="text-muted">Timezone</small>
                    <p class="mb-0 fw-bold"><?php echo date_default_timezone_get(); ?></p>
                </div>
                <div class="mb-3">
                    <small class="text-muted">Current Time</small>
                    <p class="mb-0 fw-bold"><?php echo date('Y-m-d H:i:s'); ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Disk Usage -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-hdd me-2"></i>Disk Usage</h5>
            </div>
            <div class="card-body">
                <?php
                $total_space = disk_total_space('/');
                $free_space = disk_free_space('/');
                $used_space = $total_space - $free_space;
                $usage_percent = ($used_space / $total_space) * 100;
                ?>
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <div class="progress" style="height: 20px;">
                            <div class="progress-bar <?php echo $usage_percent > 80 ? 'bg-danger' : ($usage_percent > 60 ? 'bg-warning' : 'bg-success'); ?>" 
                                 style="width: <?php echo $usage_percent; ?>%">
                                <?php echo number_format($usage_percent, 1); ?>%
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <strong>
                            <?php echo Core\Helper::formatBytes($used_space); ?> / 
                            <?php echo Core\Helper::formatBytes($total_space); ?>
                        </strong>
                        <br><small class="text-muted">
                            <?php echo Core\Helper::formatBytes($free_space); ?> free
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php Core\View::endSection(); ?>
<?php Core\View::render('layouts.super-admin', ['title' => 'System Information']); ?>
