<?php
// Error reporting for development
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Start session
session_start();

// Load Composer autoloader
require_once 'vendor/autoload.php';

// Load environment variables
if (file_exists('.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
    $dotenv->load();
}

// Load core bootstrap
require_once 'core/bootstrap.php';

// Initialize and run application
try {
    $app = new App();
    $app->run();
} catch (Exception $e) {
    if ($_ENV['DEBUG'] === 'true') {
        die('Application Error: ' . $e->getMessage());
    } else {
        die('Something went wrong. Please try again later.');
    }
}
