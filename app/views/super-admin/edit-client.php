<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Edit Client</h4>
        <p class="text-muted mb-0">Update client information and settings</p>
    </div>
    <a href="/sa/clients" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Clients
    </a>
</div>

<form method="POST" class="needs-validation" novalidate>
    <div class="row">
        <div class="col-lg-8">
            <!-- Basic Information -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-building me-2"></i>Client Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Institute Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" 
                                   name="name" value="<?php echo $client['name'] ?? ''; ?>" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Domain Name <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" class="form-control" 
                                       name="domain_name" value="<?php echo $client['domain_name'] ?? ''; ?>" required>
                                <span class="input-group-text">.com</span>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Plan <span class="text-danger">*</span></label>
                            <select class="form-select" name="plan" required id="planSelect">
                                <option value="">Select Plan</option>
                                <option value="basic" <?php echo ($client['plan'] ?? '') === 'basic' ? 'selected' : ''; ?>>
                                    Basic - ₹2,999/month
                                </option>
                                <option value="standard" <?php echo ($client['plan'] ?? '') === 'standard' ? 'selected' : ''; ?>>
                                    Standard - ₹4,999/month
                                </option>
                                <option value="premium" <?php echo ($client['plan'] ?? '') === 'premium' ? 'selected' : ''; ?>>
                                    Premium - ₹7,999/month
                                </option>
                                <option value="enterprise" <?php echo ($client['plan'] ?? '') === 'enterprise' ? 'selected' : ''; ?>>
                                    Enterprise - ₹12,999/month
                                </option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select class="form-select" name="status" required>
                                <option value="active" <?php echo ($client['status'] ?? '') === 'active' ? 'selected' : ''; ?>>
                                    Active
                                </option>
                                <option value="inactive" <?php echo ($client['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>
                                    Inactive
                                </option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- 🚩 FIXED: Billing Information -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-credit-card me-2"></i>Billing Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Billing Cycle</label>
                            <select class="form-select" name="billing_cycle" id="billingCycleSelect">
                                <option value="monthly" <?php echo ($client['billing_cycle'] ?? 'monthly') === 'monthly' ? 'selected' : ''; ?>>
                                    Monthly
                                </option>
                                <option value="quarterly" <?php echo ($client['billing_cycle'] ?? '') === 'quarterly' ? 'selected' : ''; ?>>
                                    Quarterly (10% discount)
                                </option>
                                <option value="yearly" <?php echo ($client['billing_cycle'] ?? '') === 'yearly' ? 'selected' : ''; ?>>
                                    Yearly (20% discount)
                                </option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Monthly Amount</label>
                            <div class="input-group">
                                <span class="input-group-text">₹</span>
                                <input type="text" class="form-control" id="monthlyAmount" readonly>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Next Billing Date</label>
                            <input type="date" class="form-control" name="next_billing_date" 
                                   value="<?php echo $client['next_billing_date'] ?? date('Y-m-d', strtotime('+1 month')); ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Trial End Date</label>
                            <input type="date" class="form-control" name="trial_end_date" 
                                   value="<?php echo $client['trial_end_date'] ?? ''; ?>">
                            <div class="form-text">Leave blank if not on trial</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Custom Discount (%)</label>
                            <input type="number" class="form-control" name="custom_discount" 
                                   value="<?php echo $client['custom_discount'] ?? 0; ?>" 
                                   min="0" max="100" step="0.1">
                            <div class="form-text">Special discount percentage</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <!-- Action Buttons -->
            <div class="card">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary w-100 mb-2">
                        <i class="fas fa-save me-2"></i>Update Client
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
// Calculate billing amount based on plan and cycle
function updateBillingAmount() {
    const plan = document.getElementById('planSelect').value;
    const cycle = document.getElementById('billingCycleSelect').value;
    
    const planPrices = {
        'basic': 2999,
        'standard': 4999,
        'premium': 7999,
        'enterprise': 12999
    };
    
    const basePrice = planPrices[plan] || 0;
    let multiplier = 1;
    let discount = 0;
    
    switch(cycle) {
        case 'monthly':
            multiplier = 1;
            discount = 0;
            break;
        case 'quarterly':
            multiplier = 3;
            discount = 0.10;
            break;
        case 'yearly':
            multiplier = 12;
            discount = 0.20;
            break;
    }
    
    const totalAmount = basePrice * multiplier * (1 - discount);
    const monthlyEquivalent = totalAmount / multiplier;
    
    document.getElementById('monthlyAmount').value = new Intl.NumberFormat().format(monthlyEquivalent);
}

// Update on page load and when selections change
document.addEventListener('DOMContentLoaded', updateBillingAmount);
document.getElementById('planSelect').addEventListener('change', updateBillingAmount);
document.getElementById('billingCycleSelect').addEventListener('change', updateBillingAmount);
</script>
<?php Core\View::endSection(); ?>

<?php Core\View::render('layouts.super-admin', ['title' => 'Edit Client']); ?>
