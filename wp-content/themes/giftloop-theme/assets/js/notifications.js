/**
 * GiftLoop Notification System
 * Handles displaying and managing notifications
 */

(function(window) {
    'use strict';

    let notificationContainer;
    let notifications = [];
    let pollInterval;
    
    const NOTIFICATION_TIMEOUT = 5000; // 5 seconds
    const POLL_INTERVAL = 30000; // 30 seconds

    /**
     * Initialize notification system
     */
    function initNotifications() {
        createNotificationContainer();
        
        // Start polling for new notifications if user is logged in
        if (window.giftApi?.utils?.isLoggedIn()) {
            startNotificationPolling();
        }
    }

    /**
     * Create notification container
     */
    function createNotificationContainer() {
        if (notificationContainer) return;
        
        notificationContainer = document.createElement('div');
        notificationContainer.className = 'notification-container';
        notificationContainer.setAttribute('aria-live', 'polite');
        notificationContainer.setAttribute('aria-label', '通知');
        document.body.appendChild(notificationContainer);
    }

    /**
     * Show notification
     */
    function showNotification(message, type = 'info', options = {}) {
        const notification = createNotificationElement(message, type, options);
        notificationContainer.appendChild(notification);
        
        // Trigger animation
        setTimeout(() => {
            notification.classList.add('show');
        }, 10);
        
        // Auto-remove after timeout
        const timeout = options.timeout !== undefined ? options.timeout : NOTIFICATION_TIMEOUT;
        if (timeout > 0) {
            setTimeout(() => {
                removeNotification(notification);
            }, timeout);
        }
        
        // Add to notifications array
        notifications.push({
            element: notification,
            id: options.id || Date.now(),
            type,
            message
        });
        
        // Limit number of visible notifications
        if (notifications.length > 5) {
            removeNotification(notifications[0].element);
        }
        
        return notification;
    }

    /**
     * Create notification element
     */
    function createNotificationElement(message, type, options) {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        
        // Add icon based on type
        const iconMap = {
            success: 'fas fa-check-circle',
            error: 'fas fa-exclamation-circle',
            warning: 'fas fa-exclamation-triangle',
            info: 'fas fa-info-circle',
            gift: 'fas fa-gift',
            lottery: 'fas fa-dice',
            points: 'fas fa-coins',
            tickets: 'fas fa-ticket-alt'
        };
        
        const icon = iconMap[type] || iconMap.info;
        
        // Create notification content
        const content = `
            <div class="notification-content">
                <div class="notification-icon">
                    <i class="${icon}"></i>
                </div>
                <div class="notification-body">
                    <div class="notification-message">${escapeHtml(message)}</div>
                    ${options.actions ? createActionButtons(options.actions) : ''}
                </div>
                <button class="notification-close" aria-label="閉じる">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            ${options.timeout !== 0 ? '<div class="notification-progress"></div>' : ''}
        `;
        
        notification.innerHTML = content;
        
        // Add close functionality
        const closeBtn = notification.querySelector('.notification-close');
        closeBtn.addEventListener('click', () => removeNotification(notification));
        
        // Add action functionality
        if (options.actions) {
            options.actions.forEach((action, index) => {
                const btn = notification.querySelector(`.notification-action[data-index="${index}"]`);
                if (btn && action.callback) {
                    btn.addEventListener('click', (e) => {
                        e.preventDefault();
                        action.callback();
                        if (action.closeOnClick !== false) {
                            removeNotification(notification);
                        }
                    });
                }
            });
        }
        
        return notification;
    }

    /**
     * Create action buttons
     */
    function createActionButtons(actions) {
        return `
            <div class="notification-actions">
                ${actions.map((action, index) => `
                    <button class="notification-action" data-index="${index}">
                        ${action.icon ? `<i class="${action.icon}"></i>` : ''}
                        ${escapeHtml(action.text)}
                    </button>
                `).join('')}
            </div>
        `;
    }

    /**
     * Remove notification
     */
    function removeNotification(notification) {
        if (!notification || !notification.parentNode) return;
        
        notification.classList.add('removing');
        
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
            
            // Remove from notifications array
            notifications = notifications.filter(n => n.element !== notification);
        }, 300);
    }

    /**
     * Clear all notifications
     */
    function clearAllNotifications() {
        notifications.forEach(n => removeNotification(n.element));
    }

    /**
     * Start polling for notifications
     */
    function startNotificationPolling() {
        if (pollInterval) return;
        
        pollInterval = setInterval(async () => {
            try {
                if (window.giftApi?.notifications?.list) {
                    console.log('🔔 Polling for notifications...');
                    const result = await window.giftApi.notifications.list({ limit: 5, unread: true });
                    console.log('🔔 Notifications result:', result);
                    if (result.notifications && result.notifications.length > 0) {
                        result.notifications.forEach(displayServerNotification);
                    }
                } else {
                    console.log('🔔 GiftLoop API not available yet');
                }
            } catch (error) {
                console.error('🔔 Notification polling error:', error);
                console.error('🔔 Error details:', {
                    message: error.message,
                    stack: error.stack,
                    name: error.name
                });
                
                // Check if it's a 404 error (endpoints not available)
                if (error.message && error.message.includes('404')) {
                    console.warn('GiftLoop plugins not activated yet - notifications disabled');
                    stopNotificationPolling();
                    return;
                }
                console.warn('Failed to poll notifications:', error);
            }
        }, POLL_INTERVAL);
    }

    /**
     * Stop polling for notifications
     */
    function stopNotificationPolling() {
        if (pollInterval) {
            clearInterval(pollInterval);
            pollInterval = null;
        }
    }

    /**
     * Display server notification
     */
    function displayServerNotification(notification) {
        // Check if already displayed
        const existing = notifications.find(n => n.id === notification.id);
        if (existing) return;
        
        const type = getNotificationType(notification.type);
        const actions = [];
        
        // Add actions based on notification type
        if (notification.type === 'gift_received') {
            actions.push({
                text: '確認',
                icon: 'fas fa-eye',
                callback: () => window.location.href = '/mypage?tab=gifts'
            });
        } else if (notification.type === 'company_gift_won') {
            actions.push({
                text: '確認',
                icon: 'fas fa-eye',
                callback: () => window.location.href = '/mypage?tab=company-gifts'
            });
        }
        
        showNotification(notification.message, type, {
            id: notification.id,
            actions,
            timeout: 8000 // Longer timeout for server notifications
        });
        
        // Mark as read
        if (window.giftApi?.notifications?.markRead) {
            window.giftApi.notifications.markRead(notification.id).catch(console.warn);
        }
    }

    /**
     * Get notification type for styling
     */
    function getNotificationType(serverType) {
        const typeMap = {
            gift_received: 'gift',
            gift_sent: 'success',
            gift_declined: 'warning',
            company_gift_won: 'lottery',
            daily_ticket: 'tickets',
            points_earned: 'points',
            welcome: 'success'
        };
        
        return typeMap[serverType] || 'info';
    }

    /**
     * Escape HTML to prevent XSS
     */
    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, m => map[m]);
    }

    /**
     * Public API
     */
    const notificationAPI = {
        show: showNotification,
        remove: removeNotification,
        clear: clearAllNotifications,
        startPolling: startNotificationPolling,
        stopPolling: stopNotificationPolling,
        
        // Convenience methods
        success: (message, options) => showNotification(message, 'success', options),
        error: (message, options) => showNotification(message, 'error', options),
        warning: (message, options) => showNotification(message, 'warning', options),
        info: (message, options) => showNotification(message, 'info', options),
        gift: (message, options) => showNotification(message, 'gift', options),
        lottery: (message, options) => showNotification(message, 'lottery', options),
        points: (message, options) => showNotification(message, 'points', options),
        tickets: (message, options) => showNotification(message, 'tickets', options)
    };

    // Make notification API available globally
    window.showNotification = showNotification;
    window.giftNotifications = notificationAPI;

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initNotifications);
    } else {
        initNotifications();
    }

})(window);