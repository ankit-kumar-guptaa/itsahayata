<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Add New Client</h4>
        <p class="text-muted mb-0">Create a new institute client with automatic setup</p>
    </div>
    <a href="/sa/clients" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Clients
    </a>
</div>

<!-- Setup Process Info -->
<div class="alert alert-info mb-4">
    <div class="d-flex align-items-center">
        <i class="fas fa-info-circle fa-2x me-3"></i>
        <div>
            <strong>Automatic Setup Process</strong>
            <p class="mb-0">Creating a client will automatically: Create unique database → Import complete schema → Setup admin user → Send welcome email</p>
        </div>
    </div>
</div>

<form method="POST" class="needs-validation" novalidate>
    <div class="row">
        <div class="col-lg-8">
            <!-- Client Information -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-building me-2"></i>Client Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Institute Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?php echo isset($_SESSION['errors']['name']) ? 'is-invalid' : ''; ?>" 
                                   name="name" value="<?php echo $_SESSION['old_data']['name'] ?? ''; ?>" 
                                   required placeholder="e.g., ABC International School">
                            <?php if (isset($_SESSION['errors']['name'])): ?>
                                <div class="invalid-feedback"><?php echo $_SESSION['errors']['name']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Domain Name <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" class="form-control <?php echo isset($_SESSION['errors']['domain']) ? 'is-invalid' : ''; ?>" 
                                       name="domain" value="<?php echo $_SESSION['old_data']['domain'] ?? ''; ?>" 
                                       required placeholder="abcschool" id="domainInput">
                                <span class="input-group-text">.com</span>
                            </div>
                            <?php if (isset($_SESSION['errors']['domain'])): ?>
                                <div class="invalid-feedback"><?php echo $_SESSION['errors']['domain']; ?></div>
                            <?php endif; ?>
                            <div class="form-text">
                                <i class="fas fa-lightbulb me-1"></i>
                                Database will be created as: <strong id="dbNamePreview">client_domain_timestamp</strong>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Plan <span class="text-danger">*</span></label>
                            <select class="form-select <?php echo isset($_SESSION['errors']['plan']) ? 'is-invalid' : ''; ?>" 
                                    name="plan" required id="planSelect">
                                <option value="">Select Plan</option>
                                <option value="basic" <?php echo ($_SESSION['old_data']['plan'] ?? '') === 'basic' ? 'selected' : ''; ?>>
                                    Basic - ₹2,999/month (100 students)
                                </option>
                                <option value="standard" <?php echo ($_SESSION['old_data']['plan'] ?? '') === 'standard' ? 'selected' : ''; ?>>
                                    Standard - ₹4,999/month (500 students)
                                </option>
                                <option value="premium" <?php echo ($_SESSION['old_data']['plan'] ?? '') === 'premium' ? 'selected' : ''; ?>>
                                    Premium - ₹7,999/month (1000 students)
                                </option>
                                <option value="enterprise" <?php echo ($_SESSION['old_data']['plan'] ?? '') === 'enterprise' ? 'selected' : ''; ?>>
                                    Enterprise - ₹12,999/month (Unlimited)
                                </option>
                            </select>
                            <?php if (isset($_SESSION['errors']['plan'])): ?>
                                <div class="invalid-feedback"><?php echo $_SESSION['errors']['plan']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Billing Cycle</label>
                            <select class="form-select" name="billing_cycle" id="billingCycleSelect">
                                <option value="monthly" <?php echo ($_SESSION['old_data']['billing_cycle'] ?? 'monthly') === 'monthly' ? 'selected' : ''; ?>>
                                    Monthly (No discount)
                                </option>
                                <option value="quarterly" <?php echo ($_SESSION['old_data']['billing_cycle'] ?? '') === 'quarterly' ? 'selected' : ''; ?>>
                                    Quarterly (10% discount)
                                </option>
                                <option value="yearly" <?php echo ($_SESSION['old_data']['billing_cycle'] ?? '') === 'yearly' ? 'selected' : ''; ?>>
                                    Yearly (20% discount)
                                </option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Contact Phone</label>
                            <input type="tel" class="form-control" name="contact_phone" 
                                   value="<?php echo $_SESSION['old_data']['contact_phone'] ?? ''; ?>"
                                   placeholder="+91-9999999999">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="active" selected>Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Admin Account Setup -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-user-shield me-2"></i>Admin Account Setup</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Auto-Setup:</strong> Admin user will be automatically created in the new database with these details.
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Admin Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?php echo isset($_SESSION['errors']['admin_name']) ? 'is-invalid' : ''; ?>" 
                                   name="admin_name" value="<?php echo $_SESSION['old_data']['admin_name'] ?? ''; ?>" 
                                   required placeholder="Institute Administrator">
                            <?php if (isset($_SESSION['errors']['admin_name'])): ?>
                                <div class="invalid-feedback"><?php echo $_SESSION['errors']['admin_name']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Admin Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control <?php echo isset($_SESSION['errors']['admin_email']) ? 'is-invalid' : ''; ?>" 
                                   name="admin_email" value="<?php echo $_SESSION['old_data']['admin_email'] ?? ''; ?>" 
                                   required placeholder="admin@abcschool.com">
                            <?php if (isset($_SESSION['errors']['admin_email'])): ?>
                                <div class="invalid-feedback"><?php echo $_SESSION['errors']['admin_email']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Admin Password</label>
                            <div class="input-group">
                                <input type="password" class="form-control" name="admin_password" 
                                       placeholder="Leave blank for auto-generated" id="adminPassword">
                                <button class="btn btn-outline-secondary" type="button" onclick="generatePassword()">
                                    <i class="fas fa-random"></i>
                                </button>
                            </div>
                            <div class="form-text">
                                <i class="fas fa-shield-alt me-1"></i>
                                If empty, a secure password will be generated automatically
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" name="send_welcome_email" checked>
                                <label class="form-check-label">
                                    Send welcome email with login details
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Database Configuration -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-database me-2"></i>Database Configuration</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-success">
                        <h6><i class="fas fa-magic me-2"></i>Automatic Database Setup</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <strong>What will be created:</strong>
                                <ul class="small mt-2 mb-0">
                                    <li>Unique database with timestamp</li>
                                    <li>15+ tables with proper relationships</li>
                                    <li>Default academic year (2024-25)</li>
                                    <li>Admin user with secure login</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <strong>Features included:</strong>
                                <ul class="small mt-2 mb-0">
                                    <li>UTF8MB4 charset (emoji support)</li>
                                    <li>Complete data isolation</li>
                                    <li>Individual backup capability</li>
                                    <li>Plan-based feature enablement</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label">Database Name (Auto-generated)</label>
                            <input type="text" class="form-control bg-light" id="finalDbName" readonly 
                                   placeholder="Will be generated from domain + timestamp">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Charset</label>
                            <input type="text" class="form-control bg-light" value="utf8mb4_unicode_ci" readonly>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <!-- Plan Features -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-list-check me-2"></i>Plan Features</h5>
                </div>
                <div class="card-body">
                    <div id="planFeatures">
                        <div class="text-center text-muted">
                            <i class="fas fa-arrow-left me-2"></i>Select a plan to see features
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Billing Summary -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-calculator me-2"></i>Billing Summary</h5>
                </div>
                <div class="card-body">
                    <div id="billingSummary">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Base Price:</span>
                            <span id="basePrice">₹0</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Billing Cycle:</span>
                            <span id="cycleInfo">Monthly</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Discount:</span>
                            <span id="discountAmount" class="text-success">₹0</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between">
                            <strong>Total Amount:</strong>
                            <strong id="totalAmount" class="text-primary">₹0</strong>
                        </div>
                        <div class="text-center mt-2">
                            <small class="text-muted">Monthly equivalent: <span id="monthlyEquivalent">₹0</span></small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="card">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary w-100 mb-2" id="createClientBtn">
                        <i class="fas fa-rocket me-2"></i>Create Client & Setup System
                    </button>
                    <a href="/sa/clients" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-times me-2"></i>Cancel
                    </a>
                </div>
            </div>
            
            <!-- Setup Steps -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-tasks me-2"></i>Setup Steps</h6>
                </div>
                <div class="card-body">
                    <div class="small">
                        <div class="d-flex align-items-center mb-2">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 20px; height: 20px; font-size: 12px;">1</div>
                            <span>Generate unique database name</span>
                        </div>
                        <div class="d-flex align-items-center mb-2">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 20px; height: 20px; font-size: 12px;">2</div>
                            <span>Create database with UTF8MB4</span>
                        </div>
                        <div class="d-flex align-items-center mb-2">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 20px; height: 20px; font-size: 12px;">3</div>
                            <span>Import complete schema (15+ tables)</span>
                        </div>
                        <div class="d-flex align-items-center mb-2">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 20px; height: 20px; font-size: 12px;">4</div>
                            <span>Create admin user with secure password</span>
                        </div>
                        <div class="d-flex align-items-center mb-2">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 20px; height: 20px; font-size: 12px;">5</div>
                            <span>Enable features based on plan</span>
                        </div>
                        <div class="d-flex align-items-center">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 20px; height: 20px; font-size: 12px;">6</div>
                            <span>Send welcome email with details</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php Core\View::endSection(); ?>

<?php Core\View::section('scripts'); ?>
<script>
// Plan features data
const planFeatures = {
    basic: {
        price: 2999,
        students: '100',
        teachers: '10',
        storage: '1 GB',
        features: [
            'Student Management',
            'Teacher Management', 
            'Attendance Tracking',
            'Basic Reports',
            'Email Support'
        ]
    },
    standard: {
        price: 4999,
        students: '500',
        teachers: '50',
        storage: '5 GB',
        features: [
            'All Basic Features',
            'Exams & Results',
            'Fee Management',
            'Library Management',
            'Advanced Reports',
            'Priority Email Support'
        ]
    },
    premium: {
        price: 7999,
        students: '1000',
        teachers: '100',
        storage: '10 GB',
        features: [
            'All Standard Features',
            'SMS Notifications',
            'Transport Management',
            'Online Exams',
            'Result Analytics',
            'Phone Support'
        ]
    },
    enterprise: {
        price: 12999,
        students: 'Unlimited',
        teachers: 'Unlimited',
        storage: '50 GB',
        features: [
            'All Premium Features',
            'API Access',
            'Custom Integrations',
            'White Labeling',
            'Dedicated Support Manager',
            'Custom Features'
        ]
    }
};

// Billing cycle discounts
const billingDiscounts = {
    monthly: { multiplier: 1, discount: 0, label: 'Monthly' },
    quarterly: { multiplier: 3, discount: 0.10, label: 'Quarterly (10% off)' },
    yearly: { multiplier: 12, discount: 0.20, label: 'Yearly (20% off)' }
};

// Update domain preview
document.getElementById('domainInput').addEventListener('input', function() {
    const domain = this.value.toLowerCase().replace(/[^a-z0-9]/g, '_');
    const timestamp = Math.floor(Date.now() / 1000);
    const dbName = `client_${domain}_${timestamp}`;
    
    document.getElementById('dbNamePreview').textContent = dbName;
    document.getElementById('finalDbName').value = dbName;
});

// Update plan features
document.getElementById('planSelect').addEventListener('change', function() {
    const plan = this.value;
    const featuresDiv = document.getElementById('planFeatures');
    
    if (plan && planFeatures[plan]) {
        const planData = planFeatures[plan];
        
        let html = `
            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span><i class="fas fa-users me-2"></i>Students:</span>
                    <strong>${planData.students}</strong>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span><i class="fas fa-chalkboard-teacher me-2"></i>Teachers:</span>
                    <strong>${planData.teachers}</strong>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span><i class="fas fa-hdd me-2"></i>Storage:</span>
                    <strong>${planData.storage}</strong>
                </div>
            </div>
            <h6 class="text-primary mb-2">Included Features:</h6>
            <ul class="list-unstyled mb-0">
        `;
        
        planData.features.forEach(feature => {
            html += `<li class="mb-1"><i class="fas fa-check text-success me-2"></i>${feature}</li>`;
        });
        
        html += '</ul>';
        featuresDiv.innerHTML = html;
    } else {
        featuresDiv.innerHTML = '<div class="text-center text-muted"><i class="fas fa-arrow-left me-2"></i>Select a plan to see features</div>';
    }
    
    updateBilling();
});

// Update billing calculation
function updateBilling() {
    const plan = document.getElementById('planSelect').value;
    const cycle = document.getElementById('billingCycleSelect').value;
    
    if (!plan || !planFeatures[plan]) {
        document.getElementById('basePrice').textContent = '₹0';
        document.getElementById('cycleInfo').textContent = 'Select plan';
        document.getElementById('discountAmount').textContent = '₹0';
        document.getElementById('totalAmount').textContent = '₹0';
        document.getElementById('monthlyEquivalent').textContent = '₹0';
        return;
    }
    
    const planData = planFeatures[plan];
    const billingData = billingDiscounts[cycle] || billingDiscounts.monthly;
    
    const basePrice = planData.price;
    const totalBeforeDiscount = basePrice * billingData.multiplier;
    const discountAmount = totalBeforeDiscount * billingData.discount;
    const totalAmount = totalBeforeDiscount - discountAmount;
    const monthlyEquivalent = totalAmount / billingData.multiplier;
    
    document.getElementById('basePrice').textContent = '₹' + basePrice.toLocaleString();
    document.getElementById('cycleInfo').textContent = billingData.label;
    document.getElementById('discountAmount').textContent = '₹' + Math.round(discountAmount).toLocaleString();
    document.getElementById('totalAmount').textContent = '₹' + Math.round(totalAmount).toLocaleString();
    document.getElementById('monthlyEquivalent').textContent = '₹' + Math.round(monthlyEquivalent).toLocaleString();
}

// Update billing when cycle changes
document.getElementById('billingCycleSelect').addEventListener('change', updateBilling);

// Generate secure password
function generatePassword() {
    const chars = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789!@#$%^&*';
    let password = '';
    for (let i = 0; i < 12; i++) {
        password += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    document.getElementById('adminPassword').value = password;
}

// Form submission with loading state
document.querySelector('form').addEventListener('submit', function(e) {
    const btn = document.getElementById('createClientBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span>Creating Client...';
    
    // Re-enable button after 30 seconds in case of error
    setTimeout(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-rocket me-2"></i>Create Client & Setup System';
    }, 30000);
});

// Form validation
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        var validation = Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                    
                    // Reset button state
                    const btn = document.getElementById('createClientBtn');
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-rocket me-2"></i>Create Client & Setup System';
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();

// Initial load
document.addEventListener('DOMContentLoaded', function() {
    // Trigger domain preview if domain is pre-filled
    const domainInput = document.getElementById('domainInput');
    if (domainInput.value) {
        domainInput.dispatchEvent(new Event('input'));
    }
    
    // Trigger plan update if plan is pre-selected
    const planSelect = document.getElementById('planSelect');
    if (planSelect.value) {
        planSelect.dispatchEvent(new Event('change'));
    }
});
</script>
<?php Core\View::endSection(); ?>

<?php 
// Clear old session data
unset($_SESSION['old_data'], $_SESSION['errors']); 
Core\View::render('layouts.super-admin', ['title' => 'Add New Client']); 
?>
