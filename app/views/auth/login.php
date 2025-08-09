<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo $_SESSION['CLIENT_NAME'] ?? 'IT Sahayata'; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            max-width: 900px;
            width: 100%;
        }
        
        .login-left {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: white;
            padding: 60px 40px;
            text-align: center;
            position: relative;
        }
        
        .login-left::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 200%;
            background: rgba(255, 255, 255, 0.1);
            transform: rotate(45deg);
        }
        
        .login-right {
            padding: 60px 40px;
        }
        
        .brand-logo {
            font-size: 3rem;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
        }
        
        .brand-title {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 10px;
            position: relative;
            z-index: 1;
        }
        
        .brand-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }
        
        .form-floating {
            margin-bottom: 20px;
        }
        
        .form-control {
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 16px;
            transition: all 0.2s ease;
        }
        
        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        .btn-login {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            border: none;
            border-radius: 12px;
            padding: 12px 30px;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.2s ease;
            width: 100%;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.3);
        }
        
        .form-check-input:checked {
            background-color: #2563eb;
            border-color: #2563eb;
        }
        
        .alert {
            border: none;
            border-radius: 12px;
            padding: 16px 20px;
        }
        
        .institute-info {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 20px;
            margin-top: 30px;
            position: relative;
            z-index: 1;
        }
        
        @media (max-width: 768px) {
            .login-left {
                padding: 40px 30px;
            }
            
            .login-right {
                padding: 40px 30px;
            }
            
            .brand-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="row g-0">
                <!-- Left Side - Branding -->
                <div class="col-lg-5 login-left">
                    <div class="brand-logo">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h1 class="brand-title">IT Sahayata</h1>
                    <p class="brand-subtitle">Complete Institute Management Solution</p>
                    
                    <div class="institute-info">
                        <h5 class="mb-3">
                            <i class="fas fa-school me-2"></i>
                            <?php echo $_SESSION['CLIENT_NAME'] ?? 'Demo Institute'; ?>
                        </h5>
                        <div class="row text-center">
                            <div class="col-4">
                                <i class="fas fa-users fa-2x mb-2"></i>
                                <p class="mb-0 small">Students</p>
                            </div>
                            <div class="col-4">
                                <i class="fas fa-chalkboard-teacher fa-2x mb-2"></i>
                                <p class="mb-0 small">Teachers</p>
                            </div>
                            <div class="col-4">
                                <i class="fas fa-chart-line fa-2x mb-2"></i>
                                <p class="mb-0 small">Analytics</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Right Side - Login Form -->
                <div class="col-lg-7 login-right">
                    <div class="text-center mb-4">
                        <h2 class="fw-bold text-dark">Welcome Back!</h2>
                        <p class="text-muted">Please sign in to your account</p>
                    </div>
                    
                    <!-- Flash Messages -->
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger d-flex align-items-center" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <div><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success d-flex align-items-center" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <div><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['info'])): ?>
                        <div class="alert alert-info d-flex align-items-center" role="alert">
                            <i class="fas fa-info-circle me-2"></i>
                            <div><?php echo $_SESSION['info']; unset($_SESSION['info']); ?></div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Login Form -->
                    <form method="POST" action="/login" class="needs-validation" novalidate>
                        <div class="form-floating">
                            <input type="email" 
                                   class="form-control <?php echo isset($_SESSION['errors']['email']) ? 'is-invalid' : ''; ?>" 
                                   id="email" 
                                   name="email" 
                                   placeholder="name@example.com"
                                   value="<?php echo $_SESSION['old']['email'] ?? ''; ?>"
                                   required>
                            <label for="email">
                                <i class="fas fa-envelope me-2"></i>Email Address
                            </label>
                            <?php if (isset($_SESSION['errors']['email'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo $_SESSION['errors']['email']; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-floating">
                            <input type="password" 
                                   class="form-control <?php echo isset($_SESSION['errors']['password']) ? 'is-invalid' : ''; ?>" 
                                   id="password" 
                                   name="password" 
                                   placeholder="Password"
                                   required>
                            <label for="password">
                                <i class="fas fa-lock me-2"></i>Password
                            </label>
                            <?php if (isset($_SESSION['errors']['password'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo $_SESSION['errors']['password']; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="row align-items-center mb-4">
                            <div class="col">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="remember" name="remember">
                                    <label class="form-check-label" for="remember">
                                        Remember me
                                    </label>
                                </div>
                            </div>
                            <div class="col-auto">
                                <a href="/forgot-password" class="text-decoration-none">Forgot Password?</a>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-login">
                            <i class="fas fa-sign-in-alt me-2"></i>Sign In
                        </button>
                    </form>
                    
                    <!-- Demo Credentials -->
                    <div class="mt-4 p-3 bg-light rounded-3">
                        <h6 class="text-muted mb-2">
                            <i class="fas fa-key me-2"></i>Demo Credentials:
                        </h6>
                        <div class="row">
                            <div class="col-md-6">
                                <small class="text-muted d-block">Admin Login:</small>
                                <small><strong>admin@demo.com</strong></small><br>
                                <small><strong>password</strong></small>
                            </div>
                            <div class="col-md-6 mt-2 mt-md-0">
                                <small class="text-muted d-block">Teacher Login:</small>
                                <small><strong>teacher@demo.com</strong></small><br>
                                <small><strong>password</strong></small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Footer -->
                    <div class="text-center mt-4 pt-4 border-top">
                        <p class="text-muted mb-0">
                            © <?php echo date('Y'); ?> IT Sahayata. All rights reserved.
                        </p>
                        <p class="text-muted small">
                            Need help? <a href="mailto:support@itsahayata.com">Contact Support</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Bootstrap form validation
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
        
        // Auto-fill demo credentials
        document.addEventListener('DOMContentLoaded', function() {
            const demoButtons = document.querySelectorAll('.demo-fill');
            demoButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    const email = this.dataset.email;
                    const password = this.dataset.password;
                    
                    document.getElementById('email').value = email;
                    document.getElementById('password').value = password;
                });
            });
        });
    </script>
    
    <?php 
    // Clear old input and errors after displaying
    unset($_SESSION['old'], $_SESSION['errors']); 
    ?>
</body>
</html>
