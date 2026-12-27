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

// Get user ID from URL
$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($userId <= 0) {
    header('Location: users-list.php');
    exit();
}

// Get user data
$user = $db->selectOne('users', '*', 'id = :id', ['id' => $userId]);

if (!$user) {
    header('Location: users-list.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $fullName = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $role = $_POST['role'];
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $referredBy = null;
    
    // Balance Adjustment Logic
    $adjAmount = floatval($_POST['adj_amount'] ?? 0);
    $adjAction = $_POST['adj_action'] ?? '';
    $adjReason = trim($_POST['adj_reason'] ?? 'Admin Manual Adjustment');
    
    $currentBalance = floatval($user['balance']);
    $newBalance = $currentBalance;
    
    if ($adjAmount > 0) {
        if ($adjAction === 'add') {
            $newBalance += $adjAmount;
            $db->insert('transactions', [
                'user_id' => $userId,
                'type' => 'credit',
                'amount' => $adjAmount,
                'description' => $adjReason ?: "Admin Added Balance",
                'status' => 'success',
                'service_type' => 'Admin Adjustment',
                'created_at' => date('Y-m-d H:i:s')
            ]);
        } elseif ($adjAction === 'deduct') {
            $newBalance -= $adjAmount;
            $db->insert('transactions', [
                'user_id' => $userId,
                'type' => 'debit',
                'amount' => $adjAmount,
                'description' => $adjReason ?: "Admin Deducted Balance",
                'status' => 'success',
                'service_type' => 'Admin Adjustment',
                'created_at' => date('Y-m-d H:i:s')
            ]);
        }
    }
    
    // Handle empty phone number - set to NULL to avoid unique constraint violation
    if (empty($phone)) {
        $phone = null;
    }
    
    // Validate required fields
    if (empty($username) || empty($email) || empty($role)) {
        $error = 'Username, email, and role are required.';
    } else {
        // Check if username or email already exists for other users
        $existingUser = $db->query("SELECT id FROM users WHERE (username = :username OR email = :email) AND id != :id", [
            'username' => $username,
            'email' => $email,
            'id' => $userId
        ]);
        
        // Check if phone number already exists for other users (only if phone is not null)
        $phoneConflict = false;
        if ($phone !== null) {
            $existingPhone = $db->query("SELECT id FROM users WHERE phone = :phone AND id != :id", [
                'phone' => $phone,
                'id' => $userId
            ]);
            $phoneConflict = !empty($existingPhone);
        }
        
        if (!empty($existingUser)) {
            $error = 'Username or email already exists for another user.';
        } elseif ($phoneConflict) {
            $error = 'Phone number already exists for another user.';
        } else {
            // Update user
            $updateData = [
                'username' => $username,
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone,
                'role' => $role,
                'is_active' => $isActive,
                'balance' => $newBalance,
                'referred_by' => null,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            if ($db->update('users', $updateData, 'id = :id', ['id' => $userId])) {
                $success = 'User updated successfully!';
                // Refresh user data
                $user = $db->selectOne('users', '*', 'id = :id', ['id' => $userId]);
            } else {
                $error = 'Failed to update user. Please try again.';
            }
        }
    }
}

$pageTitle = 'Edit User';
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
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
        }
        .form-container {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            max-width: 800px;
            margin: 0 auto;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-label {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        .form-control {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-save {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 0.75rem 2rem;
            font-weight: 600;
            color: white;
        }
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            color: white;
        }
        .btn-cancel {
            background: #6c757d;
            border: none;
            border-radius: 10px;
            padding: 0.75rem 2rem;
            font-weight: 600;
            color: white;
        }
        .btn-cancel:hover {
            background: #5a6268;
            color: white;
        }
        .alert {
            border-radius: 10px;
            border: none;
        }
        .back-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 45px;
            height: 45px;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            text-decoration: none;
            border-radius: 50%;
            transition: all 0.3s ease;
            font-size: 18px;
        }
        .back-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            color: white;
            transform: scale(1.1);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="container">
            <!-- Header -->
            <div class="header">
                <div class="header-content">
                    <div class="back-arrow">
                        <a href="users-list.php" class="back-btn" title="Back to Users List">
                            <i class="fas fa-arrow-left"></i>
                        </a>
                    </div>
                    <div class="header-text">
                        <h1>Edit User</h1>
                        <p>Update user information and settings</p>
                    </div>
                </div>
            </div>

            <!-- Form Container -->
            <div class="form-container">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="username" class="form-label">Username *</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo htmlspecialchars($user['username']); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="full_name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="phone" class="form-label">Phone</label>
                                <input type="text" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="role" class="form-label">Role *</label>
                                <select class="form-control" id="role" name="role" required>
                                    <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                    <option value="publisher" <?php echo $user['role'] === 'publisher' ? 'selected' : ''; ?>>Movie Publisher</option>
                                    <option value="member" <?php echo $user['role'] === 'member' ? 'selected' : ''; ?>>Member</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Account Status</label>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                           <?php echo ($user['is_active'] ?? 0) == 1 ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_active">
                                        Active / Suspended (Uncheck to suspend)
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4 border-primary">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-wallet me-2"></i> Balance Management</h5>
                        </div>
                        <div class="card-body">
                            <div class="row align-items-end">
                                <div class="col-md-4">
                                    <label class="form-label text-muted">Current Balance</label>
                                    <div class="h3 text-primary mb-3">LKR <?php echo number_format($user['balance'], 2); ?></div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-3">
                                        <label class="form-label">Adjustment Amount</label>
                                        <input type="number" name="adj_amount" class="form-control" step="0.01" min="0" placeholder="0.00">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-3">
                                        <label class="form-label">Action</label>
                                        <select name="adj_action" class="form-select">
                                            <option value="">No Change</option>
                                            <option value="add" style="color: green;">Add (+) </option>
                                            <option value="deduct" style="color: red;">Deduct (-) </option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="text-muted small mb-3">Enter amount and select action.</div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Adjustment Reason (Internal Note)</label>
                                <input type="text" name="adj_reason" class="form-control" placeholder="e.g. Manual refund, correction, etc.">
                            </div>
                        </div>
                    </div>



                    <div class="form-group">
                        <div class="d-flex gap-3">
                            <button type="submit" class="btn btn-save">
                                <i class="fas fa-save me-2"></i>Save Changes
                            </button>
                            <a href="users-list.php" class="btn btn-cancel">
                                <i class="fas fa-times me-2"></i>Cancel
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>



