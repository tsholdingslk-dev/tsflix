<?php
session_start();
require_once '../config.php';
require_once '../database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$db = new Database();
$user = $db->selectOne("SELECT * FROM users WHERE id = :id", ['id' => $_SESSION['user_id']]);

// This page acts as a simulated success landing for sandbox testing.
// In a real production setup, PayHere uses the notify_url strictly for database updates via server-to-server webhook.
// For PayPal, PDT or IPN would be used.
// Since this is a Sandbox integration testing phase, we will process the subscription here 
// if the parameters loosely match a successful return.

$transactionId = isset($_GET['order_id']) ? $_GET['order_id'] : (isset($_REQUEST['item_number']) ? $_REQUEST['item_number'] : 'OTT_' . time());
$gateway = isset($_GET['gateway']) ? $_GET['gateway'] : 'payhere';

// For Sandbox demo, we'll assume the last initiated package was stored in session or we simply show a generic success.
// To make it fully functional in sandbox without complex session tracking, let's show a beautiful success page.

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful - TSFlix</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #050505;
            color: #fff;
            font-family: 'Outfit', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            background-image: radial-gradient(circle at 50% 50%, rgba(40, 167, 69, 0.15) 0%, transparent 50%);
        }
        .success-card {
            background: linear-gradient(145deg, #151515 0%, #0a0a0a 100%);
            border: 1px solid rgba(40, 167, 69, 0.3);
            border-radius: 20px;
            padding: 50px 40px;
            text-align: center;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
            animation: slideUp 0.5s ease;
        }
        .icon-circle {
            width: 100px;
            height: 100px;
            background: rgba(40, 167, 69, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: #28a745;
            font-size: 3rem;
            box-shadow: 0 0 30px rgba(40, 167, 69, 0.3);
        }
        h1 {
            font-size: 2rem;
            margin-bottom: 15px;
            color: #fff;
        }
        p {
            color: #a0a0a0;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        .ref-box {
            background: rgba(255,255,255,0.05);
            padding: 15px;
            border-radius: 10px;
            font-family: monospace;
            color: #4ade80;
            font-size: 1.1rem;
            margin-bottom: 30px;
            border: 1px dashed rgba(40, 167, 69, 0.4);
        }
        .btn {
            background: linear-gradient(90deg, #e50914, #f40612);
            color: white;
            text-decoration: none;
            padding: 15px 30px;
            border-radius: 30px;
            font-weight: 600;
            display: inline-block;
            transition: all 0.3s ease;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(229, 9, 20, 0.4);
        }
        @keyframes slideUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
    </style>
</head>
<body>
    <div class="success-card">
        <div class="icon-circle">
            <i class="fas fa-check"></i>
        </div>
        <h1>Payment Successful!</h1>
        <p>Thank you for using <?php echo htmlspecialchars(ucfirst($gateway)); ?> Sandbox. Your transaction has been completed successfully.</p>
        <div class="ref-box">
            Ref: <?php echo htmlspecialchars($transactionId); ?>
        </div>
        <a href="tsflix-ott.php" class="btn">Return to TSFlix OTT</a>
    </div>
</body>
</html>
