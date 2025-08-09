<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Add New Student</h4>
        <p class="text-muted mb-0">Create a new student record</p>
    </div>
    <a href="/students" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Students
    </a>
</div>

<form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
    <div class="row">
        <!-- Personal Information -->
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-user me-2"></i>Personal Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?php echo isset($_SESSION['errors']['name']) ? 'is-invalid' : ''; ?>" 
                                   name="name" value="<?php echo $_SESSION['old_data']['name'] ?? ''; ?>" required>
                            <?php if (isset($_SESSION['errors']['name'])): ?>
                                <div class="invalid-feedback"><?php echo $_SESSION['errors']['name']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control <?php echo isset($_SESSION['errors']['email']) ? 'is-invalid' : ''; ?>" 
                                   name="email" value="<?php echo $_SESSION['old_data']['email'] ?? ''; ?>">
                            <?php if (isset($_SESSION['errors']['email'])): ?>
                                <div class="invalid-feedback"><?php echo $_SESSION['errors']['email']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" name="phone" 
                                   value="<?php echo $_SESSION['old_data']['phone'] ?? ''; ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" class="form-control" name="date_of_birth" 
                                   value="<?php echo $_SESSION['old_data']['date_of_birth'] ?? ''; ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Gender</label>
                            <select class="form-select" name="gender">
                                <option value="">Select Gender</option>
                                <option value="male" <?php echo ($_SESSION['old_data']['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                                <option value="female" <?php echo ($_SESSION['old_data']['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                                <option value="other" <?php echo ($_SESSION['old_data']['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Blood Group</label>
                            <select class="form-select" name="blood_group">
                                <option value="">Select Blood Group</option>
                                <option value="A+" <?php echo ($_SESSION['old_data']['blood_group'] ?? '') === 'A+' ? 'selected' : ''; ?>>A+</option>
                                <option value="A-" <?php echo ($_SESSION['old_data']['blood_group'] ?? '') === 'A-' ? 'selected' : ''; ?>>A-</option>
                                <option value="B+" <?php echo ($_SESSION['old_data']['blood_group'] ?? '') === 'B+' ? 'selected' : ''; ?>>B+</option>
                                <option value="B-" <?php echo ($_SESSION['old_data']['blood_group'] ?? '') === 'B-' ? 'selected' : ''; ?>>B-</option>
                                <option value="AB+" <?php echo ($_SESSION['old_data']['blood_group'] ?? '') === 'AB+' ? 'selected' : ''; ?>>AB+</option>
                                <option value="AB-" <?php echo ($_SESSION['old_data']['blood_group'] ?? '') === 'AB-' ? 'selected' : ''; ?>>AB-</option>
                                <option value="O+" <?php echo ($_SESSION['old_data']['blood_group'] ?? '') === 'O+' ? 'selected' : ''; ?>>O+</option>
                                <option value="O-" <?php echo ($_SESSION['old_data']['blood_group'] ?? '') === 'O-' ? 'selected' : ''; ?>>O-</option>
                            </select>
                        </div>
                        
                        <div class="col-12 mb-3">
                            <label class="form-label">Address</label>
                            <textarea class="form-control" name="address" rows="3"><?php echo $_SESSION['old_data']['address'] ?? ''; ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Academic Information -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-graduation-cap me-2"></i>Academic Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Roll Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?php echo isset($_SESSION['errors']['roll_number']) ? 'is-invalid' : ''; ?>" 
                                   name="roll_number" value="<?php echo $_SESSION['old_data']['roll_number'] ?? ''; ?>" required>
                            <?php if (isset($_SESSION['errors']['roll_number'])): ?>
                                <div class="invalid-feedback"><?php echo $_SESSION['errors']['roll_number']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Admission Number</label>
                            <input type="text" class="form-control" name="admission_number" 
                                   value="<?php echo $_SESSION['old_data']['admission_number'] ?? ''; ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Class <span class="text-danger">*</span></label>
                            <select class="form-select <?php echo isset($_SESSION['errors']['class_id']) ? 'is-invalid' : ''; ?>" 
                                    name="class_id" required>
                                <option value="">Select Class</option>
                                <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>" 
                                        <?php echo ($_SESSION['old_data']['class_id'] ?? '') == $class['id'] ? 'selected' : ''; ?>>
                                    <?php echo $class['name']; ?> <?php echo $class['section']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($_SESSION['errors']['class_id'])): ?>
                                <div class="invalid-feedback"><?php echo $_SESSION['errors']['class_id']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Admission Date</label>
                            <input type="date" class="form-control" name="admission_date" 
                                   value="<?php echo $_SESSION['old_data']['admission_date'] ?? date('Y-m-d'); ?>">
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Parent Information -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-users me-2"></i>Parent Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Parent/Guardian Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?php echo isset($_SESSION['errors']['parent_name']) ? 'is-invalid' : ''; ?>" 
                                   name="parent_name" value="<?php echo $_SESSION['old_data']['parent_name'] ?? ''; ?>" required>
                            <?php if (isset($_SESSION['errors']['parent_name'])): ?>
                                <div class="invalid-feedback"><?php echo $_SESSION['errors']['parent_name']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Parent Phone <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control <?php echo isset($_SESSION['errors']['parent_phone']) ? 'is-invalid' : ''; ?>" 
                                   name="parent_phone" value="<?php echo $_SESSION['old_data']['parent_phone'] ?? ''; ?>" required>
                            <?php if (isset($_SESSION['errors']['parent_phone'])): ?>
                                <div class="invalid-feedback"><?php echo $_SESSION['errors']['parent_phone']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Parent Email</label>
                            <input type="email" class="form-control" name="parent_email" 
                                   value="<?php echo $_SESSION['old_data']['parent_email'] ?? ''; ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Emergency Contact</label>
                            <input type="tel" class="form-control" name="emergency_contact" 
                                   value="<?php echo $_SESSION['old_data']['emergency_contact'] ?? ''; ?>">
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Sidebar -->
        <div class="col-lg-4">
            <!-- Photo Upload -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-camera me-2"></i>Student Photo</h5>
                </div>
                <div class="card-body text-center">
                    <div class="mb-3">
                        <div class="bg-light border rounded d-flex align-items-center justify-content-center" 
                             style="width: 150px; height: 150px; margin: 0 auto;" id="photoPreview">
                            <i class="fas fa-user fa-4x text-muted"></i>
                        </div>
                    </div>
                    <input type="file" class="form-control" name="photo" accept="image/*" id="photoInput">
                    <small class="text-muted">Upload student photo (JPG, PNG - Max 2MB)</small>
                </div>
            </div>
            
            <!-- Additional Settings -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-cog me-2"></i>Additional Settings</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Medical Information</label>
                        <textarea class="form-control" name="medical_info" rows="3" 
                                  placeholder="Allergies, medications, health conditions..."><?php echo $_SESSION['old_data']['medical_info'] ?? ''; ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="transport_required" 
                                   <?php echo ($_SESSION['old_data']['transport_required'] ?? false) ? 'checked' : ''; ?>>
                            <label class="form-check-label">
                                Requires Transport
                            </label>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="hostel_required" 
                                   <?php echo ($_SESSION['old_data']['hostel_required'] ?? false) ? 'checked' : ''; ?>>
                            <label class="form-check-label">
                                Requires Hostel
                            </label>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Login Password</label>
                        <input type="password" class="form-control" name="password" 
                               placeholder="Leave blank for auto-generated">
                        <small class="text-muted">Default: student123</small>
                    </div>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="card">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary w-100 mb-2">
                        <i class="fas fa-save me-2"></i>Save Student
                    </button>
                    <a href="/students" class="btn btn-outline-secondary w-100">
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
// Photo preview
document.getElementById('photoInput').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('photoPreview').innerHTML = 
                `<img src="${e.target.result}" class="img-fluid rounded" style="width: 150px; height: 150px; object-fit: cover;">`;
        };
        reader.readAsDataURL(file);
    }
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
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();
</script>
<?php Core\View::endSection(); ?>

<?php 
unset($_SESSION['old_data'], $_SESSION['errors']); 
Core\View::render('layouts.app', ['title' => 'Add New Student']); 
?>
