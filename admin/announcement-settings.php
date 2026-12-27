<?php
session_start();
require_once '../config.php';
require_once '../database.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$db = new Database();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    
    if ($action === 'add_announcement') {
        $title = trim($_POST['title']);
        $message = trim($_POST['message']);
        $type = $_POST['type'];
        $priority = $_POST['priority'];
        $target_roles = isset($_POST['target_roles']) ? implode(',', $_POST['target_roles']) : '';
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $errors = [];
        
        if (empty($title)) {
            $errors[] = 'Title is required';
        }
        
        if (empty($message)) {
            $errors[] = 'Message is required';
        }
        
        if (empty($type)) {
            $errors[] = 'Type is required';
        }
        
        if (empty($priority)) {
            $errors[] = 'Priority is required';
        }
        
        if (empty($start_date)) {
            $errors[] = 'Start Date is required';
        }
        
        if (empty($end_date)) {
            $errors[] = 'End Date is required';
        }
        
        if (!empty($start_date) && !empty($end_date) && strtotime($start_date) > strtotime($end_date)) {
            $errors[] = 'End Date must be after Start Date';
        }
        
        if (empty($errors)) {
            $announcementId = $db->insert('announcements', [
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'priority' => $priority,
                'target_roles' => $target_roles,
                'start_date' => $start_date,
                'end_date' => $end_date,
                'is_active' => $is_active,
                'created_by' => $_SESSION['user_id'],
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            if ($announcementId) {
                $_SESSION['success_message'] = 'Announcement added successfully';
            } else {
                $errors[] = 'Failed to add announcement';
            }
        }
        
        if (!empty($errors)) {
            $_SESSION['error_message'] = implode('<br>', $errors);
        }
    } elseif ($action === 'update_announcement') {
        $announcement_id = $_POST['announcement_id'];
        $title = trim($_POST['title']);
        $message = trim($_POST['message']);
        $type = $_POST['type'];
        $priority = $_POST['priority'];
        $target_roles = isset($_POST['target_roles']) ? implode(',', $_POST['target_roles']) : '';
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $errors = [];
        
        if (empty($title)) {
            $errors[] = 'Title is required';
        }
        
        if (empty($message)) {
            $errors[] = 'Message is required';
        }
        
        if (empty($errors)) {
            $updated = $db->update('announcements', [
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'priority' => $priority,
                'target_roles' => $target_roles,
                'start_date' => $start_date,
                'end_date' => $end_date,
                'is_active' => $is_active
            ], 'id = :id', ['id' => $announcement_id]);
            
            if ($updated) {
                $_SESSION['success_message'] = 'Announcement updated successfully';
            } else {
                $errors[] = 'Failed to update announcement';
            }
        }
        
        if (!empty($errors)) {
            $_SESSION['error_message'] = implode('<br>', $errors);
        }
    } elseif ($action === 'delete_announcement') {
        $announcement_id = $_POST['announcement_id'];
        
        $deleted = $db->delete('announcements', 'id = :id', ['id' => $announcement_id]);
        
        if ($deleted) {
            $_SESSION['success_message'] = 'Announcement deleted successfully';
        } else {
            $errors[] = 'Failed to delete announcement';
        }
    }
    
    header('Location: announcement-settings.php');
    exit();
}

// Get all announcements
$announcements = $db->query("SELECT * FROM announcements ORDER BY created_at DESC");

// Add default values for missing keys in each announcement
foreach ($announcements as &$announcement) {
    $announcement['title'] = $announcement['title'] ?? 'Untitled Announcement';
    $announcement['message'] = $announcement['message'] ?? '';
    $announcement['type'] = $announcement['type'] ?? 'info';
    $announcement['priority'] = $announcement['priority'] ?? 'medium';
    $announcement['target_roles'] = $announcement['target_roles'] ?? '';
    $announcement['start_date'] = $announcement['start_date'] ?? date('Y-m-d H:i:s');
    $announcement['end_date'] = $announcement['end_date'] ?? date('Y-m-d H:i:s', strtotime('+30 days'));
    $announcement['is_active'] = $announcement['is_active'] ?? 1;
    $announcement['created_by'] = $announcement['created_by'] ?? 1;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcement Settings - SamPay Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        
        
        
        
        
        
        
        
        
        
        
        
        
        
        .main-content {
            flex: 1;
            margin-left: 280px;
            transition: all 0.3s ease;
        }
        
        .main-content.expanded {
            margin-left: 70px;
        }
        
        
        
        .page-title {
            font-size: 24px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .content-area {
            padding: 30px;
        }
        
        .announcements-table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .table th {
            background: #f8f9fa;
            border: none;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .announcement-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #dee2e6;
        }
        
        .announcement-card.info {
            border-left-color: #17a2b8;
        }
        
        .announcement-card.success {
            border-left-color: #28a745;
        }
        
        .announcement-card.warning {
            border-left-color: #ffc107;
        }
        
        .announcement-card.danger {
            border-left-color: #dc3545;
        }
        
        .announcement-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }
        
        .announcement-title {
            font-weight: 600;
            color: #2c3e50;
            margin: 0;
        }
        
        .announcement-meta {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .type-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 500;
            text-transform: uppercase;
        }
        
        .type-info { background: #d1ecf1; color: #0c5460; }
        .type-success { background: #d4edda; color: #155724; }
        .type-warning { background: #fff3cd; color: #856404; }
        .type-danger { background: #f8d7da; color: #721c24; }
        
        .priority-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 500;
            text-transform: uppercase;
        }
        
        .priority-low { background: #e2e3e5; color: #383d41; }
        .priority-medium { background: #fff3cd; color: #856404; }
        .priority-high { background: #f8d7da; color: #721c24; }
        .priority-critical { background: #f8d7da; color: #721c24; }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }
        
        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            font-size: 12px;
            cursor: pointer;
            margin: 2px;
        }
        
        .btn-edit { background: #17a2b8; color: white; }
        .btn-delete { background: #dc3545; color: white; }
        
        .modal-content {
            border-radius: 10px;
        }
        
        .form-label {
            font-weight: 500;
            color: #495057;
        }

        /* Dark Premium Modal Overrides */
        .modal-content {
            background: linear-gradient(145deg, #151515 0%, #0a0a0a 100%);
            color: #e5e5e5;
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 20px !important;
            backdrop-filter: blur(10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.5);
        }
        .modal-header {
            border-bottom: 1px solid rgba(255,255,255,0.05);
            padding: 20px 25px;
        }
        .modal-title {
            font-weight: 700;
            color: #fff;
        }
        .btn-close {
            filter: invert(1) grayscale(100%) brightness(200%);
            opacity: 0.8;
            transition: 0.3s;
        }
        .btn-close:hover {
            opacity: 1;
            background-color: #0d6efd;
        }
        .modal-body { padding: 25px; }
        .modal-footer { border-top: 1px solid rgba(255,255,255,0.05); padding: 15px 25px; }
        .modal .form-control, .modal .form-select, .modal .form-check-input {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            color: white;
        }
        .modal .form-control:focus, .modal .form-select:focus {
            background: rgba(255,255,255,0.08);
            border-color: #0d6efd;
            color: white;
            box-shadow: none;
        }
        .modal .form-label { color: #aaa; }
        .modal .form-check-label { color: #ddd; }
        .target-roles { background: rgba(0,0,0,0.2) !important; border-color: rgba(255,255,255,0.1) !important; }
        
        .required {
            color: #dc3545;
        }
        
        .target-roles {
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 10px;
        }
    
        .header {
            background: linear-gradient(135deg, #2c3e50, #34495e);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .header-content {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .back-arrow {
            flex-shrink: 0;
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

        .header-text {
            flex: 1;
            text-align: center;
        }

        .main-content {
            background: #f8f9fa;
            min-height: calc(100vh - 100px);
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .header {
                padding: 15px;
                margin-bottom: 15px;
            }

            .header-content {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }

            .back-btn {
                width: 40px;
                height: 40px;
                font-size: 16px;
            }

            .header-text h1 {
                font-size: 1.5rem;
            }

            .header-text p {
                font-size: 0.9rem;
            }
        }
        
        /* Mobile Responsive Styles */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 10px;
            }
            
            .header {
                margin: 10px;
                padding: 15px;
            }
            
            .header h1 {
                font-size: 24px;
            }
            
            .header p {
                font-size: 14px;
            }
            
            .content-area {
                padding: 15px;
            }
            
            .announcement-card {
                padding: 15px;
                margin-bottom: 15px;
            }
            
            .announcement-actions {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }
            
            .badge {
                font-size: 10px;
                padding: 4px 8px;
            }
            
            .btn {
                font-size: 12px;
                padding: 6px 12px;
            }
            
            .form-control {
                font-size: 14px;
                padding: 8px 12px;
            }
        }
        
        @media (max-width: 480px) {
            .header {
                margin: 5px;
                padding: 10px;
            }
            
            .header h1 {
                font-size: 20px;
            }
            
            .content-area {
                padding: 10px;
            }
            
            .announcement-card {
                padding: 10px;
            }
            
            .announcement-actions {
                gap: 8px;
            }
            
            .btn {
                font-size: 11px;
                padding: 5px 10px;
            }
            
            .form-control {
                font-size: 13px;
                padding: 6px 10px;
            }
        }
</style>
</head>
<body>
    <div class="container-fluid">
        
        <!-- Header -->
        <div class="header">
            <div class="header-content">
                <div class="back-arrow">
                    <a href="../admin_dashboard.php" class="back-btn" title="Back to Dashboard">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                </div>
                <div class="header-text">
                    <h1><i class="fas fa-bullhorn"></i> Announcement Settings</h1>
                    <p>Manage system announcements and notifications</p>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
        <div class="main-content" id="mainContent">
            <!-- Top Bar -->
            <div class="top-bar">
                <div class="d-flex align-items-center gap-3">
                    <a href="../admin_dashboard.php" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                    <h1 class="page-title mb-0">Announcement Settings</h1>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAnnouncementModal">
                        <i class="fas fa-plus"></i> Add Announcement
                    </button>
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <a href="../logout.php" class="btn btn-outline-danger btn-sm">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
            
            <div class="content-area">
                <!-- Breadcrumb Navigation -->
                <nav aria-label="breadcrumb" class="mb-3">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="../admin_dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Announcement Settings</li>
                    </ol>
                </nav>
                
                <!-- Success/Error Messages -->
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Announcements List -->
                <div class="announcements-table">
                    <?php if (empty($announcements)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-bullhorn fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No announcements found</h5>
                            <p class="text-muted">Add your first announcement to get started</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($announcements as $announcement): ?>
                            <div class="announcement-card <?php echo $announcement['type']; ?>">
                                <div class="announcement-header">
                                    <h5 class="announcement-title"><?php echo htmlspecialchars($announcement['title']); ?></h5>
                                    <div class="announcement-meta">
                                        <span class="type-badge type-<?php echo $announcement['type']; ?>">
                                            <?php echo ucfirst($announcement['type']); ?>
                                        </span>
                                        <span class="priority-badge priority-<?php echo $announcement['priority']; ?>">
                                            <?php echo ucfirst($announcement['priority']); ?>
                                        </span>
                                        <span class="status-badge status-<?php echo $announcement['is_active'] ? 'active' : 'inactive'; ?>">
                                            <?php echo $announcement['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                        <div class="btn-group" role="group">
                                            <button class="action-btn btn-edit" onclick="editAnnouncement(<?php echo htmlspecialchars(json_encode($announcement)); ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="action-btn btn-delete" onclick="deleteAnnouncement(<?php echo $announcement['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <p class="mb-2"><?php echo nl2br(htmlspecialchars($announcement['message'])); ?></p>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <small class="text-muted">
                                            <strong>Target Roles:</strong> 
                                            <?php echo $announcement['target_roles'] ? implode(', ', explode(',', $announcement['target_roles'])) : 'All Users'; ?>
                                        </small>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-muted">
                                            <strong>Period:</strong> 
                                            <?php echo date('M d, Y', strtotime($announcement['start_date'])); ?> - 
                                            <?php echo date('M d, Y', strtotime($announcement['end_date'])); ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Announcement Modal -->
    <div class="modal fade" id="addAnnouncementModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Announcement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_announcement">
                        
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="title" class="form-label">Title <span class="required">*</span></label>
                                <input type="text" class="form-control" id="title" name="title" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="type" class="form-label">Type <span class="required">*</span></label>
                                <select class="form-select" id="type" name="type" required>
                                    <option value="">Select Type</option>
                                    <option value="info">Info</option>
                                    <option value="success">Success</option>
                                    <option value="warning">Warning</option>
                                    <option value="danger">Danger</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="message" class="form-label">Message <span class="required">*</span></label>
                            <textarea class="form-control" id="message" name="message" rows="4" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="priority" class="form-label">Priority <span class="required">*</span></label>
                                <select class="form-select" id="priority" name="priority" required>
                                    <option value="">Select Priority</option>
                                    <option value="low">Low</option>
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                    <option value="critical">Critical</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Target Roles</label>
                                <div class="target-roles">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="role_admin" name="target_roles[]" value="admin">
                                        <label class="form-check-label" for="role_admin">Admin</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="role_master_distributor" name="target_roles[]" value="master_distributor">
                                        <label class="form-check-label" for="role_master_distributor">Master Distributor</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="role_distributor" name="target_roles[]" value="distributor">
                                        <label class="form-check-label" for="role_distributor">Distributor</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="role_retailer" name="target_roles[]" value="retailer">
                                        <label class="form-check-label" for="role_retailer">Retailer</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="role_brand_seller" name="target_roles[]" value="brand_seller">
                                        <label class="form-check-label" for="role_brand_seller">Brand Seller</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="role_free_user" name="target_roles[]" value="free_user">
                                        <label class="form-check-label" for="role_free_user">Free User</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="start_date" class="form-label">Start Date <span class="required">*</span></label>
                                <input type="datetime-local" class="form-control" id="start_date" name="start_date" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="end_date" class="form-label">End Date <span class="required">*</span></label>
                                <input type="datetime-local" class="form-control" id="end_date" name="end_date" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" checked>
                                <label class="form-check-label" for="is_active">
                                    Active
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Announcement</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Announcement Modal -->
    <div class="modal fade" id="editAnnouncementModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Announcement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="editAnnouncementForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_announcement">
                        <input type="hidden" name="announcement_id" id="editAnnouncementId">
                        
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="editTitle" class="form-label">Title <span class="required">*</span></label>
                                <input type="text" class="form-control" id="editTitle" name="title" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="editType" class="form-label">Type <span class="required">*</span></label>
                                <select class="form-select" id="editType" name="type" required>
                                    <option value="">Select Type</option>
                                    <option value="info">Info</option>
                                    <option value="success">Success</option>
                                    <option value="warning">Warning</option>
                                    <option value="danger">Danger</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="editMessage" class="form-label">Message <span class="required">*</span></label>
                            <textarea class="form-control" id="editMessage" name="message" rows="4" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="editPriority" class="form-label">Priority <span class="required">*</span></label>
                                <select class="form-select" id="editPriority" name="priority" required>
                                    <option value="">Select Priority</option>
                                    <option value="low">Low</option>
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                    <option value="critical">Critical</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Target Roles</label>
                                <div class="target-roles" id="editTargetRoles">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="editRoleAdmin" name="target_roles[]" value="admin">
                                        <label class="form-check-label" for="editRoleAdmin">Admin</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="editRoleMasterDistributor" name="target_roles[]" value="master_distributor">
                                        <label class="form-check-label" for="editRoleMasterDistributor">Master Distributor</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="editRoleDistributor" name="target_roles[]" value="distributor">
                                        <label class="form-check-label" for="editRoleDistributor">Distributor</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="editRoleRetailer" name="target_roles[]" value="retailer">
                                        <label class="form-check-label" for="editRoleRetailer">Retailer</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="editRoleBrandSeller" name="target_roles[]" value="brand_seller">
                                        <label class="form-check-label" for="editRoleBrandSeller">Brand Seller</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="editRoleFreeUser" name="target_roles[]" value="free_user">
                                        <label class="form-check-label" for="editRoleFreeUser">Free User</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="editStartDate" class="form-label">Start Date <span class="required">*</span></label>
                                <input type="datetime-local" class="form-control" id="editStartDate" name="start_date" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="editEndDate" class="form-label">End Date <span class="required">*</span></label>
                                <input type="datetime-local" class="form-control" id="editEndDate" name="end_date" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="editIsActive" name="is_active">
                                <label class="form-check-label" for="editIsActive">
                                    Active
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Announcement</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Delete Announcement Modal -->
    <div class="modal fade" id="deleteAnnouncementModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Announcement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="deleteAnnouncementForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete_announcement">
                        <input type="hidden" name="announcement_id" id="deleteAnnouncementId">
                        
                        <p>Are you sure you want to delete this announcement? This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete Announcement</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle sidebar
        function toggleSidebar() {
            const sidebar = document.getElementById('adminSidebar');
            const mainContent = document.getElementById('mainContent');
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
        }
        
        // Edit announcement
        function editAnnouncement(announcement) {
            document.getElementById('editAnnouncementId').value = announcement.id;
            document.getElementById('editTitle').value = announcement.title;
            document.getElementById('editMessage').value = announcement.message;
            document.getElementById('editType').value = announcement.type;
            document.getElementById('editPriority').value = announcement.priority;
            document.getElementById('editStartDate').value = announcement.start_date.replace(' ', 'T');
            document.getElementById('editEndDate').value = announcement.end_date.replace(' ', 'T');
            document.getElementById('editIsActive').checked = announcement.is_active == 1;
            
            // Set target roles
            const targetRoles = announcement.target_roles ? announcement.target_roles.split(',') : [];
            document.querySelectorAll('#editTargetRoles input[type="checkbox"]').forEach(checkbox => {
                checkbox.checked = targetRoles.includes(checkbox.value);
            });
            
            new bootstrap.Modal(document.getElementById('editAnnouncementModal')).show();
        }
        
        // Delete announcement
        function deleteAnnouncement(announcementId) {
            document.getElementById('deleteAnnouncementId').value = announcementId;
            new bootstrap.Modal(document.getElementById('deleteAnnouncementModal')).show();
        }
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const startDate = new Date(document.getElementById('start_date').value);
            const endDate = new Date(document.getElementById('end_date').value);
            
            if (startDate >= endDate) {
                e.preventDefault();
                alert('End Date must be after Start Date');
                return false;
            }
        });
    </script>
</body>
</html>
