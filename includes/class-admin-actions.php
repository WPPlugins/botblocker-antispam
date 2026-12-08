<?php
/**
 * admin-post controllers.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin actions.
 */
final class BotBlocker_Admin_Actions {

	/**
	 * Register hooks.
	 */
	public static function register() {
		$actions = array(
			'bbas_save_settings'    => 'save_settings',
			'bbas_logs_bulk'        => 'bulk_logs',
			'bbas_export_logs'      => 'export_logs',
			'bbas_export_settings'  => 'export_settings',
			'bbas_import_settings'  => 'import_settings',
			'bbas_repair_table'     => 'repair_table',
			'bbas_retrain'          => 'retrain',
			'bbas_reset_classifier' => 'reset_classifier',
			'bbas_reset_circuit'    => 'reset_circuit',
			'bbas_clear_cache_form' => 'clear_cache',
			'bbas_clear_logs_form'  => 'clear_logs_form',
		);

		foreach ( $actions as $action => $method ) {
			add_action( 'admin_post_' . $action, array( __CLASS__, $method ) );
		}
	}

	/**
	 * Capability guard; dies when missing.
	 */
	private static function guard() {
		if ( ! current_user_can( BOTBLOCKER_CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'botblocker-antispam' ), 403 );
		}
	}

	/**
	 * Save the settings form.
	 */
	public static function save_settings() {
		self::guard();
		check_admin_referer( 'bbas_save_settings', 'bbas_settings_nonce' );

		$settings = BotBlocker_Settings::instance();
		$raw      = isset( $_POST['bbas'] ) ? wp_unslash( (array) $_POST['bbas'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by the schema.

		$clean = BotBlocker_Settings_Schema::sanitize( $raw, $settings->get_all() );

		$new_key = isset( $_POST['bbas']['ai_key'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['bbas']['ai_key'] ) ) ) : '';
		if ( '' !== $new_key ) {
			$clean['ai_key'] = $new_key;
		} elseif ( ! empty( $_POST['bbas']['ai_key_clear'] ) ) {
			$clean['ai_key'] = '';
		} else {
			$clean['ai_key'] = (string) $settings->get( 'ai_key', '' );
		}

		$settings->save_clean( $clean );
		BotBlocker_Admin_Ajax::invalidate();

		$section = isset( $_POST['bbas_active_tab'] ) ? sanitize_key( wp_unslash( $_POST['bbas_active_tab'] ) ) : '';
		$focus   = isset( $_POST['bbas_focus'] ) ? sanitize_key( wp_unslash( $_POST['bbas_focus'] ) ) : '';

		BotBlocker_Notifications::flash( __( 'Settings saved.', 'botblocker-antispam' ), 'success' );

		$args = array( 'section' => $section );
		if ( '' !== $focus ) {
			$args['focus'] = $focus;
		}

		wp_safe_redirect( BotBlocker_Nav::page_url( 'settings', $args, $section ) );
		exit;
	}

	/**
	 * Bulk log action.
	 */
	public static function bulk_logs() {
		self::guard();
		check_admin_referer( 'bbas_logs_bulk', 'bbas_logs_nonce' );

		$ids  = isset( $_POST['log_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['log_ids'] ) ) : array();
		$bulk = isset( $_POST['bulk_action'] ) ? sanitize_key( wp_unslash( $_POST['bulk_action'] ) ) : '';

		if ( empty( $ids ) || ! in_array( $bulk, array( 'mark_spam', 'mark_legit', 'delete' ), true ) ) {
			BotBlocker_Notifications::flash( __( 'Select at least one row.', 'botblocker-antispam' ), 'error' );
			wp_safe_redirect( BotBlocker_Nav::page_url( 'logs' ) );
			exit;
		}

		if ( 'mark_legit' === $bulk ) {
			BotBlocker_Admin_Ajax::add_to_allowlist( $ids );
		}

		$affected = BotBlocker_Logger::instance()->bulk_action( $ids, $bulk );
		BotBlocker_Classifier::instance()->maybe_train();
		BotBlocker_Admin_Ajax::invalidate();

		BotBlocker_Notifications::flash(
			sprintf(
				/* translators: %s: number of affected rows */
				_n( '%s log entry updated.', '%s log entries updated.', (int) $affected, 'botblocker-antispam' ),
				number_format_i18n( (int) $affected )
			),
			'success'
		);

		$redirect = ! empty( $_POST['return_url'] ) ? esc_url_raw( wp_unslash( $_POST['return_url'] ) ) : BotBlocker_Nav::page_url( 'logs' );
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Export filtered logs as CSV.
	 */
	public static function export_logs() {
		self::guard();
		check_admin_referer( 'bbas_export_logs' );

		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
		$args   = array(
			'is_spam'   => 'spam' === $status ? 1 : ( 'legit' === $status ? 0 : null ),
			'held'      => 'held' === $status ? 1 : null,
			'form_type' => isset( $_GET['form'] ) ? sanitize_key( wp_unslash( $_GET['form'] ) ) : '',
			'search'    => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
			'date_from' => isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '',
			'date_to'   => isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '',
		);

		$rows   = BotBlocker_Logger::instance()->export_rows( $args );
		$header = array( 'id', 'created_at', 'form_type', 'author_name', 'author_email', 'status', 'spam_score', 'detection_method', 'reasons', 'action', 'held', 'ip_address', 'content' );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="botblocker-logs-' . gmdate( 'Y-m-d' ) . '.csv"' );

		$output = fopen( 'php://output', 'w' );
		if ( false !== $output ) {
			// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fwrite,WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://output streams the CSV response; WP_Filesystem cannot write to it.
			fwrite( $output, "\xEF\xBB\xBF" );
			fputcsv( $output, array_map( array( __CLASS__, 'csv_field' ), $header ), ',', '"', '\\' );
			foreach ( $rows as $row ) {
				fputcsv( $output, array_map( array( __CLASS__, 'csv_field' ), array_values( $row ) ), ',', '"', '\\' );
			}
			fclose( $output );
			// phpcs:enable WordPress.WP.AlternativeFunctions.file_system_operations_fwrite,WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		}

		exit;
	}

	/**
	 * CSV formula and quote protection.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function csv_field( $value ) {
		$value = (string) $value;
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@' ), true ) ) {
			$value = "'" . $value;
		}

		return $value;
	}

	/**
	 * Export settings as JSON.
	 */
	public static function export_settings() {
		self::guard();
		check_admin_referer( 'bbas_export_settings' );

		$settings = BotBlocker_Settings::instance()->get_all();
		unset( $settings['ai_key'] );

		$payload = array(
			'schema_version' => 1,
			'plugin_version' => BOTBLOCKER_VERSION,
			'exported_at'    => gmdate( 'c' ),
			'settings'       => $settings,
		);

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="botblocker-settings-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		exit;
	}

	/**
	 * Import settings JSON.
	 */
	public static function import_settings() {
		self::guard();
		check_admin_referer( 'bbas_import_settings', 'bbas_import_nonce' );

		$raw  = '';
		$file = isset( $_FILES['settings_file']['tmp_name'] ) ? sanitize_text_field( $_FILES['settings_file']['tmp_name'] ) : '';
		if ( '' !== $file && is_uploaded_file( $file ) ) {
			$raw = (string) file_get_contents( $file );
		} elseif ( ! empty( $_POST['settings_json'] ) ) {
			$raw = (string) wp_unslash( $_POST['settings_json'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw JSON; decoded values are sanitized by the schema below.
		}

		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) || ! isset( $data['settings'] ) || ! is_array( $data['settings'] ) ) {
			BotBlocker_Notifications::flash( __( 'The file is not a valid settings export.', 'botblocker-antispam' ), 'error' );
			wp_safe_redirect( BotBlocker_Nav::page_url( 'tools', array( 'section' => 'data' ), 'data' ) );
			exit;
		}

		unset( $data['settings']['ai_key'], $data['settings']['ai_key_clear'] );
		$settings = BotBlocker_Settings::instance();
		$clean    = BotBlocker_Settings_Schema::sanitize( $data['settings'], $settings->get_all() );
		$clean['ai_key'] = (string) $settings->get( 'ai_key', '' );
		$settings->save_clean( $clean );
		BotBlocker_Admin_Ajax::invalidate();

		BotBlocker_Notifications::flash( __( 'Settings imported.', 'botblocker-antispam' ), 'success' );
		wp_safe_redirect( BotBlocker_Nav::page_url( 'tools', array( 'section' => 'data' ), 'data' ) );
		exit;
	}

	/**
	 * Repair the log table.
	 */
	public static function repair_table() {
		self::guard();
		check_admin_referer( 'bbas_repair_table' );

		BotBlocker_Core::create_tables();
		BotBlocker_Notifications::flash( __( 'Log table repaired.', 'botblocker-antispam' ), 'success' );
		wp_safe_redirect( BotBlocker_Nav::page_url( 'tools', array( 'section' => 'maintenance' ), 'maintenance' ) );
		exit;
	}

	/**
	 * Retrain classifier.
	 */
	public static function retrain() {
		self::guard();
		check_admin_referer( 'bbas_retrain' );

		$ready = BotBlocker_Classifier::instance()->train();
		BotBlocker_Notifications::flash(
			$ready ? __( 'Classifier retrained.', 'botblocker-antispam' ) : __( 'Not enough reviewed samples to train the classifier yet.', 'botblocker-antispam' ),
			$ready ? 'success' : 'warning'
		);

		wp_safe_redirect( BotBlocker_Nav::page_url( 'tools', array( 'section' => 'maintenance' ), 'maintenance' ) );
		exit;
	}

	/**
	 * Reset classifier model.
	 */
	public static function reset_classifier() {
		self::guard();
		check_admin_referer( 'bbas_reset_classifier' );

		BotBlocker_Classifier::instance()->reset();
		BotBlocker_Notifications::flash( __( 'Classifier model reset.', 'botblocker-antispam' ), 'success' );
		wp_safe_redirect( BotBlocker_Nav::page_url( 'tools', array( 'section' => 'maintenance' ), 'maintenance' ) );
		exit;
	}

	/**
	 * Reset AI circuit breaker.
	 */
	public static function reset_circuit() {
		self::guard();
		check_admin_referer( 'bbas_reset_circuit' );

		delete_transient( 'botblocker_ai_circuit' );
		delete_transient( 'botblocker_ai_failures' );
		delete_transient( 'botblocker_ai_last_error' );
		delete_transient( 'botblocker_health_cache' );

		BotBlocker_Notifications::flash( __( 'AI circuit breaker reset.', 'botblocker-antispam' ), 'success' );
		wp_safe_redirect( BotBlocker_Nav::page_url( 'tools', array( 'section' => 'maintenance' ), 'maintenance' ) );
		exit;
	}

	/**
	 * Clear caches form fallback.
	 */
	public static function clear_cache() {
		self::guard();
		check_admin_referer( 'bbas_clear_cache_form' );

		BotBlocker_Admin_Ajax::invalidate();
		BotBlocker_Notifications::flash( __( 'Caches cleared.', 'botblocker-antispam' ), 'success' );
		wp_safe_redirect( BotBlocker_Nav::page_url( 'tools', array( 'section' => 'maintenance' ), 'maintenance' ) );
		exit;
	}

	/**
	 * Clear logs form fallback.
	 */
	public static function clear_logs_form() {
		self::guard();
		check_admin_referer( 'bbas_clear_logs_form', 'bbas_clear_nonce' );

		$mode   = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'older';
		$days   = isset( $_POST['days'] ) ? absint( $_POST['days'] ) : 0;
		$result = BotBlocker_Logger::instance()->clear_logs( 'all' === $mode ? null : max( 1, $days ) );

		if ( is_wp_error( $result ) ) {
			BotBlocker_Notifications::flash( $result->get_error_message(), 'error' );
		} else {
			BotBlocker_Notifications::flash(
				sprintf(
					/* translators: %s: number of deleted rows */
					_n( '%s log entry deleted.', '%s log entries deleted.', (int) $result, 'botblocker-antispam' ),
					number_format_i18n( (int) $result )
				),
				'success'
			);
		}

		BotBlocker_Admin_Ajax::invalidate();
		wp_safe_redirect( BotBlocker_Nav::page_url( 'logs' ) );
		exit;
	}
}
