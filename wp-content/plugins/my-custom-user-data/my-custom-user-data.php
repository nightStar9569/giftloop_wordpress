<?php
/**
 * Plugin Name: My Custom User Data
 * Description: Adds custom fields to user profiles and the Users list table.
 * Version: 1.0
 * Author: freeman
 * Text Domain: my-custom-user-data
 */
function my_custom_user_profile_fields($user)
{
    ?>
    <h3><?php esc_html_e('Additional User Information', 'my-custom-user-data'); ?></h3>

    <table class="form-table">
        <tr>
            <th><label for="birth_date"><?php esc_html_e('birth_date', 'my-custom-user-data'); ?></label></th>
            <td>
                <input type="date" name="birth_date" id="birth_date"
                    value="<?php echo esc_attr(get_user_meta($user->ID, 'birth_date', true)); ?>"
                    class="regular-text" /><br />
                <span class="description"><?php esc_html_e('Please enter your date.', 'my-custom-user-data'); ?></span>
            </td>
        </tr>
        <tr>
            <th><label for="membership_level"><?php esc_html_e('membership_level', 'my-custom-user-data'); ?></label></th>
            <td>
                <select name="membership_level" id="membership_level">
                    <option value="basic" <?php selected(get_the_author_meta('membership_level', $user->ID), 'basic'); ?>>
                        Basic</option>
                    <option value="business" <?php selected(get_the_author_meta('membership_level', $user->ID), 'business'); ?>>Busines</option>
                    <option value="premium" <?php selected(get_the_author_meta('membership_level', $user->ID), 'premium'); ?>>Premium</option>
                </select></br>
                <span
                    class="description"><?php esc_html_e('Please enter membership level.', 'my-custom-user-data'); ?></span>
            </td>
        </tr>
        <tr>
            <th><label for="points"><?php esc_html_e('points', 'my-custom-user-data'); ?></label></th>
            <td>
                <input type="number" name="points" id="points"
                    value="<?php echo esc_attr(get_the_author_meta('points', $user->ID)); ?>" class="regular-text" /><br />
                <span class="description"><?php esc_html_e('Please enter your points.', 'my-custom-user-data'); ?></span>
            </td>
        </tr>
        <tr>
            <th><label for="gifts_received"><?php esc_html_e('gifts_received', 'my-custom-user-data'); ?></label></th>
            <td>
                <input type="number" name="gifts_received" id="gifts_received"
                    value="<?php echo esc_attr(get_the_author_meta('gifts_received', $user->ID)); ?>"
                    class="regular-text" /><br />
                <span
                    class="description"><?php esc_html_e('Please enter your gifts_received.', 'my-custom-user-data'); ?></span>
            </td>
        </tr>
        <tr>
            <th><label for="gifts_sent"><?php esc_html_e('gifts_sent', 'my-custom-user-data'); ?></label></th>
            <td>
                <input type="number" name="gifts_sent" id="gifts_sent"
                    value="<?php echo esc_attr(get_the_author_meta('gifts_sent', $user->ID)); ?>"
                    class="regular-text" /><br />
                <span
                    class="description"><?php esc_html_e('Please enter your gifts_sent.', 'my-custom-user-data'); ?></span>
            </td>
        </tr>
        <tr>
            <th><label for="receive_rights"><?php esc_html_e('receive_rights', 'my-custom-user-data'); ?></label></th>
            <td>
                <input type="checkbox" name="receive_rights" id="receive_rights" value="1" <?php checked(1, get_the_author_meta('receive_rights', $user->ID)); ?> /><br />
                <span class="description"><?php esc_html_e('Please enter receive_rights.', 'my-custom-user-data'); ?></span>
            </td>
        </tr>
        <tr>
            <th><label for="company_id"><?php esc_html_e('Company ID', 'my-advanced-user-data'); ?></label></th>
            <td>
                <input type="number" name="company_id" id="company_id"
                    value="<?php echo esc_attr(get_the_author_meta('company_id', $user->ID)); ?>"
                    class="regular-text" /><br />
                <span
                    class="description"><?php esc_html_e('Enter the ID of the company this user belongs to.', 'my-advanced-user-data'); ?></span>
            </td>
        </tr>
        <tr>
            <th><label
                    for="is_company_admin"><?php esc_html_e('Company Administrator', 'my-advanced-user-data'); ?></label>
            </th>
            <td>
                <input type="checkbox" name="is_company_admin" id="is_company_admin" value="0" <?php checked(1, get_the_author_meta('is_company_admin', $user->ID)); ?> /><br />
                <span
                    class="description"><?php esc_html_e('Check this box if the user is a company administrator.', 'my-advanced-user-data'); ?></span>
            </td>
        </tr>
    </table>
    <?php
}
add_action('show_user_profile', 'my_custom_user_profile_fields');
add_action('edit_user_profile', 'my_custom_user_profile_fields');

// Add custom columns
function my_custom_user_columns($columns)
{
    $columns['birth_date'] = __('Birth Date', 'my-custom-user-data');
    $columns['membership_level'] = __('Membership Level', 'my-custom-user-data');
    $columns['points'] = __('Points', 'my-custom-user-data');
    return $columns;
}
add_filter('manage_users_columns', 'my_custom_user_columns');

// Populate custom columns
function my_custom_user_columns_content($value, $column_name, $user_id)
{
    switch ($column_name) {
        case 'birth_date':
            return get_user_meta($user_id, 'birth_date', true);
        case 'membership_level':
            return get_user_meta($user_id, 'membership_level', true);
        case 'points':
            return get_user_meta($user_id, 'points', true);
        default:
            return $value;
    }
}
add_filter('manage_users_custom_column', 'my_custom_user_columns_content', 10, 3);

function my_custom_user_profile_fields_save($user_id) {
    // Check permission
    if (!current_user_can('edit_user', $user_id)) {
        return false;
    }

    // Save each custom field
    if (isset($_POST['birth_date'])) {
        update_user_meta($user_id, 'birth_date', sanitize_text_field($_POST['birth_date']));
    }

    if (isset($_POST['membership_level'])) {
        update_user_meta($user_id, 'membership_level', sanitize_text_field($_POST['membership_level']));
    }

    if (isset($_POST['points'])) {
        update_user_meta($user_id, 'points', intval($_POST['points']));
    }

    if (isset($_POST['gifts_received'])) {
        update_user_meta($user_id, 'gifts_received', intval($_POST['gifts_received']));
    }

    if (isset($_POST['gifts_sent'])) {
        update_user_meta($user_id, 'gifts_sent', intval($_POST['gifts_sent']));
    }

    update_user_meta($user_id, 'receive_rights', isset($_POST['receive_rights']) ? 1 : 0);
    if (isset($_POST['company_id'])) {
        update_user_meta($user_id, 'company_id', intval($_POST['company_id']));
    }
    update_user_meta($user_id, 'is_company_admin', isset($_POST['is_company_admin']) ? 1 : 0);
}
add_action('personal_options_update', 'my_custom_user_profile_fields_save');
add_action('edit_user_profile_update', 'my_custom_user_profile_fields_save');
