// Simple API client for GiftLoop PHP backend
(function(window){
  function deriveBaseFromLocation() {
    const parts = window.location.pathname.split('/').filter(Boolean);
    // remove last segment (file name)
    parts.pop();
    return '/' + parts.join('/');
  }

  let baseCandidates = [];
  if (window.APP_BASE && typeof window.APP_BASE === 'string') {
    baseCandidates.push(String(window.APP_BASE));
  }
  baseCandidates.push(deriveBaseFromLocation());
  baseCandidates.push('');

  let BASE = baseCandidates[0].replace(/\/$/,'');
  let API_BASE = `${BASE}/api`;
  let useFallback = false; // when true, use index.php?r=route

  function buildUrl(path) {
    const clean = path.startsWith('/') ? path : '/' + path;
    if (!useFallback) return `${API_BASE}${clean}`;
    const route = clean.replace(/^\//,'');
    return `${API_BASE}/index.php?r=${encodeURIComponent(route)}`;
  }

  async function tryHealthAt(base) {
    const url = `${base.replace(/\/$/,'')}/api/health`;
    try {
      const res = await fetch(url, { method: 'GET', credentials: 'include' });
      if (res.ok) return true;
    } catch (_) {}
    return false;
  }

  async function detectBaseAndFallback() {
    // Probe bases
    for (const candidate of baseCandidates) {
      const norm = String(candidate || '').replace(/\/$/,'');
      if (await tryHealthAt(norm)) {
        BASE = norm;
        API_BASE = `${BASE}/api`;
        useFallback = false;
        return;
      }
    }
    // If none succeeded, stick to first base and use index.php fallback
    BASE = baseCandidates[0].replace(/\/$/,'');
    API_BASE = `${BASE}/api`;
    useFallback = true;
  }

  async function request(path, options = {}) {
    const opts = Object.assign({
      headers: { 'Content-Type': 'application/json' },
      credentials: 'include',
    }, options);

    async function doFetch() {
      const url = buildUrl(path);
      const res = await fetch(url, opts).catch(() => null);
      return res;
    }

    // First attempt
    let res = await doFetch();
    // If missing and not using fallback, switch to fallback and retry once
    if ((!res || res.status === 404) && !useFallback) {
      useFallback = true;
      res = await doFetch();
    }
    if (!res) throw new Error('Network error');
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      const message = data && data.error ? data.error : `HTTP ${res.status}`;
      throw new Error(message);
    }
    return data;
  }

  // Kick off detection (fire and forget)
  detectBaseAndFallback();

  const api = {
    me() { return request('/auth/me', { method: 'GET' }); },
    login({ email, password }) { return request('/auth/login', { method: 'POST', body: JSON.stringify({ email, password }) }); },
    register({ email, password, firstName, lastName, birthDate, avatarUrl }) { return request('/auth/register', { method: 'POST', body: JSON.stringify({ email, password, firstName, lastName, birthDate, avatarUrl }) }); },
    logout() { return request('/auth/logout', { method: 'POST' }); },
    updateProfile(payload) { return request('/profile/update', { method: 'POST', body: JSON.stringify(payload) }); },
    oauthGoogleStart() { window.location.href = buildUrl('/auth/google/start'); },

    products(params={}) {
      const qs = new URLSearchParams(params).toString();
      return request('/products' + (qs ? ('?' + qs) : ''), { method: 'GET' });
    },
    giftsShop(params={}) {
      const qs = new URLSearchParams(params).toString();
      return request('/gifts/shop' + (qs ? ('?' + qs) : ''), { method: 'GET' });
    },
    checkout(items) { return request('/checkout', { method: 'POST', body: JSON.stringify({ items }) }); },

    gifts() { return request('/gifts', { method: 'GET' }); },
    giftsAvailable() { return request('/gifts/available', { method: 'GET' }); },
    giftById(id) { return request(`/gifts/${encodeURIComponent(id)}`, { method: 'GET' }); },
    sendGift(payload) { return request('/gifts/send', { method: 'POST', body: JSON.stringify(payload) }); },
    acceptGift(giftId) { return request('/gifts/accept', { method: 'POST', body: JSON.stringify({ giftId }) }); },
    rejectGift(giftId) { return request('/gifts/reject', { method: 'POST', body: JSON.stringify({ giftId }) }); },

    subscribe({ plan, price }) { return request('/subscription', { method: 'POST', body: JSON.stringify({ plan, price }) }); },

    // Admin Users
    adminUsers() { return request('/admin/users', { method: 'GET' }); },
    adminUserCreate({ email, password, firstName, lastName }) { return request('/admin/users', { method: 'POST', body: JSON.stringify({ email, password, firstName, lastName }) }); },
    adminUserUpdate(id, payload) { return request(`/admin/users/${encodeURIComponent(id)}`, { method: 'PATCH', body: JSON.stringify(payload) }); },
    adminUserDelete(id) { return request(`/admin/users/${encodeURIComponent(id)}`, { method: 'DELETE' }); },
    adminUserToggleAdmin(id) { return request(`/admin/users/${encodeURIComponent(id)}/toggle-admin`, { method: 'POST' }); },

    // Admin Gifts
    adminGifts() { return request('/admin/gifts', { method: 'GET' }); },
    adminGiftCreate(payload) { return request('/admin/gifts', { method: 'POST', body: JSON.stringify(payload) }); },
    adminGiftUpdate(id, payload) { return request(`/admin/gifts/${encodeURIComponent(id)}`, { method: 'PATCH', body: JSON.stringify(payload) }); },
    adminGiftDelete(id) { return request(`/admin/gifts/${encodeURIComponent(id)}`, { method: 'DELETE' }); },
    adminGiftToggle(giftId) { return request('/gifts/toggle', { method: 'POST', body: JSON.stringify({ giftId }) }); },

    // Admin Corporate Gifts
    adminCorporate() { return request('/admin/corporate', { method: 'GET' }); },
    adminCorporateCreate(payload) { return request('/admin/corporate', { method: 'POST', body: JSON.stringify(payload) }); },
    adminCorporateUpdate(id, payload) { return request(`/admin/corporate/${id}`, { method: 'PATCH', body: JSON.stringify(payload) }); },
    adminCorporateDelete(id) { return request(`/admin/corporate/${id}`, { method: 'DELETE' }); },

    // Company Management
    companyRegister(payload) { return request('/company/register', { method: 'POST', body: JSON.stringify(payload) }); },
    companyProfile() { return request('/company/profile', { method: 'GET' }); },
    companyUpdateProfile(payload) { return request('/company/profile', { method: 'PATCH', body: JSON.stringify(payload) }); },
    companyGifts() { return request('/company/gifts', { method: 'GET' }); },
    companyCreateGift(payload) { return request('/company/gifts', { method: 'POST', body: JSON.stringify(payload) }); },
    companyUpdateGift(id, payload) { return request(`/company/gifts/${id}`, { method: 'PATCH', body: JSON.stringify(payload) }); },
    companyDeleteGift(id) { return request(`/company/gifts/${id}`, { method: 'DELETE' }); },
    companyFeedback() { return request('/company/feedback', { method: 'GET' }); },
    companyUpdateFeedback(id, payload) { return request(`/company/feedback/${id}`, { method: 'PATCH', body: JSON.stringify(payload) }); },

    // System Admin - Company Gift Approval
    adminCompanyGifts() { return request('/admin/company-gifts', { method: 'GET' }); },
    adminApproveCompanyGift(id) { return request(`/admin/company-gifts/${id}/approve`, { method: 'PATCH' }); },
    adminRejectCompanyGift(id, payload) { return request(`/admin/company-gifts/${id}/reject`, { method: 'PATCH', body: JSON.stringify(payload) }); },

    // Gift Feedback
    submitGiftFeedback(giftId, payload) { return request(`/gifts/${giftId}/feedback`, { method: 'POST', body: JSON.stringify(payload) }); },
    getGiftFeedback(giftId) { return request(`/gifts/${giftId}/feedback`, { method: 'GET' }); },
  };

  window.giftApi = api;
})(window);
