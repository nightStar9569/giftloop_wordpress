<?php
// Admin dashboard for GiftLoop

add_action('admin_menu', 'giftloop_admin_menu_basic');
function giftloop_admin_menu_basic() {
  add_menu_page(
    'GiftLoop Dashboard',
    'GiftLoop',
    'manage_options',
    'giftloop-dashboard',
    'giftloop_admin_dashboard',
    'dashicons-gift',
    30
  );

  add_submenu_page(
    'giftloop-dashboard',
    'Dashboard',
    'Dashboard',
    'manage_options',
    'giftloop-dashboard',
    'giftloop_admin_dashboard_basic'
  );

  add_submenu_page(
    'giftloop-dashboard',
    'Users',
    'Users',
    'manage_options',
    'giftloop-users',
    'giftloop_admin_users_basic'
  );

  add_submenu_page(
    'giftloop-dashboard',
    'Dashboard',
    'Company Gifts',
    'manage_options',
    'giftloop-company-gifts',
    'giftloop_admin_company_gifts_basic'
  );

  add_submenu_page(
    'giftloop-dashboard',
    'Statistics',
    'Statistics',
    'manage_options',
    'giftloop-statistics',
    'giftloop_admin_statistics_basic'
  );
}

function giftloop_admin_dashboard_basic() {
  global $wpdb;
  
  // Get basic statistics
  $total_users = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_users");
  $total_gifts = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_gifts");
  $total_company_gifts = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_company_gifts");
  $total_claims = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_company_claims");
  
  // Get recent activity
  $recent_gifts = $wpdb->get_results(
    "SELECT g.*, u.display_name FROM {$wpdb->prefix}giftloop_gifts g
     JOIN {$wpdb->users} u ON g.user_id = u.ID
     ORDER BY g.created_at DESC
     LIMIT 10"
  );

  $recent_claims = $wpdb->get_results(
    "SELECT c.*, g.title as gift_title, u.display_name FROM {$wpdb->prefix}giftloop_company_claims c
     JOIN {$wpdb->prefix}giftloop_company_gifts g ON c.company_gift_id = g.id
     JOIN {$wpdb->users} u ON c.user_id = u.ID
     ORDER BY c.claimed_at DESC
     LIMIT 10"
  );
  
  ?>
  <div class="wrap">
    <h1>GiftLoop Dashboard</h1>
    
    <!-- Statistics Cards -->
    <div class="giftloop-stats-grid">
      <div class="giftloop-stat-card">
        <h3>Total Users</h3>
        <p class="stat-number"><?php echo number_format($total_users); ?></p>
      </div>
      <div class="giftloop-stat-card">
        <h3>Total Gifts</h3>
        <p class="stat-number"><?php echo number_format($total_gifts); ?></p>
      </div>
      <div class="giftloop-stat-card">
        <h3>Company Gifts</h3>
        <p class="stat-number"><?php echo number_format($total_company_gifts); ?></p>
      </div>
      <div class="giftloop-stat-card">
        <h3>Total Claims</h3>
        <p class="stat-number"><?php echo number_format($total_claims); ?></p>
      </div>
    </div>

    <!-- Recent Activity -->
    <div class="giftloop-recent-activity">
      <div class="giftloop-activity-section">
        <h3>Recent Gifts</h3>
        <table class="wp-list-table widefat fixed striped">
          <thead>
            <tr>
              <th>Title</th>
              <th>User</th>
              <th>Category</th>
              <th>Value</th>
              <th>Status</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recent_gifts as $gift): ?>
              <tr>
                <td><?php echo esc_html($gift->title); ?></td>
                <td><?php echo esc_html($gift->display_name); ?></td>
                <td><?php echo esc_html($gift->category); ?></td>
                <td>¥<?php echo number_format($gift->value); ?></td>
                <td><?php echo esc_html($gift->status); ?></td>
                <td><?php echo date('Y/m/d H:i', strtotime($gift->created_at)); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="giftloop-activity-section">
        <h3>Recent Company Gift Claims</h3>
        <table class="wp-list-table widefat fixed striped">
          <thead>
            <tr>
              <th>Gift</th>
              <th>User</th>
              <th>Status</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recent_claims as $claim): ?>
              <tr>
                <td><?php echo esc_html($claim->gift_title); ?></td>
                <td><?php echo esc_html($claim->display_name); ?></td>
                <td><?php echo esc_html($claim->status); ?></td>
                <td><?php echo date('Y/m/d H:i', strtotime($claim->claimed_at)); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <style>
  .giftloop-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
  }
  
  .giftloop-stat-card {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    text-align: center;
  }
  
  .giftloop-stat-card h3 {
    margin: 0 0 10px 0;
    color: #666;
  }
  
  .stat-number {
    font-size: 2em;
    font-weight: bold;
    color: #0073aa;
    margin: 0;
  }
  
  .giftloop-recent-activity {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
  }
  
  .giftloop-activity-section h3 {
    margin-bottom: 15px;
  }
  </style>
  <?php
}

function giftloop_admin_users_basic() {
  global $wpdb;
  
  $users = $wpdb->get_results(
    "SELECT u.*, gl.points, gl.tickets FROM {$wpdb->users} u
     LEFT JOIN {$wpdb->prefix}giftloop_users gl ON u.ID = gl.user_id
     ORDER BY u.user_registered DESC"
  );
  
  ?>
  <div class="wrap">
    <h1>GiftLoop Users</h1>
    
    <table class="wp-list-table widefat fixed striped">
      <thead>
        <tr>
          <th>ID</th>
          <th>Username</th>
          <th>Display Name</th>
          <th>Email</th>
          <th>Points</th>
          <th>Tickets</th>
          <th>Registered</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $user): ?>
          <tr>
            <td><?php echo $user->ID; ?></td>
            <td><?php echo esc_html($user->user_login); ?></td>
            <td><?php echo esc_html($user->display_name); ?></td>
            <td><?php echo esc_html($user->user_email); ?></td>
            <td><?php echo number_format($user->points ?? 0); ?></td>
            <td><?php echo number_format($user->tickets ?? 0); ?></td>
            <td><?php echo date('Y/m/d', strtotime($user->user_registered)); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php
}

function giftloop_admin_company_gifts_basic() {
  global $wpdb;
  
  $company_gifts = $wpdb->get_results(
    "SELECT * FROM {$wpdb->prefix}giftloop_company_gifts ORDER BY created_at DESC"
  );
  
  ?>
  <div class="wrap">
    <h1>Company Gifts</h1>
    
    <table class="wp-list-table widefat fixed striped">
      <thead>
        <tr>
          <th>ID</th>
          <th>Title</th>
          <th>Category</th>
          <th>Delivery Type</th>
          <th>Total Quantity</th>
          <th>Daily Limit</th>
          <th>Total Claimed</th>
          <th>Status</th>
          <th>Created</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($company_gifts as $gift): ?>
          <tr>
            <td><?php echo $gift->id; ?></td>
            <td><?php echo esc_html($gift->title); ?></td>
            <td><?php echo esc_html($gift->category); ?></td>
            <td><?php echo esc_html($gift->delivery_type); ?></td>
            <td><?php echo number_format($gift->total_quantity); ?></td>
            <td><?php echo number_format($gift->daily_limit); ?></td>
            <td><?php echo number_format($gift->total_claimed); ?></td>
            <td><?php echo esc_html($gift->status); ?></td>
            <td><?php echo date('Y/m/d', strtotime($gift->created_at)); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php
}

function giftloop_admin_statistics_basic() {
  global $wpdb;
  
  // Get monthly statistics
  $monthly_stats = $wpdb->get_results(
    "SELECT 
       DATE_FORMAT(created_at, '%Y-%m') as month,
       COUNT(*) as total_gifts,
       SUM(CASE WHEN status = 'received' THEN 1 ELSE 0 END) as received_gifts,
       SUM(CASE WHEN status = 'declined' THEN 1 ELSE 0 END) as declined_gifts
     FROM {$wpdb->prefix}giftloop_gifts
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
     GROUP BY DATE_FORMAT(created_at, '%Y-%m')
     ORDER BY month DESC"
  );
  
  ?>
  <div class="wrap">
    <h1>GiftLoop Statistics</h1>
    
    <h3>Monthly Gift Statistics</h3>
    <table class="wp-list-table widefat fixed striped">
      <thead>
        <tr>
          <th>Month</th>
          <th>Total Gifts</th>
          <th>Received</th>
          <th>Declined</th>
          <th>Success Rate</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($monthly_stats as $stat): ?>
          <tr>
            <td><?php echo $stat->month; ?></td>
            <td><?php echo number_format($stat->total_gifts); ?></td>
            <td><?php echo number_format($stat->received_gifts); ?></td>
            <td><?php echo number_format($stat->declined_gifts); ?></td>
            <td>
              <?php 
              $success_rate = $stat->total_gifts > 0 ? 
                round(($stat->received_gifts / $stat->total_gifts) * 100, 1) : 0;
              echo $success_rate . '%';
              ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php
}
