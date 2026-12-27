<?php
session_start();
require_once '../config.php';
require_once '../database.php';
require_once '../enhanced_api.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$db = new Database();
$api = new EnhancedAPI();
$user = $db->selectOne("SELECT * FROM users WHERE id = :id", ['id' => $_SESSION['user_id']]);
// Get recent transactions
$recentTransactions = $db->query(
    "SELECT * FROM transactions WHERE user_id = :user_id AND description LIKE :service_type ORDER BY created_at DESC LIMIT 10",
    [
        'user_id' => $_SESSION['user_id'],
        'service_type' => '%Trailer Watch%'
    ]
);

// Get trailers from database
$trailers = [];
try {
    // First, ensure the table exists
    $createTableSQL = "
        CREATE TABLE IF NOT EXISTS `trailer_watch_videos` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `title` varchar(255) NOT NULL,
          `description` text,
          `category` varchar(100) DEFAULT 'General',
          `duration` varchar(20) DEFAULT '',
          `video_url` varchar(500) NOT NULL,
          `thumbnail` varchar(500) DEFAULT '',
          `is_featured` tinyint(1) DEFAULT 0,
          `status` enum('active','inactive') DEFAULT 'active',
          `views` int(11) DEFAULT 0,
          `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    $db->query($createTableSQL);
    
    // Get active trailers from database
    $trailers = $db->query("
        SELECT * FROM trailer_watch_videos 
        WHERE status = 'active' 
        ORDER BY created_at DESC
    ");
    
    // If no trailers found, show empty state
    if (empty($trailers)) {
        $trailers = [];
    }
    
} catch (Exception $e) {
    error_log('Error loading trailers: ' . $e->getMessage());
    $trailers = [];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trailer Watch - Tsflix</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f8f9fa;
            color: #333;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, #833ab4, #fd1d1d, #fcb045);
            color: white;
            padding: 20px;
            text-align: center;
            position: relative;
        }

        .back-btn {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 50%;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-50%) scale(1.1);
        }

        .header h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }

        .header p {
            font-size: 16px;
            opacity: 0.9;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
        }

        /* Search Bar */
        .search-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .search-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }

        .search-input {
            flex: 1;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: #833ab4;
        }

        .search-btn {
            background: linear-gradient(135deg, #833ab4, #fd1d1d);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            transition: transform 0.3s ease;
        }

        .search-btn:hover {
            transform: translateY(-2px);
        }

        .filter-tabs {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-tab {
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            padding: 8px 16px;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .filter-tab.active {
            background: #833ab4;
            color: white;
            border-color: #833ab4;
        }

        .filter-tab:hover {
            border-color: #833ab4;
        }

        /* Trailers Grid */
        .trailers-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .section-title {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 20px;
            color: #2c3e50;
        }

        .trailers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .trailer-card {
            background: #f8f9fa;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .trailer-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .trailer-thumbnail {
            position: relative;
            width: 100%;
            height: 200px;
            background: #ddd;
            overflow: hidden;
        }

        .trailer-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .placeholder-thumbnail {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            grid-column: 1 / -1;
        }
        
        .empty-icon {
            font-size: 4rem;
            color: #667eea;
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: #666;
            margin-bottom: 20px;
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s ease;
        }
        
        .btn:hover {
            background: #5a6fd8;
            color: white;
            text-decoration: none;
        }

        .play-overlay {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(0,0,0,0.7);
            color: white;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            transition: all 0.3s ease;
        }

        .trailer-card:hover .play-overlay {
            background: rgba(131, 58, 180, 0.9);
            transform: translate(-50%, -50%) scale(1.1);
        }

        .trailer-info {
            padding: 15px;
        }

        .trailer-title {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 8px;
            color: #2c3e50;
        }

        .trailer-description {
            font-size: 14px;
            color: #666;
            margin-bottom: 10px;
            line-height: 1.4;
        }

        .trailer-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            color: #888;
        }

        .trailer-duration {
            background: #833ab4;
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
        }

        .trailer-genre {
            background: #f8f9fa;
            color: #666;
            padding: 2px 8px;
            border-radius: 10px;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0; top: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.85);
            backdrop-filter: blur(8px);
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: linear-gradient(145deg, #151515 0%, #0a0a0a 100%);
            border-radius: 20px;
            padding: 30px;
            max-width: 90%;
            max-height: 90%;
            width: 900px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.8);
            border: 1px solid rgba(255,255,255,0.1);
            position: relative;
            margin: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-right: 40px;
        }

        .modal-title {
            font-size: 20px;
            font-weight: bold;
            color: #fff;
        }

        .close-modal {
            position: absolute;
            top: 20px;
            right: 20px;
            width: 36px;
            height: 36px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #aaa;
            font-size: 1.2rem;
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 100;
            border: 1px solid rgba(255,255,255,0.1);
        }

        .close-modal:hover {
            color: #fff;
            background: #e50914;
            border-color: #e50914;
            transform: rotate(90deg);
        }

        .video-container {
            position: relative;
            width: 100%;
            height: 400px;
            background: #000;
            border-radius: 8px;
            overflow: hidden;
        }

        .video-container iframe {
            width: 100%;
            height: 100%;
            border: none;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .main-content {
                padding: 15px;
            }
            
            .search-bar {
                flex-direction: column;
            }
            
            .trailers-grid {
                grid-template-columns: 1fr;
            }
            
            .modal-content {
                width: 95%;
                margin: 10px;
            }
            
            .video-container {
                height: 250px;
            }
        }
    
        .view-bill-btn {
            background: #833ab4;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 12px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-block;
            margin-right: 5px;
        }

        .view-bill-btn:hover {
            background: #6a2c93;
            color: white;
        }

        .download-pdf-btn {
            background: #28a745;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 12px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-block;
        }

        .download-pdf-btn:hover {
            background: #218838;
            color: white;
        }
</style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <a href="../admin_dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i>
        </a>
        <h1><i class="fas fa-play-circle"></i> Trailer Watch</h1>
        <p>Watch movie trailers from Sri Lankan Tamil cinema</p>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Search Section -->
        <div class="search-section">
            <div class="search-bar">
                <input type="text" class="search-input" placeholder="Search trailers..." id="searchInput">
                <button class="search-btn" onclick="searchTrailers()">
                    <i class="fas fa-search"></i> Search
                </button>
            </div>
            <div class="filter-tabs">
                <div class="filter-tab active" onclick="filterTrailers('all')">All</div>
                <div class="filter-tab" onclick="filterTrailers('drama')">Drama</div>
                <div class="filter-tab" onclick="filterTrailers('action')">Action</div>
                <div class="filter-tab" onclick="filterTrailers('romance')">Romance</div>
                <div class="filter-tab" onclick="filterTrailers('comedy')">Comedy</div>
                <div class="filter-tab" onclick="filterTrailers('thriller')">Thriller</div>
                <div class="filter-tab" onclick="filterTrailers('family')">Family</div>
            </div>
        </div>

        <!-- Trailers Section -->
        <div class="trailers-section">
            <h2 class="section-title">Latest Trailers</h2>
            <div class="trailers-grid" id="trailersGrid">
                <?php if (empty($trailers)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-video"></i>
                        </div>
                        <h3>No Trailers Available</h3>
                        <p>There are no trailers available at the moment. Check back later for new content!</p>
                        <?php if ($_SESSION['user_role'] === 'admin'): ?>
                            <a href="../admin/manage-trailers.php" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Add Trailers
                            </a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <?php foreach ($trailers as $trailer): ?>
                    <div class="trailer-card" data-genre="<?php echo strtolower($trailer['category'] ?? 'general'); ?>" onclick="openTrailer(<?php echo $trailer['id']; ?>)">
                        <div class="trailer-thumbnail">
                            <?php if (!empty($trailer['thumbnail'])): ?>
                                <img src="<?php echo htmlspecialchars($trailer['thumbnail']); ?>" alt="<?php echo htmlspecialchars($trailer['title']); ?>">
                            <?php else: ?>
                                <div class="placeholder-thumbnail">
                                    <i class="fas fa-video"></i>
                                </div>
                            <?php endif; ?>
                        <div class="play-overlay">
                            <i class="fas fa-play"></i>
                        </div>
                        <div class="trailer-actions" style="position: absolute; top: 10px; right: 10px; z-index: 10;">
                            <a href="<?php echo htmlspecialchars($trailer['video_url']); ?>" target="_blank" 
                               class="btn btn-sm btn-outline-light" 
                               style="padding: 5px 10px; font-size: 12px; text-decoration: none;"
                               title="Open in new tab">
                                <i class="fas fa-external-link-alt"></i>
                            </a>
                        </div>
                        <div class="trailer-info">
                            <div class="trailer-title"><?php echo htmlspecialchars($trailer['title']); ?></div>
                            <div class="trailer-description"><?php echo htmlspecialchars($trailer['description'] ?? ''); ?></div>
                            <div class="trailer-meta">
                                <span class="trailer-duration"><?php echo htmlspecialchars($trailer['duration'] ?? ''); ?></span>
                                <span class="trailer-genre"><?php echo htmlspecialchars($trailer['category'] ?? 'General'); ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Trailer Modal -->
    <div id="trailerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title" id="modalTitle">Trailer Title</div>
                <div class="close-modal" onclick="closeTrailer()"><i class="fas fa-times"></i></div>
            </div>
            <div class="video-container">
                <iframe id="trailerVideo" src="" frameborder="0" allowfullscreen></iframe>
            </div>
        </div>
    </div>

    <script>
        const trailers = <?php echo json_encode($trailers); ?>;
        let currentFilter = 'all';
        
        // Debug: Log trailers data
        console.log('Trailers data loaded:', trailers);
        console.log('Number of trailers:', trailers.length);

        function openTrailer(trailerId) {
            console.log('Opening trailer with ID:', trailerId);
            console.log('Available trailers:', trailers);
            
            const trailer = trailers.find(t => t.id == trailerId);
            console.log('Found trailer:', trailer);
            
            if (trailer) {
                document.getElementById('modalTitle').textContent = trailer.title;
                
                // Convert YouTube URL to embed format
                let embedUrl = trailer.video_url;
                console.log('Original video URL:', trailer.video_url);
                
                const youtubeRegex = /(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/;
                const youtubeMatch = trailer.video_url.match(youtubeRegex);
                
                if (youtubeMatch) {
                    embedUrl = `https://www.youtube.com/embed/${youtubeMatch[1]}`;
                    console.log('Converted to YouTube embed:', embedUrl);
                } else {
                    // Check for Vimeo
                    const vimeoRegex = /(?:vimeo\.com\/)([0-9]+)/;
                    const vimeoMatch = trailer.video_url.match(vimeoRegex);
                    
                    if (vimeoMatch) {
                        embedUrl = `https://player.vimeo.com/video/${vimeoMatch[1]}`;
                        console.log('Converted to Vimeo embed:', embedUrl);
                    } else {
                        console.log('Using original URL:', embedUrl);
                    }
                }
                
                document.getElementById('trailerVideo').src = embedUrl;
                document.getElementById('trailerModal').style.display = 'block';
                console.log('Modal should be visible now');
            } else {
                console.error('Trailer not found with ID:', trailerId);
                alert('Trailer not found!');
            }
        }

        function closeTrailer() {
            document.getElementById('trailerModal').style.display = 'none';
            document.getElementById('trailerVideo').src = '';
        }
        
        // Close modal when clicking outside of it
        document.getElementById('trailerModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeTrailer();
            }
        });
        
        // Close modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeTrailer();
            }
        });

        function filterTrailers(genre) {
            currentFilter = genre;
            
            // Update active tab
            document.querySelectorAll('.filter-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Filter trailers
            const trailerCards = document.querySelectorAll('.trailer-card');
            trailerCards.forEach(card => {
                if (genre === 'all' || card.dataset.genre === genre) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        function searchTrailers() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const trailerCards = document.querySelectorAll('.trailer-card');
            
            trailerCards.forEach(card => {
                const title = card.querySelector('.trailer-title').textContent.toLowerCase();
                const description = card.querySelector('.trailer-description').textContent.toLowerCase();
                
                if (title.includes(searchTerm) || description.includes(searchTerm)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('trailerModal');
            if (event.target === modal) {
                closeTrailer();
            }
        }

        // Search on Enter key
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchTrailers();
            }
        });
    </script>

    <script>
    function viewBill(transactionId, amount, description, date, status) {
        // Extract provider and customer info from description properly
        const parts = description.split(' - ');
        const service = parts[0] || 'Service';
        const provider = parts[1] || 'Provider';
        const customerId = parts[2] || 'N/A';
        
        const billContent = 
            '<div class="bill-container">' +
            '<div class="bill-header">' +
            '<div class="logo-section">' +
            '<div class="logo-icon"></div>' +
            '<div class="brand-name">Tsflix</div>' +
            '</div>' +
            '<p class="company-info">Rvm Movies</p>' +
            '<p class="company-info">tsflix.com | vizhiththirainews.com</p>' +
            '</div>' +
            '<div class="bill-title">Official Bill Receipt</div>' +
            '<div class="bill-details">' +
            '<div class="bill-row">' +
            '<span class="label">Reference:</span>' +
            '<span class="value">' + transactionId + '</span>' +
            '</div>' +
            '<div class="bill-row">' +
            '<span class="label">Bill Type:</span>' +
            '<span class="value">' + service + '</span>' +
            '</div>' +
            '<div class="bill-row">' +
            '<span class="label">Account No:</span>' +
            '<span class="value">' + customerId + '</span>' +
            '</div>' +
            '<div class="bill-row">' +
            '<span class="label">Status:</span>' +
            '<span class="status-badge">SENT</span>' +
            '</div>' +
            '<div class="bill-row">' +
            '<span class="label">Amount:</span>' +
            '<span class="value amount-value">LKR ' + parseFloat(amount).toFixed(2) + '</span>' +
            '</div>' +
            '</div>' +
            '<div class="bill-footer">' +
            '<p class="help-text">if you need help, contact support from your dashboard.</p>' +
            '<div class="company-details">' +
            '<p>This Application Owned By Vizhiththirai, VizhiththiraiNews, TsFlix Srilankan Cinema Ott, Rvm Movies, Thanks For Supporting Us.</p>' +
            '</div>' +
            '<div class="action-buttons">' +
            '<button onclick="window.print()" class="print-btn">Print Receipt</button>' +
            '<button onclick="downloadPDF(\'' + transactionId + '\')" class="download-btn">Download PDF</button>' +
            '</div>' +
            '</div>' +
            '</div>';
        
        const billWindow = window.open("", "_blank", "width=600,height=800");
        const htmlContent = '<!DOCTYPE html>' +
            '<html>' +
            '<head>' +
            '<title>Transaction Receipt - Tsflix</title>' +
            '<style>' +
            'body { font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 20px; background: #f8f9fa; }' +
            '.bill-container { max-width: 500px; margin: 0 auto; background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); overflow: hidden; }' +
            '.bill-header { background: #2c3e50; color: white; padding: 30px 20px; text-align: center; }' +
            '.logo-section { display: flex; align-items: center; justify-content: center; margin-bottom: 15px; }' +
            '.logo-icon { width: 50px; height: 50px; background: linear-gradient(135deg, #ff6b35, #f7931e, #ff0080, #833ab4); border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-right: 15px; position: relative; box-shadow: 0 4px 15px rgba(131, 58, 180, 0.3); }' +
            '.logo-icon::before { content: "▶"; color: white; font-size: 24px; font-weight: bold; text-shadow: 0 2px 4px rgba(0,0,0,0.3); }' +
            '.brand-name { font-size: 32px; font-weight: bold; background: linear-gradient(135deg, #ff6b35, #f7931e, #ff0080, #833ab4); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }' +
            '.company-info { margin: 5px 0; font-size: 14px; opacity: 0.9; }' +
            '.bill-title { text-align: center; font-size: 24px; font-weight: bold; color: #333; padding: 25px 20px 15px; border-bottom: 2px solid #e9ecef; }' +
            '.bill-details { padding: 20px; }' +
            '.bill-row { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #f0f0f0; }' +
            '.bill-row:last-child { border-bottom: none; }' +
            '.label { font-weight: 600; color: #555; }' +
            '.value { color: #333; font-weight: 500; }' +
            '.status-badge { background: #28a745; color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: bold; }' +
            '.amount-value { font-size: 18px; font-weight: bold; color: #2c3e50; }' +
            '.bill-footer { background: #f8f9fa; padding: 25px 20px; text-align: center; }' +
            '.help-text { margin: 0 0 15px 0; font-size: 14px; color: #666; }' +
            '.company-details { margin: 15px 0; font-size: 12px; color: #555; line-height: 1.4; }' +
            '.company-details p { margin: 0; }' +
            '.action-buttons { display: flex; gap: 10px; justify-content: center; }' +
            '.print-btn, .download-btn { background: linear-gradient(135deg, #833ab4, #fd1d1d); color: white; border: none; padding: 12px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; }' +
            '.print-btn:hover, .download-btn:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(131, 58, 180, 0.3); }' +
            '.download-btn { background: linear-gradient(135deg, #28a745, #20c997); }' +
            '@media print { body { background: white; } .bill-container { box-shadow: none; } }' +
            '</style>' +
            '</head>' +
            '<body>' +
            billContent +
            '</body>' +
            '</html>';
        
        billWindow.document.write(htmlContent);
        billWindow.document.close();
    }

    function downloadPDF(transactionId) {
        alert('PDF download functionality would generate actual PDF for Transaction ID: ' + transactionId);
    }
    </script>
</body>
</html>
