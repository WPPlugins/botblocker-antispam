<?php
/**
 * Real notification feed and flash messages.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Notifications.
 */
final class BotBlocker_Notifications {

	/**
	 * User meta keys.
	 */
	const SEEN_META     = '_bbas_notifications_seen';
	const DISMISSED_META = '_bbas_notifications_dismissed';

	/**
	 * Flash a message for the next request.
	 *
	 * @param string $message Message.
	 * @param string $type    success|error|warning|info.
	 */
	public static function flash( $message, $type = 'success' ) {
		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			return;
		}

		$queue   = get_transient( self::flash_key( $user_id ) );
		$queue   = is_array( $queue ) ? $queue : array();
		$queue[] = array( 'type' => $type, 'message' => $message );
		set_transient( self::flash_key( $user_id ), $queue, 5 * MINUTE_IN_SECONDS );
	}

	/**
	 * Collect flash messages and remove them.
	 *
	 * @return array
	 */
	public static function collect_toasts() {
		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			return array();
		}

		$key   = self::flash_key( $user_id );
		$queue = get_transient( $key );
		delete_transient( $key );

		return is_array( $queue ) ? $queue : array();
	}

	/**
	 * Dynamic feed.
	 *
	 * @return array
	 */
	public static function feed() {
		$settings = BotBlocker_Settings::instance();
		$logger   = BotBlocker_Logger::instance();
		$feed     = array();
		$now      = time();

		$held = $logger->count_held();
		if ( $held > 0 ) {
			$feed[] = array(
				'id'        => 'held',
				'type'      => 'warning',
				'title'     => __( 'Held submissions need review', 'botblocker-antispam' ),
				'message'   => sprintf(
					/* translators: %s: number of held submissions */
					_n( '%s submission is waiting for a decision.', '%s submissions are waiting for a decision.', $held, 'botblocker-antispam' ),
					number_format_i18n( $held )
				),
				'link'      => BotBlocker_Nav::logs_url( array( 'status' => 'held' ) ),
				'link_text' => __( 'Review', 'botblocker-antispam' ),
				'time'      => $now,
			);
		}

		$db_error = get_option( 'botblocker_last_db_error', '' );
		if ( $db_error ) {
			$feed[] = array(
				'id'        => 'db_error',
				'type'      => 'error',
				'title'     => __( 'Database error', 'botblocker-antispam' ),
				'message'   => (string) $db_error,
				'link'      => BotBlocker_Nav::page_url( 'tools', array( 'section' => 'diagnostics' ), 'diagnostics' ),
				'link_text' => __( 'Diagnostics', 'botblocker-antispam' ),
				'time'      => $now,
			);
		}

		if ( BotBlocker_Settings_Schema::ai_ui_enabled() && $settings->get( 'ai_enabled' ) && '' === trim( (string) $settings->get( 'ai_url', '' ) ) ) {
			$feed[] = array(
				'id'        => 'ai_no_url',
				'type'      => 'warning',
				'title'     => __( 'AI analysis has no endpoint', 'botblocker-antispam' ),
				'message'   => __( 'AI is enabled but no API URL is configured.', 'botblocker-antispam' ),
				'link'      => BotBlocker_Nav::url( 'ai_url' ),
				'link_text' => __( 'Fix connection', 'botblocker-antispam' ),
				'time'      => $now,
			);
		}

		$cached = get_transient( 'botblocker_health_cache' );
		if ( BotBlocker_Settings_Schema::ai_ui_enabled() && $settings->get( 'ai_enabled' ) && is_array( $cached ) && isset( $cached['status'] ) && 'unreachable' === $cached['status'] ) {
			$feed[] = array(
				'id'        => 'ai_unreachable',
				'type'      => 'error',
				'title'     => __( 'AI service is unreachable', 'botblocker-antispam' ),
				'message'   => isset( $cached['message'] ) ? (string) $cached['message'] : __( 'The AI service did not answer.', 'botblocker-antispam' ),
				'link'      => BotBlocker_Nav::url( 'ai_url' ),
				'link_text' => __( 'Check connection', 'botblocker-antispam' ),
				'time'      => $now,
			);
		}

		$recent      = $logger->count_since_hours( 24 );
		$recent_spam = $logger->count_since_hours( 24, true );
		if ( $recent >= 20 && $recent > 0 && ( $recent_spam / $recent ) >= 0.7 ) {
			$feed[] = array(
				'id'        => 'spam_spike',
				'type'      => 'warning',
				'title'     => __( 'Spam spike detected', 'botblocker-antispam' ),
				'message'   => sprintf(
					/* translators: 1: spam count, 2: total count */
					__( '%1$s of %2$s submissions in the last 24 hours were spam.', 'botblocker-antispam' ),
					number_format_i18n( $recent_spam ),
					number_format_i18n( $recent )
				),
				'link'      => BotBlocker_Nav::logs_url( array( 'status' => 'spam' ) ),
				'link_text' => __( 'Open logs', 'botblocker-antispam' ),
				'time'      => $now,
			);
		}

		$week = $logger->count_since_hours( 7 * 24 );
		if ( $settings->get( 'enabled' ) && 0 === $week && $logger->count_all() > 0 ) {
			$feed[] = array(
				'id'        => 'no_events',
				'type'      => 'info',
				'title'     => __( 'No events for a week', 'botblocker-antispam' ),
				'message'   => __( 'Protection is on, but no submissions reached the plugin. Check that the relevant forms are enabled.', 'botblocker-antispam' ),
				'link'      => BotBlocker_Nav::url( 'protect_comments' ),
				'link_text' => __( 'Protected forms', 'botblocker-antispam' ),
				'time'      => $now,
			);
		}

		return self::filter_dismissed( $feed );
	}

	/**
	 * Unread count.
	 *
	 * @param array|null $feed Feed.
	 * @return int
	 */
	public static function unread_count( $feed = null ) {
		$feed = null === $feed ? self::feed() : $feed;
		$seen = (int) get_user_meta( get_current_user_id(), self::SEEN_META, true );

		$count = 0;
		foreach ( $feed as $item ) {
			if ( (int) $item['time'] > $seen ) {
				++$count;
			}
		}

		return $count;
	}

	/**
	 * Mark everything as read.
	 */
	public static function mark_all_read() {
		update_user_meta( get_current_user_id(), self::SEEN_META, time() );
	}

	/**
	 * Dismiss one item for seven days.
	 *
	 * @param string $id Item id.
	 */
	public static function dismiss( $id ) {
		$user_id = get_current_user_id();
		$map     = get_user_meta( $user_id, self::DISMISSED_META, true );
		$map     = is_array( $map ) ? $map : array();
		$now     = time();

		foreach ( $map as $key => $time ) {
			if ( ( $now - (int) $time ) > 7 * DAY_IN_SECONDS ) {
				unset( $map[ $key ] );
			}
		}

		$map[ sanitize_key( $id ) ] = $now;
		update_user_meta( $user_id, self::DISMISSED_META, $map );
	}

	/**
	 * Icon for a notification type.
	 *
	 * @param string $type Type.
	 * @return string
	 */
	public static function icon_for_type( $type ) {
		$map = array(
			'error'   => 'alert',
			'warning' => 'warning',
			'success' => 'check',
			'info'    => 'info',
		);

		return isset( $map[ $type ] ) ? $map[ $type ] : 'bell';
	}

	/**
	 * Remove dismissed items.
	 *
	 * @param array $feed Feed.
	 * @return array
	 */
	private static function filter_dismissed( $feed ) {
		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			return $feed;
		}

		$map = get_user_meta( $user_id, self::DISMISSED_META, true );
		if ( ! is_array( $map ) || empty( $map ) ) {
			return $feed;
		}

		$now = time();
		return array_values(
			array_filter(
				$feed,
				static function ( $item ) use ( $map, $now ) {
					if ( ! isset( $map[ $item['id'] ] ) ) {
						return true;
					}
					return ( $now - (int) $map[ $item['id'] ] ) > 7 * DAY_IN_SECONDS;
				}
			)
		);
	}

	/**
	 * Per-user flash transient key.
	 *
	 * @param int $user_id User id.
	 * @return string
	 */
	private static function flash_key( $user_id ) {
		return 'bbas_flash_' . (int) $user_id;
	}
}
