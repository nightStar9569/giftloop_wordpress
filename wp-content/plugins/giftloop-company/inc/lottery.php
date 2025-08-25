<?php
// Company Gift Lottery System

function giftloop_company_lottery_participate($user_id, $company_gift_id) {
    global $wpdb;
    
    // Check if user has tickets
    $user_data = giftloop_get_user_data($user_id);
    if ($user_data->tickets <= 0) {
        return [
            'success' => false,
            'error' => 'No tickets available'
        ];
    }
    
    // Get company gift details
    $gift = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}giftloop_company_gifts WHERE id = %d",
        $company_gift_id
    ));
    
    if (!$gift || $gift->status !== 'active') {
        return [
            'success' => false,
            'error' => 'Gift not available'
        ];
    }
    
    // Check if within date range
    $current_date = date('Y-m-d');
    if ($current_date < $gift->start_date || $current_date > $gift->end_date) {
        return [
            'success' => false,
            'error' => 'Gift not available in current period'
        ];
    }
    
    // Check if user already participated today
    $existing_claim = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}giftloop_company_claims 
         WHERE user_id = %d AND company_gift_id = %d AND DATE(claimed_at) = CURDATE()",
        $user_id, $company_gift_id
    ));
    
    if ($existing_claim) {
        return [
            'success' => false,
            'error' => 'Already participated today'
        ];
    }
    
    // Check daily limit
    if ($gift->claimed_today >= $gift->daily_limit) {
        return [
            'success' => false,
            'error' => 'Daily limit reached'
        ];
    }
    
    // Use a ticket
    giftloop_update_user_tickets($user_id, -1, 'lottery_entry', "Company gift lottery: {$gift->title}");
    
    // Calculate win probability based on business logic
    $win_probability = giftloop_calculate_win_probability($gift, $user_id);
    $won = (mt_rand(1, 10000) <= ($win_probability * 10000));
    
    $result = [
        'success' => true,
        'won' => $won,
        'gift' => $gift,
        'probability' => $win_probability
    ];
    
    if ($won) {
        // Create successful claim
        $claim_id = $wpdb->insert($wpdb->prefix . 'giftloop_company_claims', [
            'user_id' => $user_id,
            'company_gift_id' => $company_gift_id,
            'status' => 'pending'
        ]);
        
        if ($claim_id) {
            // Update gift statistics
            $wpdb->update(
                $wpdb->prefix . 'giftloop_company_gifts',
                [
                    'claimed_today' => $gift->claimed_today + 1,
                    'total_claimed' => $gift->total_claimed + 1
                ],
                ['id' => $company_gift_id]
            );
            
            // Create notification
            giftloop_create_notification(
                $user_id, 
                'company_gift_won', 
                'Company Gift Won!', 
                "Congratulations! You won: {$gift->title}",
                json_encode(['gift_id' => $company_gift_id, 'claim_id' => $claim_id])
            );
            
            // Log analytics event
            giftloop_log_lottery_event($user_id, $company_gift_id, 'win');
            
            $result['claim_id'] = $claim_id;
            $result['message'] = "Congratulations! You won {$gift->title}!";
        } else {
            $result['won'] = false;
            $result['message'] = "An error occurred while processing your win.";
        }
    } else {
        // Log analytics event
        giftloop_log_lottery_event($user_id, $company_gift_id, 'lose');
        $result['message'] = "Better luck next time!";
    }
    
    return $result;
}

function giftloop_calculate_win_probability($gift, $user_id) {
    // Base probability (can be configured per gift)
    $base_probability = 0.15; // 15% base chance
    
    // Adjust based on remaining gifts
    $remaining = $gift->total_quantity - $gift->total_claimed;
    $total = $gift->total_quantity;
    
    if ($remaining <= 0) {
        return 0;
    }
    
    // Higher probability when fewer gifts remain
    $scarcity_modifier = 1 + (($total - $remaining) / $total) * 0.1;
    
    // User loyalty bonus (more tickets used = slightly higher chance)
    $user_stats = giftloop_get_ticket_stats($user_id);
    $loyalty_modifier = 1 + min($user_stats['lottery_entries'] / 100, 0.05); // Max 5% bonus
    
    // Daily participation bonus (encourage daily participation)
    $user_data = giftloop_get_user_data($user_id);
    $daily_bonus = ($user_data->daily_claim_date === date('Y-m-d')) ? 1.1 : 1.0;
    
    $final_probability = $base_probability * $scarcity_modifier * $loyalty_modifier * $daily_bonus;
    
    // Cap at 50% max
    return min($final_probability, 0.5);
}

function giftloop_log_lottery_event($user_id, $gift_id, $result) {
    global $wpdb;
    
    // Log for analytics (could be separate table or use existing transactions)
    $wpdb->insert($wpdb->prefix . 'giftloop_transactions', [
        'user_id' => $user_id,
        'type' => 'lottery_' . $result,
        'amount' => 0,
        'balance_after' => 0,
        'description' => "Lottery {$result} for gift ID: {$gift_id}",
        'reference_id' => $gift_id
    ]);
}

// REST API endpoint for lottery participation
add_action('rest_api_init', function() {
    register_rest_route('giftloop/v1', '/company-gifts/(?P<id>\\d+)/lottery', [
        'methods' => 'POST',
        'callback' => 'giftloop_rest_company_lottery',
        'permission_callback' => 'is_user_logged_in'
    ]);
    
    register_rest_route('giftloop/v1', '/lottery/random-gift', [
        'methods' => 'GET',
        'callback' => 'giftloop_rest_random_company_gift',
        'permission_callback' => 'is_user_logged_in'
    ]);
});

function giftloop_rest_company_lottery($request) {
    $gift_id = intval($request->get_param('id'));
    $user_id = get_current_user_id();
    
    $result = giftloop_company_lottery_participate($user_id, $gift_id);
    
    if (!$result['success']) {
        return new WP_Error('lottery_failed', $result['error'], ['status' => 400]);
    }
    
    return $result;
}

function giftloop_rest_random_company_gift($request) {
    global $wpdb;
    
    // Get a random active company gift
    $gift = $wpdb->get_row(
        "SELECT * FROM {$wpdb->prefix}giftloop_company_gifts 
         WHERE status = 'active' 
         AND start_date <= CURDATE() 
         AND end_date >= CURDATE() 
         AND claimed_today < daily_limit 
         AND total_claimed < total_quantity
         ORDER BY RAND() 
         LIMIT 1"
    );
    
    if (!$gift) {
        return new WP_Error('no_gifts', 'No gifts available', ['status' => 404]);
    }
    
    return [
        'gift' => $gift
    ];
}

// Daily reset functionality
function giftloop_reset_daily_lottery_counters() {
    global $wpdb;
    
    // Reset daily claim counters for all company gifts
    $wpdb->query(
        "UPDATE {$wpdb->prefix}giftloop_company_gifts 
         SET claimed_today = 0 
         WHERE DATE(updated_at) < CURDATE()"
    );
    
    // Clean up old lottery logs (keep last 30 days)
    $wpdb->query(
        "DELETE FROM {$wpdb->prefix}giftloop_transactions 
         WHERE type LIKE 'lottery_%' 
         AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)"
    );
}

// Schedule daily reset if not already scheduled
if (!wp_next_scheduled('giftloop_daily_lottery_reset')) {
    wp_schedule_event(strtotime('00:01:00'), 'daily', 'giftloop_daily_lottery_reset');
}

add_action('giftloop_daily_lottery_reset', 'giftloop_reset_daily_lottery_counters');

// Analytics functions
function giftloop_get_lottery_analytics($date_range = 7) {
    global $wpdb;
    
    $stats = [];
    
    // Total lottery entries
    $stats['total_entries'] = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_transactions 
         WHERE type = 'lottery_entry' 
         AND created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)",
        $date_range
    ));
    
    // Total wins
    $stats['total_wins'] = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_transactions 
         WHERE type = 'lottery_win' 
         AND created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)",
        $date_range
    ));
    
    // Win rate
    $stats['win_rate'] = $stats['total_entries'] > 0 ? 
        round(($stats['total_wins'] / $stats['total_entries']) * 100, 2) : 0;
    
    // Most popular gifts
    $stats['popular_gifts'] = $wpdb->get_results($wpdb->prepare(
        "SELECT cg.title, COUNT(*) as entries 
         FROM {$wpdb->prefix}giftloop_transactions t
         JOIN {$wpdb->prefix}giftloop_company_gifts cg ON t.reference_id = cg.id
         WHERE t.type IN ('lottery_win', 'lottery_lose') 
         AND t.created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
         GROUP BY cg.id, cg.title
         ORDER BY entries DESC
         LIMIT 10",
        $date_range
    ));
    
    // Daily breakdown
    $stats['daily_breakdown'] = $wpdb->get_results($wpdb->prepare(
        "SELECT DATE(created_at) as date, 
                COUNT(CASE WHEN type = 'lottery_entry' THEN 1 END) as entries,
                COUNT(CASE WHEN type = 'lottery_win' THEN 1 END) as wins
         FROM {$wpdb->prefix}giftloop_transactions 
         WHERE type IN ('lottery_entry', 'lottery_win') 
         AND created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
         GROUP BY DATE(created_at)
         ORDER BY date DESC",
        $date_range
    ));
    
    return $stats;
}

// Company gift management functions
function giftloop_get_company_gift_performance($gift_id) {
    global $wpdb;
    
    $performance = [];
    
    // Basic stats
    $gift = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}giftloop_company_gifts WHERE id = %d",
        $gift_id
    ));
    
    if (!$gift) {
        return false;
    }
    
    $performance['gift'] = $gift;
    
    // Entry count
    $performance['total_entries'] = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_transactions 
         WHERE reference_id = %d AND type IN ('lottery_win', 'lottery_lose')",
        $gift_id
    ));
    
    // Win count  
    $performance['total_wins'] = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_company_claims 
         WHERE company_gift_id = %d",
        $gift_id
    ));
    
    // Win rate
    $performance['win_rate'] = $performance['total_entries'] > 0 ? 
        round(($performance['total_wins'] / $performance['total_entries']) * 100, 2) : 0;
    
    // Daily stats
    $performance['daily_stats'] = $wpdb->get_results($wpdb->prepare(
        "SELECT DATE(created_at) as date, 
                COUNT(CASE WHEN type = 'lottery_entry' THEN 1 END) as entries,
                COUNT(CASE WHEN type = 'lottery_win' THEN 1 END) as wins
         FROM {$wpdb->prefix}giftloop_transactions 
         WHERE reference_id = %d AND type IN ('lottery_entry', 'lottery_win')
         GROUP BY DATE(created_at)
         ORDER BY date DESC
         LIMIT 30",
        $gift_id
    ));
    
    return $performance;
}

// Utility function to check if user can participate in lottery
function giftloop_can_participate_lottery($user_id, $gift_id) {
    global $wpdb;
    
    // Check user tickets
    $user_data = giftloop_get_user_data($user_id);
    if ($user_data->tickets <= 0) {
        return [
            'can_participate' => false,
            'reason' => 'No tickets available'
        ];
    }
    
    // Check if already participated today
    $existing_participation = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}giftloop_transactions 
         WHERE user_id = %d AND reference_id = %d 
         AND type IN ('lottery_win', 'lottery_lose')
         AND DATE(created_at) = CURDATE()",
        $user_id, $gift_id
    ));
    
    if ($existing_participation) {
        return [
            'can_participate' => false,
            'reason' => 'Already participated today'
        ];
    }
    
    // Check gift availability
    $gift = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}giftloop_company_gifts WHERE id = %d",
        $gift_id
    ));
    
    if (!$gift || $gift->status !== 'active') {
        return [
            'can_participate' => false,
            'reason' => 'Gift not available'
        ];
    }
    
    if ($gift->claimed_today >= $gift->daily_limit) {
        return [
            'can_participate' => false,
            'reason' => 'Daily limit reached'
        ];
    }
    
    if ($gift->total_claimed >= $gift->total_quantity) {
        return [
            'can_participate' => false,
            'reason' => 'Gift sold out'
        ];
    }
    
    $current_date = date('Y-m-d');
    if ($current_date < $gift->start_date || $current_date > $gift->end_date) {
        return [
            'can_participate' => false,
            'reason' => 'Gift not available in current period'
        ];
    }
    
    return [
        'can_participate' => true,
        'win_probability' => giftloop_calculate_win_probability($gift, $user_id)
    ];
}
