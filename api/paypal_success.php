<?php
session_start();
require_once '../config.php';
require_once '../database.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['orderID'])) {
    header('Location: ../index.php');
    exit();
}

$db = new Database();
$userId = $_SESSION['user_id'];
$orderId = $_GET['orderID'];
$type = $_GET['type'] ?? '';
$itemId = $_GET['id'] ?? 0;

try {
    $db->beginTransaction();

    // In a real app, you would verify the orderId with PayPal API here
    // For now, we assume it's successful if we reach here from onApprove

    $price = 0;
    $title = "";

    if ($type === 'movie') {
        $item = $db->selectOne('movies', '*', 'id = :id', ['id' => $itemId]);
        if ($item) {
            $price = $item['price'];
            $title = "Rental: " . $item['title'];
        }
    } else {
        $item = $db->selectOne('ott_plans', '*', 'id = :id', ['id' => $itemId]);
        if ($item) {
            $price = $item['price'];
            $title = "Subscription: " . $item['name'];
        }
    }

    if (!$item) throw new Exception("Item not found.");

    // Create transaction
    $txId = $db->insert('transactions', [
        'user_id' => $userId,
        'amount' => $price,
        'type' => 'debit',
        'service_type' => $type === 'movie' ? 'Movie Rental' : 'OTT Subscription',
        'description' => $title . " (PayPal: $orderId)",
        'status' => 'success',
        'created_at' => date('Y-m-d H:i:s')
    ]);

    if ($type === 'movie') {
        $db->insert('movie_rentals', [
            'user_id' => $userId,
            'movie_id' => $itemId,
            'transaction_id' => $txId,
            'amount' => $price,
            'expiry_date' => date('Y-m-d H:i:s', strtotime('+48 hours')),
            'status' => 'active',
            'views_limit' => 3,
            'views_count' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        require_once '../includes/whatsapp_helper.php';
        $user = $db->selectOne('users', 'username', 'id = :id', ['id' => $userId]);
        $username = $user ? $user['username'] : 'Unknown User';
        WhatsAppHelper::notifyRental($username, $item['title']);
        
        $redirect = "../watch.php?id=" . $itemId;
    } else {
        $db->insert('ott_subscriptions', [
            'user_id' => $userId,
            'plan_id' => $itemId,
            'transaction_id' => $txId,
            'payment_status' => 'paid',
            'amount_paid' => $price,
            'start_date' => date('Y-m-d'),
            'end_date' => date('Y-m-d', strtotime('+' . $item['duration_days'] . ' days')),
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s')
        ]);
        $redirect = "../user_dashboard.php?msg=subscribed";
    }

    $db->commit();
    header('Location: ' . $redirect);
    exit();

} catch (Exception $e) {
    $db->rollback();
    die("PayPal Processing Error: " . $e->getMessage());
}
