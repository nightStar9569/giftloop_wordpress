<?php
function giftloop_core_register_routes() {
  // Authentication
  register_rest_route('giftloop/v1', '/auth/login', [
    'methods' => 'POST',
    'callback' => 'giftloop_rest_auth_login',
    'permission_callback' => '__return_true'
  ]);

  register_rest_route('giftloop/v1', '/auth/register', [
    'methods' => 'POST',
    'callback' => 'giftloop_rest_auth_register',
    'permission_callback' => '__return_true'
  ]);

  register_rest_route('giftloop/v1', '/auth/logout', [
    'methods' => 'POST',
    'callback' => 'giftloop_rest_auth_logout',
    'permission_callback' => '__return_true'
  ]);

  // User data
  register_rest_route('giftloop/v1', '/user/profile', [
    'methods' => 'GET',
    'callback' => 'giftloop_rest_user_profile',
    'permission_callback' => 'is_user_logged_in'
  ]);

  register_rest_route('giftloop/v1', '/user/profile', [
    'methods' => 'POST',
    'callback' => 'giftloop_rest_user_profile_update',
    'permission_callback' => 'is_user_logged_in'
  ]);

  // Tickets and points
  register_rest_route('giftloop/v1', '/tickets/balance', [
    'methods' => 'GET',
    'callback' => 'giftloop_rest_tickets_balance',
    'permission_callback' => 'is_user_logged_in'
  ]);

  register_rest_route('giftloop/v1', '/tickets/claim-daily', [
    'methods' => 'POST',
    'callback' => 'giftloop_rest_tickets_claim',
    'permission_callback' => 'is_user_logged_in'
  ]);

  // Gifts
  register_rest_route('giftloop/v1', '/gifts', [
    'methods' => 'GET',
    'callback' => 'giftloop_rest_gifts_list',
    'permission_callback' => 'is_user_logged_in'
  ]);

  register_rest_route('giftloop/v1', '/gifts', [
    'methods' => 'POST',
    'callback' => 'giftloop_rest_gift_create',
    'permission_callback' => 'is_user_logged_in'
  ]);

  register_rest_route('giftloop/v1', '/gifts/(?P<id>\\d+)', [
    'methods' => 'GET',
    'callback' => 'giftloop_rest_gift_get',
    'permission_callback' => 'is_user_logged_in'
  ]);

  register_rest_route('giftloop/v1', '/gifts/(?P<id>\\d+)/(receive|decline|reregift)', [
    'methods' => 'POST',
    'callback' => 'giftloop_rest_gift_action',
    'permission_callback' => 'is_user_logged_in'
  ]);

  // Company gifts (River of Gifts)
  register_rest_route('giftloop/v1', '/company-gifts', [
    'methods' => 'GET',
    'callback' => 'giftloop_rest_company_gifts_list',
    'permission_callback' => 'is_user_logged_in'
  ]);

  register_rest_route('giftloop/v1', '/company-gifts/random', [
    'methods' => 'GET',
    'callback' => 'giftloop_rest_company_gift_random',
    'permission_callback' => 'is_user_logged_in'
  ]);

  register_rest_route('giftloop/v1', '/company-gifts/(?P<id>\\d+)/claim', [
    'methods' => 'POST',
    'callback' => 'giftloop_rest_company_gift_claim',
    'permission_callback' => 'is_user_logged_in'
  ]);

  // Notifications
  register_rest_route('giftloop/v1', '/notifications', [
    'methods' => 'GET',
    'callback' => 'giftloop_rest_notifications',
    'permission_callback' => 'is_user_logged_in'
  ]);

  register_rest_route('giftloop/v1', '/notifications/(?P<id>\\d+)/read', [
    'methods' => 'POST',
    'callback' => 'giftloop_rest_notification_read',
    'permission_callback' => 'is_user_logged_in'
  ]);

  // User history
  register_rest_route('giftloop/v1', '/user/history', [
    'methods' => 'GET',
    'callback' => 'giftloop_rest_user_history',
    'permission_callback' => 'is_user_logged_in'
  ]);
}

// Authentication endpoints
function giftloop_rest_auth_login($request) {
  // Prevent any output before JSON response
  if (ob_get_level()) {
    ob_clean();
  }
  
  try {
    // Rate limiting check
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!giftloop_check_auth_rate_limit($ip_address)) {
      return new WP_Error('rate_limit_exceeded', 'Too many login attempts. Please try again later.', ['status' => 429]);
    }
    
    $params = $request->get_params();
    $username_or_email = sanitize_text_field($params['username'] ?? '');
    $password = $params['password'] ?? '';

    if (empty($username_or_email) || empty($password)) {
      return new WP_Error('missing_credentials', 'Username and password are required', ['status' => 400]);
    }

    // Use enhanced authentication helper
    $user = giftloop_authenticate_user($username_or_email, $password);

    if (is_wp_error($user)) {
      // Log failed attempt
      giftloop_log_auth_attempt($username_or_email, false);
      return new WP_Error('invalid_credentials', 'Invalid email/username or password', ['status' => 401]);
    }

    // Set user as logged in
    wp_set_current_user($user->ID);
    wp_set_auth_cookie($user->ID, true); // Remember user

    // Log successful login
    giftloop_log_auth_attempt($username_or_email, true, $user->ID);

    // Get user's GiftLoop data
    $user_data = function_exists('giftloop_get_user_data') ? giftloop_get_user_data($user->ID) : null;

    // Ensure user has GiftLoop profile
    if (!$user_data) {
      giftloop_create_user_profile($user->ID);
      $user_data = giftloop_get_user_data($user->ID);
    }

    return [
      'success' => true,
      'message' => 'Login successful',
      'user' => [
        'id' => $user->ID,
        'username' => $user->user_login,
        'display_name' => $user->display_name,
        'email' => $user->user_email,
        'first_name' => get_user_meta($user->ID, 'first_name', true),
        'last_name' => get_user_meta($user->ID, 'last_name', true),
        'birth_date' => get_user_meta($user->ID, 'birth_date', true),
        'avatar_url' => get_user_meta($user->ID, 'avatar_url', true),
        'points' => $user_data ? $user_data->points : 0,
        'tickets' => $user_data ? $user_data->tickets : 0,
        'daily_claim_date' => $user_data ? $user_data->daily_claim_date : null
      ]
    ];

  } catch (Exception $e) {
    error_log('GiftLoop login error: ' . $e->getMessage());
    return new WP_Error('login_error', 'An error occurred during login', ['status' => 500]);
  }
}

function giftloop_rest_auth_register($request) {
  // Prevent any output before JSON response
  if (ob_get_level()) {
    ob_clean();
  }
  
  // Ensure all required functions exist
  if (!function_exists('giftloop_check_auth_rate_limit')) {
    error_log('GiftLoop: giftloop_check_auth_rate_limit function not found');
    return new WP_Error('system_error', 'System configuration error', ['status' => 500]);
  }
  
  if (!function_exists('giftloop_validate_user_registration')) {
    error_log('GiftLoop: giftloop_validate_user_registration function not found');
    return new WP_Error('system_error', 'System configuration error', ['status' => 500]);
  }
  
  if (!function_exists('giftloop_create_user_profile')) {
    error_log('GiftLoop: giftloop_create_user_profile function not found');
    return new WP_Error('system_error', 'System configuration error', ['status' => 500]);
  }
  
  try {
    // Rate limiting check
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!giftloop_check_auth_rate_limit($ip_address)) {
      return new WP_Error('rate_limit_exceeded', 'Too many registration attempts. Please try again later.', ['status' => 429]);
    }
    
    $params = $request->get_params();
    $username = sanitize_text_field($params['username'] ?? '');
    $email = sanitize_email($params['email'] ?? '');
    $password = $params['password'] ?? '';
    $first_name = sanitize_text_field($params['first_name'] ?? '');
    $last_name = sanitize_text_field($params['last_name'] ?? '');
    $birth_date = sanitize_text_field($params['birth_date'] ?? '');
    $avatar_url = function_exists('giftloop_sanitize_avatar_url') 
      ? giftloop_sanitize_avatar_url($params['avatar_url'] ?? '')
      : esc_url_raw($params['avatar_url'] ?? '');

    // Enhanced validation using helper
    $validation_errors = giftloop_validate_user_registration($username, $email, $password);
    if (!empty($validation_errors)) {
      // Log failed attempt
      giftloop_log_auth_attempt($username, false);
      return new WP_Error('validation_failed', implode(' ', $validation_errors), ['status' => 400]);
    }

    // Create WordPress user
    $user_id = wp_create_user($username, $password, $email);
    if (is_wp_error($user_id)) {
      // Log failed attempt
      giftloop_log_auth_attempt($username, false);
      return new WP_Error('registration_failed', $user_id->get_error_message(), ['status' => 400]);
    }

    // Create GiftLoop user profile using helper
    if (!giftloop_create_user_profile($user_id)) {
      // Rollback user creation if profile creation fails
      wp_delete_user($user_id);
      return new WP_Error('profile_creation_failed', 'Failed to create user profile', ['status' => 500]);
    }

    // Set additional user meta
    if (!empty($first_name)) {
      update_user_meta($user_id, 'first_name', $first_name);
    }
    if (!empty($last_name)) {
      update_user_meta($user_id, 'last_name', $last_name);
    }
    if (!empty($birth_date)) {
      update_user_meta($user_id, 'birth_date', $birth_date);
    }
    if (!empty($avatar_url)) {
      update_user_meta($user_id, 'avatar_url', $avatar_url);
    }

    // Set display name from first and last name
    $display_name = trim($first_name . ' ' . $last_name);
    if (!empty($display_name)) {
      wp_update_user([
        'ID' => $user_id,
        'display_name' => $display_name
      ]);
    }

    // Log the user in
    $user = get_userdata($user_id);
    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id, true); // Remember user

    // Log successful registration
    giftloop_log_auth_attempt($username, true, $user_id);

    // Get fresh user data
    $user_data = function_exists('giftloop_get_user_data') 
      ? giftloop_get_user_data($user_id)
      : null;

    return [
      'success' => true,
      'message' => 'Registration successful',
      'user' => [
        'id' => $user->ID,
        'username' => $user->user_login,
        'display_name' => $user->display_name ?: $display_name,
        'email' => $user->user_email,
        'first_name' => get_user_meta($user_id, 'first_name', true),
        'last_name' => get_user_meta($user_id, 'last_name', true),
        'birth_date' => get_user_meta($user_id, 'birth_date', true),
        'avatar_url' => get_user_meta($user_id, 'avatar_url', true),
        'points' => $user_data ? $user_data->points : 0,
        'tickets' => $user_data ? $user_data->tickets : 1,
        'daily_claim_date' => $user_data ? $user_data->daily_claim_date : null
      ]
    ];

  } catch (Exception $e) {
    error_log('GiftLoop registration error: ' . $e->getMessage());
    return new WP_Error('registration_error', 'An error occurred during registration', ['status' => 500]);
  }
}

function giftloop_rest_auth_logout($request) {
  // Prevent any output before JSON response
  if (ob_get_level()) {
    ob_clean();
  }
  
  try {
    wp_logout();
    return [
      'success' => true,
      'message' => 'Logout successful'
    ];
  } catch (Exception $e) {
    error_log('GiftLoop logout error: ' . $e->getMessage());
    return new WP_Error('logout_error', 'An error occurred during logout', ['status' => 500]);
  }
}

// User profile
function giftloop_rest_user_profile($request) {
  $user_id = get_current_user_id();
  $user_data = giftloop_get_user_data($user_id);
  $user = get_userdata($user_id);

  return [
    'id' => $user->ID,
    'username' => $user->user_login,
    'display_name' => $user->display_name,
    'email' => $user->user_email,
    'first_name' => get_user_meta($user_id, 'first_name', true),
    'last_name' => get_user_meta($user_id, 'last_name', true),
    'birth_date' => get_user_meta($user_id, 'birth_date', true),
    'avatar_url' => get_user_meta($user_id, 'avatar_url', true),
    'points' => $user_data->points,
    'tickets' => $user_data->tickets,
    'daily_claim_date' => $user_data->daily_claim_date
  ];
}

function giftloop_rest_user_profile_update($request) {
  $user_id = get_current_user_id();
  $params = $request->get_params();
  
  $update_data = [];
  $user_meta = [];
  
  // Update WordPress user data
  if (isset($params['display_name'])) {
    $update_data['display_name'] = sanitize_text_field($params['display_name']);
  }
  
  if (isset($params['email'])) {
    $email = sanitize_email($params['email']);
    if (is_email($email) && email_exists($email) !== $user_id) {
      return new WP_Error('email_exists', 'Email already exists', ['status' => 400]);
    }
    $update_data['user_email'] = $email;
  }
  
  // Update user meta
  if (isset($params['first_name'])) {
    $user_meta['first_name'] = sanitize_text_field($params['first_name']);
  }
  
  if (isset($params['last_name'])) {
    $user_meta['last_name'] = sanitize_text_field($params['last_name']);
  }
  
  if (isset($params['birth_date'])) {
    $user_meta['birth_date'] = sanitize_text_field($params['birth_date']);
  }
  
  if (isset($params['avatar_url'])) {
    $user_meta['avatar_url'] = esc_url_raw($params['avatar_url']);
  }
  
  // Update WordPress user
  if (!empty($update_data)) {
    $update_data['ID'] = $user_id;
    $result = wp_update_user($update_data);
    if (is_wp_error($result)) {
      return new WP_Error('update_failed', $result->get_error_message(), ['status' => 400]);
    }
  }
  
  // Update user meta
  foreach ($user_meta as $key => $value) {
    update_user_meta($user_id, $key, $value);
  }
  
  // Get updated user data
  $user = get_userdata($user_id);
  $user_data = giftloop_get_user_data($user_id);
  
  return [
    'success' => true,
    'user' => [
      'id' => $user->ID,
      'username' => $user->user_login,
      'display_name' => $user->display_name,
      'email' => $user->user_email,
      'first_name' => get_user_meta($user_id, 'first_name', true),
      'last_name' => get_user_meta($user_id, 'last_name', true),
      'birth_date' => get_user_meta($user_id, 'birth_date', true),
      'avatar_url' => get_user_meta($user_id, 'avatar_url', true),
      'points' => $user_data->points,
      'tickets' => $user_data->tickets,
      'daily_claim_date' => $user_data->daily_claim_date
    ]
  ];
}

// Tickets and points
function giftloop_rest_tickets_balance($request) {
  $user_id = get_current_user_id();
  $user_data = giftloop_get_user_data($user_id);

  return [
    'points' => $user_data->points,
    'tickets' => $user_data->tickets,
    'daily_claim_date' => $user_data->daily_claim_date,
    'can_claim_daily' => $user_data->daily_claim_date !== date('Y-m-d')
  ];
}

function giftloop_rest_tickets_claim($request) {
  $user_id = get_current_user_id();
  $user_data = giftloop_get_user_data($user_id);

  if ($user_data->daily_claim_date === date('Y-m-d')) {
    return new WP_Error('already_claimed', 'Daily ticket already claimed today', ['status' => 400]);
  }

  global $wpdb;
  $wpdb->update(
    $wpdb->prefix . 'giftloop_users',
    [
      'tickets' => $user_data->tickets + 1,
      'daily_claim_date' => date('Y-m-d')
    ],
    ['user_id' => $user_id]
  );

  // Log transaction
  $wpdb->insert($wpdb->prefix . 'giftloop_transactions', [
    'user_id' => $user_id,
    'type' => 'daily_claim',
    'amount' => 1,
    'balance_after' => $user_data->tickets + 1,
    'description' => 'Daily ticket claim'
  ]);

  return [
    'success' => true,
    'tickets' => $user_data->tickets + 1
  ];
}

// Gifts
function giftloop_rest_gifts_list($request) {
  global $wpdb;
  $user_id = get_current_user_id();
  $status = $request->get_param('status') ?? 'available';
  $category = $request->get_param('category') ?? '';
  $page = max(1, intval($request->get_param('page') ?? 1));
  $per_page = 20;
  $offset = ($page - 1) * $per_page;

  $where_conditions = ['1=1'];
  $where_values = [];

  if ($status !== 'all') {
    $where_conditions[] = 'status = %s';
    $where_values[] = $status;
  }

  if ($category) {
    $where_conditions[] = 'category = %s';
    $where_values[] = $category;
  }

  $where_clause = implode(' AND ', $where_conditions);
  $table = $wpdb->prefix . 'giftloop_gifts';

  $gifts = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM $table WHERE $where_clause ORDER BY created_at DESC LIMIT %d OFFSET %d",
    array_merge($where_values, [$per_page, $offset])
  ));

  $total = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM $table WHERE $where_clause",
    $where_values
  ));

  return [
    'gifts' => $gifts,
    'pagination' => [
      'page' => $page,
      'per_page' => $per_page,
      'total' => intval($total),
      'total_pages' => ceil($total / $per_page)
    ]
  ];
}

function giftloop_rest_gift_create($request) {
  $user_id = get_current_user_id();
  $params = $request->get_params();

  $title = sanitize_text_field($params['title'] ?? '');
  $description = sanitize_textarea_field($params['description'] ?? '');
  $category = sanitize_text_field($params['category'] ?? '');
  $value = intval($params['value'] ?? 0);
  $images = $params['images'] ?? [];

  if (empty($title) || empty($category) || $value <= 0) {
    return new WP_Error('invalid_data', 'Title, category, and value are required', ['status' => 400]);
  }

  global $wpdb;
  $result = $wpdb->insert($wpdb->prefix . 'giftloop_gifts', [
    'user_id' => $user_id,
    'title' => $title,
    'description' => $description,
    'category' => $category,
    'value' => $value,
    'images' => json_encode($images),
    'status' => 'available'
  ]);

  if (!$result) {
    return new WP_Error('insert_failed', 'Failed to create gift', ['status' => 500]);
  }

  $gift_id = $wpdb->insert_id;

  // Add ticket for gift creation
  giftloop_update_user_tickets($user_id, 1, 'gift_creation', "Gift created: $title");

  return [
    'success' => true,
    'gift_id' => $gift_id
  ];
}

function giftloop_rest_gift_get($request) {
  $gift_id = intval($request->get_param('id'));
  global $wpdb;
  
  $gift = $wpdb->get_row($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}giftloop_gifts WHERE id = %d",
    $gift_id
  ));

  if (!$gift) {
    return new WP_Error('not_found', 'Gift not found', ['status' => 404]);
  }

  return $gift;
}

function giftloop_rest_gift_action($request) {
  $gift_id = intval($request->get_param('id'));
  $action = $request->get_param('action');
  $user_id = get_current_user_id();

  global $wpdb;
  $gift = $wpdb->get_row($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}giftloop_gifts WHERE id = %d",
    $gift_id
  ));

  if (!$gift) {
    return new WP_Error('not_found', 'Gift not found', ['status' => 404]);
  }

  if ($gift->status !== 'available') {
    return new WP_Error('invalid_status', 'Gift is not available', ['status' => 400]);
  }

  switch ($action) {
    case 'receive':
      if ($gift->user_id === $user_id) {
        return new WP_Error('invalid_action', 'Cannot receive your own gift', ['status' => 400]);
      }

      $wpdb->update(
        $wpdb->prefix . 'giftloop_gifts',
        [
          'status' => 'received',
          'receiver_id' => $user_id,
          'received_at' => current_time('mysql')
        ],
        ['id' => $gift_id]
      );

      // Add points to receiver
      giftloop_update_user_points($user_id, $gift->value, 'gift_received', "Received gift: {$gift->title}");

      // Create notification for gift owner
      giftloop_create_notification($gift->user_id, 'gift_received', 'Gift Received', "Your gift '{$gift->title}' has been received!");

      break;

    case 'decline':
      if ($gift->user_id === $user_id) {
        return new WP_Error('invalid_action', 'Cannot decline your own gift', ['status' => 400]);
      }

      $wpdb->update(
        $wpdb->prefix . 'giftloop_gifts',
        [
          'status' => 'declined',
          'receiver_id' => $user_id,
          'declined_at' => current_time('mysql')
        ],
        ['id' => $gift_id]
      );

      // Create notification for gift owner
      giftloop_create_notification($gift->user_id, 'gift_declined', 'Gift Declined', "Your gift '{$gift->title}' has been declined.");

      break;

    case 'reregift':
      if ($gift->user_id !== $user_id) {
        return new WP_Error('invalid_action', 'Only gift owner can re-gift', ['status' => 400]);
      }

      $wpdb->update(
        $wpdb->prefix . 'giftloop_gifts',
        [
          'status' => 'available',
          'receiver_id' => null,
          'received_at' => null,
          'declined_at' => null
        ],
        ['id' => $gift_id]
      );

      break;

    default:
      return new WP_Error('invalid_action', 'Invalid action', ['status' => 400]);
  }

  return ['success' => true];
}

// Company gifts (River of Gifts)
function giftloop_rest_company_gifts_list($request) {
  global $wpdb;
  $table = $wpdb->prefix . 'giftloop_company_gifts';
  
  $gifts = $wpdb->get_results(
    "SELECT * FROM $table WHERE status = 'active' AND start_date <= CURDATE() AND end_date >= CURDATE() ORDER BY created_at DESC"
  );

  return ['gifts' => $gifts];
}

function giftloop_rest_company_gift_random($request) {
  global $wpdb;
  $table = $wpdb->prefix . 'giftloop_company_gifts';
  
  $gift = $wpdb->get_row(
    "SELECT * FROM $table WHERE status = 'active' AND start_date <= CURDATE() AND end_date >= CURDATE() AND claimed_today < daily_limit ORDER BY RAND() LIMIT 1"
  );

  if (!$gift) {
    return new WP_Error('no_gifts', 'No gifts available at the moment', ['status' => 404]);
  }

  return $gift;
}

function giftloop_rest_company_gift_claim($request) {
  $gift_id = intval($request->get_param('id'));
  $user_id = get_current_user_id();

  global $wpdb;
  $gift = $wpdb->get_row($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}giftloop_company_gifts WHERE id = %d",
    $gift_id
  ));

  if (!$gift || $gift->status !== 'active') {
    return new WP_Error('not_found', 'Gift not available', ['status' => 404]);
  }

  // Check if user already claimed this gift today
  $existing_claim = $wpdb->get_row($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}giftloop_company_claims WHERE user_id = %d AND company_gift_id = %d AND DATE(claimed_at) = CURDATE()",
    $user_id, $gift_id
  ));

  if ($existing_claim) {
    return new WP_Error('already_claimed', 'Already claimed this gift today', ['status' => 400]);
  }

  // Check daily limit
  if ($gift->claimed_today >= $gift->daily_limit) {
    return new WP_Error('daily_limit', 'Daily limit reached for this gift', ['status' => 400]);
  }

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
  giftloop_create_notification($user_id, 'company_gift_claimed', 'Gift Claimed!', "You've successfully claimed '{$gift->title}'!");

  return ['success' => true];
}

// Notifications
function giftloop_rest_notifications($request) {
  $user_id = get_current_user_id();
  global $wpdb;
  
  $notifications = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}giftloop_notifications WHERE user_id = %d ORDER BY created_at DESC LIMIT 50",
    $user_id
  ));

  return ['notifications' => $notifications];
}

function giftloop_rest_notification_read($request) {
  $notification_id = intval($request->get_param('id'));
  $user_id = get_current_user_id();

  global $wpdb;
  $result = $wpdb->update(
    $wpdb->prefix . 'giftloop_notifications',
    ['is_read' => 1],
    ['id' => $notification_id, 'user_id' => $user_id]
  );

  return ['success' => $result > 0];
}

// User history
function giftloop_rest_user_history($request) {
  $user_id = get_current_user_id();
  $type = $request->get_param('type') ?? 'all';
  global $wpdb;

  $history = [];

  if ($type === 'all' || $type === 'gifts') {
    // Sent gifts
    $sent_gifts = $wpdb->get_results($wpdb->prepare(
      "SELECT * FROM {$wpdb->prefix}giftloop_gifts WHERE user_id = %d ORDER BY created_at DESC",
      $user_id
    ));

    // Received gifts
    $received_gifts = $wpdb->get_results($wpdb->prepare(
      "SELECT * FROM {$wpdb->prefix}giftloop_gifts WHERE receiver_id = %d ORDER BY created_at DESC",
      $user_id
    ));

    $history['gifts'] = [
      'sent' => $sent_gifts,
      'received' => $received_gifts
    ];
  }

  if ($type === 'all' || $type === 'company_gifts') {
    $company_claims = $wpdb->get_results($wpdb->prepare(
      "SELECT c.*, g.title, g.description, g.category FROM {$wpdb->prefix}giftloop_company_claims c 
       JOIN {$wpdb->prefix}giftloop_company_gifts g ON c.company_gift_id = g.id 
       WHERE c.user_id = %d ORDER BY c.claimed_at DESC",
      $user_id
    ));

    $history['company_gifts'] = $company_claims;
  }

  if ($type === 'all' || $type === 'transactions') {
    $transactions = $wpdb->get_results($wpdb->prepare(
      "SELECT * FROM {$wpdb->prefix}giftloop_transactions WHERE user_id = %d ORDER BY created_at DESC",
      $user_id
    ));

    $history['transactions'] = $transactions;
  }

  return $history;
}


