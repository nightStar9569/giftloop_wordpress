<?php
// GiftLoop Cron Jobs and Scheduled Tasks

// Schedule cron jobs on plugin activation
function giftloop_schedule_cron_jobs() {
    // Daily cleanup and maintenance
    if (!wp_next_scheduled('giftloop_daily_maintenance')) {
        wp_schedule_event(strtotime('02:00:00'), 'daily', 'giftloop_daily_maintenance');
    }
    
    // Hourly gift expiration check
    if (!wp_next_scheduled('giftloop_hourly_cleanup')) {
        wp_schedule_event(time(), 'hourly', 'giftloop_hourly_cleanup');
    }
    
    // Weekly analytics report
    if (!wp_next_scheduled('giftloop_weekly_analytics')) {
        wp_schedule_event(strtotime('Monday 09:00:00'), 'weekly', 'giftloop_weekly_analytics');
    }
}

// Clear scheduled events on plugin deactivation
function giftloop_clear_cron_jobs() {
    wp_clear_scheduled_hook('giftloop_daily_maintenance');
    wp_clear_scheduled_hook('giftloop_hourly_cleanup');
    wp_clear_scheduled_hook('giftloop_weekly_analytics');
}

// Daily maintenance tasks
add_action('giftloop_daily_maintenance', 'giftloop_run_daily_maintenance');
function giftloop_run_daily_maintenance() {
    global $wpdb;
    
    // Reset daily claim counters
    $wpdb->query(
        "UPDATE {$wpdb->prefix}giftloop_users 
         SET daily_claim_date = NULL 
         WHERE daily_claim_date < CURDATE()"
    );
    
    // Reset company gift daily counters
    $wpdb->query(
        "UPDATE {$wpdb->prefix}giftloop_company_gifts 
         SET claimed_today = 0 
         WHERE DATE(updated_at) < CURDATE()"
    );
    
    // Clean up old notifications (keep last 100 per user)
    $wpdb->query(
        "DELETE n1 FROM {$wpdb->prefix}giftloop_notifications n1
         LEFT JOIN (
             SELECT user_id, MAX(id) as max_id, COUNT(*) as count
             FROM {$wpdb->prefix}giftloop_notifications
             GROUP BY user_id
             HAVING count > 100
         ) n2 ON n1.user_id = n2.user_id
         WHERE n2.user_id IS NOT NULL AND n1.id <= (n2.max_id - 100)"
    );
    
    // Clean up old transaction logs (keep last 6 months)
    $wpdb->query(
        "DELETE FROM {$wpdb->prefix}giftloop_transactions 
         WHERE created_at < DATE_SUB(NOW(), INTERVAL 6 MONTH)"
    );
    
    // Mark expired company gifts as ended
    $wpdb->query(
        "UPDATE {$wpdb->prefix}giftloop_company_gifts 
         SET status = 'ended' 
         WHERE end_date < CURDATE() AND status = 'active'"
    );
    
    // Send daily ticket reminder notifications
    giftloop_send_daily_ticket_reminders();
    
    // Log maintenance completion
    error_log('GiftLoop daily maintenance completed at ' . current_time('mysql'));
}

// Hourly cleanup tasks
add_action('giftloop_hourly_cleanup', 'giftloop_run_hourly_cleanup');
function giftloop_run_hourly_cleanup() {
    global $wpdb;
    
    // Expire old gifts (30 days default)
    $expiry_days = get_option('giftloop_gift_expiry_days', 30);
    
    $expired_gifts = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}giftloop_gifts 
         WHERE status = 'available' 
         AND created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
        $expiry_days
    ));
    
    foreach ($expired_gifts as $gift) {
        // Mark as expired
        $wpdb->update(
            $wpdb->prefix . 'giftloop_gifts',
            ['status' => 'expired'],
            ['id' => $gift->id]
        );
        
        // Notify gift owner
        giftloop_create_notification(
            $gift->user_id,
            'gift_expired',
            'Gift Expired',
            "Your gift '{$gift->title}' has expired and has been removed from the river."
        );
        
        // Return receive rights to sender
        giftloop_update_user_tickets($gift->user_id, 1, 'gift_expired', "Gift expired: {$gift->title}");
    }
    
    // Check for stuck payment intents (older than 1 hour)
    if (class_exists('GiftLoopStripePayments')) {
        $stuck_payments = $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}giftloop_payments 
             WHERE status = 'pending' 
             AND created_at < DATE_SUB(NOW(), INTERVAL 1 HOUR)"
        );
        
        foreach ($stuck_payments as $payment) {
            // Mark as failed
            $wpdb->update(
                $wpdb->prefix . 'giftloop_payments',
                ['status' => 'failed'],
                ['id' => $payment->id]
            );
            
            // Notify user
            giftloop_create_notification(
                $payment->user_id,
                'payment_timeout',
                'Payment Timeout',
                'Your payment could not be completed. Please try again.'
            );
        }
    }
}

// Weekly analytics report
add_action('giftloop_weekly_analytics', 'giftloop_send_weekly_analytics');
function giftloop_send_weekly_analytics() {
    $admin_email = get_option('giftloop_notification_email', get_option('admin_email'));
    $stats = giftloop_get_weekly_analytics();
    
    $subject = 'GiftLoop Weekly Analytics Report';
    $message = giftloop_format_analytics_email($stats);
    
    wp_mail($admin_email, $subject, $message, ['Content-Type: text/html; charset=UTF-8']);
}

function giftloop_get_weekly_analytics() {
    global $wpdb;
    
    $stats = [];
    
    // User activity
    $stats['new_users'] = $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->users} 
         WHERE user_registered >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
    );
    
    $stats['active_users'] = $wpdb->get_var(
        "SELECT COUNT(DISTINCT user_id) FROM {$wpdb->prefix}giftloop_transactions 
         WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
    );
    
    // Gift activity
    $stats['gifts_created'] = $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_gifts 
         WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
    );
    
    $stats['gifts_received'] = $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_gifts 
         WHERE status = 'received' 
         AND received_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
    );
    
    // Company gift lottery
    $stats['lottery_entries'] = $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_transactions 
         WHERE type LIKE 'lottery_%' 
         AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
    );
    
    $stats['lottery_wins'] = $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_company_claims 
         WHERE claimed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
    );
    
    // Revenue
    if (class_exists('GiftLoopStripePayments')) {
        $stats['revenue'] = $wpdb->get_var(
            "SELECT SUM(amount) FROM {$wpdb->prefix}giftloop_payments 
             WHERE status = 'completed' 
             AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
        ) ?: 0;
    }
    
    return $stats;
}

function giftloop_format_analytics_email($stats) {
    $html = '<html><body>';
    $html .= '<h2>GiftLoop Weekly Analytics Report</h2>';
    $html .= '<p>Week of ' . date('Y-m-d', strtotime('-7 days')) . ' to ' . date('Y-m-d') . '</p>';
    
    $html .= '<h3>User Activity</h3>';
    $html .= '<ul>';
    $html .= '<li>New Users: ' . number_format($stats['new_users']) . '</li>';
    $html .= '<li>Active Users: ' . number_format($stats['active_users']) . '</li>';
    $html .= '</ul>';
    
    $html .= '<h3>Gift Activity</h3>';
    $html .= '<ul>';
    $html .= '<li>Gifts Created: ' . number_format($stats['gifts_created']) . '</li>';
    $html .= '<li>Gifts Received: ' . number_format($stats['gifts_received']) . '</li>';
    $html .= '</ul>';
    
    $html .= '<h3>Company Gift Lottery</h3>';
    $html .= '<ul>';
    $html .= '<li>Lottery Entries: ' . number_format($stats['lottery_entries']) . '</li>';
    $html .= '<li>Lottery Wins: ' . number_format($stats['lottery_wins']) . '</li>';
    if ($stats['lottery_entries'] > 0) {
        $win_rate = round(($stats['lottery_wins'] / $stats['lottery_entries']) * 100, 1);
        $html .= '<li>Win Rate: ' . $win_rate . '%</li>';
    }
    $html .= '</ul>';
    
    if (isset($stats['revenue'])) {
        $html .= '<h3>Revenue</h3>';
        $html .= '<p>Total Revenue: ¥' . number_format($stats['revenue']) . '</p>';
    }
    
    $html .= '</body></html>';
    return $html;
}

function giftloop_send_daily_ticket_reminders() {
    global $wpdb;
    
    // Find users who haven't claimed their daily ticket
    $users_to_remind = $wpdb->get_results(
        "SELECT u.ID, u.user_email, gl.daily_claim_date 
         FROM {$wpdb->users} u
         LEFT JOIN {$wpdb->prefix}giftloop_users gl ON u.ID = gl.user_id
         WHERE (gl.daily_claim_date IS NULL OR gl.daily_claim_date < CURDATE())
         AND u.user_registered < DATE_SUB(NOW(), INTERVAL 1 DAY)"
    );
    
    foreach ($users_to_remind as $user) {
        // Check if we already sent a reminder today
        $existing_notification = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}giftloop_notifications 
             WHERE user_id = %d 
             AND type = 'daily_ticket_reminder' 
             AND DATE(created_at) = CURDATE()",
            $user->ID
        ));
        
        if (!$existing_notification) {
            giftloop_create_notification(
                $user->ID,
                'daily_ticket_reminder',
                'Daily Ticket Available',
                'Don\'t forget to claim your daily ticket! Visit the gift river to get started.'
            );
        }
    }
}

// Health check function
function giftloop_system_health_check() {
    $health = [
        'database' => true,
        'tables' => true,
        'cron' => true,
        'payments' => true,
        'notifications' => true
    ];
    
    global $wpdb;
    
    // Check database connection
    try {
        $wpdb->get_var("SELECT 1");
    } catch (Exception $e) {
        $health['database'] = false;
    }
    
    // Check if all tables exist
    $required_tables = [
        'giftloop_users',
        'giftloop_gifts',
        'giftloop_company_gifts',
        'giftloop_company_claims',
        'giftloop_notifications',
        'giftloop_transactions'
    ];
    
    foreach ($required_tables as $table) {
        $table_name = $wpdb->prefix . $table;
        $exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'");
        if (!$exists) {
            $health['tables'] = false;
            break;
        }
    }
    
    // Check cron jobs
    if (!wp_next_scheduled('giftloop_daily_maintenance')) {
        $health['cron'] = false;
    }
    
    // Check payment system
    if (class_exists('GiftLoopStripePayments')) {
        $stripe_key = get_option('giftloop_stripe_secret_key');
        if (empty($stripe_key)) {
            $health['payments'] = false;
        }
    }
    
    return $health;
}

// Run health check via REST API
add_action('rest_api_init', function() {
    register_rest_route('giftloop/v1', '/system/health', [
        'methods' => 'GET',
        'callback' => function() {
            if (!current_user_can('manage_options')) {
                return new WP_Error('unauthorized', 'Unauthorized', ['status' => 401]);
            }
            
            return giftloop_system_health_check();
        }
    ]);
});

// Initialize cron jobs
add_action('giftloop_core_activated', 'giftloop_schedule_cron_jobs');
add_action('giftloop_core_deactivated', 'giftloop_clear_cron_jobs');
