<?php
session_start();
require_once '../config.php';
require_once '../database.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$db = new Database();
$success_msg = '';
$error_msg = '';

// Ensure table exists & Migrations
try {
    $createTableSQL = "
        CREATE TABLE IF NOT EXISTS `user_dashboard_settings` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `hero_title` text DEFAULT NULL,
          `hero_subtitle` text DEFAULT NULL,
          `hero_badge_text` varchar(255) DEFAULT 'Welcome to TSFlix',
          `stat_1_val` varchar(50) DEFAULT '5000+',
          `stat_1_lbl` varchar(100) DEFAULT 'Tamil Movies',
          `stat_2_val` varchar(50) DEFAULT 'HD',
          `stat_2_lbl` varchar(100) DEFAULT 'Crystal Clear Quality',
          `stat_3_val` varchar(50) DEFAULT '24/7',
          `stat_3_lbl` varchar(100) DEFAULT 'Streaming Available',
          `stat_4_val` varchar(50) DEFAULT 'LKR 0',
          `stat_4_lbl` varchar(100) DEFAULT 'Free Preview',
          `features_title` varchar(255) DEFAULT 'Everything You Love About Tamil Cinema',
          `features_subtitle` text DEFAULT NULL,
          `features_json` text DEFAULT NULL,
          `cats_title` varchar(255) DEFAULT 'Pick Your Mood',
          `cats_subtitle` text DEFAULT NULL,
          `cats_json` text DEFAULT NULL,
          `steps_title` varchar(255) DEFAULT 'Start Streaming in 3 Easy Steps',
          `steps_json` text DEFAULT NULL,
          `enable_add_funds` tinyint(1) DEFAULT 1,
          `referral_commission_rate` decimal(10,2) DEFAULT 0.00,
          `hero_slider_json` json DEFAULT (JSON_ARRAY()),
          `promo_title` varchar(255) DEFAULT 'Featured Promotions',
          `promo_subtitle` text DEFAULT NULL,
          `promo_slider_json` json DEFAULT (JSON_ARRAY()),
          `rental_duration_days` int(11) DEFAULT 7,
          `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    $db->query($createTableSQL);
    
    // Migrations
    $heroColExists = $db->query("SHOW COLUMNS FROM `user_dashboard_settings` LIKE 'hero_slider_json'");
    if (empty($heroColExists)) {
        $db->execute("ALTER TABLE `user_dashboard_settings` ADD COLUMN `hero_slider_json` json DEFAULT (JSON_ARRAY()) AFTER `referral_commission_rate`;");
    }

    $promoColExists = $db->query("SHOW COLUMNS FROM `user_dashboard_settings` LIKE 'promo_slider_json'");
    if (empty($promoColExists)) {
        $db->execute("ALTER TABLE `user_dashboard_settings` ADD COLUMN `promo_title` varchar(255) DEFAULT 'Featured Promotions' AFTER `hero_slider_json`;");
        $db->execute("ALTER TABLE `user_dashboard_settings` ADD COLUMN `promo_subtitle` text DEFAULT NULL AFTER `promo_title`;");
        $db->execute("ALTER TABLE `user_dashboard_settings` ADD COLUMN `promo_slider_json` json DEFAULT (JSON_ARRAY()) AFTER `promo_subtitle`;");
    }

    $lkrColExists = $db->query("SHOW COLUMNS FROM `user_dashboard_settings` LIKE 'enable_lkr_payment'");
    if (empty($lkrColExists)) {
        $db->execute("ALTER TABLE `user_dashboard_settings` ADD COLUMN `enable_lkr_payment` tinyint(1) DEFAULT 1 AFTER `enable_add_funds`;");
    }

    $pubRefColExists = $db->query("SHOW COLUMNS FROM `user_dashboard_settings` LIKE 'publisher_referral_commission'");
    if (empty($pubRefColExists)) {
        $db->execute("ALTER TABLE `user_dashboard_settings` ADD COLUMN `publisher_referral_commission` decimal(10,2) DEFAULT 0.00 AFTER `referral_commission_rate`;");
    }

    $pubRevColExists = $db->query("SHOW COLUMNS FROM `user_dashboard_settings` LIKE 'publisher_revenue_share'");
    if (empty($pubRevColExists)) {
        $db->execute("ALTER TABLE `user_dashboard_settings` ADD COLUMN `publisher_revenue_share` int(11) DEFAULT 80 AFTER `publisher_referral_commission`;");
    }

    $enableRefColExists = $db->query("SHOW COLUMNS FROM `user_dashboard_settings` LIKE 'enable_referral'");
    if (empty($enableRefColExists)) {
        $db->execute("ALTER TABLE `user_dashboard_settings` ADD COLUMN `enable_referral` tinyint(1) DEFAULT 1 AFTER `publisher_revenue_share`;");
    }

    $rentalTypeCol = $db->query("SHOW COLUMNS FROM `user_dashboard_settings` LIKE 'rental_duration_type'");
    if (empty($rentalTypeCol)) {
        $db->execute("ALTER TABLE `user_dashboard_settings` ADD COLUMN `rental_duration_type` varchar(20) DEFAULT 'days' AFTER `rental_duration_days`;");
    }

    $rentalMaxCol = $db->query("SHOW COLUMNS FROM `user_dashboard_settings` LIKE 'rental_max_views'");
    if (empty($rentalMaxCol)) {
        $db->execute("ALTER TABLE `user_dashboard_settings` ADD COLUMN `rental_max_views` int(11) DEFAULT 3 AFTER `rental_duration_type`;");
    }
} catch (Exception $e) {
    error_log('Migration error: ' . $e->getMessage());
}

// Default Data
$default_features = [
    ['icon' => 'fa-film', 'title' => 'Tamil Library', 'desc' => 'Thousands of movies.'],
    ['icon' => 'fa-tv', 'title' => 'Full HD', 'desc' => 'Crystal clear quality.']
];
$default_steps = [['title' => 'Sign Up', 'desc' => 'Create an account.'], ['title' => 'Watch', 'desc' => 'Enjoy movies.']];

// Get current settings
$settings = $db->selectOne('user_dashboard_settings', '*', 'id = 1');
if (!$settings) {
    $db->insert('user_dashboard_settings', ['hero_title' => 'Stream Limits', 'hero_subtitle' => 'Tamil OTT', 'rental_duration_days' => 7]);
    $settings = $db->selectOne('user_dashboard_settings', '*', 'id = 1');
}

$features = json_decode((string)($settings['features_json'] ?? '[]'), true) ?: $default_features;
$steps = json_decode((string)($settings['steps_json'] ?? '[]'), true) ?: $default_steps;
$slider_items = json_decode((string)($settings['hero_slider_json'] ?? '[]'), true) ?: [];
$promo_items = json_decode((string)($settings['promo_slider_json'] ?? '[]'), true) ?: [];

// File Upload Helper
function handleSliderUpload($fileKey, $index, $existingPath) {
    if (isset($_FILES[$fileKey]['name'][$index]) && $_FILES[$fileKey]['error'][$index] === UPLOAD_ERR_OK) {
        $targetDir = "../uploads/sliders/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
        $extension = pathinfo($_FILES[$fileKey]['name'][$index], PATHINFO_EXTENSION);
        $filename = uniqid('img_') . '_' . time() . '.' . $extension;
        if (move_uploaded_file($_FILES[$fileKey]['tmp_name'][$index], $targetDir . $filename)) {
            return 'uploads/sliders/' . $filename;
        }
    }
    return $existingPath;
}

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $updateData = [
            'hero_title' => $_POST['hero_title'] ?? '',
            'hero_subtitle' => $_POST['hero_subtitle'] ?? '',
            'hero_badge_text' => $_POST['hero_badge_text'] ?? '',
            'promo_title' => $_POST['promo_title'] ?? 'Featured Promotions',
            'promo_subtitle' => $_POST['promo_subtitle'] ?? '',
            'stat_1_val' => $_POST['stat_1_val'] ?? '',
            'stat_1_lbl' => $_POST['stat_1_lbl'] ?? '',
            'stat_2_val' => $_POST['stat_2_val'] ?? '',
            'stat_2_lbl' => $_POST['stat_2_lbl'] ?? '',
            'stat_3_val' => $_POST['stat_3_val'] ?? '',
            'stat_3_lbl' => $_POST['stat_3_lbl'] ?? '',
            'stat_4_val' => $_POST['stat_4_val'] ?? '',
            'stat_4_lbl' => $_POST['stat_4_lbl'] ?? '',
            'features_title' => $_POST['features_title'] ?? '',
            'features_subtitle' => $_POST['features_subtitle'] ?? '',
            'steps_title' => $_POST['steps_title'] ?? '',
            'referral_commission_rate' => 0.00,
            'publisher_referral_commission' => 0.00,
            'publisher_revenue_share' => $_POST['publisher_revenue_share'] ?? 80,
            'rental_duration_days' => $_POST['rental_duration_days'] ?? 7,
            'rental_duration_type' => $_POST['rental_duration_type'] ?? 'days',
            'rental_max_views' => $_POST['rental_max_views'] ?? 3,
            'enable_add_funds' => 0,
            'enable_lkr_payment' => isset($_POST['enable_lkr_payment']) ? 1 : 0,
            'enable_referral' => 0,
        ];

        // Sliders
        $new_slider = [];
        if (isset($_POST['slide_title']) && is_array($_POST['slide_title'])) {
            for ($i = 0; $i < count($_POST['slide_title']); $i++) {
                $imgPath = handleSliderUpload('slide_file', $i, $_POST['existing_slide_img'][$i] ?? '');
                if (!empty($imgPath)) {
                    $new_slider[] = ['img' => $imgPath, 'title' => $_POST['slide_title'][$i], 'desc' => $_POST['slide_desc'][$i], 'link' => $_POST['slide_link'][$i]];
                }
            }
        }
        $updateData['hero_slider_json'] = json_encode($new_slider);

        $new_promo = [];
        if (isset($_POST['promo_link']) && is_array($_POST['promo_link'])) {
            for ($i = 0; $i < count($_POST['promo_link']); $i++) {
                $imgPath = handleSliderUpload('promo_file', $i, $_POST['existing_promo_img'][$i] ?? '');
                if (!empty($imgPath)) {
                    $new_promo[] = ['img' => $imgPath, 'link' => $_POST['promo_link'][$i]];
                }
            }
        }
        $updateData['promo_slider_json'] = json_encode($new_promo);

        // Features & Steps
        $new_features = [];
        if (isset($_POST['f_icon']) && is_array($_POST['f_icon'])) {
            for ($i = 0; $i < count($_POST['f_icon']); $i++) {
                if (!empty($_POST['f_title'][$i])) $new_features[] = ['icon' => $_POST['f_icon'][$i], 'title' => $_POST['f_title'][$i], 'desc' => $_POST['f_desc'][$i]];
            }
        }
        $updateData['features_json'] = json_encode($new_features);

        $new_steps = [];
        if (isset($_POST['s_title']) && is_array($_POST['s_title'])) {
            for ($i = 0; $i < count($_POST['s_title']); $i++) {
                if (!empty($_POST['s_title'][$i])) $new_steps[] = ['title' => $_POST['s_title'][$i], 'desc' => $_POST['s_desc'][$i]];
            }
        }
        $updateData['steps_json'] = json_encode($new_steps);

        $db->update('user_dashboard_settings', $updateData, 'id = 1', []);
        $success_msg = "Settings updated!";
        $settings = $db->selectOne('user_dashboard_settings', '*', 'id = 1');
        $slider_items = json_decode((string)$settings['hero_slider_json'], true) ?: [];
        $promo_items = json_decode((string)$settings['promo_slider_json'], true) ?: [];
        $features = json_decode((string)$settings['features_json'], true) ?: [];
        $steps = json_decode((string)$settings['steps_json'], true) ?: [];
    } catch (Exception $e) { $error_msg = "Error: " . $e->getMessage(); }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Dashboard Settings</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; padding: 20px; font-family: 'Segoe UI', Tahoma, sans-serif; }
        .card { border: none; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .card-header { background: #fff; font-weight: 700; border-bottom: 1px solid #eee; padding: 15px 25px; border-radius: 12px 12px 0 0 !important; }
        .card-body { padding: 25px; }
        .dynamic-item { background: #fcfcfc; border: 1px solid #eee; border-radius: 8px; padding: 15px; margin-bottom: 15px; position: relative; }
        .remove-btn { position: absolute; right: 10px; top: 10px; color: #dc3545; cursor: pointer; }
        .img-preview { height: 60px; width: 60px; object-fit: cover; border-radius: 6px; }
    </style>
</head>
<body>
    <div class="container maxWidth-1000">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Settings</h2>
            <a href="../admin_dashboard.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Back</a>
        </div>

        <?php if ($success_msg): ?> <div class="alert alert-success"><?php echo $success_msg; ?></div> <?php endif; ?>
        <?php if ($error_msg): ?> <div class="alert alert-danger"><?php echo $error_msg; ?></div> <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="card">
                <div class="card-header text-primary">Hero Slider</div>
                <div class="card-body">
                    <div id="hero_slider">
                        <?php foreach ($slider_items as $s): ?>
                        <div class="dynamic-item">
                            <i class="fas fa-times remove-btn" onclick="this.parentElement.remove()"></i>
                            <div class="row align-items-center">
                                <div class="col-md-2 text-center">
                                    <img src="../<?php echo htmlspecialchars($s['img']); ?>" class="img-preview mb-2">
                                    <input type="hidden" name="existing_slide_img[]" value="<?php echo htmlspecialchars($s['img']); ?>">
                                </div>
                                <div class="col-md-5"><input type="file" class="form-control form-control-sm" name="slide_file[]"></div>
                                <div class="col-md-5"><input type="text" class="form-control form-control-sm" name="slide_title[]" value="<?php echo htmlspecialchars($s['title']); ?>" placeholder="Title"></div>
                                <div class="col-md-6 mt-2"><input type="text" class="form-control form-control-sm" name="slide_desc[]" value="<?php echo htmlspecialchars($s['desc']); ?>" placeholder="Subtitle"></div>
                                <div class="col-md-6 mt-2"><input type="text" class="form-control form-control-sm" name="slide_link[]" value="<?php echo htmlspecialchars($s['link']); ?>" placeholder="Link"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary w-100" onclick="addHero()">+ Add Slide</button>
                </div>
            </div>

            <div class="card">
                <div class="card-header text-purple" style="color: #6f42c1;">Promotion Slider</div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-6"><input type="text" class="form-control" name="promo_title" value="<?php echo htmlspecialchars($settings['promo_title']); ?>" placeholder="Promo Section Title"></div>
                        <div class="col-6"><input type="text" class="form-control" name="promo_subtitle" value="<?php echo htmlspecialchars($settings['promo_subtitle']); ?>" placeholder="Promo Section Subtitle"></div>
                    </div>
                    <div id="promo_slider">
                        <?php foreach ($promo_items as $p): ?>
                        <div class="dynamic-item">
                            <i class="fas fa-times remove-btn" onclick="this.parentElement.remove()"></i>
                            <div class="row align-items-center">
                                <div class="col-md-2 text-center">
                                    <img src="../<?php echo htmlspecialchars($p['img']); ?>" class="img-preview">
                                    <input type="hidden" name="existing_promo_img[]" value="<?php echo htmlspecialchars($p['img']); ?>">
                                </div>
                                <div class="col-md-5"><input type="file" class="form-control form-control-sm" name="promo_file[]"></div>
                                <div class="col-md-5"><input type="text" class="form-control form-control-sm" name="promo_link[]" value="<?php echo htmlspecialchars($p['link']); ?>" placeholder="Link"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary w-100" onclick="addPromo()">+ Add Poster</button>
                </div>
            </div>

            <!-- Global OTT & Financial Policies -->
            <div class="card shadow-sm border-0" style="border-left: 5px solid #ffc107 !important;">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 text-warning d-flex align-items-center gap-2">
                        <i class="fas fa-globe"></i> Global OTT & Financial Policies
                    </h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-4">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Rental Restriction Type</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="fas fa-filter"></i></span>
                                <select class="form-select" name="rental_duration_type">
                                    <option value="days" <?php echo (($settings['rental_duration_type'] ?? 'days') === 'days') ? 'selected' : ''; ?>>Days Only</option>
                                    <option value="views" <?php echo (($settings['rental_duration_type'] ?? '') === 'views') ? 'selected' : ''; ?>>Times (Views) Only</option>
                                    <option value="both" <?php echo (($settings['rental_duration_type'] ?? '') === 'both') ? 'selected' : ''; ?>>Whichever comes first (Both)</option>
                                </select>
                            </div>
                            <div class="form-text">Choose how to restrict movie access.</div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">Movie Rental Duration (Days)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="fas fa-clock"></i></span>
                                <input type="number" class="form-control" name="rental_duration_days" 
                                       value="<?php echo htmlspecialchars($settings['rental_duration_days'] ?? 7); ?>" 
                                       min="1" placeholder="e.g. 7">
                            </div>
                            <div class="form-text">How many days (if applicable) access lasts.</div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">Max View Limit (Times)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="fas fa-eye"></i></span>
                                <input type="number" class="form-control" name="rental_max_views" 
                                       value="<?php echo htmlspecialchars($settings['rental_max_views'] ?? 3); ?>" 
                                       min="1" placeholder="e.g. 3">
                            </div>
                            <div class="form-text">Max views allowed (if applicable).</div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">Publisher Revenue Share (%)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="fas fa-percentage"></i></span>
                                <input type="number" class="form-control" name="publisher_revenue_share" 
                                       value="<?php echo htmlspecialchars($settings['publisher_revenue_share'] ?? 80); ?>" 
                                       max="100" min="0" placeholder="e.g. 80">
                            </div>
                            <div class="form-text">Percentage the publisher keeps from movie sales.</div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">System Toggles</label>
                            <div class="p-3 bg-light rounded-3 border">
                                <div class="form-check form-switch p-0 m-0 d-flex align-items-center justify-content-between">
                                    <label class="form-check-label fw-semibold text-dark" for="enable_lkr_payment">
                                        <i class="fas fa-coins me-1 text-warning"></i> LKR Mode Toggle
                                    </label>
                                    <input class="form-check-input ms-0" type="checkbox" role="switch" 
                                           id="enable_lkr_payment" name="enable_lkr_payment" 
                                           <?php echo ($settings['enable_lkr_payment'] ?? 1) ? 'checked' : ''; ?>>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats & Hero Text -->
            <div class="card">
                <div class="card-header">Hero Text & Stats</div>
                <div class="card-body">
                    <div class="mb-3"><input type="text" class="form-control" name="hero_badge_text" value="<?php echo htmlspecialchars($settings['hero_badge_text']); ?>" placeholder="Badge"></div>
                    <div class="mb-3"><textarea class="form-control" name="hero_title" rows="2" placeholder="Title"><?php echo htmlspecialchars($settings['hero_title']); ?></textarea></div>
                    <div class="mb-4"><textarea class="form-control" name="hero_subtitle" rows="2" placeholder="Subtitle"><?php echo htmlspecialchars($settings['hero_subtitle']); ?></textarea></div>
                    <div class="row">
                        <?php for($i=1;$i<=4;$i++): ?>
                        <div class="col-md-3 mb-3">
                            <input type="text" class="form-control form-control-sm mb-1" name="stat_<?php echo $i;?>_val" value="<?php echo htmlspecialchars($settings["stat_{$i}_val"]); ?>" placeholder="Stat <?php echo $i;?> Val">
                            <input type="text" class="form-control form-control-sm" name="stat_<?php echo $i;?>_lbl" value="<?php echo htmlspecialchars($settings["stat_{$i}_lbl"]); ?>" placeholder="Label">
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>

            <div class="text-center mb-5"><button type="submit" class="btn btn-primary btn-lg px-5 shadow">Save All Settings</button></div>
        </form>
    </div>

    <script>
    function addHero() {
        const tpl = `<div class="dynamic-item"><i class="fas fa-times remove-btn" onclick="this.parentElement.remove()"></i><div class="row align-items-center"><div class="col-md-2 text-center small text-muted">New</div><div class="col-md-5"><input type="file" class="form-control form-control-sm" name="slide_file[]" required></div><div class="col-md-5"><input type="text" class="form-control form-control-sm" name="slide_title[]" placeholder="Title"></div><div class="col-md-6 mt-2"><input type="text" class="form-control form-control-sm" name="slide_desc[]" placeholder="Subtitle"></div><div class="col-md-6 mt-2"><input type="text" class="form-control form-control-sm" name="slide_link[]" placeholder="Link"></div></div></div>`;
        document.getElementById('hero_slider').insertAdjacentHTML('beforeend', tpl);
    }
    function addPromo() {
        const tpl = `<div class="dynamic-item"><i class="fas fa-times remove-btn" onclick="this.parentElement.remove()"></i><div class="row align-items-center"><div class="col-md-2 text-center small text-muted">New</div><div class="col-md-5"><input type="file" class="form-control form-control-sm" name="promo_file[]" required></div><div class="col-md-5"><input type="text" class="form-control form-control-sm" name="promo_link[]" placeholder="Link"></div></div></div>`;
        document.getElementById('promo_slider').insertAdjacentHTML('beforeend', tpl);
    }
    </script>
</body>
</html>
