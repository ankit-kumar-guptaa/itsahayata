<?php
namespace App\Controllers;

use Core\Controller;
use Core\Auth;
use Core\Helper;
use App\Models\User;

class AuthController extends Controller {
    
    public function login() {
        // If user already logged in, redirect to dashboard
        if (Auth::check()) {
            $this->redirect('/dashboard');
        }
        
        if ($this->isPost()) {
            $email = Helper::sanitize($this->input('email'));
            $password = $this->input('password');
            
            $errors = $this->validate([
                'email' => $email,
                'password' => $password
            ], [
                'email' => 'required|email',
                'password' => 'required'
            ]);
            
            if (empty($errors)) {
                if (Auth::attempt($email, $password)) {
                    Helper::logActivity("User logged in: $email");
                    $this->redirect('/dashboard');
                } else {
                    $_SESSION['error'] = 'Invalid email or password';
                }
            } else {
                $_SESSION['errors'] = $errors;
            }
        }
        
        $this->view('auth/login', ['title' => 'Login']);
    }
    
    public function logout() {
        $userEmail = $_SESSION['user_email'] ?? 'Unknown';
        Auth::logout();
        Helper::logActivity("User logged out: $userEmail");
        $this->redirect('/login');
    }
    
    public function forgotPassword() {
        if ($this->isPost()) {
            $email = Helper::sanitize($this->input('email'));
            
            $userModel = new User();
            $user = $userModel->findByEmail($email);
            
            if ($user) {
                $resetToken = Helper::generateToken();
                // Store reset token in session for now (in production, store in database)
                $_SESSION['reset_token'] = $resetToken;
                $_SESSION['reset_email'] = $email;
                $_SESSION['reset_expires'] = time() + 3600; // 1 hour
                
                $subject = "Password Reset Request";
                $body = "
                    <h3>Password Reset Request</h3>
                    <p>Hi {$user['name']},</p>
                    <p>You have requested to reset your password. Click the link below to reset:</p>
                    <p><a href='" . $_ENV['APP_URL'] . "/reset-password?token=$resetToken'>Reset Password</a></p>
                    <p>This link will expire in 1 hour.</p>
                ";
                
                if (Helper::sendMail($email, $subject, $body)) {
                    $_SESSION['success'] = 'Password reset link sent to your email';
                } else {
                    $_SESSION['error'] = 'Failed to send reset email';
                }
            } else {
                $_SESSION['error'] = 'Email address not found';
            }
            
            $this->redirect('/forgot-password');
        }
        
        $this->view('auth/forgot-password', ['title' => 'Forgot Password']);
    }
    
    public function resetPassword() {
        $token = $this->input('token');
        
        if (!$token || !isset($_SESSION['reset_token']) || $_SESSION['reset_token'] !== $token) {
            $_SESSION['error'] = 'Invalid or expired reset token';
            $this->redirect('/login');
        }
        
        if (time() > $_SESSION['reset_expires']) {
            $_SESSION['error'] = 'Reset token has expired';
            $this->redirect('/forgot-password');
        }
        
        if ($this->isPost()) {
            $password = $this->input('password');
            $confirmPassword = $this->input('confirm_password');
            
            $errors = $this->validate([
                'password' => $password,
                'confirm_password' => $confirmPassword
            ], [
                'password' => 'required|min:6',
                'confirm_password' => 'required'
            ]);
            
            if ($password !== $confirmPassword) {
                $errors['confirm_password'] = 'Passwords do not match';
            }
            
            if (empty($errors)) {
                $userModel = new User();
                $user = $userModel->findByEmail($_SESSION['reset_email']);
                
                if ($user && $userModel->updatePassword($user['id'], $password)) {
                    // Clear reset session data
                    unset($_SESSION['reset_token'], $_SESSION['reset_email'], $_SESSION['reset_expires']);
                    
                    $_SESSION['success'] = 'Password updated successfully. Please login.';
                    $this->redirect('/login');
                } else {
                    $_SESSION['error'] = 'Failed to update password';
                }
            } else {
                $_SESSION['errors'] = $errors;
            }
        }
        
        $this->view('auth/reset-password', ['title' => 'Reset Password']);
    }
}
