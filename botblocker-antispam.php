<?php
/**
 * Plugin Name: Antispam by BotBlocker
 * Plugin URI: https://globus.studio/botblocker
 * Description: Multi-layer spam protection: honeypot, signed tokens, local proof of work, heuristics, allowlist and blocklist, rate limiting and an optional HTTP AI service.
 * Version: 2.0.1
 * Author: GLOBUS.studio
 * Author URI: https://globus.studio
 * License: GPLv3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: botblocker-antispam
 * Domain Path: /languages
 * Requires at least: 6.6
 * Requires PHP: 7.4
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render a runtime compatibility notice.
 *
 * @param string $message Message.
 */
function botblocker_runtime_notice( $message ) {
	if ( function_exists( 'add_action' ) ) {
		add_action( 'admin_notices', function () use ( $message ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $message ) . '</p></div>';
		} );
	}
}

if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
	botblocker_runtime_notice( __( 'BotBlocker AntiSpam requires PHP 7.4 or newer.', 'botblocker-antispam' ) );
	return;
}

if ( isset( $wp_version ) && version_compare( $wp_version, '6.6', '<' ) ) {
	botblocker_runtime_notice( __( 'BotBlocker AntiSpam requires WordPress 6.6 or newer.', 'botblocker-antispam' ) );
	return;
}

define( 'BOTBLOCKER_VERSION', '2.0.1' );
define( 'BOTBLOCKER_DB_VERSION', '1.4.0' );
define( 'BOTBLOCKER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BOTBLOCKER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'BOTBLOCKER_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'BOTBLOCKER_PLUGIN_NAME', 'Antispam by BotBlocker' );
define( 'BOTBLOCKER_SHORT_NAME', 'Antispam' );
define( 'BOTBLOCKER_CAPABILITY', 'manage_options' );
define( 'BOTBLOCKER_URL_DOCS', 'https://globus.studio/botblocker' );
define( 'BOTBLOCKER_PROMO_ENABLED', false );

require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-crypto.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-request.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-token.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-rate-limiter.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-settings.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-settings-schema.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-nav.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-search-index.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-health.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-notifications.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-ui.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-logger.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-spam-detector.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-classifier.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-ai-client.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-integrations.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-protection.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/data/class-dashboard-data.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/data/class-logs-data.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/data/class-settings-data.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/data/class-tools-data.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/data/class-about-data.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'admin/class-admin-assets.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-admin-actions.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-admin-ajax.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'admin/views/class-layout-view.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-admin.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-privacy.php';
require_once BOTBLOCKER_PLUGIN_DIR . 'includes/class-core.php';

/**
 * Boot the plugin.
 */
function botblocker_init() {
	$core = BotBlocker_Core::instance();
	$core->maybe_upgrade_db();
}
add_action( 'plugins_loaded', 'botblocker_init' );

/**
 * Activation callback.
 *
 * @param bool $network_wide Network-wide activation.
 */
function botblocker_activate( $network_wide = false ) {
	BotBlocker_Core::activate( $network_wide );
}
register_activation_hook( __FILE__, 'botblocker_activate' );

/**
 * Deactivation callback.
 *
 * @param bool $network_wide Network-wide deactivation.
 */
function botblocker_deactivate( $network_wide = false ) {
	BotBlocker_Core::deactivate( $network_wide );
}
register_deactivation_hook( __FILE__, 'botblocker_deactivate' );
