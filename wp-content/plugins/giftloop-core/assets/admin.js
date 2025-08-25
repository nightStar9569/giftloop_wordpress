// GiftLoop Admin Dashboard JavaScript

document.addEventListener('DOMContentLoaded', function() {
    initializeAdminDashboard();
});

function initializeAdminDashboard() {
    // Initialize tooltips
    initTooltips();
    
    // Initialize data refresh
    initDataRefresh();
    
    // Initialize bulk actions
    initBulkActions();
    
    // Initialize modals
    initModals();
    
    // Initialize real-time updates
    initRealTimeUpdates();
}

function initTooltips() {
    // Add tooltips to stats and buttons
    const tooltipElements = document.querySelectorAll('[data-tooltip]');
    tooltipElements.forEach(element => {
        element.addEventListener('mouseenter', showTooltip);
        element.addEventListener('mouseleave', hideTooltip);
    });
}

function showTooltip(event) {
    const element = event.target;
    const tooltipText = element.getAttribute('data-tooltip');
    
    const tooltip = document.createElement('div');
    tooltip.className = 'giftloop-tooltip';
    tooltip.textContent = tooltipText;
    
    document.body.appendChild(tooltip);
    
    const rect = element.getBoundingClientRect();
    tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
    tooltip.style.top = rect.top - tooltip.offsetHeight - 10 + 'px';
    
    element.tooltip = tooltip;
}

function hideTooltip(event) {
    const element = event.target;
    if (element.tooltip) {
        element.tooltip.remove();
        element.tooltip = null;
    }
}

function initDataRefresh() {
    // Auto-refresh data every 5 minutes
    setInterval(refreshDashboardData, 300000);
    
    // Manual refresh button
    const refreshButton = document.getElementById('refreshData');
    if (refreshButton) {
        refreshButton.addEventListener('click', refreshDashboardData);
    }
}

async function refreshDashboardData() {
    const dashboardContainer = document.querySelector('.giftloop-dashboard');
    if (!dashboardContainer) return;
    
    try {
        dashboardContainer.classList.add('loading');
        
        const response = await fetch(ajaxurl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'giftloop_refresh_dashboard',
                nonce: giftloopAdmin.nonce
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            updateDashboardStats(data.data);
            showNotification('Dashboard data refreshed successfully', 'success');
        } else {
            showNotification('Failed to refresh dashboard data', 'error');
        }
    } catch (error) {
        showNotification('Error refreshing dashboard data', 'error');
        console.error('Dashboard refresh error:', error);
    } finally {
        dashboardContainer.classList.remove('loading');
    }
}

function updateDashboardStats(stats) {
    // Update stat cards
    Object.keys(stats).forEach(key => {
        const element = document.getElementById(key);
        if (element) {
            element.textContent = stats[key];
        }
    });
    
    // Update charts if they exist
    if (window.dashboardCharts) {
        Object.keys(window.dashboardCharts).forEach(chartKey => {
            const chart = window.dashboardCharts[chartKey];
            if (stats[chartKey + '_data']) {
                chart.data = stats[chartKey + '_data'];
                chart.update();
            }
        });
    }
}

function initBulkActions() {
    const bulkActionForm = document.querySelector('form[method="post"]');
    if (!bulkActionForm) return;
    
    const selectAllCheckbox = document.getElementById('cb-select-all');
    const itemCheckboxes = document.querySelectorAll('input[name="users[]"], input[name="gifts[]"]');
    
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            itemCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    }
    
    // Bulk action form submission
    bulkActionForm.addEventListener('submit', function(e) {
        const selectedAction = this.querySelector('select[name="bulk_action"]').value;
        const selectedItems = Array.from(itemCheckboxes).filter(cb => cb.checked);
        
        if (!selectedAction) {
            e.preventDefault();
            showNotification('Please select an action', 'warning');
            return;
        }
        
        if (selectedItems.length === 0) {
            e.preventDefault();
            showNotification('Please select items to perform bulk action', 'warning');
            return;
        }
        
        // Confirm destructive actions
        const destructiveActions = ['delete', 'reset_points', 'ban_user'];
        if (destructiveActions.includes(selectedAction)) {
            if (!confirm(`Are you sure you want to ${selectedAction.replace('_', ' ')} ${selectedItems.length} item(s)?`)) {
                e.preventDefault();
                return;
            }
        }
    });
}

function initModals() {
    // Initialize modal functionality
    const modals = document.querySelectorAll('.giftloop-modal');
    modals.forEach(modal => {
        const closeButton = modal.querySelector('.modal-close');
        if (closeButton) {
            closeButton.addEventListener('click', () => {
                modal.style.display = 'none';
            });
        }
        
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.style.display = 'none';
            }
        });
    });
}

function initRealTimeUpdates() {
    // Check for new notifications every 30 seconds
    setInterval(checkNewNotifications, 30000);
    
    // Check for urgent alerts every 60 seconds
    setInterval(checkUrgentAlerts, 60000);
}

async function checkNewNotifications() {
    try {
        const response = await fetch(ajaxurl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'giftloop_check_notifications',
                nonce: giftloopAdmin.nonce
            })
        });
        
        const data = await response.json();
        
        if (data.success && data.data.notifications.length > 0) {
            data.data.notifications.forEach(notification => {
                showNotification(notification.message, notification.type);
            });
        }
    } catch (error) {
        console.error('Failed to check notifications:', error);
    }
}

async function checkUrgentAlerts() {
    try {
        const response = await fetch(ajaxurl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'giftloop_check_alerts',
                nonce: giftloopAdmin.nonce
            })
        });
        
        const data = await response.json();
        
        if (data.success && data.data.alerts.length > 0) {
            data.data.alerts.forEach(alert => {
                showNotification(alert.message, 'error', 10000); // Show for 10 seconds
            });
        }
    } catch (error) {
        console.error('Failed to check alerts:', error);
    }
}

function showNotification(message, type = 'info', duration = 5000) {
    const notification = document.createElement('div');
    notification.className = `giftloop-notification ${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <strong>${type.charAt(0).toUpperCase() + type.slice(1)}</strong>
            <p>${message}</p>
        </div>
        <button class="notification-close">&times;</button>
    `;
    
    document.body.appendChild(notification);
    
    // Close button functionality
    const closeButton = notification.querySelector('.notification-close');
    closeButton.addEventListener('click', () => {
        notification.remove();
    });
    
    // Auto-remove after duration
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, duration);
}

// Analytics specific functions
function refreshAnalytics() {
    const dateRange = document.getElementById('analyticsDateRange').value;
    const analyticsContainer = document.querySelector('.analytics-grid');
    
    if (!analyticsContainer) return;
    
    analyticsContainer.classList.add('loading');
    
    fetch(ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'giftloop_refresh_analytics',
            date_range: dateRange,
            nonce: giftloopAdmin.nonce
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateAnalyticsDisplay(data.data);
            showNotification('Analytics refreshed', 'success');
        } else {
            showNotification('Failed to refresh analytics', 'error');
        }
    })
    .catch(error => {
        showNotification('Error refreshing analytics', 'error');
        console.error('Analytics refresh error:', error);
    })
    .finally(() => {
        analyticsContainer.classList.remove('loading');
    });
}

function updateAnalyticsDisplay(analytics) {
    // Update metrics
    Object.keys(analytics).forEach(key => {
        const element = document.getElementById(key);
        if (element) {
            if (key.includes('rate') || key.includes('percentage')) {
                element.textContent = analytics[key] + '%';
            } else if (key.includes('value') || key.includes('amount')) {
                element.textContent = '¥' + new Intl.NumberFormat().format(analytics[key]);
            } else {
                element.textContent = new Intl.NumberFormat().format(analytics[key]);
            }
        }
    });
}

// User management functions
function viewUserDetails(userId) {
    fetch(ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'giftloop_get_user_details',
            user_id: userId,
            nonce: giftloopAdmin.nonce
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showUserDetailsModal(data.data);
        } else {
            showNotification('Failed to load user details', 'error');
        }
    })
    .catch(error => {
        showNotification('Error loading user details', 'error');
        console.error('User details error:', error);
    });
}

function showUserDetailsModal(userData) {
    const modal = document.createElement('div');
    modal.className = 'giftloop-modal user-details-modal';
    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h3>User Details: ${userData.display_name}</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <div class="user-stats-grid">
                    <div class="user-stat">
                        <label>Points:</label>
                        <span>${userData.points}</span>
                    </div>
                    <div class="user-stat">
                        <label>Tickets:</label>
                        <span>${userData.tickets}</span>
                    </div>
                    <div class="user-stat">
                        <label>Gifts Sent:</label>
                        <span>${userData.gifts_sent}</span>
                    </div>
                    <div class="user-stat">
                        <label>Gifts Received:</label>
                        <span>${userData.gifts_received}</span>
                    </div>
                </div>
                <div class="user-activity">
                    <h4>Recent Activity</h4>
                    <div class="activity-list">
                        ${userData.recent_activity.map(activity => `
                            <div class="activity-item">
                                <span class="activity-type">${activity.type}</span>
                                <span class="activity-description">${activity.description}</span>
                                <span class="activity-date">${activity.date}</span>
                            </div>
                        `).join('')}
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="button" onclick="this.closest('.giftloop-modal').remove()">Close</button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    modal.style.display = 'flex';
    
    // Initialize modal close functionality
    const closeButton = modal.querySelector('.modal-close');
    closeButton.addEventListener('click', () => {
        modal.remove();
    });
    
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.remove();
        }
    });
}

// Gift management functions
function editGift(giftId) {
    window.location.href = `edit.php?post_type=gift&action=edit&post=${giftId}`;
}

function deleteGift(giftId) {
    if (!confirm('Are you sure you want to delete this gift?')) {
        return;
    }
    
    fetch(ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'giftloop_delete_gift',
            gift_id: giftId,
            nonce: giftloopAdmin.nonce
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Gift deleted successfully', 'success');
            location.reload();
        } else {
            showNotification('Failed to delete gift', 'error');
        }
    })
    .catch(error => {
        showNotification('Error deleting gift', 'error');
        console.error('Gift deletion error:', error);
    });
}

// Company gift functions
function viewGiftPerformance(giftId) {
    fetch(ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'giftloop_get_gift_performance',
            gift_id: giftId,
            nonce: giftloopAdmin.nonce
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showGiftPerformanceModal(data.data);
        } else {
            showNotification('Failed to load gift performance', 'error');
        }
    })
    .catch(error => {
        showNotification('Error loading gift performance', 'error');
        console.error('Gift performance error:', error);
    });
}

function showGiftPerformanceModal(performanceData) {
    const modal = document.createElement('div');
    modal.className = 'giftloop-modal gift-performance-modal';
    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h3>Gift Performance: ${performanceData.gift.title}</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <div class="performance-stats">
                    <div class="performance-stat">
                        <label>Total Entries:</label>
                        <span>${performanceData.total_entries}</span>
                    </div>
                    <div class="performance-stat">
                        <label>Total Wins:</label>
                        <span>${performanceData.total_wins}</span>
                    </div>
                    <div class="performance-stat">
                        <label>Win Rate:</label>
                        <span>${performanceData.win_rate}%</span>
                    </div>
                    <div class="performance-stat">
                        <label>Remaining:</label>
                        <span>${performanceData.gift.total_quantity - performanceData.gift.total_claimed}</span>
                    </div>
                </div>
                <div class="performance-chart">
                    <canvas id="performanceChart"></canvas>
                </div>
            </div>
            <div class="modal-footer">
                <button class="button" onclick="this.closest('.giftloop-modal').remove()">Close</button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    modal.style.display = 'flex';
    
    // Initialize chart
    const ctx = modal.querySelector('#performanceChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: performanceData.daily_stats.map(stat => stat.date),
            datasets: [{
                label: 'Entries',
                data: performanceData.daily_stats.map(stat => stat.entries),
                borderColor: '#e91e63',
                backgroundColor: 'rgba(233, 30, 99, 0.1)'
            }, {
                label: 'Wins',
                data: performanceData.daily_stats.map(stat => stat.wins),
                borderColor: '#43e97b',
                backgroundColor: 'rgba(67, 233, 123, 0.1)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
    
    // Initialize modal close functionality
    const closeButton = modal.querySelector('.modal-close');
    closeButton.addEventListener('click', () => {
        modal.remove();
    });
    
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.remove();
        }
    });
}

function editCompanyGift(giftId) {
    window.location.href = `edit.php?post_type=company_gift&action=edit&post=${giftId}`;
}

// Export functions for global use
window.giftloopAdmin = {
    refreshAnalytics,
    viewUserDetails,
    editGift,
    deleteGift,
    viewGiftPerformance,
    editCompanyGift,
    showNotification
};
