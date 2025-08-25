<?php $pageTitle = '贈り物のループ - ギフトループ'; $pageDescription = '川を流れる贈り物を受け取ろう。ランダムに流れてくる贈り物をクリックして、実際の商品を受け取ることができます。'; include __DIR__.'/includes/header.php'; ?>

<section class="river-interface">
  <div class="river-container">
    <div class="user-stats">
      <div class="stat-item"><i class="fas fa-gift"></i><span>受け取り権利: <span id="receiveRights">5</span>回</span></div>
      <div class="stat-item"><i class="fas fa-crown"></i><span>受け取った贈り物: <span id="receivedGifts">0</span>個</span></div>
      <div class="stat-item"><i class="fas fa-coins"></i><span>総価値: ¥<span id="totalValue">0</span></span></div>
      <div class="stat-item"><i class="fas fa-ticket-alt"></i><span>チケット: <span id="userTickets">0</span>枚</span></div>
    </div>

    <!-- Company Gift Slot Machine Section -->
    <section class="company-gift-section">
      <div id="companyGiftSlot"></div>
    </section>

    <div class="river-main">
      <div class="river-flow-container">
        <div class="river-background-animated"></div>
        <div class="gift-flow-container" id="giftFlowContainer"></div>
      </div>
    </div>

    <div class="river-controls">
      <button class="btn-primary" id="refreshRiver"><i class="fas fa-sync-alt"></i> 川を更新</button>
      <button class="btn-primary" id="shopButton"><i class="fas fa-shopping-cart"></i> 贈り物を買う</button>
      <button class="btn-secondary" id="claimDailyTicket"><i class="fas fa-calendar-check"></i> 日次チケット取得</button>
    </div>
  </div>
</section>

<div class="modal" id="giftModal" data-gift-id="">
  <div class="modal-content">
    <div class="modal-header"><h3>贈り物の詳細</h3><button class="close-modal" id="closeModal"><i class="fas fa-times"></i></button></div>
    <div class="modal-body">
      <div class="gift-details">
        <div class="gift-image"><i class="fas fa-gift" id="modalGiftIcon"></i></div>
        <div class="gift-info"><h4 id="modalGiftName">贈り物の名前</h4><p id="modalGiftDescription">贈り物の説明がここに表示されます。</p><div class="gift-price"><span>価格: ¥<span id="modalGiftPrice">0</span></span></div><div class="gift-category"><span>カテゴリー: <span id="modalGiftCategory">-</span></span></div></div>
      </div>
      
      <!-- Feedback Section -->
      <div class="gift-feedback-section" id="giftFeedbackSection" style="display: none;">
        <h4><i class="fas fa-star"></i> フィードバック</h4>
        <div class="feedback-stats">
          <div class="average-rating">
            <span class="rating-stars" id="averageRatingStars">★★★★☆</span>
            <span class="rating-text" id="averageRatingText">評価なし</span>
          </div>
          <div class="feedback-count" id="feedbackCount">0件のレビュー</div>
        </div>
        
        <div class="feedback-list" id="feedbackList">
          <!-- Feedback items will be loaded here -->
        </div>
        
        <!-- Submit Feedback Form -->
        <div class="submit-feedback" id="submitFeedbackForm" style="display: none;">
          <h5>フィードバックを送信</h5>
          <div class="rating-input">
            <label>評価:</label>
            <div class="star-rating">
              <input type="radio" name="rating" value="5" id="star5">
              <label for="star5">★</label>
              <input type="radio" name="rating" value="4" id="star4">
              <label for="star4">★</label>
              <input type="radio" name="rating" value="3" id="star3">
              <label for="star3">★</label>
              <input type="radio" name="rating" value="2" id="star2">
              <label for="star2">★</label>
              <input type="radio" name="rating" value="1" id="star1">
              <label for="star1">★</label>
            </div>
          </div>
          <div class="comment-input">
            <label for="feedbackComment">コメント:</label>
            <textarea id="feedbackComment" rows="3" placeholder="このギフトについての感想を教えてください"></textarea>
          </div>
          <button class="btn-primary" id="submitFeedbackBtn">
            <i class="fas fa-paper-plane"></i> フィードバックを送信
          </button>
        </div>
      </div>
    </div>
    <div class="modal-footer"><button class="btn-primary" id="rejectGift">拒否する</button><button class="btn-primary" id="acceptGift">受け取る</button></div>
  </div>
</div>

<section class="recent-gifts">
  <div class="container">
    <h2>最近受け取った贈り物</h2>
    <div class="recent-gifts-grid" id="recentGiftsGrid"></div>
  </div>
</section>

<?php include __DIR__.'/includes/footer.php'; ?>