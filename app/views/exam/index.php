<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Exam Management</h4>
        <p class="text-muted mb-0">Create and manage examinations</p>
    </div>
    <a href="/exams/create" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Create Exam
    </a>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Exam Name</th>
                        <th>Type</th>
                        <th>Class</th>
                        <th>Subject</th>
                        <th>Date</th>
                        <th>Marks</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($exams as $exam): ?>
                    <tr>
                        <td><strong><?php echo $exam['name']; ?></strong></td>
                        <td><span class="badge bg-info"><?php echo ucwords(str_replace('_', ' ', $exam['exam_type'])); ?></span></td>
                        <td><?php echo $exam['class_name']; ?></td>
                        <td><?php echo $exam['subject_name']; ?></td>
                        <td><?php echo date('M d, Y', strtotime($exam['exam_date'])); ?></td>
                        <td><?php echo $exam['total_marks']; ?></td>
                        <td>
                            <span class="badge <?php 
                                echo $exam['status'] === 'completed' ? 'bg-success' : 
                                    ($exam['status'] === 'ongoing' ? 'bg-warning' : 'bg-secondary'); 
                            ?>">
                                <?php echo ucfirst($exam['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="/exams/show/<?php echo $exam['id']; ?>" class="btn btn-outline-primary">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="/exams/questions/<?php echo $exam['id']; ?>" class="btn btn-outline-info">
                                    <i class="fas fa-question"></i>
                                </a>
                                <a href="/results/enter/<?php echo $exam['id']; ?>" class="btn btn-outline-success">
                                    <i class="fas fa-chart-bar"></i>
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
<?php Core\View::render('layouts.app', ['title' => 'Exam Management']); ?>
