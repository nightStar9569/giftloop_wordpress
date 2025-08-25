<?php
/**
 * GiftLoop Plugin Activator
 * Must-use plugin to ensure GiftLoop plugins are activated and configured properly
 */

// Ensure this runs only in WordPress context
if (!defined('ABSPATH')) {
    return;
}

/**
 * Activate GiftLoop plugins programmatically
 */
function giftloop_activate_plugins() {
    // Check if required functions exist
    if (!function_exists('is_plugin_active') || !function_exists('activate_plugin')) {
        require_once(ABSPATH . 'wp-admin/includes/plugin.php');
    }
    
    $plugins = [
        'giftloop-core/giftloop-core.php',
        'giftloop-company/giftloop-company.php',
        'giftloop-payments/giftloop-payments.php'
    ];
    
    foreach ($plugins as $plugin) {
        if (!is_plugin_active($plugin)) {
            $result = activate_plugin($plugin);
            if (is_wp_error($result)) {
                error_log('Failed to activate ' . $plugin . ': ' . $result->get_error_message());
            } else {
                error_log('Successfully activated ' . $plugin);
            }
        }
    }
}

/**
 * Check if GiftLoop is properly configured
 */
function giftloop_check_configuration() {
    global $wpdb;
    
    // Check if required functions exist
    if (!function_exists('is_plugin_active')) {
        require_once(ABSPATH . 'wp-admin/includes/plugin.php');
    }
    
    // Check if core tables exist
    $required_tables = [
        $wpdb->prefix . 'users',
        $wpdb->prefix . 'gifts',
        $wpdb->prefix . 'company_gifts',
        $wpdb->prefix . 'notifications',
        $wpdb->prefix . 'transactions',
        $wpdb->prefix . 'auth_logs'
    ];
    
    $missing_tables = [];
    foreach ($required_tables as $table) {
        if ($wpdb->get_var("SHOW TABLES LIKE '$table'") !== $table) {
            $missing_tables[] = $table;
        }
    }
    
    return empty($missing_tables);
}

/**
 * Display admin notice if GiftLoop needs setup (only in admin context)
 */
function giftloop_admin_notice() {
    if (!giftloop_check_configuration()) {
        ?>
        <div class="notice notice-warning is-dismissible">
            <p><strong>GiftLoop Setup Required:</strong> Please activate all GiftLoop plugins to complete the setup.</p>
            <p>
                <a href="<?php echo home_url('/wp-content/plugins/activate-giftloop.php'); ?>" class="button button-primary" target="_blank">
                    Complete Setup
                </a>
            </p>
        </div>
        <?php
    }
}

// Hook everything up - only if we're in admin context
if (is_admin()) {
    add_action('admin_notices', 'giftloop_admin_notice');

    // Auto-activate on admin_init if not configured
    add_action('admin_init', function() {
        if (current_user_can('manage_options') && !giftloop_check_configuration()) {
            giftloop_activate_plugins();
        }
    });
}

// Auto-activate plugins on every load if not configured
add_action('init', function() {
    if (!giftloop_check_configuration()) {
        giftloop_activate_plugins();
    }
});

// Log activation attempt
error_log('GiftLoop MU plugin loaded - checking configuration...');
