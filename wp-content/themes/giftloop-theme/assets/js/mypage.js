// My Page functionality
document.addEventListener('DOMContentLoaded', async function() {
    // Verify session with WordPress REST API
    try {
        const response = await fetch('/wp-json/giftloop/v1/user/profile', {
            method: 'GET',
            credentials: 'include'
        });
        
        if (response.ok) {
            const userData = await response.json();
            localStorage.setItem('userData', JSON.stringify(userData));
            localStorage.setItem('isLoggedIn', 'true');
        } else {
            // Session expired or not logged in
            localStorage.removeItem('userData');
            localStorage.removeItem('isLoggedIn');
            localStorage.removeItem('rememberMe');
            window.location.href = window.AUTH_URL || '/auth';
            return;
        }
    } catch (_) {
        // Fallback to localStorage if backend is unreachable
        const isLoggedIn = localStorage.getItem('isLoggedIn');
        if (isLoggedIn !== 'true') {
            window.location.href = window.AUTH_URL || '/auth';
            return;
        }
    }

    // Show user menu and hide login button (only if not already done by App.js)
    const userMenu = document.querySelector('.user-menu');
    const loginBtn = document.getElementById('login-btn');
    if (userMenu && userMenu.style.display === 'none') {
        userMenu.style.display = 'block';
    }
    if (loginBtn && loginBtn.style.display !== 'none') {
        loginBtn.style.display = 'none';
    }

    // Load user data
    try {
        const response = await fetch('/wp-json/giftloop/v1/user/profile', {
            method: 'GET',
            credentials: 'include'
        });
        
        if (response.ok) {
            const userData = await response.json();
            localStorage.setItem('userData', JSON.stringify(userData));
        }
    } catch(_) {}
    loadUserData();
    updateNavAvatarFromStorage();
    
    // Initialize tabs
    initializeTabs();
    
    // Initialize user menu (only if not already done by App.js)
    initializeUserMenu();
    
    // Load gift history
    loadGiftHistory();
    
    // Initialize forms
    initializeForms();
    
    // Initialize logout (ensure it works even if App.js already set it up)
    initializeLogout();
});

// Load and display user data
function loadUserData() {
    const userData = JSON.parse(localStorage.getItem('userData') || '{}');
    
    // Update profile information
    const profileName = document.querySelector('.profile-name');
    const profileEmail = document.querySelector('.profile-email');
    const profileAvatar = document.querySelector('.profile-avatar');
    const userName = document.querySelector('.user-name');
    
    if (profileName) {
        profileName.textContent = `${userData.first_name || 'ユーザー'} ${userData.last_name || '名'}`;
    }
    
    if (profileEmail) {
        profileEmail.textContent = userData.email || 'user@example.com';
    }
    if (profileAvatar) {
        const url = normalizeImageUrl(userData.avatar_url);
        if (url) {
            profileAvatar.innerHTML = `<img src="${url}" alt="avatar" style="width:80px;height:80px;border-radius:50%;object-fit:cover" />`;
        } else {
            profileAvatar.innerHTML = `<i class="fas fa-user-circle"></i>`;
        }
    }
    
    if (userName) {
        userName.textContent = userData.first_name || 'ユーザー';
    }
    
    // Update statistics
    const pointsElement = document.getElementById('points');
    const giftsReceivedElement = document.getElementById('gifts-received');
    const giftsSentElement = document.getElementById('gifts-sent');
    const corpGiftsReceivedElement = document.getElementById('corp-gifts-received');

    // Determine points by authority (membership)
    const level = (userData.membershipLevel || 'basic').toLowerCase();
    const levelPoints = level === 'business' ? 1500 : level === 'premium' ? 1000 : 500;
    userData.points = levelPoints;
    localStorage.setItem('userData', JSON.stringify(userData));
    
    if (pointsElement) {
        pointsElement.textContent = levelPoints.toLocaleString();
    }
    
    if (giftsReceivedElement) {
        giftsReceivedElement.textContent = userData.giftsReceived || 0;
    }
    
    if (giftsSentElement) {
        giftsSentElement.textContent = userData.giftsSent || 0;
    }

    if (corpGiftsReceivedElement) {
        corpGiftsReceivedElement.textContent = userData.corporateGiftsReceived || 0;
    }
    
    // Update membership level badge
    const membershipBadge = document.querySelector('.membership-badge span');
    const levelText = {
        'basic': 'ベーシック会員',
        'premium': 'プレミアム会員',
        'business': 'ビジネス会員'
    };
    if (membershipBadge) {
        membershipBadge.textContent = levelText[level] || 'ベーシック会員';
    }

    // Update current plan card in membership tab
    const currentPlanNameEl = document.querySelector('.plan-card.current .plan-header h3');
    const currentPlanPriceEl = document.querySelector('.plan-card.current .plan-header .plan-price');
    if (currentPlanNameEl) currentPlanNameEl.textContent = (level === 'premium' ? 'プレミアム' : level === 'business' ? 'ビジネス' : 'ベーシック');
    if (currentPlanPriceEl) {
        const priceDisplay = (level === 'premium' || level === 'business') ? `¥<span>/月</span>` : '¥0<span>/月</span>';
        currentPlanPriceEl.innerHTML = priceDisplay;
    }
    // Update current plan features list
    const currentPlanFeaturesEl = document.querySelector('.plan-card.current .plan-features');
    if (currentPlanFeaturesEl) {
        const featuresByLevel = {
            basic: [
                { text: '基本的な贈り物機能', ok: true },
                { text: '月5回の受け取り権利', ok: true },
                { text: '標準的な商品選択', ok: true },
                { text: 'スーパープレゼント対象外', ok: false }
            ],
            premium: [
                { text: '全ての贈り物機能', ok: true },
                { text: '無制限の受け取り権利', ok: true },
                { text: '高級商品選択', ok: true },
                { text: 'スーパープレゼント対象', ok: true }
            ],
            business: [
                { text: '全ての機能', ok: true },
                { text: '優先サポート', ok: true },
                { text: 'カスタム贈り物', ok: true },
                { text: '分析レポート', ok: true }
            ]
        };
        const features = featuresByLevel[level] || featuresByLevel.basic;
        currentPlanFeaturesEl.innerHTML = features.map(f => `
            <li><i class="fas ${f.ok ? 'fa-check' : 'fa-times'}"></i> ${f.text}</li>
        `).join('');
    }
    
    // Populate profile form
    populateProfileForm(userData);
}

// Ensure navbar avatar reflects stored user avatar
function updateNavAvatarFromStorage() {
    const navAvatar = document.getElementById('navAvatar');
    if (!navAvatar) return;
    const userData = JSON.parse(localStorage.getItem('userData') || '{}');
    const url = normalizeImageUrl(userData.avatarUrl || userData.avatar_url);
    if (url) {
        navAvatar.innerHTML = `<img src="${url}" alt="avatar" style="width:100%;height:100%;object-fit:cover" />`;
    }
}

function normalizeImageUrl(url) {
    if (!url) return url;
    try {
        // Strip any hardcoded host and force current origin
        const u = new URL(url, window.location.origin);
        u.protocol = window.location.protocol;
        u.host = window.location.host;
        return u.pathname + u.search + u.hash ? u.href : u.href; // always absolute
    } catch (_) {
        // If it's a plain path, ensure it starts with base
        if (typeof url === 'string' && url.startsWith('/')) return url;
        return '/' + String(url || '').replace(/^\/+/, '');
    }
}

// Initialize tab switching
function initializeTabs() {
    const tabs = document.querySelectorAll('.mypage-tab');
    const tabContents = document.querySelectorAll('.mypage-tab-content');
    
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');
            
            // Remove active class from all tabs and contents
            tabs.forEach(t => t.classList.remove('active'));
            tabContents.forEach(c => c.classList.remove('active'));
            
            // Add active class to clicked tab and corresponding content
            this.classList.add('active');
            document.getElementById(`${targetTab}-content`).classList.add('active');
        });
    });
}

// Initialize user menu dropdown
function initializeUserMenu() {
    const userMenu = document.querySelector('.user-menu');
    const userDropdown = document.querySelector('.user-dropdown');
    const userProfile = document.querySelector('.user-profile');
    
    if (userMenu && userDropdown) {
        // Only prevent default behavior when clicking on the user profile button
        if (userProfile) {
            // Remove any existing event listeners to avoid conflicts
            const newUserProfile = userProfile.cloneNode(true);
            userProfile.parentNode.replaceChild(newUserProfile, userProfile);
            
            newUserProfile.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                userDropdown.classList.toggle('active');
            });
        }
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!userMenu.contains(e.target)) {
                userDropdown.classList.remove('active');
            }
        });
    }
}

// Load gift history
function loadGiftHistory() {
    const giftsGrid = document.getElementById('gifts-grid');
    if (!giftsGrid) return;
    
    // Sample gift data (in a real app, this would come from an API)
    const gifts = [
        {
            id: 1,
            type: 'received',
            name: '高級チョコレートセット',
            price: 3000,
            date: '2024-01-15',
            status: 'delivered'
        },
        {
            id: 2,
            type: 'sent',
            name: 'アロマキャンドル',
            price: 1500,
            date: '2024-01-10',
            status: 'delivered'
        },
        {
            id: 3,
            type: 'received',
            name: 'スーパープレゼント - 高級腕時計',
            price: 50000,
            date: '2024-01-05',
            status: 'delivered',
            isSuper: true
        }
    ];
    
    displayGifts(gifts);
    
    // Handle gift filter
    const giftFilter = document.getElementById('gift-filter');
    if (giftFilter) {
        giftFilter.addEventListener('change', function() {
            const filterValue = this.value;
            const filteredGifts = filterValue === 'all' ? 
                gifts : 
                gifts.filter(gift => gift.type === filterValue);
            displayGifts(filteredGifts);
        });
    }
}

// Display gifts in the grid
function displayGifts(gifts) {
    const giftsGrid = document.getElementById('gifts-grid');
    if (!giftsGrid) return;
    
    giftsGrid.innerHTML = '';
    
    if (gifts.length === 0) {
        giftsGrid.innerHTML = `
            <div class="no-gifts">
                <i class="fas fa-gift"></i>
                <p>まだ贈り物の履歴がありません</p>
                <a href="river.php" class="btn-primary">贈り物の川に行く</a>
            </div>
        `;
        return;
    }
    
    gifts.forEach(gift => {
        const giftCard = document.createElement('div');
        giftCard.className = 'gift-card';
        giftCard.innerHTML = `
            <div class="gift-header ${gift.isSuper ? 'super' : ''}">
                <div class="gift-icon">
                    <i class="fas ${gift.isSuper ? 'fa-crown' : 'fa-gift'}"></i>
                </div>
                <div class="gift-type">
                    <span class="type-badge ${gift.type}">
                        ${gift.type === 'received' ? '受け取り' : '送付'}
                    </span>
                </div>
            </div>
            <div class="gift-content">
                <h4>${gift.name}</h4>
                <p class="gift-price">¥${gift.price.toLocaleString()}</p>
                <p class="gift-date">${formatDate(gift.date)}</p>
                <div class="gift-status">
                    <span class="status-badge ${gift.status}">
                        ${getStatusText(gift.status)}
                    </span>
                </div>
            </div>
        `;
        giftsGrid.appendChild(giftCard);
    });
}

// Format date for display
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('ja-JP', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

// Get status text
function getStatusText(status) {
    const statusTexts = {
        'pending': '処理中',
        'shipped': '発送済み',
        'delivered': '配達済み',
        'cancelled': 'キャンセル'
    };
    return statusTexts[status] || status;
}

// Populate profile form with user data
function populateProfileForm(userData) {
    const firstNameInput = document.getElementById('profile-firstname');
    const lastNameInput = document.getElementById('profile-lastname');
    const emailInput = document.getElementById('profile-email');
    const birthDateInput = document.getElementById('profile-birthdate');
    const avatarUrlInput = document.getElementById('profile-avatar-url');
    
    if (firstNameInput) firstNameInput.value = userData.first_name || '';
    if (lastNameInput) lastNameInput.value = userData.last_name || '';
    if (emailInput) emailInput.value = userData.email || '';
    if (birthDateInput) birthDateInput.value = userData.birth_date || '';
    if (avatarUrlInput) avatarUrlInput.value = userData.avatar_url || '';
}

// Initialize forms
function initializeForms() {
    // Profile form
    const profileForm = document.querySelector('.profile-form');
    if (profileForm) {
        // Avatar upload handling
        const avatarFileInput = document.getElementById('profile-avatar');
        const avatarUrlInput = document.getElementById('profile-avatar-url');
        if (avatarFileInput) {
            avatarFileInput.addEventListener('change', async function() {
                const file = this.files && this.files[0];
                if (!file) return;
                if (file.size > 2 * 1024 * 1024) {
                    showNotification('画像サイズは2MB以下にしてください。', 'error');
                    this.value='';
                    return;
                }
                const form = new FormData();
                form.append('file', file);
                try {
                    const res = await fetch((window.APP_BASE || '') + '/api/index.php?r=upload', {
                        method: 'POST',
                        credentials: 'include',
                        body: form
                    });
                    const data = await res.json();
                    if (!res.ok || !data || !data.url) throw new Error(data && data.error || 'アップロードに失敗しました');
                    if (avatarUrlInput) avatarUrlInput.value = data.url;
                    showNotification('アバターをアップロードしました。', 'success');
                } catch (err) {
                    showNotification(err.message || 'アップロードに失敗しました。', 'error');
                }
            });
        }

        profileForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const payload = {
                first_name: formData.get('firstname') || undefined,
                last_name: formData.get('lastname') || undefined,
                email: formData.get('email') || undefined,
                birth_date: formData.get('birthdate') || undefined,
                avatar_url: (document.getElementById('profile-avatar-url') || {}).value || undefined,
            };
            (async () => {
                try {
                    const response = await fetch('/wp-json/giftloop/v1/user/profile', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        credentials: 'include',
                        body: JSON.stringify(payload)
                    });

                    const res = await response.json();
                    
                    if (!response.ok) {
                        throw new Error(res.message || 'プロフィール更新に失敗しました');
                    }

                    if (res && res.user) {
                        localStorage.setItem('userData', JSON.stringify(res.user));
                    }
                    loadUserData();
                    updateNavAvatarFromStorage();
                    showNotification('プロフィールが更新されました。', 'success');
                } catch (err) {
                    showNotification(err.message || 'プロフィール更新に失敗しました。', 'error');
                }
            })();
        });
    }

    function updateNavAvatarFromStorage() {
        const navAvatar = document.getElementById('navAvatar');
        if (!navAvatar) return;
        const userData = JSON.parse(localStorage.getItem('userData') || '{}');
        const url = userData.avatar_url;
        if (url) {
            navAvatar.innerHTML = `<img src="${url}" alt="avatar" style="width:100%;height:100%;object-fit:cover" />`;
        }
    }
    
    // Password form
    const passwordForm = document.querySelector('.password-form');
    if (passwordForm) {
        passwordForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const currentPassword = this.querySelector('#current-password').value;
            const newPassword = this.querySelector('#new-password').value;
            const confirmPassword = this.querySelector('#confirm-new-password').value;
            
            if (!currentPassword || !newPassword || !confirmPassword) {
                showNotification('すべての項目を入力してください。', 'error');
                return;
            }
            
            if (newPassword !== confirmPassword) {
                showNotification('新しいパスワードが一致しません。', 'error');
                return;
            }
            
            if (newPassword.length < 8) {
                showNotification('パスワードは8文字以上で入力してください。', 'error');
                return;
            }
            
            showNotification('パスワードが変更されました。', 'success');
            this.reset();
        });
    }
    
    // Notification settings
    const notificationSettings = document.querySelector('.notification-settings');
    if (notificationSettings) {
        const saveButton = notificationSettings.nextElementSibling;
        if (saveButton) {
            saveButton.addEventListener('click', function() {
                showNotification('通知設定が保存されました。', 'success');
            });
        }
    }
}

// Initialize logout functionality
function initializeLogout() {
    // Function to initialize logout
    function setupLogout() {
        const logoutBtn = document.getElementById('logout-btn');
        if (logoutBtn) {
            // Add event listener (it's safe to add multiple, they won't conflict)
            logoutBtn.addEventListener('click', async function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                try {
                    // Use WordPress REST API for logout
                    await fetch('/wp-json/giftloop/v1/auth/logout', {
                        method: 'POST',
                        credentials: 'include'
                    });
                } catch (_) {
                    // ignore
                }
                
                // Clear user data
                localStorage.removeItem('userData');
                localStorage.removeItem('isLoggedIn');
                localStorage.removeItem('rememberMe');
                
                // Show notification if function exists
                if (typeof showNotification === 'function') {
                    showNotification('ログアウトしました。', 'info');
                }
                
                // Redirect to home page
                setTimeout(() => {
                    window.location.href = window.location.origin + '/';
                }, 1500);
            });
        } else {
            // Retry after a short delay
            setTimeout(setupLogout, 100);
        }
    }
    
    // Start the setup process
    setupLogout();
}

// Upgrade plan functionality
document.addEventListener('DOMContentLoaded', async function() {
    const upgradeButtons = document.querySelectorAll('.btn-upgrade');
    upgradeButtons.forEach(button => {
        button.addEventListener('click', function() {
            const planName = this.closest('.plan-card').querySelector('h3').textContent;
            showNotification(`${planName}へのアップグレード機能は現在開発中です。`, 'info');
        });
    });
}); 