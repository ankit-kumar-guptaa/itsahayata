<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Fee Management</h4>
        <p class="text-muted mb-0">Manage student fees and payments</p>
    </div>
    <div>
        <a href="/fees/structure" class="btn btn-outline-primary me-2">
            <i class="fas fa-cog me-2"></i>Fee Structure
        </a>
        <a href="/fees/collect" class="btn btn-primary">
            <i class="fas fa-money-bill me-2"></i>Collect Payment
        </a>
    </div>
</div>

<!-- Stats Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body text-center">
                <h3>₹<?php echo number_format($totals['total_amount'] ?? 0); ?></h3>
                <p class="mb-0">Total Amount</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body text-center">
                <h3>₹<?php echo number_format($totals['collected_amount'] ?? 0); ?></h3>
                <p class="mb-0">Collected</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body text-center">
                <h3>₹<?php echo number_format($totals['pending_amount'] ?? 0); ?></h3>
                <p class="mb-0">Pending</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body text-center">
                <h3><?php echo $totals['collection_percentage'] ?? 0; ?>%</h3>
                <p class="mb-0">Collection Rate</p>
            </div>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Class</label>
                <select name="class_id" class="form-select">
                    <option value="">All Classes</option>
                    <?php foreach ($classes as $class): ?>
                    <option value="<?php echo $class['id']; ?>" <?php echo ($selected_class == $class['id']) ? 'selected' : ''; ?>>
                        <?php echo $class['name']; ?> <?php echo $class['section']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo ($selected_status == 'pending') ? 'selected' : ''; ?>>Pending</option>
                    <option value="paid" <?php echo ($selected_status == 'paid') ? 'selected' : ''; ?>>Paid</option>
                    <option value="overdue" <?php echo ($selected_status == 'overdue') ? 'selected' : ''; ?>>Overdue</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">Filter</button>
            </div>
            <div class="col-md-2">
                <a href="/fees" class="btn btn-outline-secondary w-100">Clear</a>
            </div>
        </form>
    </div>
</div>

<!-- Fees Table -->
<div class="card">
    <div class="card-body">
        <?php if (!empty($fees)): ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Class</th>
                        <th>Fee Type</th>
                        <th>Amount</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($fees as $fee): ?>
                    <tr>
                        <td>
                            <div>
                                <strong><?php echo $fee['student_name']; ?></strong>
                                <br><small class="text-muted">Roll: <?php echo $fee['roll_number']; ?></small>
                            </div>
                        </td>
                        <td><?php echo $fee['class_name']; ?></td>
                        <td><?php echo $fee['fee_type_name']; ?></td>
                        <td>₹<?php echo number_format($fee['amount']); ?></td>
                        <td>₹<?php echo number_format($fee['paid_amount']); ?></td>
                        <td>₹<?php echo number_format($fee['amount'] - $fee['paid_amount']); ?></td>
                        <td>
                            <?php 
                            $dueDate = strtotime($fee['due_date']);
                            $today = strtotime(date('Y-m-d'));
                            $class = $dueDate < $today ? 'text-danger' : 'text-muted';
                            ?>
                            <span class="<?php echo $class; ?>">
                                <?php echo date('M d, Y', $dueDate); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?php 
                                echo $fee['payment_status'] === 'paid' ? 'bg-success' : 
                                    ($fee['payment_status'] === 'partial' ? 'bg-warning' : 
                                    ($fee['payment_status'] === 'overdue' ? 'bg-danger' : 'bg-secondary')); 
                            ?>">
                                <?php echo ucfirst($fee['payment_status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <?php if ($fee['payment_status'] !== 'paid'): ?>
                                <a href="/fees/collect?fee_id=<?php echo $fee['id']; ?>" class="btn btn-outline-success" title="Collect Payment">
                                    <i class="fas fa-money-bill"></i>
                                </a>
                                <?php endif; ?>
                                <a href="/fees/receipt/<?php echo $fee['id']; ?>" class="btn btn-outline-primary" title="Receipt">
                                    <i class="fas fa-receipt"></i>
                                </a>
                                <a href="/fees/student/<?php echo $fee['student_id']; ?>" class="btn btn-outline-info" title="Student Fees">
                                    <i class="fas fa-user"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-money-bill fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">No Fee Records Found</h5>
            <p class="text-muted">Generate fees or adjust your filters</p>
            <a href="/fees/structure" class="btn btn-primary">
                <i class="fas fa-cog me-2"></i>Manage Fee Structure
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php Core\View::endSection(); ?>
<?php Core\View::render('layouts.app', ['title' => 'Fee Management']); ?>
