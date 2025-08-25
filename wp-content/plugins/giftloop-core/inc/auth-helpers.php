<?php
// Authentication helper functions for GiftLoop

// Prevent any output before authentication endpoints
add_action('rest_api_init', function() {
    // Add a filter to clean output buffer for auth endpoints
    add_filter('rest_pre_serve_request', function($served, $result, $request, $server) {
        $route = $request->get_route();
        
        // Clean buffer for our auth endpoints
        if (strpos($route, '/giftloop/v1/auth/') !== false) {
            if (ob_get_level()) {
                ob_clean();
            }
            
            // Ensure no warnings or notices are output
            $old_error_reporting = error_reporting(0);
            
            // Restore after processing
            add_filter('rest_post_serve_request', function() use ($old_error_reporting) {
                error_reporting($old_error_reporting);
            });
        }
        
        return $served;
    }, 10, 4);
});

// Add proper CORS headers for API requests
add_action('rest_api_init', function() {
    remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');
    add_filter('rest_pre_serve_request', function($value) {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Headers: Authorization, Content-Type, X-WP-Nonce');
        
        return $value;
    });
});

// Enhanced user validation
function giftloop_validate_user_registration($username, $email, $password) {
    $errors = [];
    
    // Username validation
    if (empty($username)) {
        $errors[] = 'Username is required';
    } elseif (strlen($username) < 3) {
        $errors[] = 'Username must be at least 3 characters long';
    } elseif (!validate_username($username)) {
        $errors[] = 'Username contains invalid characters';
    } elseif (username_exists($username)) {
        $errors[] = 'Username already exists';
    }
    
    // Email validation
    if (empty($email)) {
        $errors[] = 'Email is required';
    } elseif (!is_email($email)) {
        $errors[] = 'Invalid email address';
    } elseif (email_exists($email)) {
        $errors[] = 'Email address is already registered';
    }
    
    // Password validation
    if (empty($password)) {
        $errors[] = 'Password is required';
    } elseif (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long';
    }
    
    // Check password strength
    if (!empty($password)) {
        $strength = giftloop_check_password_strength($password);
        if ($strength < 2) {
            $errors[] = 'Password is too weak. Please use a combination of letters, numbers, and special characters.';
        }
    }
    
    return $errors;
}

// Password strength checker
function giftloop_check_password_strength($password) {
    $strength = 0;
    
    // Length check
    if (strlen($password) >= 8) $strength++;
    if (strlen($password) >= 12) $strength++;
    
    // Character variety checks
    if (preg_match('/[a-z]/', $password)) $strength++;
    if (preg_match('/[A-Z]/', $password)) $strength++;
    if (preg_match('/[0-9]/', $password)) $strength++;
    if (preg_match('/[^a-zA-Z0-9]/', $password)) $strength++;
    
    return $strength;
}

// Create user profile safely
function giftloop_create_user_profile($user_id, $additional_data = []) {
    global $wpdb;
    
    try {
        // Check if profile already exists
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}giftloop_users WHERE user_id = %d",
            $user_id
        ));
        
        if ($existing) {
            return true; // Profile already exists
        }
        
        // Create new profile
        $result = $wpdb->insert($wpdb->prefix . 'giftloop_users', [
            'user_id' => $user_id,
            'points' => 0,
            'tickets' => 1, // Welcome ticket
            'daily_claim_date' => null
        ]);
        
        if ($result === false) {
            error_log('Failed to create GiftLoop user profile for user ID: ' . $user_id);
            return false;
        }
        
        // Log welcome transaction
        $wpdb->insert($wpdb->prefix . 'giftloop_transactions', [
            'user_id' => $user_id,
            'type' => 'welcome_bonus',
            'amount' => 1,
            'balance_after' => 1,
            'description' => 'Welcome bonus ticket'
        ]);
        
        // Create welcome notification
        if (function_exists('giftloop_create_notification')) {
            giftloop_create_notification(
                $user_id,
                'welcome',
                'Welcome to GiftLoop!',
                'Welcome to GiftLoop! You have received 1 welcome ticket. Start by exploring the gift river!'
            );
        }
        
        return true;
        
    } catch (Exception $e) {
        error_log('Error creating GiftLoop user profile: ' . $e->getMessage());
        return false;
    }
}

// Sanitize avatar URL
function giftloop_sanitize_avatar_url($url) {
    if (empty($url)) {
        return '';
    }
    
    $url = esc_url_raw($url);
    
    // Validate that it's an image URL
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $extension = strtolower(pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
    
    if (!in_array($extension, $allowed_extensions)) {
        return '';
    }
    
    return $url;
}

// Enhanced login with better error handling
function giftloop_authenticate_user($username_or_email, $password) {
    try {
        // Remove any existing authentication filters that might interfere
        remove_action('authenticate', 'wp_authenticate_username_password', 20);
        remove_action('authenticate', 'wp_authenticate_email_password', 20);
        
        // Try username first
        $user = wp_authenticate_username_password(null, $username_or_email, $password);
        
        // If username failed and input looks like email, try email
        if (is_wp_error($user) && is_email($username_or_email)) {
            $user = wp_authenticate_email_password(null, $username_or_email, $password);
        }
        
        // Re-add the filters we removed
        add_action('authenticate', 'wp_authenticate_username_password', 20, 3);
        add_action('authenticate', 'wp_authenticate_email_password', 20, 3);
        
        return $user;
        
    } catch (Exception $e) {
        error_log('Authentication error: ' . $e->getMessage());
        return new WP_Error('authentication_error', 'An error occurred during authentication');
    }
}

// Log authentication attempts for security
function giftloop_log_auth_attempt($username_or_email, $success, $user_id = null) {
    global $wpdb;
    
    try {
        $wpdb->insert($wpdb->prefix . 'giftloop_auth_logs', [
            'username_or_email' => sanitize_text_field($username_or_email),
            'success' => $success ? 1 : 0,
            'user_id' => $user_id,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'created_at' => current_time('mysql')
        ]);
    } catch (Exception $e) {
        // Silently fail - don't break auth if logging fails
        error_log('Failed to log auth attempt: ' . $e->getMessage());
    }
}

// Create auth logs table
function giftloop_create_auth_logs_table() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'giftloop_auth_logs';
    $charset_collate = $wpdb->get_charset_collate();
    
    $sql = "CREATE TABLE $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        username_or_email varchar(255) NOT NULL,
        success tinyint(1) NOT NULL DEFAULT 0,
        user_id bigint(20) DEFAULT NULL,
        ip_address varchar(45) DEFAULT NULL,
        user_agent text DEFAULT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY success (success),
        KEY user_id (user_id),
        KEY created_at (created_at)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

// Rate limiting for authentication attempts
function giftloop_check_auth_rate_limit($ip_address) {
    global $wpdb;
    
    $attempts = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}giftloop_auth_logs 
         WHERE ip_address = %s 
         AND success = 0 
         AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)",
        $ip_address
    ));
    
    // Allow max 5 failed attempts per 15 minutes
    return $attempts < 5;
}

// Clean up old auth logs
function giftloop_cleanup_auth_logs() {
    global $wpdb;
    
    // Keep logs for 30 days
    $wpdb->query(
        "DELETE FROM {$wpdb->prefix}giftloop_auth_logs 
         WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)"
    );
}

// Schedule auth logs cleanup
if (!wp_next_scheduled('giftloop_cleanup_auth_logs')) {
    wp_schedule_event(time(), 'daily', 'giftloop_cleanup_auth_logs');
}

add_action('giftloop_cleanup_auth_logs', 'giftloop_cleanup_auth_logs');
