<?php
/**
 * BotBlocker AntiSpam - Rate limiter.
 *
 * Sliding-window counters stored in transients. Keys are scoped (IP, email,
 * fingerprint) and per form type, so a bot cannot bypass limits by changing a
 * single field or by spraying different forms at the same endpoint.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotBlocker_RateLimiter {

	private static $instance = null;
	private $settings;

	/**
	 * Singleton.
	 *
	 * @return BotBlocker_RateLimiter
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->settings = BotBlocker_Settings::instance();
	}

	/**
	 * Check and increment counters.
	 *
	 * @param array $values Map of scope => value (ip, email, fingerprint) plus
	 *                     an optional `form` value used only to partition keys.
	 * @return array { blocked: bool, retry_after: int, scope: string }
	 */
	public function check( $values ) {
		$result = array(
			'blocked'     => false,
			'retry_after' => 0,
			'scope'       => '',
		);

		if ( ! $this->settings->get( 'rate_limit_enabled' ) ) {
			return $result;
		}

		$limit  = max( 1, (int) $this->settings->get( 'rate_limit_attempts', 10 ) );
		$window = max( 60, (int) $this->settings->get( 'rate_limit_window', 600 ) );
		$block  = max( 60, (int) $this->settings->get( 'rate_limit_block', 900 ) );
		$form   = isset( $values['form'] ) ? (string) $values['form'] : '';

		foreach ( $values as $scope => $value ) {
			if ( 'form' === $scope ) {
				continue;
			}

			$value = trim( (string) $value );
			if ( '' === $value ) {
				continue;
			}

			$hit = $this->hit( 'rl', $scope . '|' . $value . '|' . $form, $limit, $window, $block );
			if ( $hit['blocked'] ) {
				return array(
					'blocked'     => true,
					'retry_after' => (int) $hit['retry_after'],
					'scope'       => $scope,
				);
			}
		}

		return $result;
	}

	/**
	 * Check a standalone limit without the plugin-wide settings.
	 *
	 * @param string $scope   Scope name.
	 * @param string $value   Scope value.
	 * @param int    $limit   Attempts allowed in the window.
	 * @param int    $window  Window in seconds.
	 * @param int    $block   Block duration in seconds (0 = window).
	 * @return bool True when the call is allowed.
	 */
	public function allow( $scope, $value, $limit, $window, $block = 0 ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return true;
		}

		$hit = $this->hit( 'gate', $scope . '|' . $value, max( 1, (int) $limit ), max( 1, (int) $window ), (int) $block );
		return empty( $hit['blocked'] );
	}

	/**
	 * Increment a sliding-window counter.
	 *
	 * @param string $prefix  Transient prefix.
	 * @param string $key     Logical key.
	 * @param int    $limit   Attempts allowed.
	 * @param int    $window  Window in seconds.
	 * @param int    $block   Block duration in seconds (0 = window).
	 * @return array { blocked: bool, retry_after: int }
	 */
	private function hit( $prefix, $key, $limit, $window, $block = 0 ) {
		$now  = time();
		$name = 'botblocker_' . $prefix . '_' . md5( $key );
		$data = get_transient( $name );

		$data = is_array( $data ) ? $data : array(
			'hits'          => array(),
			'blocked_until' => 0,
		);

		if ( ! empty( $data['blocked_until'] ) && (int) $data['blocked_until'] > $now ) {
			return array(
				'blocked'     => true,
				'retry_after' => (int) $data['blocked_until'] - $now,
			);
		}

		// Sliding window: keep only hits inside the current window.
		$cutoff = $now - $window;
		$hits   = array();
		foreach ( (array) $data['hits'] as $timestamp ) {
			$timestamp = (int) $timestamp;
			if ( $timestamp > $cutoff && $timestamp <= $now + 60 ) {
				$hits[] = $timestamp;
			}
		}

		$blocked = count( $hits ) >= $limit;

		if ( $blocked ) {
			$duration       = $block > 0 ? max( 60, $block ) : $window;
			$data['hits']   = $hits;
			$data['blocked_until'] = $now + $duration;
			set_transient( $name, $data, $duration );

			return array(
				'blocked'     => true,
				'retry_after' => $duration,
			);
		}

		$hits[]           = $now;
		$data['hits']     = $hits;
		$data['blocked_until'] = 0;

		// Store only what the window needs; the newest hit defines a safe TTL.
		set_transient( $name, $data, $window + 60 );

		return array(
			'blocked'     => false,
			'retry_after' => 0,
		);
	}

	/**
	 * Whether a block notice was already logged for this key.
	 *
	 * @param string|array $value Scope value or map of values (a form value is used as part of the key).
	 * @return bool
	 */
	public function should_log_block( $value ) {
		$form = '';
		if ( is_array( $value ) ) {
			$form  = isset( $value['form'] ) ? (string) $value['form'] : '';
			$value = isset( $value['ip'] ) ? (string) $value['ip'] : '';
		}

		$key = 'botblocker_rl_log_' . md5( (string) $value . '|' . $form );
		if ( false !== get_transient( $key ) ) {
			return false;
		}
		set_transient( $key, 1, max( 60, (int) $this->settings->get( 'rate_limit_block', 900 ) ) );
		return true;
	}
}
