<?php
// Back Button Component for Admin Pages
// Usage: include 'includes/back-button.php';

// Get the current page name for context
$currentPage = basename($_SERVER['PHP_SELF']);
$pageTitle = '';

// Set page-specific titles and back links
switch($currentPage) {
    case 'simple-commission-management.php':
        $pageTitle = 'Commission Management';
        $backLink = '../admin_dashboard.php';
        break;
    case 'simple-commission-reports.php':
        $pageTitle = 'Commission Reports';
        $backLink = 'simple-commission-management.php';
        break;
    case 'mobile-commission.php':
        $pageTitle = 'Mobile Commission';
        $backLink = 'simple-commission-management.php';
        break;
    case 'users-list.php':
        $pageTitle = 'User Management';
        $backLink = '../admin_dashboard.php';
        break;
    case 'fund_management.php':
        $pageTitle = 'Fund Management';
        $backLink = '../admin_dashboard.php';
        break;
    case 'manage-advertisements.php':
        $pageTitle = 'Advertisement Management';
        $backLink = '../admin_dashboard.php';
        break;
           case 'manage-movies.php':
               $pageTitle = 'TsFlix OTT - Movie Management';
               $backLink = '../admin_dashboard.php';
               break;
    case 'movie-subscription-plans.php':
        $pageTitle = 'TsFlix OTT - Subscription Plans';
        $backLink = 'manage-movies.php';
        break;
    default:
        $pageTitle = 'Admin Panel';
        $backLink = '../admin_dashboard.php';
        break;
}
?>

<!-- Back Button Component -->
<div class="back-button-container" style="margin-bottom: 1rem;">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-0">
                <i class="fas fa-arrow-left me-2" style="color: #667eea;"></i>
                <?php echo $pageTitle; ?>
            </h4>
            <small class="text-muted">Admin Panel</small>
        </div>
        <div>
            <button class="btn btn-outline-primary me-2" onclick="history.back()">
                <i class="fas fa-arrow-left me-1"></i>Back
            </button>
            <a href="<?php echo $backLink; ?>" class="btn btn-primary me-2">
                <i class="fas fa-home me-1"></i>Dashboard
            </a>
            <a href="../admin_dashboard.php" class="btn btn-success">
                <i class="fas fa-tachometer-alt me-1"></i>Admin Panel
            </a>
        </div>
    </div>
</div>

<style>
.back-button-container {
    background: white;
    padding: 1rem;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 1.5rem;
}

.back-button-container h4 {
    color: #333;
    font-weight: 600;
}

.back-button-container .btn {
    border-radius: 20px;
    padding: 0.5rem 1rem;
    font-weight: 500;
}

.back-button-container .btn-outline-primary {
    border-color: #667eea;
    color: #667eea;
}

.back-button-container .btn-outline-primary:hover {
    background-color: #667eea;
    border-color: #667eea;
}

.back-button-container .btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
}

.back-button-container .btn-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

@media (max-width: 768px) {
    .back-button-container {
        padding: 0.75rem;
    }
    
    .back-button-container h4 {
        font-size: 1.1rem;
    }
    
    .back-button-container .btn {
        padding: 0.4rem 0.8rem;
        font-size: 0.9rem;
    }
}
</style>
