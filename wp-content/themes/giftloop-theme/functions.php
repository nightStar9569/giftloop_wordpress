<?php
add_action('wp_enqueue_scripts', function () {
  // Common CSS + JS
  wp_enqueue_style('giftloop-style', get_template_directory_uri() . '/assets/css/style.css', [], '1.0');
  wp_enqueue_style('giftloop-river', get_template_directory_uri() . '/assets/css/river.css', ['giftloop-style'], '1.0');

  // Detect template and enqueue page-specific JS
  if (is_home() || is_front_page()) {
    wp_enqueue_script('giftloop-landing', get_template_directory_uri() . '/assets/js/script.js', ['jquery'], '1.0', true);
  }

  if (is_page('auth')) {
    wp_enqueue_script('giftloop-auth', get_template_directory_uri() . '/assets/js/auth.js', ['jquery', 'giftloop-notify', 'giftloop-api'], '1.0', true);
  }

  if (is_page('send-gift')) {
    wp_enqueue_script('giftloop-send', get_template_directory_uri() . '/assets/js/send-gift.js', ['jquery'], '1.0', true);
  }

  if (is_page('receive-random')) {
    wp_enqueue_script('giftloop-receive', get_template_directory_uri() . '/assets/js/receive-random.js', ['jquery'], '1.0', true);
  }

  if (is_page('river')) {
    wp_enqueue_script('giftloop-river', get_template_directory_uri() . '/assets/js/river.js', ['jquery'], '1.0', true);
    wp_enqueue_script('giftloop-slot', get_template_directory_uri() . '/assets/js/slot-machine.js', ['jquery', 'giftloop-river'], '1.0', true);
  }

  if (is_page('mypage')) {
    wp_enqueue_script('giftloop-mypage', get_template_directory_uri() . '/assets/js/mypage.js', ['jquery'], '1.0', true);
  }

  wp_enqueue_script(
    'giftloop-notify',
    get_template_directory_uri() . '/assets/js/notifications.js',
    ['jquery', 'giftloop-api'],
    '1.0',
    true
  );

  wp_enqueue_script(
    'giftloop-api',
    get_template_directory_uri() . '/assets/js/giftloop-api.js',
    ['jquery'],
    '1.0',
    true
  );
  
  // Localize script with nonce and other data
  wp_localize_script('giftloop-api', 'giftloopData', [
    'nonce' => wp_create_nonce('wp_rest'),
    'apiUrl' => home_url('/wp-json/giftloop/v1'),
    'wpApiUrl' => home_url('/wp-json/wp/v2'),
    'isLoggedIn' => is_user_logged_in(),
    'currentUser' => is_user_logged_in() ? wp_get_current_user()->ID : 0
  ]);
  
  // Also localize for auth script
  if (is_page('auth')) {
    wp_localize_script('giftloop-auth', 'giftloopData', [
      'nonce' => wp_create_nonce('wp_rest'),
      'apiUrl' => home_url('/wp-json/giftloop/v1'),
      'wpApiUrl' => home_url('/wp-json/wp/v2'),
      'isLoggedIn' => is_user_logged_in(),
      'currentUser' => is_user_logged_in() ? wp_get_current_user()->ID : 0
    ]);
  }
});
