<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Teachers Management</h4>
        <p class="text-muted mb-0">Manage teaching staff</p>
    </div>
    <div>
        <a href="/teachers/create" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Add Teacher
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Name</th>
                        <th>Employee ID</th>
                        <th>Department</th>
                        <th>Phone</th>
                        <th>Experience</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($teachers as $teacher): ?>
                    <tr>
                        <td>
                            <?php if (!empty($teacher['photo'])): ?>
                                <img src="<?php echo Core\View::asset('uploads/teachers/' . $teacher['photo']); ?>" 
                                     class="rounded-circle" width="40" height="40">
                            <?php else: ?>
                                <div class="bg-success rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                    <i class="fas fa-chalkboard-teacher text-white"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?php echo $teacher['name']; ?></strong>
                            <br><small class="text-muted"><?php echo $teacher['qualification']; ?></small>
                        </td>
                        <td><span class="badge bg-secondary"><?php echo $teacher['employee_id']; ?></span></td>
                        <td><?php echo $teacher['department']; ?></td>
                        <td><?php echo $teacher['phone']; ?></td>
                        <td><?php echo $teacher['experience_years']; ?> years</td>
                        <td>
                            <span class="badge <?php echo $teacher['status'] === 'active' ? 'bg-success' : 'bg-danger'; ?>">
                                <?php echo ucfirst($teacher['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="/teachers/show/<?php echo $teacher['id']; ?>" class="btn btn-outline-primary">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="/teachers/edit/<?php echo $teacher['id']; ?>" class="btn btn-outline-success">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php Core\View::endSection(); ?>
<?php Core\View::render('layouts.app', ['title' => 'Teachers Management']); ?>
