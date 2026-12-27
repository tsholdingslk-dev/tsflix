<?php
// Get user details
$user = $db->selectOne('users', '*', 'id = :id', ['id' => $_SESSION['user_id']]);

// Get current page for active state
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!-- Sidebar Toggle Button -->
<button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>

<!-- Sidebar Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- Sidebar -->
<nav class="sidebar" id="sidebar">
    <!-- User Profile Section -->
    <div class="sidebar-profile">
        <div class="profile-avatar">
            <?php if (!empty($user['profile_image'])): ?>
                <img src="<?php echo htmlspecialchars($user['profile_image']); ?>" alt="Profile" class="profile-avatar">
            <?php else: ?>
                <i class="fas fa-user"></i>
            <?php endif; ?>
        </div>
        <div class="profile-name"><?php echo htmlspecialchars($user['full_name'] ?? $user['username'] ?? 'Admin'); ?></div>
        <div class="profile-role"><?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?></div>
        <div class="profile-actions">
            <a href="edit_profile.php" class="profile-action" title="Edit Profile">
                <i class="fas fa-cog"></i>
            </a>
            <a href="logout.php" class="profile-action" title="Logout">
                <i class="fas fa-power-off"></i>
            </a>
        </div>
    </div>

    <!-- Navigation Menu -->
    <div class="sidebar-nav">
        <!-- Dashboard Section -->
        <div class="nav-section-title">Dashboard</div>
        <ul class="nav-menu">
            <li class="nav-item">
                <?php
                $dashboardLink = ($user['role'] === 'admin') ? 'admin_dashboard.php' : 'user_dashboard.php';
                ?>
                <a href="<?php echo $dashboardLink; ?>" class="nav-link <?php echo (basename($dashboardLink) == $currentPage) ? 'active' : ''; ?>">
                    <i class="nav-icon fas fa-tachometer-alt"></i>
                    <span class="nav-text">Dashboard</span>
                </a>
            </li>
        </ul>

        <!-- Services Section -->
        <div class="nav-section-title">Services</div>
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="services/tsflix-ott.php" class="nav-link <?php echo ($currentPage == 'tsflix-ott.php') ? 'active' : ''; ?>">
                    <i class="nav-icon fas fa-tv"></i>
                    <span class="nav-text">TsFlix OTT</span>
                </a>
            </li>
        </ul>

        <!-- User Management Section -->
        <?php if ($user['role'] === 'admin'): ?>
        <div class="nav-section-title">User Management</div>
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="admin/add-user.php" class="nav-link <?php echo ($currentPage == 'add-user.php') ? 'active' : ''; ?>">
                    <i class="nav-icon fas fa-user-plus"></i>
                    <span class="nav-text">Add User</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="admin/users-list.php" class="nav-link <?php echo ($currentPage == 'users-list.php') ? 'active' : ''; ?>">
                    <i class="nav-icon fas fa-users"></i>
                    <span class="nav-text">Users List</span>
                </a>
            </li>
        </ul>
        <?php endif; ?>

        <!-- Profile Settings Section -->
        <div class="nav-section-title">Settings</div>
        <ul class="nav-menu">
            <li class="nav-item">
                <?php
                $editProfileLink = ($user['role'] === 'admin') ? 'admin/admin_profile.php' : 'edit_profile.php';
                ?>
                <a href="<?php echo $editProfileLink; ?>" class="nav-link <?php echo (basename($editProfileLink) == $currentPage) ? 'active' : ''; ?>">
                    <i class="nav-icon fas fa-user-cog"></i>
                    <span class="nav-text">Account Profile</span>
                </a>
            </li>
        </ul>

        <!-- Admin Settings Section - Admin Only -->
        <?php if ($user['role'] === 'admin'): ?>
        <div class="nav-section-title">Admin Settings</div>
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="admin/manage-tsflix-ott.php" class="nav-link <?php echo ($currentPage == 'manage-tsflix-ott.php') ? 'active' : ''; ?>">
                    <i class="nav-icon fas fa-video"></i>
                    <span class="nav-text">OTT Settings</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="admin/user_dashboard_settings.php" class="nav-link <?php echo ($currentPage == 'user_dashboard_settings.php') ? 'active' : ''; ?>">
                    <i class="nav-icon fas fa-desktop"></i>
                    <span class="nav-text">Dashboard Editor</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="admin/announcement-settings.php" class="nav-link <?php echo ($currentPage == 'announcement-settings.php') ? 'active' : ''; ?>">
                    <i class="nav-icon fas fa-bullhorn"></i>
                    <span class="nav-text">Announcements</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="admin/frontend-editor.php" class="nav-link <?php echo ($currentPage == 'frontend-editor.php') ? 'active' : ''; ?>">
                    <i class="nav-icon fas fa-home"></i>
                    <span class="nav-text">Homepage Management</span>
                </a>
            </li>
        </ul>
        <?php endif; ?>

    </div>

    <!-- Logout Section -->
    <div class="logout-section">
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="logout.php" class="nav-link">
                    <i class="nav-icon fas fa-sign-out-alt"></i>
                    <span class="nav-text">Logout</span>
                </a>
            </li>
        </ul>
    </div>
</nav>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const mainContent = document.querySelector('.main-content');
    
    if (!sidebar) return; // Exit if sidebar doesn't exist
    
    if (window.innerWidth <= 768) {
        // Mobile behavior
        if (sidebar.classList.contains('collapsed')) {
            // Open sidebar
            sidebar.classList.remove('collapsed');
            sidebar.classList.add('active');
            if (overlay) overlay.classList.add('show');
        } else {
            // Close sidebar
            sidebar.classList.add('collapsed');
            sidebar.classList.remove('active');
            if (overlay) overlay.classList.remove('show');
        }
    } else {
        // Desktop behavior
        if (sidebar.classList.contains('collapsed')) {
            // Open sidebar
            sidebar.classList.remove('collapsed');
            if (overlay) overlay.classList.add('show');
            if (mainContent) {
                mainContent.classList.remove('sidebar-collapsed');
            }
        } else {
            // Close sidebar
            sidebar.classList.add('collapsed');
            if (overlay) overlay.classList.remove('show');
            if (mainContent) {
                mainContent.classList.add('sidebar-collapsed');
            }
        }
    }
}

function closeSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const mainContent = document.querySelector('.main-content');
    
    if (!sidebar) return; // Exit if sidebar doesn't exist
    
    if (window.innerWidth <= 768) {
        // Mobile behavior
        sidebar.classList.add('collapsed');
        sidebar.classList.remove('active');
        if (overlay) overlay.classList.remove('show');
    } else {
        // Desktop behavior
        sidebar.classList.add('collapsed');
        if (overlay) overlay.classList.remove('show');
        if (mainContent) {
            mainContent.classList.add('sidebar-collapsed');
        }
    }
}

// Initialize sidebar on page load
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.querySelector('.main-content');
    
    if (!sidebar) return; // Exit if sidebar doesn't exist
    
    if (window.innerWidth > 768) {
        // Desktop - show sidebar by default
        sidebar.classList.remove('collapsed');
        sidebar.classList.remove('active');
        if (mainContent) {
            mainContent.classList.remove('sidebar-collapsed');
        }
    } else {
        // Mobile - hide sidebar by default
        sidebar.classList.add('collapsed');
        sidebar.classList.remove('active');
        if (mainContent) {
            mainContent.classList.add('sidebar-collapsed');
        }
    }
});

// Handle window resize
window.addEventListener('resize', function() {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.querySelector('.main-content');
    
    if (!sidebar) return; // Exit if sidebar doesn't exist
    
    if (window.innerWidth > 768) {
        // Desktop - show sidebar by default
        sidebar.classList.remove('collapsed');
        sidebar.classList.remove('active');
        if (mainContent) {
            mainContent.classList.remove('sidebar-collapsed');
        }
    } else {
        // Mobile - hide sidebar by default
        sidebar.classList.add('collapsed');
        sidebar.classList.remove('active');
        if (mainContent) {
            mainContent.classList.add('sidebar-collapsed');
        }
    }
});

// Close sidebar when clicking outside on mobile
document.addEventListener('click', function(event) {
    const sidebar = document.getElementById('sidebar');
    const toggle = document.querySelector('.sidebar-toggle');
    
    if (window.innerWidth <= 768 && 
        sidebar && 
        toggle &&
        !sidebar.contains(event.target) && 
        !toggle.contains(event.target) && 
        (sidebar.classList.contains('active') || !sidebar.classList.contains('collapsed'))) {
        closeSidebar();
    }
});
</script>

<style>
.nav-category {
    margin: 15px 0 5px 0;
    padding: 0 20px;
}

.nav-category-title {
    display: flex;
    align-items: center;
    color: rgba(255, 255, 255, 0.8);
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 8px;
    padding: 5px 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.nav-category-title i {
    margin-right: 8px;
    font-size: 10px;
    opacity: 0.7;
}

/* Mobile responsiveness for categories */
@media (max-width: 768px) {
    .nav-category {
        margin: 10px 0 3px 0;
        padding: 0 15px;
    }
    
    .nav-category-title {
        font-size: 10px;
        margin-bottom: 5px;
        padding: 3px 0;
    }
}
</style>

