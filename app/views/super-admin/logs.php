<?php Core\View::section('content'); 
use Core\Helper;
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">System Logs</h4>
        <p class="text-muted mb-0">Monitor system activities and errors</p>
    </div>
    <div>
        <button class="btn btn-outline-danger me-2" onclick="clearLogs()">
            <i class="fas fa-trash me-2"></i>Clear Old Logs
        </button>
        <button class="btn btn-outline-primary" onclick="exportLogs()">
            <i class="fas fa-download me-2"></i>Export Logs
        </button>
    </div>
</div>

<!-- Filter Controls -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Log Level</label>
                <select name="level" class="form-select">
                    <option value="">All Levels</option>
                    <option value="info" <?php echo ($selected_level === 'info') ? 'selected' : ''; ?>>Info</option>
                    <option value="warning" <?php echo ($selected_level === 'warning') ? 'selected' : ''; ?>>Warning</option>
                    <option value="error" <?php echo ($selected_level === 'error') ? 'selected' : ''; ?>>Error</option>
                    <option value="critical" <?php echo ($selected_level === 'critical') ? 'selected' : ''; ?>>Critical</option>
                </select>
            </div>
            
            <div class="col-md-3">
                <label class="form-label">Client</label>
                <select name="client_id" class="form-select">
                    <option value="">All Clients</option>
                    <option value="system" <?php echo ($selected_client === 'system') ? 'selected' : ''; ?>>System Only</option>
                    <?php foreach ($clients as $client): ?>
                    <option value="<?php echo $client['id']; ?>" <?php echo ($selected_client == $client['id']) ? 'selected' : ''; ?>>
                        <?php echo $client['name']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label">From Date</label>
                <input type="date" class="form-control" name="from_date" 
                       value="<?php echo $from_date; ?>">
            </div>
            
            <div class="col-md-2">
                <label class="form-label">To Date</label>
                <input type="date" class="form-control" name="to_date" 
                       value="<?php echo $to_date; ?>">
            </div>
            
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-2"></i>Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Log Stats -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body text-center">
                <h3><?php echo $log_stats['total'] ?? 0; ?></h3>
                <p class="mb-0">Total Logs</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-danger text-white">
            <div class="card-body text-center">
                <h3><?php echo $log_stats['errors'] ?? 0; ?></h3>
                <p class="mb-0">Errors</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body text-center">
                <h3><?php echo $log_stats['warnings'] ?? 0; ?></h3>
                <p class="mb-0">Warnings</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-dark text-white">
            <div class="card-body text-center">
                <h3><?php echo $log_stats['critical'] ?? 0; ?></h3>
                <p class="mb-0">Critical</p>
            </div>
        </div>
    </div>
</div>

<!-- Logs Table -->
<div class="card">
    <div class="card-body">
        <?php if (!empty($logs)): ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Level</th>
                        <th>Client</th>
                        <th>Message</th>
                        <th>IP Address</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                    <tr class="log-row-<?php echo $log['level']; ?>">
                        <td>
                            <div>
                                <?php echo date('M d, Y', strtotime($log['created_at'])); ?>
                                <br><small class="text-muted"><?php echo date('H:i:s', strtotime($log['created_at'])); ?></small>
                            </div>
                        </td>
                        <td>
                            <span class="badge <?php 
                                echo $log['level'] === 'critical' ? 'bg-dark' :
                                    ($log['level'] === 'error' ? 'bg-danger' :
                                    ($log['level'] === 'warning' ? 'bg-warning' : 'bg-info'));
                            ?>">
                                <?php echo strtoupper($log['level']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($log['client_id']): ?>
                                <div>
                                    <strong><?php echo $log['client_name']; ?></strong>
                                    <br><small class="text-muted">ID: <?php echo $log['client_id']; ?></small>
                                </div>
                            <?php else: ?>
                                <span class="badge bg-secondary">System</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="log-message" style="max-width: 400px;">
                                <?php echo Helper::truncate($log['message'], 100); ?>
                                <?php if (strlen($log['message']) > 100): ?>
                                    <button class="btn btn-link btn-sm p-0" onclick="showFullMessage(<?php echo $log['id']; ?>)">
                                        ...more
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <?php echo $log['ip_address'] ?: 'N/A'; ?>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-primary" onclick="showLogDetails(<?php echo $log['id']; ?>)" title="Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <?php if ($log['level'] === 'error' || $log['level'] === 'critical'): ?>
                                <button class="btn btn-outline-warning" onclick="markResolved(<?php echo $log['id']; ?>)" title="Mark Resolved">
                                    <i class="fas fa-check"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php echo $i === $current_page ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>&level=<?php echo $selected_level; ?>&client_id=<?php echo $selected_client; ?>&from_date=<?php echo $from_date; ?>&to_date=<?php echo $to_date; ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
                <?php endfor; ?>
            </ul>
        </nav>
        <?php endif; ?>
        
        <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-file-alt fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">No Logs Found</h5>
            <p class="text-muted">No logs match your current filters</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Log Details Modal -->
<div class="modal fade" id="logDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Log Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="logDetailsContent">
                Loading...
            </div>
        </div>
    </div>
</div>

<?php Core\View::endSection(); ?>

<?php Core\View::section('scripts'); ?>
<style>
.log-row-error { border-left: 4px solid #dc2626; }
.log-row-warning { border-left: 4px solid #d97706; }
.log-row-critical { border-left: 4px solid #1f2937; background-color: #fef2f2; }
</style>

<script>
function showLogDetails(logId) {
    fetch(`/sa/logs/${logId}`)
        .then(response => response.json())
        .then(data => {
            const content = `
                <div class="row">
                    <div class="col-md-6">
                        <strong>Level:</strong> <span class="badge bg-${data.level === 'error' ? 'danger' : (data.level === 'warning' ? 'warning' : 'info')}">${data.level.toUpperCase()}</span>
                    </div>
                    <div class="col-md-6">
                        <strong>Time:</strong> ${new Date(data.created_at).toLocaleString()}
                    </div>
                    <div class="col-md-6 mt-2">
                        <strong>Client:</strong> ${data.client_name || 'System'}
                    </div>
                    <div class="col-md-6 mt-2">
                        <strong>IP Address:</strong> ${data.ip_address || 'N/A'}
                    </div>
                    <div class="col-12 mt-3">
                        <strong>Message:</strong>
                        <div class="bg-light p-3 rounded mt-2">
                            ${data.message}
                        </div>
                    </div>
                    ${data.context ? `
                    <div class="col-12 mt-3">
                        <strong>Context:</strong>
                        <pre class="bg-light p-3 rounded mt-2">${JSON.stringify(JSON.parse(data.context), null, 2)}</pre>
                    </div>
                    ` : ''}
                    ${data.user_agent ? `
                    <div class="col-12 mt-3">
                        <strong>User Agent:</strong>
                        <div class="bg-light p-2 rounded mt-2 small">
                            ${data.user_agent}
                        </div>
                    </div>
                    ` : ''}
                </div>
            `;
            
            document.getElementById('logDetailsContent').innerHTML = content;
            new bootstrap.Modal(document.getElementById('logDetailsModal')).show();
        })
        .catch(error => {
            document.getElementById('logDetailsContent').innerHTML = '<div class="alert alert-danger">Failed to load log details</div>';
        });
}

function clearLogs() {
    if (confirm('Are you sure you want to clear old logs? This will delete logs older than 30 days.')) {
        fetch('/sa/logs/clear', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(`Successfully cleared ${data.deleted_count} old log entries`);
                location.reload();
            } else {
                alert('Failed to clear logs: ' + data.message);
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
        });
    }
}

function exportLogs() {
    const params = new URLSearchParams(window.location.search);
    params.set('export', 'csv');
    window.location.href = '/sa/logs/export?' + params.toString();
}

function markResolved(logId) {
    fetch(`/sa/logs/${logId}/resolve`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update the row visually
            const row = document.querySelector(`tr[data-log-id="${logId}"]`);
            if (row) {
                row.style.opacity = '0.6';
                row.classList.add('text-muted');
            }
        }
    });
}

// Auto-refresh logs every 60 seconds for error/critical levels
if (new URLSearchParams(window.location.search).get('level') === 'error' || 
    new URLSearchParams(window.location.search).get('level') === 'critical') {
    setInterval(() => {
        location.reload();
    }, 60000);
}
</script>
<?php Core\View::endSection(); ?>

<?php Core\View::render('layouts.super-admin', ['title' => 'System Logs']); ?>
