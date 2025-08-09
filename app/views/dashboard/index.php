<?php Core\View::section('content'); ?>

<!-- Stats Cards -->
<div class="row mb-4">
    <?php if ($_SESSION['user_type'] === 'admin'): ?>
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="stats-number"><?php echo $total_students ?? 0; ?></h2>
                    <p class="mb-0">Total Students</p>
                </div>
                <i class="fas fa-user-graduate fa-3x opacity-50"></i>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card" style="background: linear-gradient(135deg, #059669 0%, #047857 100%);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="stats-number"><?php echo $total_teachers ?? 0; ?></h2>
                    <p class="mb-0">Total Teachers</p>
                </div>
                <i class="fas fa-chalkboard-teacher fa-3x opacity-50"></i>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card" style="background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="stats-number"><?php echo $total_classes ?? 0; ?></h2>
                    <p class="mb-0">Total Classes</p>
                </div>
                <i class="fas fa-door-open fa-3x opacity-50"></i>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card" style="background: linear-gradient(135deg, #d97706 0%, #b45309 100%);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="stats-number"><?php echo $pending_fees_count ?? 0; ?></h2>
                    <p class="mb-0">Pending Fees</p>
                </div>
                <i class="fas fa-money-bill fa-3x opacity-50"></i>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="row">
    <!-- Recent Students -->
    <?php if ($_SESSION['user_type'] === 'admin' && !empty($recent_students)): ?>
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent Students</h5>
                <a href="/students" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Class</th>
                                <th>Roll No</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($recent_students, 0, 5) as $student): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 30px; height: 30px;">
                                            <i class="fas fa-user text-white small"></i>
                                        </div>
                                        <?php echo $student['name']; ?>
                                    </div>
                                </td>
                                <td><?php echo $student['class_name']; ?></td>
                                <td><?php echo $student['roll_number']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Today's Attendance -->
    <?php if (!empty($attendance_summary)): ?>
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Today's Attendance</h5>
                <a href="/attendance" class="btn btn-sm btn-primary">Mark Attendance</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Class</th>
                                <th>Present</th>
                                <th>Total</th>
                                <th>%</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendance_summary as $class): ?>
                            <tr>
                                <td><?php echo $class['name']; ?></td>
                                <td>
                                    <span class="badge bg-success"><?php echo $class['present_count'] ?? 0; ?></span>
                                </td>
                                <td><?php echo $class['total_students'] ?? 0; ?></td>
                                <td>
                                    <?php $percentage = $class['total_students'] > 0 ? round(($class['present_count'] / $class['total_students']) * 100, 1) : 0; ?>
                                    <span class="badge <?php echo $percentage >= 75 ? 'bg-success' : ($percentage >= 50 ? 'bg-warning' : 'bg-danger'); ?>">
                                        <?php echo $percentage; ?>%
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php Core\View::endSection(); ?>

<?php Core\View::render('layouts.app', ['title' => 'Dashboard']); ?>
