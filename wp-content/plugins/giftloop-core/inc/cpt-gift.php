<?php
function giftloop_register_cpt_gift() {
  $labels = [
    'name' => 'Gifts',
    'singular_name' => 'Gift',
    'menu_name' => 'Gifts',
    'add_new' => 'Add New Gift',
    'add_new_item' => 'Add New Gift',
    'edit_item' => 'Edit Gift',
    'new_item' => 'New Gift',
    'view_item' => 'View Gift',
    'search_items' => 'Search Gifts',
    'not_found' => 'No gifts found',
    'not_found_in_trash' => 'No gifts found in trash'
  ];

  $args = [
    'labels' => $labels,
    'public' => true,
    'publicly_queryable' => true,
    'show_ui' => true,
    'show_in_menu' => true,
    'query_var' => true,
    'rewrite' => ['slug' => 'gift'],
    'capability_type' => 'post',
    'has_archive' => true,
    'hierarchical' => false,
    'menu_position' => 5,
    'menu_icon' => 'dashicons-gift',
    'supports' => ['title', 'editor', 'thumbnail', 'custom-fields'],
    'show_in_rest' => true
  ];

  register_post_type('gift', $args);
}

// Add meta boxes for gift details
add_action('add_meta_boxes', 'giftloop_add_gift_meta_boxes');
function giftloop_add_gift_meta_boxes() {
  add_meta_box(
    'gift_details',
    'Gift Details',
    'giftloop_gift_details_callback',
    'gift',
    'normal',
    'high'
  );
}

function giftloop_gift_details_callback($post) {
  wp_nonce_field('giftloop_save_gift_meta', 'giftloop_gift_meta_nonce');
  
  $category = get_post_meta($post->ID, '_gift_category', true);
  $value = get_post_meta($post->ID, '_gift_value', true);
  $status = get_post_meta($post->ID, '_gift_status', true);
  $user_id = get_post_meta($post->ID, '_gift_user_id', true);
  $receiver_id = get_post_meta($post->ID, '_gift_receiver_id', true);
  
  $categories = [
    'food' => 'Food & Beverages',
    'cosmetics' => 'Cosmetics & Beauty',
    'electronics' => 'Electronics',
    'fashion' => 'Fashion & Accessories',
    'home' => 'Home & Living',
    'books' => 'Books & Media',
    'sports' => 'Sports & Outdoor',
    'other' => 'Other'
  ];
  
  $statuses = [
    'available' => 'Available',
    'received' => 'Received',
    'declined' => 'Declined',
    'expired' => 'Expired'
  ];
  
  ?>
  <table class="form-table">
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
      <th><label for="gift_value">Value (¥)</label></th>
      <td>
        <input type="number" name="gift_value" id="gift_value" value="<?php echo esc_attr($value); ?>" min="0" />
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
    <tr>
      <th><label for="gift_user_id">Gift Owner</label></th>
      <td>
        <input type="number" name="gift_user_id" id="gift_user_id" value="<?php echo esc_attr($user_id); ?>" />
        <?php if ($user_id): ?>
          <p class="description"><?php echo get_userdata($user_id)->display_name ?? 'Unknown User'; ?></p>
        <?php endif; ?>
      </td>
    </tr>
    <tr>
      <th><label for="gift_receiver_id">Receiver</label></th>
      <td>
        <input type="number" name="gift_receiver_id" id="gift_receiver_id" value="<?php echo esc_attr($receiver_id); ?>" />
        <?php if ($receiver_id): ?>
          <p class="description"><?php echo get_userdata($receiver_id)->display_name ?? 'Unknown User'; ?></p>
        <?php endif; ?>
      </td>
    </tr>
  </table>
  <?php
}

// Save gift meta data
add_action('save_post', 'giftloop_save_gift_meta');
function giftloop_save_gift_meta($post_id) {
  if (!isset($_POST['giftloop_gift_meta_nonce']) || 
      !wp_verify_nonce($_POST['giftloop_gift_meta_nonce'], 'giftloop_save_gift_meta')) {
    return;
  }
  
  if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
    return;
  }
  
  if (!current_user_can('edit_post', $post_id)) {
    return;
  }
  
  $fields = ['gift_category', 'gift_value', 'gift_status', 'gift_user_id', 'gift_receiver_id'];
  
  foreach ($fields as $field) {
    if (isset($_POST[$field])) {
      update_post_meta($post_id, '_' . $field, sanitize_text_field($_POST[$field]));
    }
  }
}

// Add custom columns to admin list
add_filter('manage_gift_posts_columns', 'giftloop_gift_columns');
function giftloop_gift_columns($columns) {
  $new_columns = [];
  foreach ($columns as $key => $value) {
    $new_columns[$key] = $value;
    if ($key === 'title') {
      $new_columns['category'] = 'Category';
      $new_columns['value'] = 'Value';
      $new_columns['status'] = 'Status';
      $new_columns['owner'] = 'Owner';
    }
  }
  return $new_columns;
}

add_action('manage_gift_posts_custom_column', 'giftloop_gift_column_content', 10, 2);
function giftloop_gift_column_content($column, $post_id) {
  switch ($column) {
    case 'category':
      $category = get_post_meta($post_id, '_gift_category', true);
      $categories = [
        'food' => 'Food & Beverages',
        'cosmetics' => 'Cosmetics & Beauty',
        'electronics' => 'Electronics',
        'fashion' => 'Fashion & Accessories',
        'home' => 'Home & Living',
        'books' => 'Books & Media',
        'sports' => 'Sports & Outdoor',
        'other' => 'Other'
      ];
      echo $categories[$category] ?? $category;
      break;
    case 'value':
      $value = get_post_meta($post_id, '_gift_value', true);
      echo '¥' . number_format($value);
      break;
    case 'status':
      $status = get_post_meta($post_id, '_gift_status', true);
      $statuses = [
        'available' => 'Available',
        'received' => 'Received',
        'declined' => 'Declined',
        'expired' => 'Expired'
      ];
      echo $statuses[$status] ?? $status;
      break;
    case 'owner':
      $user_id = get_post_meta($post_id, '_gift_user_id', true);
      if ($user_id) {
        $user = get_userdata($user_id);
        echo $user ? $user->display_name : 'Unknown';
      }
      break;
  }
}
