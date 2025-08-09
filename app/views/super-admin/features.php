<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Features Management</h4>
        <p class="text-muted mb-0">Manage system features and availability</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createFeatureModal">
        <i class="fas fa-plus me-2"></i>Add New Feature
    </button>
</div>

<!-- Features Table -->
<div class="card">
    <div class="card-body">
        <?php if (!empty($features)): ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Feature Code</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Min Plan</th>
                        <th>Status</th>
                        <th>Clients Using</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($features as $feature): ?>
                    <tr>
                        <td>
                            <code><?php echo $feature['feature_code']; ?></code>
                        </td>
                        <td>
                            <strong><?php echo $feature['name']; ?></strong>
                        </td>
                        <td>
                            <?php echo substr($feature['description'] ?? 'No description', 0, 50) . (strlen($feature['description'] ?? 'No description') > 50 ? '...' : ''); ?>
                        </td>
                        <td>
                            <span class="badge <?php 
                                echo $feature['min_plan'] === 'enterprise' ? 'bg-dark' : 
                                    ($feature['min_plan'] === 'premium' ? 'bg-warning' : 
                                    ($feature['min_plan'] === 'standard' ? 'bg-info' : 'bg-secondary')); 
                            ?>">
                                <?php echo ucfirst($feature['min_plan']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?php echo $feature['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                                <?php echo $feature['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-info"><?php echo $feature['clients_using'] ?? 0; ?> clients</span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-primary" onclick="editFeature(<?php echo htmlspecialchars(json_encode($feature)); ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                
                                <?php if ($feature['is_active']): ?>
                                <a href="/sa/features/deactivate/<?php echo $feature['id']; ?>" 
                                   class="btn btn-outline-warning" title="Deactivate">
                                    <i class="fas fa-pause"></i>
                                </a>
                                <?php else: ?>
                                <a href="/sa/features/activate/<?php echo $feature['id']; ?>" 
                                   class="btn btn-outline-success" title="Activate">
                                    <i class="fas fa-play"></i>
                                </a>
                                <?php endif; ?>
                                
                                <button class="btn btn-outline-danger" onclick="confirmDelete(<?php echo $feature['id']; ?>)">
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
            <i class="fas fa-puzzle-piece fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">No Features Found</h5>
            <p class="text-muted">Start by adding system features</p>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createFeatureModal">
                <i class="fas fa-plus me-2"></i>Add First Feature
            </button>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Create Feature Modal -->
<div class="modal fade" id="createFeatureModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Feature</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="/sa/features/store">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Feature Code <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="feature_code" required 
                               placeholder="e.g., online_exams">
                        <div class="form-text">Unique identifier for the feature</div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Display Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" required 
                               placeholder="e.g., Online Examinations">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3" 
                                  placeholder="Brief description of the feature"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Minimum Plan Required <span class="text-danger">*</span></label>
                        <select class="form-select" name="min_plan" required>
                            <option value="basic">Basic</option>
                            <option value="standard">Standard</option>
                            <option value="premium">Premium</option>
                            <option value="enterprise">Enterprise</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" checked>
                            <label class="form-check-label">
                                Feature is active
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Feature</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Feature Modal -->
<div class="modal fade" id="editFeatureModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Feature</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editFeatureForm">
                <input type="hidden" name="feature_id" id="edit_feature_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Feature Code</label>
                        <input type="text" class="form-control" id="edit_feature_code" readonly>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Display Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" id="edit_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="edit_description" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Minimum Plan Required</label>
                        <select class="form-select" name="min_plan" id="edit_min_plan">
                            <option value="basic">Basic</option>
                            <option value="standard">Standard</option>
                            <option value="premium">Premium</option>
                            <option value="enterprise">Enterprise</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" id="edit_is_active">
                            <label class="form-check-label">
                                Feature is active
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Feature</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php Core\View::endSection(); ?>

<?php Core\View::section('scripts'); ?>
<script>
function editFeature(feature) {
    document.getElementById('edit_feature_id').value = feature.id;
    document.getElementById('edit_feature_code').value = feature.feature_code;
    document.getElementById('edit_name').value = feature.name;
    document.getElementById('edit_description').value = feature.description || '';
    document.getElementById('edit_min_plan').value = feature.min_plan;
    document.getElementById('edit_is_active').checked = feature.is_active == 1;
    
    document.getElementById('editFeatureForm').action = `/sa/features/update/${feature.id}`;
    
    new bootstrap.Modal(document.getElementById('editFeatureModal')).show();
}

function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this feature? This will affect all clients using this feature.')) {
        window.location.href = `/sa/features/delete/${id}`;
    }
}
</script>
<?php Core\View::endSection(); ?>

<?php Core\View::render('layouts.super-admin', ['title' => 'Features Management']); ?>
