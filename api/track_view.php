<?php
session_start();
require_once '../config.php';
require_once '../database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$pin = $_SESSION['active_pin'] ?? null;
if (!$pin) {
    echo json_encode(['success' => false, 'message' => 'No active pin found']);
    exit;
}

// Check if we've already counted a view for this PIN in this session
if (isset($_SESSION['view_counted_' . $pin]) && $_SESSION['view_counted_' . $pin]) {
    echo json_encode(['success' => true, 'message' => 'View already counted in this session']);
    exit;
}

try {
    $db = new Database();
    
    // Fetch the card
    $card = $db->selectOne("SELECT * FROM virtual_cards WHERE pin = :pin", ['pin' => $pin]);
    
    if ($card) {
        $max_views = $card['max_views'] ?: 3;
        
        if ($card['view_count'] < $max_views) {
            $new_count = $card['view_count'] + 1;
            
            // Determine if it should be marked as used (if they hit the limit)
            // But usually we just let them finish the current view. The limit prevents FUTURE scans.
            // If they are on their last view, we could mark it as 'used' so it can't be scanned again.
            $status = ($new_count >= $max_views) ? 'used' : 'active';
            
            $db->update('virtual_cards', [
                'view_count' => $new_count,
                'status' => $status
            ], 'pin = :pin', ['pin' => $pin]);
            
            // Mark session flag so we don't increment it again if they refresh or seek
            $_SESSION['view_counted_' . $pin] = true;
            
            echo json_encode(['success' => true, 'message' => 'View counted successfully', 'new_count' => $new_count]);
        } else {
            // Already reached max views, but they are somehow in the session
            // We won't increment further
            echo json_encode(['success' => false, 'message' => 'Max views already reached']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Card not found']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
