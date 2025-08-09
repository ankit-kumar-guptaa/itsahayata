<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0"><?php echo $student['name']; ?></h4>
        <p class="text-muted mb-0">Student Details</p>
    </div>
    <div>
        <a href="/students/edit/<?php echo $student['id']; ?>" class="btn btn-primary me-2">
            <i class="fas fa-edit me-2"></i>Edit
        </a>
        <a href="/students" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back
        </a>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <!-- Personal Info -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-user me-2"></i>Personal Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="text-muted">Full Name</label>
                        <p class="fw-bold"><?php echo $student['name']; ?></p>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="text-muted">Roll Number</label>
                        <p><span class="badge bg-primary"><?php echo $student['roll_number']; ?></span></p>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="text-muted">Class</label>
                        <p><?php echo $student['class_name']; ?> <?php echo $student['section']; ?></p>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="text-muted">Gender</label>
                        <p><?php echo ucfirst($student['gender'] ?? 'Not specified'); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Attendance -->
        <?php if (!empty($recent_attendance)): ?>
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-calendar-check me-2"></i>Recent Attendance</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Subject</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_attendance as $att): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($att['date'])); ?></td>
                                <td>
                                    <span class="badge <?php 
                                        echo $att['status'] === 'present' ? 'bg-success' : 
                                            ($att['status'] === 'late' ? 'bg-warning' : 'bg-danger'); 
                                    ?>">
                                        <?php echo ucfirst($att['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo $att['subject_name'] ?? 'General'; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <div class="col-lg-4">
        <!-- Photo & Contact -->
        <div class="card mb-4">
            <div class="card-body text-center">
                <?php if (!empty($student['photo'])): ?>
                    <img src="<?php echo Core\View::asset('uploads/students/' . $student['photo']); ?>" 
                         class="rounded-circle mb-3" width="120" height="120" style="object-fit: cover;">
                <?php else: ?>
                    <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" 
                         style="width: 120px; height: 120px;">
                        <i class="fas fa-user fa-3x text-white"></i>
                    </div>
                <?php endif; ?>
                
                <h5><?php echo $student['name']; ?></h5>
                <p class="text-muted"><?php echo $student['class_name']; ?> <?php echo $student['section']; ?></p>
                
                <div class="d-grid gap-2">
                    <a href="tel:<?php echo $student['phone']; ?>" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-phone me-2"></i><?php echo $student['phone'] ?: 'No phone'; ?>
                    </a>
                    <a href="mailto:<?php echo $student['email']; ?>" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-envelope me-2"></i><?php echo $student['email'] ?: 'No email'; ?>
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Parent Info -->
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Parent Information</h6>
            </div>
            <div class="card-body">
                <p><strong>Name:</strong> <?php echo $student['parent_name']; ?></p>
                <p><strong>Phone:</strong> <?php echo $student['parent_phone']; ?></p>
                <?php if ($student['parent_email']): ?>
                <p><strong>Email:</strong> <?php echo $student['parent_email']; ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php Core\View::endSection(); ?>
<?php Core\View::render('layouts.app', ['title' => 'Student Details']); ?>
