<?php
session_start();
require_once 'config.php';
require_once 'database.php';

// Auth check (Publishers or Admins)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'publisher'])) {
    header('Location: login.php');
    exit();
}

$db = new Database();
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $genre = $_POST['genre'] ?? '';
    $price = $_POST['price'] ?? 0;
    $thumbnail_url = trim($_POST['thumbnail_url'] ?? '');
    $video_url = trim($_POST['video_url'] ?? '');

    if (empty($title) || empty($genre)) {
        $error = "Title and Genre are required.";
    } else {
        try {
            $data = [
                'title' => $title,
                'description' => $description,
                'genre' => $genre,
                'price' => $price,
                'usd_price' => $price / 300, // Basic conversion
                'thumbnail_url' => $thumbnail_url,
                'video_url' => $video_url,
                'status' => 'Pending',
                'publisher_id' => $_SESSION['user_id'],
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];

            $movieId = $db->insert('movies', $data);
            if ($movieId) {
                $success = "Movie submitted successfully! It is now pending review.";
            } else {
                $error = "Failed to submit movie. Please try again.";
            }
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

$pageTitle = "Submit Movie";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Outfit', 'sans-serif'] },
                }
            }
        }
    </script>
    <style>
        :root {
            --red: #e50914;
            --grad: linear-gradient(135deg, #e50914, #b5179e, #7209b7);
        }
        body { background: #050508; color: #e5e5e5; }
        .glass-card { background: rgba(20, 20, 20, 0.6); backdrop-filter: blur(40px); border: 1px solid rgba(255,255,255,0.05); }
        .ts { background: var(--grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .input-field { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); transition: 0.3s; }
        .input-field:focus { border-color: var(--red); background: rgba(255,255,255,0.1); outline: none; }
        .btn-premium { background: var(--grad); transition: 0.3s; }
        .btn-premium:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(229, 9, 20, 0.3); }
    </style>
</head>
<body class="flex min-h-screen">

    <div class="max-w-4xl mx-auto py-20 px-6">
        <div class="mb-12 text-center">
            <a href="index.php" class="inline-flex items-center gap-2 mb-6">
                <i class="fas fa-film text-netflix text-4xl"></i>
                <span class="text-3xl font-black uppercase tracking-tighter">
                    <span class="ts">TS</span>FLIX
                </span>
            </a>
            <h1 class="text-4xl font-black uppercase tracking-tighter">Submit Your <span class="ts">Movie</span></h1>
            <p class="text-gray-500 font-bold uppercase tracking-widest text-xs mt-2">Join our network of premium content creators</p>
        </div>

        <div class="glass-card p-10 md:p-16 rounded-[40px] shadow-2xl">
            <?php if ($success): ?>
                <div class="bg-green-500/10 border border-green-500/20 text-green-500 px-6 py-4 rounded-2xl mb-8 font-bold flex items-center gap-3">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-500/10 border border-red-500/20 text-red-500 px-6 py-4 rounded-2xl mb-8 font-bold flex items-center gap-3">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form action="submit-movie.php" method="POST" class="space-y-8">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="col-span-2">
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-3 ml-1">Movie Title</label>
                        <input type="text" name="title" class="input-field w-full py-4 px-6 rounded-2xl font-bold text-lg" placeholder="e.g. Ponniyin Selvan" required>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-3 ml-1">Genre</label>
                        <select name="genre" class="input-field w-full py-4 px-6 rounded-2xl font-bold appearance-none">
                            <option value="Action">Action</option>
                            <option value="Drama">Drama</option>
                            <option value="Comedy">Comedy</option>
                            <option value="Thriller">Thriller</option>
                            <option value="Horror">Horror</option>
                            <option value="Romance">Romance</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-3 ml-1">Rental Price (LKR)</label>
                        <input type="number" name="price" class="input-field w-full py-4 px-6 rounded-2xl font-bold" placeholder="800">
                    </div>

                    <div class="col-span-2">
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-3 ml-1">Description</label>
                        <textarea name="description" rows="4" class="input-field w-full py-4 px-6 rounded-2xl font-semibold" placeholder="Briefly describe the movie..."></textarea>
                    </div>

                    <div class="col-span-2">
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-3 ml-1">Thumbnail URL</label>
                        <input type="url" name="thumbnail_url" class="input-field w-full py-4 px-6 rounded-2xl font-semibold" placeholder="https://image.com/poster.jpg">
                    </div>

                    <div class="col-span-2">
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-3 ml-1">Video Stream URL (HLS/MP4)</label>
                        <input type="url" name="video_url" class="input-field w-full py-4 px-6 rounded-2xl font-semibold" placeholder="https://stream.com/movie.m3u8">
                    </div>
                </div>

                <div class="pt-8 flex items-center justify-between">
                    <a href="dashboard.php" class="text-xs font-black text-gray-500 hover:text-white transition uppercase tracking-widest">
                        <i class="fas fa-arrow-left"></i> Cancel
                    </a>
                    <button type="submit" class="btn-premium px-12 py-5 rounded-2xl font-black text-lg uppercase tracking-widest">
                        SUBMIT FOR REVIEW
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
