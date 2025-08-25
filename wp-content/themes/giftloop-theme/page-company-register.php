<?php $pageTitle = '企業登録 - ギフトループ'; $pageDescription = '企業としてギフトループに登録し、自社のギフトを提供できます。'; include __DIR__.'/includes/header.php'; ?>

<section class="company-register-header" style="margin-top: 4.5rem;">
  <div class="container">
    <div class="company-register-hero" style="text-align: center;">
      <h1><i class="fas fa-building"></i> 企業登録</h1>
      <p>企業としてギフトループに登録し、自社のギフトを提供できます</p>
    </div>
  </div>
</section>

<section class="company-register-content">
  <div class="container">
    <div class="form-card">
      <div class="form-header">
        <h2><i class="fas fa-plus-circle"></i> 企業情報を登録</h2>
        <p>企業の基本情報を入力して、ギフト提供を開始しましょう</p>
      </div>
      
      <form id="companyRegisterForm">
        <div class="form-row">
          <div class="form-group">
            <label for="companyName">企業名 <span class="required">*</span></label>
            <input type="text" id="companyName" required placeholder="例: 株式会社サンプル">
          </div>
          <div class="form-group">
            <label for="companyCategory">業種</label>
            <select id="companyCategory">
              <option value="">選択してください</option>
              <option value="food">食品・飲料</option>
              <option value="fashion">ファッション・アパレル</option>
              <option value="beauty">美容・コスメ</option>
              <option value="electronics">家電・電子機器</option>
              <option value="books">書籍・文具</option>
              <option value="hobby">趣味・スポーツ</option>
              <option value="home">生活用品</option>
              <option value="service">サービス業</option>
              <option value="other">その他</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label for="companyDescription">企業説明</label>
          <textarea id="companyDescription" rows="4" placeholder="企業の特徴や提供しているサービスについて説明してください"></textarea>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="companyWebsite">公式サイトURL</label>
            <input type="url" id="companyWebsite" placeholder="https://example.com">
          </div>
          <div class="form-group">
            <label for="companyEmail">連絡先メールアドレス</label>
            <input type="email" id="companyEmail" placeholder="contact@example.com">
          </div>
        </div>

        <div class="form-group">
          <label for="companyPhone">連絡先電話番号</label>
          <input type="tel" id="companyPhone" placeholder="03-1234-5678">
        </div>

        <div class="form-group">
          <label for="companyLogo">企業ロゴ</label>
          <input type="file" id="companyLogoFile" accept="image/*">
          <input type="hidden" id="companyLogoUrl">
          <div class="file-upload-hint">画像ファイルを選択してください（JPG、PNG、GIF）</div>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn-primary">
            <i class="fas fa-check"></i> 企業を登録
          </button>
        </div>
      </form>
    </div>

    <div class="info-card">
      <h3><i class="fas fa-info-circle"></i> 企業登録について</h3>
      <ul>
        <li>企業登録後、自社のギフトを登録・管理できます</li>
        <li>ユーザーからのフィードバックを確認できます</li>
        <li>企業プロフィールの編集が可能です</li>
        <li>登録は無料です</li>
      </ul>
    </div>
  </div>
</section>

<?php include __DIR__.'/includes/footer.php'; ?>
