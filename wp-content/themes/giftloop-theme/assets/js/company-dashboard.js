document.addEventListener('DOMContentLoaded', function() {
  // Tab switching
  const tabs = document.querySelectorAll('.company-tab');
  const panels = document.querySelectorAll('.company-panel');

  tabs.forEach(tab => {
    tab.addEventListener('click', () => {
      const targetTab = tab.dataset.tab;
      
      // Update active tab
      tabs.forEach(t => t.classList.remove('active'));
      tab.classList.add('active');
      
      // Update active panel
      panels.forEach(p => p.classList.remove('active'));
      document.getElementById(`tab-${targetTab}`).classList.add('active');
      
      // Load data for the selected tab
      loadTabData(targetTab);
    });
  });

  // Initialize dashboard
  loadTabData('overview');
  initModals();
  initForms();
});

async function loadTabData(tab) {
  try {
    switch (tab) {
      case 'overview':
        await loadOverview();
        break;
      case 'gifts':
        await loadGifts();
        break;
      case 'feedback':
        await loadFeedback();
        break;
      case 'profile':
        await loadProfile();
        break;
    }
  } catch (error) {
    showNotification('データの読み込みに失敗しました', 'error');
  }
}

async function loadOverview() {
  try {
    const [giftsRes, feedbackRes] = await Promise.all([
      giftApi.companyGifts(),
      giftApi.companyFeedback()
    ]);

    const gifts = giftsRes.gifts || [];
    const feedback = feedbackRes.feedback || [];

    // Update stats
    document.getElementById('totalGifts').textContent = gifts.length;
    
    const approvedFeedback = feedback.filter(f => f.status === 'approved');
    document.getElementById('totalFeedback').textContent = approvedFeedback.length;
    
    if (approvedFeedback.length > 0) {
      const avgRating = approvedFeedback.reduce((sum, f) => sum + f.rating, 0) / approvedFeedback.length;
      document.getElementById('avgRating').textContent = avgRating.toFixed(1);
    }

    // Load recent activity
    loadRecentActivity(gifts, feedback);
  } catch (error) {
    console.error('Failed to load overview:', error);
  }
}

function loadRecentActivity(gifts, feedback) {
  const activityList = document.getElementById('recentActivityList');
  const activities = [];

  // Add recent gifts
  gifts.slice(0, 5).forEach(gift => {
    activities.push({
      type: 'gift',
      title: `新しいギフト「${gift.name}」を追加`,
      date: new Date(gift.created_at),
      icon: 'fas fa-gift'
    });
  });

  // Add recent feedback
  feedback.slice(0, 5).forEach(fb => {
    activities.push({
      type: 'feedback',
      title: `${fb.first_name} ${fb.last_name}さんからフィードバック`,
      date: new Date(fb.created_at),
      icon: 'fas fa-comments'
    });
  });

  // Sort by date and display
  activities.sort((a, b) => b.date - a.date);
  
  activityList.innerHTML = activities.slice(0, 10).map(activity => `
    <div class="activity-item">
      <div class="activity-icon">
        <i class="${activity.icon}"></i>
      </div>
      <div class="activity-content">
        <div class="activity-title">${activity.title}</div>
        <div class="activity-date">${activity.date.toLocaleDateString('ja-JP')}</div>
      </div>
    </div>
  `).join('');
}

async function loadGifts() {
  try {
    const response = await giftApi.companyGifts();
    const gifts = response.gifts || [];
    
    const giftsList = document.getElementById('giftsList');
    giftsList.innerHTML = gifts.map(gift => `
      <div class="gift-item">
        <div class="gift-image">
          ${gift.image_url ? `<img src="${gift.image_url}" alt="${gift.name}">` : '<i class="fas fa-gift"></i>'}
        </div>
        <div class="gift-info">
          <h4>${gift.name}</h4>
          <p>${gift.description || '説明なし'}</p>
          <div class="gift-meta">
            <span class="gift-price">¥${gift.price.toLocaleString()}</span>
            <span class="gift-category">${getCategoryText(gift.category)}</span>
            <span class="gift-status status-${gift.status}">${getStatusText(gift.status)}</span>
          </div>
          ${gift.rejection_reason ? `<div class="rejection-reason"><strong>却下理由:</strong> ${gift.rejection_reason}</div>` : ''}
        </div>
        <div class="gift-actions">
          <button class="btn-secondary" onclick="editGift(${gift.id})">
            <i class="fas fa-edit"></i> 編集
          </button>
          <button class="btn-danger" onclick="deleteGift(${gift.id})">
            <i class="fas fa-trash"></i> 削除
          </button>
        </div>
      </div>
    `).join('');
  } catch (error) {
    console.error('Failed to load gifts:', error);
  }
}

async function loadFeedback() {
  try {
    const response = await giftApi.companyFeedback();
    const feedback = response.feedback || [];
    
    const feedbackList = document.getElementById('feedbackList');
    feedbackList.innerHTML = feedback.map(fb => `
      <div class="feedback-item">
        <div class="feedback-header">
          <div class="feedback-user">
            <div class="user-avatar">
              ${fb.avatar_url ? `<img src="${fb.avatar_url}" alt="${fb.first_name}">` : '<i class="fas fa-user"></i>'}
            </div>
            <div class="user-info">
              <div class="user-name">${fb.first_name} ${fb.last_name}</div>
              <div class="feedback-date">${new Date(fb.created_at).toLocaleDateString('ja-JP')}</div>
            </div>
          </div>
          <div class="feedback-rating">
            ${generateStars(fb.rating)}
          </div>
        </div>
        <div class="feedback-content">
          <div class="feedback-gift">ギフト: ${fb.gift_name}</div>
          <div class="feedback-comment">${fb.comment || 'コメントなし'}</div>
        </div>
        <div class="feedback-actions">
          <span class="feedback-status status-${fb.status}">${getFeedbackStatusText(fb.status)}</span>
          ${fb.status === 'pending' ? `
            <button class="btn-primary" onclick="approveFeedback(${fb.id})">
              <i class="fas fa-check"></i> 承認
            </button>
            <button class="btn-secondary" onclick="rejectFeedback(${fb.id})">
              <i class="fas fa-times"></i> 却下
            </button>
          ` : ''}
        </div>
      </div>
    `).join('');
  } catch (error) {
    console.error('Failed to load feedback:', error);
  }
}

async function loadProfile() {
  try {
    const response = await giftApi.companyProfile();
    const company = response.company;
    
    if (company) {
      document.getElementById('profileName').value = company.name || '';
      document.getElementById('profileDescription').value = company.description || '';
      document.getElementById('profileWebsite').value = company.website_url || '';
      document.getElementById('profileEmail').value = company.contact_email || '';
      document.getElementById('profilePhone').value = company.contact_phone || '';
      document.getElementById('profileLogoUrl').value = company.logo_url || '';
    }
  } catch (error) {
    console.error('Failed to load profile:', error);
  }
}

function initModals() {
  const addGiftModal = document.getElementById('addGiftModal');
  const addGiftBtn = document.getElementById('addGiftBtn');
  const closeAddGiftModal = document.getElementById('closeAddGiftModal');
  const cancelAddGift = document.getElementById('cancelAddGift');

  addGiftBtn.addEventListener('click', () => {
    addGiftModal.style.display = 'flex';
  });

  [closeAddGiftModal, cancelAddGift].forEach(btn => {
    btn.addEventListener('click', () => {
      addGiftModal.style.display = 'none';
    });
  });

  // Handle gift image upload
  const giftImageFile = document.getElementById('giftImageFile');
  const giftImageUrl = document.getElementById('giftImageUrl');

  giftImageFile.addEventListener('change', async function(e) {
    const file = e.target.files[0];
    if (!file) return;

    try {
      const formData = new FormData();
      formData.append('file', file);

      const response = await fetch('/api/upload', {
        method: 'POST',
        body: formData
      });

      if (!response.ok) {
        throw new Error('Upload failed');
      }

      const result = await response.json();
      giftImageUrl.value = result.url;
      showNotification('画像がアップロードされました', 'success');
    } catch (error) {
      showNotification('画像のアップロードに失敗しました', 'error');
      giftImageFile.value = '';
    }
  });

  // Handle profile logo upload
  const profileLogoFile = document.getElementById('profileLogoFile');
  const profileLogoUrl = document.getElementById('profileLogoUrl');

  profileLogoFile.addEventListener('change', async function(e) {
    const file = e.target.files[0];
    if (!file) return;

    try {
      const formData = new FormData();
      formData.append('file', file);

      const response = await fetch('/api/upload', {
        method: 'POST',
        body: formData
      });

      if (!response.ok) {
        throw new Error('Upload failed');
      }

      const result = await response.json();
      profileLogoUrl.value = result.url;
      showNotification('ロゴがアップロードされました', 'success');
    } catch (error) {
      showNotification('ロゴのアップロードに失敗しました', 'error');
      profileLogoFile.value = '';
    }
  });
}

function initForms() {
  // Company profile form
  const profileForm = document.getElementById('companyProfileForm');
  profileForm.addEventListener('submit', async function(e) {
    e.preventDefault();

    const formData = {
      name: document.getElementById('profileName').value.trim(),
      description: document.getElementById('profileDescription').value.trim(),
      websiteUrl: document.getElementById('profileWebsite').value.trim(),
      contactEmail: document.getElementById('profileEmail').value.trim(),
      contactPhone: document.getElementById('profilePhone').value.trim(),
      logoUrl: document.getElementById('profileLogoUrl').value.trim()
    };

    try {
      await giftApi.companyUpdateProfile(formData);
      showNotification('プロフィールが更新されました', 'success');
    } catch (error) {
      showNotification(error.message || 'プロフィールの更新に失敗しました', 'error');
    }
  });

  // Add gift form
  const saveGiftBtn = document.getElementById('saveGift');
  saveGiftBtn.addEventListener('click', async function() {
    const formData = {
      name: document.getElementById('giftName').value.trim(),
      description: document.getElementById('giftDescription').value.trim(),
      price: parseInt(document.getElementById('giftPrice').value) || 0,
      category: document.getElementById('giftCategory').value,
      isSuper: document.getElementById('giftSuper').value === 'true',
      imageUrl: document.getElementById('giftImageUrl').value.trim()
    };

    if (!formData.name || formData.price <= 0) {
      showNotification('ギフト名と価格は必須です', 'error');
      return;
    }

    try {
      await giftApi.companyCreateGift(formData);
      showNotification('ギフトが追加されました', 'success');
      document.getElementById('addGiftModal').style.display = 'none';
      loadGifts(); // Refresh gifts list
    } catch (error) {
      showNotification(error.message || 'ギフトの追加に失敗しました', 'error');
    }
  });
}

// Helper functions
async function approveFeedback(feedbackId) {
  try {
    await giftApi.companyUpdateFeedback(feedbackId, { status: 'approved' });
    showNotification('フィードバックを承認しました', 'success');
    loadFeedback(); // Refresh feedback list
  } catch (error) {
    showNotification('承認に失敗しました', 'error');
  }
}

async function rejectFeedback(feedbackId) {
  try {
    await giftApi.companyUpdateFeedback(feedbackId, { status: 'rejected' });
    showNotification('フィードバックを却下しました', 'success');
    loadFeedback(); // Refresh feedback list
  } catch (error) {
    showNotification('却下に失敗しました', 'error');
  }
}

async function editGift(giftId) {
  try {
    const response = await giftApi.companyGifts();
    const gifts = response.gifts || [];
    const gift = gifts.find(g => g.id === giftId);
    
    if (!gift) {
      showNotification('ギフトが見つかりません', 'error');
      return;
    }

    // Populate the modal with gift data
    document.getElementById('giftName').value = gift.name;
    document.getElementById('giftDescription').value = gift.description || '';
    document.getElementById('giftPrice').value = gift.price;
    document.getElementById('giftCategory').value = gift.category;
    document.getElementById('giftSuper').value = gift.is_super ? 'true' : 'false';
    document.getElementById('giftImageUrl').value = gift.image_url || '';

    // Show modal and change save button behavior
    const modal = document.getElementById('addGiftModal');
    const saveBtn = document.getElementById('saveGift');
    const modalTitle = modal.querySelector('.modal-header h3');
    
    modalTitle.textContent = 'ギフトを編集';
    modal.setAttribute('data-edit-id', giftId);
    modal.style.display = 'flex';

    // Update save button to handle edit
    saveBtn.onclick = async function() {
      const formData = {
        name: document.getElementById('giftName').value.trim(),
        description: document.getElementById('giftDescription').value.trim(),
        price: parseInt(document.getElementById('giftPrice').value) || 0,
        category: document.getElementById('giftCategory').value,
        isSuper: document.getElementById('giftSuper').value === 'true',
        imageUrl: document.getElementById('giftImageUrl').value.trim()
      };

      if (!formData.name || formData.price <= 0) {
        showNotification('ギフト名と価格は必須です', 'error');
        return;
      }

      try {
        await giftApi.companyUpdateGift(giftId, formData);
        showNotification('ギフトが更新されました', 'success');
        modal.style.display = 'none';
        loadGifts(); // Refresh gifts list
      } catch (error) {
        showNotification(error.message || 'ギフトの更新に失敗しました', 'error');
      }
    };
  } catch (error) {
    showNotification('ギフトの読み込みに失敗しました', 'error');
  }
}

async function deleteGift(giftId) {
  if (!confirm('このギフトを削除しますか？この操作は取り消せません。')) {
    return;
  }

  try {
    await giftApi.companyDeleteGift(giftId);
    showNotification('ギフトが削除されました', 'success');
    loadGifts(); // Refresh gifts list
  } catch (error) {
    showNotification(error.message || 'ギフトの削除に失敗しました', 'error');
  }
}

function generateStars(rating) {
  const fullStars = Math.floor(rating);
  const hasHalfStar = rating % 1 !== 0;
  const emptyStars = 5 - fullStars - (hasHalfStar ? 1 : 0);
  
  return '★'.repeat(fullStars) + (hasHalfStar ? '☆' : '') + '☆'.repeat(emptyStars);
}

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

function getStatusText(status) {
  const statuses = {
    'pending': '承認待ち',
    'approved': '承認済み',
    'rejected': '却下',
    'created': '作成済み',
    'sent': '送信済み',
    'accepted': '受け取り済み'
  };
  return statuses[status] || status;
}

function getFeedbackStatusText(status) {
  const statuses = {
    'pending': '承認待ち',
    'approved': '承認済み',
    'rejected': '却下'
  };
  return statuses[status] || status;
}

function showNotification(message, type = 'info') {
  const notification = document.createElement('div');
  notification.className = `notification notification-${type}`;
  notification.textContent = message;
  notification.style.cssText = `
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 12px 20px;
    border-radius: 8px;
    color: white;
    font-weight: 500;
    z-index: 1000;
    animation: slideIn 0.3s ease-out;
  `;

  if (type === 'success') {
    notification.style.backgroundColor = '#10b981';
  } else if (type === 'error') {
    notification.style.backgroundColor = '#ef4444';
  } else {
    notification.style.backgroundColor = '#3b82f6';
  }

  document.body.appendChild(notification);

  setTimeout(() => {
    notification.style.animation = 'slideOut 0.3s ease-in';
    setTimeout(() => {
      document.body.removeChild(notification);
    }, 300);
  }, 3000);
}
