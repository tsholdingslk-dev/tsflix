// SamDTHPay Mobile App JavaScript

// Global variables
let sidebarOpen = false;
let currentUser = null;

// Initialize app
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
    setupEventListeners();
    loadUserData();
});

// Initialize app
function initializeApp() {
    // Add mobile app touch events
    document.addEventListener('touchstart', handleTouchStart, {passive: true});
    document.addEventListener('touchmove', handleTouchMove, {passive: true});
    document.addEventListener('touchend', handleTouchEnd, {passive: true});
    
    // Update time every minute
    setInterval(updateTime, 60000);
    
    // Refresh balance every 30 seconds
    setInterval(refreshBalance, 30000);
    
    // Initialize PWA
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js');
    }
}

// Setup event listeners
function setupEventListeners() {
    // Sidebar toggle
    const menuBtn = document.querySelector('.menu-btn');
    const overlay = document.getElementById('overlay');
    const closeBtn = document.querySelector('.close-btn');
    
    if (menuBtn) {
        menuBtn.addEventListener('click', toggleSidebar);
    }
    
    if (overlay) {
        overlay.addEventListener('click', toggleSidebar);
    }
    
    if (closeBtn) {
        closeBtn.addEventListener('click', toggleSidebar);
    }
    
    // Service items click
    const serviceItems = document.querySelectorAll('.service-item');
    serviceItems.forEach(item => {
        item.addEventListener('click', function() {
            const serviceName = this.querySelector('.service-name').textContent;
            navigateToService(serviceName.toLowerCase().replace(/\s+/g, '-'));
        });
    });
    
    // Refresh button
    const refreshBtn = document.querySelector('.target-icon.refresh');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', refreshAllData);
    }
    
    // FAB button
    const fabBtn = document.querySelector('.fab-btn');
    if (fabBtn) {
        fabBtn.addEventListener('click', showAllTransactions);
    }
}

// Toggle sidebar
function toggleSidebar() {
    console.log('Toggle sidebar called');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    
    console.log('Sidebar element:', sidebar);
    console.log('Overlay element:', overlay);
    
    if (!sidebar || !overlay) {
        console.error('Sidebar or overlay not found');
        return;
    }
    
    sidebarOpen = !sidebarOpen;
    
    if (sidebarOpen) {
        sidebar.classList.add('open');
        overlay.classList.add('show');
        document.body.style.overflow = 'hidden';
        console.log('Sidebar opened');
    } else {
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
        document.body.style.overflow = 'auto';
        console.log('Sidebar closed');
    }
}

// Navigate to service
function navigateToService(serviceSlug) {
    // Close sidebar if open
    if (sidebarOpen) {
        toggleSidebar();
    }
    
    // Show loading
    showLoading();
    
    // Navigate to service page
    setTimeout(() => {
        window.location.href = `services/${serviceSlug}.php`;
    }, 500);
}

// Show loading
function showLoading() {
    const loadingHtml = `
        <div class="loading-overlay">
            <div class="loading-spinner">
                <div class="loading"></div>
                <p>Loading...</p>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', loadingHtml);
}

// Hide loading
function hideLoading() {
    const loadingOverlay = document.querySelector('.loading-overlay');
    if (loadingOverlay) {
        loadingOverlay.remove();
    }
}

// Refresh balance
function refreshBalance() {
    fetch('api/balance.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateBalanceDisplay(data.balance);
            }
        })
        .catch(error => {
            console.error('Error refreshing balance:', error);
        });
}

// Update balance display
function updateBalanceDisplay(balance) {
    const balanceElement = document.querySelector('.balance');
    if (balanceElement) {
        balanceElement.textContent = `LKR ${parseFloat(balance).toLocaleString('en-US', {minimumFractionDigits: 2})}`;
    }
}

// Refresh all data
function refreshAllData() {
    const refreshIcon = document.querySelector('.target-icon.refresh i');
    
    // Add rotation animation
    refreshIcon.style.animation = 'spin 1s linear infinite';
    
    // Refresh balance
    refreshBalance();
    
    // Refresh transactions
    refreshTransactions();
    
    // Stop animation after 2 seconds
    setTimeout(() => {
        refreshIcon.style.animation = '';
    }, 2000);
}

// Refresh transactions
function refreshTransactions() {
    fetch('api/transactions.php?limit=5')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateTransactionsDisplay(data.transactions);
            }
        })
        .catch(error => {
            console.error('Error refreshing transactions:', error);
        });
}

// Update transactions display
function updateTransactionsDisplay(transactions) {
    const transactionsList = document.querySelector('.transactions-list');
    
    if (transactions.length === 0) {
        transactionsList.innerHTML = `
            <div class="no-transactions">
                <i class="fas fa-receipt"></i>
                <p>No recent transactions</p>
            </div>
        `;
        return;
    }
    
    let html = '';
    transactions.forEach(transaction => {
        const statusClass = `status-${transaction.status}`;
        const formattedAmount = parseFloat(transaction.amount).toLocaleString('en-US', {minimumFractionDigits: 2});
        const formattedTime = formatTime(transaction.created_at);
        
        html += `
            <div class="transaction-item">
                <div class="transaction-icon">
                    <i class="fas fa-mobile-alt"></i>
                </div>
                <div class="transaction-details">
                    <div class="transaction-service">${transaction.service_type.charAt(0).toUpperCase() + transaction.service_type.slice(1)}</div>
                    <div class="transaction-number">${transaction.mobile_number}</div>
                    <div class="transaction-time">${formattedTime}</div>
                </div>
                <div class="transaction-amount">
                    <div class="amount">LKR ${formattedAmount}</div>
                    <div class="status ${statusClass}">${transaction.status.charAt(0).toUpperCase() + transaction.status.slice(1)}</div>
                </div>
            </div>
        `;
    });
    
    transactionsList.innerHTML = html;
}

// Format time
function formatTime(timestamp) {
    const date = new Date(timestamp);
    const now = new Date();
    const diff = now - date;
    
    if (diff < 60000) { // Less than 1 minute
        return 'Just now';
    } else if (diff < 3600000) { // Less than 1 hour
        const minutes = Math.floor(diff / 60000);
        return `${minutes}m ago`;
    } else if (diff < 86400000) { // Less than 1 day
        const hours = Math.floor(diff / 3600000);
        return `${hours}h ago`;
    } else {
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    }
}

// Show all transactions
function showAllTransactions() {
    window.location.href = 'transactions.php';
}

// Show profile
function showProfile() {
    window.location.href = 'profile.php';
}

// Load user data
function loadUserData() {
    fetch('api/user.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                currentUser = data.user;
                updateUserDisplay();
            }
        })
        .catch(error => {
            console.error('Error loading user data:', error);
        });
}

// Update user display
function updateUserDisplay() {
    if (currentUser) {
        const userNameElement = document.querySelector('.user-details h5');
        const userRoleElement = document.querySelector('.user-details small');
        
        if (userNameElement) {
            userNameElement.textContent = currentUser.full_name;
        }
        
        if (userRoleElement) {
            userRoleElement.textContent = currentUser.role.charAt(0).toUpperCase() + currentUser.role.slice(1);
        }
    }
}

// Show toast notification
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <div class="toast-content">
            <i class="fas fa-${getToastIcon(type)}"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(toast);
    
    // Show toast
    setTimeout(() => {
        toast.classList.add('show');
    }, 100);
    
    // Hide toast after 3 seconds
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => {
            toast.remove();
        }, 300);
    }, 3000);
}

// Get toast icon
function getToastIcon(type) {
    const icons = {
        success: 'check-circle',
        error: 'exclamation-circle',
        warning: 'exclamation-triangle',
        info: 'info-circle'
    };
    
    return icons[type] || 'info-circle';
}

// Update time
function updateTime() {
    const timeElement = document.querySelector('.time');
    if (timeElement) {
        const now = new Date();
        timeElement.textContent = now.toLocaleTimeString('en-US', { 
            hour: '2-digit', 
            minute: '2-digit',
            hour12: false 
        });
    }
}

// Handle touch start
function handleTouchStart(e) {
    this.touchStartX = e.touches[0].clientX;
    this.touchStartY = e.touches[0].clientY;
}

// Handle touch move
function handleTouchMove(e) {
    if (!this.touchStartX || !this.touchStartY) {
        return;
    }
    
    const touchEndX = e.touches[0].clientX;
    const touchEndY = e.touches[0].clientY;
    
    const diffX = this.touchStartX - touchEndX;
    const diffY = this.touchStartY - touchEndY;
    
    // Swipe left to open sidebar
    if (Math.abs(diffX) > Math.abs(diffY) && diffX > 50 && touchEndX < 50) {
        if (!sidebarOpen) {
            toggleSidebar();
        }
    }
    
    // Swipe right to close sidebar
    if (Math.abs(diffX) > Math.abs(diffY) && diffX < -50 && touchEndX > window.innerWidth - 50) {
        if (sidebarOpen) {
            toggleSidebar();
        }
    }
}

// Handle touch end
function handleTouchEnd(e) {
    this.touchStartX = null;
    this.touchStartY = null;
}

// API functions
async function makeApiCall(endpoint, data = {}) {
    try {
        const response = await fetch(`api/${endpoint}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        });
        
        return await response.json();
    } catch (error) {
        console.error('API call failed:', error);
        showToast('Network error. Please try again.', 'error');
        return { success: false, message: 'Network error' };
    }
}

// Service functions
async function processRecharge(serviceType, mobileNumber, amount, provider) {
    showLoading();
    
    try {
        const result = await makeApiCall('recharge.php', {
            service_type: serviceType,
            mobile_number: mobileNumber,
            amount: amount,
            provider: provider
        });
        
        hideLoading();
        
        if (result.success) {
            showToast('Recharge request submitted successfully!', 'success');
            refreshAllData();
        } else {
            showToast(result.message || 'Recharge failed. Please try again.', 'error');
        }
        
        return result;
    } catch (error) {
        hideLoading();
        showToast('An error occurred. Please try again.', 'error');
        return { success: false, message: 'An error occurred' };
    }
}

// Utility functions
function formatCurrency(amount) {
    return parseFloat(amount).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

function validateMobileNumber(number) {
    const mobileRegex = /^0[0-9]{9}$/;
    return mobileRegex.test(number);
}

function validateAmount(amount) {
    const numAmount = parseFloat(amount);
    return !isNaN(numAmount) && numAmount > 0 && numAmount <= 10000;
}

// Export functions for global use
window.toggleSidebar = toggleSidebar;
window.navigateToService = navigateToService;
window.showAllTransactions = showAllTransactions;
window.showProfile = showProfile;
window.processRecharge = processRecharge;
window.showToast = showToast;
