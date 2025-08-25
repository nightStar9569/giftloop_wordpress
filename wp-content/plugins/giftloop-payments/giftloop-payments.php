<?php
/**
 * Plugin Name: GiftLoop Payments
 * Description: Payment and upcharge logic for GiftLoop.
 * Version: 1.0.0
 */
if (!defined('ABSPATH')) exit;

// Include Stripe PHP SDK (you would need to install this via Composer)
// composer require stripe/stripe-php
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

require_once __DIR__ . '/inc/stripe-integration.php';

// Create payment tables on activation
register_activation_hook(__FILE__, function() {
    if (function_exists('giftloop_create_payments_table')) {
        giftloop_create_payments_table();
    }
});

add_action('rest_api_init', function() {
  require_once __DIR__ . '/inc/stripe.php';
  if (function_exists('giftloop_payments_register_routes')) {
      giftloop_payments_register_routes();
  }
});
