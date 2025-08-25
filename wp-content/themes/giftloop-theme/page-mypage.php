<?php
$pageTitle = 'マイページ - ギフトループ';
$pageDescription = 'あなたのギフト履歴、ポイント、チケットを確認できます。';
include __DIR__ . '/includes/header.php';

// Get user data
$user_id = get_current_user_id();
$user_data = giftloop_get_user_data($user_id);
$user = get_userdata($user_id);

// Get notifications
$notifications = giftloop_get_user_notifications($user_id, 10);
$unread_count = giftloop_get_unread_count($user_id);
?>

<div class="mypage-container">
  <div class="container">
    <!-- User Profile Section -->
    <div class="profile-section">
      <div class="profile-header">
        <div class="profile-avatar">
          <i class="fas fa-user-circle"></i>
        </div>
        <div class="profile-info">
          <h1><?php echo esc_html($user->display_name); ?></h1>
          <p class="user-email"><?php echo esc_html($user->user_email); ?></p>
          <p class="member-since">会員登録日: <?php echo date('Y年m月d日', strtotime($user->user_registered)); ?></p>
        </div>
      </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon">
          <i class="fas fa-coins"></i>
        </div>
        <div class="stat-content">
          <h3>ポイント</h3>
          <p class="stat-value"><?php echo number_format($user_data->points); ?></p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">
          <i class="fas fa-ticket-alt"></i>
        </div>
        <div class="stat-content">
          <h3>チケット</h3>
          <p class="stat-value"><?php echo number_format($user_data->tickets); ?></p>
          <?php if (giftloop_can_claim_daily_ticket($user_id)): ?>
            <button class="btn-claim-daily" onclick="claimDailyTicket()">今日のチケットを受け取る</button>
          <?php else: ?>
            <p class="daily-claimed">今日は既に受け取り済み</p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
      <h2>クイックアクション</h2>
      <div class="action-buttons">
        <a href="gift-send.php" class="btn-action">
          <i class="fas fa-plus"></i>
          ギフトを送る
        </a>
        <a href="gift-receive.php" class="btn-action">
          <i class="fas fa-random"></i>
          ランダム受取
        </a>
        <a href="river.php" class="btn-action">
          <i class="fas fa-water"></i>
          プレゼントの川
        </a>
      </div>
    </div>

    <!-- Notifications -->
    <div class="notifications-section">
      <div class="section-header">
        <h2>通知 <span class="notification-count"><?php echo $unread_count; ?></span></h2>
      </div>
      
      <div class="notifications-list" id="notificationsList">
        <?php if (empty($notifications)): ?>
          <p class="no-notifications">通知はありません</p>
        <?php else: ?>
          <?php foreach ($notifications as $notification): ?>
            <div class="notification-item <?php echo $notification->is_read ? 'read' : 'unread'; ?>" 
                 data-id="<?php echo $notification->id; ?>">
              <div class="notification-content">
                <h4><?php echo esc_html($notification->title); ?></h4>
                <p><?php echo esc_html($notification->message); ?></p>
                <span class="notification-time"><?php echo date('Y/m/d H:i', strtotime($notification->created_at)); ?></span>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
// Claim daily ticket
async function claimDailyTicket() {
  try {
    const response = await fetch('/wp-json/giftloop/v1/tickets/claim-daily', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': '<?php echo wp_create_nonce('wp_rest'); ?>'
      }
    });
    
    const data = await response.json();
    
    if (data.success) {
      location.reload();
    } else {
      alert('チケットの受け取りに失敗しました');
    }
  } catch (error) {
    console.error('Error:', error);
    alert('エラーが発生しました');
  }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
