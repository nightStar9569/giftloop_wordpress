// River functionality
document.addEventListener('DOMContentLoaded', function() {
    // Check if user is logged in (optional for viewing)
    const isLoggedIn = localStorage.getItem('isLoggedIn');
    
    // Show login prompt if not authenticated, but don't redirect
    if (isLoggedIn !== 'true') {
        showNotification('ログインすると贈り物を受け取ることができます。', 'info');
    }

    // Initialize river
    initializeRiver();
    
    // Only load user data and sync if logged in
    if (isLoggedIn === 'true') {
        loadUserData();
        syncStatsFromServer();
    } else {
        // Show demo stats for non-logged in users
        updateDemoStats();
    }
    
    // Initialize controls
    initializeControls();
    
    // Start gift generation
    startGiftGeneration();
    
    // Initialize modal
    initializeModal();
    
    // Load recent gifts (only if logged in)
    if (isLoggedIn === 'true') {
        loadRecentGifts();
    }
});

let giftData = [];

let currentGifts = [];
let userStats = {
    receiveRights: 5,
    receivedGifts: 0,
    totalValue: 0
};

// Initialize river
function initializeRiver() {
    const container = document.getElementById('giftFlowContainer');
    if (!container) return;
    
    // Create river background effect
    createRiverEffect();
    
    // Load available gifts from backend then render
    loadAvailableGifts().then(() => generateGifts()).catch(() => generateGifts());
}

// Create river background effect
function createRiverEffect() {
    const riverBackground = document.querySelector('.river-background-animated');
    if (riverBackground) {
        // Add wave animation
        riverBackground.style.background = `
            linear-gradient(45deg, 
                rgba(64, 156, 255, 0.1) 25%, 
                transparent 25%, 
                transparent 50%, 
                rgba(64, 156, 255, 0.1) 50%, 
                rgba(64, 156, 255, 0.1) 75%, 
                transparent 75%, 
                transparent
            )
        `;
        riverBackground.style.backgroundSize = '60px 60px';
        riverBackground.style.animation = 'wave 3s linear infinite';
    }
}

// Generate gifts in the river
function generateGifts() {
    const container = document.getElementById('giftFlowContainer');
    if (!container) return;
    
    // Clear existing gifts
    container.innerHTML = '';
    currentGifts = [];
    
    // Generate 5-8 gifts
    const giftCount = Math.floor(Math.random() * 4) + 5;
    
    for (let i = 0; i < giftCount; i++) {
        const gift = createGiftElement();
        container.appendChild(gift);
        currentGifts.push(gift);
    }
}

// Create individual gift element
function createGiftElement() {
    const gift = giftData.length ? giftData[Math.floor(Math.random() * giftData.length)] : null;
    const price = gift && gift.price ? gift.price : Math.floor(Math.random()*4000)+500;
    const icon = gift && gift.icon ? gift.icon : (gift && gift.is_super ? 'fas fa-crown' : 'fas fa-gift');
    const giftElement = document.createElement('div');
    
    const rarity = gift && (gift.is_super ? 'super' : 'common');
    giftElement.className = `floating-gift ${rarity}`;
    giftElement.style.cssText = `
        position: absolute;
        left: ${Math.random() * 80 + 10}%;
        animation-delay: ${Math.random() * 10}s;
        animation-duration: ${15 + Math.random() * 10}s;
    `;
    
    // Mark own gifts for hinting in UI
    const isOwn = gift && gift.isOwn ? true : false;
    giftElement.innerHTML = `
        <div class="gift-content ${isOwn ? 'own-gift' : ''}" ${isOwn ? 'title="自分が流した贈り物（受け取り不可）"' : ''}>
            ${isOwn ? '<span class="badge-own">自分</span>' : ''}
            <i class="${icon}"></i>
            <span class="gift-price">¥${price.toLocaleString()}</span>
        </div>
    `;
    
    // Add click event
    giftElement.addEventListener('click', function() {
        if (!gift) return;
        const ui = mapBackendGiftToUi(gift);
        // If own gift, open modal in read-only mode
        if (ui.isOwn) {
            showGiftModal(ui);
            // Disable accept/reject buttons
            const acceptBtn = document.getElementById('acceptGift');
            const rejectBtn = document.getElementById('rejectGift');
            if (acceptBtn) { acceptBtn.disabled = true; acceptBtn.classList.add('btn-disabled'); }
            if (rejectBtn) { rejectBtn.disabled = true; rejectBtn.classList.add('btn-disabled'); }
            // Add hint text
            addModalHint('これはあなたが流した贈り物です。他のユーザーのみが受け取れます。');
        } else {
            showGiftModal(ui);
            // Ensure buttons enabled for others' gifts
            const acceptBtn = document.getElementById('acceptGift');
            const rejectBtn = document.getElementById('rejectGift');
            if (acceptBtn) { acceptBtn.disabled = false; acceptBtn.classList.remove('btn-disabled'); }
            if (rejectBtn) { rejectBtn.disabled = false; rejectBtn.classList.remove('btn-disabled'); }
            removeModalHint();
        }
    });
    
    // Add touch event for mobile
    giftElement.addEventListener('touchstart', function(e) {
        e.preventDefault();
        showGiftModal(gift);
    });
    
    return giftElement;
}

// Show gift modal
function showGiftModal(giftData) {
  const modal = document.getElementById('giftModal');
  const modalGiftIcon = document.getElementById('modalGiftIcon');
  const modalGiftName = document.getElementById('modalGiftName');
  const modalGiftDescription = document.getElementById('modalGiftDescription');
  const modalGiftPrice = document.getElementById('modalGiftPrice');
  const modalGiftCategory = document.getElementById('modalGiftCategory');

  // Set gift data
  modal.setAttribute('data-gift-id', giftData.id);
  modalGiftName.textContent = giftData.name;
  modalGiftDescription.textContent = giftData.description || '説明なし';
  modalGiftPrice.textContent = giftData.price.toLocaleString();
  modalGiftCategory.textContent = getCategoryText(giftData.category);

  // Set image if available
  if (giftData.image_url) {
    modalGiftIcon.innerHTML = `<img src="${giftData.image_url}" alt="${giftData.name}" style="width: 100%; height: 100%; object-fit: cover;">`;
  } else {
    modalGiftIcon.innerHTML = '<i class="fas fa-gift"></i>';
  }

  // Check if this is user's own gift
  const isOwnGift = giftData.sender_id === userStats.userId;
  
  // Update accept/reject buttons
  const acceptBtn = document.getElementById('acceptGift');
  const rejectBtn = document.getElementById('rejectGift');
  
  if (isOwnGift) {
    acceptBtn.disabled = true;
    rejectBtn.disabled = true;
    acceptBtn.textContent = '自分のギフトです';
    rejectBtn.textContent = '自分のギフトです';
  } else {
    acceptBtn.disabled = false;
    rejectBtn.disabled = false;
    acceptBtn.textContent = '受け取る';
    rejectBtn.textContent = '拒否する';
  }

  // Load feedback for this gift
  loadGiftFeedback(giftData.id);

  modal.style.display = 'flex';
}

// Initialize modal functionality
function initializeModal() {
    const modal = document.getElementById('giftModal');
    const closeModal = document.getElementById('closeModal');
    const acceptGift = document.getElementById('acceptGift');
    const rejectGift = document.getElementById('rejectGift');
    
    if (closeModal) {
        closeModal.addEventListener('click', function() {
            modal.classList.remove('show');
        });
    }
    
    if (acceptGift) {
        acceptGift.addEventListener('click', function() {
            acceptGiftAction();
        });
    }
    
    if (rejectGift) {
        rejectGift.addEventListener('click', function() {
            rejectGiftAction();
        });
    }
    
    // Close modal when clicking outside
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                modal.classList.remove('show');
            }
        });
    }
}

// Accept gift action
function acceptGiftAction() {
    const isLoggedIn = localStorage.getItem('isLoggedIn');
    if (isLoggedIn !== 'true') {
        showNotification('ログインすると贈り物を受け取ることができます。', 'info');
        return;
    }
    
    const modalGiftName = document.getElementById('modalGiftName');
    const modalGiftPrice = document.getElementById('modalGiftPrice');
    const modal = document.getElementById('giftModal');
    const currentId = modal?.getAttribute('data-gift-id');
    
    const giftName = modalGiftName.textContent;
    const giftPrice = parseInt(modalGiftPrice.textContent.replace(/,/g, ''));

    if (userStats.receiveRights <= 0) {
        showNotification('受け取り権利がありません。', 'error');
        return;
    }

    // Optimistic path: decrement rights and increment received/total, then confirm with backend
    userStats.receiveRights--;
    userStats.receivedGifts++;
    userStats.totalValue += giftPrice;
    updateUserStats();
    addToRecentGifts(giftName, giftPrice);
    showNotification(`${giftName}を受け取りました！`, 'success');

    if (currentId) {
        (async () => {
            try {
                await window.giftApi?.acceptGift?.(Number(currentId));
                document.getElementById('giftModal').classList.remove('show');
                removeGiftFromRiver();
            } catch (err) {
                // Revert on failure
                userStats.receiveRights++;
                userStats.receivedGifts--;
                userStats.totalValue -= giftPrice;
                updateUserStats();
                showNotification((err && err.message) ? err.message : '受け取りに失敗しました。', 'error');
            }
        })();
    }
}

// Reject gift action
function rejectGiftAction() {
    const isLoggedIn = localStorage.getItem('isLoggedIn');
    if (isLoggedIn !== 'true') {
        showNotification('ログインすると贈り物を拒否することができます。', 'info');
        return;
    }
    
    const modalGiftName = document.getElementById('modalGiftName');
    const giftName = modalGiftName.textContent;
    const modal = document.getElementById('giftModal');
    const currentId = modal?.getAttribute('data-gift-id');
    
    // Lose one receive right
    userStats.receiveRights--;
    updateUserStats();
    
    // Show notification
    showNotification(`${giftName}を拒否しました。受け取り権利が1つ減りました。`, 'info');
    
    // Backend reject if id known
    if (currentId) {
        (async () => {
            try {
                await window.giftApi?.rejectGift?.(Number(currentId));
                document.getElementById('giftModal').classList.remove('show');
                removeGiftFromRiver();
            } catch (err) {
                // Roll back penalty on failure
                userStats.receiveRights++;
                updateUserStats();
                showNotification((err && err.message) ? err.message : '拒否に失敗しました。', 'error');
            }
        })();
    }
    
    // Check if rights are depleted
    if (userStats.receiveRights <= 0) {
        showNotification('受け取り権利がなくなりました。新しい贈り物を流すと権利が復活します。', 'info');
    }
}

// Remove gift from river
function removeGiftFromRiver() {
    const container = document.getElementById('giftFlowContainer');
    if (container && container.children.length > 0) {
        const randomIndex = Math.floor(Math.random() * container.children.length);
        const giftToRemove = container.children[randomIndex];
        
        // Add fade out animation
        giftToRemove.style.transition = 'opacity 0.5s ease';
        giftToRemove.style.opacity = '0';
        
        setTimeout(() => {
            if (giftToRemove.parentNode) {
                giftToRemove.parentNode.removeChild(giftToRemove);
            }
        }, 500);
    }
}

// Load user data
function loadUserData() {
    const userData = JSON.parse(localStorage.getItem('userData') || '{}');
    
    // Load user stats from localStorage or use defaults
    const savedStats = localStorage.getItem('riverStats');
    if (savedStats) {
        userStats = JSON.parse(savedStats);
    } else {
        // Initialize with user data if available
        userStats = {
            receiveRights: userData.receiveRights || 5,
            receivedGifts: userData.giftsReceived || 0,
            totalValue: userData.totalValue || 0
        };
    }
    
    updateUserStats();
}

// Sync stats from DB on load
async function syncStatsFromServer() {
    try {
        const me = await (window.giftApi?.me?.() || Promise.resolve({ user: null }));
        const u = me && me.user ? me.user : null;
        if (!u) return;
        // Prefer DB values
        userStats.receiveRights = typeof u.receive_rights !== 'undefined' ? Number(u.receive_rights) : (u.receiveRights ?? userStats.receiveRights);
        userStats.receivedGifts = typeof u.giftsReceived !== 'undefined' ? Number(u.giftsReceived) : userStats.receivedGifts;
        // totalValue is not tracked server-side; leave as-is
        updateUserStats();
        // Persist back to localStorage snapshot
        const userData = JSON.parse(localStorage.getItem('userData') || '{}');
        userData.receiveRights = userStats.receiveRights;
        userData.giftsReceived = userStats.receivedGifts;
        localStorage.setItem('userData', JSON.stringify(userData));
    } catch (_) {
        // ignore network errors silently
    }
}

// Update user stats display
function updateUserStats() {
    const receiveRightsElement = document.getElementById('receiveRights');
    const receivedGiftsElement = document.getElementById('receivedGifts');
    const totalValueElement = document.getElementById('totalValue');
    
    if (receiveRightsElement) {
        receiveRightsElement.textContent = userStats.receiveRights;
    }
    
    if (receivedGiftsElement) {
        receivedGiftsElement.textContent = userStats.receivedGifts;
    }
    
    if (totalValueElement) {
        totalValueElement.textContent = userStats.totalValue.toLocaleString();
    }
    
    // Save to localStorage
    localStorage.setItem('riverStats', JSON.stringify(userStats));
    
    // Update user data
    const userData = JSON.parse(localStorage.getItem('userData') || '{}');
    userData.receiveRights = userStats.receiveRights;
    userData.giftsReceived = userStats.receivedGifts;
    userData.totalValue = userStats.totalValue;
    localStorage.setItem('userData', JSON.stringify(userData));
}

// Initialize controls
function initializeControls() {
    const refreshButton = document.getElementById('refreshRiver');
    const shopButton = document.getElementById('shopButton');
    
    if (refreshButton) {
        refreshButton.addEventListener('click', function() {
            generateGifts();
            showNotification('川を更新しました！', 'info');
        });
    }
    
    if (shopButton) {
        shopButton.addEventListener('click', function() {
            window.location.href = 'shop.php';
        });
    }
}

// Start gift generation
function startGiftGeneration() {
    // Generate new gifts every 30 seconds
    setInterval(() => {
        if (currentGifts.length < 3) {
            const container = document.getElementById('giftFlowContainer');
            if (container) {
                const gift = createGiftElement();
                container.appendChild(gift);
                currentGifts.push(gift);
            }
        }
    }, 30000);
}

// Load recent gifts
function loadRecentGifts() {
    const recentGiftsGrid = document.getElementById('recentGiftsGrid');
    if (!recentGiftsGrid) return;
    
    const recentGifts = JSON.parse(localStorage.getItem('recentGifts') || '[]');
    
    if (recentGifts.length === 0) {
        recentGiftsGrid.innerHTML = `
            <div class="no-recent-gifts">
                <i class="fas fa-gift"></i>
                <p>まだ受け取った贈り物がありません</p>
                <p>川を流れる贈り物をクリックして受け取ってみましょう！</p>
            </div>
        `;
        return;
    }
    
    recentGiftsGrid.innerHTML = '';
    
    recentGifts.slice(0, 6).forEach(gift => {
        const giftCard = document.createElement('div');
        giftCard.className = 'recent-gift-card';
        giftCard.innerHTML = `
            <div class="gift-icon">
                <i class="fas fa-gift"></i>
            </div>
            <div class="gift-info">
                <h4>${gift.name}</h4>
                <p class="gift-price">¥${gift.price.toLocaleString()}</p>
                <p class="gift-date">${gift.date}</p>
            </div>
        `;
        recentGiftsGrid.appendChild(giftCard);
    });
}

async function loadAvailableGifts() {
    try {
        const res = await (window.giftApi?.giftsAvailable?.() || Promise.resolve({ items: [] }));
        const items = res.items || [];
        giftData = items.map(mapBackendGiftToUi);
    } catch (_) {
        giftData = [];
    }
}

function mapBackendGiftToUi(g) {
    return {
        id: g.id,
        name: g.name || 'ギフト',
        description: g.description || '',
        price: Number(g.price || 0),
        category: g.category || 'その他',
        icon: (g.is_super ? 'fas fa-crown' : 'fas fa-gift'),
        rarity: (g.is_super ? 'super' : 'common'),
        isOwn: (Number(g.sender_id) === Number(JSON.parse(localStorage.getItem('userData') || '{}').id) || Number(g.owner_id) === Number(JSON.parse(localStorage.getItem('userData') || '{}').id))
    };
}

function addModalHint(text) {
    let el = document.getElementById('modalHint');
    if (!el) {
        el = document.createElement('div');
        el.id = 'modalHint';
        el.className = 'modal-hint';
        const body = document.querySelector('#giftModal .modal-body');
        if (body) body.appendChild(el);
    }
    el.textContent = text;
}

function removeModalHint() {
    const el = document.getElementById('modalHint');
    if (el && el.parentNode) el.parentNode.removeChild(el);
}

// Add gift to recent gifts
function addToRecentGifts(name, price) {
    const recentGifts = JSON.parse(localStorage.getItem('recentGifts') || '[]');
    
    const newGift = {
        name: name,
        price: price,
        date: new Date().toLocaleDateString('ja-JP')
    };
    
    recentGifts.unshift(newGift);
    
    // Keep only last 10 gifts
    if (recentGifts.length > 10) {
        recentGifts.splice(10);
    }
    
    localStorage.setItem('recentGifts', JSON.stringify(recentGifts));
    
    // Reload recent gifts display
    loadRecentGifts();
}

// Load feedback for a specific gift
async function loadGiftFeedback(giftId) {
  try {
    const response = await window.giftApi?.getGiftFeedback?.(giftId);
    const feedback = response.feedback || [];
    
    const feedbackSection = document.getElementById('giftFeedbackSection');
    const feedbackList = document.getElementById('feedbackList');
    const submitForm = document.getElementById('submitFeedbackForm');
    
    // Show feedback section if there are reviews or if user can submit
    if (feedback.length > 0 || !isOwnGift) {
      feedbackSection.style.display = 'block';
      
      // Calculate average rating
      if (feedback.length > 0) {
        const avgRating = feedback.reduce((sum, f) => sum + f.rating, 0) / feedback.length;
        document.getElementById('averageRatingStars').textContent = generateStars(avgRating);
        document.getElementById('averageRatingText').textContent = `${avgRating.toFixed(1)}/5.0`;
        document.getElementById('feedbackCount').textContent = `${feedback.length}件のレビュー`;
      }
      
      // Display feedback items
      feedbackList.innerHTML = feedback.map(fb => `
        <div class="feedback-item">
          <div class="feedback-user">
            <div class="user-avatar">
              ${fb.avatar_url ? `<img src="${fb.avatar_url}" alt="${fb.first_name}">` : '<i class="fas fa-user"></i>'}
            </div>
            <div class="user-info">
              <div class="user-name">${fb.first_name} ${fb.last_name}</div>
              <div class="feedback-date">${new Date(fb.created_at).toLocaleDateString('ja-JP')}</div>
            </div>
          </div>
          <div class="feedback-rating">${generateStars(fb.rating)}</div>
          <div class="feedback-comment">${fb.comment || 'コメントなし'}</div>
        </div>
      `).join('');
      
      // Show submit form if user hasn't submitted feedback yet
      const hasSubmitted = feedback.some(fb => fb.user_id === userStats.userId);
      if (!hasSubmitted && !isOwnGift) {
        submitForm.style.display = 'block';
        initFeedbackForm(giftId);
      } else {
        submitForm.style.display = 'none';
      }
    } else {
      feedbackSection.style.display = 'none';
    }
  } catch (error) {
    console.error('Failed to load feedback:', error);
  }
}

// Initialize feedback submission form
function initFeedbackForm(giftId) {
  const submitBtn = document.getElementById('submitFeedbackBtn');
  const ratingInputs = document.querySelectorAll('input[name="rating"]');
  const commentInput = document.getElementById('feedbackComment');
  
  // Clear previous form
  ratingInputs.forEach(input => input.checked = false);
  commentInput.value = '';
  
  // Handle form submission
  submitBtn.onclick = async function() {
    const selectedRating = document.querySelector('input[name="rating"]:checked');
    if (!selectedRating) {
      showNotification('評価を選択してください', 'error');
      return;
    }
    
    const rating = parseInt(selectedRating.value);
    const comment = commentInput.value.trim();
    
    try {
      await window.giftApi?.submitGiftFeedback?.(giftId, { rating, comment });
      showNotification('フィードバックを送信しました', 'success');
      
      // Hide submit form and reload feedback
      document.getElementById('submitFeedbackForm').style.display = 'none';
      loadGiftFeedback(giftId);
    } catch (error) {
      showNotification(error.message || 'フィードバックの送信に失敗しました', 'error');
    }
  };
}

// Generate star rating display
function generateStars(rating) {
  const fullStars = Math.floor(rating);
  const hasHalfStar = rating % 1 !== 0;
  const emptyStars = 5 - fullStars - (hasHalfStar ? 1 : 0);
  
  return '★'.repeat(fullStars) + (hasHalfStar ? '☆' : '') + '☆'.repeat(emptyStars);
}

// Get category text
function getCategoryText(category) {
  const categories = {
    'food': '食品・スイーツ',
    'fashion': 'ファッション',
    'beauty': '美容・コスメ',
    'electronics': '家電・電子機器',
    'books': '書籍・文具',
    'hobby': '趣味・スポーツ',
    'home': '生活用品',
    'other': 'その他'
  };
  return categories[category] || category;
}

// Update demo stats for non-logged in users
function updateDemoStats() {
  const receiveRightsEl = document.getElementById('receiveRights');
  const receivedGiftsEl = document.getElementById('receivedGifts');
  const totalValueEl = document.getElementById('totalValue');
  
  if (receiveRightsEl) receiveRightsEl.textContent = '0';
  if (receivedGiftsEl) receivedGiftsEl.textContent = '0';
  if (totalValueEl) totalValueEl.textContent = '0';
}