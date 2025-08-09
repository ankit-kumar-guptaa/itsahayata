<!-- Schema Documentation Modal -->
<div class="modal fade" id="schemaModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-database me-2"></i>Database Schema Created Successfully
                </h5>
            </div>
            <div class="modal-body">
                <div class="alert alert-success">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-check-circle fa-3x me-3"></i>
                        <div>
                            <h5>Client Database Created Successfully!</h5>
                            <p class="mb-0">Database "<strong id="modalDbName"></strong>" has been created with complete schema and admin user.</p>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <h6><i class="fas fa-list me-2"></i>Tables Created (15 total):</h6>
                        <div class="row">
                            <div class="col-6">
                                <ul class="list-unstyled small">
                                    <li><i class="fas fa-check text-success me-1"></i>users</li>
                                    <li><i class="fas fa-check text-success me-1"></i>academic_years</li>
                                    <li><i class="fas fa-check text-success me-1"></i>classes</li>
                                    <li><i class="fas fa-check text-success me-1"></i>subjects</li>
                                    <li><i class="fas fa-check text-success me-1"></i>students</li>
                                    <li><i class="fas fa-check text-success me-1"></i>teachers</li>
                                    <li><i class="fas fa-check text-success me-1"></i>attendance</li>
                                    <li><i class="fas fa-check text-success me-1"></i>exams</li>
                                </ul>
                            </div>
                            <div class="col-6">
                                <ul class="list-unstyled small">
                                    <li><i class="fas fa-check text-success me-1"></i>results</li>
                                    <li><i class="fas fa-check text-success me-1"></i>fee_types</li>
                                    <li><i class="fas fa-check text-success me-1"></i>student_fees</li>
                                    <li><i class="fas fa-check text-success me-1"></i>fee_payments</li>
                                    <li><i class="fas fa-check text-success me-1"></i>library_books</li>
                                    <li><i class="fas fa-check text-success me-1"></i>library_issues</li>
                                    <li><i class="fas fa-check text-success me-1"></i>notifications</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <h6><i class="fas fa-cog me-2"></i>Setup Details:</h6>
                        <ul class="list-unstyled small">
                            <li><i class="fas fa-database text-primary me-2"></i>Charset: UTF8MB4 (emoji support)</li>
                            <li><i class="fas fa-shield-alt text-success me-2"></i>Admin user created</li>
                            <li><i class="fas fa-calendar text-info me-2"></i>Academic year 2024-25 added</li>
                            <li><i class="fas fa-money-bill text-warning me-2"></i>Sample fee types inserted</li>
                            <li><i class="fas fa-lock text-secondary me-2"></i>Data isolation enabled</li>
                            <li><i class="fas fa-envelope text-primary me-2"></i>Welcome email sent</li>
                        </ul>
                        
                        <h6 class="mt-3"><i class="fas fa-user-shield me-2"></i>Admin Access:</h6>
                        <div class="bg-light p-2 rounded small">
                            <strong>URL:</strong> <span id="modalClientUrl"></span><br>
                            <strong>Email:</strong> <span id="modalAdminEmail"></span><br>
                            <strong>Password:</strong> <span id="modalAdminPassword"></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success" onclick="window.location.href='/sa/clients'">
                    <i class="fas fa-list me-2"></i>View All Clients
                </button>
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">
                    <i class="fas fa-check me-2"></i>Got It!
                </button>
            </div>
        </div>
    </div>
</div>
