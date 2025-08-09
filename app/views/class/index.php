<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Classes Management</h4>
        <p class="text-muted mb-0">Manage all class sections and subjects</p>
    </div>
    <a href="/classes/create" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Create Class
    </a>
</div>

<!-- Stats Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="stats-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="stats-number"><?php echo count($classes ?? []); ?></h2>
                    <p class="mb-0">Total Classes</p>
                </div>
                <i class="fas fa-door-open fa-3x opacity-50"></i>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stats-card" style="background: linear-gradient(135deg, #059669 0%, #047857 100%);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="stats-number"><?php echo array_sum(array_column($classes ?? [], 'student_count')); ?></h2>
                    <p class="mb-0">Total Students</p>
                </div>
                <i class="fas fa-users fa-3x opacity-50"></i>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stats-card" style="background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="stats-number"><?php echo count(array_filter($classes ?? [], fn($c) => !empty($c['class_teacher_name']))); ?></h2>
                    <p class="mb-0">Assigned Teachers</p>
                </div>
                <i class="fas fa-chalkboard-teacher fa-3x opacity-50"></i>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stats-card" style="background: linear-gradient(135deg, #7c3aed 0%, #5b21b6 100%);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="stats-number"><?php echo array_sum(array_column($classes ?? [], 'subject_count')); ?></h2>
                    <p class="mb-0">Total Subjects</p>
                </div>
                <i class="fas fa-book fa-3x opacity-50"></i>
            </div>
        </div>
    </div>
</div>

<!-- Classes Table -->
<div class="card">
    <div class="card-body">
        <?php if (!empty($classes)): ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Class</th>
                        <th>Section</th>
                        <th>Class Teacher</th>
                        <th>Students</th>
                        <th>Subjects</th>
                        <th>Room</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($classes as $class): ?>
                    <tr>
                        <td>
                            <strong><?php echo $class['name']; ?></strong>
                            <br><small class="text-muted">Academic Year: <?php echo $class['academic_year']; ?></small>
                        </td>
                        <td>
                            <span class="badge bg-info"><?php echo $class['section']; ?></span>
                        </td>
                        <td>
                            <?php if ($class['class_teacher_name']): ?>
                                <div>
                                    <strong><?php echo $class['class_teacher_name']; ?></strong>
                                    <br><small class="text-muted"><?php echo $class['teacher_phone'] ?? ''; ?></small>
                                </div>
                            <?php else: ?>
                                <span class="text-muted">Not Assigned</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="badge bg-primary me-2"><?php echo $class['student_count'] ?? 0; ?></span>
                                <small class="text-muted">/ <?php echo $class['capacity']; ?></small>
                            </div>
                            <?php 
                            $occupancy = $class['capacity'] > 0 ? ($class['student_count'] / $class['capacity']) * 100 : 0;
                            $occupancy_class = $occupancy > 80 ? 'bg-danger' : ($occupancy > 60 ? 'bg-warning' : 'bg-success');
                            ?>
                            <div class="progress mt-1" style="height: 4px;">
                                <div class="progress-bar <?php echo $occupancy_class; ?>" style="width: <?php echo min($occupancy, 100); ?>%"></div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-secondary"><?php echo $class['subject_count'] ?? 0; ?> subjects</span>
                        </td>
                        <td><?php echo $class['room_number'] ?: 'Not assigned'; ?></td>
                        <td>
                            <span class="badge <?php echo $class['status'] === 'active' ? 'bg-success' : 'bg-danger'; ?>">
                                <?php echo ucfirst($class['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="/classes/show/<?php echo $class['id']; ?>" class="btn btn-outline-primary" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="/classes/students/<?php echo $class['id']; ?>" class="btn btn-outline-info" title="View Students">
                                    <i class="fas fa-users"></i>
                                </a>
                                <a href="/classes/subjects/<?php echo $class['id']; ?>" class="btn btn-outline-success" title="Manage Subjects">
                                    <i class="fas fa-book"></i>
                                </a>
                                <a href="/classes/timetable/<?php echo $class['id']; ?>" class="btn btn-outline-warning" title="Timetable">
                                    <i class="fas fa-calendar"></i>
                                </a>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="/classes/edit/<?php echo $class['id']; ?>">
                                            <i class="fas fa-edit me-2"></i>Edit Class
                                        </a></li>
                                        <li><a class="dropdown-item" href="/attendance/mark?class_id=<?php echo $class['id']; ?>">
                                            <i class="fas fa-clipboard-check me-2"></i>Mark Attendance
                                        </a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item text-danger" href="#" onclick="archiveClass(<?php echo $class['id']; ?>)">
                                            <i class="fas fa-archive me-2"></i>Archive Class
                                        </a></li>
                                    </ul>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-door-open fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">No Classes Found</h5>
            <p class="text-muted">Start by creating your first class</p>
            <a href="/classes/create" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Create First Class
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php Core\View::endSection(); ?>

<?php Core\View::section('scripts'); ?>
<script>
function archiveClass(classId) {
    if (confirm('Are you sure you want to archive this class? Students will be moved to inactive status.')) {
        fetch(`/classes/archive/${classId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Class archived successfully');
                location.reload();
            } else {
                alert('Archive failed: ' + data.message);
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
        });
    }
}
</script>
<?php Core\View::endSection(); ?>

<?php Core\View::render('layouts.app', ['title' => 'Classes Management']); ?>
