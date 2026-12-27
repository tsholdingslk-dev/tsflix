<?php
require_once 'db.php';

// Handle form submission
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = filter_input(INPUT_POST, 'title', FILTER_SANITIZE_SPECIAL_CHARS);
    $redirect_url = filter_input(INPUT_POST, 'redirect_url', FILTER_SANITIZE_URL);
    
    // Process File Upload
    if (isset($_FILES['poster']) && $_FILES['poster']['error'] === UPLOAD_ERR_OK) {
        $file_tmp_path = $_FILES['poster']['tmp_name'];
        $file_name = $_FILES['poster']['name'];
        $file_size = $_FILES['poster']['size'];
        $file_type = $_FILES['poster']['type'];
        
        $fileNameCmps = explode(".", $file_name);
        $fileExtension = strtolower(end($fileNameCmps));
        
        $allowedfileExtensions = array('jpg', 'gif', 'png', 'jpeg', 'webp');
        
        if (in_array($fileExtension, $allowedfileExtensions)) {
            // Generate unique name for the file and short id
            $short_id = substr(md5(uniqid(rand(), true)), 0, 6); // 6 character short ID
            $newFileName = $short_id . '.' . $fileExtension;
            $uploadFileDir = __DIR__ . '/uploads/';
            $dest_path = $uploadFileDir . $newFileName;
            
            if(move_uploaded_file($file_tmp_path, $dest_path)) {
                // Insert into DB
                $stmt = $pdo->prepare("INSERT INTO cards (short_id, title, image_path, redirect_url) VALUES (?, ?, ?, ?)");
                try {
                    $stmt->execute([$short_id, $title, 'uploads/' . $newFileName, $redirect_url]);
                    $message = "<div class='success'>Card uploaded and mapped successfully! Short ID: <strong>$short_id</strong></div>";
                } catch(PDOException $e) {
                    $message = "<div class='error'>Database Error: " . $e->getMessage() . "</div>";
                }
            } else {
                $message = "<div class='error'>There was some error moving the file to upload directory. Please make sure the upload directory is writable by web server.</div>";
            }
        } else {
            $message = "<div class='error'>Upload failed. Allowed file types: " . implode(',', $allowedfileExtensions) . "</div>";
        }
    } else {
        $message = "<div class='error'>Error uploading file or no file selected.</div>";
    }
}

// Fetch all cards
$stmt = $pdo->query("SELECT * FROM cards ORDER BY created_at DESC");
$cards = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get current base URL
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];
$uri_parts = explode('/', $_SERVER['REQUEST_URI']);
array_pop($uri_parts); // remove admin.php
$base_dir = implode('/', $uri_parts);
$base_url = $protocol . "://" . $host . $base_dir;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TSFlix Card Manager</title>
    <link rel="stylesheet" href="style-admin.css">
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
</head>
<body>
    <div class="admin-container">
        <header>
            <h1>TSFlix Card Manager</h1>
            <p>Upload movie cards and map them to redirect URLs</p>
        </header>

        <?= $message ?>

        <div class="upload-section card-box">
            <h2>Create New Dynamic Card</h2>
            <form action="admin.php" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="title">Movie Title (Internal Reference)</label>
                    <input type="text" id="title" name="title" required placeholder="e.g. Mouna Mozhi">
                </div>
                
                <div class="form-group">
                    <label for="qr_upload">Destination TSFlix URL (Upload QR Code)</label>
                    <input type="file" id="qr_upload" accept="image/png, image/jpeg, image/webp" required>
                    <div id="qr_result" style="margin-top: 8px; font-weight: 600; color: #1859b8; word-break: break-all;"></div>
                    <input type="hidden" id="redirect_url" name="redirect_url" required>
                </div>

                <div class="form-group">
                    <label for="poster">Card Image (JPG/PNG)</label>
                    <input type="file" id="poster" name="poster" accept="image/png, image/jpeg, image/webp" required>
                </div>

                <button type="submit" class="btn-primary">Generate Link</button>
            </form>
        </div>

        <div class="list-section card-box">
            <h2>Generated Cards</h2>
            <?php if (count($cards) > 0): ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Title</th>
                                <th>Short Link</th>
                                <th>Destination</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($cards as $card): ?>
                            <tr>
                                <td><img src="<?= htmlspecialchars($card['image_path']) ?>" alt="Poster" class="thumb"></td>
                                <td><?= htmlspecialchars($card['title']) ?></td>
                                <td>
                                    <?php 
                                        // The clean URL will use /v/short_id
                                        $clean_link = $base_url . '/v/' . $card['short_id'];
                                    ?>
                                    <a href="<?= $clean_link ?>" target="_blank" class="short-link"><?= $clean_link ?></a>
                                </td>
                                <td><a href="<?= htmlspecialchars($card['redirect_url']) ?>" target="_blank" class="dest-link">View Destination</a></td>
                                <td><?= date('M d, Y', strtotime($card['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>No cards uploaded yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.getElementById('qr_upload').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            const resultDiv = document.getElementById('qr_result');
            const hiddenUrlInput = document.getElementById('redirect_url');
            
            resultDiv.innerText = "Scanning QR Code...";
            resultDiv.style.color = "#666";
            hiddenUrlInput.value = "";

            reader.onload = function(event) {
                const img = new Image();
                img.onload = function() {
                    const canvas = document.createElement('canvas');
                    const context = canvas.getContext('2d');
                    // Resize large images for performance, jsQR works better on sensible sizes
                    const MAX_WIDTH = 800;
                    let width = img.width;
                    let height = img.height;
                    
                    if (width > MAX_WIDTH) {
                        height = Math.round((height * MAX_WIDTH) / width);
                        width = MAX_WIDTH;
                    }
                    
                    canvas.width = width;
                    canvas.height = height;
                    context.drawImage(img, 0, 0, width, height);
                    
                    const imageData = context.getImageData(0, 0, canvas.width, canvas.height);
                    const code = jsQR(imageData.data, imageData.width, imageData.height, {
                        inversionAttempts: "dontInvert",
                    });
                    
                    if (code) {
                        hiddenUrlInput.value = code.data;
                        resultDiv.innerText = "✅ Extracted URL: " + code.data;
                        resultDiv.style.color = "green";
                    } else {
                        resultDiv.innerText = "❌ Could not detect a valid QR Code in this image. Please ensure the QR is clear.";
                        resultDiv.style.color = "red";
                    }
                };
                img.src = event.target.result;
            };
            reader.readAsDataURL(file);
        });
    </script>
</body>
</html>
