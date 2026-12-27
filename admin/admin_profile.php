<?php
session_start();
require_once '../config.php';
require_once '../database.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$db = new Database();

// Initialize default values
$totalUsers = 0;
$totalTransactions = 0;
$totalDeposits = 0;
$activeUsers = 0;
$userDistribution = [];
$recentTransactions = [];
$adminEarnedCommission = 0;
$pendingCommissions = 0;
$providerStats = [];
$admin = null;
$error = '';

try {
    // Get admin user details
    $admin = $db->selectOne('users', '*', 'id = :id', ['id' => $_SESSION['user_id']]);
    
    // Get system statistics
    $totalUsers = $db->query("SELECT COUNT(*) as count FROM users WHERE role != 'admin'")[0]['count'] ?? 0;
    $totalTransactions = $db->query("SELECT COUNT(*) as count FROM transactions")[0]['count'] ?? 0;
    $totalDeposits = $db->query("SELECT SUM(amount) as total FROM transactions WHERE status = 'success'")[0]['total'] ?? 0;
    
    // Check if is_active column exists, if not use status column
    try {
        $activeUsers = $db->query("SELECT COUNT(*) as count FROM users WHERE status = 'active' AND role != 'admin'")[0]['count'] ?? 0;
    } catch (Exception $e) {
        // Fallback if is_active column doesn't exist
        $activeUsers = $db->query("SELECT COUNT(*) as count FROM users WHERE role != 'admin'")[0]['count'] ?? 0;
    }
    
    // Get user distribution by role
    $userDistribution = $db->query("
        SELECT role, COUNT(*) as count 
        FROM users 
        WHERE role != 'admin' 
        GROUP BY role 
        ORDER BY count DESC
    ") ?: [];
    
    // Get recent transactions
    $recentTransactions = $db->query("
        SELECT t.*, u.full_name, u.username, u.role
        FROM transactions t
        JOIN users u ON t.user_id = u.id
        ORDER BY t.created_at DESC
        LIMIT 10
    ") ?: [];
    
    // Get admin commission statistics
    try {
        // Calculate admin's earned commission from commission_reports table
        $adminEarnedCommission = $db->query("
            SELECT SUM(commission_amount) as total 
            FROM commission_reports 
            WHERE user_id = :admin_id
        ", ['admin_id' => $_SESSION['user_id']])[0]['total'] ?? 0;
        
        // Get pending commissions from commission_reports
        $pendingCommissions = $db->query("
            SELECT SUM(commission_amount) as total 
            FROM commission_reports 
            WHERE user_id = :admin_id AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)
        ", ['admin_id' => $_SESSION['user_id']])[0]['total'] ?? 0;
    } catch (Exception $e) {
        $adminEarnedCommission = 0;
        $pendingCommissions = 0;
    }
    
    // Get provider statistics
    $providerStats = $db->query("
        SELECT provider_name, COUNT(*) as transaction_count, SUM(amount) as total_amount
        FROM transactions 
        WHERE status = 'success'
        GROUP BY provider_name
        ORDER BY total_amount DESC
        LIMIT 5
    ") ?: [];
    
} catch (Exception $e) {
    $error = "Error loading profile data: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile - Mobile Recharge System</title>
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
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #333;
        }
        .stat-label {
            color: #666;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .profile-section {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .section-title {
            color: #333;
            font-weight: 600;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #f8f9fa;
        }
        .transaction-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #f8f9fa;
        }
        .transaction-item:last-child {
            border-bottom: none;
        }
        .transaction-details {
            flex: 1;
        }
        .transaction-amount {
            text-align: right;
        }
        .status-success { color: #28a745; }
        .status-failed { color: #dc3545; }
        .status-processing { color: #ffc107; }
        .role-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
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
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($admin['full_name']); ?>&size=120&background=667eea&color=fff" 
                             alt="Profile" class="profile-avatar">
                    </div>
                    <div class="col-md-10">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h1 class="mb-2"><?php echo htmlspecialchars($admin['full_name']); ?></h1>
                                <p class="mb-1"><i class="fas fa-user-tie"></i> System Administrator</p>
                                <p class="mb-1"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($admin['email']); ?></p>
                                <p class="mb-0"><i class="fas fa-calendar"></i> Member since <?php echo date('F Y', strtotime($admin['created_at'])); ?></p>
                            </div>
                            <div>
                                <a href="../admin_dashboard.php" class="btn btn-outline-light me-2">
                                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                                </a>
                                <a href="../edit_profile.php" class="btn btn-light">
                                    <i class="fas fa-edit"></i> Edit Profile
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="container">
            <!-- System Statistics -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="stat-card text-center">
                        <div class="stat-icon text-primary">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($totalUsers); ?></div>
                        <div class="stat-label">Total Users</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card text-center">
                        <div class="stat-icon text-success">
                            <i class="fas fa-exchange-alt"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($totalTransactions); ?></div>
                        <div class="stat-label">Total Transactions</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card text-center">
                        <div class="stat-icon text-warning">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="stat-number">LKR <?php echo number_format($totalDeposits, 2); ?></div>
                        <div class="stat-label">Total Deposits</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card text-center">
                        <div class="stat-icon text-info">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($activeUsers); ?></div>
                        <div class="stat-label">Active Users</div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- User Distribution -->
                <div class="col-md-6 mb-4">
                    <div class="profile-section">
                        <h4 class="section-title"><i class="fas fa-chart-pie"></i> User Distribution</h4>
                        <?php foreach ($userDistribution as $role): ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="role-badge role-<?php echo $role['role']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $role['role'])); ?>
                            </span>
                            <strong><?php echo $role['count']; ?> users</strong>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Commission Statistics -->
                <div class="col-md-6 mb-4">
                    <div class="profile-section">
                        <h4 class="section-title"><i class="fas fa-percentage"></i> Commission Overview</h4>
                        <div class="row">
                            <div class="col-6">
                                <div class="text-center">
                                    <div class="stat-number text-success">LKR <?php echo number_format($adminEarnedCommission, 2); ?></div>
                                    <div class="stat-label">Admin Earned</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="text-center">
                                    <div class="stat-number text-warning">LKR <?php echo number_format($pendingCommissions, 2); ?></div>
                                    <div class="stat-label">Pending</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Providers -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="profile-section">
                        <h4 class="section-title"><i class="fas fa-tower-broadcast"></i> Top Service Providers</h4>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Provider</th>
                                        <th>Transactions</th>
                                        <th>Total Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($providerStats as $provider): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($provider['provider_name']); ?></td>
                                        <td><?php echo number_format($provider['transaction_count']); ?></td>
                                        <td>LKR <?php echo number_format($provider['total_amount'], 2); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Transactions -->
            <div class="row">
                <div class="col-12">
                    <div class="profile-section">
                        <h4 class="section-title"><i class="fas fa-history"></i> Recent System Activity</h4>
                        <div class="transactions-list">
                            <?php if (!empty($recentTransactions)): ?>
                                <?php foreach ($recentTransactions as $transaction): ?>
                                <div class="transaction-item">
                                    <div class="transaction-details">
                                        <div class="fw-bold"><?php echo htmlspecialchars($transaction['full_name']); ?></div>
                                        <div class="text-muted small">
                                            <?php echo ucfirst(str_replace('_', ' ', $transaction['service_type'])); ?> - 
                                            <?php echo htmlspecialchars($transaction['provider_name']); ?>
                                        </div>
                                        <div class="text-muted small">
                                            <?php echo date('M d, Y H:i', strtotime($transaction['created_at'])); ?>
                                        </div>
                                    </div>
                                    <div class="transaction-amount">
                                        <div class="fw-bold">LKR <?php echo number_format($transaction['amount'], 2); ?></div>
                                        <div class="status-<?php echo $transaction['status']; ?>">
                                            <?php echo ucfirst($transaction['status']); ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center text-muted py-4">
                                    <i class="fas fa-inbox fa-3x mb-3"></i>
                                    <p>No recent transactions found</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
