<?php Core\View::section('content');
use Core\Helper;
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Backup & Restore</h4>
        <p class="text-muted mb-0">Manage system and client data backups</p>
    </div>
    <button class="btn btn-primary" onclick="createFullBackup()">
        <i class="fas fa-download me-2"></i>Create Full Backup
    </button>
</div>

<!-- Backup Options -->
<div class="row mb-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-database me-2"></i>System Backup</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">Backup core system and all client databases</p>
                
                <div class="mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="includeCore" checked>
                        <label class="form-check-label" for="includeCore">
                            Include Core Database
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="includeClients" checked>
                        <label class="form-check-label" for="includeClients">
                            Include All Client Databases
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="includeFiles">
                        <label class="form-check-label" for="includeFiles">
                            Include Uploaded Files
                        </label>
                    </div>
                </div>
                
                <button class="btn btn-success" onclick="createSystemBackup()">
                    <i class="fas fa-download me-2"></i>Create System Backup
                </button>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-building me-2"></i>Client Backup</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">Backup specific client data</p>
                
                <div class="mb-3">
                    <label class="form-label">Select Client</label>
                    <select class="form-select" id="clientSelect">
                        <option value="">Choose Client</option>
                        <?php foreach ($clients as $client): ?>
                        <option value="<?php echo $client['id']; ?>">
                            <?php echo $client['name']; ?> (<?php echo $client['domain_name']; ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button class="btn btn-info" onclick="createClientBackup()">
                    <i class="fas fa-download me-2"></i>Backup Selected Client
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Backup History -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Backup History</h5>
        <div>
            <button class="btn btn-outline-warning btn-sm me-2" onclick="cleanupOldBackups()">
                <i class="fas fa-broom me-2"></i>Cleanup Old
            </button>
            <button class="btn btn-outline-secondary btn-sm" onclick="refreshBackupList()">
                <i class="fas fa-sync me-2"></i>Refresh
            </button>
        </div>
    </div>
    <div class="card-body">
        <?php if (!empty($backups)): ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Backup Name</th>
                        <th>Type</th>
                        <th>Size</th>
                        <th>Created</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="backupTableBody">
                    <?php foreach ($backups as $backup): ?>
                    <tr>
                        <td>
                            <div>
                                <strong><?php echo $backup['filename']; ?></strong>
                                <?php if ($backup['description']): ?>
                                <br><small class="text-muted"><?php echo $backup['description']; ?></small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <span class="badge <?php 
                                echo $backup['type'] === 'full' ? 'bg-primary' : 
                                    ($backup['type'] === 'system' ? 'bg-info' : 'bg-secondary'); 
                            ?>">
                                <?php echo ucfirst($backup['type']); ?>
                            </span>
                        </td>
                        <td><?php echo Helper::formatBytes($backup['file_size']); ?></td>
                        <td>
                            <?php echo date('M d, Y H:i', strtotime($backup['created_at'])); ?>
                            <br><small class="text-muted"><?php echo Helper::timeAgo($backup['created_at']); ?></small>
                        </td>
                        <td>
                            <span class="badge <?php echo $backup['status'] === 'completed' ? 'bg-success' : 'bg-warning'; ?>">
                                <?php echo ucfirst($backup['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="/sa/backup/download/<?php echo $backup['id']; ?>" 
                                   class="btn btn-outline-primary" title="Download">
                                    <i class="fas fa-download"></i>
                                </a>
                                <?php if ($backup['type'] !== 'client'): ?>
                                <button class="btn btn-outline-warning" 
                                        onclick="showRestoreModal(<?php echo htmlspecialchars(json_encode($backup)); ?>)" 
                                        title="Restore">
                                    <i class="fas fa-upload"></i>
                                </button>
                                <?php endif; ?>
                                <button class="btn btn-outline-info" 
                                        onclick="verifyBackup(<?php echo $backup['id']; ?>)" title="Verify">
                                    <i class="fas fa-check-circle"></i>
                                </button>
                                <button class="btn btn-outline-danger" 
                                        onclick="deleteBackup(<?php echo $backup['id']; ?>)" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-archive fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">No Backups Available</h5>
            <p class="text-muted">Create your first backup to get started</p>
            <button class="btn btn-primary" onclick="createFullBackup()">
                <i class="fas fa-download me-2"></i>Create First Backup
            </button>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Restore Modal -->
<div class="modal fade" id="restoreModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Restore Backup</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Warning:</strong> Restoring will overwrite current data. This action cannot be undone.
                </div>
                
                <div id="restoreDetails"></div>
                
                <div class="mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="confirmRestore">
                        <label class="form-check-label" for="confirmRestore">
                            I understand this will overwrite current data
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmRestoreBtn" onclick="performRestore()" disabled>
                    <i class="fas fa-upload me-2"></i>Restore Backup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Progress Modal -->
<div class="modal fade" id="progressModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Processing...</h5>
            </div>
            <div class="modal-body text-center">
                <div class="spinner-border text-primary mb-3" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p id="progressText">Initializing backup process...</p>
                <div class="progress">
                    <div class="progress-bar" id="progressBar" style="width: 0%"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php Core\View::endSection(); ?>

<?php Core\View::section('scripts'); ?>
<script>
let currentRestoreId = null;

function createFullBackup() {
    showProgress('Creating full system backup...');
    
    fetch('/sa/backup/create-full', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        }
    })
    .then(response => response.json())
    .then(data => {
        hideProgress();
        if (data.success) {
            alert('Full backup created successfully!');
            refreshBackupList();
        } else {
            alert('Backup failed: ' + data.message);
        }
    })
    .catch(error => {
        hideProgress();
        alert('Error: ' + error.message);
    });
}

function createSystemBackup() {
    const includeCore = document.getElementById('includeCore').checked;
    const includeClients = document.getElementById('includeClients').checked;
    const includeFiles = document.getElementById('includeFiles').checked;
    
    showProgress('Creating system backup...');
    
    fetch('/sa/backup/create-system', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            include_core: includeCore,
            include_clients: includeClients,
            include_files: includeFiles
        })
    })
    .then(response => response.json())
    .then(data => {
        hideProgress();
        if (data.success) {
            alert('System backup created successfully!');
            refreshBackupList();
        } else {
            alert('Backup failed: ' + data.message);
        }
    })
    .catch(error => {
        hideProgress();
        alert('Error: ' + error.message);
    });
}

function createClientBackup() {
    const clientId = document.getElementById('clientSelect').value;
    if (!clientId) {
        alert('Please select a client');
        return;
    }
    
    showProgress('Creating client backup...');
    
    fetch('/sa/backup/create-client', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            client_id: clientId
        })
    })
    .then(response => response.json())
    .then(data => {
        hideProgress();
        if (data.success) {
            alert('Client backup created successfully!');
            refreshBackupList();
        } else {
            alert('Backup failed: ' + data.message);
        }
    });
}

function showRestoreModal(backup) {
    currentRestoreId = backup.id;
    
    const details = `
        <p><strong>Backup:</strong> ${backup.filename}</p>
        <p><strong>Type:</strong> ${backup.type}</p>
        <p><strong>Size:</strong> ${backup.file_size_formatted}</p>
        <p><strong>Created:</strong> ${backup.created_at}</p>
    `;
    
    document.getElementById('restoreDetails').innerHTML = details;
    new bootstrap.Modal(document.getElementById('restoreModal')).show();
}

// Enable restore button when checkbox is checked
document.getElementById('confirmRestore').addEventListener('change', function() {
    document.getElementById('confirmRestoreBtn').disabled = !this.checked;
});

function performRestore() {
    if (!currentRestoreId) return;
    
    showProgress('Restoring backup...');
    bootstrap.Modal.getInstance(document.getElementById('restoreModal')).hide();
    
    fetch(`/sa/backup/restore/${currentRestoreId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        }
    })
    .then(response => response.json())
    .then(data => {
        hideProgress();
        if (data.success) {
            alert('Backup restored successfully! Please refresh the application.');
            location.reload();
        } else {
            alert('Restore failed: ' + data.message);
        }
    })
    .catch(error => {
        hideProgress();
        alert('Error: ' + error.message);
    });
}

function verifyBackup(backupId) {
    showProgress('Verifying backup integrity...');
    
    fetch(`/sa/backup/verify/${backupId}`, {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        hideProgress();
        if (data.success) {
            alert('Backup verification completed: ' + (data.valid ? 'Valid' : 'Corrupted'));
        } else {
            alert('Verification failed: ' + data.message);
        }
    });
}

function deleteBackup(backupId) {
    if (confirm('Are you sure you want to delete this backup? This action cannot be undone.')) {
        fetch(`/sa/backup/delete/${backupId}`, {
            method: 'DELETE'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Backup deleted successfully');
                refreshBackupList();
            } else {
                alert('Delete failed: ' + data.message);
            }
        });
    }
}

function cleanupOldBackups() {
    if (confirm('Delete backups older than 30 days?')) {
        fetch('/sa/backup/cleanup', {
            method: 'POST'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(`Cleaned up ${data.deleted_count} old backups`);
                refreshBackupList();
            } else {
                alert('Cleanup failed: ' + data.message);
            }
        });
    }
}

function refreshBackupList() {
    location.reload();
}

function showProgress(message) {
    document.getElementById('progressText').textContent = message;
    document.getElementById('progressBar').style.width = '0%';
    new bootstrap.Modal(document.getElementById('progressModal')).show();
    
    // Simulate progress
    let progress = 0;
    const interval = setInterval(() => {
        progress += Math.random() * 20;
        if (progress > 90) progress = 90;
        document.getElementById('progressBar').style.width = progress + '%';
    }, 500);
    
    window.currentProgressInterval = interval;
}

function hideProgress() {
    if (window.currentProgressInterval) {
        clearInterval(window.currentProgressInterval);
    }
    document.getElementById('progressBar').style.width = '100%';
    setTimeout(() => {
        bootstrap.Modal.getInstance(document.getElementById('progressModal')).hide();
    }, 500);
}
</script>
<?php Core\View::endSection(); ?>

<?php Core\View::render('layouts.super-admin', ['title' => 'Backup & Restore']); ?>
