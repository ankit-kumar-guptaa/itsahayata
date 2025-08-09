<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Result Management</h4>
        <p class="text-muted mb-0">Enter and manage exam results</p>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Exam Name</th>
                        <th>Class</th>
                        <th>Subject</th>
                        <th>Date</th>
                        <th>Total Marks</th>
                        <th>Results</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($exams as $exam): ?>
                    <tr>
                        <td><strong><?php echo $exam['name']; ?></strong></td>
                        <td><?php echo $exam['class_name']; ?></td>
                        <td><?php echo $exam['subject_name']; ?></td>
                        <td><?php echo date('M d, Y', strtotime($exam['exam_date'])); ?></td>
                        <td><?php echo $exam['total_marks']; ?></td>
                        <td>
                            <?php if ($exam['result_count'] > 0): ?>
                                <span class="badge bg-success"><?php echo $exam['result_count']; ?> entered</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Not entered</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($exam['has_results']): ?>
                                <span class="badge bg-info">Results Available</span>
                            <?php else: ?>
                                <span class="badge bg-warning">Pending</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="/results/enter/<?php echo $exam['id']; ?>" class="btn btn-outline-primary" title="Enter Results">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ($exam['has_results']): ?>
                                <a href="/results/show/<?php echo $exam['id']; ?>" class="btn btn-outline-success" title="View Results">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="/results/rank-list/<?php echo $exam['id']; ?>" class="btn btn-outline-info" title="Rank List">
                                    <i class="fas fa-trophy"></i>
                                </a>
                                <?php endif; ?>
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
<?php Core\View::render('layouts.app', ['title' => 'Result Management']); ?>
