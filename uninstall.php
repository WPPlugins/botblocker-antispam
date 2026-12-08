<?php
/**
 * BotBlocker AntiSpam uninstall routine.
 *
 * Data is kept unless the administrator explicitly opted in via
 * "Delete data on uninstall".
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$botblocker_dir = plugin_dir_path( __FILE__ );

require_once $botblocker_dir . 'includes/class-crypto.php';
require_once $botblocker_dir . 'includes/class-request.php';
require_once $botblocker_dir . 'includes/class-token.php';
require_once $botblocker_dir . 'includes/class-rate-limiter.php';
require_once $botblocker_dir . 'includes/class-settings.php';
require_once $botblocker_dir . 'includes/class-logger.php';
require_once $botblocker_dir . 'includes/class-spam-detector.php';
require_once $botblocker_dir . 'includes/class-ai-client.php';
require_once $botblocker_dir . 'includes/class-integrations.php';
require_once $botblocker_dir . 'includes/class-protection.php';
require_once $botblocker_dir . 'includes/class-privacy.php';
require_once $botblocker_dir . 'includes/class-core.php';

if ( ! defined( 'BOTBLOCKER_VERSION' ) ) {
	define( 'BOTBLOCKER_VERSION', '2.0.0' );
}
if ( ! defined( 'BOTBLOCKER_DB_VERSION' ) ) {
	define( 'BOTBLOCKER_DB_VERSION', '1.4.0' );
}
if ( ! defined( 'BOTBLOCKER_PLUGIN_DIR' ) ) {
	define( 'BOTBLOCKER_PLUGIN_DIR', $botblocker_dir );
}
if ( ! defined( 'BOTBLOCKER_PLUGIN_URL' ) ) {
	define( 'BOTBLOCKER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}
if ( ! defined( 'BOTBLOCKER_PLUGIN_BASENAME' ) ) {
	define( 'BOTBLOCKER_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
}

BotBlocker_Core::uninstall( is_multisite() );
