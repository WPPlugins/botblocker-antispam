<?php
/**
 * About view model.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * About data.
 */
final class BotBlocker_About_Data {

	/**
	 * Build about data.
	 *
	 * @return array
	 */
	public static function build() {
		$integrations = array(
			array( 'name' => __( 'Contact Form 7', 'botblocker-antispam' ), 'detected' => defined( 'WPCF7_VERSION' ) || class_exists( 'WPCF7' ) ),
			array( 'name' => __( 'WPForms', 'botblocker-antispam' ), 'detected' => function_exists( 'wpforms' ) || defined( 'WPFORMS_VERSION' ) ),
			array( 'name' => __( 'Elementor Forms', 'botblocker-antispam' ), 'detected' => defined( 'ELEMENTOR_VERSION' ) ),
			array( 'name' => __( 'Gravity Forms', 'botblocker-antispam' ), 'detected' => class_exists( 'GFForms' ) ),
			array( 'name' => __( 'Ninja Forms', 'botblocker-antispam' ), 'detected' => defined( 'NF_PLUGIN_VERSION' ) ),
			array( 'name' => __( 'Fluent Forms', 'botblocker-antispam' ), 'detected' => defined( 'FLUENTFORM' ) ),
			array( 'name' => __( 'Forminator', 'botblocker-antispam' ), 'detected' => defined( 'FORMINATOR_VERSION' ) ),
			array( 'name' => __( 'WooCommerce', 'botblocker-antispam' ), 'detected' => class_exists( 'WooCommerce' ) ),
			array( 'name' => __( 'bbPress', 'botblocker-antispam' ), 'detected' => function_exists( 'bbpress' ) ),
			array( 'name' => __( 'BuddyPress', 'botblocker-antispam' ), 'detected' => function_exists( 'buddypress' ) ),
			array( 'name' => __( 'Newsletter', 'botblocker-antispam' ), 'detected' => defined( 'NEWSLETTER_VERSION' ) ),
		);

		return array(
			'version'      => BOTBLOCKER_VERSION,
			'php'          => PHP_VERSION,
			'wp'           => get_bloginfo( 'version' ),
			'integrations' => $integrations,
			'urls'         => array(
				'product' => 'https://globus.studio/botblocker',
				'support' => 'https://wordpress.org/support/plugin/botblocker-antispam/',
				'review'  => 'https://wordpress.org/support/plugin/botblocker-antispam/reviews/#new-post',
			),
		);
	}
}
