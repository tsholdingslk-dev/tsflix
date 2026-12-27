<?php
session_start();
require_once '../config.php';
require_once '../database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$db = new Database();

// Basic list of subscriptions
$subscriptions = $db->query("
    SELECT s.*, u.username, p.name as plan_name 
    FROM ott_subscriptions s
    JOIN users u ON s.user_id = u.id
    JOIN ott_plans p ON s.plan_id = p.id
    ORDER BY s.created_at DESC
");

// Stats
$activeCount = 0;
foreach($subscriptions as $s) if($s['status'] == 'active') $activeCount++;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Subscriptions - TSFlix Admin</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1e3a8a;
            --accent: #e50914;
        }
        body { background: #f0f2f5; font-family: 'Outfit', 'Segoe UI', sans-serif; }
        .header { 
            background: linear-gradient(135deg, #1e3a8a, #1e40af); 
            color: white; 
            padding: 3rem 0; 
            margin-bottom: -4rem;
            border-radius: 0 0 50px 50px;
        }
        .stats-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            border: 1px solid rgba(0,0,0,0.05);
            transition: 0.3s;
        }
        .stats-card:hover { transform: translateY(-5px); }
        .table-card {
            background: white;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.05);
            border: 1px solid rgba(0,0,0,0.05);
            overflow: hidden;
        }
        .badge-active { background: #dcfce7; color: #166534; font-weight: 700; }
        .badge-expired { background: #fee2e2; color: #991b1b; font-weight: 700; }
        .badge-cancelled { background: #f1f5f9; color: #475569; font-weight: 700; }
        .table thead th {
            background: #f8fafc;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 1px;
            font-weight: 800;
            color: #64748b;
            padding: 1.25rem 1rem;
            border-bottom: 2px solid #f1f5f9;
        }
        .table tbody td { padding: 1.25rem 1rem; font-size: 0.9rem; }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <a href="../admin_dashboard.php" class="text-white text-decoration-none mb-3 d-inline-flex align-items-center gap-2 opacity-75 hover:opacity-100 transition">
                        <i class="fas fa-chevron-left"></i> Back to Dashboard
                    </a>
                    <h1 class="fw-black uppercase tracking-tighter display-5 mb-0">
                        <i class="fas fa-ticket me-2"></i> Subscriptions
                    </h1>
                </div>
                <div class="stats-card text-dark">
                    <div class="text-muted text-uppercase small fw-bold tracking-widest mb-1">Active Subscribers</div>
                    <div class="h3 mb-0 fw-black text-primary"><?php echo $activeCount; ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="container pb-5" style="margin-top: 6rem;">
        <div class="table-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Subscriber</th>
                            <th>Plan Type</th>
                            <th>Amount Paid</th>
                            <th>Activation Date</th>
                            <th>Expiry Date</th>
                            <th class="pe-4">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($subscriptions)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <div class="opacity-20 mb-3"><i class="fas fa-search fa-3x"></i></div>
                                    <div class="text-muted fw-bold">No active or past subscriptions found in the database.</div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach($subscriptions as $s): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                <i class="fas fa-user text-primary"></i>
                                            </div>
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($s['username']); ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary px-3 py-2">
                                            <?php echo htmlspecialchars($s['plan_name']); ?>
                                        </span>
                                    </td>
                                    <td class="fw-bold">LKR <?php echo number_format($s['amount_paid'], 2); ?></td>
                                    <td class="text-muted"><?php echo date('M d, Y', strtotime($s['start_date'])); ?></td>
                                    <td class="fw-bold <?php echo (strtotime($s['end_date']) < time()) ? 'text-danger' : 'text-success'; ?>">
                                        <?php echo date('M d, Y', strtotime($s['end_date'])); ?>
                                    </td>
                                    <td class="pe-4">
                                        <span class="badge badge-<?php echo strtolower($s['status']); ?> rounded-pill px-3 py-2">
                                            <i class="fas fa-circle me-1 small"></i> <?php echo strtoupper($s['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
