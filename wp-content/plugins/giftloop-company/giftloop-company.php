<?php
/**
 * Plugin Name: GiftLoop Company
 * Description: Company gifts and "River of Gifts" management.
 * Version: 1.0.0
 */
if (!defined('ABSPATH')) exit;

add_action('init', function() {
  require_once __DIR__ . '/inc/cpt-company-gift.php';
  giftloop_register_cpt_company_gift();
});

add_action('rest_api_init', function() {
  require_once __DIR__ . '/inc/rest-company.php';
  giftloop_company_register_routes();
});

// Include lottery system
require_once __DIR__ . '/inc/lottery.php';
