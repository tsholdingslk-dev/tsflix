<?php
session_start();
require_once '../config.php';
require_once '../database.php';

// Auth & Admin check
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$db = new Database();
$user = $db->selectOne("SELECT * FROM users WHERE id = :id", ['id' => $_SESSION['user_id']]);
if (!$user || $user['role'] !== 'admin') {
    header('Location: ../admin_dashboard.php');
    exit();
}

// Get cards - show all available cards (or last 20,000)
$cards = $db->query("SELECT vc.*, p.name as plan_name, m.title as movie_title 
                    FROM virtual_cards vc 
                    LEFT JOIN ott_plans p ON vc.plan_id = p.id 
                    LEFT JOIN movies m ON vc.movie_id = m.id
                    ORDER BY vc.created_at DESC LIMIT 20000");

if (isset($_GET['batch'])) {
    // Optional: Filter by specific timestamp if needed
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Virtual Cards - TSFlix</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;700;900&display=swap" rel="stylesheet">
    <!-- Load client-side QR Code library to prevent 20,000 external HTTP request rate limits -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        body { font-family: 'Outfit', sans-serif; background: #f0f0f0; margin: 0; padding: 20px; }
        
        /* Print Styles */
        @media print {
            body { background: white; padding: 0; margin: 0; }
            .no-print { display: none !important; }
            .page-break { page-break-after: always; break-after: page; }
            @page { size: A4; margin: 8mm 10mm; }
            .container { padding: 0 !important; box-shadow: none !important; margin: 0 !important; max-width: none !important; }
        }

        .container { max-width: 210mm; margin: 0 auto; background: white; padding: 10mm; box-shadow: 0 0 20px rgba(0,0,0,0.1); }
        
        .grid { 
            display: grid; 
            grid-template-columns: repeat(3, 1fr); 
            gap: 8px; 
        }

        .card {
            border: 1.5px dashed #d1d5db;
            border-radius: 10px;
            padding: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
            position: relative;
            overflow: hidden;
            background: #fff;
            height: 84px;
            box-sizing: border-box;
        }

        .logo-watermark {
            position: absolute;
            right: -8px;
            bottom: -8px;
            font-size: 36px;
            color: rgba(229, 9, 20, 0.04);
            transform: rotate(-15deg);
            font-weight: 900;
            pointer-events: none;
        }

        .qr-box { 
            width: 66px; 
            height: 66px; 
            flex-shrink: 0; 
            border-radius: 6px;
            overflow: hidden;
            border: 1px solid #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fff;
        }
        .qr-box canvas, .qr-box img { width: 100% !important; height: 100% !important; object-fit: contain; }

        .info { 
            flex-grow: 1; 
            display: flex; 
            flex-direction: column; 
            gap: 1px; 
            justify-content: center;
            min-width: 0;
        }
        
        .brand { 
            font-size: 11px; 
            font-weight: 900; 
            color: #E50914; 
            margin-bottom: 0px; 
            letter-spacing: 0.5px;
        }
        .content-name { 
            font-size: 10px; 
            font-weight: 700; 
            color: #1f2937; 
            white-space: nowrap; 
            overflow: hidden; 
            text-overflow: ellipsis; 
        }
        .plan-name { 
            font-size: 8px; 
            color: #4b5563; 
            font-weight: 800; 
            text-transform: uppercase; 
            letter-spacing: 0.3px;
        }
        
        .pin-box {
            margin-top: 2px;
            background: #f9fafb;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: monospace;
            font-size: 11px;
            font-weight: 700;
            color: #111827;
            border: 1px solid #f3f4f6;
            display: inline-block;
            align-self: flex-start;
        }

        .instructions { 
            font-size: 7px; 
            color: #9ca3af; 
            margin-top: 1px; 
            font-style: italic; 
        }

        .toolbar {
            max-width: 210mm;
            margin: 0 auto 20px;
            background: #1f2937;
            color: white;
            padding: 15px 25px;
            border-radius: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .btn {
            background: #E50914;
            color: white;
            padding: 10px 20px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
            border: none;
        }
    </style>
</head>
<body>

    <div class="toolbar no-print">
        <div>
            <h2 style="margin:0">Print Batch Cards</h2>
            <p style="margin:0; font-size: 12px; opacity: 0.7;">Ready to print: <?php echo count($cards); ?> cards (30 per page)</p>
        </div>
        <div style="display: flex; gap: 10px;">
            <a href="manage-virtual-cards.php" style="color: white; text-decoration: none; font-size: 14px; align-self: center; margin-right: 20px;">Back</a>
            <button onclick="window.print()" class="btn"><i class="fas fa-print mr-2"></i> Print to PDF</button>
        </div>
    </div>

    <div class="container">
        <div class="grid">
            <?php foreach ($cards as $index => $c): ?>
                <div class="card">
                    <div class="logo-watermark">TSFLIX</div>
                    <div class="qr-box" data-pin="<?php echo $c['pin']; ?>"></div>
                    <div class="info">
                        <div class="brand">TSFLIX OTT</div>
                        <div class="content-name"><?php echo $c['movie_title'] ?: 'Full Access Package'; ?></div>
                        <div class="plan-name"><?php echo $c['plan_name']; ?></div>
                        <div class="pin-box">PIN: <?php echo $c['pin']; ?></div>
                        <div class="instructions">Scan with any Mobile Camera</div>
                    </div>
                </div>
                
                <?php 
                // Every 30 cards, add a page break (for 3x10 grid on A4)
                if (($index + 1) % 30 == 0 && ($index + 1) < count($cards)): ?>
                    </div></div><div class="page-break"></div><div class="container"><div class="grid">
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            var cards = document.querySelectorAll('.qr-box');
            cards.forEach(function(box) {
                var pin = box.getAttribute('data-pin');
                var qrUrl = "https://tsflix.net/scan.php?pin=" + encodeURIComponent(pin);
                new QRCode(box, {
                    text: qrUrl,
                    width: 66,
                    height: 66,
                    colorDark : "#000000",
                    colorLight : "#ffffff",
                    correctLevel : QRCode.CorrectLevel.M
                });
            });
        });
    </script>
</body>
</html>
