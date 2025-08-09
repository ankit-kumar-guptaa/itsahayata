<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title ?? 'Super Admin'; ?> - IT Sahayata</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root {
            --primary-color: #1e293b;
            --secondary-color: #334155;
            --accent-color: #f59e0b;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --info-color: #3b82f6;
            --dark-bg: #0f172a;
            --sidebar-width: 280px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background-color: #f8fafc;
            color: #334155;
            line-height: 1.6;
        }
        
        /* Sidebar Styles */
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, var(--dark-bg) 0%, var(--primary-color) 100%);
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            z-index: 1000;
            transform: translateX(-100%);
            transition: all 0.3s ease;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
        .sidebar.show {
            transform: translateX(0);
        }
        
        @media (min-width: 992px) {
            .sidebar {
                transform: translateX(0);
            }
            .main-content {
                margin-left: var(--sidebar-width);
            }
        }
        
        .sidebar-brand {
            padding: 30px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
            background: rgba(0,0,0,0.2);
        }
        
        .sidebar-brand .brand-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(45deg, var(--accent-color), #fbbf24);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            box-shadow: 0 5px 15px rgba(245, 158, 11, 0.3);
        }
        
        .sidebar-brand h4 {
            font-weight: 700;
            margin-bottom: 5px;
            background: linear-gradient(45deg, white, #cbd5e1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 1.5rem;
        }
        
        .sidebar-brand small {
            color: var(--accent-color);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.75rem;
        }
        
        /* Navigation Styles */
        .sidebar .nav {
            padding: 20px 0;
        }
        
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 15px 25px;
            border-radius: 0;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
            position: relative;
            display: flex;
            align-items: center;
            font-weight: 500;
            margin: 2px 0;
        }
        
        .sidebar .nav-link:hover {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            border-left-color: var(--accent-color);
            transform: translateX(5px);
        }
        
        .sidebar .nav-link.active {
            color: white;
            background: linear-gradient(90deg, rgba(245, 158, 11, 0.2), transparent);
            border-left-color: var(--accent-color);
            box-shadow: 0 3px 10px rgba(245, 158, 11, 0.2);
        }
        
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 15px;
            text-align: center;
            font-size: 1.1rem;
        }
        
        .sidebar .nav-divider {
            margin: 20px 25px;
            border-color: rgba(255, 255, 255, 0.1);
        }
        
        /* Main Content Styles */
        .main-content {
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }
        
        .navbar {
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
            border-bottom: 1px solid #e2e8f0;
            padding: 15px 0;
        }
        
        .navbar-brand-text {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin: 0;
        }
        
        .navbar .dropdown-toggle::after {
            display: none;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        /* Cards and Components */
        .card {
            border: none;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border-radius: 15px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        }
        
        .card-header {
            background: transparent;
            border-bottom: 1px solid #e2e8f0;
            padding: 20px;
            font-weight: 600;
        }
        
        .stats-card {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border-radius: 20px;
            padding: 30px;
            position: relative;
            overflow: hidden;
            border: none;
            box-shadow: 0 10px 30px rgba(30, 41, 59, 0.2);
        }
        
        .stats-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -30%;
            width: 100%;
            height: 200%;
            background: rgba(255, 255, 255, 0.1);
            transform: rotate(25deg);
            transition: all 0.3s ease;
        }
        
        .stats-card:hover::before {
            transform: rotate(25deg) translateX(20px);
        }
        
        .stats-card .stats-icon {
            font-size: 3rem;
            opacity: 0.3;
            position: absolute;
            right: 20px;
            top: 20px;
        }
        
        .stats-number {
            font-size: 2.8rem;
            font-weight: 800;
            margin-bottom: 8px;
            position: relative;
            z-index: 2;
        }
        
        .stats-label {
            font-size: 1rem;
            opacity: 0.9;
            position: relative;
            z-index: 2;
            font-weight: 500;
        }
        
        .stats-trend {
            font-size: 0.85rem;
            margin-top: 8px;
            position: relative;
            z-index: 2;
        }
        
        /* Button Styles */
        .btn {
            border-radius: 12px;
            font-weight: 600;
            padding: 12px 24px;
            transition: all 0.2s ease;
            border: none;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            box-shadow: 0 4px 15px rgba(30, 41, 59, 0.2);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(30, 41, 59, 0.3);
        }
        
        .btn-outline-primary {
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
        }
        
        .btn-outline-primary:hover {
            background: var(--primary-color);
            transform: translateY(-1px);
        }
        
        /* Table Styles */
        .table {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        
        .table thead th {
            background: linear-gradient(135deg, #f8fafc, #e2e8f0);
            border: none;
            font-weight: 700;
            color: var(--primary-color);
            padding: 18px;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .table tbody tr {
            transition: all 0.2s ease;
        }
        
        .table tbody tr:hover {
            background: rgba(30, 41, 59, 0.02);
            transform: scale(1.01);
        }
        
        /* Alert Styles */
        .alert {
            border: none;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        
        /* Footer */
        .main-footer {
            background: white;
            border-top: 1px solid #e2e8f0;
            padding: 25px 0;
            margin-top: 50px;
        }
        
        /* Responsive Design */
        @media (max-width: 991px) {
            .sidebar-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                z-index: 999;
                transition: all 0.3s ease;
            }
            
            .sidebar-overlay.show {
                display: block;
            }
            
            .stats-card {
                margin-bottom: 20px;
            }
        }
        
        /* Custom Scrollbar */
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }
        
        .sidebar::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.1);
        }
        
        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.3);
            border-radius: 3px;
        }
        
        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.5);
        }
        
        /* Loading Animation */
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* System Status Indicators */
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }
        
        .status-online { background: var(--success-color); }
        .status-warning { background: var(--warning-color); }
        .status-offline { background: var(--danger-color); }
    </style>
</head>
<body>
    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <!-- Sidebar -->
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon">
                <i class="fas fa-crown fa-2x text-white"></i>
            </div>
            <h4 class="mb-0">IT Sahayata</h4>
            <small>Super Admin Panel</small>
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo ($_SERVER['REQUEST_URI'] == '/sa' || strpos($_SERVER['REQUEST_URI'], 'sa/dashboard') !== false) ? 'active' : ''; ?>" href="/sa">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], 'sa/clients') !== false ? 'active' : ''; ?>" href="/sa/clients">
                    <i class="fas fa-building"></i>
                    <span>Clients Management</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], 'sa/features') !== false ? 'active' : ''; ?>" href="/sa/features">
                    <i class="fas fa-puzzle-piece"></i>
                    <span>Features Management</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], 'sa/system-info') !== false ? 'active' : ''; ?>" href="/sa/system-info">
                    <i class="fas fa-server"></i>
                    <span>System Information</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], 'sa/logs') !== false ? 'active' : ''; ?>" href="/sa/logs">
                    <i class="fas fa-file-alt"></i>
                    <span>System Logs</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], 'sa/backup') !== false ? 'active' : ''; ?>" href="/sa/backup">
                    <i class="fas fa-database"></i>
                    <span>Backup & Restore</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], 'sa/maintenance') !== false ? 'active' : ''; ?>" href="/sa/maintenance">
                    <i class="fas fa-tools"></i>
                    <span>Maintenance</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], 'sa/analytics') !== false ? 'active' : ''; ?>" href="/sa/analytics">
                    <i class="fas fa-chart-line"></i>
                    <span>Analytics</span>
                </a>
            </li>
            
            <hr class="nav-divider">
            
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], 'sa/settings') !== false ? 'active' : ''; ?>" href="/sa/settings">
                    <i class="fas fa-cog"></i>
                    <span>System Settings</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link text-danger" href="/sa/logout" onclick="return confirm('Are you sure you want to logout?')">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
        
        <!-- System Status -->
        <div class="mt-auto p-3" style="position: absolute; bottom: 0; width: 100%;">
            <div class="text-center">
                <small class="text-light opacity-75">
                    <span class="status-indicator status-online"></span>
                    System Status: Online
                </small>
            </div>
        </div>
    </nav>
    
    <!-- Main Content -->
    <main class="main-content">
        <!-- Top Navbar -->
        <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top">
            <div class="container-fluid">
                <div class="d-flex align-items-center">
                    <button class="btn btn-link border-0 me-3 d-lg-none" type="button" id="sidebarToggle">
                        <i class="fas fa-bars fa-lg"></i>
                    </button>
                    
                    <div>
                        <h4 class="navbar-brand-text"><?php echo $title ?? 'Super Admin Dashboard'; ?></h4>
                        <div class="breadcrumb-container">
                            <nav aria-label="breadcrumb">
                                <ol class="breadcrumb mb-0">
                                    <li class="breadcrumb-item"><a href="/sa" class="text-decoration-none">Super Admin</a></li>
                                    <?php if (isset($breadcrumb)): ?>
                                        <?php foreach ($breadcrumb as $item): ?>
                                            <?php if (isset($item['url'])): ?>
                                                <li class="breadcrumb-item">
                                                    <a href="<?php echo $item['url']; ?>" class="text-decoration-none"><?php echo $item['title']; ?></a>
                                                </li>
                                            <?php else: ?>
                                                <li class="breadcrumb-item active"><?php echo $item['title']; ?></li>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </ol>
                            </nav>
                        </div>
                    </div>
                </div>
                
                <!-- Right Side Navigation -->
                <div class="navbar-nav ms-auto d-flex align-items-center">
                    <!-- System Health Indicator -->
                    <div class="nav-item me-3">
                        <span class="badge bg-success">
                            <i class="fas fa-heartbeat me-1"></i>System Healthy
                        </span>
                    </div>
                    
                    <!-- Notifications -->
                    <div class="nav-item dropdown me-3">
                        <a class="nav-link position-relative" href="#" data-bs-toggle="dropdown">
                            <i class="fas fa-bell fa-lg"></i>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                3
                            </span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" style="width: 300px;">
                            <li class="dropdown-header">Recent Notifications</li>
                            <li><a class="dropdown-item" href="#">
                                <i class="fas fa-user-plus text-success me-2"></i>
                                New client registered
                                <small class="text-muted d-block">2 minutes ago</small>
                            </a></li>
                            <li><a class="dropdown-item" href="#">
                                <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                                High storage usage detected
                                <small class="text-muted d-block">15 minutes ago</small>
                            </a></li>
                            <li><a class="dropdown-item" href="#">
                                <i class="fas fa-database text-info me-2"></i>
                                Daily backup completed
                                <small class="text-muted d-block">1 hour ago</small>
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-center" href="/sa/notifications">View All Notifications</a></li>
                        </ul>
                    </div>
                    
                    <!-- User Dropdown -->
                    <div class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                            <div class="user-avatar">
                                <i class="fas fa-crown text-white"></i>
                            </div>
                            <div class="d-none d-md-block">
                                <div class="fw-bold">Super Admin</div>
                                <small class="text-muted">Administrator</small>
                            </div>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow">
                            <li><a class="dropdown-item" href="/sa/profile">
                                <i class="fas fa-user me-2"></i>My Profile
                            </a></li>
                            <li><a class="dropdown-item" href="/sa/settings">
                                <i class="fas fa-cog me-2"></i>System Settings
                            </a></li>
                            <li><a class="dropdown-item" href="/sa/system-info">
                                <i class="fas fa-info-circle me-2"></i>System Information
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="/sa/activity-log">
                                <i class="fas fa-history me-2"></i>Activity Log
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="/sa/logout" onclick="return confirm('Are you sure you want to logout?')">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>
        
        <!-- Page Content -->
        <div class="container-fluid p-4">
            <!-- Flash Messages -->
            <?php Core\View::include('partials.alerts'); ?>
            
            <!-- Page Content -->
            <?php echo Core\View::yield('content'); ?>
        </div>
        
        <!-- Footer -->
        <footer class="main-footer">
            <div class="container-fluid px-4">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-crown text-warning me-2"></i>
                            <span class="fw-bold">IT Sahayata Super Admin</span>
                            <span class="mx-2">|</span>
                            <span class="text-muted">© <?php echo date('Y'); ?> All rights reserved</span>
                        </div>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <div class="d-flex align-items-center justify-content-md-end">
                            <span class="badge bg-success me-3">
                                <i class="fas fa-server me-1"></i>System v1.0.0
                            </span>
                            <span class="text-muted small">
                                Last updated: <?php echo date('M d, Y H:i'); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </footer>
    </main>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script>
        // Sidebar toggle functionality
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function() {
                sidebar.classList.toggle('show');
                sidebarOverlay.classList.toggle('show');
            });
        }
        
        // Close sidebar when clicking overlay
        if (sidebarOverlay) {
            sidebarOverlay.addEventListener('click', function() {
                sidebar.classList.remove('show');
                sidebarOverlay.classList.remove('show');
            });
        }
        
        // Auto-hide success alerts
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert-success');
            alerts.forEach(function(alert) {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 3000);
        
        // Real-time clock
        function updateClock() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { 
                hour12: true, 
                hour: '2-digit', 
                minute: '2-digit'
            });
            
            const clockElements = document.querySelectorAll('.live-clock');
            clockElements.forEach(el => el.textContent = timeString);
        }
        
        updateClock();
        setInterval(updateClock, 1000);
        
        // Loading states for buttons
        function showLoading(button) {
            const originalText = button.innerHTML;
            button.innerHTML = '<span class="loading-spinner me-2"></span>Processing...';
            button.disabled = true;
            
            // Store original text for restoration
            button.dataset.originalText = originalText;
            
            return () => {
                button.innerHTML = originalText;
                button.disabled = false;
            };
        }
        
        // Smooth scrolling for internal links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
        
        // Enhanced form validation
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                const forms = document.getElementsByClassName('needs-validation');
                Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                            
                            // Focus on first invalid field
                            const firstInvalid = form.querySelector(':invalid');
                            if (firstInvalid) {
                                firstInvalid.focus();
                            }
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();
        
        // System health monitoring
        async function checkSystemHealth() {
            try {
                const response = await fetch('/sa/api/health-check');
                const data = await response.json();
                
                const indicator = document.querySelector('.system-status');
                if (indicator) {
                    if (data.healthy) {
                        indicator.className = 'badge bg-success';
                        indicator.innerHTML = '<i class="fas fa-heartbeat me-1"></i>System Healthy';
                    } else {
                        indicator.className = 'badge bg-warning';
                        indicator.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i>Issues Detected';
                    }
                }
            } catch (error) {
                console.warn('Health check failed:', error);
            }
        }
        
        // Check system health every 5 minutes
        checkSystemHealth();
        setInterval(checkSystemHealth, 5 * 60 * 1000);
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Alt + D for Dashboard
            if (e.altKey && e.key === 'd') {
                e.preventDefault();
                window.location.href = '/sa';
            }
            
            // Alt + C for Clients
            if (e.altKey && e.key === 'c') {
                e.preventDefault();
                window.location.href = '/sa/clients';
            }
            
            // Alt + L for Logs
            if (e.altKey && e.key === 'l') {
                e.preventDefault();
                window.location.href = '/sa/logs';
            }
        });
        
        // Welcome message for first-time users
        if (localStorage.getItem('sa_welcomed') !== 'true') {
            setTimeout(() => {
                const welcomeToast = document.createElement('div');
                welcomeToast.className = 'toast align-items-center text-white bg-primary border-0';
                welcomeToast.innerHTML = `
                    <div class="d-flex">
                        <div class="toast-body">
                            <i class="fas fa-crown me-2"></i>Welcome to Super Admin Panel!
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                `;
                
                document.body.appendChild(welcomeToast);
                const toast = new bootstrap.Toast(welcomeToast);
                toast.show();
                
                localStorage.setItem('sa_welcomed', 'true');
            }, 1000);
        }
    </script>
    
    <?php echo Core\View::yield('scripts'); ?>
</body>
</html>
