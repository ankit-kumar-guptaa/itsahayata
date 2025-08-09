<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Clients Management</h4>
        <p class="text-muted mb-0">Manage all client institutes</p>
    </div>
    <a href="/sa/clients/create" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Add New Client
    </a>
</div>

<!-- Stats Row -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="stats-number"><?php echo count($clients ?? []); ?></h2>
                    <p class="mb-0">Total Clients</p>
                </div>
                <i class="fas fa-building fa-3x opacity-50"></i>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card" style="background: linear-gradient(135deg, #059669 0%, #047857 100%);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="stats-number"><?php echo count(array_filter($clients ?? [], fn($c) => $c['status'] === 'active')); ?></h2>
                    <p class="mb-0">Active</p>
                </div>
                <i class="fas fa-check-circle fa-3x opacity-50"></i>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card" style="background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="stats-number"><?php echo count(array_filter($clients ?? [], fn($c) => $c['status'] === 'inactive')); ?></h2>
                    <p class="mb-0">Inactive</p>
                </div>
                <i class="fas fa-times-circle fa-3x opacity-50"></i>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card" style="background: linear-gradient(135deg, #7c3aed 0%, #5b21b6 100%);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="stats-number"><?php echo count(array_filter($clients ?? [], fn($c) => $c['plan'] === 'premium')); ?></h2>
                    <p class="mb-0">Premium</p>
                </div>
                <i class="fas fa-crown fa-3x opacity-50"></i>
            </div>
        </div>
    </div>
</div>

<!-- Clients Table -->
<div class="card">
    <div class="card-body">
        <?php if (!empty($clients)): ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Client Name</th>
                        <th>Domain</th>
                        <th>Database</th>
                        <th>Plan</th>
                        <th>Contact</th>
                        <th>Created</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clients as $client): ?>
                    <tr>
                        <td>
                            <div>
                                <strong><?php echo $client['name']; ?></strong>
                                <br><small class="text-muted">ID: <?php echo $client['id']; ?></small>
                            </div>
                        </td>
                        <td>
                            <a href="http://<?php echo $client['domain_name']; ?>" target="_blank" class="text-decoration-none">
                                <?php echo $client['domain_name']; ?>
                                <i class="fas fa-external-link-alt ms-1 small"></i>
                            </a>
                        </td>
                        <td>
                            <code class="small"><?php echo $client['database_name']; ?></code>
                        </td>
                        <td>
                            <span class="badge <?php 
                                echo $client['plan'] === 'enterprise' ? 'bg-dark' : 
                                    ($client['plan'] === 'premium' ? 'bg-warning' : 
                                    ($client['plan'] === 'standard' ? 'bg-info' : 'bg-secondary')); 
                            ?>">
                                <?php echo ucfirst($client['plan']); ?>
                            </span>
                        </td>
                        <td>
                            <div>
                                <?php if ($client['contact_email']): ?>
                                <a href="mailto:<?php echo $client['contact_email']; ?>"><?php echo $client['contact_email']; ?></a>
                                <?php endif; ?>
                                <?php if ($client['contact_phone']): ?>
                                <br><small class="text-muted"><?php echo $client['contact_phone']; ?></small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <?php echo date('M d, Y', strtotime($client['created_at'])); ?>
                            <br><small class="text-muted"><?php echo date('h:i A', strtotime($client['created_at'])); ?></small>
                        </td>
                        <td>
                            <span class="badge <?php echo $client['status'] === 'active' ? 'bg-success' : 'bg-danger'; ?>">
                                <?php echo ucfirst($client['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="/sa/clients/edit/<?php echo $client['id']; ?>" class="btn btn-outline-primary" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="/sa/clients/features/<?php echo $client['id']; ?>" class="btn btn-outline-info" title="Features">
                                    <i class="fas fa-puzzle-piece"></i>
                                </a>
                                <?php if ($client['status'] === 'active'): ?>
                                <a href="/sa/clients/deactivate/<?php echo $client['id']; ?>" 
                                   class="btn btn-outline-warning" title="Deactivate"
                                   onclick="return confirm('Deactivate this client?')">
                                    <i class="fas fa-pause"></i>
                                </a>
                                <?php else: ?>
                                <a href="/sa/clients/activate/<?php echo $client['id']; ?>" 
                                   class="btn btn-outline-success" title="Activate">
                                    <i class="fas fa-play"></i>
                                </a>
                                <?php endif; ?>
                                <a href="/sa/clients/backup/<?php echo $client['id']; ?>" 
                                   class="btn btn-outline-secondary" title="Backup">
                                    <i class="fas fa-download"></i>
                                </a>
                                <button class="btn btn-outline-danger" 
                                        onclick="confirmDelete(<?php echo $client['id']; ?>)" title="Delete">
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
            <i class="fas fa-building fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">No Clients Found</h5>
            <p class="text-muted">Start by adding your first client</p>
            <a href="/sa/clients/create" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Add First Client
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if (isset($_SESSION['show_schema_modal'])): ?>
<?php 
$modalData = $_SESSION['modal_data'];
unset($_SESSION['show_schema_modal'], $_SESSION['modal_data']);
?>

<?php Core\View::include('super-admin.schema-popup'); ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Populate modal data
    document.getElementById('modalDbName').textContent = '<?php echo $modalData['db_name']; ?>';
    document.getElementById('modalClientUrl').textContent = '<?php echo $modalData['client_url']; ?>';
    document.getElementById('modalAdminEmail').textContent = '<?php echo $modalData['admin_email']; ?>';
    document.getElementById('modalAdminPassword').textContent = '<?php echo $modalData['admin_password']; ?>';
    
    // Show modal
    new bootstrap.Modal(document.getElementById('schemaModal')).show();
});
</script>
<?php endif; ?>


<?php Core\View::endSection(); ?>

<?php Core\View::section('scripts'); ?>
<script>
function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this client? This will permanently delete their database and all data. This action cannot be undone!')) {
        if (confirm('FINAL WARNING: This will delete ALL client data permanently. Are you absolutely sure?')) {
            window.location.href = `/sa/clients/delete/${id}`;
        }
    }
}
</script>
<?php Core\View::endSection(); ?>

<?php Core\View::render('layouts.super-admin', ['title' => 'Clients Management']); ?>
