<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Create New Exam</h4>
        <p class="text-muted mb-0">Set up a new examination</p>
    </div>
    <a href="/exams" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Exams
    </a>
</div>

<form method="POST" class="needs-validation" novalidate>
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-file-alt me-2"></i>Exam Details</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Exam Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Exam Type <span class="text-danger">*</span></label>
                            <select class="form-select" name="exam_type" required>
                                <option value="">Select Type</option>
                                <option value="unit_test">Unit Test</option>
                                <option value="mid_term">Mid Term</option>
                                <option value="final">Final Exam</option>
                                <option value="weekly_test">Weekly Test</option>
                                <option value="assignment">Assignment</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Class <span class="text-danger">*</span></label>
                            <select class="form-select" name="class_id" id="classSelect" required>
                                <option value="">Select Class</option>
                                <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>">
                                    <?php echo $class['name']; ?> <?php echo $class['section']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Subject <span class="text-danger">*</span></label>
                            <select class="form-select" name="subject_id" id="subjectSelect" required>
                                <option value="">Select Subject</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Exam Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="exam_date" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Exam Time</label>
                            <input type="time" class="form-control" name="exam_time">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Total Marks <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="total_marks" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Passing Marks</label>
                            <input type="number" class="form-control" name="passing_marks">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Duration (Minutes)</label>
                            <input type="number" class="form-control" name="duration_minutes" value="180">
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Instructions</label>
                            <textarea class="form-control" name="instructions" rows="4" 
                                      placeholder="Exam instructions for students..."></textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_online">
                                <label class="form-check-label">
                                    This is an online exam
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Actions</h5>
                </div>
                <div class="card-body">
                    <button type="submit" class="btn btn-primary w-100 mb-2">
                        <i class="fas fa-save me-2"></i>Create Exam
                    </button>
                    <a href="/exams" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-times me-2"></i>Cancel
                    </a>
                </div>
            </div>
            
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0">Next Steps</h6>
                </div>
                <div class="card-body">
                    <small class="text-muted">
                        After creating the exam, you can:
                        <ul class="mt-2">
                            <li>Add questions (for online exams)</li>
                            <li>Schedule the exam</li>
                            <li>Enter results</li>
                            <li>Publish results</li>
                        </ul>
                    </small>
                </div>
            </div>
        </div>
    </div>
</form>

<?php Core\View::endSection(); ?>

<?php Core\View::section('scripts'); ?>
<script>
// Load subjects when class changes
document.getElementById('classSelect').addEventListener('change', function() {
    const classId = this.value;
    const subjectSelect = document.getElementById('subjectSelect');
    
    // Clear subjects
    subjectSelect.innerHTML = '<option value="">Loading subjects...</option>';
    
    if (classId) {
        fetch(`/api/classes/${classId}/subjects`)
            .then(response => response.json())
            .then(subjects => {
                subjectSelect.innerHTML = '<option value="">Select Subject</option>';
                subjects.forEach(subject => {
                    subjectSelect.innerHTML += `<option value="${subject.id}">${subject.name}</option>`;
                });
            })
            .catch(error => {
                subjectSelect.innerHTML = '<option value="">Error loading subjects</option>';
            });
    } else {
        subjectSelect.innerHTML = '<option value="">Select Subject</option>';
    }
});
</script>
<?php Core\View::endSection(); ?>

<?php Core\View::render('layouts.app', ['title' => 'Create New Exam']); ?>
