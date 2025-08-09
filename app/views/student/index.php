<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Students Management</h4>
        <p class="text-muted mb-0">Manage all student records</p>
    </div>
    <div>
        <a href="/students/create" class="btn btn-primary me-2">
            <i class="fas fa-plus me-2"></i>Add Student
        </a>
        <div class="btn-group">
            <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                <i class="fas fa-download me-2"></i>Export
            </button>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item" href="/students?export=csv">
                    <i class="fas fa-file-csv me-2"></i>Export CSV
                </a></li>
                <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#importModal">
                    <i class="fas fa-upload me-2"></i>Import CSV
                </a></li>
            </ul>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Search Students</label>
                <input type="text" class="form-control" name="search" 
                       value="<?php echo $search ?? ''; ?>" placeholder="Name, Roll No, Email...">
            </div>
            <div class="col-md-3">
                <label class="form-label">Filter by Class</label>
                <select name="class_id" class="form-select">
                    <option value="">All Classes</option>
                    <?php foreach ($classes as $class): ?>
                    <option value="<?php echo $class['id']; ?>" <?php echo ($selected_class == $class['id']) ? 'selected' : ''; ?>>
                        <?php echo $class['name']; ?> <?php echo $class['section']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search me-2"></i>Search
                </button>
            </div>
            <div class="col-md-2">
                <a href="/students" class="btn btn-outline-secondary w-100">
                    <i class="fas fa-times me-2"></i>Clear
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Students Table -->
<div class="card">
    <div class="card-body">
        <?php if (!empty($students)): ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>
                            <input type="checkbox" id="selectAll" class="form-check-input">
                        </th>
                        <th>Photo</th>
                        <th>Name</th>
                        <th>Roll No</th>
                        <th>Class</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                    <tr>
                        <td>
                            <input type="checkbox" class="form-check-input student-checkbox" value="<?php echo $student['id']; ?>">
                        </td>
                        <td>
                            <?php if (!empty($student['photo'])): ?>
                                <img src="<?php echo Core\View::asset('uploads/students/' . $student['photo']); ?>" 
                                     class="rounded-circle" width="40" height="40" alt="Photo">
                            <?php else: ?>
                                <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                    <i class="fas fa-user text-white"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div>
                                <strong><?php echo $student['name']; ?></strong>
                                <?php if ($student['parent_name']): ?>
                                <br><small class="text-muted">Parent: <?php echo $student['parent_name']; ?></small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td><span class="badge bg-secondary"><?php echo $student['roll_number']; ?></span></td>
                        <td><?php echo $student['class_name']; ?> <?php echo $student['section']; ?></td>
                        <td><?php echo $student['email'] ?: '<span class="text-muted">Not provided</span>'; ?></td>
                        <td><?php echo $student['phone'] ?: $student['parent_phone']; ?></td>
                        <td>
                            <span class="badge <?php echo $student['status'] === 'active' ? 'bg-success' : 'bg-danger'; ?>">
                                <?php echo ucfirst($student['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="/students/show/<?php echo $student['id']; ?>" class="btn btn-outline-primary" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="/students/edit/<?php echo $student['id']; ?>" class="btn btn-outline-success" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button class="btn btn-outline-danger" onclick="confirmDelete(<?php echo $student['id']; ?>)" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Bulk Actions -->
        <div class="mt-3" id="bulkActions" style="display: none;">
            <div class="d-flex align-items-center">
                <span class="me-3" id="selectedCount">0 students selected</span>
                <button class="btn btn-warning btn-sm me-2" onclick="showPromoteModal()">
                    <i class="fas fa-level-up-alt me-1"></i>Promote
                </button>
                <button class="btn btn-danger btn-sm" onclick="bulkDelete()">
                    <i class="fas fa-trash me-1"></i>Delete Selected
                </button>
            </div>
        </div>
        
        <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-user-graduate fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">No Students Found</h5>
            <p class="text-muted">Start by adding your first student</p>
            <a href="/students/create" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Add Student
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Import Modal -->
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Import Students</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="/students/bulk-import" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">CSV File</label>
                        <input type="file" class="form-control" name="import_file" accept=".csv" required>
                        <div class="form-text">
                            Download <a href="<?php echo Core\View::asset('templates/student_import_template.csv'); ?>">sample template</a>
                        </div>
                    </div>
                    <div class="alert alert-info">
                        <small>
                            <strong>CSV Format:</strong> Name, Email, Phone, Roll Number, Class ID, Parent Name, Parent Phone
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Import Students</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Promote Modal -->
<div class="modal fade" id="promoteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Promote Students</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="/students/promote">
                <div class="modal-body">
                    <p>Promote selected students to:</p>
                    <select name="new_class_id" class="form-select" required>
                        <option value="">Select Target Class</option>
                        <?php foreach ($classes as $class): ?>
                        <option value="<?php echo $class['id']; ?>">
                            <?php echo $class['name']; ?> <?php echo $class['section']; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="student_ids" id="promoteStudentIds">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Promote Students</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php Core\View::endSection(); ?>

<?php Core\View::section('scripts'); ?>
<script>
// Select All functionality
document.getElementById('selectAll').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.student-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = this.checked;
    });
    updateBulkActions();
});

// Individual checkbox change
document.querySelectorAll('.student-checkbox').forEach(checkbox => {
    checkbox.addEventListener('change', updateBulkActions);
});

function updateBulkActions() {
    const checked = document.querySelectorAll('.student-checkbox:checked');
    const bulkActions = document.getElementById('bulkActions');
    const selectedCount = document.getElementById('selectedCount');
    
    if (checked.length > 0) {
        bulkActions.style.display = 'block';
        selectedCount.textContent = `${checked.length} student${checked.length > 1 ? 's' : ''} selected`;
    } else {
        bulkActions.style.display = 'none';
    }
}

function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this student? This action cannot be undone.')) {
        window.location.href = `/students/delete/${id}`;
    }
}

function showPromoteModal() {
    const checked = document.querySelectorAll('.student-checkbox:checked');
    const ids = Array.from(checked).map(cb => cb.value);
    
    document.getElementById('promoteStudentIds').value = ids.join(',');
    new bootstrap.Modal(document.getElementById('promoteModal')).show();
}

function bulkDelete() {
    const checked = document.querySelectorAll('.student-checkbox:checked');
    if (confirm(`Are you sure you want to delete ${checked.length} selected students? This action cannot be undone.`)) {
        const ids = Array.from(checked).map(cb => cb.value);
        // Create form and submit
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/students/bulk-delete';
        
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'student_ids';
        input.value = ids.join(',');
        
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
    }
}
</script>
<?php Core\View::endSection(); ?>

<?php Core\View::render('layouts.app', ['title' => 'Students Management']); ?>
