<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Client Features</h4>
        <p class="text-muted mb-0">Manage features for <?php echo $client['name']; ?></p>
    </div>
    <a href="/sa/clients" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Clients
    </a>
</div>

<!-- Client Info Card -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h5 class="mb-1"><?php echo $client['name']; ?></h5>
                <p class="text-muted mb-0">
                    <i class="fas fa-globe me-2"></i><?php echo $client['domain_name']; ?>
                    <span class="mx-2">|</span>
                    <i class="fas fa-layer-group me-2"></i><?php echo ucfirst($client['plan']); ?> Plan
                </p>
            </div>
            <div class="col-md-6 text-md-end">
                <span class="badge <?php echo $client['status'] === 'active' ? 'bg-success' : 'bg-danger'; ?> fs-6">
                    <?php echo ucfirst($client['status']); ?>
                </span>
            </div>
        </div>
    </div>
</div>

<form method="POST">
    <div class="row">
        <div class="col-lg-8">
            <!-- Feature Categories -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-puzzle-piece me-2"></i>Available Features</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- Core Features -->
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">
                                <i class="fas fa-star me-2"></i>Core Features
                            </h6>
                            
                            <?php foreach ($features as $feature): ?>
                                <?php if (in_array($feature['feature_code'], ['student_management', 'teacher_management', 'attendance_tracking', 'basic_reports'])): ?>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" 
                                           name="features[]" 
                                           value="<?php echo $feature['id']; ?>" 
                                           id="feature_<?php echo $feature['id']; ?>"
                                           <?php echo $feature['is_enabled'] ? 'checked' : ''; ?>
                                           <?php echo in_array($feature['feature_code'], ['student_management', 'teacher_management']) ? 'disabled checked' : ''; ?>>
                                    <label class="form-check-label" for="feature_<?php echo $feature['id']; ?>">
                                        <strong><?php echo $feature['name']; ?></strong>
                                        <?php if ($feature['description']): ?>
                                        <br><small class="text-muted"><?php echo $feature['description']; ?></small>
                                        <?php endif; ?>
                                        <?php if (in_array($feature['feature_code'], ['student_management', 'teacher_management'])): ?>
                                        <br><small class="text-success"><i class="fas fa-lock me-1"></i>Always enabled</small>
                                        <?php endif; ?>
                                    </label>
                                </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Advanced Features -->
                        <div class="col-md-6">
                            <h6 class="text-warning mb-3">
                                <i class="fas fa-rocket me-2"></i>Advanced Features
                            </h6>
                            
                            <?php foreach ($features as $feature): ?>
                                <?php if (in_array($feature['feature_code'], ['online_exams', 'sms_notifications', 'transport_management', 'library_management', 'fee_management', 'advanced_reports'])): ?>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" 
                                           name="features[]" 
                                           value="<?php echo $feature['id']; ?>" 
                                           id="feature_<?php echo $feature['id']; ?>"
                                           <?php echo $feature['is_enabled'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="feature_<?php echo $feature['id']; ?>">
                                        <strong><?php echo $feature['name']; ?></strong>
                                        <?php if ($feature['description']): ?>
                                        <br><small class="text-muted"><?php echo $feature['description']; ?></small>
                                        <?php endif; ?>
                                        
                                        <!-- Plan requirement badge -->
                                        <?php if ($feature['min_plan']): ?>
                                        <br><span class="badge <?php 
                                            echo $feature['min_plan'] === 'enterprise' ? 'bg-dark' : 
                                                ($feature['min_plan'] === 'premium' ? 'bg-warning text-dark' : 
                                                ($feature['min_plan'] === 'standard' ? 'bg-info' : 'bg-secondary')); 
                                        ?> small">
                                            Requires <?php echo ucfirst($feature['min_plan']); ?>
                                        </span>
                                        <?php endif; ?>
                                    </label>
                                </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Enterprise Features -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <h6 class="text-dark mb-3">
                                <i class="fas fa-crown me-2"></i>Enterprise Features
                            </h6>
                            
                            <div class="row">
                                <?php foreach ($features as $feature): ?>
                                    <?php if (in_array($feature['feature_code'], ['api_access', 'custom_integrations', 'white_labeling', 'priority_support'])): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" 
                                                   name="features[]" 
                                                   value="<?php echo $feature['id']; ?>" 
                                                   id="feature_<?php echo $feature['id']; ?>"
                                                   <?php echo $feature['is_enabled'] ? 'checked' : ''; ?>
                                                   <?php echo $client['plan'] !== 'enterprise' ? 'disabled' : ''; ?>>
                                            <label class="form-check-label" for="feature_<?php echo $feature['id']; ?>">
                                                <strong><?php echo $feature['name']; ?></strong>
                                                <?php if ($feature['description']): ?>
                                                <br><small class="text-muted"><?php echo $feature['description']; ?></small>
                                                <?php endif; ?>
                                                <?php if ($client['plan'] !== 'enterprise'): ?>
                                                <br><small class="text-warning">
                                                    <i class="fas fa-lock me-1"></i>Enterprise only
                                                </small>
                                                <?php endif; ?>
                                            </label>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <!-- Current Plan Info -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Current Plan</h5>
                </div>
                <div class="card-body text-center">
                    <div class="mb-3">
                        <span class="badge <?php 
                            echo $client['plan'] === 'enterprise' ? 'bg-dark' : 
                                ($client['plan'] === 'premium' ? 'bg-warning text-dark' : 
                                ($client['plan'] === 'standard' ? 'bg-info' : 'bg-secondary')); 
                        ?> fs-5 px-3 py-2">
                            <?php echo ucfirst($client['plan']); ?> Plan
                        </span>
                    </div>
                    
                    <div class="mb-3">
                        <?php
                        $planPricing = [
                            'basic' => '₹2,999',
                            'standard' => '₹4,999',
                            'premium' => '₹7,999',
                            'enterprise' => '₹12,999'
                        ];
                        ?>
                        <h4 class="text-primary"><?php echo $planPricing[$client['plan']] ?? 'Custom'; ?></h4>
                        <small class="text-muted">per month</small>
                    </div>
                    
                    <div class="d-grid">
                        <a href="/sa/clients/edit/<?php echo $client['id']; ?>" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-edit me-2"></i>Change Plan
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Feature Summary -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Feature Summary</h5>
                </div>
                <div class="card-body">
                    <?php
                    $enabledCount = count(array_filter($features, fn($f) => $f['is_enabled']));
                    $totalCount = count($features);
                    ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Enabled Features:</span>
                        <strong><?php echo $enabledCount; ?> / <?php echo $totalCount; ?></strong>
                    </div>
                    
                    <div class="progress mb-3">
                        <div class="progress-bar" style="width: <?php echo ($enabledCount / $totalCount) * 100; ?>%"></div>
                    </div>
                    
                    <small class="text-muted">
                        Some features may be restricted based on the current plan.
                    </small>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="card">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary w-100 mb-2">
                        <i class="fas fa-save me-2"></i>Save Changes
                    </button>
                    <a href="/sa/clients" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-times me-2"></i>Cancel
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<?php Core\View::endSection(); ?>

<?php Core\View::section('scripts'); ?>
<script>
// Plan-based feature restrictions
document.addEventListener('DOMContentLoaded', function() {
    const clientPlan = '<?php echo $client['plan']; ?>';
    
    // Disable features based on plan restrictions
    document.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
        const label = checkbox.nextElementSibling;
        const minPlanBadge = label.querySelector('.badge');
        
        if (minPlanBadge) {
            const requiredPlan = minPlanBadge.textContent.toLowerCase().replace('requires ', '');
            
            const planHierarchy = ['basic', 'standard', 'premium', 'enterprise'];
            const clientPlanIndex = planHierarchy.indexOf(clientPlan);
            const requiredPlanIndex = planHierarchy.indexOf(requiredPlan);
            
            if (clientPlanIndex < requiredPlanIndex) {
                checkbox.disabled = true;
                checkbox.checked = false;
                label.style.opacity = '0.6';
            }
        }
    });
});

// Show confirmation for major changes
document.querySelector('form').addEventListener('submit', function(e) {
    const changedFeatures = [];
    const checkboxes = document.querySelectorAll('input[type="checkbox"]:not([disabled])');
    
    checkboxes.forEach(checkbox => {
        const originalState = checkbox.defaultChecked;
        const currentState = checkbox.checked;
        
        if (originalState !== currentState) {
            const featureName = checkbox.nextElementSibling.querySelector('strong').textContent;
            changedFeatures.push(featureName);
        }
    });
    
    if (changedFeatures.length > 0) {
        const message = `You are about to modify ${changedFeatures.length} feature(s):\n\n${changedFeatures.join('\n')}\n\nContinue?`;
        if (!confirm(message)) {
            e.preventDefault();
        }
    }
});
</script>
<?php Core\View::endSection(); ?>

<?php Core\View::render('layouts.super-admin', ['title' => 'Client Features']); ?>
