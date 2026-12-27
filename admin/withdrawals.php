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

$success = '';
$error = '';

// Handle Actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];
    $withdraw = $db->selectOne('withdrawals', '*', 'id = :id', ['id' => $id]);
    
    if ($withdraw && $withdraw['status'] === 'pending') {
        $db->beginTransaction();
        try {
            if ($action === 'approve') {
                // Update withdrawal status
                $db->update('withdrawals', ['status' => 'approved'], 'id = :id', ['id' => $id]);
                
                // Update corresponding transaction status
                $db->execute("UPDATE transactions SET status = 'success' WHERE reference_id = :ref", ['ref' => 'WDR' . $id]);
                
                $success = 'Withdrawal approved successfully!';
            } elseif ($action === 'reject') {
                $note = trim($_POST['admin_note'] ?? 'Request rejected by admin.');
                
                // Update withdrawal status
                $db->update('withdrawals', ['status' => 'rejected', 'admin_note' => $note], 'id = :id', ['id' => $id]);
                
                // Refund user balance
                $db->execute("UPDATE users SET balance = balance + :amount WHERE id = :id", [
                    'amount' => $withdraw['amount'],
                    'id' => $withdraw['user_id']
                ]);
                
                // Update corresponding transaction status
                $db->execute("UPDATE transactions SET status = 'failed', description = CONCAT(description, ' (Rejected: ', :note, ')') WHERE reference_id = :ref", [
                    'note' => $note,
                    'ref' => 'WDR' . $id
                ]);
                
                $success = 'Withdrawal rejected and funds refunded to user.';
            }
            $db->commit();
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Error processing action. Please try again.';
        }
    }
}

// Get all pending withdrawals first
$pendingWithdrawals = $db->query("SELECT w.*, u.username, u.full_name as user_full_name FROM withdrawals w JOIN users u ON w.user_id = u.id WHERE w.status = 'pending' ORDER BY w.created_at ASC");

// Get recent history
$historyWithdrawals = $db->query("SELECT w.*, u.username FROM withdrawals w JOIN users u ON w.user_id = u.id WHERE w.status != 'pending' ORDER BY w.updated_at DESC LIMIT 50");

$pageTitle = 'Manage Withdrawals';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $pageTitle; ?> - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma; }
        .header { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); color: white; padding: 2rem 0; margin-bottom: 2rem; border-radius: 0 0 20px 20px; }
        .card { border-radius: 15px; border: none; box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .table img { width: 35px; height: 35px; border-radius: 50%; margin-right: 10px; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-approved { background: #d4edda; color: #155724; }
        .status-rejected { background: #f8d7da; color: #721c24; }
        .bank-details { font-size: 0.85rem; color: #666; }
        .btn-action { padding: 5px 15px; border-radius: 8px; font-weight: 600; font-size: 0.85rem; text-decoration: none; }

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
            background-color: #dc3545;
        }
        .modal-body { padding: 25px; }
        .modal-footer { border-top: 1px solid rgba(255,255,255,0.05); padding: 15px 25px; }
        .form-control {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            color: white;
        }
        .form-control:focus {
            background: rgba(255,255,255,0.08);
            border-color: #38ef7d;
            color: white;
            box-shadow: none;
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="header text-center">
        <h1><i class="fas fa-money-bill-transfer me-2"></i> Withdrawal Requests</h1>
        <p>Manage and process user commission withdrawals</p>
    </div>

    <div class="container">
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Pending Requests -->
        <div class="card p-4">
            <h4 class="mb-4 text-primary"><i class="fas fa-clock me-2"></i> Pending Approvals</h4>
            <?php if (!empty($pendingWithdrawals)): ?>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>User</th>
                                <th>Amount</th>
                                <th>Bank Details</th>
                                <th>Requested Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendingWithdrawals as $w): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold"><?php echo htmlspecialchars($w['user_full_name'] ?: $w['username']); ?></div>
                                    <div class="small text-muted">@<?php echo htmlspecialchars($w['username']); ?></div>
                                </td>
                                <td><span class="fs-5 fw-bold text-success">LKR <?php echo number_format($w['amount'], 2); ?></span></td>
                                <td>
                                    <div class="fw-bold"><?php echo htmlspecialchars($w['bank_name']); ?></div>
                                    <div class="bank-details">
                                        Acc: <?php echo htmlspecialchars($w['account_number']); ?><br>
                                        Name: <?php echo htmlspecialchars($w['account_holder_name']); ?>
                                    </div>
                                </td>
                                <td><?php echo date('d M, Y', strtotime($w['created_at'])); ?></td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <a href="?action=approve&id=<?php echo $w['id']; ?>" class="btn-action bg-success text-white" onclick="return confirm('Approve this withdrawal?')">Approve</a>
                                        <button class="btn-action bg-danger text-white border-0" data-bs-toggle="modal" data-bs-target="#rejectModal<?php echo $w['id']; ?>">Reject</button>
                                    </div>

                                    <!-- Reject Modal -->
                                    <div class="modal fade" id="rejectModal<?php echo $w['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Reject Withdrawal</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form action="?action=reject&id=<?php echo $w['id']; ?>" method="POST">
                                                    <div class="modal-body">
                                                        <p>Are you sure you want to reject this request for <strong>LKR <?php echo number_format($w['amount'], 2); ?></strong>?</p>
                                                        <p class="text-muted small">Funds will be refunded to the user's wallet.</p>
                                                        <div class="mb-3">
                                                            <label class="form-label">Reason for Rejection</label>
                                                            <textarea name="admin_note" class="form-control" rows="3" placeholder="e.g. Invalid account details"></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                        <button type="submit" class="btn btn-danger">Confirm Reject</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-check-circle text-success fs-1 mb-3"></i>
                    <p class="text-muted">No pending withdrawal requests found.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- History -->
        <div class="card p-4">
            <h4 class="mb-4"><i class="fas fa-history me-2"></i> Recent History</h4>
            <?php if (!empty($historyWithdrawals)): ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>User</th>
                                <th>Amount</th>
                                <th>Bank</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historyWithdrawals as $w): ?>
                            <tr>
                                <td>@<?php echo htmlspecialchars($w['username']); ?></td>
                                <td>LKR <?php echo number_format($w['amount'], 2); ?></td>
                                <td><?php echo htmlspecialchars($w['bank_name']); ?></td>
                                <td><?php echo date('d M, Y', strtotime($w['updated_at'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $w['status']; ?>">
                                        <?php echo ucfirst($w['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-center text-muted">No history available.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
