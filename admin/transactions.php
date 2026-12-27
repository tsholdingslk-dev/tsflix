<?php
session_start();
require_once '../config.php';
require_once '../database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$db = new Database();

// Filtering
$type = $_GET['type'] ?? '';
$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

$params = [];
$query = "SELECT t.*, u.username FROM transactions t JOIN users u ON t.user_id = u.id WHERE 1=1";

if (!empty($type)) {
    $query .= " AND t.type = :type";
    $params['type'] = $type;
}
if (!empty($status)) {
    $query .= " AND t.status = :status";
    $params['status'] = $status;
}
if (!empty($search)) {
    $query .= " AND (u.username LIKE :search OR t.description LIKE :search OR t.reference_id LIKE :search)";
    $params['search'] = "%$search%";
}

$query .= " ORDER BY t.created_at DESC LIMIT 500";
$transactions = $db->query($query, $params);

// Stats
$totalCredit = $db->query("SELECT SUM(amount) as total FROM transactions WHERE type='credit' AND status='success'")[0]['total'] ?? 0;
$totalDebit = $db->query("SELECT SUM(amount) as total FROM transactions WHERE type='debit' AND status='success'")[0]['total'] ?? 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction History - TSFlix Admin</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
        .header { background: #2c3e50; color: white; padding: 2rem 0; margin-bottom: 2rem; }
        .card { border: none; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .table th { background: #f1f5f9; text-transform: uppercase; font-size: 0.8rem; letter-spacing: 1px; color: #64748b; border: none; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-failed { background: #fee2e2; color: #991b1b; }
        .type-credit { color: #16a34a; font-weight: 700; }
        .type-debit { color: #dc2626; font-weight: 700; }
    </style>
</head>
<body>
    <div class="header">
        <div class="container d-flex justify-content-between align-items-center">
            <div>
                <a href="../admin_dashboard.php" class="text-white text-decoration-none mb-2 d-inline-block"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
                <h1><i class="fas fa-receipt"></i> Transaction History</h1>
            </div>
            <div class="text-end">
                <div class="h5 mb-0">Total Gross: LKR <?php echo number_format($totalDebit); ?></div>
                <small class="opacity-75">Processed through wallet system</small>
            </div>
        </div>
    </div>

    <div class="container pb-5">
        <div class="card p-4 mb-4">
            <form class="row g-3">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Search by user or reference..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <select name="type" class="form-select">
                        <option value="">All Types</option>
                        <option value="credit" <?php echo $type == 'credit' ? 'selected' : ''; ?>>Credit (Inflow)</option>
                        <option value="debit" <?php echo $type == 'debit' ? 'selected' : ''; ?>>Debit (Outflow)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="success" <?php echo $status == 'success' ? 'selected' : ''; ?>>Success</option>
                        <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
            </form>
        </div>

        <div class="card overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Date</th>
                            <th>User</th>
                            <th>Reference</th>
                            <th>Description</th>
                            <th>Amount</th>
                            <th class="pe-4">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($transactions)): ?>
                            <tr><td colspan="6" class="text-center py-5 text-muted">No transactions found.</td></tr>
                        <?php else: ?>
                            <?php foreach($transactions as $t): ?>
                                <tr>
                                    <td class="ps-4 small"><?php echo date('M d, Y H:i', strtotime($t['created_at'])); ?></td>
                                    <td class="fw-bold"><?php echo htmlspecialchars($t['username']); ?></td>
                                    <td class="small font-monospace text-muted"><?php echo htmlspecialchars($t['reference_id']); ?></td>
                                    <td><?php echo htmlspecialchars($t['description']); ?></td>
                                    <td class="<?php echo $t['type'] == 'credit' ? 'type-credit' : 'type-debit'; ?>">
                                        <?php echo $t['type'] == 'credit' ? '+' : '-'; ?> LKR <?php echo number_format($t['amount'], 2); ?>
                                    </td>
                                    <td class="pe-4">
                                        <span class="badge rounded-pill badge-<?php echo $t['status']; ?>">
                                            <?php echo strtoupper($t['status']); ?>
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
