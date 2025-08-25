// Authentication functionality
if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initAuth);
} else {
  initAuth();
}

function initAuth() {
  const authTabs = document.querySelectorAll(".auth-tab");
  const authForms = document.querySelectorAll(".auth-form");
  const passwordToggles = document.querySelectorAll(".password-toggle");
  const loginForm = document.querySelector(".login-form");
  const registerForm = document.querySelector(".register-form");

  // Add early click guard for terms checkbox to avoid native validation blocking our message
  if (registerForm) {
    const registerSubmitBtn = registerForm.querySelector(".btn-auth");
    if (registerSubmitBtn) {
      registerSubmitBtn.addEventListener("click", function (e) {
        const termsChecked = !!registerForm.querySelector('input[name="terms"]')
          .checked;
        if (!termsChecked) {
          e.preventDefault();
          showNotification("利用規約に同意してください。", "error");
          const termsInput = registerForm.querySelector('input[name="terms"]');
          if (termsInput && typeof termsInput.focus === "function")
            termsInput.focus();
        }
      });
    }
  }

  // Tab switching functionality
  authTabs.forEach((tab) => {
    tab.addEventListener("click", function () {
      const targetTab = this.getAttribute("data-tab");

      // Remove active class from all tabs and forms
      authTabs.forEach((t) => t.classList.remove("active"));
      authForms.forEach((f) => f.classList.remove("active"));

      // Add active class to clicked tab and corresponding form
      this.classList.add("active");
      document.getElementById(`${targetTab}-form`).classList.add("active");
    });
  });

  // Password toggle functionality
  passwordToggles.forEach((toggle) => {
    toggle.addEventListener("click", function () {
      const input = this.previousElementSibling;
      const icon = this.querySelector("i");

      if (input.type === "password") {
        input.type = "text";
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");
      } else {
        input.type = "password";
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
      }
    });
  });

  // Login form handling
  if (loginForm) {
    loginForm.addEventListener("submit", async function (e) {
      e.preventDefault();

      const email = this.querySelector("#login-email").value;
      const password = this.querySelector("#login-password").value;
      const remember = this.querySelector('input[name="remember"]').checked;

      if (!email || !password) {
        showNotification(
          "メールアドレスとパスワードを入力してください。",
          "error"
        );
        return;
      }

      showNotification("ログイン中...", "info");
      try {
        // Get nonce for CSRF protection
        const nonce = window.giftloopData?.nonce || document.querySelector('meta[name="wp-rest-nonce"]')?.content || '';

        // Debug: Log API configuration
        console.log('🔧 Login API Config:', {
          apiUrl: window.giftloopData?.apiUrl,
          nonce: nonce ? 'Present' : 'Missing',
          giftloopData: window.giftloopData
        });

        // Use WordPress REST API for login
        const apiUrl = window.giftloopData?.apiUrl || '/wordpress/wp-json/giftloop/v1';
        console.log('🌐 Making request to:', `${apiUrl}/auth/login`);
        
        const response = await fetch(`${apiUrl}/auth/login`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': nonce
          },
          body: JSON.stringify({
            username: email,
            password: password
          })
        });

        // Check if response is valid JSON
        const responseText = await response.text();
        let data;

        try {
          data = JSON.parse(responseText);
        } catch (parseError) {
          console.error('Login response parse error:', parseError);
          console.error('Response text:', responseText);

          // Check if it's a WordPress error page
          if (responseText.includes('rest_no_route') || responseText.includes('<!DOCTYPE')) {
            throw new Error('GiftLoopプラグインが有効化されていません。管理者にプラグインの有効化を依頼してください。');
          }

          throw new Error('サーバーから無効な応答が返されました。管理者に連絡してください。');
        }

        if (!response.ok) {
          throw new Error(data.message || data.code || 'ログインに失敗しました');
        }

        if (!data.success) {
          throw new Error(data.message || 'ログインに失敗しました');
        }

        // Store user data
        localStorage.setItem("userData", JSON.stringify(data.user));
        localStorage.setItem("isLoggedIn", "true");
        if (remember) localStorage.setItem("rememberMe", "true");

        showNotification("ログインに成功しました！", "success");
        setTimeout(() => {
          window.location.href = window.MYPAGE_URL || "/mypage";
        }, 800);

      } catch (err) {
        console.error('Login error:', err);

        // Handle specific error codes
        if (err.message.includes('invalid_credentials')) {
          showNotification("メールアドレスまたはパスワードが正しくありません。", "error");
        } else {
          showNotification(err.message || "ログインに失敗しました。", "error");
        }
      }
    });
  }

  // Register form handling
  if (registerForm) {
    // Avatar upload handling on register
    const avatarFileInput = registerForm.querySelector('#register-avatar');
    const avatarUrlInput = registerForm.querySelector('#register-avatar-url');
    if (avatarFileInput) {
      avatarFileInput.addEventListener('change', async function () {
        const file = this.files && this.files[0];
        if (!file) return;
        if (file.size > 2 * 1024 * 1024) {
          showNotification('画像サイズは2MB以下にしてください。', 'error');
          this.value = '';
          return;
        }
        const form = new FormData();
        form.append('file', file);
        try {
          // Use WordPress media upload endpoint
          const wpApiUrl = window.giftloopData?.wpApiUrl || '/wordpress/wp-json/wp/v2';
          const res = await fetch(`${wpApiUrl}/media`, {
            method: 'POST',
            headers: {
              'X-WP-Nonce': window.giftloopData?.nonce || ''
            },
            body: form
          });
          const data = await res.json();
          if (!res.ok || !data || !data.source_url) throw new Error(data && data.message || 'アップロードに失敗しました');
          if (avatarUrlInput) avatarUrlInput.value = data.source_url;
          showNotification('アバターをアップロードしました。', 'success');
        } catch (err) {
          showNotification(err.message || 'アップロードに失敗しました。', 'error');
        }
      });
    }

    registerForm.addEventListener("submit", async function (e) {
      e.preventDefault();
      const firstName = this.querySelector("#register-firstname").value;
      const lastName = this.querySelector("#register-lastname").value;
      const email = this.querySelector("#register-email").value;
      const password = this.querySelector("#register-password").value;
      const confirmPassword = this.querySelector(
        "#register-confirm-password"
      ).value;
      const birthDate = this.querySelector("#register-birthdate").value;
      const avatarUrl = (this.querySelector('#register-avatar-url') || {}).value || '';
      const terms = this.querySelector('input[name="terms"]').checked;

      if (
        !firstName ||
        !lastName ||
        !email ||
        !password ||
        !confirmPassword ||
        !birthDate
      ) {
        showNotification("すべての必須項目を入力してください。", "error");
        return;
      }
      if (password !== confirmPassword) {
        showNotification("パスワードが一致しません。", "error");
        return;
      }
      if (password.length < 8) {
        showNotification("パスワードは8文字以上で入力してください。", "error");
        return;
      }
      if (!terms) {
        showNotification("利用規約に同意してください。", "error");
        return;
      }

      showNotification("アカウントを作成中...", "info");
      try {
        // Get nonce for CSRF protection
        const nonce = window.giftloopData?.nonce || document.querySelector('meta[name="wp-rest-nonce"]')?.content || '';

        // Debug: Log API configuration
        console.log('🔧 Registration API Config:', {
          apiUrl: window.giftloopData?.apiUrl,
          nonce: nonce ? 'Present' : 'Missing',
          giftloopData: window.giftloopData
        });

        // Use WordPress REST API for registration
        const apiUrl = window.giftloopData?.apiUrl || '/wordpress/wp-json/giftloop/v1';
        console.log('🌐 Making request to:', `${apiUrl}/auth/register`);
        
        const response = await fetch(`${apiUrl}/auth/register`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': nonce
          },
          body: JSON.stringify({
            username: email,
            email: email,
            password: password,
            first_name: firstName,
            last_name: lastName,
            birth_date: birthDate,
            avatar_url: avatarUrl
          })
        });

        // Check if response is valid JSON
        const responseText = await response.text();
        let data;

        try {
          data = JSON.parse(responseText);
        } catch (parseError) {
          console.error('Registration response parse error:', parseError);
          console.error('Response text:', responseText);

          // Check if it's a WordPress error page
          if (responseText.includes('rest_no_route') || responseText.includes('<!DOCTYPE')) {
            throw new Error('GiftLoopプラグインが有効化されていません。管理者にプラグインの有効化を依頼してください。');
          }

          // Check for PHP errors or warnings
          if (responseText.includes('Warning:') || responseText.includes('Notice:') || responseText.includes('Fatal error:')) {
            throw new Error('サーバーエラーが発生しました。管理者に連絡してください。');
          }

          throw new Error('サーバーから無効な応答が返されました。管理者に連絡してください。');
        }

        if (!response.ok) {
          throw new Error(data?.message || data?.code || '登録に失敗しました');
        }

        if (!data?.success) {
          throw new Error(data?.message || '登録に失敗しました');
        }

        // Store user data
        if (data?.user) {
          localStorage.setItem("userData", JSON.stringify(data.user));
          localStorage.setItem("isLoggedIn", "true");
          showNotification("アカウントが正常に作成されました！", "success");
        } else {
          throw new Error('ユーザーデータの取得に失敗しました');
        }

        setTimeout(() => {
          window.location.href = window.MYPAGE_URL || "/mypage";
        }, 800);

      } catch (err) {
        console.error('Registration error:', err);

        // Handle specific error codes
        if (err.message.includes('email_exists')) {
          showNotification("このメールアドレスは既に登録されています。", "error");
        } else if (err.message.includes('username_exists')) {
          showNotification("このユーザー名は既に使用されています。", "error");
        } else if (err.message.includes('weak_password')) {
          showNotification("パスワードは8文字以上で入力してください。", "error");
        } else {
          showNotification(err.message || "登録に失敗しました。", "error");
        }
      }
    });
  }

  // Social login buttons
  document.querySelectorAll(".btn-social.btn-google").forEach((button) => {
    button.addEventListener("click", function (e) {
      e.preventDefault();
      try {
        window.giftApi?.oauthGoogleStart?.();
      } catch (_) { }
    });
  });

  // Forgot password link
  const forgotPasswordLink = document.querySelector(".forgot-password");
  if (forgotPasswordLink) {
    forgotPasswordLink.addEventListener("click", function (e) {
      e.preventDefault();
      showNotification("パスワードリセット機能は現在開発中です。", "info");
    });
  }
}

// Handle OAuth errors shown via query string
(function () {
  const params = new URLSearchParams(window.location.search);
  const err = params.get("oauth_error");
  if (err) {
    const map = {
      google_not_configured:
        "Googleログインの設定が完了していません。管理者にお問い合わせください。",
      invalid_state: "セキュリティ検証に失敗しました。もう一度お試しください。",
      token_exchange_failed:
        "Googleとの通信に失敗しました。時間をおいて再度お試しください。",
      userinfo_failed: "Googleアカウント情報の取得に失敗しました。",
    };
    const msg = map[err] || "OAuthエラーが発生しました。";
    showNotification(msg, "error");
  }
})();

// Check if user is already logged in
async function checkLoginStatus() {
  const isLoggedIn = localStorage.getItem("isLoggedIn");
  if (isLoggedIn === "true") {
    // Attempt to sync session with backend (optional)
    try {
      const response = await fetch('/wp-json/giftloop/v1/user/profile', {
        method: 'GET',
        credentials: 'include'
      });
      if (response.ok) {
        window.location.href = window.MYPAGE_URL || "/mypage";
      } else {
        // Session expired, clear localStorage
        localStorage.removeItem("userData");
        localStorage.removeItem("isLoggedIn");
        localStorage.removeItem("rememberMe");
      }
    } catch (_) {
      // Session expired, clear localStorage
      localStorage.removeItem("userData");
      localStorage.removeItem("isLoggedIn");
      localStorage.removeItem("rememberMe");
    }
  }
}

// Run login status check when page loads
checkLoginStatus();
