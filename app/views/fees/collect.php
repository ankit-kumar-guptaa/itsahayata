<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Collect Payment</h4>
        <p class="text-muted mb-0">Record fee payment</p>
    </div>
    <a href="/fees" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Fees
    </a>
</div>

<?php if (isset($fee)): ?>
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Payment Details</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="fee_id" value="<?php echo $fee['id']; ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Amount to Pay <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">₹</span>
                                <input type="number" class="form-control" name="amount" 
                                       value="<?php echo $fee['amount'] - $fee['paid_amount']; ?>" 
                                       min="1" max="<?php echo $fee['amount'] - $fee['paid_amount']; ?>" 
                                       step="0.01" required>
                            </div>
                            <small class="text-muted">
                                Balance: ₹<?php echo number_format($fee['amount'] - $fee['paid_amount']); ?>
                            </small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Payment Method <span class="text-danger">*</span></label>
                            <select class="form-select" name="payment_method" required>
                                <option value="">Select Method</option>
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                                <option value="online">Online</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="cheque">Cheque</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Transaction ID</label>
                            <input type="text" class="form-control" name="transaction_id" 
                                   placeholder="Optional transaction reference">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Payment Date</label>
                            <input type="date" class="form-control" name="payment_date" 
                                   value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="col-12 mb-3">
                            <label class="form-label">Remarks</label>
                            <textarea class="form-control" name="remarks" rows="3" 
                                      placeholder="Optional payment remarks"></textarea>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-end">
                        <a href="/fees" class="btn btn-outline-secondary me-2">Cancel</a>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-money-bill me-2"></i>Record Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <!-- Fee Summary -->
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Fee Summary</h6>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong><?php echo $fee['student_name']; ?></strong>
                    <br><small class="text-muted">Roll: <?php echo $fee['roll_number']; ?></small>
                    <br><small class="text-muted">Class: <?php echo $fee['class_name']; ?></small>
                </div>
                
                <hr>
                
                <div class="d-flex justify-content-between mb-2">
                    <span>Fee Type:</span>
                    <strong><?php echo $fee['fee_type_name']; ?></strong>
                </div>
                
                <div class="d-flex justify-content-between mb-2">
                    <span>Total Amount:</span>
                    <strong>₹<?php echo number_format($fee['amount']); ?></strong>
                </div>
                
                <div class="d-flex justify-content-between mb-2">
                    <span>Paid Amount:</span>
                    <span class="text-success">₹<?php echo number_format($fee['paid_amount']); ?></span>
                </div>
                
                <div class="d-flex justify-content-between mb-2">
                    <span>Balance:</span>
                    <span class="text-danger">₹<?php echo number_format($fee['amount'] - $fee['paid_amount']); ?></span>
                </div>
                
                <hr>
                
                <div class="d-flex justify-content-between">
                    <span>Due Date:</span>
                    <span class="<?php echo strtotime($fee['due_date']) < strtotime(date('Y-m-d')) ? 'text-danger' : 'text-muted'; ?>">
                        <?php echo date('M d, Y', strtotime($fee['due_date'])); ?>
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
<div class="card">
    <div class="card-body text-center py-5">
        <i class="fas fa-search fa-4x text-muted mb-3"></i>
        <h5 class="text-muted">Select Fee Record</h5>
        <p class="text-muted">Please select a fee record to collect payment</p>
        <a href="/fees" class="btn btn-primary">Browse Fee Records</a>
    </div>
</div>
<?php endif; ?>

<?php Core\View::endSection(); ?>
<?php Core\View::render('layouts.app', ['title' => 'Collect Payment']); ?>
