<?php
// Notification system for GiftLoop

function giftloop_create_notification($user_id, $type, $title, $message, $data = null) {
  global $wpdb;
  
  return $wpdb->insert($wpdb->prefix . 'giftloop_notifications', [
    'user_id' => $user_id,
    'type' => $type,
    'title' => $title,
    'message' => $message,
    'data' => $data ? json_encode($data) : null,
    'is_read' => 0
  ]);
}

function giftloop_get_user_notifications($user_id, $limit = 50, $unread_only = false) {
  global $wpdb;
  
  $where_clause = "user_id = %d";
  $params = [$user_id];
  
  if ($unread_only) {
    $where_clause .= " AND is_read = 0";
  }
  
  return $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}giftloop_notifications 
     WHERE $where_clause 
     ORDER BY created_at DESC 
     LIMIT %d",
    array_merge($params, [$limit])
  ));
}

function giftloop_mark_notification_read($notification_id, $user_id) {
  global $wpdb;
  
  return $wpdb->update(
    $wpdb->prefix . 'giftloop_notifications',
    ['is_read' => 1],
    ['id' => $notification_id, 'user_id' => $user_id]
  );
}

function giftloop_get_unread_count($user_id) {
  global $wpdb;
  
  return $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_notifications 
     WHERE user_id = %d AND is_read = 0",
    $user_id
  ));
}

// Notification templates
function giftloop_notification_templates() {
  return [
    'gift_received' => [
      'title' => 'Gift Received!',
      'message' => 'Someone received your gift: {gift_title}'
    ],
    'gift_declined' => [
      'title' => 'Gift Declined',
      'message' => 'Your gift was declined: {gift_title}'
    ],
    'company_gift_claimed' => [
      'title' => 'Company Gift Claimed!',
      'message' => 'You successfully claimed: {gift_title}'
    ],
    'daily_ticket' => [
      'title' => 'Daily Ticket Available',
      'message' => 'Your daily ticket is ready to claim!'
    ],
    'points_earned' => [
      'title' => 'Points Earned',
      'message' => 'You earned {points} points: {reason}'
    ],
    'tickets_earned' => [
      'title' => 'Tickets Earned',
      'message' => 'You earned {tickets} tickets: {reason}'
    ]
  ];
}

// Create notification with template
function giftloop_create_notification_from_template($user_id, $template_key, $replacements = []) {
  $templates = giftloop_notification_templates();
  
  if (!isset($templates[$template_key])) {
    return false;
  }
  
  $template = $templates[$template_key];
  $title = $template['title'];
  $message = $template['message'];
  
  // Replace placeholders
  foreach ($replacements as $key => $value) {
    $title = str_replace("{{$key}}", $value, $title);
    $message = str_replace("{{$key}}", $value, $message);
  }
  
  return giftloop_create_notification($user_id, $template_key, $title, $message, $replacements);
}

// Auto-notifications for various events
add_action('giftloop_gift_created', 'giftloop_notify_gift_created', 10, 2);
function giftloop_notify_gift_created($gift_id, $user_id) {
  global $wpdb;
  $gift = $wpdb->get_row($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}giftloop_gifts WHERE id = %d",
    $gift_id
  ));
  
  if ($gift) {
    giftloop_create_notification_from_template($user_id, 'gift_created', [
      'gift_title' => $gift->title
    ]);
  }
}

add_action('giftloop_gift_received', 'giftloop_notify_gift_received', 10, 2);
function giftloop_notify_gift_received($gift_id, $receiver_id) {
  global $wpdb;
  $gift = $wpdb->get_row($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}giftloop_gifts WHERE id = %d",
    $gift_id
  ));
  
  if ($gift) {
    // Notify gift owner
    giftloop_create_notification_from_template($gift->user_id, 'gift_received', [
      'gift_title' => $gift->title
    ]);
    
    // Notify receiver
    giftloop_create_notification_from_template($receiver_id, 'gift_received', [
      'gift_title' => $gift->title
    ]);
  }
}

add_action('giftloop_gift_declined', 'giftloop_notify_gift_declined', 10, 2);
function giftloop_notify_gift_declined($gift_id, $decliner_id) {
  global $wpdb;
  $gift = $wpdb->get_row($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}giftloop_gifts WHERE id = %d",
    $gift_id
  ));
  
  if ($gift) {
    giftloop_create_notification_from_template($gift->user_id, 'gift_declined', [
      'gift_title' => $gift->title
    ]);
  }
}

add_action('giftloop_company_gift_claimed', 'giftloop_notify_company_gift_claimed', 10, 2);
function giftloop_notify_company_gift_claimed($gift_id, $user_id) {
  global $wpdb;
  $gift = $wpdb->get_row($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}giftloop_company_gifts WHERE id = %d",
    $gift_id
  ));
  
  if ($gift) {
    giftloop_create_notification_from_template($user_id, 'company_gift_claimed', [
      'gift_title' => $gift->title
    ]);
  }
}

// Daily ticket reminder
add_action('wp_loaded', 'giftloop_check_daily_ticket_reminder');
function giftloop_check_daily_ticket_reminder() {
  if (!is_user_logged_in()) {
    return;
  }
  
  $user_id = get_current_user_id();
  $user_data = giftloop_get_user_data($user_id);
  
  // Check if user hasn't claimed today and it's a new day
  if ($user_data->daily_claim_date !== date('Y-m-d')) {
    // Check if we already sent a reminder today
    $today_reminder = giftloop_get_user_notifications($user_id, 1, false);
    $sent_today = false;
    
    foreach ($today_reminder as $notification) {
      if ($notification->type === 'daily_ticket' && 
          date('Y-m-d', strtotime($notification->created_at)) === date('Y-m-d')) {
        $sent_today = true;
        break;
      }
    }
    
    if (!$sent_today) {
      giftloop_create_notification_from_template($user_id, 'daily_ticket');
    }
  }
}

// Clean up old notifications (keep last 100)
add_action('wp_scheduled_delete', 'giftloop_cleanup_old_notifications');
function giftloop_cleanup_old_notifications() {
  global $wpdb;
  
  $wpdb->query(
    "DELETE n1 FROM {$wpdb->prefix}giftloop_notifications n1
     INNER JOIN {$wpdb->prefix}giftloop_notifications n2
     WHERE n1.id < n2.id 
     AND n1.user_id = n2.user_id
     AND (
       SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_notifications n3 
       WHERE n3.user_id = n1.user_id AND n3.id > n1.id
     ) >= 100"
  );
}
