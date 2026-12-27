<?php
session_start();
require_once 'config.php';
require_once 'database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SESSION['role'] !== 'publisher' && $_SESSION['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit();
}

$db = new Database();
$userId = $_SESSION['user_id'];
$user = $db->selectOne('users', '*', 'id = :id', ['id' => $userId]);

// Handle Content Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_content'])) {
    $title = trim($_POST['title'] ?? '');
    $videoId = trim($_POST['video_id'] ?? '');
    $genre = trim($_POST['genre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $thumbnail = trim($_POST['thumbnail_url'] ?? '');
    
    if (!empty($title) && !empty($videoId)) {
        // Construct video URL (assuming Bunny.net or YouTube based on ID)
        $videoUrl = $videoId; // Store ID directly, UI can handle embedding
        
        $db->insert('movies', [
            'title' => $title,
            'description' => $description,
            'video_url' => $videoUrl,
            'thumbnail_url' => $thumbnail ?: 'assets/images/placeholder.jpg',
            'genre' => $genre,
            'publisher_id' => $userId,
            'status' => 'Pending',
            'is_active' => 0
        ]);
        $successMsg = "Content submitted successfully! It will appear in your library after admin approval.";
    } else {
        $errorMsg = "Title and Video ID are required.";
    }
}

// Get publisher specific stats
$myMovies = $db->query("SELECT * FROM movies WHERE publisher_id = :id ORDER BY created_at DESC", ['id' => $userId]);
$totalMyMovies = count($myMovies);
$activeMovies = 0;
$totalViews = 0;

foreach ($myMovies as $m) {
    if ($m['status'] === 'Active' || $m['status'] === 'active') $activeMovies++;
    $totalViews += ($m['views'] ?? 0);
}

// Get Recent Rentals for my content
$recentRentals = $db->query("
    SELECT r.*, u.username, m.title as movie_title 
    FROM movie_rentals r 
    JOIN users u ON r.user_id = u.id 
    JOIN movies m ON r.movie_id = m.id 
    WHERE m.publisher_id = :id 
    ORDER BY r.created_at DESC LIMIT 10
", ['id' => $userId]);

// Calculate Actual Revenue (Sum of rentals for publisher's movies)
$revenueData = $db->query("
    SELECT SUM(r.amount) as total 
    FROM movie_rentals r 
    JOIN movies m ON r.movie_id = m.id 
    WHERE m.publisher_id = :id
", ['id' => $userId]);
$totalRevenue = $revenueData[0]['total'] ?? 0.00;


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publisher Dashboard - TSFlix</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --red: #e50914;
            --dark: #0a0a0f;
            --card: #141414;
            --card2: #1c1c2e;
            --gold: #f5c518;
            --text: #e5e5e5;
            --muted: #aaa;
            --grad: linear-gradient(135deg, #e50914, #b5179e, #7209b7);
            --purple: #9b59b6;
        }
        body {
            font-family: 'Outfit', sans-serif;
            background: var(--dark);
            color: var(--text);
            min-height: 100vh;
        }
        nav {
            position: fixed; top: 0; left: 0; right: 0; z-index: 100;
            background: rgba(10, 10, 15, 0.9);
            padding: 15px 40px;
            display: flex; align-items: center; justify-content: space-between;
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .nav-logo { display: flex; align-items: center; gap: 10px; text-decoration: none; }
        .nav-logo span { font-size: 1.5rem; font-weight: 900; background: var(--grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .nav-logo i { color: var(--red); font-size: 1.4rem; }
        .nav-right { display: flex; align-items: center; gap: 18px; }
        .nav-logout { background: rgba(229,9,20,.1); border: 1px solid rgba(229,9,20,0.3); color: var(--red); padding: 6px 15px; border-radius: 20px; text-decoration: none; font-size: 0.85rem; font-weight: 600; transition: 0.3s; }
        .nav-logout:hover { background: var(--red); color: white; }

        main { padding: 100px 40px 40px; max-width: 1200px; margin: 0 auto; }
        .header-section { margin-bottom: 30px; }
        .header-section h1 { font-size: 2.2rem; font-weight: 800; margin-bottom: 5px; }
        .header-section p { color: var(--muted); }

        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 40px; }
        .stat-card {
            background: var(--card); border: 1px solid rgba(255,255,255,0.05);
            padding: 25px; border-radius: 16px; display: flex; align-items: center; gap: 20px;
        }
        .stat-icon { width: 60px; height: 60px; border-radius: 14px; background: rgba(155, 89, 182, 0.1); color: var(--purple); display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
        .stat-info h3 { font-size: 1.8rem; font-weight: 800; }
        .stat-info p { color: var(--muted); font-size: 0.85rem; }

        .content-section { background: var(--card); border-radius: 20px; padding: 30px; border: 1px solid rgba(255,255,255,0.05); }
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .section-header h2 { font-size: 1.4rem; font-weight: 700; }
        
        .movie-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 20px; }
        .movie-card {
            background: #1c1c1c; border-radius: 12px; overflow: hidden; border: 1px solid rgba(255,255,255,0.05);
            transition: 0.3s; position: relative;
        }
        .movie-card:hover { transform: translateY(-5px); border-color: var(--purple); }
        .movie-thumb { width: 100%; aspect-ratio: 2/3; object-fit: cover; }
        .movie-info { padding: 15px; }
        .movie-info h4 { font-size: 1rem; margin-bottom: 5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .movie-info .genre { font-size: 0.75rem; color: var(--muted); margin-bottom: 10px; display: block; }
        .status-badge { font-size: 0.7rem; padding: 3px 8px; border-radius: 10px; font-weight: 700; text-transform: uppercase; }
        .status-Active { background: rgba(46, 204, 113, 0.15); color: #2ecc71; }
        .status-Pending { background: rgba(241, 196, 15, 0.15); color: #f1c40f; }

        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.85); backdrop-filter: blur(8px); padding: 20px; align-items: center; justify-content: center; }
        .modal-content { background: linear-gradient(145deg, #151515 0%, #0a0a0a 100%); margin: auto; padding: 30px; border: 1px solid rgba(255,255,255,0.1); width: 100%; max-width: 500px; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.5); position: relative; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .modal-header h3 { font-size: 1.35rem; }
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
            color: var(--muted);
            font-size: 1.2rem;
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 100;
            border: 1px solid rgba(255,255,255,0.1);
        }

        .close-modal:hover {
            color: #fff;
            background: var(--red);
            border-color: var(--red);
            transform: rotate(90deg);
        }
        .form-group { margin-bottom: 20px; text-align: left; }
        .form-group label { display: block; margin-bottom: 8px; font-size: 0.85rem; color: var(--muted); }
        .form-control { width: 100%; padding: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: white; outline: none; transition: .3s; }
        .form-control:focus { border-color: var(--purple); background: rgba(255,255,255,0.08); }
        .btn-submit { width: 100%; padding: 15px; background: var(--grad); border: none; border-radius: 12px; color: white; font-weight: 700; cursor: pointer; margin-top: 10px; transition: .3s; }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(229,9,20,.3); }

        .rental-table { width: 100%; border-collapse: collapse; margin-top: 10px; min-width: 500px; }
        .rental-table th { text-align: left; padding: 12px; border-bottom: 1px solid rgba(255,255,255,0.05); color: var(--muted); font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; }
        .rental-table td { padding: 15px 12px; border-bottom: 1px solid rgba(255,255,255,0.02); font-size: 0.9rem; }
        .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; font-size: 0.9rem; }
        .alert-success { background: rgba(46, 204, 113, 0.1); color: #2ecc71; border: 1px solid rgba(46, 204, 113, 0.2); }
        .alert-error { background: rgba(231, 76, 60, 0.1); color: #e74c3c; border: 1px solid rgba(231, 76, 60, 0.2); }

        @media (max-width: 768px) {
            nav { padding: 15px 20px; }
            main { padding: 85px 15px 20px; }
            .header-section h1 { font-size: 1.8rem; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .stat-card { padding: 15px; }
            .stat-num { font-size: 1.5rem; }
            .btn-actions { flex-direction: column; width: 100%; gap: 10px; }
            .nav-logout { width: 100%; text-align: center; justify-content: center; }
            .modal-content { margin: 10% auto; padding: 20px; }
        }

        @media (max-width: 480px) {
            .stats-grid { grid-template-columns: 1fr; }
            .movie-grid { grid-template-columns: 1fr; }
            .modal-header h3 { font-size: 1.1rem; }
        }
    </style>
</head>
<body>

<nav>
    <a href="#" class="nav-logo">
        <i class="fas fa-video"></i>
        <span>TSFlix <small style="font-size: 0.6rem; vertical-align: middle; color: var(--muted); font-weight: 400; margin-left: 5px;">PUBLISHER</small></span>
    </a>
    <div class="nav-right">
        <span style="font-size: 0.9rem; font-weight: 600; margin-right: 10px;" class="d-none d-md-inline"><?php echo htmlspecialchars($user['full_name']); ?></span>
        <a href="logout.php" class="nav-logout"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
    </div>
</nav>

<main>
    <div class="header-section">
        <h1>Publisher Dashboard</h1>
        <p>Welcome back, <?php echo htmlspecialchars($user['username']); ?>! Manage your uploaded movie content here.</p>
    </div>

    <?php if (isset($successMsg)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i> <?php echo $successMsg; ?>
        </div>
    <?php endif; ?>
    <?php if (isset($errorMsg)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo $errorMsg; ?>
        </div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-film"></i></div>
            <div class="stat-info">
                <h3><?php echo $totalMyMovies; ?></h3>
                <p>Total Movies</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(46, 204, 113, 0.1); color: #2ecc71;"><i class="fas fa-check-circle"></i></div>
            <div class="stat-info">
                <h3><?php echo $activeMovies; ?></h3>
                <p>Active Content</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(241, 196, 15, 0.1); color: #f1c40f;"><i class="fas fa-eye"></i></div>
            <div class="stat-info">
                <h3><?php echo number_format($totalViews); ?></h3>
                <p>Total Views</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(46, 204, 113, 0.1); color: #2ecc71;"><i class="fas fa-wallet"></i></div>
            <div class="stat-info">
                <h3>LKR <?php echo number_format($totalRevenue, 2); ?></h3>
                <p>Total Revenue</p>
            </div>
        </div>

    </div>

    <div class="content-section">
        <div class="section-header">
            <h2>Your Movie Library</h2>
            <div style="display: flex; gap: 10px;">
            <div class="btn-actions" style="display: flex; gap: 15px; align-items: center;">
                <a href="withdraw.php" class="nav-logout" style="border-color: #2ecc71; color: #2ecc71; background: transparent; display: flex; align-items: center;">
                    <i class="fas fa-university me-1"></i> Withdraw Earnings
                </a>
                <button onclick="document.getElementById('uploadModal').style.display='block'" class="nav-logout" style="border-color: var(--purple); color: var(--purple); background: transparent; display: flex; align-items: center;">
                    <i class="fas fa-plus me-1"></i> Submit Content
                </button>
            </div>
            </div>
        </div>

        <?php if ($totalMyMovies > 0): ?>
            <div class="movie-grid">
                <?php foreach ($myMovies as $m): ?>
                <div class="movie-card">
                    <img src="<?php echo htmlspecialchars($m['thumbnail_url'] ?? 'assets/images/placeholder.jpg'); ?>" alt="" class="movie-thumb">
                    <div class="movie-info">
                        <h4><?php echo htmlspecialchars($m['title']); ?></h4>
                        <span class="genre"><?php echo htmlspecialchars($m['genre']); ?> (<?php echo $m['release_year']; ?>)</span>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 10px; font-size: 0.75rem; color: var(--muted);">
                            <div title="Total Views"><i class="fas fa-eye me-1 text-gold"></i> <?php echo number_format($m['views'] ?? 0); ?> views</div>
                            <div title="Total Sales"><i class="fas fa-shopping-cart me-1 text-purple"></i> <?php echo number_format($m['sales_count'] ?? 0); ?> sales</div>
                        </div>
                        <div style="margin-top: 10px; display: flex; justify-content: space-between; align-items: center; border-top: 1px solid rgba(255,255,255,0.05); pt-10;">
                            <span class="status-badge status-<?php echo $m['status']; ?>"><?php echo $m['status']; ?></span>
                            <span style="font-weight: 800; color: #2ecc71; font-size: 0.95rem;">LKR <?php echo number_format($m['total_revenue'] ?? 0, 2); ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-video-slash"></i>
                <p>You haven't uploaded any movies yet.</p>
                <p style="font-size: 0.85rem; margin-top: 10px;">Contact administration to start publishing your content on TSFlix.</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="content-section" style="margin-top: 40px;">
        <div class="section-header">
            <h2>Recent Content Subscriptions</h2>
            <p style="font-size: 0.8rem; color: var(--muted);">Direct rentals of your shared content</p>
        </div>
        
        <?php if (!empty($recentRentals)): ?>
            <div style="overflow-x: auto;">
                <table class="rental-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Movie</th>
                            <th>Date</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentRentals as $r): ?>
                        <tr>
                            <td><i class="fas fa-user-circle me-2" style="color: var(--purple);"></i> <?php echo htmlspecialchars($r['username']); ?></td>
                            <td style="font-weight: 600;"><?php echo htmlspecialchars($r['movie_title']); ?></td>
                            <td style="font-size: 0.85rem; color: var(--muted);"><?php echo date('d M Y, h:i A', strtotime($r['created_at'])); ?></td>
                            <td style="font-weight: 900; color: #2ecc71;">LKR <?php echo number_format($r['amount'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state" style="padding: 40px 0;">
                <p>No content rentals found yet. Your metrics will appear here once users start watching your content.</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<div id="uploadModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-cloud-upload-alt me-2 text-red"></i> Submit New Content</h3>
            <span class="close-modal" onclick="document.getElementById('uploadModal').style.display='none'"><i class="fas fa-times"></i></span>
        </div>
        <form method="POST">
            <div class="form-group">
                <label>Movie Title</label>
                <input type="text" name="title" class="form-control" placeholder="Enter movie title" required>
            </div>
            <div class="form-group">
                <label>Video ID</label>
                <input type="text" name="video_id" class="form-control" placeholder="e.g. 5e9f8a..." required>
            </div>
            <div class="form-group">
                <label>Genre</label>
                <input type="text" name="genre" class="form-control" placeholder="e.g. Action, Drama">
            </div>
            <div class="form-group">
                <label>Thumbnail URL</label>
                <input type="text" name="thumbnail_url" class="form-control" placeholder="https://example.com/image.jpg">
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control" rows="3" placeholder="Short movie description"></textarea>
            </div>
            <button type="submit" name="submit_content" class="btn-submit">Submit for Approval</button>
        </form>
    </div>
</div>

<script>


window.onclick = function(event) {
    let modal = document.getElementById('uploadModal');
    if (event.target == modal) {
        modal.style.display = "none";
    }
}
</script>

</body>
</html>
