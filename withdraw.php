<?php
session_start();
require_once 'config.php';
require_once 'database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'publisher' && $_SESSION['role'] !== 'admin')) {
    header('Location: dashboard.php');
    exit();
}

$db = new Database();
$userId = $_SESSION['user_id'];
$user = $db->selectOne('users', '*', 'id = :id', ['id' => $userId]);

$error = '';
$success = '';

// Sri Lankan Banks List
$banks = [
    "Bank of Ceylon (BOC)",
    "People's Bank",
    "Commercial Bank of Ceylon",
    "Hatton National Bank (HNB)",
    "Sampath Bank",
    "Seylan Bank",
    "Nations Trust Bank (NTB)",
    "DFCC Bank",
    "Pan Asia Bank",
    "Union Bank of Colombo",
    "Amana Bank",
    "Cargills Bank",
    "National Savings Bank (NSB)"
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $amount = floatval($_POST['amount'] ?? 0);
    $bankName = trim($_POST['bank_name'] ?? '');
    $accountNumber = trim($_POST['account_number'] ?? '');
    $accountHolder = trim($_POST['account_holder_name'] ?? '');
    
    $minWithdrawal = 500; // Minimum withdrawal amount
    
    if (empty($bankName) || empty($accountNumber) || empty($accountHolder) || $amount <= 0) {
        $error = 'Please fill in all fields correctly.';
    } elseif ($amount < $minWithdrawal) {
        $error = "Minimum withdrawal amount is LKR " . number_format($minWithdrawal, 2);
    } elseif ($amount > $user['balance']) {
        $error = 'Insufficient balance in your wallet.';
    } else {
        $db->beginTransaction();
        try {
            // 1. Create withdrawal request
            $withdrawId = $db->insert('withdrawals', [
                'user_id' => $userId,
                'amount' => $amount,
                'bank_name' => $bankName,
                'account_number' => $accountNumber,
                'account_holder_name' => $accountHolder,
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            if ($withdrawId) {
                // 2. Deduct from user balance immediately (holds the funds)
                $db->execute("UPDATE users SET balance = balance - :amount WHERE id = :id", [
                    'amount' => $amount,
                    'id' => $userId
                ]);
                
                // 3. Create transaction record
                $db->insert('transactions', [
                    'user_id' => $userId,
                    'type' => 'debit',
                    'amount' => $amount,
                    'description' => "Withdrawal request to $bankName ($accountNumber)",
                    'status' => 'pending',
                    'service_type' => 'Withdrawal',
                    'reference_id' => 'WDR' . $withdrawId,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
                
                $db->commit();
                $success = 'Withdrawal request submitted successfully! Payment will be processed within 24 hours.';
                // Refresh user data
                $user = $db->selectOne('users', '*', 'id = :id', ['id' => $userId]);
            } else {
                throw new Exception("Failed to create withdrawal record.");
            }
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Error processing request. Please try again.';
        }
    }
}

// Get recent withdrawals
$recentWithdrawals = $db->query("SELECT * FROM withdrawals WHERE user_id = :id ORDER BY created_at DESC LIMIT 10", ['id' => $userId]);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdraw Commission - TSFlix</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; background: #0a0a0f; color: #e5e5e5; }
        .main-content { padding: 40px 20px; max-width: 800px; margin: 0 auto; }
        .card { background: #141414; border-radius: 20px; padding: 30px; border: 1px solid rgba(255,255,255,0.05); margin-bottom: 30px; }
        .balance-card { background: linear-gradient(135deg, #e50914, #7209b7); color: white; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 40px; }
        .balance-card h2 { font-size: 2.5rem; font-weight: 800; margin: 10px 0; }
        .form-label { display: block; margin-bottom: 8px; font-weight: 600; color: #aaa; font-size: 0.9rem; }
        .form-control { width: 100%; padding: 12px 15px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: white; margin-bottom: 20px; outline: none; transition: 0.3s; }
        .form-control:focus { border-color: #e50914; background: rgba(255,255,255,0.1); }
        .btn-submit { width: 100%; padding: 15px; background: #e50914; border: none; border-radius: 12px; color: white; font-weight: 700; font-size: 1rem; cursor: pointer; transition: 0.3s; }
        .btn-submit:hover { background: #f40a16; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(229, 9, 20, 0.4); }
        .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; font-size: 0.9rem; }
        .alert-danger { background: rgba(231, 76, 60, 0.15); color: #e74c3c; border: 1px solid rgba(231, 76, 60, 0.2); }
        .alert-success { background: rgba(46, 204, 113, 0.15); color: #2ecc71; border: 1px solid rgba(46, 204, 113, 0.2); }
        
        .history-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .history-table th { text-align: left; color: #666; font-size: 0.8rem; text-transform: uppercase; padding: 10px; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .history-table td { padding: 15px 10px; border-bottom: 1px solid rgba(255,255,255,0.02); font-size: 0.9rem; }
        .status { padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; }
        .status-pending { background: rgba(241, 196, 15, 0.1); color: #f1c40f; }
        .status-approved { background: rgba(46, 204, 113, 0.1); color: #2ecc71; }
        .status-rejected { background: rgba(231, 76, 60, 0.1); color: #e74c3c; }
        
        .back-link { display: inline-flex; align-items: center; gap: 8px; color: #aaa; text-decoration: none; margin-bottom: 20px; transition: 0.3s; }
        .back-link:hover { color: white; }
    </style>
</head>
<body>

<div class="main-content">
    <a href="user_dashboard.php" class="back-link" style="background: rgba(255,255,255,0.05); padding: 10px 20px; border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); font-weight: 600; font-size: 0.9rem; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; margin-bottom: 25px; color: #fff;">
        <i class="fas fa-arrow-left"></i> Dashboard
    </a>
    
    <div class="card balance-card" style="padding: 45px 30px; border-radius: 24px; box-shadow: 0 20px 40px rgba(229, 9, 20, 0.3); border: none; margin-bottom: 40px; text-align: center;">
        <p style="font-size: 0.9rem; text-transform: uppercase; letter-spacing: 2px; opacity: 0.9; margin-bottom: 10px;">Total Withdrawable Balance</p>
        <h2 style="font-size: 3.5rem; font-weight: 900; margin-bottom: 12px; line-height: 1;">LKR <?php echo number_format($user['balance'], 2); ?></h2>
        <div style="background: rgba(255,255,255,0.15); padding: 6px 15px; border-radius: 20px; display: inline-block; font-size: 0.85rem; font-weight: 600;">
            Includes Top-ups + Referral Earnings
        </div>
    </div>

    <div class="card" style="padding: 40px; border-radius: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <h3 style="font-size: 1.5rem; font-weight: 800;"><i class="fas fa-university me-2 text-red"></i> Withdrawal Request</h3>
            <span style="font-size: 0.8rem; background: rgba(255,215,0,0.1); color: var(--gold); padding: 5px 12px; border-radius: 30px; font-weight: 700; border: 1px solid rgba(255,215,0,0.2);">
                Min: LKR 500.00
            </span>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger" style="margin-bottom: 30px;"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success" style="margin-bottom: 30px;"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?></div>
        <?php endif; ?>

        <form method="POST" id="withdrawForm">
            <div class="row">
                <div class="col-12">
                    <label class="form-label">Destination Bank <span class="text-red">*</span></label>
                    <select name="bank_name" class="form-control" style="background: rgba(0,0,0,0.3); padding: 14px;" required>
                        <option value="">-- Select Sri Lankan Bank --</option>
                        <?php foreach ($banks as $bank): ?>
                            <option value="<?php echo $bank; ?>"><?php echo $bank; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="row" style="margin-top: 10px;">
                <div class="col-md-6">
                    <label class="form-label">Account Number <span class="text-red">*</span></label>
                    <input type="text" name="account_number" class="form-control" style="background: rgba(0,0,0,0.3); padding: 14px;" placeholder="e.g. 1002003004" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Account Holder Name <span class="text-red">*</span></label>
                    <input type="text" name="account_holder_name" class="form-control" style="background: rgba(0,0,0,0.3); padding: 14px;" placeholder="Full Name as in Bank" required>
                </div>
            </div>

            <div class="row" style="margin-top: 10px;">
                <div class="col-12">
                    <label class="form-label">Amount to Withdraw (LKR) <span class="text-red">*</span></label>
                    <div style="position: relative;">
                        <span style="position: absolute; left: 15px; top: 50%; transform: translateY(-50%); font-weight: 700; color: var(--gold);">LKR</span>
                        <input type="number" name="amount" class="form-control" style="background: rgba(0,0,0,0.3); padding: 14px 15px 14px 55px; font-size: 1.2rem; font-weight: 700;" placeholder="0.00" step="0.01" min="500" required>
                    </div>
                </div>
            </div>

            <div style="background: rgba(155, 89, 182, 0.05); border: 1px solid rgba(155, 89, 182, 0.1); padding: 20px; border-radius: 16px; margin: 30px 0;">
                <p style="font-size: 0.85rem; color: var(--muted); margin: 0; line-height: 1.6;">
                    <i class="fas fa-shield-alt me-2" style="color: #9b59b6;"></i> <strong>Security Notice:</strong> All withdrawal requests are manually reviewed by our finance team for security. Processing usually takes between <strong>12 to 24 hours</strong>.
                </p>
            </div>

            <button type="submit" class="btn-submit" style="padding: 18px; font-size: 1.1rem; border-radius: 16px; box-shadow: 0 10px 30px rgba(229, 9, 20, 0.25);">
                <i class="fas fa-paper-plane me-2"></i> Submit Withdrawal Request
            </button>
        </form>
    </div>

    <div class="card">
        <h3 style="margin-bottom: 20px;"><i class="fas fa-history me-2 text-gold"></i> Recent Withdrawals</h3>
        <?php if (!empty($recentWithdrawals)): ?>
            <div style="overflow-x: auto;">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Bank Details</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentWithdrawals as $w): ?>
                        <tr>
                            <td><?php echo date('d M, Y', strtotime($w['created_at'])); ?></td>
                            <td style="font-weight: 700;">LKR <?php echo number_format($w['amount'], 2); ?></td>
                            <td>
                                <div style="font-size: 0.85rem;"><?php echo htmlspecialchars($w['bank_name']); ?></div>
                                <div style="font-size: 0.75rem; color: #888;"><?php echo htmlspecialchars($w['account_number']); ?></div>
                            </td>
                            <td>
                                <span class="status status-<?php echo $w['status']; ?>">
                                    <?php echo ucfirst($w['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="color: #666; text-align: center; padding: 20px;">No withdrawal history yet.</p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
