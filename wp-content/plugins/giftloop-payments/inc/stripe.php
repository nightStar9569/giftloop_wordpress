<?php
function giftloop_payments_register_routes() {
  register_rest_route('giftloop/v1', '/payments/upcharge', [
    'methods' => 'POST',
    'callback' => 'giftloop_rest_upcharge',
    'permission_callback' => 'is_user_logged_in'
  ]);
}
