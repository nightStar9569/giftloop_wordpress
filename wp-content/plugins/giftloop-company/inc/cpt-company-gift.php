<?php
function giftloop_register_cpt_company_gift() {
  $labels = [
    'name' => 'Company Gifts',
    'singular_name' => 'Company Gift',
    'menu_name' => 'Company Gifts',
    'add_new' => 'Add New Company Gift',
    'add_new_item' => 'Add New Company Gift',
    'edit_item' => 'Edit Company Gift',
    'new_item' => 'New Company Gift',
    'view_item' => 'View Company Gift',
    'search_items' => 'Search Company Gifts',
    'not_found' => 'No company gifts found',
    'not_found_in_trash' => 'No company gifts found in trash'
  ];

  $args = [
    'labels' => $labels,
    'public' => true,
    'publicly_queryable' => true,
    'show_ui' => true,
    'show_in_menu' => true,
    'query_var' => true,
    'rewrite' => ['slug' => 'company-gift'],
    'capability_type' => 'post',
    'has_archive' => true,
    'hierarchical' => false,
    'menu_position' => 6,
    'menu_icon' => 'dashicons-businessman',
    'supports' => ['title', 'editor', 'thumbnail', 'custom-fields'],
    'show_in_rest' => true
  ];

  register_post_type('company_gift', $args);
}

// Add meta boxes for company gift details
add_action('add_meta_boxes', 'giftloop_add_company_gift_meta_boxes');
function giftloop_add_company_gift_meta_boxes() {
  add_meta_box(
    'company_gift_details',
    'Company Gift Details',
    'giftloop_company_gift_details_callback',
    'company_gift',
    'normal',
    'high'
  );
}

function giftloop_company_gift_details_callback($post) {
  wp_nonce_field('giftloop_save_company_gift_meta', 'giftloop_company_gift_meta_nonce');
  
  $company_id = get_post_meta($post->ID, '_company_id', true);
  $category = get_post_meta($post->ID, '_gift_category', true);
  $delivery_type = get_post_meta($post->ID, '_delivery_type', true);
  $total_quantity = get_post_meta($post->ID, '_total_quantity', true);
  $daily_limit = get_post_meta($post->ID, '_daily_limit', true);
  $start_date = get_post_meta($post->ID, '_start_date', true);
  $end_date = get_post_meta($post->ID, '_end_date', true);
  $status = get_post_meta($post->ID, '_gift_status', true);
  
  $categories = [
    'food' => 'Food & Beverages',
    'cosmetics' => 'Cosmetics & Beauty',
    'electronics' => 'Electronics',
    'fashion' => 'Fashion & Accessories',
    'home' => 'Home & Living',
    'books' => 'Books & Media',
    'sports' => 'Sports & Outdoor',
    'events' => 'Events & Entertainment',
    'other' => 'Other'
  ];
  
  $delivery_types = [
    'physical' => 'Physical Delivery',
    'digital' => 'Digital Download',
    'qr_code' => 'QR Code',
    'coupon' => 'Coupon Code',
    'link' => 'Direct Link'
  ];
  
  $statuses = [
    'active' => 'Active',
    'paused' => 'Paused',
    'ended' => 'Ended'
  ];
  
  ?>
  <table class="form-table">
    <tr>
      <th><label for="company_id">Company ID</label></th>
      <td>
        <input type="number" name="company_id" id="company_id" value="<?php echo esc_attr($company_id); ?>" />
      </td>
    </tr>
    <tr>
      <th><label for="gift_category">Category</label></th>
      <td>
        <select name="gift_category" id="gift_category">
          <option value="">Select Category</option>
          <?php foreach ($categories as $key => $label): ?>
            <option value="<?php echo $key; ?>" <?php selected($category, $key); ?>>
              <?php echo $label; ?>
            </option>
          <?php endforeach; ?>
        </select>
      </td>
    </tr>
    <tr>
      <th><label for="delivery_type">Delivery Type</label></th>
      <td>
        <select name="delivery_type" id="delivery_type">
          <?php foreach ($delivery_types as $key => $label): ?>
            <option value="<?php echo $key; ?>" <?php selected($delivery_type, $key); ?>>
              <?php echo $label; ?>
            </option>
          <?php endforeach; ?>
        </select>
      </td>
    </tr>
    <tr>
      <th><label for="total_quantity">Total Quantity</label></th>
      <td>
        <input type="number" name="total_quantity" id="total_quantity" value="<?php echo esc_attr($total_quantity); ?>" min="1" />
      </td>
    </tr>
    <tr>
      <th><label for="daily_limit">Daily Limit</label></th>
      <td>
        <input type="number" name="daily_limit" id="daily_limit" value="<?php echo esc_attr($daily_limit); ?>" min="1" />
      </td>
    </tr>
    <tr>
      <th><label for="start_date">Start Date</label></th>
      <td>
        <input type="date" name="start_date" id="start_date" value="<?php echo esc_attr($start_date); ?>" />
      </td>
    </tr>
    <tr>
      <th><label for="end_date">End Date</label></th>
      <td>
        <input type="date" name="end_date" id="end_date" value="<?php echo esc_attr($end_date); ?>" />
      </td>
    </tr>
    <tr>
      <th><label for="gift_status">Status</label></th>
      <td>
        <select name="gift_status" id="gift_status">
          <?php foreach ($statuses as $key => $label): ?>
            <option value="<?php echo $key; ?>" <?php selected($status, $key); ?>>
              <?php echo $label; ?>
            </option>
          <?php endforeach; ?>
        </select>
      </td>
    </tr>
  </table>
  <?php
}

// Save company gift meta data
add_action('save_post', 'giftloop_save_company_gift_meta');
function giftloop_save_company_gift_meta($post_id) {
  if (!isset($_POST['giftloop_company_gift_meta_nonce']) || 
      !wp_verify_nonce($_POST['giftloop_company_gift_meta_nonce'], 'giftloop_save_company_gift_meta')) {
    return;
  }
  
  if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
    return;
  }
  
  if (!current_user_can('edit_post', $post_id)) {
    return;
  }
  
  $fields = [
    'company_id', 'gift_category', 'delivery_type', 'total_quantity', 
    'daily_limit', 'start_date', 'end_date', 'gift_status'
  ];
  
  foreach ($fields as $field) {
    if (isset($_POST[$field])) {
      update_post_meta($post_id, '_' . $field, sanitize_text_field($_POST[$field]));
    }
  }
}
