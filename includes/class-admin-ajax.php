<?php
/**
 * AJAX controllers.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin AJAX.
 */
final class BotBlocker_Admin_Ajax {

	/**
	 * Register hooks.
	 */
	public static function register() {
		$actions = array(
			'bbas_toggle_setting'      => 'toggle_setting',
			'bbas_get_log'             => 'get_log',
			'bbas_review_log'          => 'review_log',
			'bbas_clear_logs'          => 'clear_logs',
			'bbas_ai_health'           => 'ai_health',
			'bbas_dashboard_charts'    => 'dashboard_charts',
			'bbas_retrain_classifier'  => 'retrain_classifier',
			'bbas_clear_cache'         => 'clear_cache',
			'bbas_mark_notifications_read' => 'mark_notifications_read',
			'bbas_dismiss_notification' => 'dismiss_notification',
		);

		foreach ( $actions as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( __CLASS__, $method ) );
		}
	}

	/**
	 * Capability guard.
	 */
	private static function guard() {
		if ( ! current_user_can( BOTBLOCKER_CAPABILITY ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'botblocker-antispam' ) ), 403 );
		}
	}

	/**
	 * Toggle a boolean setting.
	 */
	public static function toggle_setting() {
		check_ajax_referer( 'bbas_admin', 'nonce' );
		self::guard();

		$key   = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
		$value = isset( $_POST['value'] ) ? (bool) absint( $_POST['value'] ) : false;
		$field = BotBlocker_Settings_Schema::field( $key );

		if ( ! $field || 'toggle' !== $field['type'] ) {
			wp_send_json_error( array( 'message' => __( 'Unknown setting.', 'botblocker-antispam' ) ), 400 );
		}

		$settings = BotBlocker_Settings::instance();
		$settings->set( $key, $value );
		$settings->save();

		self::invalidate();

		wp_send_json_success(
			array(
				'key'     => $key,
				'value'   => $value ? 1 : 0,
				'message' => $value ? __( 'Setting enabled.', 'botblocker-antispam' ) : __( 'Setting disabled.', 'botblocker-antispam' ),
			)
		);
	}

	/**
	 * Log detail.
	 */
	public static function get_log() {
		check_ajax_referer( 'bbas_admin', 'nonce' );
		self::guard();

		$id  = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$log = BotBlocker_Logger::instance()->get_log( $id );

		if ( ! $log ) {
			wp_send_json_error( array( 'message' => __( 'Log entry not found.', 'botblocker-antispam' ) ), 404 );
		}

		$reasons = json_decode( (string) $log->reasons, true );
		$settings = BotBlocker_Settings::instance();

		wp_send_json_success(
			array(
				'id'            => (int) $log->id,
				'date'          => mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $log->created_at ),
				'form'          => BotBlocker_UI::form_label( (string) $log->form_type ),
				'method'        => BotBlocker_UI::method_label( (string) $log->detection_method ),
				'score'         => (int) round( (float) $log->spam_score * 100 ),
				'is_spam'       => (bool) $log->is_spam,
				'reviewed'      => (bool) $log->reviewed,
				'held'          => (bool) $log->held,
				'ip'            => (string) $log->ip_address,
				'author'        => (string) $log->author_name,
				'email'         => (string) $log->author_email,
				'content'       => (string) $log->content,
				'content_stored'=> (bool) $settings->get( 'log_content' ),
				'reasons'       => is_array( $reasons ) ? array_values( $reasons ) : array(),
				'ai_response'   => (string) $log->ai_response,
				'user_agent'    => (string) $log->user_agent,
			)
		);
	}

	/**
	 * Review one log.
	 */
	public static function review_log() {
		check_ajax_referer( 'bbas_admin', 'nonce' );
		self::guard();

		$id      = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$verdict = isset( $_POST['verdict'] ) ? sanitize_key( wp_unslash( $_POST['verdict'] ) ) : '';

		if ( ! $id || ! in_array( $verdict, array( 'spam', 'legit' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'botblocker-antispam' ) ), 400 );
		}

		if ( 'legit' === $verdict ) {
			self::add_to_allowlist( array( $id ) );
		}

		$updated = BotBlocker_Logger::instance()->update_log(
			$id,
			array(
				'is_spam'          => 'spam' === $verdict ? 1 : 0,
				'detection_method' => 'manual',
				'reviewed'         => 1,
			)
		);

		if ( ! $updated ) {
			wp_send_json_error( array( 'message' => __( 'Could not update the log entry.', 'botblocker-antispam' ) ), 500 );
		}

		BotBlocker_Classifier::instance()->maybe_train();
		self::invalidate();

		wp_send_json_success( array( 'id' => $id, 'verdict' => $verdict ) );
	}

	/**
	 * Clear logs.
	 */
	public static function clear_logs() {
		check_ajax_referer( 'bbas_admin', 'nonce' );
		self::guard();

		$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'older';
		$days = isset( $_POST['days'] ) ? absint( $_POST['days'] ) : 0;

		$result = BotBlocker_Logger::instance()->clear_logs( 'all' === $mode ? null : max( 1, $days ) );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 500 );
		}

		self::invalidate();

		wp_send_json_success(
			array(
				'deleted' => (int) $result,
				'message' => sprintf(
					/* translators: %s: number of deleted rows */
					_n( '%s log entry deleted.', '%s log entries deleted.', (int) $result, 'botblocker-antispam' ),
					number_format_i18n( (int) $result )
				),
			)
		);
	}

	/**
	 * Dashboard chart data for a selected period.
	 */
	public static function dashboard_charts() {
		check_ajax_referer( 'bbas_admin', 'nonce' );
		self::guard();

		$range = isset( $_POST['range'] ) ? sanitize_text_field( wp_unslash( $_POST['range'] ) ) : '30d';

		wp_send_json_success( BotBlocker_Dashboard_Data::chart_payload( $range ) );
	}

	/**
	 * AI health check.
	 */
	public static function ai_health() {
		check_ajax_referer( 'bbas_admin', 'nonce' );
		self::guard();

		$result = BotBlocker_AI_Client::instance()->health_check();
		delete_transient( 'botblocker_health_cache' );

		wp_send_json_success( $result );
	}

	/**
	 * Retrain the classifier.
	 */
	public static function retrain_classifier() {
		check_ajax_referer( 'bbas_admin', 'nonce' );
		self::guard();

		$classifier = BotBlocker_Classifier::instance();
		$ready      = $classifier->train();
		$model      = get_option( 'botblocker_classifier_model', array() );
		$model      = is_array( $model ) ? $model : array();

		wp_send_json_success(
			array(
				'ready'      => (bool) $ready,
				'samples'    => isset( $model['spam_docs'] ) ? (int) $model['spam_docs'] + (int) $model['legit_docs'] : 0,
				'spam_docs'  => isset( $model['spam_docs'] ) ? (int) $model['spam_docs'] : 0,
				'legit_docs' => isset( $model['legit_docs'] ) ? (int) $model['legit_docs'] : 0,
				'message'    => $ready ? __( 'Classifier retrained.', 'botblocker-antispam' ) : __( 'Not enough reviewed samples to train the classifier yet.', 'botblocker-antispam' ),
			)
		);
	}

	/**
	 * Clear statistics and health caches.
	 */
	public static function clear_cache() {
		check_ajax_referer( 'bbas_admin', 'nonce' );
		self::guard();

		BotBlocker_Logger::instance()->invalidate_stats_cache();
		delete_transient( 'botblocker_health_cache' );
		delete_transient( 'botblocker_ai_circuit' );
		delete_transient( 'botblocker_ai_failures' );
		delete_transient( 'botblocker_ai_last_error' );

		wp_send_json_success( array( 'message' => __( 'Caches cleared.', 'botblocker-antispam' ) ) );
	}

	/**
	 * Mark notifications read.
	 */
	public static function mark_notifications_read() {
		check_ajax_referer( 'bbas_admin', 'nonce' );
		self::guard();
		BotBlocker_Notifications::mark_all_read();
		wp_send_json_success( array( 'message' => __( 'All notifications marked as read.', 'botblocker-antispam' ) ) );
	}

	/**
	 * Dismiss one notification.
	 */
	public static function dismiss_notification() {
		check_ajax_referer( 'bbas_admin', 'nonce' );
		self::guard();

		$id = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
		if ( '' !== $id ) {
			BotBlocker_Notifications::dismiss( $id );
		}

		wp_send_json_success( array( 'id' => $id ) );
	}

	/**
	 * Add log author email/IP to the allowlist.
	 *
	 * @param array $ids Log ids.
	 */
	public static function add_to_allowlist( $ids ) {
		$settings = BotBlocker_Settings::instance();
		$logger   = BotBlocker_Logger::instance();
		$entries  = $settings->get_lines( 'allowlist' );

		foreach ( (array) $ids as $id ) {
			$log = $logger->get_log( $id );
			if ( ! $log ) {
				continue;
			}
			if ( ! empty( $log->author_email ) ) {
				$entries[] = strtolower( (string) $log->author_email );
			}
			if ( ! empty( $log->ip_address ) ) {
				$entries[] = (string) $log->ip_address;
			}
		}

		$entries = array_values( array_unique( array_filter( array_map( 'trim', $entries ) ) ) );
		$settings->set( 'allowlist', implode( "\n", $entries ) );
		$settings->save();
	}

	/**
	 * Invalidate caches touched by settings or log changes.
	 */
	public static function invalidate() {
		BotBlocker_Logger::instance()->invalidate_stats_cache();
		delete_transient( 'botblocker_health_cache' );
		delete_transient( 'botblocker_ai_circuit' );
		delete_transient( 'botblocker_ai_failures' );
	}
}
