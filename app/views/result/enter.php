<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Enter Results - <?php echo $exam['name']; ?></h4>
        <p class="text-muted mb-0"><?php echo $exam['class_name']; ?> - <?php echo $exam['subject_name']; ?></p>
    </div>
    <a href="/results" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Results
    </a>
</div>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body text-center">
                <h3><?php echo $exam['total_marks']; ?></h3>
                <p class="mb-0">Total Marks</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body text-center">
                <h3><?php echo $exam['passing_marks'] ?? 35; ?></h3>
                <p class="mb-0">Passing Marks</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body text-center">
                <h3><?php echo count($students); ?></h3>
                <p class="mb-0">Total Students</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body text-center">
                <h3><?php echo count($existing_results); ?></h3>
                <p class="mb-0">Results Entered</p>
            </div>
        </div>
    </div>
</div>

<form method="POST">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Student Results</h5>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save me-2"></i>Save Results
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Roll No</th>
                            <th>Student Name</th>
                            <th>Marks Obtained</th>
                            <th>Percentage</th>
                            <th>Grade</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                        <?php $existingResult = $existing_results[$student['id']] ?? null; ?>
                        <tr>
                            <td><span class="badge bg-secondary"><?php echo $student['roll_number']; ?></span></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-2" 
                                         style="width: 30px; height: 30px;">
                                        <i class="fas fa-user text-white small"></i>
                                    </div>
                                    <?php echo $student['name']; ?>
                                </div>
                            </td>
                            <td>
                                <input type="number" class="form-control form-control-sm marks-input" 
                                       name="marks[<?php echo $student['id']; ?>]" 
                                       value="<?php echo $existingResult['marks_obtained'] ?? ''; ?>"
                                       min="0" max="<?php echo $exam['total_marks']; ?>" 
                                       step="0.01"
                                       data-total="<?php echo $exam['total_marks']; ?>"
                                       data-student="<?php echo $student['id']; ?>"
                                       placeholder="0">
                            </td>
                            <td>
                                <span class="percentage-display" id="percentage_<?php echo $student['id']; ?>">
                                    <?php echo $existingResult ? $existingResult['percentage'] . '%' : '-'; ?>
                                </span>
                            </td>
                            <td>
                                <span class="grade-display" id="grade_<?php echo $student['id']; ?>">
                                    <?php echo $existingResult['grade'] ?? '-'; ?>
                                </span>
                            </td>
                            <td>
                                <input type="text" class="form-control form-control-sm" 
                                       name="remarks[<?php echo $student['id']; ?>]" 
                                       value="<?php echo $existingResult['remarks'] ?? ''; ?>"
                                       placeholder="Optional remarks">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</form>

<?php Core\View::endSection(); ?>

<?php Core\View::section('scripts'); ?>
<script>
// Calculate percentage and grade on marks input
document.querySelectorAll('.marks-input').forEach(input => {
    input.addEventListener('input', function() {
        const marks = parseFloat(this.value) || 0;
        const total = parseFloat(this.getAttribute('data-total'));
        const studentId = this.getAttribute('data-student');
        
        const percentage = total > 0 ? ((marks / total) * 100).toFixed(2) : 0;
        const grade = calculateGrade(percentage);
        
        document.getElementById('percentage_' + studentId).textContent = percentage + '%';
        document.getElementById('grade_' + studentId).textContent = grade;
        
        // Highlight row based on result
        const row = this.closest('tr');
        row.classList.remove('table-success', 'table-danger', 'table-warning');
        
        if (marks >= <?php echo $exam['passing_marks'] ?? 35; ?>) {
            row.classList.add('table-success');
        } else if (marks > 0) {
            row.classList.add('table-danger');
        }
    });
    
    // Trigger calculation for existing values
    if (input.value) {
        input.dispatchEvent(new Event('input'));
    }
});

function calculateGrade(percentage) {
    if (percentage >= 90) return 'A+';
    if (percentage >= 80) return 'A';
    if (percentage >= 70) return 'B+';
    if (percentage >= 60) return 'B';
    if (percentage >= 50) return 'C+';
    if (percentage >= 40) return 'C';
    if (percentage >= 35) return 'D';
    return 'F';
}
</script>
<?php Core\View::endSection(); ?>

<?php Core\View::render('layouts.app', ['title' => 'Enter Results']); ?>
