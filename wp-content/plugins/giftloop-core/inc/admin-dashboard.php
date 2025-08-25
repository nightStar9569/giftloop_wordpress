<?php
// GiftLoop Admin Dashboard

add_action('admin_menu', 'giftloop_admin_menu');
function giftloop_admin_menu() {
    add_menu_page(
        'GiftLoop Dashboard',
        'GiftLoop',
        'manage_options',
        'giftloop-dashboard',
        'giftloop_admin_dashboard_page',
        'dashicons-gift',
        3
    );
    
    add_submenu_page(
        'giftloop-dashboard',
        'Analytics',
        'Analytics',
        'manage_options',
        'giftloop-analytics',
        'giftloop_admin_analytics_page'
    );
    
    add_submenu_page(
        'giftloop-dashboard',
        'User Management',
        'Users',
        'manage_options',
        'giftloop-users',
        'giftloop_admin_users_page'
    );
    
    add_submenu_page(
        'giftloop-dashboard',
        'Gift Management',
        'Gifts',
        'manage_options',
        'giftloop-gifts',
        'giftloop_admin_gifts_page'
    );
    
    add_submenu_page(
        'giftloop-dashboard',
        'Company Gifts',
        'Company Gifts',
        'manage_options',
        'giftloop-company-gifts',
        'giftloop_admin_company_gifts_page'
    );
    
    add_submenu_page(
        'giftloop-dashboard',
        'Settings',
        'Settings',
        'manage_options',
        'giftloop-settings',
        'giftloop_admin_settings_page'
    );
}

function giftloop_admin_dashboard_page() {
    // Check if database tables exist before trying to query them
    global $wpdb;
    
    try {
        $stats = giftloop_get_dashboard_stats();
    } catch (Exception $e) {
        // If stats fail, show setup message
        $stats = [
            'total_users' => 0,
            'total_gifts' => 0,
            'total_transactions' => 0,
            'total_lottery_entries' => 0,
            'new_users_today' => 0,
            'gifts_today' => 0,
            'transactions_today' => 0,
            'lottery_win_rate' => 0,
            'recent_users' => [],
            'recent_gifts' => []
        ];
    }
    
    ?>
    <div class="wrap">
        <h1><i class="dashicons dashicons-gift"></i> GiftLoop Dashboard</h1>
        
        <?php if (empty($stats['total_users']) && empty($stats['total_gifts'])): ?>
            <div class="notice notice-warning">
                <p><strong>GiftLoop Setup Required:</strong> Database tables are not yet created. Please use the activation tool to complete setup.</p>
                <p><a href="<?php echo home_url('/wp-content/plugins/activate-giftloop.php'); ?>" class="button button-primary" target="_blank">Complete Setup</a></p>
            </div>
        <?php endif; ?>
        
        <div class="giftloop-dashboard">
            <div class="dashboard-stats">
                <div class="stat-card">
                    <div class="stat-icon users"><i class="dashicons dashicons-groups"></i></div>
                    <div class="stat-content">
                        <h3><?php echo number_format($stats['total_users']); ?></h3>
                        <p>Total Users</p>
                        <span class="stat-change positive">+<?php echo $stats['new_users_today']; ?> today</span>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon gifts"><i class="dashicons dashicons-gift"></i></div>
                    <div class="stat-content">
                        <h3><?php echo number_format($stats['total_gifts']); ?></h3>
                        <p>Total Gifts</p>
                        <span class="stat-change positive">+<?php echo $stats['gifts_today']; ?> today</span>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon transactions"><i class="dashicons dashicons-money"></i></div>
                    <div class="stat-content">
                        <h3><?php echo number_format($stats['total_transactions']); ?></h3>
                        <p>Total Transactions</p>
                        <span class="stat-change positive">+<?php echo $stats['transactions_today']; ?> today</span>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon lottery"><i class="dashicons dashicons-tickets"></i></div>
                    <div class="stat-content">
                        <h3><?php echo number_format($stats['total_lottery_entries']); ?></h3>
                        <p>Lottery Entries</p>
                        <span class="stat-change">Win rate: <?php echo $stats['lottery_win_rate']; ?>%</span>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($stats['recent_users']) || !empty($stats['recent_gifts'])): ?>
            <div class="dashboard-charts">
                <div class="chart-container">
                    <h3>User Activity (Last 7 Days)</h3>
                    <canvas id="userActivityChart"></canvas>
                </div>
                
                <div class="chart-container">
                    <h3>Gift Categories Distribution</h3>
                    <canvas id="giftCategoriesChart"></canvas>
                </div>
            </div>
            
            <div class="dashboard-recent">
                <div class="recent-section">
                    <h3>Recent Users</h3>
                    <div class="recent-list">
                        <?php foreach ($stats['recent_users'] as $user): ?>
                        <div class="recent-item">
                            <div class="item-info">
                                <strong><?php echo esc_html($user->display_name); ?></strong>
                                <span><?php echo esc_html($user->user_email); ?></span>
                            </div>
                            <div class="item-meta">
                                <span><?php echo human_time_diff(strtotime($user->user_registered)); ?> ago</span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="recent-section">
                    <h3>Recent Gifts</h3>
                    <div class="recent-list">
                        <?php foreach ($stats['recent_gifts'] as $gift): ?>
                        <div class="recent-item">
                            <div class="item-info">
                                <strong><?php echo esc_html($gift->title); ?></strong>
                                <span>¥<?php echo number_format($gift->value); ?></span>
                            </div>
                            <div class="item-meta">
                                <span><?php echo ucfirst($gift->status); ?></span>
                                <span><?php echo human_time_diff(strtotime($gift->created_at)); ?> ago</span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize charts
        const userActivityCtx = document.getElementById('userActivityChart').getContext('2d');
        new Chart(userActivityCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($stats['daily_activity'], 'date')); ?>,
                datasets: [{
                    label: 'Active Users',
                    data: <?php echo json_encode(array_column($stats['daily_activity'], 'users')); ?>,
                    borderColor: '#e91e63',
                    backgroundColor: 'rgba(233, 30, 99, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
        
        const categoriesCtx = document.getElementById('giftCategoriesChart').getContext('2d');
        new Chart(categoriesCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($stats['gift_categories'], 'category')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($stats['gift_categories'], 'count')); ?>,
                    backgroundColor: [
                        '#e91e63', '#9c27b0', '#673ab7', '#3f51b5', 
                        '#2196f3', '#00bcd4', '#009688', '#4caf50'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    });
    </script>
    <?php
}

function giftloop_admin_analytics_page() {
    $analytics = giftloop_get_advanced_analytics();
    ?>
    <div class="wrap">
        <h1>Analytics</h1>
        
        <div class="analytics-filters">
            <select id="analyticsDateRange">
                <option value="7">Last 7 days</option>
                <option value="30">Last 30 days</option>
                <option value="90">Last 90 days</option>
            </select>
            <button class="button" onclick="refreshAnalytics()">Refresh</button>
        </div>
        
        <div class="analytics-grid">
            <div class="analytics-card">
                <h3>User Engagement</h3>
                <div class="metric">
                    <span class="metric-value"><?php echo $analytics['daily_active_users']; ?></span>
                    <span class="metric-label">Daily Active Users</span>
                </div>
                <div class="metric">
                    <span class="metric-value"><?php echo $analytics['avg_session_length']; ?> min</span>
                    <span class="metric-label">Avg Session Length</span>
                </div>
            </div>
            
            <div class="analytics-card">
                <h3>Gift Performance</h3>
                <div class="metric">
                    <span class="metric-value"><?php echo $analytics['gift_acceptance_rate']; ?>%</span>
                    <span class="metric-label">Acceptance Rate</span>
                </div>
                <div class="metric">
                    <span class="metric-value">¥<?php echo number_format($analytics['avg_gift_value']); ?></span>
                    <span class="metric-label">Avg Gift Value</span>
                </div>
            </div>
            
            <div class="analytics-card">
                <h3>Company Gifts</h3>
                <div class="metric">
                    <span class="metric-value"><?php echo $analytics['company_gift_participation']; ?>%</span>
                    <span class="metric-label">Participation Rate</span>
                </div>
                <div class="metric">
                    <span class="metric-value"><?php echo $analytics['company_gift_win_rate']; ?>%</span>
                    <span class="metric-label">Win Rate</span>
                </div>
            </div>
        </div>
        
        <div class="analytics-charts">
            <div class="chart-container full-width">
                <h3>Revenue Trends</h3>
                <canvas id="revenueChart"></canvas>
            </div>
        </div>
        
        <div class="analytics-tables">
            <div class="table-container">
                <h3>Top Performing Gifts</h3>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th>Gift</th>
                            <th>Category</th>
                            <th>Value</th>
                            <th>Status</th>
                            <th>Received</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($analytics['top_gifts'] as $gift): ?>
                        <tr>
                            <td><?php echo esc_html($gift->title); ?></td>
                            <td><?php echo esc_html($gift->category); ?></td>
                            <td>¥<?php echo number_format($gift->value); ?></td>
                            <td><?php echo esc_html($gift->status); ?></td>
                            <td><?php echo $gift->received_at ? date('Y-m-d', strtotime($gift->received_at)) : '-'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php
}

function giftloop_admin_users_page() {
    global $wpdb;
    
    // Handle bulk actions
    if (isset($_POST['action']) && $_POST['action'] === 'bulk_action') {
        $action = sanitize_text_field($_POST['bulk_action']);
        $user_ids = array_map('intval', $_POST['users'] ?? []);
        
        if ($action === 'reset_points' && !empty($user_ids)) {
            foreach ($user_ids as $user_id) {
                $wpdb->update(
                    $wpdb->prefix . 'giftloop_users',
                    ['points' => 0, 'tickets' => 0],
                    ['user_id' => $user_id]
                );
            }
            echo '<div class="notice notice-success"><p>Points reset for selected users.</p></div>';
        }
    }
    
    // Get users with GiftLoop data
    $users = $wpdb->get_results("
        SELECT u.ID, u.display_name, u.user_email, u.user_registered,
               gl.points, gl.tickets, gl.daily_claim_date,
               COUNT(g.id) as gifts_sent,
               COUNT(gr.id) as gifts_received
        FROM {$wpdb->users} u
        LEFT JOIN {$wpdb->prefix}giftloop_users gl ON u.ID = gl.user_id
        LEFT JOIN {$wpdb->prefix}giftloop_gifts g ON u.ID = g.user_id
        LEFT JOIN {$wpdb->prefix}giftloop_gifts gr ON u.ID = gr.receiver_id
        GROUP BY u.ID
        ORDER BY u.user_registered DESC
        LIMIT 100
    ");
    ?>
    
    <div class="wrap">
        <h1>User Management</h1>
        
        <form method="post">
            <div class="tablenav top">
                <div class="alignleft actions bulkactions">
                    <select name="bulk_action">
                        <option value="">Bulk Actions</option>
                        <option value="reset_points">Reset Points & Tickets</option>
                        <option value="send_notification">Send Notification</option>
                    </select>
                    <input type="submit" class="button action" value="Apply">
                </div>
            </div>
            
            <table class="wp-list-table widefat fixed striped users">
                <thead>
                    <tr>
                        <td class="manage-column column-cb check-column">
                            <input type="checkbox" id="cb-select-all">
                        </td>
                        <th>User</th>
                        <th>Email</th>
                        <th>Points</th>
                        <th>Tickets</th>
                        <th>Gifts Sent</th>
                        <th>Gifts Received</th>
                        <th>Last Activity</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <th class="check-column">
                            <input type="checkbox" name="users[]" value="<?php echo $user->ID; ?>">
                        </th>
                        <td>
                            <strong><?php echo esc_html($user->display_name); ?></strong>
                            <div class="user-id">ID: <?php echo $user->ID; ?></div>
                        </td>
                        <td><?php echo esc_html($user->user_email); ?></td>
                        <td><?php echo number_format($user->points ?? 0); ?></td>
                        <td><?php echo number_format($user->tickets ?? 0); ?></td>
                        <td><?php echo number_format($user->gifts_sent); ?></td>
                        <td><?php echo number_format($user->gifts_received); ?></td>
                        <td><?php echo $user->daily_claim_date ?: 'Never'; ?></td>
                        <td>
                            <a href="<?php echo admin_url('user-edit.php?user_id=' . $user->ID); ?>" class="button">Edit</a>
                            <button class="button" onclick="viewUserDetails(<?php echo $user->ID; ?>)">Details</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <input type="hidden" name="action" value="bulk_action">
            <?php wp_nonce_field('giftloop_user_bulk_action'); ?>
        </form>
    </div>
    
    <script>
    function viewUserDetails(userId) {
        // Open user details modal
        alert('User details for ID: ' + userId);
    }
    </script>
    <?php
}

function giftloop_admin_gifts_page() {
    global $wpdb;
    
    $gifts = $wpdb->get_results("
        SELECT g.*, u.display_name as sender_name, ur.display_name as receiver_name
        FROM {$wpdb->prefix}giftloop_gifts g
        LEFT JOIN {$wpdb->users} u ON g.user_id = u.ID
        LEFT JOIN {$wpdb->users} ur ON g.receiver_id = ur.ID
        ORDER BY g.created_at DESC
        LIMIT 100
    ");
    ?>
    
    <div class="wrap">
        <h1>Gift Management</h1>
        
        <div class="gift-stats">
            <div class="stat-summary">
                <span>Total: <?php echo count($gifts); ?></span>
                <span>Available: <?php echo count(array_filter($gifts, fn($g) => $g->status === 'available')); ?></span>
                <span>Received: <?php echo count(array_filter($gifts, fn($g) => $g->status === 'received')); ?></span>
            </div>
        </div>
        
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Gift</th>
                    <th>Sender</th>
                    <th>Receiver</th>
                    <th>Category</th>
                    <th>Value</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($gifts as $gift): ?>
                <tr>
                    <td>
                        <strong><?php echo esc_html($gift->title); ?></strong>
                        <div class="gift-description"><?php echo esc_html(substr($gift->description, 0, 100)); ?>...</div>
                    </td>
                    <td><?php echo esc_html($gift->sender_name); ?></td>
                    <td><?php echo esc_html($gift->receiver_name ?: '-'); ?></td>
                    <td><?php echo esc_html($gift->category); ?></td>
                    <td>¥<?php echo number_format($gift->value); ?></td>
                    <td>
                        <span class="status-badge status-<?php echo $gift->status; ?>">
                            <?php echo ucfirst($gift->status); ?>
                        </span>
                    </td>
                    <td><?php echo date('Y-m-d H:i', strtotime($gift->created_at)); ?></td>
                    <td>
                        <button class="button" onclick="editGift(<?php echo $gift->id; ?>)">Edit</button>
                        <button class="button button-secondary" onclick="deleteGift(<?php echo $gift->id; ?>)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

function giftloop_admin_company_gifts_page() {
    if (function_exists('giftloop_get_lottery_analytics')) {
        $lottery_stats = giftloop_get_lottery_analytics(30);
    } else {
        $lottery_stats = [];
    }
    
    global $wpdb;
    $company_gifts = $wpdb->get_results("
        SELECT * FROM {$wpdb->prefix}giftloop_company_gifts 
        ORDER BY created_at DESC
    ");
    ?>
    
    <div class="wrap">
        <h1>Company Gifts Management</h1>
        
        <div class="company-stats">
            <div class="stat-card">
                <h3>Lottery Statistics (30 days)</h3>
                <div class="stats-grid">
                    <div class="stat">
                        <span class="value"><?php echo $lottery_stats['total_entries'] ?? 0; ?></span>
                        <span class="label">Total Entries</span>
                    </div>
                    <div class="stat">
                        <span class="value"><?php echo $lottery_stats['total_wins'] ?? 0; ?></span>
                        <span class="label">Total Wins</span>
                    </div>
                    <div class="stat">
                        <span class="value"><?php echo $lottery_stats['win_rate'] ?? 0; ?>%</span>
                        <span class="label">Win Rate</span>
                    </div>
                </div>
            </div>
        </div>
        
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Gift</th>
                    <th>Company</th>
                    <th>Category</th>
                    <th>Quantity</th>
                    <th>Claimed</th>
                    <th>Period</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($company_gifts as $gift): ?>
                <tr>
                    <td>
                        <strong><?php echo esc_html($gift->title); ?></strong>
                        <div class="gift-type"><?php echo esc_html($gift->delivery_type); ?></div>
                    </td>
                    <td>Company #<?php echo $gift->company_id; ?></td>
                    <td><?php echo esc_html($gift->category); ?></td>
                    <td><?php echo $gift->total_quantity; ?></td>
                    <td>
                        <?php echo $gift->total_claimed; ?> 
                        <span class="claimed-today">(<?php echo $gift->claimed_today; ?> today)</span>
                    </td>
                    <td>
                        <?php echo $gift->start_date; ?> to <?php echo $gift->end_date; ?>
                    </td>
                    <td>
                        <span class="status-badge status-<?php echo $gift->status; ?>">
                            <?php echo ucfirst($gift->status); ?>
                        </span>
                    </td>
                    <td>
                        <button class="button" onclick="viewGiftPerformance(<?php echo $gift->id; ?>)">Performance</button>
                        <button class="button" onclick="editCompanyGift(<?php echo $gift->id; ?>)">Edit</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

function giftloop_admin_settings_page() {
    // Handle settings save
    if (isset($_POST['save_settings'])) {
        $settings = [
            'daily_ticket_amount' => intval($_POST['daily_ticket_amount']),
            'lottery_base_probability' => floatval($_POST['lottery_base_probability']),
            'max_gifts_per_user' => intval($_POST['max_gifts_per_user']),
            'gift_expiry_days' => intval($_POST['gift_expiry_days']),
            'notification_email' => sanitize_email($_POST['notification_email'])
        ];
        
        update_option('giftloop_settings', $settings);
        echo '<div class="notice notice-success"><p>Settings saved successfully!</p></div>';
    }
    
    $settings = get_option('giftloop_settings', [
        'daily_ticket_amount' => 1,
        'lottery_base_probability' => 0.15,
        'max_gifts_per_user' => 10,
        'gift_expiry_days' => 30,
        'notification_email' => get_option('admin_email')
    ]);
    ?>
    
    <div class="wrap">
        <h1>GiftLoop Settings</h1>
        
        <form method="post">
            <table class="form-table">
                <tr>
                    <th scope="row">Daily Ticket Amount</th>
                    <td>
                        <input type="number" name="daily_ticket_amount" value="<?php echo $settings['daily_ticket_amount']; ?>" min="1" max="10">
                        <p class="description">Number of tickets users get per day</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Lottery Base Probability</th>
                    <td>
                        <input type="number" name="lottery_base_probability" value="<?php echo $settings['lottery_base_probability']; ?>" step="0.01" min="0" max="1">
                        <p class="description">Base win probability for company gift lottery (0.15 = 15%)</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Max Gifts Per User</th>
                    <td>
                        <input type="number" name="max_gifts_per_user" value="<?php echo $settings['max_gifts_per_user']; ?>" min="1" max="100">
                        <p class="description">Maximum number of active gifts per user</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Gift Expiry (Days)</th>
                    <td>
                        <input type="number" name="gift_expiry_days" value="<?php echo $settings['gift_expiry_days']; ?>" min="1" max="365">
                        <p class="description">Days after which unclaimed gifts expire</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Notification Email</th>
                    <td>
                        <input type="email" name="notification_email" value="<?php echo $settings['notification_email']; ?>" class="regular-text">
                        <p class="description">Email for system notifications</p>
                    </td>
                </tr>
            </table>
            
            <?php submit_button('Save Settings', 'primary', 'save_settings'); ?>
        </form>
        
        <div class="system-info">
            <h3>System Information</h3>
            <table class="widefat">
                <tr><td>WordPress Version</td><td><?php echo get_bloginfo('version'); ?></td></tr>
                <tr><td>PHP Version</td><td><?php echo PHP_VERSION; ?></td></tr>
                <tr><td>Database Version</td><td><?php echo $GLOBALS['wpdb']->db_version(); ?></td></tr>
                <tr><td>GiftLoop Version</td><td>1.0.0</td></tr>
            </table>
        </div>
    </div>
    <?php
}

// Get dashboard statistics
function giftloop_get_dashboard_stats() {
    global $wpdb;
    
    $stats = [];
    
    try {
        // Check if required tables exist
        $users_table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->users}'") === $wpdb->users;
        $giftloop_users_exists = $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}giftloop_users'") === $wpdb->prefix . 'giftloop_users';
        $giftloop_gifts_exists = $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}giftloop_gifts'") === $wpdb->prefix . 'giftloop_gifts';
        $giftloop_transactions_exists = $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}giftloop_transactions'") === $wpdb->prefix . 'giftloop_transactions';
        
        // Total users
        $stats['total_users'] = $users_table_exists ? $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->users}") : 0;
        
        // New users today
        $stats['new_users_today'] = $users_table_exists ? $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->users} WHERE DATE(user_registered) = CURDATE()"
        ) : 0;
        
        // Total gifts
        $stats['total_gifts'] = $giftloop_gifts_exists ? $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_gifts") : 0;
        
        // Gifts today
        $stats['gifts_today'] = $giftloop_gifts_exists ? $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_gifts WHERE DATE(created_at) = CURDATE()"
        ) : 0;
        
        // Total transactions
        $stats['total_transactions'] = $giftloop_transactions_exists ? $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_transactions") : 0;
        
        // Transactions today
        $stats['transactions_today'] = $giftloop_transactions_exists ? $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_transactions WHERE DATE(created_at) = CURDATE()"
        ) : 0;
        
        // Lottery stats
        $stats['total_lottery_entries'] = $giftloop_transactions_exists ? $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_transactions WHERE type LIKE 'lottery_%'"
        ) : 0;
        
        $lottery_wins = $giftloop_transactions_exists ? $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_transactions WHERE type = 'lottery_win'"
        ) : 0;
        
        $stats['lottery_win_rate'] = $stats['total_lottery_entries'] > 0 ? 
            round(($lottery_wins / $stats['total_lottery_entries']) * 100, 1) : 0;
        
        // Recent users
        $stats['recent_users'] = $users_table_exists ? $wpdb->get_results(
            "SELECT * FROM {$wpdb->users} ORDER BY user_registered DESC LIMIT 5"
        ) : [];
        
        // Recent gifts
        $stats['recent_gifts'] = $giftloop_gifts_exists ? $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}giftloop_gifts ORDER BY created_at DESC LIMIT 5"
        ) : [];
        
        // Daily activity (last 7 days)
        $stats['daily_activity'] = $giftloop_transactions_exists ? $wpdb->get_results(
            "SELECT DATE(created_at) as date, COUNT(DISTINCT user_id) as users 
             FROM {$wpdb->prefix}giftloop_transactions 
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
             GROUP BY DATE(created_at)
             ORDER BY date DESC"
        ) : [];
        
        // Gift categories
        $stats['gift_categories'] = $giftloop_gifts_exists ? $wpdb->get_results(
            "SELECT category, COUNT(*) as count 
             FROM {$wpdb->prefix}giftloop_gifts 
             GROUP BY category 
             ORDER BY count DESC"
        ) : [];
        
    } catch (Exception $e) {
        // If any query fails, return empty stats
        error_log('GiftLoop dashboard stats error: ' . $e->getMessage());
        $stats = [
            'total_users' => 0,
            'total_gifts' => 0,
            'total_transactions' => 0,
            'new_users_today' => 0,
            'gifts_today' => 0,
            'transactions_today' => 0,
            'total_lottery_entries' => 0,
            'lottery_win_rate' => 0,
            'recent_users' => [],
            'recent_gifts' => [],
            'daily_activity' => [],
            'gift_categories' => []
        ];
    }
    
    return $stats;
}

function giftloop_get_advanced_analytics() {
    global $wpdb;
    
    $analytics = [];
    
    // Daily active users
    $analytics['daily_active_users'] = $wpdb->get_var(
        "SELECT COUNT(DISTINCT user_id) FROM {$wpdb->prefix}giftloop_transactions WHERE DATE(created_at) = CURDATE()"
    );
    
    // Average session length (placeholder - would need session tracking)
    $analytics['avg_session_length'] = 15;
    
    // Gift acceptance rate
    $total_gifts = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_gifts");
    $received_gifts = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_gifts WHERE status = 'received'");
    $analytics['gift_acceptance_rate'] = $total_gifts > 0 ? round(($received_gifts / $total_gifts) * 100, 1) : 0;
    
    // Average gift value
    $analytics['avg_gift_value'] = $wpdb->get_var("SELECT AVG(value) FROM {$wpdb->prefix}giftloop_gifts") ?: 0;
    
    // Company gift participation rate
    $total_users = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->users}");
    $lottery_participants = $wpdb->get_var(
        "SELECT COUNT(DISTINCT user_id) FROM {$wpdb->prefix}giftloop_transactions WHERE type LIKE 'lottery_%'"
    );
    $analytics['company_gift_participation'] = $total_users > 0 ? 
        round(($lottery_participants / $total_users) * 100, 1) : 0;
    
    // Company gift win rate
    $lottery_entries = $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_transactions WHERE type LIKE 'lottery_%'"
    );
    $lottery_wins = $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_transactions WHERE type = 'lottery_win'"
    );
    $analytics['company_gift_win_rate'] = $lottery_entries > 0 ? 
        round(($lottery_wins / $lottery_entries) * 100, 1) : 0;
    
    // Top performing gifts
    $analytics['top_gifts'] = $wpdb->get_results(
        "SELECT * FROM {$wpdb->prefix}giftloop_gifts 
         WHERE status = 'received' 
         ORDER BY value DESC 
         LIMIT 10"
    );
    
    return $analytics;
}

// Enqueue admin styles and scripts
add_action('admin_enqueue_scripts', function($hook) {
    if (strpos($hook, 'giftloop') !== false) {
        wp_enqueue_script('chart-js', 'https://cdn.jsdelivr.net/npm/chart.js', [], '3.9.1');
        wp_enqueue_style('giftloop-admin', plugin_dir_url(__FILE__) . '../assets/admin.css', [], '1.0');
        wp_enqueue_script('giftloop-admin', plugin_dir_url(__FILE__) . '../assets/admin.js', ['jquery', 'chart-js'], '1.0', true);
    }
});
