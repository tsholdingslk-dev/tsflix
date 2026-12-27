<?php
session_start();
require_once '../config.php';
require_once '../database.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$db = new Database();
$currentUser = $db->selectOne('users', '*', 'id = :id', ['id' => $_SESSION['user_id']]);

if ($currentUser['role'] !== 'admin') {
    header('Location: ../admin_dashboard.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? 'user';
    $balance = floatval($_POST['balance'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $referrer_id = null;

    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Username, email, and password are required.';
    } else {
        // Check if exists
        $existing = $db->selectOne('users', '*', 'username = :u OR email = :e', ['u' => $username, 'e' => $email]);
        if ($existing) {
            $error = 'Username or email already exists.';
        } else {
            try {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $cleanPhone = preg_replace('/[^0-9+]/', '', $phone);
                
                $userId = $db->insert('users', [
                    'username' => $username,
                    'email' => $email,
                    'password' => $hashedPassword,
                    'full_name' => $fullName,
                    'phone' => $cleanPhone,
                    'role' => $role,
                    'balance' => $balance,
                    'is_active' => $is_active,
                    'referred_by' => null,
                    'referral_code' => null,
                    'created_at' => date('Y-m-d H:i:s')
                ]);

                if ($userId) {
                    $success = 'User created successfully!';
                } else {
                    $error = 'Failed to create user.';
                }
            } catch (Exception $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    }
}

$pageTitle = 'Add New User';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 2rem 0; margin-bottom: 2rem; border-radius: 0 0 20px 20px; }
        .form-container { background: white; border-radius: 15px; padding: 2rem; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-width: 800px; margin: 0 auto; }
        .form-label { font-weight: 600; color: #2c3e50; }
        .btn-save { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; border-radius: 10px; padding: 0.75rem 2rem; font-weight: 600; color: white; }
        .back-btn { display: inline-flex; align-items: center; justify-content: center; width: 45px; height: 45px; background: rgba(255, 255, 255, 0.2); color: white; text-decoration: none; border-radius: 50%; transition: all 0.3s ease; font-size: 18px; }
        .back-btn:hover { background: rgba(255, 255, 255, 0.3); color: white; transform: scale(1.1); }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="container">
            <div class="header">
                <div class="header-content d-flex align-items-center px-4">
                    <a href="users-list.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                    <div class="text-center flex-grow-1">
                        <h1>Add New User</h1>
                        <p>Create a new account manually</p>
                    </div>
                </div>
            </div>

            <div class="form-container">
                <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
                <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>

                <form method="POST">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Username *</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email Address *</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Password *</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="full_name" class="form-control">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Phone Number</label>
                            <input type="text" name="phone" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Role</label>
                            <select name="role" class="form-select">
                                <option value="user">User</option>
                                <option value="member">Member</option>
                                <option value="publisher">Movie Publisher</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Initial Balance (LKR)</label>
                            <input type="number" name="balance" class="form-control" step="0.01" value="0.00">
                        </div>

                    </div>

                    <div class="mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" checked>
                            <label class="form-check-label" for="is_active">Active Account</label>
                        </div>
                    </div>

                    <div class="d-flex gap-3">
                        <button type="submit" class="btn btn-save">Create User</button>
                        <a href="users-list.php" class="btn btn-secondary py-2 px-4 rounded-pill">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
