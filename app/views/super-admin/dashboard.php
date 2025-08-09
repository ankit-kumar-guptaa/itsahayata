<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Super Admin Dashboard</h4>
        <p class="text-muted mb-0">System Overview & Management - <?php echo date('F d, Y'); ?></p>
    </div>
    <div>
        <a href="/sa/clients/create" class="btn btn-primary me-2">
            <i class="fas fa-plus me-2"></i>Add Client
        </a>
        <div class="btn-group">
            <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                <i class="fas fa-tools me-2"></i>System
            </button>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item" href="/sa/maintenance">
                    <i class="fas fa-tools me-2"></i>Maintenance Mode
                </a></li>
                <li><a class="dropdown-item" href="/sa/backup">
                    <i class="fas fa-database me-2"></i>System Backup
                </a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-warning" href="#" onclick="clearCache()">
                    <i class="fas fa-broom me-2"></i>Clear Cache
                </a></li>
            </ul>
        </div>
    </div>
</div>

<?php if (isset($error)): ?>
<div class="alert alert-warning mb-4">
    <i class="fas fa-exclamation-triangle me-2"></i>
    <?php echo $error; ?>
</div>
<?php endif; ?>

<!-- Real-time Stats Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="stats-number"><?php echo $stats['total_clients'] ?? 0; ?></h2>
                    <p class="stats-label">Total Clients</p>
                    <small class="stats-trend">
                        <?php echo ($stats['new_clients_this_month'] ?? 0); ?> new this month
                    </small>
                </div>
                <i class="fas fa-building stats-icon"></i>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card" style="background: linear-gradient(135deg, #059669 0%, #047857 100%);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="stats-number"><?php echo $stats['active_clients'] ?? 0; ?></h2>
                    <p class="stats-label">Active Clients</p>
                    <small class="stats-trend">
                        <?php 
                        $total = $stats['total_clients'] ?? 1;
                        $active = $stats['active_clients'] ?? 0;
                        echo round(($active / $total) * 100, 1); 
                        ?>% active rate
                    </small>
                </div>
                <i class="fas fa-check-circle stats-icon"></i>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card" style="background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="stats-number">₹<?php echo number_format($stats['monthly_revenue'] ?? 0); ?></h2>
                    <p class="stats-label">Monthly Revenue</p>
                    <small class="stats-trend">
                        <?php 
                        $growth = $stats['revenue_growth'] ?? 0;
                        echo $growth >= 0 ? '+' : '';
                        echo $growth;
                        ?>% from last month
                    </small>
                </div>
                <i class="fas fa-chart-line stats-icon"></i>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card" style="background: linear-gradient(135deg, #7c3aed 0%, #5b21b6 100%);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="stats-number"><?php echo $stats['total_users'] ?? 0; ?></h2>
                    <p class="stats-label">Total System Users</p>
                    <small class="stats-trend">
                        Across <?php echo $stats['active_clients'] ?? 0; ?> institutes
                    </small>
                </div>
                <i class="fas fa-users stats-icon"></i>
            </div>
        </div>
    </div>
</div>

<!-- System Health Alert -->
<?php if (isset($system_health) && $system_health['status'] !== 'healthy'): ?>
<div class="alert alert-<?php echo $system_health['status'] === 'critical' ? 'danger' : 'warning'; ?> mb-4">
    <div class="d-flex align-items-center">
        <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
        <div>
            <strong>System Health Alert</strong>
            <p class="mb-0"><?php echo $system_health['message']; ?></p>
        </div>
        <a href="/sa/system-info" class="btn btn-outline-dark ms-auto">Check Details</a>
    </div>
</div>
<?php endif; ?>

<div class="row">
    <!-- Recent Activity -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent Activity</h5>
                <a href="/sa/logs" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-list me-2"></i>View All Logs
                </a>
            </div>
            <div class="card-body p-0">
                <?php if (!empty($recent_activities)): ?>
                <div class="list-group list-group-flush">
                    <?php foreach (array_slice($recent_activities, 0, 8) as $activity): ?>
                    <div class="list-group-item">
                        <div class="d-flex align-items-start">
                            <div class="flex-shrink-0">
                                <div class="rounded-circle d-flex align-items-center justify-content-center me-3 
                                     <?php echo $activity['level'] === 'error' ? 'bg-danger' : 
                                               ($activity['level'] === 'warning' ? 'bg-warning' : 'bg-primary'); ?>"
                                     style="width: 40px; height: 40px;">
                                    <i class="fas fa-<?php echo $activity['icon']; ?> text-white"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between">
                                    <h6 class="mb-1"><?php echo $activity['title']; ?></h6>
                                    <small class="text-muted"><?php echo Core\Helper::timeAgo($activity['created_at']); ?></small>
                                </div>
                                <p class="mb-1"><?php echo Core\Helper::truncate($activity['message'], 80); ?></p>
                                <?php if ($activity['client_name']): ?>
                                    <small class="text-muted">
                                        <i class="fas fa-building me-1"></i><?php echo $activity['client_name']; ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-clock fa-3x text-muted mb-2"></i>
                    <p class="text-muted">No recent activities</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- System Overview -->
    <div class="col-lg-4">
        <!-- Plan Distribution -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Plan Distribution</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($plan_distribution)): ?>
                    <?php foreach ($plan_distribution as $plan): ?>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="d-flex align-items-center">
                            <div class="badge <?php 
                                echo $plan['plan'] === 'enterprise' ? 'bg-dark' : 
                                    ($plan['plan'] === 'premium' ? 'bg-warning' : 
                                    ($plan['plan'] === 'standard' ? 'bg-info' : 'bg-secondary')); 
                            ?> me-2">
                                <?php echo ucfirst($plan['plan']); ?>
                            </div>
                            <span><?php echo $plan['count']; ?> clients</span>
                        </div>
                        <div class="progress" style="width: 80px; height: 8px;">
                            <div class="progress-bar bg-primary" 
                                 style="width: <?php echo ($stats['total_clients'] > 0) ? ($plan['count'] / $stats['total_clients']) * 100 : 0; ?>%">
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted text-center">No clients yet</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="/sa/clients/create" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-plus me-2"></i>Add New Client
                    </a>
                    <a href="/sa/backup" class="btn btn-outline-success btn-sm">
                        <i class="fas fa-download me-2"></i>Create Backup
                    </a>
                    <a href="/sa/system-info" class="btn btn-outline-info btn-sm">
                        <i class="fas fa-info-circle me-2"></i>System Status
                    </a>
                    <button class="btn btn-outline-warning btn-sm" onclick="clearCache()">
                        <i class="fas fa-broom me-2"></i>Clear Cache
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php Core\View::endSection(); ?>

<?php Core\View::section('scripts'); ?>
<script>
// Clear cache function
function clearCache() {
    if (confirm('Clear system cache? This may temporarily slow down the system.')) {
        fetch('/sa/clear-cache', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Cache cleared successfully!');
            } else {
                alert('Failed to clear cache: ' + data.message);
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
        });
    }
}

// Auto-refresh stats every 30 seconds (optional)
setInterval(function() {
    fetch('/sa/dashboard/stats')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update stats numbers
                document.querySelectorAll('.stats-number').forEach((elem, index) => {
                    const statKeys = ['total_clients', 'active_clients', 'monthly_revenue', 'total_users'];
                    if (data.stats[statKeys[index]]) {
                        elem.textContent = statKeys[index] === 'monthly_revenue' ? 
                            '₹' + new Intl.NumberFormat().format(data.stats[statKeys[index]]) :
                            data.stats[statKeys[index]];
                    }
                });
            }
        })
        .catch(error => console.log('Stats refresh failed:', error));
}, 30000);
</script>
<?php Core\View::endSection(); ?>

<?php Core\View::render('layouts.super-admin', ['title' => 'Super Admin Dashboard']); ?>
