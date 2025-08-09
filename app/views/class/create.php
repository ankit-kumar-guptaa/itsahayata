<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Create New Class</h4>
        <p class="text-muted mb-0">Set up a new class section</p>
    </div>
    <a href="/classes" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Classes
    </a>
</div>

<form method="POST" class="needs-validation" novalidate>
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-door-open me-2"></i>Class Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Class Name <span class="text-danger">*</span></label>
                            <select class="form-select <?php echo isset($_SESSION['errors']['name']) ? 'is-invalid' : ''; ?>" 
                                    name="name" required>
                                <option value="">Select Class</option>
                                <option value="Nursery" <?php echo ($_SESSION['old_data']['name'] ?? '') === 'Nursery' ? 'selected' : ''; ?>>Nursery</option>
                                <option value="LKG" <?php echo ($_SESSION['old_data']['name'] ?? '') === 'LKG' ? 'selected' : ''; ?>>LKG</option>
                                <option value="UKG" <?php echo ($_SESSION['old_data']['name'] ?? '') === 'UKG' ? 'selected' : ''; ?>>UKG</option>
                                <option value="Class 1" <?php echo ($_SESSION['old_data']['name'] ?? '') === 'Class 1' ? 'selected' : ''; ?>>Class 1</option>
                                <option value="Class 2" <?php echo ($_SESSION['old_data']['name'] ?? '') === 'Class 2' ? 'selected' : ''; ?>>Class 2</option>
                                <option value="Class 3" <?php echo ($_SESSION['old_data']['name'] ?? '') === 'Class 3' ? 'selected' : ''; ?>>Class 3</option>
                                <option value="Class 4" <?php echo ($_SESSION['old_data']['name'] ?? '') === 'Class 4' ? 'selected' : ''; ?>>Class 4</option>
                                <option value="Class 5" <?php echo ($_SESSION['old_data']['name'] ?? '') === 'Class 5' ? 'selected' : ''; ?>>Class 5</option>
                                <option value="Class 6" <?php echo ($_SESSION['old_data']['name'] ?? '') === 'Class 6' ? 'selected' : ''; ?>>Class 6</option>
                                <option value="Class 7" <?php echo ($_SESSION['old_data']['name'] ?? '') === 'Class 7' ? 'selected' : ''; ?>>Class 7</option>
                                <option value="Class 8" <?php echo ($_SESSION['old_data']['name'] ?? '') === 'Class 8' ? 'selected' : ''; ?>>Class 8</option>
                                <option value="Class 9" <?php echo ($_SESSION['old_data']['name'] ?? '') === 'Class 9' ? 'selected' : ''; ?>>Class 9</option>
                                <option value="Class 10" <?php echo ($_SESSION['old_data']['name'] ?? '') === 'Class 10' ? 'selected' : ''; ?>>Class 10</option>
                                <option value="Class 11" <?php echo ($_SESSION['old_data']['name'] ?? '') === 'Class 11' ? 'selected' : ''; ?>>Class 11</option>
                                <option value="Class 12" <?php echo ($_SESSION['old_data']['name'] ?? '') === 'Class 12' ? 'selected' : ''; ?>>Class 12</option>
                            </select>
                            <?php if (isset($_SESSION['errors']['name'])): ?>
                                <div class="invalid-feedback"><?php echo $_SESSION['errors']['name']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Section <span class="text-danger">*</span></label>
                            <select class="form-select <?php echo isset($_SESSION['errors']['section']) ? 'is-invalid' : ''; ?>" 
                                    name="section" required>
                                <option value="">Select Section</option>
                                <option value="A" <?php echo ($_SESSION['old_data']['section'] ?? '') === 'A' ? 'selected' : ''; ?>>A</option>
                                <option value="B" <?php echo ($_SESSION['old_data']['section'] ?? '') === 'B' ? 'selected' : ''; ?>>B</option>
                                <option value="C" <?php echo ($_SESSION['old_data']['section'] ?? '') === 'C' ? 'selected' : ''; ?>>C</option>
                                <option value="D" <?php echo ($_SESSION['old_data']['section'] ?? '') === 'D' ? 'selected' : ''; ?>>D</option>
                                <option value="E" <?php echo ($_SESSION['old_data']['section'] ?? '') === 'E' ? 'selected' : ''; ?>>E</option>
                            </select>
                            <?php if (isset($_SESSION['errors']['section'])): ?>
                                <div class="invalid-feedback"><?php echo $_SESSION['errors']['section']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Class Teacher</label>
                            <select class="form-select" name="class_teacher_id">
                                <option value="">Select Class Teacher</option>
                                <?php foreach ($teachers as $teacher): ?>
                                <option value="<?php echo $teacher['id']; ?>" 
                                        <?php echo ($_SESSION['old_data']['class_teacher_id'] ?? '') == $teacher['id'] ? 'selected' : ''; ?>>
                                    <?php echo $teacher['name']; ?> - <?php echo $teacher['department']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Academic Year</label>
                            <select class="form-select" name="academic_year">
                                <?php 
                                $currentYear = Core\Helper::getCurrentAcademicYear();
                                $years = [
                                    '2024-25',
                                    '2025-26',
                                    '2026-27'
                                ];
                                ?>
                                <?php foreach ($years as $year): ?>
                                <option value="<?php echo $year; ?>" 
                                        <?php echo ($year === $currentYear) ? 'selected' : ''; ?>>
                                    <?php echo $year; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Room Number</label>
                            <input type="text" class="form-control" name="room_number" 
                                   value="<?php echo $_SESSION['old_data']['room_number'] ?? ''; ?>"
                                   placeholder="e.g., 101, Lab-1, Ground Floor">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Capacity</label>
                            <input type="number" class="form-control" name="capacity" 
                                   value="<?php echo $_SESSION['old_data']['capacity'] ?? 50; ?>" 
                                   min="10" max="100">
                            <div class="form-text">Maximum number of students</div>
                        </div>
                        
                        <div class="col-12 mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" 
                                      placeholder="Optional description or notes about the class"><?php echo $_SESSION['old_data']['description'] ?? ''; ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <!-- Default Subjects -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-book me-2"></i>Default Subjects</h5>
                </div>
                <div class="card-body">
                    <div class="form-text mb-3">Select subjects to add automatically</div>
                    
                    <div id="subjectsList">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="subjects[]" value="English" id="english" checked>
                            <label class="form-check-label" for="english">English</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="subjects[]" value="Mathematics" id="math" checked>
                            <label class="form-check-label" for="math">Mathematics</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="subjects[]" value="Science" id="science">
                            <label class="form-check-label" for="science">Science</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="subjects[]" value="Social Studies" id="social">
                            <label class="form-check-label" for="social">Social Studies</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="subjects[]" value="Hindi" id="hindi">
                            <label class="form-check-label" for="hindi">Hindi</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="subjects[]" value="Computer Science" id="computer">
                            <label class="form-check-label" for="computer">Computer Science</label>
                        </div>
                    </div>
                    
                    <div class="mt-3">
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="selectAllSubjects()">
                            Select All
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="deselectAllSubjects()">
                            Deselect All
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="card">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary w-100 mb-2">
                        <i class="fas fa-save me-2"></i>Create Class
                    </button>
                    <a href="/classes" class="btn btn-outline-secondary w-100">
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
// Update subjects based on class selection
document.querySelector('select[name="name"]').addEventListener('change', function() {
    const className = this.value;
    updateSubjectsForClass(className);
});

function updateSubjectsForClass(className) {
    const subjectsList = document.getElementById('subjectsList');
    let subjects = [];
    
    // Define subjects based on class
    if (className.includes('Nursery') || className.includes('LKG') || className.includes('UKG')) {
        subjects = ['English', 'Mathematics', 'Drawing', 'Rhymes', 'Games'];
    } else if (className.includes('Class 1') || className.includes('Class 2')) {
        subjects = ['English', 'Mathematics', 'Hindi', 'EVS', 'Drawing'];
    } else if (className.includes('Class 3') || className.includes('Class 4') || className.includes('Class 5')) {
        subjects = ['English', 'Mathematics', 'Hindi', 'EVS', 'Computer', 'Art'];
    } else if (className.includes('Class 6') || className.includes('Class 7') || className.includes('Class 8')) {
        subjects = ['English', 'Mathematics', 'Hindi', 'Science', 'Social Studies', 'Computer Science'];
    } else if (className.includes('Class 9') || className.includes('Class 10')) {
        subjects = ['English', 'Mathematics', 'Hindi', 'Science', 'Social Studies', 'Computer Science', 'Physical Education'];
    } else if (className.includes('Class 11') || className.includes('Class 12')) {
        subjects = ['English', 'Mathematics', 'Physics', 'Chemistry', 'Biology', 'Computer Science', 'Economics', 'Accounts'];
    }
    
    // Update subjects list
    let html = '';
    subjects.forEach((subject, index) => {
        const id = subject.toLowerCase().replace(' ', '_');
        const checked = index < 3 ? 'checked' : ''; // Check first 3 by default
        html += `
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="subjects[]" value="${subject}" id="${id}" ${checked}>
                <label class="form-check-label" for="${id}">${subject}</label>
            </div>
        `;
    });
    
    subjectsList.innerHTML = html;
}

function selectAllSubjects() {
    document.querySelectorAll('input[name="subjects[]"]').forEach(cb => cb.checked = true);
}

function deselectAllSubjects() {
    document.querySelectorAll('input[name="subjects[]"]').forEach(cb => cb.checked = false);
}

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
Core\View::render('layouts.app', ['title' => 'Create New Class']); 
?>
