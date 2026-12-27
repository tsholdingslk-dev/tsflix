<?php
/**
 * Reset Password Page
 * Allows users to reset their password using the token from email
 */

require_once 'config.php';
require_once 'database.php';

$db = new Database();
$message = '';
$error = '';
$validToken = false;
$user = null;

// Check if token is provided
$token = isset($_GET['token']) ? trim($_GET['token']) : '';

if (empty($token)) {
    $error = 'Invalid or missing reset token.';
} else {
    // Check if token is valid and not expired
    $user = $db->selectOne('users', '*', 'reset_token = :token AND reset_token_expires > NOW()', ['token' => $token]);
    
    if (!$user) {
        $error = 'Invalid or expired reset token. Please request a new password reset.';
    } else {
        $validToken = true;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    
    if (empty($password)) {
        $error = 'Please enter a new password.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        // Update password and clear reset token
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $success = $db->update('users', [
            'password' => $hashedPassword,
            'reset_token' => null,
            'reset_token_expires' => null,
            'updated_at' => date('Y-m-d H:i:s')
        ], 'id = :id', ['id' => $user['id']]);
        
        if ($success) {
            $message = 'Password has been reset successfully! You can now login with your new password.';
            $validToken = false; // Hide the form
        } else {
            $error = 'Failed to reset password. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Tsflix</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .reset-password-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 500px;
            width: 100%;
            margin: 20px;
        }
        
        .reset-password-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }
        
        .reset-password-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .reset-password-header p {
            opacity: 0.9;
            font-size: 1.1rem;
        }
        
        .reset-password-body {
            padding: 40px 30px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        
        .form-control {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 15px 20px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-reset {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 15px 30px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 10px;
            width: 100%;
            transition: all 0.3s ease;
        }
        
        .btn-reset:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
            color: white;
        }
        
        .btn-login {
            background: transparent;
            border: 2px solid #667eea;
            color: #667eea;
            padding: 12px 25px;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 10px;
            width: 100%;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .btn-login:hover {
            background: #667eea;
            color: white;
            transform: translateY(-2px);
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
            margin-bottom: 25px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        
        .password-strength {
            margin-top: 10px;
            font-size: 0.9rem;
        }
        
        .strength-weak { color: #dc3545; }
        .strength-medium { color: #ffc107; }
        .strength-strong { color: #28a745; }
        
        .password-requirements {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-top: 15px;
            font-size: 0.9rem;
        }
        
        .requirement {
            display: flex;
            align-items: center;
            margin-bottom: 5px;
        }
        
        .requirement.met {
            color: #28a745;
        }
        
        .requirement.not-met {
            color: #6c757d;
        }
        
        @media (max-width: 576px) {
            .reset-password-container {
                margin: 10px;
            }
            
            .reset-password-header {
                padding: 30px 20px;
            }
            
            .reset-password-header h1 {
                font-size: 2rem;
            }
            
            .reset-password-body {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="reset-password-container">
                    <div class="reset-password-header">
                        <i class="fas fa-lock fa-3x mb-3"></i>
                        <h1>Reset Password</h1>
                        <p>Enter your new password below</p>
                    </div>
                    
                    <div class="reset-password-body">
                        <?php if ($message): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                <?php echo $message; ?>
                            </div>
                            <div class="text-center">
                                <a href="login.php" class="btn-login">
                                    <i class="fas fa-sign-in-alt me-2"></i>Go to Login
                                </a>
                            </div>
                        <?php elseif ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                <?php echo htmlspecialchars($error); ?>
                            </div>
                            <div class="text-center">
                                <a href="forgot-password.php" class="btn-login">
                                    <i class="fas fa-arrow-left me-2"></i>Request New Reset Link
                                </a>
                            </div>
                        <?php elseif ($validToken): ?>
                        <form method="POST" id="resetForm">
                            <div class="form-group">
                                <label for="password" class="form-label">
                                    <i class="fas fa-lock me-2"></i>New Password
                                </label>
                                <input type="password" class="form-control" id="password" name="password" 
                                       placeholder="Enter new password" required minlength="6">
                                <div class="password-strength" id="passwordStrength"></div>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password" class="form-label">
                                    <i class="fas fa-lock me-2"></i>Confirm Password
                                </label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                       placeholder="Confirm new password" required minlength="6">
                            </div>
                            
                            <div class="password-requirements">
                                <h6>Password Requirements:</h6>
                                <div class="requirement" id="req-length">
                                    <i class="fas fa-circle me-2"></i>
                                    At least 6 characters long
                                </div>
                                <div class="requirement" id="req-match">
                                    <i class="fas fa-circle me-2"></i>
                                    Passwords match
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-reset">
                                <i class="fas fa-save me-2"></i>Reset Password
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password strength checker
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthDiv = document.getElementById('passwordStrength');
            const lengthReq = document.getElementById('req-length');
            
            if (password.length === 0) {
                strengthDiv.textContent = '';
                lengthReq.className = 'requirement not-met';
                return;
            }
            
            if (password.length < 6) {
                strengthDiv.textContent = 'Weak - Password too short';
                strengthDiv.className = 'password-strength strength-weak';
                lengthReq.className = 'requirement not-met';
            } else if (password.length < 10) {
                strengthDiv.textContent = 'Medium - Good length';
                strengthDiv.className = 'password-strength strength-medium';
                lengthReq.className = 'requirement met';
            } else {
                strengthDiv.textContent = 'Strong - Excellent length';
                strengthDiv.className = 'password-strength strength-strong';
                lengthReq.className = 'requirement met';
            }
        });
        
        // Password match checker
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            const matchReq = document.getElementById('req-match');
            
            if (confirmPassword.length === 0) {
                matchReq.className = 'requirement not-met';
                return;
            }
            
            if (password === confirmPassword) {
                matchReq.className = 'requirement met';
            } else {
                matchReq.className = 'requirement not-met';
            }
        });
        
        // Form validation
        document.getElementById('resetForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long.');
                return;
            }
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match.');
                return;
            }
        });
    </script>
</body>
</html>
