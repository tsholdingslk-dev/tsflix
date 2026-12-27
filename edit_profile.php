<?php
session_start();
require_once 'config.php';
require_once 'database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$db = new Database();
$success = '';
$error = '';

// Get user details
$user = $db->selectOne('users', '*', 'id = :id', ['id' => $_SESSION['user_id']]);

if (!$user) {
    header('Location: login.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $fullName = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);
        $currentPassword = $_POST['current_password'];
        $newPassword = $_POST['new_password'];
        $confirmPassword = $_POST['confirm_password'];
        
        // Validation
        if (empty($fullName) || empty($email)) {
            throw new Exception('Full name and email are required.');
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Please enter a valid email address.');
        }
        
        // Check if email is already taken by another user
        $existingUser = $db->selectOne('users', '*', 'email = :email AND id != :id', [
            'email' => $email,
            'id' => $user['id']
        ]);
        
        if ($existingUser) {
            throw new Exception('Email address is already taken by another user.');
        }
        
        // Handle password change
        if (!empty($newPassword)) {
            if (empty($currentPassword)) {
                throw new Exception('Current password is required to change password.');
            }
            
            if (!password_verify($currentPassword, $user['password'])) {
                throw new Exception('Current password is incorrect.');
            }
            
            if ($newPassword !== $confirmPassword) {
                throw new Exception('New password and confirm password do not match.');
            }
            
            if (strlen($newPassword) < 6) {
                throw new Exception('New password must be at least 6 characters long.');
            }
        }
        
        // Handle profile image upload
        $profileImage = $user['profile_image']; // Keep existing image by default
        
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/profiles/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $fileExtension = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (!in_array($fileExtension, $allowedExtensions)) {
                throw new Exception('Please upload a valid image file (JPG, PNG, GIF).');
            }
            
            if ($_FILES['profile_image']['size'] > 5 * 1024 * 1024) { // 5MB limit
                throw new Exception('Image file size must be less than 5MB.');
            }
            
            $fileName = 'profile_' . $user['id'] . '_' . time() . '.' . $fileExtension;
            $filePath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $filePath)) {
                // Delete old profile image if it exists
                if (!empty($user['profile_image']) && file_exists($user['profile_image'])) {
                    unlink($user['profile_image']);
                }
                $profileImage = $filePath;
            } else {
                throw new Exception('Failed to upload profile image.');
            }
        }
        
        // Prepare update data
        $updateData = [
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'address' => $address,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Add password to update if provided
        if (!empty($newPassword)) {
            $updateData['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }
        
        // Update user profile
        if ($db->update('users', $updateData, 'id = :id', ['id' => $user['id']])) {
            $success = 'Profile updated successfully!';
            // Refresh user data
            $user = $db->selectOne('users', '*', 'id = :id', ['id' => $_SESSION['user_id']]);
        } else {
            throw new Exception('Failed to update profile. Please try again.');
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get role-specific dashboard URL
$dashboardUrl = '';
switch ($user['role']) {
    case 'admin':
        $dashboardUrl = 'admin_dashboard.php';
        break;
    case 'brand_seller':
        $dashboardUrl = 'brand_seller_dashboard.php';
        break;
    case 'master_distributor':
        $dashboardUrl = 'master_distributor_dashboard.php';
        break;
    case 'distributor':
        $dashboardUrl = 'distributor_dashboard.php';
        break;
    case 'retailer':
        $dashboardUrl = 'retailer_dashboard.php';
        break;
    case 'free_user':
        $dashboardUrl = 'user_dashboard.php';
        break;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - Mobile Recharge System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 4px solid white;
            object-fit: cover;
        }
        .profile-section {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .section-title {
            color: #333;
            font-weight: 600;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #f8f9fa;
        }
        .form-label {
            font-weight: 500;
            color: #555;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
        }
        .image-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #e9ecef;
        }
        .upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .upload-area:hover {
            border-color: #667eea;
            background-color: #f8f9ff;
        }
        .upload-area.dragover {
            border-color: #667eea;
            background-color: #f0f4ff;
        }
        .role-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
        }
        .role-admin { background: #e3f2fd; color: #1976d2; }
        .role-brand_seller { background: #e3f2fd; color: #1976d2; }
        .role-master_distributor { background: #f3e5f5; color: #7b1fa2; }
        .role-distributor { background: #e8f5e8; color: #388e3c; }
        .role-retailer { background: #fff3e0; color: #f57c00; }
        .role-free_user { background: #fce4ec; color: #c2185b; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <!-- Profile Header -->
        <div class="profile-header">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-md-2 text-center">
                        <?php if (!empty($user['profile_image']) && file_exists($user['profile_image'])): ?>
                            <img src="<?php echo htmlspecialchars($user['profile_image']); ?>" 
                                 alt="Profile" class="profile-avatar">
                        <?php else: ?>
                            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['full_name']); ?>&size=120&background=667eea&color=fff" 
                                 alt="Profile" class="profile-avatar">
                        <?php endif; ?>
                    </div>
                    <div class="col-md-10">
                        <h1 class="mb-2">Edit Profile</h1>
                        <p class="mb-1"><span class="role-badge role-<?php echo $user['role']; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?>
                        </span></p>
                        <p class="mb-1"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></p>
                        <p class="mb-0"><i class="fas fa-calendar"></i> Member since <?php echo date('F Y', strtotime($user['created_at'])); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="container">
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="row">
                    <!-- Personal Information -->
                    <div class="col-md-6">
                        <div class="profile-section">
                            <h4 class="section-title"><i class="fas fa-user"></i> Personal Information</h4>
                            
                            <div class="mb-3">
                                <label for="full_name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                            </div>
                            
                            
                            <div class="mb-3">
                                <label for="address" class="form-label">Address</label>
                                <textarea class="form-control" id="address" name="address" rows="3" 
                                          placeholder="Enter your full address"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Profile Image & Security -->
                    <div class="col-md-6">
                        <div class="profile-section">
                            <h4 class="section-title"><i class="fas fa-camera"></i> Profile Image</h4>
                            
                            <div class="text-center mb-3">
                                <?php if (!empty($user['profile_image']) && file_exists($user['profile_image'])): ?>
                                    <img src="<?php echo htmlspecialchars($user['profile_image']); ?>" 
                                         alt="Current Profile" class="image-preview" id="currentImage">
                                <?php else: ?>
                                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['full_name']); ?>&size=100&background=667eea&color=fff" 
                                         alt="Current Profile" class="image-preview" id="currentImage">
                                <?php endif; ?>
                            </div>
                            
                            <div class="upload-area" onclick="document.getElementById('profile_image').click()">
                                <i class="fas fa-cloud-upload-alt fa-2x text-muted mb-2"></i>
                                <p class="mb-1">Click to upload or drag and drop</p>
                                <p class="text-muted small">JPG, PNG, GIF up to 5MB</p>
                            </div>
                            <input type="file" class="form-control d-none" id="profile_image" name="profile_image" 
                                   accept="image/*" onchange="previewImage(this)">
                        </div>
                        
                        <div class="profile-section">
                            <h4 class="section-title"><i class="fas fa-lock"></i> Security Settings</h4>
                            
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" 
                                       placeholder="Enter current password to change">
                                <div class="form-text">Leave blank if you don't want to change password</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" 
                                       placeholder="Enter new password">
                            </div>
                            
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                       placeholder="Confirm new password">
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="row">
                    <div class="col-12">
                        <div class="profile-section">
                            <div class="d-flex justify-content-between">
                                <a href="<?php echo $dashboardUrl; ?>" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                                </a>
                                <div>
                                    <button type="button" class="btn btn-outline-primary me-2" onclick="resetForm()">
                                        <i class="fas fa-undo"></i> Reset
                                    </button>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Update Profile
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('currentImage').src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        function resetForm() {
            if (confirm('Are you sure you want to reset all changes?')) {
                location.reload();
            }
        }
        
        // Drag and drop functionality
        const uploadArea = document.querySelector('.upload-area');
        
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });
        
        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragover');
        });
        
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                document.getElementById('profile_image').files = files;
                previewImage(document.getElementById('profile_image'));
            }
        });
    </script>
</body>
</html>
