<?php
function giftloop_company_register_routes() {
  // Company gift management routes
  register_rest_route('giftloop/v1', '/company-gifts', [
    'methods' => 'GET',
    'callback' => 'giftloop_company_gifts_list',
    'permission_callback' => '__return_true'
  ]);
  
  register_rest_route('giftloop/v1', '/company-gifts/(?P<id>\\d+)', [
    'methods' => 'GET',
    'callback' => 'giftloop_company_gift_get',
    'permission_callback' => '__return_true'
  ]);
  
  register_rest_route('giftloop/v1', '/company-gifts/(?P<id>\\d+)/participate', [
    'methods' => 'POST',
    'callback' => 'giftloop_company_gift_participate',
    'permission_callback' => 'is_user_logged_in'
  ]);
  
  // Company dashboard routes
  register_rest_route('giftloop/v1', '/company/dashboard', [
    'methods' => 'GET',
    'callback' => 'giftloop_company_dashboard',
    'permission_callback' => 'giftloop_is_company_user'
  ]);
  
  register_rest_route('giftloop/v1', '/company/gifts', [
    'methods' => ['GET', 'POST'],
    'callback' => 'giftloop_company_manage_gifts',
    'permission_callback' => 'giftloop_is_company_user'
  ]);
}

function giftloop_company_gifts_list($request) {
  global $wpdb;
  
  $page = max(1, intval($request->get_param('page') ?? 1));
  $per_page = 20;
  $offset = ($page - 1) * $per_page;
  $category = sanitize_text_field($request->get_param('category') ?? '');
  
  $gifts = [];
  $total = 0;
  
  // Check if the company gifts table exists before querying it
  $table = $wpdb->prefix . 'giftloop_company_gifts';
  if ($wpdb->get_var("SHOW TABLES LIKE '$table'") == $table) {
    
    $where_conditions = [
      "status = 'active'",
      "start_date <= CURDATE()",
      "end_date >= CURDATE()",
      "total_claimed < total_quantity"
    ];
    
    $where_values = [];
    
    if ($category) {
      $where_conditions[] = "category = %s";
      $where_values[] = $category;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    $gifts = $wpdb->get_results($wpdb->prepare(
      "SELECT *, 
       (total_quantity - total_claimed) as remaining,
       (claimed_today < daily_limit) as available_today
       FROM $table 
       WHERE $where_clause 
       ORDER BY created_at DESC 
       LIMIT %d OFFSET %d",
      array_merge($where_values, [$per_page, $offset])
    ));
    
    $total = $wpdb->get_var($wpdb->prepare(
      "SELECT COUNT(*) FROM $table WHERE $where_clause",
      $where_values
    ));
  }
  
  return [
    'success' => true,
    'gifts' => $gifts,
    'pagination' => [
      'page' => $page,
      'per_page' => $per_page,
      'total' => intval($total),
      'total_pages' => ceil($total / $per_page)
    ]
  ];
}

function giftloop_company_gift_get($request) {
  $gift_id = intval($request->get_param('id'));
  global $wpdb;
  
  $gift = null;
  
  // Check if the company gifts table exists before querying it
  $table = $wpdb->prefix . 'giftloop_company_gifts';
  if ($wpdb->get_var("SHOW TABLES LIKE '$table'") == $table) {
    $gift = $wpdb->get_row($wpdb->prepare(
      "SELECT *, 
       (total_quantity - total_claimed) as remaining,
       (claimed_today < daily_limit) as available_today
       FROM {$wpdb->prefix}giftloop_company_gifts 
       WHERE id = %d",
      $gift_id
    ));
  }
  
  if (!$gift) {
    return new WP_Error('not_found', 'Company gift not found', ['status' => 404]);
  }
  
  // Check if user can participate
  $can_participate = ['can_participate' => false, 'reason' => ''];
  
  if (is_user_logged_in()) {
    $user_id = get_current_user_id();
    $participation_check = giftloop_can_participate_lottery($user_id, $gift_id);
    $can_participate = $participation_check;
  } else {
    $can_participate['reason'] = 'Not logged in';
  }
  
  return [
    'success' => true,
    'gift' => $gift,
    'participation' => $can_participate
  ];
}

function giftloop_company_gift_participate($request) {
  $gift_id = intval($request->get_param('id'));
  $user_id = get_current_user_id();
  
  $result = giftloop_company_lottery_participate($user_id, $gift_id);
  
  if (!$result['success']) {
    return new WP_Error('participation_failed', $result['error'], ['status' => 400]);
  }
  
  return $result;
}

function giftloop_company_dashboard($request) {
  $user_id = get_current_user_id();
  $company_id = get_user_meta($user_id, 'company_id', true);
  
  if (!$company_id) {
    return new WP_Error('not_company', 'Not a company user', ['status' => 403]);
  }
  
  // Validate that the company_id is a positive integer
  if (!is_numeric($company_id) || intval($company_id) <= 0) {
    return new WP_Error('invalid_company', 'Invalid company ID', ['status' => 400]);
  }
  
  global $wpdb;
  
  // Get company statistics
  $stats = [
    'total_gifts' => 0,
    'active_gifts' => 0,
    'total_claims' => 0,
    'total_participants' => 0,
    'revenue_generated' => 0
  ];
  
  // Check if the required tables exist before querying them
  $gifts_table = $wpdb->prefix . 'giftloop_company_gifts';
  $claims_table = $wpdb->prefix . 'giftloop_company_claims';
  
  if ($wpdb->get_var("SHOW TABLES LIKE '$gifts_table'") == $gifts_table) {
    $stats['total_gifts'] = $wpdb->get_var($wpdb->prepare(
      "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_company_gifts WHERE company_id = %d",
      $company_id
    )) ?: 0;
    
    $stats['active_gifts'] = $wpdb->get_var($wpdb->prepare(
      "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_company_gifts 
       WHERE company_id = %d AND status = 'active' 
       AND start_date <= CURDATE() AND end_date >= CURDATE()",
      $company_id
    )) ?: 0;
  }
  
  if ($wpdb->get_var("SHOW TABLES LIKE '$gifts_table'") == $gifts_table && 
      $wpdb->get_var("SHOW TABLES LIKE '$claims_table'") == $claims_table) {
    
    $stats['total_claims'] = $wpdb->get_var($wpdb->prepare(
      "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_company_claims cc
       JOIN {$wpdb->prefix}giftloop_company_gifts cg ON cc.company_gift_id = cg.id
       WHERE cg.company_id = %d",
      $company_id
    )) ?: 0;
    
    $stats['total_participants'] = $wpdb->get_var($wpdb->prepare(
      "SELECT COUNT(DISTINCT cc.user_id) FROM {$wpdb->prefix}giftloop_company_claims cc
       JOIN {$wpdb->prefix}giftloop_company_gifts cg ON cc.company_gift_id = cg.id
       WHERE cg.company_id = %d",
      $company_id
    )) ?: 0;
  }
  
  // Recent activity
  $recent_claims = [];
  
  // Check if the company claims table exists before querying it
  $claims_table = $wpdb->prefix . 'giftloop_company_claims';
  if ($wpdb->get_var("SHOW TABLES LIKE '$claims_table'") == $claims_table) {
    $recent_claims = $wpdb->get_results($wpdb->prepare(
      "SELECT cc.*, cg.title as gift_title, u.display_name as user_name
       FROM {$wpdb->prefix}giftloop_company_claims cc
       JOIN {$wpdb->prefix}giftloop_company_gifts cg ON cc.company_gift_id = cg.id
       JOIN {$wpdb->users} u ON cc.user_id = u.ID
       WHERE cg.company_id = %d
       ORDER BY cc.claimed_at DESC
       LIMIT 10",
      $company_id
    ));
  }
  
  return [
    'success' => true,
    'stats' => $stats,
    'recent_claims' => $recent_claims
  ];
}

function giftloop_company_manage_gifts($request) {
  $user_id = get_current_user_id();
  $company_id = get_user_meta($user_id, 'company_id', true);
  
  if (!$company_id) {
    return new WP_Error('not_company', 'Not a company user', ['status' => 403]);
  }
  
  // Validate that the company_id is a positive integer
  if (!is_numeric($company_id) || intval($company_id) <= 0) {
    return new WP_Error('invalid_company', 'Invalid company ID', ['status' => 400]);
  }
  
  if ($request->get_method() === 'GET') {
    // List company's gifts
    global $wpdb;
    
    $gifts = [];
    
    // Check if the company gifts table exists before querying it
    $table_name = $wpdb->prefix . 'giftloop_company_gifts';
    if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") == $table_name) {
      $gifts = $wpdb->get_results($wpdb->prepare(
        "SELECT *, 
         (total_quantity - total_claimed) as remaining
         FROM {$wpdb->prefix}giftloop_company_gifts 
         WHERE company_id = %d 
         ORDER BY created_at DESC",
        $company_id
      ));
    }
    
    return [
      'success' => true,
      'gifts' => $gifts
    ];
  } else {
    // Create new gift
    $params = $request->get_params();
    
    $title = sanitize_text_field($params['title'] ?? '');
    $description = sanitize_textarea_field($params['description'] ?? '');
    $category = sanitize_text_field($params['category'] ?? '');
    $delivery_type = sanitize_text_field($params['delivery_type'] ?? 'digital');
    $total_quantity = intval($params['total_quantity'] ?? 0);
    $daily_limit = intval($params['daily_limit'] ?? 0);
    $start_date = sanitize_text_field($params['start_date'] ?? '');
    $end_date = sanitize_text_field($params['end_date'] ?? '');
    
    if (empty($title) || empty($category) || $total_quantity <= 0 || $daily_limit <= 0) {
      return new WP_Error('invalid_data', 'Missing required fields', ['status' => 400]);
    }
    
    global $wpdb;
    
    // Ensure the company gifts table exists before trying to insert
    $table_name = $wpdb->prefix . 'giftloop_company_gifts';
    if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
      // Table doesn't exist, create it
      require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
      $charset_collate = $wpdb->get_charset_collate();
      
      $sql = "CREATE TABLE $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        company_id bigint(20) NOT NULL,
        title varchar(255) NOT NULL,
        description text,
        category varchar(100) NOT NULL,
        images text,
        delivery_type enum('physical','digital','qr_code') NOT NULL,
        total_quantity int(11) NOT NULL,
        daily_limit int(11) NOT NULL,
        claimed_today int(11) DEFAULT 0,
        total_claimed int(11) DEFAULT 0,
        start_date date NOT NULL,
        end_date date NOT NULL,
        status enum('active','paused','ended') DEFAULT 'active',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY company_id (company_id),
        KEY status (status),
        KEY start_date (start_date),
        KEY end_date (end_date)
      ) $charset_collate;";
      
      dbDelta($sql);
    }
    
    try {
      $result = $wpdb->insert($wpdb->prefix . 'giftloop_company_gifts', [
        'company_id' => $company_id,
        'title' => $title,
        'description' => $description,
        'category' => $category,
        'delivery_type' => $delivery_type,
        'total_quantity' => $total_quantity,
        'daily_limit' => $daily_limit,
        'start_date' => $start_date,
        'end_date' => $end_date,
        'status' => 'active'
      ]);
      
      if ($result && $wpdb->insert_id) {
        return [
          'success' => true,
          'gift_id' => $wpdb->insert_id
        ];
      } else {
        return new WP_Error('creation_failed', 'Failed to create gift: ' . $wpdb->last_error, ['status' => 500]);
      }
    } catch (Exception $e) {
      return new WP_Error('creation_failed', 'Database error: ' . $e->getMessage(), ['status' => 500]);
    }
  }
}

function giftloop_is_company_user() {
  if (!is_user_logged_in()) {
    return false;
  }
  
  $user_id = get_current_user_id();
  $company_id = get_user_meta($user_id, 'company_id', true);
  
  return !empty($company_id);
}