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
$user = $db->selectOne('users', '*', 'id = :id', ['id' => $_SESSION['user_id']]);

if ($user['role'] !== 'admin') {
    header('Location: ../admin_dashboard.php');
    exit();
}

// Get search term
$search = $_GET['search'] ?? '';
$whereClause = '';
$params = [];

if (!empty($search)) {
    $whereClause = "WHERE username LIKE :s OR email LIKE :s OR full_name LIKE :s OR phone LIKE :s";
    $params = ['s' => "%$search%"];
}

// Get all users from database
$users = $db->query("SELECT * FROM users $whereClause ORDER BY created_at DESC", $params);

// Get user counts by role
$userCounts = [];
$roles = ['admin', 'user', 'publisher', 'member'];
foreach ($roles as $role) {
    $count = $db->query("SELECT COUNT(*) as count FROM users WHERE role = :role", ['role' => $role])[0]['count'];
    $userCounts[$role] = $count;
}
$activeUsersCount = $db->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1")[0]['count'];

$totalUsers = count($users);
$pageTitle = 'Users List';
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
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
        }
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            height: 100%;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .table-container {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .btn-add-user {
            background: linear-gradient(135deg, #28a745 0%, #218838 100%);
            border: none;
            border-radius: 10px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
        }
        .search-container {
            margin-bottom: 30px;
        }
        .search-form {
            display: flex;
            gap: 10px;
            max-width: 600px;
            margin: 0 auto;
        }
        .search-input {
            border-radius: 20px 0 0 20px;
            padding-left: 20px;
            border: 2px solid #e9ecef;
        }
        .search-btn {
            border-radius: 0 20px 20px 0;
            padding: 0 25px;
            background: #2a5298;
            color: white;
            border: none;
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
                        <a href="../admin_dashboard.php" class="back-btn" title="Back to Dashboard">
                            <i class="fas fa-arrow-left"></i>
                        </a>
                    </div>
                    <div class="header-text">
                        <h1>Users List</h1>
                        <p>Manage all users in the system</p>
                    </div>
                </div>
            </div>

            <!-- Success/Error Messages -->
            <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($_GET['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($_GET['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-2 mb-4">
                    <div class="stats-card text-center">
                        <div class="stat-icon" style="color: #1e3c72; font-size: 2.5rem; margin-bottom: 1rem;">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-number h3 mb-2"><?php echo $totalUsers; ?></div>
                        <div class="stat-label text-muted">Total Users</div>
                    </div>
                </div>
                
                <div class="col-md-2 mb-4">
                    <div class="stats-card text-center">
                        <div class="stat-icon" style="color: #e74c3c; font-size: 2.5rem; margin-bottom: 1rem;">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <div class="stat-number h3 mb-2"><?php echo $userCounts['admin'] ?? 0; ?></div>
                        <div class="stat-label text-muted">Admins</div>
                    </div>
                </div>
                
                <div class="col-md-2 mb-4">
                    <div class="stats-card text-center">
                        <div class="stat-icon" style="color: #2ecc71; font-size: 2.5rem; margin-bottom: 1rem;">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="stat-number h3 mb-2"><?php echo $userCounts['user'] ?? 0; ?></div>
                        <div class="stat-label text-muted">Users</div>
                    </div>
                </div>

                <div class="col-md-2 mb-4">
                    <div class="stats-card text-center">
                        <div class="stat-icon" style="color: #9b59b6; font-size: 2.5rem; margin-bottom: 1rem;">
                            <i class="fas fa-video"></i>
                        </div>
                        <div class="stat-number h3 mb-2"><?php echo $userCounts['publisher'] ?? 0; ?></div>
                        <div class="stat-label text-muted">Publishers</div>
                    </div>
                </div>

                <div class="col-md-2 mb-4">
                    <div class="stats-card text-center">
                        <div class="stat-icon" style="color: #f1c40f; font-size: 2.5rem; margin-bottom: 1rem;">
                            <i class="fas fa-id-card"></i>
                        </div>
                        <div class="stat-number h3 mb-2"><?php echo $userCounts['member'] ?? 0; ?></div>
                        <div class="stat-label text-muted">Members</div>
                    </div>
                </div>
                
                <div class="col-md-2 mb-4">
                    <div class="stats-card text-center">
                        <div class="stat-icon" style="color: #2c3e50; font-size: 2.5rem; margin-bottom: 1rem;">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div class="stat-number h3 mb-2"><?php echo $activeUsersCount; ?></div>
                        <div class="stat-label text-muted">Active Users</div>
                    </div>
                </div>
            </div>

            <!-- Search Section -->
            <div class="search-container">
                <form class="search-form" method="GET">
                    <input type="text" name="search" class="form-control search-input" 
                           placeholder="Search by username, email, name or phone..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn search-btn">
                        <i class="fas fa-search me-2"></i>Search
                    </button>
                    <?php if (!empty($search)): ?>
                        <a href="users-list.php" class="btn btn-secondary rounded-pill">Clear</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Users Table -->
            <div class="table-container">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3><i class="fas fa-list me-2"></i> <?php echo !empty($search) ? 'Search Results' : 'All Users'; ?></h3>
                    <a href="add-user.php" class="btn btn-add-user text-white">
                        <i class="fas fa-user-plus me-2"></i>Add New User
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Contact info</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Balance</th>
                                <th>Joined</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><?php echo $u['id']; ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm me-2 bg-light rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                                <i class="fas fa-user text-secondary"></i>
                                            </div>
                                            <div>
                                                <div class="fw-bold"><?php echo htmlspecialchars($u['username']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($u['full_name'] ?? 'No Name'); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="small"><i class="fas fa-envelope me-1 text-muted"></i><?php echo htmlspecialchars($u['email']); ?></div>
                                        <div class="small"><i class="fas fa-phone me-1 text-muted"></i><?php echo htmlspecialchars($u['phone'] ?? 'N/A'); ?></div>
                                    </td>
                                    <td>
                                        <span class="role-badge role-<?php echo $u['role']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $u['role'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($u['is_active']): ?>
                                            <span class="badge bg-success rounded-pill px-3">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger rounded-pill px-3">Suspended</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-primary">LKR <?php echo number_format($u['balance'], 2); ?></div>
                                    </td>
                                    <td class="small"><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                                    <td class="text-end">
                                        <div class="btn-group">
                                            <a href="edit-user.php?id=<?php echo $u['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit / Adjust Balance">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="toggle-user-status.php?id=<?php echo $u['id']; ?>&status=<?php echo $u['is_active'] ? 'inactive' : 'active'; ?>" 
                                               class="btn btn-sm <?php echo $u['is_active'] ? 'btn-outline-warning' : 'btn-outline-success'; ?>" 
                                               title="<?php echo $u['is_active'] ? 'Suspend Account' : 'Activate Account'; ?>"
                                               onclick="return confirm('Are you sure you want to <?php echo $u['is_active'] ? 'suspend' : 'activate'; ?> this user?')">
                                                <i class="fas fa-<?php echo $u['is_active'] ? 'user-slash' : 'user-check'; ?>"></i>
                                            </a>
                                            <a href="delete-user.php?id=<?php echo $u['id']; ?>" class="btn btn-sm btn-outline-danger" title="Delete User"
                                               onclick="return confirm('CRITICAL: Are you sure you want to DELETE this user? This cannot be undone.')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <style>
        .main-content {
            margin-left: 250px;
            padding: 20px;
            min-height: 100vh;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: #2c3e50;
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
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

        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .header p {
            font-size: 16px;
            opacity: 0.9;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #7f8c8d;
            font-size: 1rem;
        }

        .users-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e9ecef;
        }

        .section-header h3 {
            color: #2c3e50;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header-actions {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
            color: white;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        .btn-warning {
            background: #ffc107;
            color: #212529;
        }

        .btn-warning:hover {
            background: #e0a800;
            color: #212529;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background: #c82333;
            color: white;
        }

        .table-container {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            margin-bottom: 0;
        }

        .table th {
            background: #f8f9fa;
            color: #2c3e50;
            font-weight: 600;
            border-top: none;
            padding: 15px 12px;
        }

        .table td {
            padding: 12px;
            vertical-align: middle;
        }

    <style>
        .role-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .role-admin { background: #fee2e2; color: #991b1b; }
        .role-publisher { background: #fef3c7; color: #92400e; }
        .role-user { background: #dcfce7; color: #166534; }
        .role-member { background: #e0e7ff; color: #3730a3; }
        
        .avatar-sm i { font-size: 0.9rem; }
        .table th { font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; color: #64748b; }
        .btn-group .btn { padding: 0.4rem 0.7rem; }
    </style>
    </div> <!-- container -->
    </div> <!-- container-fluid -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
