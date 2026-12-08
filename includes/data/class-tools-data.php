<?php
/**
 * Tools view model.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tools data.
 */
final class BotBlocker_Tools_Data {

	/**
	 * Build tools data.
	 *
	 * @return array
	 */
	public static function build() {
		global $wpdb;

		$settings  = BotBlocker_Settings::instance();
		$logger    = BotBlocker_Logger::instance();
		$classifier = BotBlocker_Classifier::instance();
		$all       = $settings->get_all();

		$section = BotBlocker_Request::tools_section();
		if ( ! in_array( $section, array( 'diagnostics', 'maintenance', 'data' ), true ) ) {
			$section = 'diagnostics';
		}

		$model = get_option( 'botblocker_classifier_model', array() );
		$model = is_array( $model ) ? $model : array();

		$ai = array(
			'status'  => 'disabled',
			'message' => __( 'AI analysis is disabled.', 'botblocker-antispam' ),
			'url'     => '',
			'last_error' => BotBlocker_AI_Client::instance()->get_last_error(),
		);
		if ( $all['ai_enabled'] ) {
			$cached = get_transient( 'botblocker_health_cache' );
			$ai     = is_array( $cached ) ? array_merge( $ai, $cached ) : array_merge(
				$ai,
				array(
					'status'  => 'unknown',
					'message' => __( 'Connection has not been checked yet.', 'botblocker-antispam' ),
					'url'     => (string) $all['ai_url'],
				)
			);
		}

		$table = $logger->get_table_name();
		$rows  = $logger->table_exists() ? $logger->count_all() : 0;

		return array(
			'settings'   => $all,
			'section'    => $section,
			'health'     => BotBlocker_Health::summary(),
			'held'       => $logger->count_held(),
			'system'     => array(
				'plugin_version' => BOTBLOCKER_VERSION,
				'db_version'     => BOTBLOCKER_DB_VERSION,
				'php_version'    => PHP_VERSION,
				'wp_version'     => get_bloginfo( 'version' ),
				'table'          => $table,
				'table_exists'   => $logger->table_exists(),
				'rows'           => $rows,
				'daily_cron'     => wp_next_scheduled( 'botblocker_daily_maintenance' ),
				'weekly_cron'    => wp_next_scheduled( 'botblocker_weekly_report' ),
				'ai'             => $ai,
				'wp_debug'       => defined( 'WP_DEBUG' ) && WP_DEBUG,
				'object_cache'   => wp_using_ext_object_cache(),
			),
			'classifier' => array(
				'ready'       => $classifier->is_ready(),
				'trained_at'  => ! empty( $model['trained_at'] ) ? (int) $model['trained_at'] : 0,
				'spam_docs'   => ! empty( $model['spam_docs'] ) ? (int) $model['spam_docs'] : 0,
				'legit_docs'  => ! empty( $model['legit_docs'] ) ? (int) $model['legit_docs'] : 0,
				'vocab_size'  => ! empty( $model['vocab_size'] ) ? (int) $model['vocab_size'] : 0,
				'min_samples' => (int) $all['classifier_min_samples'],
			),
			'actions'    => array(
				'export_settings' => wp_nonce_url( admin_url( 'admin-post.php?action=bbas_export_settings' ), 'bbas_export_settings' ),
				'import_settings' => admin_url( 'admin-post.php' ),
				'repair_url'      => wp_nonce_url( admin_url( 'admin-post.php?action=bbas_repair_table' ), 'bbas_repair_table' ),
				'export_logs'     => wp_nonce_url( admin_url( 'admin-post.php?action=bbas_export_logs' ), 'bbas_export_logs' ),
			),
		);
	}
}
