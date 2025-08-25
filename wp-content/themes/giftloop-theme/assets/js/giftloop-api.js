/**
 * GiftLoop API client for frontend interactions
 */

(function(window) {
    'use strict';

    // Base API configuration
    const API_BASE = window.giftloopData?.apiUrl || '/wp-json/giftloop/v1';
    const NONCE = window.giftloopData?.nonce || '';

    // Debug: Log the giftloopData configuration
    console.log('🔧 GiftLoop API Configuration:', {
        apiUrl: window.giftloopData?.apiUrl,
        nonce: window.giftloopData?.nonce ? 'Present' : 'Missing',
        isLoggedIn: window.giftloopData?.isLoggedIn,
        currentUser: window.giftloopData?.currentUser,
        fullData: window.giftloopData
    });

    /**
     * Generic API request function
     */
    async function apiRequest(endpoint, options = {}) {
        const url = `${API_BASE}${endpoint}`;
        const defaultOptions = {
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': NONCE
            },
            credentials: 'include'
        };

        const config = {
            ...defaultOptions,
            ...options,
            headers: {
                ...defaultOptions.headers,
                ...options.headers
            }
        };

        try {
            const response = await fetch(url, config);
            const responseText = await response.text();
            
            // Debug: Log the raw response for troubleshooting
            console.log('🔍 API Debug - URL:', url);
            console.log('🔍 API Debug - Status:', response.status);
            console.log('🔍 API Debug - Headers:', Object.fromEntries(response.headers.entries()));
            console.log('🔍 API Debug - Response (first 500 chars):', responseText.substring(0, 500));
            
            // Check if response is HTML (indicates plugin not activated)
            if (responseText.startsWith('<!DOCTYPE') || responseText.startsWith('<html')) {
                if (response.status === 404) {
                    throw new Error('GiftLoop plugins not activated. Please activate plugins first.');
                }
                throw new Error('サーバーから無効な応答が返されました。GiftLoopプラグインが有効化されていない可能性があります。');
            }
            
            let data;
            try {
                data = JSON.parse(responseText);
            } catch (parseError) {
                console.error('API response parse error:', parseError);
                console.error('Response text:', responseText);
                
                // Check if it's a WordPress error page
                if (responseText.includes('rest_no_route')) {
                    throw new Error('GiftLoopプラグインが有効化されていません。管理者画面でプラグインを有効化してください。');
                }
                
                throw new Error('サーバーから無効な応答が返されました。管理者に連絡してください。');
            }

            if (!response.ok) {
                // Handle specific error cases
                if (response.status === 404) {
                    throw new Error('GiftLoopプラグインが有効化されていません。');
                }
                throw new Error(data.message || data.code || `HTTP ${response.status}`);
            }

            return data;
        } catch (error) {
            console.error(`API request failed: ${endpoint}`, error);
            throw error;
        }
    }

    /**
     * Authentication API
     */
    const auth = {
        async login(username, password) {
            return apiRequest('/auth/login', {
                method: 'POST',
                body: JSON.stringify({
                    username,
                    password
                })
            });
        },

        async register(userData) {
            return apiRequest('/auth/register', {
                method: 'POST',
                body: JSON.stringify(userData)
            });
        },

        async logout() {
            return apiRequest('/auth/logout', {
                method: 'POST'
            });
        }
    };

    /**
     * User API
     */
    const user = {
        async getProfile() {
            return apiRequest('/user/profile');
        },

        async updateProfile(userData) {
            return apiRequest('/user/profile', {
                method: 'POST',
                body: JSON.stringify(userData)
            });
        }
    };

    /**
     * Tickets API
     */
    const tickets = {
        async getBalance() {
            return apiRequest('/tickets/balance');
        },

        async claimDaily() {
            return apiRequest('/tickets/claim-daily', {
                method: 'POST'
            });
        }
    };

    /**
     * Gifts API
     */
    const gifts = {
        async list(params = {}) {
            const query = new URLSearchParams(params).toString();
            return apiRequest(`/gifts${query ? '?' + query : ''}`);
        },

        async create(giftData) {
            return apiRequest('/gifts', {
                method: 'POST',
                body: JSON.stringify(giftData)
            });
        },

        async get(id) {
            return apiRequest(`/gifts/${id}`);
        },

        async receive(id) {
            return apiRequest(`/gifts/${id}/receive`, {
                method: 'POST'
            });
        },

        async decline(id) {
            return apiRequest(`/gifts/${id}/decline`, {
                method: 'POST'
            });
        },

        async regift(id) {
            return apiRequest(`/gifts/${id}/regift`, {
                method: 'POST'
            });
        }
    };

    /**
     * Company Gifts API
     */
    const companyGifts = {
        async list(params = {}) {
            const query = new URLSearchParams(params).toString();
            return apiRequest(`/company-gifts${query ? '?' + query : ''}`);
        },

        async getRandom() {
            return apiRequest('/company-gifts/random');
        },

        async claim(id) {
            return apiRequest(`/company-gifts/${id}/claim`, {
                method: 'POST'
            });
        }
    };

    /**
     * Notifications API
     */
    const notifications = {
        async list(params = {}) {
            const query = new URLSearchParams(params).toString();
            return apiRequest(`/notifications${query ? '?' + query : ''}`);
        },

        async markRead(id) {
            return apiRequest(`/notifications/${id}/read`, {
                method: 'POST'
            });
        },

        async getUnreadCount() {
            return apiRequest('/notifications/unread-count');
        }
    };

    /**
     * History API
     */
    const history = {
        async gifts(params = {}) {
            const query = new URLSearchParams(params).toString();
            return apiRequest(`/history/gifts${query ? '?' + query : ''}`);
        },

        async companyGifts(params = {}) {
            const query = new URLSearchParams(params).toString();
            return apiRequest(`/history/company-gifts${query ? '?' + query : ''}`);
        },

        async transactions(params = {}) {
            const query = new URLSearchParams(params).toString();
            return apiRequest(`/history/transactions${query ? '?' + query : ''}`);
        }
    };

    /**
     * Utility functions
     */
    const utils = {
        isLoggedIn() {
            return window.giftloopData?.isLoggedIn || false;
        },

        getCurrentUserId() {
            return window.giftloopData?.currentUser || 0;
        },

        formatCurrency(amount) {
            return new Intl.NumberFormat('ja-JP', {
                style: 'currency',
                currency: 'JPY'
            }).format(amount);
        },

        formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('ja-JP');
        },

        formatDateTime(dateString) {
            const date = new Date(dateString);
            return date.toLocaleString('ja-JP');
        }
    };

    /**
     * Error handling
     */
    const handleError = (error, context = '') => {
        console.error(`GiftLoop API Error${context ? ' (' + context + ')' : ''}:`, error);
        
        // Show user-friendly error message
        if (window.showNotification) {
            let message = 'エラーが発生しました';
            
            if (error.message) {
                if (error.message.includes('rate_limit')) {
                    message = 'リクエストが多すぎます。しばらく待ってからやり直してください。';
                } else if (error.message.includes('network')) {
                    message = 'ネットワークエラーが発生しました。接続を確認してください。';
                } else if (error.message.includes('unauthorized')) {
                    message = 'ログインが必要です。';
                } else {
                    message = error.message;
                }
            }
            
            window.showNotification(message, 'error');
        }
        
        return error;
    };

    /**
     * Public API object
     */
    const giftApi = {
        auth,
        user,
        tickets,
        gifts,
        companyGifts,
        notifications,
        history,
        utils,
        handleError,
        
        // Direct access to raw request function
        request: apiRequest
    };

    // Make API available globally
    window.giftApi = giftApi;

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            console.log('GiftLoop API initialized');
        });
    } else {
        console.log('GiftLoop API initialized');
    }

})(window);