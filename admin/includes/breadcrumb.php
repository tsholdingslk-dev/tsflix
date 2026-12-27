<?php
// Breadcrumb Navigation Component for Admin Pages
// Usage: include 'includes/breadcrumb.php';

// Get the current page name for context
$currentPage = basename($_SERVER['PHP_SELF']);

// Define breadcrumb structure
$breadcrumbs = [
    '../admin_dashboard.php' => [
        'title' => 'Admin Dashboard',
        'icon' => 'fas fa-tachometer-alt',
        'parent' => null
    ],
    'simple-commission-management.php' => [
        'title' => 'Commission Management',
        'icon' => 'fas fa-percentage',
        'parent' => '../admin_dashboard.php'
    ],
    'simple-commission-reports.php' => [
        'title' => 'Commission Reports',
        'icon' => 'fas fa-chart-line',
        'parent' => 'simple-commission-management.php'
    ],
    'mobile-commission.php' => [
        'title' => 'Mobile Commission',
        'icon' => 'fas fa-mobile-alt',
        'parent' => 'simple-commission-management.php'
    ],
    'users-list.php' => [
        'title' => 'User Management',
        'icon' => 'fas fa-users',
        'parent' => '../admin_dashboard.php'
    ],
    'fund_management.php' => [
        'title' => 'Fund Management',
        'icon' => 'fas fa-coins',
        'parent' => '../admin_dashboard.php'
    ],
    'manage-advertisements.php' => [
        'title' => 'Advertisement Management',
        'icon' => 'fas fa-bullhorn',
        'parent' => '../admin_dashboard.php'
    ],
    'manage-movies.php' => [
        'title' => 'TsFlix OTT - Movie Management',
        'icon' => 'fas fa-tv',
        'parent' => '../admin_dashboard.php'
    ],
    'movie-subscription-plans.php' => [
        'title' => 'TsFlix OTT - Subscription Plans',
        'icon' => 'fas fa-ticket-alt',
        'parent' => 'manage-movies.php'
    ],
];

// Build breadcrumb trail
$trail = [];
$current = $currentPage;

while ($current && isset($breadcrumbs[$current])) {
    array_unshift($trail, [
        'title' => $breadcrumbs[$current]['title'],
        'icon' => $breadcrumbs[$current]['icon'],
        'link' => $current
    ]);
    $current = $breadcrumbs[$current]['parent'];
}

// Add home as first item
array_unshift($trail, [
    'title' => 'Home',
    'icon' => 'fas fa-home',
    'link' => 'admin_dashboard.php'
]);
?>

<!-- Breadcrumb Navigation -->
<nav aria-label="breadcrumb" class="breadcrumb-nav" style="margin-bottom: 1rem;">
    <ol class="breadcrumb" style="background: white; padding: 0.75rem 1rem; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin: 0;">
        <?php foreach ($trail as $index => $item): ?>
            <?php if ($index === count($trail) - 1): ?>
                <!-- Current page (no link) -->
                <li class="breadcrumb-item active" aria-current="page">
                    <i class="<?php echo $item['icon']; ?> me-1"></i>
                    <?php echo $item['title']; ?>
                </li>
            <?php else: ?>
                <!-- Previous pages (with links) -->
                <li class="breadcrumb-item">
                    <a href="<?php echo $item['link']; ?>" class="text-decoration-none">
                        <i class="<?php echo $item['icon']; ?> me-1"></i>
                        <?php echo $item['title']; ?>
                    </a>
                </li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ol>
</nav>

<style>
.breadcrumb-nav .breadcrumb {
    background: white;
    padding: 0.75rem 1rem;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin: 0;
    font-size: 0.9rem;
}

.breadcrumb-nav .breadcrumb-item {
    display: flex;
    align-items: center;
}

.breadcrumb-nav .breadcrumb-item + .breadcrumb-item::before {
    content: "›";
    color: #6c757d;
    font-weight: bold;
    margin: 0 0.5rem;
}

.breadcrumb-nav .breadcrumb-item a {
    color: #667eea;
    text-decoration: none;
    transition: color 0.3s ease;
}

.breadcrumb-nav .breadcrumb-item a:hover {
    color: #764ba2;
}

.breadcrumb-nav .breadcrumb-item.active {
    color: #333;
    font-weight: 600;
}

.breadcrumb-nav .breadcrumb-item i {
    font-size: 0.8rem;
}

@media (max-width: 768px) {
    .breadcrumb-nav .breadcrumb {
        padding: 0.5rem 0.75rem;
        font-size: 0.8rem;
    }
    
    .breadcrumb-nav .breadcrumb-item + .breadcrumb-item::before {
        margin: 0 0.25rem;
    }
}
</style>
