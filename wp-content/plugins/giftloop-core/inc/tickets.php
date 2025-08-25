<?php
// Tickets system for GiftLoop

function giftloop_get_user_tickets($user_id) {
  $user_data = giftloop_get_user_data($user_id);
  return $user_data->tickets;
}

function giftloop_add_tickets($user_id, $amount, $reason = '') {
  return giftloop_update_user_tickets($user_id, $amount, 'ticket_earned', $reason);
}

function giftloop_use_ticket($user_id, $reason = '') {
  $current_tickets = giftloop_get_user_tickets($user_id);
  
  if ($current_tickets <= 0) {
    return false;
  }
  
  return giftloop_update_user_tickets($user_id, -1, 'ticket_used', $reason);
}

function giftloop_can_claim_daily_ticket($user_id) {
  $user_data = giftloop_get_user_data($user_id);
  return $user_data->daily_claim_date !== date('Y-m-d');
}

function giftloop_claim_daily_ticket($user_id) {
  if (!giftloop_can_claim_daily_ticket($user_id)) {
    return false;
  }
  
  global $wpdb;
  $user_data = giftloop_get_user_data($user_id);
  
  $result = $wpdb->update(
    $wpdb->prefix . 'giftloop_users',
    [
      'tickets' => $user_data->tickets + 1,
      'daily_claim_date' => date('Y-m-d')
    ],
    ['user_id' => $user_id]
  );
  
  if ($result) {
    // Log transaction
    $wpdb->insert($wpdb->prefix . 'giftloop_transactions', [
      'user_id' => $user_id,
      'type' => 'daily_claim',
      'amount' => 1,
      'balance_after' => $user_data->tickets + 1,
      'description' => 'Daily ticket claim'
    ]);
    
    // Create notification
    giftloop_create_notification_from_template($user_id, 'tickets_earned', [
      'tickets' => 1,
      'reason' => 'Daily login bonus'
    ]);
    
    return true;
  }
  
  return false;
}

// Ticket earning events
add_action('giftloop_gift_created', 'giftloop_award_ticket_for_gift_creation', 10, 2);
function giftloop_award_ticket_for_gift_creation($gift_id, $user_id) {
  giftloop_add_tickets($user_id, 1, 'Gift creation reward');
}

add_action('giftloop_gift_received', 'giftloop_award_ticket_for_gift_reception', 10, 2);
function giftloop_award_ticket_for_gift_reception($gift_id, $receiver_id) {
  giftloop_add_tickets($receiver_id, 1, 'Gift reception reward');
}

// Company gift lottery system
function giftloop_enter_company_gift_lottery($user_id, $gift_id) {
  // Check if user has tickets
  if (giftloop_get_user_tickets($user_id) <= 0) {
    return [
      'success' => false,
      'error' => 'No tickets available'
    ];
  }
  
  // Use a ticket
  if (!giftloop_use_ticket($user_id, 'Company gift lottery entry')) {
    return [
      'success' => false,
      'error' => 'Failed to use ticket'
    ];
  }
  
  // Check if gift is available
  global $wpdb;
  $gift = $wpdb->get_row($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}giftloop_company_gifts WHERE id = %d",
    $gift_id
  ));
  
  if (!$gift || $gift->status !== 'active') {
    return [
      'success' => false,
      'error' => 'Gift not available'
    ];
  }
  
  // Check daily limit
  if ($gift->claimed_today >= $gift->daily_limit) {
    return [
      'success' => false,
      'error' => 'Daily limit reached'
    ];
  }
  
  // Check if user already claimed today
  $existing_claim = $wpdb->get_row($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}giftloop_company_claims 
     WHERE user_id = %d AND company_gift_id = %d AND DATE(claimed_at) = CURDATE()",
    $user_id, $gift_id
  ));
  
  if ($existing_claim) {
    return [
      'success' => false,
      'error' => 'Already claimed today'
    ];
  }
  
  // Calculate win probability (can be adjusted based on business logic)
  $win_probability = 0.3; // 30% chance to win
  $won = (mt_rand(1, 100) <= ($win_probability * 100));
  
  if ($won) {
    // Create claim
    $wpdb->insert($wpdb->prefix . 'giftloop_company_claims', [
      'user_id' => $user_id,
      'company_gift_id' => $gift_id,
      'status' => 'pending'
    ]);
    
    // Update gift stats
    $wpdb->update(
      $wpdb->prefix . 'giftloop_company_gifts',
      [
        'claimed_today' => $gift->claimed_today + 1,
        'total_claimed' => $gift->total_claimed + 1
      ],
      ['id' => $gift_id]
    );
    
    // Create notification
    giftloop_create_notification_from_template($user_id, 'company_gift_claimed', [
      'gift_title' => $gift->title
    ]);
    
    return [
      'success' => true,
      'won' => true,
      'gift' => $gift
    ];
  } else {
    return [
      'success' => true,
      'won' => false,
      'message' => 'Better luck next time!'
    ];
  }
}

// Reset daily claim counters (run via cron)
function giftloop_reset_daily_claim_counters() {
  global $wpdb;
  
  // Reset company gift daily counters
  $wpdb->query(
    "UPDATE {$wpdb->prefix}giftloop_company_gifts 
     SET claimed_today = 0 
     WHERE DATE(updated_at) < CURDATE()"
  );
}

// Schedule daily reset
if (!wp_next_scheduled('giftloop_daily_reset')) {
  wp_schedule_event(strtotime('00:00:00'), 'daily', 'giftloop_daily_reset');
}

add_action('giftloop_daily_reset', 'giftloop_reset_daily_claim_counters');

// Ticket purchase system (for premium features)
function giftloop_purchase_tickets($user_id, $amount, $payment_method = 'points') {
  $user_data = giftloop_get_user_data($user_id);
  
  switch ($payment_method) {
    case 'points':
      $cost = $amount * 100; // 100 points per ticket
      if ($user_data->points < $cost) {
        return [
          'success' => false,
          'error' => 'Insufficient points'
        ];
      }
      
      giftloop_update_user_points($user_id, -$cost, 'ticket_purchase', "Purchased $amount tickets");
      giftloop_add_tickets($user_id, $amount, 'Points purchase');
      
      return [
        'success' => true,
        'tickets_added' => $amount,
        'points_spent' => $cost
      ];
      
    case 'money':
      // This would integrate with payment gateway
      // For now, just return success
      giftloop_add_tickets($user_id, $amount, 'Money purchase');
      
      return [
        'success' => true,
        'tickets_added' => $amount
      ];
      
    default:
      return [
        'success' => false,
        'error' => 'Invalid payment method'
      ];
  }
}

// Ticket exchange system
function giftloop_exchange_tickets_for_points($user_id, $ticket_amount) {
  $current_tickets = giftloop_get_user_tickets($user_id);
  
  if ($current_tickets < $ticket_amount) {
    return [
      'success' => false,
      'error' => 'Insufficient tickets'
    ];
  }
  
  $points_earned = $ticket_amount * 50; // 50 points per ticket
  
  giftloop_use_ticket($user_id, $ticket_amount);
  giftloop_update_user_points($user_id, $points_earned, 'ticket_exchange', "Exchanged $ticket_amount tickets");
  
  return [
    'success' => true,
    'tickets_used' => $ticket_amount,
    'points_earned' => $points_earned
  ];
}

// Get ticket statistics
function giftloop_get_ticket_stats($user_id) {
  global $wpdb;
  
  $stats = [
    'total_earned' => 0,
    'total_used' => 0,
    'current_balance' => giftloop_get_user_tickets($user_id),
    'daily_claims' => 0,
    'gift_creations' => 0,
    'gift_receptions' => 0,
    'lottery_entries' => 0,
    'lottery_wins' => 0
  ];
  
  // Get transaction history
  $transactions = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}giftloop_transactions 
     WHERE user_id = %d AND type LIKE '%ticket%' 
     ORDER BY created_at DESC",
    $user_id
  ));
  
  foreach ($transactions as $transaction) {
    if ($transaction->amount > 0) {
      $stats['total_earned'] += $transaction->amount;
    } else {
      $stats['total_used'] += abs($transaction->amount);
    }
    
    switch ($transaction->type) {
      case 'daily_claim':
        $stats['daily_claims']++;
        break;
      case 'gift_creation':
        $stats['gift_creations']++;
        break;
      case 'gift_reception':
        $stats['gift_receptions']++;
        break;
      case 'ticket_used':
        if (strpos($transaction->description, 'lottery') !== false) {
          $stats['lottery_entries']++;
        }
        break;
    }
  }
  
  // Get lottery wins
  $lottery_wins = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_company_claims 
     WHERE user_id = %d",
    $user_id
  ));
  
  $stats['lottery_wins'] = $lottery_wins;
  
  return $stats;
}
