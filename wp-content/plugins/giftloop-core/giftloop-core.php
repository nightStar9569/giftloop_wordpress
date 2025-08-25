<?php
/**
 * Plugin Name: GiftLoop Core
 * Description: Core logic for GiftLoop (users, gifts, tickets, notifications).
 * Version: 1.0.0
 */
if (!defined('ABSPATH')) exit;

register_activation_hook(__FILE__, function() {
  require_once __DIR__ . '/inc/db.php';
  require_once __DIR__ . '/inc/auth-helpers.php';
  require_once __DIR__ . '/inc/security.php';
  giftloop_core_create_tables();
  giftloop_create_auth_logs_table();
  giftloop_create_security_logs_table();
  
  // Trigger custom activation hook
  do_action('giftloop_core_activated');
});

register_deactivation_hook(__FILE__, function() {
  // Trigger custom deactivation hook
  do_action('giftloop_core_deactivated');
});

// Include helper functions
require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/notifications.php';
require_once __DIR__ . '/inc/tickets.php';
// require_once __DIR__ . '/inc/admin.php'; // Commented out to avoid function conflicts
require_once __DIR__ . '/inc/admin-dashboard.php';
require_once __DIR__ . '/inc/cron-jobs.php';
require_once __DIR__ . '/inc/auth-helpers.php';
require_once __DIR__ . '/inc/security.php';

add_action('init', function() {
  require_once __DIR__ . '/inc/cpt-gift.php';
  giftloop_register_cpt_gift();
});

add_action('rest_api_init', function() {
  require_once __DIR__ . '/inc/rest.php';
  giftloop_core_register_routes();
});
