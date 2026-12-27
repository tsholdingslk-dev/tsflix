<?php
require_once 'database.php';

class AdvertisementManager {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function getActiveAdvertisements($userRole, $position = 'top') {
        $sql = "SELECT * FROM advertisements 
                WHERE is_active = 1 
                AND (target_roles LIKE :role_pattern OR target_roles IS NULL)
                ORDER BY created_at DESC";
        
        $rolePattern = '%"' . $userRole . '"%';
        
        return $this->db->query($sql, [
            'role_pattern' => $rolePattern
        ]);
    }
    
    public function incrementViewCount($adId) {
        $this->db->query("UPDATE advertisements SET view_count = view_count + 1 WHERE id = :id", ['id' => $adId]);
    }
    
    public function incrementClickCount($adId) {
        $this->db->query("UPDATE advertisements SET click_count = click_count + 1 WHERE id = :id", ['id' => $adId]);
    }
}

function displayAdvertisements($userRole, $position = 'top') {
    $adManager = new AdvertisementManager();
    $advertisements = $adManager->getActiveAdvertisements($userRole, $position);
    
    if (empty($advertisements)) {
        return;
    }
    
    foreach ($advertisements as $ad) {
        // Increment view count
        $adManager->incrementViewCount($ad['id']);
        
        echo '<div class="advertisement-banner" data-ad-id="' . $ad['id'] . '">';
        
        if ($ad['type'] === 'image') {
            displayImageAd($ad);
        } elseif ($ad['type'] === 'adsense') {
            displayAdSenseAd($ad);
        } else {
            displayTextAd($ad);
        }
        
        echo '</div>';
    }
}

function displayImageAd($ad) {
    $linkStart = !empty($ad['link_url']) ? '<a href="' . htmlspecialchars($ad['link_url']) . '" onclick="trackAdClick(' . $ad['id'] . ')" target="_blank">' : '';
    $linkEnd = !empty($ad['link_url']) ? '</a>' : '';
    
    echo $linkStart;
    echo '<img src="' . htmlspecialchars($ad['image_url'] ?? '') . '" alt="' . htmlspecialchars($ad['title'] ?? '') . '" style="width: 100%; max-width: 100%; height: auto; border-radius: 8px;">';
    echo $linkEnd;
}

function displayAdSenseAd($ad) {
    echo '<div class="adsense-container">';
    echo $ad['content'];
    echo '</div>';
}

function displayTextAd($ad) {
    $linkStart = !empty($ad['link_url']) ? '<a href="' . htmlspecialchars($ad['link_url']) . '" onclick="trackAdClick(' . $ad['id'] . ')" target="_blank" style="text-decoration: none; color: inherit;">' : '';
    $linkEnd = !empty($ad['link_url']) ? '</a>' : '';
    
    echo $linkStart;
    echo '<div class="ad-content">';
    echo '<h3>' . htmlspecialchars($ad['title'] ?? '') . '</h3>';
    if (!empty($ad['content'])) {
        echo '<p>' . htmlspecialchars($ad['content']) . '</p>';
    }
    if (!empty($ad['link_url'])) {
        echo '<button class="cta-button">Get Started Today</button>';
    }
    echo '</div>';
    echo $linkEnd;
}
?>

<style>
.advertisement-banner {
    background: linear-gradient(135deg, #833ab4 0%, #fd1d1d 50%, #fcb045 100%);
    color: white;
    padding: 25px;
    border-radius: 12px;
    text-align: center;
    margin-bottom: 30px;
    position: relative;
    overflow: hidden;
    cursor: pointer;
    transition: transform 0.3s ease;
}

.advertisement-banner:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.advertisement-banner::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
    animation: shimmer 3s infinite;
}

@keyframes shimmer {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.advertisement-banner h3 {
    font-size: 28px;
    margin-bottom: 10px;
    position: relative;
    z-index: 1;
}

.advertisement-banner p {
    font-size: 16px;
    margin-bottom: 15px;
    position: relative;
    z-index: 1;
}

.advertisement-banner .cta-button {
    background: rgba(255,255,255,0.2);
    color: white;
    padding: 12px 30px;
    border: 2px solid rgba(255,255,255,0.3);
    border-radius: 25px;
    text-decoration: none;
    font-weight: bold;
    display: inline-block;
    transition: all 0.3s ease;
    position: relative;
    z-index: 1;
}

.advertisement-banner .cta-button:hover {
    background: rgba(255,255,255,0.3);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.adsense-container {
    position: relative;
    z-index: 1;
}

/* Image advertisement styles */
.advertisement-banner img {
    border-radius: 8px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
}

/* Responsive design */
@media (max-width: 768px) {
    .advertisement-banner {
        padding: 20px;
        margin-bottom: 20px;
    }
    
    .advertisement-banner h3 {
        font-size: 24px;
    }
    
    .advertisement-banner p {
        font-size: 14px;
    }
}
</style>

<script>
function trackAdClick(adId) {
    // Track click via AJAX
    fetch('includes/track-ad-click.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'ad_id=' + adId
    }).catch(error => {
        console.log('Ad click tracking failed:', error);
    });
}
</script>
