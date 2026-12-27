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
$user = $db->selectOne('users', '*', 'id = :id', ['id' => $_SESSION['user_id']]);

if ($user['role'] !== 'admin') {
    header('Location: ../admin_dashboard.php');
    exit();
}

$success = '';
$error = '';

// Handle frontend content operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_content') {
        try {
            $homepageTitle = $_POST['homepage_title'] ?? '';
            $homepageSubtitle = $_POST['homepage_subtitle'] ?? '';
            $homepageDescription = $_POST['homepage_description'] ?? '';
            $footerText = $_POST['footer_text'] ?? '';
            $contactEmail = $_POST['contact_email'] ?? '';
            $contactPhone = $_POST['contact_phone'] ?? '';
            
            $contentData = [
                'homepage_title' => $homepageTitle,
                'homepage_subtitle' => $homepageSubtitle,
                'homepage_description' => $homepageDescription,
                'footer_text' => $footerText,
                'contact_email' => $contactEmail,
                'contact_phone' => $contactPhone,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            // Check if content exists
            $existingContent = $db->selectOne('frontend_content', '*', 'id = 1');
            
            if ($existingContent) {
                $db->update('frontend_content', $contentData, 'id = :id', ['id' => 1]);
            } else {
                $contentData['id'] = 1;
                $db->insert('frontend_content', $contentData);
            }
            
            $success = 'Frontend content updated successfully!';
        } catch (Exception $e) {
            $error = 'Error updating content: ' . $e->getMessage();
        }
    }
}

// Get current frontend content
try {
    // Ensure frontend_content table exists
    $createTableSQL = "
        CREATE TABLE IF NOT EXISTS `frontend_content` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `homepage_title` varchar(255) DEFAULT 'Tsflix',
          `homepage_subtitle` varchar(500) DEFAULT 'Your Complete Digital Lifestyle Platform',
          `homepage_description` text,
          `footer_text` varchar(500) DEFAULT '© 2024 All Rights Reserved By Tsflix',
          `contact_email` varchar(255) DEFAULT 'support@tsflix.com',
          `contact_phone` varchar(50) DEFAULT '+94 77 123 4567',
          `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    $db->query($createTableSQL);
    
    $frontendContent = $db->selectOne('frontend_content', '*', 'id = 1');
    
    // Set defaults if no content exists
    if (!$frontendContent) {
        $frontendContent = [
            'homepage_title' => 'Tsflix',
            'homepage_subtitle' => 'Your Complete Digital Lifestyle Platform',
            'homepage_description' => 'Experience the best in digital services with Tsflix.',
            'footer_text' => '© 2024 All Rights Reserved By Tsflix',
            'contact_email' => 'support@tsflix.com',
            'contact_phone' => '+94 77 123 4567'
        ];
    }
} catch (Exception $e) {
    $frontendContent = [
        'homepage_title' => 'Tsflix',
        'homepage_subtitle' => 'Your Complete Digital Lifestyle Platform',
        'homepage_description' => 'Experience the best in digital services with Tsflix.',
        'footer_text' => '© 2024 All Rights Reserved By Tsflix',
        'contact_email' => 'support@tsflix.com',
        'contact_phone' => '+94 77 123 4567'
    ];
    $error = 'Error loading content: ' . $e->getMessage();
}

$pageTitle = 'Frontend Editor';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 2rem 0; margin-bottom: 2rem; border-radius: 0 0 20px 20px; }
        .content-card { background: white; border-radius: 15px; padding: 2rem; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin-bottom: 2rem; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; border-radius: 10px; padding: 0.75rem 2rem; font-weight: 600; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 4px 8px rgba(0,0,0,0.2); }
        .preview-section { background: #f8f9fa; border: 2px dashed #dee2e6; border-radius: 10px; padding: 2rem; margin-top: 1rem; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="container">
            <!-- Header -->
            <div class="header">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="mb-2"><i class="fas fa-paint-brush me-3"></i>Frontend Editor</h1>
                        <p class="mb-0">Customize Tsflix website content and appearance</p>
                    </div>
                    <div class="col-md-4 text-end">
                        <a href="../admin_dashboard.php" class="btn btn-outline-light">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>

            <!-- Alerts -->
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Content Editor Form -->
            <div class="content-card">
                <h3 class="mb-4"><i class="fas fa-edit me-2"></i>Website Content Editor</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="update_content">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="homepage_title" class="form-label">Homepage Title</label>
                            <input type="text" class="form-control" id="homepage_title" name="homepage_title" 
                                   value="<?php echo htmlspecialchars($frontendContent['homepage_title']); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="homepage_subtitle" class="form-label">Homepage Subtitle</label>
                            <input type="text" class="form-control" id="homepage_subtitle" name="homepage_subtitle" 
                                   value="<?php echo htmlspecialchars($frontendContent['homepage_subtitle']); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="homepage_description" class="form-label">Homepage Description</label>
                        <textarea class="form-control" id="homepage_description" name="homepage_description" rows="4"><?php echo htmlspecialchars($frontendContent['homepage_description']); ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="contact_email" class="form-label">Contact Email</label>
                            <input type="email" class="form-control" id="contact_email" name="contact_email" 
                                   value="<?php echo htmlspecialchars($frontendContent['contact_email']); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="contact_phone" class="form-label">Contact Phone</label>
                            <input type="text" class="form-control" id="contact_phone" name="contact_phone" 
                                   value="<?php echo htmlspecialchars($frontendContent['contact_phone']); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="footer_text" class="form-label">Footer Text</label>
                        <input type="text" class="form-control" id="footer_text" name="footer_text" 
                               value="<?php echo htmlspecialchars($frontendContent['footer_text']); ?>">
                    </div>
                    
                    <div class="text-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Content
                        </button>
                    </div>
                </form>
            </div>

            <!-- Live Preview -->
            <div class="content-card">
                <h3 class="mb-4"><i class="fas fa-eye me-2"></i>Live Preview</h3>
                <div class="preview-section">
                    <div class="text-center">
                        <h1 class="display-4 mb-3" id="preview_title"><?php echo htmlspecialchars($frontendContent['homepage_title']); ?></h1>
                        <h2 class="h4 text-muted mb-4" id="preview_subtitle"><?php echo htmlspecialchars($frontendContent['homepage_subtitle']); ?></h2>
                        <p class="lead" id="preview_description"><?php echo htmlspecialchars($frontendContent['homepage_description']); ?></p>
                        <hr>
                        <div class="row">
                            <div class="col-md-6">
                                <p><i class="fas fa-envelope me-2"></i><span id="preview_email"><?php echo htmlspecialchars($frontendContent['contact_email']); ?></span></p>
                            </div>
                            <div class="col-md-6">
                                <p><i class="fas fa-phone me-2"></i><span id="preview_phone"><?php echo htmlspecialchars($frontendContent['contact_phone']); ?></span></p>
                            </div>
                        </div>
                        <hr>
                        <p class="text-muted" id="preview_footer"><?php echo htmlspecialchars($frontendContent['footer_text']); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Live preview updates
        document.getElementById('homepage_title').addEventListener('input', function() {
            document.getElementById('preview_title').textContent = this.value;
        });
        
        document.getElementById('homepage_subtitle').addEventListener('input', function() {
            document.getElementById('preview_subtitle').textContent = this.value;
        });
        
        document.getElementById('homepage_description').addEventListener('input', function() {
            document.getElementById('preview_description').textContent = this.value;
        });
        
        document.getElementById('contact_email').addEventListener('input', function() {
            document.getElementById('preview_email').textContent = this.value;
        });
        
        document.getElementById('contact_phone').addEventListener('input', function() {
            document.getElementById('preview_phone').textContent = this.value;
        });
        
        document.getElementById('footer_text').addEventListener('input', function() {
            document.getElementById('preview_footer').textContent = this.value;
        });
        
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>
