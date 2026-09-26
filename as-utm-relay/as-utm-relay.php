<?php
/**
 * Plugin Name: AS UTM Relay
 * Description: Maintains a first-party JSON cookie of UTM touchpoints over time.
 * Version: 0.1.1
 * Requires at least: 7.0
 * Requires PHP: 7.4
 * Update URI: https://github.com/cchatterton/as-utm-relay
 * Author: AlphaSys
 * Author URI: https://alphasys.com.au
 * AlphaSys Controller API: 1
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: as-utm-relay
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ASUR_VERSION', '0.1.1');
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

add_action('plugins_loaded', 'asur_boot');

require_once __DIR__ . '/functions/controller-client.php';
asuc_client_register(__FILE__, 'as-utm-relay');
