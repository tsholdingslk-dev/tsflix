// Receipt Modal Component for SamDTHPay
// This file provides a reusable receipt modal for all service pages

// CSS Styles for Receipt Modal
const receiptModalCSS = `
    <style>
        .transaction-actions {
            display: flex;
            gap: 5px;
        }
        
        .btn-view-bill {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
        }
        
        .btn-view-bill:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(102, 126, 234, 0.4);
        }
        
        .btn-view-bill i {
            font-size: 10px;
        }
        
        .receipt-details {
            font-family: 'Courier New', monospace;
        }
        
        .receipt-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        
        .receipt-row:last-child {
            border-bottom: none;
        }
        
        .receipt-label {
            font-weight: bold;
            color: #333;
            min-width: 120px;
        }
        
        .receipt-value {
            color: #666;
            text-align: right;
        }
        
        .modal-header {
            border-bottom: none;
        }
        
        .modal-footer {
            border-top: none;
        }
        
        .banner-area {
            text-align: center;
            margin: 10px 0;
        }
        
        .banner-area img {
            max-width: 100%;
            height: auto;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.3s ease;
        }
        
        .banner-area img:hover {
            transform: scale(1.02);
        }
        
        .header-banner {
            margin-bottom: 0;
        }
        
        .footer-banner {
            margin-top: 0;
        }
        
        .promotional-banner {
            border-top: 1px solid #eee;
            padding-top: 15px;
        }
    </style>
`;

// HTML Template for Receipt Modal
const receiptModalHTML = `
    <!-- Receipt Modal -->
    <div class="modal fade" id="receiptModal" tabindex="-1" aria-labelledby="receiptModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <!-- Header Banner Area -->
                <div id="headerBannerArea" class="banner-area header-banner"></div>
                
                <div class="modal-header" style="background: linear-gradient(135deg, #6f42c1, #e83e8c); color: white;">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-file-invoice me-2"></i>
                        <h5 class="modal-title" id="receiptModalLabel">SamDTHPay Official Bill Receipt</h5>
                    </div>
                    <div class="text-end">
                        <small id="receiptDateTime"></small>
                    </div>
                </div>
                <div class="modal-body">
                    <div class="receipt-details">
                        <div class="receipt-row">
                            <span class="receipt-label">Reference:</span>
                            <span class="receipt-value" id="receiptReference"></span>
                        </div>
                        <div class="receipt-row">
                            <span class="receipt-label">Service:</span>
                            <span class="receipt-value" id="receiptService"></span>
                        </div>
                        <div class="receipt-row">
                            <span class="receipt-label">Account No:</span>
                            <span class="receipt-value" id="receiptAccount"></span>
                        </div>
                        <div class="receipt-row">
                            <span class="receipt-label">Status:</span>
                            <span class="receipt-value">
                                <span class="badge bg-success" id="receiptStatus">SUCCESS</span>
                            </span>
                        </div>
                        <div class="receipt-row">
                            <span class="receipt-label">Status Code:</span>
                            <span class="receipt-value" id="receiptStatusCode">N/A</span>
                        </div>
                        <div class="receipt-row">
                            <span class="receipt-label">Description:</span>
                            <span class="receipt-value" id="receiptDescription">N/A</span>
                        </div>
                        <div class="receipt-row">
                            <span class="receipt-label">Amount:</span>
                            <span class="receipt-value">
                                <span class="badge bg-success" id="receiptAmount">LKR 0.00</span>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Promotional Banner Area -->
                    <div id="promotionalBannerArea" class="banner-area promotional-banner mt-3"></div>
                </div>
                <div class="modal-footer" style="background-color: #f8f9fa;">
                    <!-- Footer Banner Area -->
                    <div id="footerBannerArea" class="banner-area footer-banner mb-3"></div>
                    
                    <div class="text-center w-100">
                        <p class="mb-2"><strong>If you need help, contact support from your dashboard.</strong></p>
                        <p class="mb-2 small text-muted">This Application Owned By Sampictures, Vizhiththirai, VizhiththiraiNews, TsFlix Srilankan Cinema Ott, Rym Movies, Malayaga Uthayam. Thanks For Supporting Us.</p>
                        <a href="https://vizhiththirainews.com" target="_blank" class="btn btn-link btn-sm">More Details Visit vizhiththirainews.com</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
`;

// Function to add receipt modal to a page
function addReceiptModal() {
    // Add CSS to head
    if (!document.getElementById('receipt-modal-css')) {
        const style = document.createElement('style');
        style.id = 'receipt-modal-css';
        style.innerHTML = receiptModalCSS;
        document.head.appendChild(style);
    }
    
    // Add modal HTML to body
    if (!document.getElementById('receiptModal')) {
        document.body.insertAdjacentHTML('beforeend', receiptModalHTML);
    }
}

// Function to show receipt modal with transaction data
function showReceiptModal(transaction, serviceName = 'Service') {
    // Ensure modal exists
    addReceiptModal();
    
    // Load banners and populate modal
    loadBanners().then(() => {
        // Populate modal with transaction data
        document.getElementById('receiptReference').textContent = transaction.api_reference || transaction.merchant_ref || 'N/A';
        document.getElementById('receiptService').textContent = serviceName;
        document.getElementById('receiptAccount').textContent = transaction.mobile_number || transaction.account_number || 'N/A';
        document.getElementById('receiptStatus').textContent = transaction.status.toUpperCase();
        document.getElementById('receiptStatusCode').textContent = 'N/A';
        document.getElementById('receiptDescription').textContent = transaction.status_message || 'N/A';
        document.getElementById('receiptAmount').textContent = 'LKR ' + parseFloat(transaction.amount).toFixed(2);
        document.getElementById('receiptDateTime').textContent = new Date(transaction.created_at).toLocaleString();
        
        // Update status badge color
        const statusBadge = document.getElementById('receiptStatus');
        statusBadge.className = 'badge';
        if (transaction.status.toLowerCase() === 'success') {
            statusBadge.classList.add('bg-success');
        } else if (transaction.status.toLowerCase() === 'failed') {
            statusBadge.classList.add('bg-danger');
        } else {
            statusBadge.classList.add('bg-warning');
        }
        
        // Show modal
        const modal = new bootstrap.Modal(document.getElementById('receiptModal'));
        modal.show();
    });
}

// Function to add View Bill button to transaction items
function addViewBillButtons(serviceName = 'Service') {
    // Add View Bill buttons to all transaction items
    document.querySelectorAll('.transaction-item').forEach(item => {
        if (!item.querySelector('.btn-view-bill')) {
            const actionsDiv = item.querySelector('.transaction-amount');
            if (actionsDiv) {
                const viewBillBtn = document.createElement('div');
                viewBillBtn.className = 'transaction-actions';
                viewBillBtn.innerHTML = `
                    <button class="btn-view-bill" onclick="showReceiptModal(${JSON.stringify(getTransactionData(item))}, '${serviceName}')">
                        <i class="fas fa-file-invoice"></i> View Bill
                    </button>
                `;
                actionsDiv.appendChild(viewBillBtn);
            }
        }
    });
}

// Function to extract transaction data from DOM element
function getTransactionData(transactionElement) {
    const service = transactionElement.querySelector('.transaction-service')?.textContent || '';
    const time = transactionElement.querySelector('.transaction-time')?.textContent || '';
    const ref = transactionElement.querySelector('.transaction-ref')?.textContent?.replace('Ref: ', '') || '';
    const amount = transactionElement.querySelector('.amount')?.textContent?.replace('LKR ', '') || '0';
    const status = transactionElement.querySelector('.status')?.textContent?.toLowerCase() || 'unknown';
    
    return {
        service_type: service,
        created_at: new Date().toISOString(), // Fallback to current time
        api_reference: ref,
        merchant_ref: ref,
        mobile_number: 'N/A',
        account_number: 'N/A',
        amount: parseFloat(amount),
        status: status,
        status_message: 'N/A'
    };
}

// Function to load banners from server
async function loadBanners() {
    try {
        const response = await fetch('../api/get-banners.php');
        const banners = await response.json();
        
        // Clear existing banners
        document.getElementById('headerBannerArea').innerHTML = '';
        document.getElementById('promotionalBannerArea').innerHTML = '';
        document.getElementById('footerBannerArea').innerHTML = '';
        
        // Display banners based on type
        banners.forEach(banner => {
            if (banner.is_active == 1) {
                const bannerHTML = `
                    <div class="banner-item">
                        ${banner.banner_link ? 
                            `<a href="${banner.banner_link}" target="_blank" rel="noopener">` : 
                            ''
                        }
                        <img src="../${banner.banner_image}" 
                             alt="${banner.banner_title}" 
                             title="${banner.banner_title}">
                        ${banner.banner_link ? '</a>' : ''}
                    </div>
                `;
                
                if (banner.banner_type === 'header') {
                    document.getElementById('headerBannerArea').innerHTML = bannerHTML;
                } else if (banner.banner_type === 'promotional') {
                    document.getElementById('promotionalBannerArea').innerHTML = bannerHTML;
                } else if (banner.banner_type === 'footer') {
                    document.getElementById('footerBannerArea').innerHTML = bannerHTML;
                }
            }
        });
    } catch (error) {
        console.log('Could not load banners:', error);
    }
}

// Auto-initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    addReceiptModal();
});
