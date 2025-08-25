document.addEventListener('DOMContentLoaded', function() {
  const form = document.getElementById('companyRegisterForm');
  const logoFile = document.getElementById('companyLogoFile');
  const logoUrl = document.getElementById('companyLogoUrl');

  // Handle logo file upload
  logoFile.addEventListener('change', async function(e) {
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
      logoUrl.value = result.url;
      showNotification('ロゴがアップロードされました', 'success');
    } catch (error) {
      showNotification('ロゴのアップロードに失敗しました', 'error');
      logoFile.value = '';
    }
  });

  // Handle form submission
  form.addEventListener('submit', async function(e) {
    e.preventDefault();

    const formData = {
      name: document.getElementById('companyName').value.trim(),
      description: document.getElementById('companyDescription').value.trim(),
      websiteUrl: document.getElementById('companyWebsite').value.trim(),
      contactEmail: document.getElementById('companyEmail').value.trim(),
      contactPhone: document.getElementById('companyPhone').value.trim(),
      logoUrl: logoUrl.value.trim()
    };

    if (!formData.name) {
      showNotification('企業名は必須です', 'error');
      return;
    }

    try {
      const response = await giftApi.companyRegister(formData);
      showNotification('企業登録が完了しました', 'success');
      
      // Redirect to company dashboard after a short delay
      setTimeout(() => {
        window.location.href = '/company-dashboard.php';
      }, 1500);
    } catch (error) {
      showNotification(error.message || '企業登録に失敗しました', 'error');
    }
  });
});

function showNotification(message, type = 'info') {
  // Simple notification system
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

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
  @keyframes slideIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
  }
  
  @keyframes slideOut {
    from { transform: translateX(0); opacity: 1; }
    to { transform: translateX(100%); opacity: 0; }
  }
`;
document.head.appendChild(style);
