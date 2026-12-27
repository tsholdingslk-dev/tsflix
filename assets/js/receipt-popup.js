/**
 * Receipt Popup System
 * Handles success and error popups for transactions
 */

class ReceiptPopup {
    constructor() {
        this.init();
    }

    init() {
        // Create popup containers if they don't exist
        this.createPopupContainers();
        
        // Bind close events
        this.bindEvents();
    }

    createPopupContainers() {
        // Create receipt popup container
        if (!document.getElementById('receipt-popup-container')) {
            const receiptContainer = document.createElement('div');
            receiptContainer.id = 'receipt-popup-container';
            receiptContainer.className = 'receipt-overlay';
            receiptContainer.innerHTML = `
                <div class="receipt-popup">
                    <div class="receipt-header">
                        <button class="receipt-close" onclick="receiptPopup.close()">&times;</button>
                        <div class="receipt-logo">
                            <i class="fas fa-receipt"></i>
                        </div>
                        <h3 class="receipt-title">SamDTHPay</h3>
                        <p class="receipt-subtitle">Official Bill Receipt</p>
                        <div class="receipt-date" id="receipt-date"></div>
                    </div>
                    <div class="receipt-body">
                        <h4 class="receipt-section-title">Payment Details</h4>
                        <div class="receipt-details">
                            <div class="receipt-row">
                                <span class="receipt-label">Reference:</span>
                                <span class="receipt-value" id="receipt-reference"></span>
                            </div>
                            <div class="receipt-row">
                                <span class="receipt-label">Service:</span>
                                <span class="receipt-value" id="receipt-service"></span>
                            </div>
                            <div class="receipt-row">
                                <span class="receipt-label">Account No:</span>
                                <span class="receipt-value" id="receipt-account"></span>
                            </div>
                            <div class="receipt-row">
                                <span class="receipt-label">Status:</span>
                                <span class="receipt-status" id="receipt-status"></span>
                            </div>
                            <div class="receipt-row">
                                <span class="receipt-label">Status Code:</span>
                                <span class="receipt-value" id="receipt-status-code"></span>
                            </div>
                            <div class="receipt-row">
                                <span class="receipt-label">Description:</span>
                                <span class="receipt-value" id="receipt-description"></span>
                            </div>
                            <div class="receipt-row">
                                <span class="receipt-label">Amount:</span>
                                <span class="receipt-amount" id="receipt-amount"></span>
                            </div>
                        </div>
                        <div class="receipt-api-response" id="receipt-api-response" style="display: none;">
                            <h5>API Response:</h5>
                            <pre id="receipt-api-raw"></pre>
                        </div>
                        <div class="receipt-support">
                            If you need help, contact support from your dashboard.
                        </div>
                        <div class="receipt-footer">
                            <p>This Application Owned By Sampictures, Vizhiththirai,</p>
                            <p>VizhiththiraiNews, TsFlix Srilankan Cinema Ott,</p>
                            <p>Rym Movies, Malayaga Uthayam. Thanks For Supporting Us.</p>
                            <p>More Details Visit <a href="https://vizhiththirainews.com/" target="_blank">vizhiththirainews.com</a></p>
                            <p><strong>All Rights Reserved By Sam</strong></p>
                        </div>
                        <div class="receipt-actions">
                            <button class="receipt-btn receipt-btn-primary" onclick="receiptPopup.printReceipt()">
                                <i class="fas fa-print"></i> Print Receipt
                            </button>
                            <button class="receipt-btn receipt-btn-secondary" onclick="receiptPopup.close()">
                                <i class="fas fa-times"></i> Close
                            </button>
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(receiptContainer);
        }

        // Create error popup container
        if (!document.getElementById('error-popup-container')) {
            const errorContainer = document.createElement('div');
            errorContainer.id = 'error-popup-container';
            errorContainer.className = 'receipt-overlay';
            errorContainer.innerHTML = `
                <div class="error-popup">
                    <div class="error-header">
                        <button class="receipt-close" onclick="receiptPopup.closeError()">&times;</button>
                        <div class="error-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <h3 class="error-title">Transaction Failed</h3>
                    </div>
                    <div class="error-body">
                        <div class="error-message" id="error-message">Transaction failed</div>
                        <div class="error-details" id="error-details">Please try again later</div>
                        <button class="receipt-btn receipt-btn-primary" onclick="receiptPopup.closeError()">
                            <i class="fas fa-times"></i> Close
                        </button>
                    </div>
                </div>
            `;
            document.body.appendChild(errorContainer);
        }
    }

    bindEvents() {
        // Close on overlay click
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('receipt-overlay')) {
                this.close();
                this.closeError();
            }
        });

        // Close on Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.close();
                this.closeError();
            }
        });
    }

    showReceipt(transactionData) {
        const container = document.getElementById('receipt-popup-container');
        const popup = container.querySelector('.receipt-popup');
        
        // Fill in the basic data
        document.getElementById('receipt-date').textContent = this.formatDateTime(transactionData.date || new Date());
        document.getElementById('receipt-reference').textContent = transactionData.reference || 'N/A';
        document.getElementById('receipt-service').textContent = transactionData.service || 'N/A';
        document.getElementById('receipt-account').textContent = transactionData.account || 'N/A';
        document.getElementById('receipt-amount').textContent = `LKR ${this.formatAmount(transactionData.amount || 0)}`;
        
        // Fill in API response data
        document.getElementById('receipt-status').textContent = transactionData.status || 'N/A';
        document.getElementById('receipt-status-code').textContent = transactionData.status_code || 'N/A';
        document.getElementById('receipt-description').textContent = transactionData.description || transactionData.status_message || 'N/A';
        
        // Set status styling
        const statusElement = document.getElementById('receipt-status');
        statusElement.className = 'receipt-status ' + (transactionData.status || 'success').toLowerCase();
        
        // Show API response if available
        if (transactionData.api_response) {
            document.getElementById('receipt-api-raw').textContent = JSON.stringify(transactionData.api_response, null, 2);
            document.getElementById('receipt-api-response').style.display = 'block';
        } else {
            document.getElementById('receipt-api-response').style.display = 'none';
        }
        
        // Show popup with animation
        container.classList.add('show');
        popup.classList.add('print-animation');
        
        // Auto close after 10 seconds if not interacted with
        setTimeout(() => {
            if (container.classList.contains('show')) {
                this.close();
            }
        }, 10000);
    }

    showError(errorMessage, errorDetails = '') {
        const container = document.getElementById('error-popup-container');
        const popup = container.querySelector('.error-popup');
        
        // Fill in the error data
        document.getElementById('error-message').textContent = errorMessage || 'Transaction failed';
        document.getElementById('error-details').textContent = errorDetails || 'Please try again later';
        
        // Show popup
        container.classList.add('show');
        popup.classList.add('show');
        
        // Auto close after 8 seconds
        setTimeout(() => {
            if (container.classList.contains('show')) {
                this.closeError();
            }
        }, 8000);
    }

    close() {
        const container = document.getElementById('receipt-popup-container');
        const popup = container.querySelector('.receipt-popup');
        
        container.classList.remove('show');
        popup.classList.remove('print-animation');
    }

    closeError() {
        const container = document.getElementById('error-popup-container');
        const popup = container.querySelector('.error-popup');
        
        container.classList.remove('show');
        popup.classList.remove('show');
    }

    printReceipt() {
        const popup = document.querySelector('.receipt-popup');
        const printWindow = window.open('', '_blank');
        
        printWindow.document.write(`
            <html>
                <head>
                    <title>Receipt - ${document.getElementById('receipt-reference').textContent}</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        .receipt { max-width: 400px; margin: 0 auto; }
                        .header { text-align: center; background: #667eea; color: white; padding: 20px; border-radius: 10px; }
                        .details { background: #f8f9fa; padding: 20px; margin: 20px 0; border-radius: 10px; }
                        .row { display: flex; justify-content: space-between; margin-bottom: 10px; }
                        .footer { text-align: center; font-size: 12px; color: #666; }
                        @media print { body { margin: 0; } }
                    </style>
                </head>
                <body>
                    <div class="receipt">
                        <div class="header">
                            <h2>SamDTHPay</h2>
                            <p>Official Bill Receipt</p>
                            <p>${document.getElementById('receipt-date').textContent}</p>
                        </div>
                        <div class="details">
                            <div class="row"><span>Reference:</span><span>${document.getElementById('receipt-reference').textContent}</span></div>
                            <div class="row"><span>Service:</span><span>${document.getElementById('receipt-service').textContent}</span></div>
                            <div class="row"><span>Account No:</span><span>${document.getElementById('receipt-account').textContent}</span></div>
                            <div class="row"><span>Status:</span><span>${document.getElementById('receipt-status').textContent}</span></div>
                            <div class="row"><span>Amount:</span><span>${document.getElementById('receipt-amount').textContent}</span></div>
                        </div>
                        <div class="footer">
                            <p>This Application Owned By Sampictures, Vizhiththirai</p>
                            <p>All Rights Reserved By Sam</p>
                        </div>
                    </div>
                </body>
            </html>
        `);
        
        printWindow.document.close();
        printWindow.print();
    }

    formatDateTime(date) {
        const d = new Date(date);
        return d.toLocaleString('en-US', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false
        }).replace(/(\d+)\/(\d+)\/(\d+),?\s*(.+)/, '$3-$1-$2 $4');
    }

    formatAmount(amount) {
        return parseFloat(amount).toFixed(2);
    }
}

// Initialize the receipt popup system
const receiptPopup = new ReceiptPopup();

// Make it globally available
window.receiptPopup = receiptPopup;
