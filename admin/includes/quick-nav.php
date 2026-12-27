<?php
// Quick Navigation Component for Admin Pages
// Usage: include 'includes/quick-nav.php';

// Get the current page name for context
$currentPage = basename($_SERVER['PHP_SELF']);

// Define quick navigation items
$quickNavItems = [
    '../admin_dashboard.php' => [
        'title' => 'Dashboard',
        'icon' => 'fas fa-tachometer-alt',
        'color' => 'primary'
    ],
    'users-list.php' => [
        'title' => 'Users',
        'icon' => 'fas fa-users',
        'color' => 'info'
    ],
    'simple-commission-management.php' => [
        'title' => 'Commissions',
        'icon' => 'fas fa-percentage',
        'color' => 'success'
    ],
    'simple-commission-reports.php' => [
        'title' => 'Reports',
        'icon' => 'fas fa-chart-line',
        'color' => 'info'
    ],
    'mobile-commission.php' => [
        'title' => 'Mobile',
        'icon' => 'fas fa-mobile-alt',
        'color' => 'warning'
    ],
    'fund_management.php' => [
        'title' => 'Funds',
        'icon' => 'fas fa-coins',
        'color' => 'warning'
    ],
    'manage-advertisements.php' => [
        'title' => 'Ads',
        'icon' => 'fas fa-bullhorn',
        'color' => 'secondary'
    ],
    'manage-movies.php' => [
        'title' => 'TsFlix OTT',
        'icon' => 'fas fa-tv',
        'color' => 'dark'
    ],
];
?>

<!-- Quick Navigation -->
<div class="quick-nav-container" style="margin-bottom: 1.5rem;">
    <div class="quick-nav-header">
        <h6 class="mb-2">
            <i class="fas fa-bolt me-1"></i>Quick Navigation
        </h6>
    </div>
    <div class="quick-nav-items">
        <?php foreach ($quickNavItems as $page => $item): ?>
            <a href="<?php echo $page; ?>" 
               class="quick-nav-item <?php echo ($currentPage === $page) ? 'active' : ''; ?>"
               title="<?php echo $item['title']; ?>">
                <i class="<?php echo $item['icon']; ?>"></i>
                <span class="quick-nav-text"><?php echo $item['title']; ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<style>
.quick-nav-container {
    background: white;
    padding: 1rem;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.quick-nav-header h6 {
    color: #333;
    font-weight: 600;
    margin-bottom: 0.75rem;
}

.quick-nav-items {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}

.quick-nav-item {
    display: flex;
    align-items: center;
    padding: 0.5rem 0.75rem;
    border-radius: 20px;
    text-decoration: none;
    color: #6c757d;
    background: #f8f9fa;
    border: 2px solid transparent;
    transition: all 0.3s ease;
    font-size: 0.85rem;
    font-weight: 500;
}

.quick-nav-item:hover {
    color: #333;
    background: #e9ecef;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.quick-nav-item.active {
    color: white;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-color: #667eea;
}

.quick-nav-item i {
    margin-right: 0.5rem;
    font-size: 0.9rem;
}

.quick-nav-text {
    white-space: nowrap;
}

@media (max-width: 768px) {
    .quick-nav-items {
        flex-direction: column;
    }
    
    .quick-nav-item {
        justify-content: center;
        padding: 0.75rem;
    }
    
    .quick-nav-text {
        display: none;
    }
    
    .quick-nav-item i {
        margin-right: 0;
        font-size: 1.1rem;
    }
}

@media (max-width: 480px) {
    .quick-nav-container {
        padding: 0.75rem;
    }
    
    .quick-nav-items {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 0.5rem;
    }
}
</style>
