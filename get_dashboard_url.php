<?php
/**
 * Get Dashboard URL based on user role
 * @param string $role User role
 * @return string Dashboard URL
 */
function getDashboardUrl($role) {
    switch($role) {
        case 'admin':
            return 'admin_dashboard.php';
        case 'publisher':
            return 'publisher_dashboard.php';
        case 'member':
        case 'user':
        case 'free_user':
        default:
            return 'user_dashboard.php';
    }
}
