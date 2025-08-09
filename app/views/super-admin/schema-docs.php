<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Database Schema Documentation</h4>
        <p class="text-muted mb-0">Complete reference for client database structure</p>
    </div>
    <div>
        <a href="/sa/download-schema" class="btn btn-primary me-2">
            <i class="fas fa-download me-2"></i>Download Schema SQL
        </a>
        <button class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#setupModal">
            <i class="fas fa-question-circle me-2"></i>Setup Guide
        </button>
    </div>
</div>

<!-- Database Overview -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body text-center">
                <h3>15+</h3>
                <p class="mb-0">Tables Created</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body text-center">
                <h3>Auto</h3>
                <p class="mb-0">Database Creation</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body text-center">
                <h3>UTF8MB4</h3>
                <p class="mb-0">Character Set</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body text-center">
                <h3>1</h3>
                <p class="mb-0">Admin User</p>
            </div>
        </div>
    </div>
</div>

<!-- Table Structure -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-table me-2"></i>Database Tables</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <!-- Core Tables -->
            <div class="col-md-6">
                <h6 class="text-primary mb-3">Core Tables</h6>
                
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Table</th>
                                <th>Purpose</th>
                                <th>Records</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>users</code></td>
                                <td>System users (admin, teachers, students)</td>
                                <td>1+</td>
                            </tr>
                            <tr>
                                <td><code>academic_years</code></td>
                                <td>Academic year management</td>
                                <td>1</td>
                            </tr>
                            <tr>
                                <td><code>classes</code></td>
                                <td>Class sections and details</td>
                                <td>0+</td>
                            </tr>
                            <tr>
                                <td><code>subjects</code></td>
                                <td>Subject assignments per class</td>
                                <td>0+</td>
                            </tr>
                            <tr>
                                <td><code>students</code></td>
                                <td>Student profiles and information</td>
                                <td>0+</td>
                            </tr>
                            <tr>
                                <td><code>teachers</code></td>
                                <td>Teacher profiles and information</td>
                                <td>0+</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Academic Tables -->
            <div class="col-md-6">
                <h6 class="text-success mb-3">Academic Tables</h6>
                
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Table</th>
                                <th>Purpose</th>
                                <th>Records</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>attendance</code></td>
                                <td>Daily attendance tracking</td>
                                <td>0+</td>
                            </tr>
                            <tr>
                                <td><code>exams</code></td>
                                <td>Examination management</td>
                                <td>0+</td>
                            </tr>
                            <tr>
                                <td><code>results</code></td>
                                <td>Exam results and grades</td>
                                <td>0+</td>
                            </tr>
                            <tr>
                                <td><code>fees</code></td>
                                <td>Fee structure management</td>
                                <td>0+</td>
                            </tr>
                            <tr>
                                <td><code>fee_payments</code></td>
                                <td>Payment tracking</td>
                                <td>0+</td>
                            </tr>
                            <tr>
                                <td><code>library_books</code></td>
                                <td>Library book management</td>
                                <td>0+</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Default Data -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-database me-2"></i>Default Data Inserted</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <h6>Academic Year</h6>
                <div class="bg-light p-3 rounded">
                    <code>
                        INSERT INTO academic_years (year_name, start_date, end_date, is_current) <br>
                        VALUES ('2024-25', '2024-04-01', '2025-03-31', TRUE);
                    </code>
                </div>
            </div>
            
            <div class="col-md-6">
                <h6>Admin User</h6>
                <div class="bg-light p-3 rounded">
                    <code>
                        INSERT INTO users (user_type, name, email, password) <br>
                        VALUES ('admin', 'Client Admin Name', 'admin@client.com', 'hashed_password');
                    </code>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Database Naming Convention -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-tag me-2"></i>Database Naming Convention</h5>
    </div>
    <div class="card-body">
        <div class="alert alert-info">
            <h6><i class="fas fa-info-circle me-2"></i>Auto-Generated Database Names</h6>
            <p class="mb-2">Each client gets a unique database with the naming pattern:</p>
            <div class="bg-dark text-light p-2 rounded">
                <code>client_{domain_name}_{timestamp}</code>
            </div>
            <p class="mt-2 mb-0">
                <strong>Example:</strong> Domain "demoschool.com" becomes "client_demoschool_com_1691234567"
            </p>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <h6>Benefits:</h6>
                <ul class="small">
                    <li>Unique database per client</li>
                    <li>Data isolation and security</li>
                    <li>Easy backup and restoration</li>
                    <li>Individual customization possible</li>
                </ul>
            </div>
            
            <div class="col-md-6">
                <h6>Considerations:</h6>
                <ul class="small">
                    <li>Each database ~50-100KB initially</li>
                    <li>Automatic schema deployment</li>
                    <li>Admin user created per database</li>
                    <li>UTF8MB4 charset for emoji support</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Setup Modal -->
<div class="modal fade" id="setupModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Client Database Setup Guide</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <h6>Automatic Setup Process:</h6>
                <ol>
                    <li><strong>Client Creation:</strong> When you create a new client, the system automatically:
                        <ul>
                            <li>Generates a unique database name</li>
                            <li>Creates the database with UTF8MB4 charset</li>
                            <li>Imports the complete schema (15+ tables)</li>
                            <li>Creates default admin user</li>
                            <li>Inserts initial academic year data</li>
                        </ul>
                    </li>
                    <li><strong>Admin Access:</strong> Client admin can immediately login with:
                        <ul>
                            <li>Email: As provided during client creation</li>
                            <li>Password: Auto-generated (sent via email)</li>
                        </ul>
                    </li>
                    <li><strong>Ready to Use:</strong> Client system is immediately operational</li>
                </ol>
                
                <div class="alert alert-warning mt-3">
                    <h6><i class="fas fa-exclamation-triangle me-2"></i>Requirements</h6>
                    <ul class="mb-0">
                        <li>MySQL 5.7+ or MariaDB 10.3+</li>
                        <li>Root database access configured</li>
                        <li>Schema file available at: <code>storage/sql/tenant_schema.sql</code></li>
                    </ul>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <a href="/sa/download-schema" class="btn btn-primary">Download Schema</a>
            </div>
        </div>
    </div>
</div>

<?php Core\View::endSection(); ?>
<?php Core\View::render('layouts.super-admin', ['title' => 'Schema Documentation']); ?>
