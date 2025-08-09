<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Mark Attendance</h4>
        <p class="text-muted mb-0">Record student attendance</p>
    </div>
</div>

<!-- Class & Date Selection -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Select Class</label>
                <select name="class_id" class="form-select" onchange="this.form.submit()">
                    <option value="">Choose Class</option>
                    <?php foreach ($classes as $class): ?>
                    <option value="<?php echo $class['id']; ?>" <?php echo ($selected_class == $class['id']) ? 'selected' : ''; ?>>
                        <?php echo $class['name']; ?> <?php echo $class['section']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Date</label>
                <input type="date" name="date" class="form-control" value="<?php echo $selected_date; ?>" onchange="this.form.submit()">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary">Load Students</button>
            </div>
        </form>
    </div>
</div>

<?php if (isset($students) && !empty($students)): ?>
<!-- Attendance Form -->
<form method="POST">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Attendance for <?php echo date('M d, Y', strtotime($selected_date)); ?></h5>
            <div>
                <button type="button" class="btn btn-success btn-sm me-2" onclick="markAll('present')">Mark All Present</button>
                <button type="button" class="btn btn-warning btn-sm me-2" onclick="markAll('absent')">Mark All Absent</button>
                <button type="submit" class="btn btn-primary">Save Attendance</button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Roll No</th>
                            <th>Student Name</th>
                            <th>Present</th>
                            <th>Absent</th>
                            <th>Late</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                        <tr>
                            <td><span class="badge bg-secondary"><?php echo $student['roll_number']; ?></span></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-2" 
                                         style="width: 30px; height: 30px;">
                                        <i class="fas fa-user text-white small"></i>
                                    </div>
                                    <?php echo $student['student_name']; ?>
                                </div>
                            </td>
                            <td>
                                <input type="radio" class="form-check-input" 
                                       name="attendance[<?php echo $student['student_id']; ?>][status]" 
                                       value="present" 
                                       <?php echo ($student['status'] ?? '') === 'present' ? 'checked' : ''; ?>>
                            </td>
                            <td>
                                <input type="radio" class="form-check-input" 
                                       name="attendance[<?php echo $student['student_id']; ?>][status]" 
                                       value="absent"
                                       <?php echo ($student['status'] ?? '') === 'absent' ? 'checked' : ''; ?>>
                            </td>
                            <td>
                                <input type="radio" class="form-check-input" 
                                       name="attendance[<?php echo $student['student_id']; ?>][status]" 
                                       value="late"
                                       <?php echo ($student['status'] ?? '') === 'late' ? 'checked' : ''; ?>>
                            </td>
                            <td>
                                <input type="text" class="form-control form-control-sm" 
                                       name="attendance[<?php echo $student['student_id']; ?>][remarks]" 
                                       value="<?php echo $student['remarks'] ?? ''; ?>" 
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
<?php endif; ?>

<?php Core\View::endSection(); ?>

<?php Core\View::section('scripts'); ?>
<script>
function markAll(status) {
    const radios = document.querySelectorAll(`input[value="${status}"]`);
    radios.forEach(radio => {
        radio.checked = true;
    });
}
</script>
<?php Core\View::endSection(); ?>

<?php Core\View::render('layouts.app', ['title' => 'Mark Attendance']); ?>
