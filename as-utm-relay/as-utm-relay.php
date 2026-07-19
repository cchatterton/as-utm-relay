<?php
/**
 * Plugin Name: AS UTM Relay
 * Plugin URI: https://github.com/cchatterton/as-utm-relay/releases/latest
 * Description: Maintains a first-party JSON cookie of UTM touchpoints over time.
 * Version: 0.1.0
 * Requires at least: 6.0
 * Requires PHP: 8.1
 * Update URI: https://github.com/cchatterton/as-utm-relay
 * Author: AlphaSys
 * Author URI: https://alphasys.com.au
 * Text Domain: as-utm-relay
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ASUR_VERSION', '0.1.0');
define('ASUR_COOKIE_NAME', 'as_utm_relay');
define('ASUR_COOKIE_TTL', 90 * DAY_IN_SECONDS);
define('ASUR_MAX_TOUCHES', 20);
define('ASUR_PLUGIN_FILE', __FILE__);
define('ASUR_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ASUR_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ASUR_PLUGIN_BASENAME', plugin_basename(__FILE__));

require_once ASUR_PLUGIN_DIR . 'functions/helpers.php';
require_once ASUR_PLUGIN_DIR . 'functions/setup.php';
require_once ASUR_PLUGIN_DIR . 'functions/assets.php';
require_once ASUR_PLUGIN_DIR . 'functions/admin.php';
require_once ASUR_PLUGIN_DIR . 'functions/rest.php';
require_once ASUR_PLUGIN_DIR . 'functions/updater.php';

add_action('plugins_loaded', 'asur_boot');
