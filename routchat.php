<?php
/**
 * Plugin Name: Routchat – AI WooCommerce Chatbot
 * Description: Standalone WordPress chatbot with persistent conversations, WooCommerce product search and an optional n8n AI webhook.
 * Version: 1.0.0
 * Author: Routchat
 * Text Domain: routchat
 * Requires at least: 6.2
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) exit;
define('ROUTCHAT_VERSION', '1.0.0');
define('ROUTCHAT_FILE', __FILE__);
define('ROUTCHAT_DIR', plugin_dir_path(__FILE__));
define('ROUTCHAT_URL', plugin_dir_url(__FILE__));
require_once ROUTCHAT_DIR . 'includes/class-routchat-db.php';
require_once ROUTCHAT_DIR . 'includes/class-routchat-rest.php';
require_once ROUTCHAT_DIR . 'includes/class-routchat-admin.php';
require_once ROUTCHAT_DIR . 'includes/class-routchat-frontend.php';
register_activation_hook(__FILE__, ['Routchat_DB', 'activate']);
register_deactivation_hook(__FILE__, function () { wp_clear_scheduled_hook('routchat_daily_cleanup'); });
add_action('plugins_loaded', function () {
    Routchat_DB::maybe_upgrade(); Routchat_REST::init(); Routchat_Admin::init(); Routchat_Frontend::init();
    if (!wp_next_scheduled('routchat_daily_cleanup')) wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'routchat_daily_cleanup');
});
add_action('routchat_daily_cleanup', ['Routchat_DB', 'cleanup_expired_data']);
add_action('before_woocommerce_init', function () {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
});