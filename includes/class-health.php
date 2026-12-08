<?php
/**
 * Protection health checklist and score.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Health score.
 */
final class BotBlocker_Health {

	/**
	 * Cached result.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Full summary.
	 *
	 * @param bool $force Force recalculation.
	 * @return array
	 */
	public static function summary( $force = false ) {
		if ( null !== self::$cache && ! $force ) {
			return self::$cache;
		}

		$settings = BotBlocker_Settings::instance();
		$logger   = BotBlocker_Logger::instance();

		$surfaces = 0;
		foreach ( array_keys( $settings->get_defaults() ) as $key ) {
			if ( 0 === strpos( $key, 'protect_' ) && $settings->get( $key ) ) {
				++$surfaces;
			}
		}
		if ( $settings->get( 'custom_form_enabled' ) ) {
			++$surfaces;
		}

		$lists = ( '' !== trim( (string) $settings->get( 'allowlist' ) ) ) || ( '' !== trim( (string) $settings->get( 'blocklist' ) ) );
		$db_ok = $logger->table_exists();
		$cron  = (bool) wp_next_scheduled( 'botblocker_daily_maintenance' );
		$retention = (int) $settings->get( 'retention_days', 0 );
		$privacy_ok = ! $settings->get( 'log_content' ) || $settings->get( 'anonymize_ip' );

		$items = array(
			self::item( 'enabled', 'Detection', __( 'Master switch is on', 'botblocker-antispam' ), 3, $settings->get( 'enabled' ) ? 'ok' : 'off', 'enabled' ),
			self::item( 'honeypot', 'Detection', __( 'Honeypot field is active', 'botblocker-antispam' ), 2, $settings->get( 'honeypot_enabled' ) ? 'ok' : 'off', 'honeypot_enabled' ),
			self::item( 'timing', 'Detection', __( 'Timing or signed token is active', 'botblocker-antispam' ), 2, ( $settings->get( 'timing_enabled' ) || $settings->get( 'token_required' ) ) ? 'ok' : 'off', $settings->get( 'timing_enabled' ) ? 'timing_threshold' : 'token_required' ),
			self::item( 'heuristics', 'Detection', __( 'Heuristics are active', 'botblocker-antispam' ), 2, $settings->get( 'heuristic_enabled' ) ? 'ok' : 'off', 'heuristic_enabled' ),
			self::item( 'comments', 'Forms', __( 'Comments or registration protected', 'botblocker-antispam' ), 2, ( $settings->get( 'protect_comments' ) || $settings->get( 'protect_registration' ) ) ? 'ok' : 'off', 'protect_comments' ),
			self::item( 'surfaces', 'Forms', __( 'At least three form types are protected', 'botblocker-antispam' ), 1, $surfaces >= 3 ? 'ok' : ( $surfaces > 0 ? 'warn' : 'off' ), 'protect_comments' ),
			self::item( 'rate', 'Forms', __( 'Rate limiting is active', 'botblocker-antispam' ), 2, $settings->get( 'rate_limit_enabled' ) ? 'ok' : 'off', 'rate_limit_enabled' ),
			self::item( 'lists', 'Forms', __( 'Allow or block list configured', 'botblocker-antispam' ), 1, $lists ? 'ok' : 'off', 'allowlist' ),
			self::item( 'db', 'System', __( 'Log table exists', 'botblocker-antispam' ), 3, $db_ok ? 'ok' : 'off', '', 'tools' ),
			self::item( 'cron', 'System', __( 'Daily maintenance is scheduled', 'botblocker-antispam' ), 2, $cron ? 'ok' : 'off', '', 'tools' ),
			self::item( 'retention', 'System', __( 'Log retention is limited', 'botblocker-antispam' ), 1, $retention > 0 ? 'ok' : 'warn', 'retention_days' ),
			self::item( 'privacy', 'System', __( 'Stored data is privacy safe', 'botblocker-antispam' ), 1, $privacy_ok ? 'ok' : 'warn', 'log_content' ),
		);

		$ai_state = 'off';
		$ai_hint  = __( 'Optional service is disabled.', 'botblocker-antispam' );
		if ( $settings->get( 'ai_enabled' ) ) {
			$cached = get_transient( 'botblocker_health_cache' );
			if ( is_array( $cached ) && isset( $cached['status'] ) ) {
				$ai_state = 'connected' === $cached['status'] ? 'ok' : 'warn';
				$ai_hint  = (string) $cached['message'];
			} else {
				$ai_state = 'warn';
				$ai_hint  = __( 'Connection has not been checked yet.', 'botblocker-antispam' );
			}
		}

		$optional = array(
			self::item( 'dev', 'Optional', __( 'WP_DEBUG is off', 'botblocker-antispam' ), 0, ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? 'warn' : 'ok', '', 'tools' ),
		);
		if ( BotBlocker_Settings_Schema::ai_ui_enabled() ) {
			array_unshift(
				$optional,
				self::item( 'ai', 'Optional', __( 'AI service is reachable', 'botblocker-antispam' ), 0, $ai_state, 'ai_enabled', '', $ai_hint )
			);
		}

		$weight_total = 0;
		$weight_ok    = 0;
		$active       = 0;
		$disabled     = 0;
		$attention    = 0;

		foreach ( $items as $item ) {
			$weight_total += $item['weight'];
			if ( 'ok' === $item['state'] ) {
				$weight_ok += $item['weight'];
				++$active;
			} elseif ( 'warn' === $item['state'] ) {
				++$attention;
			} else {
				++$disabled;
			}
		}

		$score  = $weight_total > 0 ? (int) round( ( $weight_ok / $weight_total ) * 100 ) : 0;
		$paused = ! $settings->get( 'enabled' );
		if ( $paused ) {
			$score = 0;
		}

		self::$cache = array(
			'score'     => $score,
			'label'     => self::label( $score, $paused ),
			'paused'    => ! $settings->get( 'enabled' ),
			'items'     => $items,
			'optional'  => $optional,
			'groups'    => self::group_items( $items ),
			'optional_groups' => self::group_items( $optional, 'Optional' ),
			'active'    => $active,
			'disabled'  => $disabled,
			'attention' => $attention,
		);

		return self::$cache;
	}

	/**
	 * Score label.
	 *
	 * @param int  $score  Score.
	 * @param bool $paused Master switch off.
	 * @return string
	 */
	public static function label( $score, $paused = false ) {
		if ( $paused ) {
			return __( 'Paused', 'botblocker-antispam' );
		}
		if ( $score >= 85 ) {
			return __( 'Secure', 'botblocker-antispam' );
		}
		if ( $score >= 70 ) {
			return __( 'Strong', 'botblocker-antispam' );
		}
		if ( $score >= 50 ) {
			return __( 'Moderate', 'botblocker-antispam' );
		}
		if ( $score >= 30 ) {
			return __( 'Weak', 'botblocker-antispam' );
		}

		return __( 'Critical', 'botblocker-antispam' );
	}

	/**
	 * Gauge colour class.
	 *
	 * @param int $score Score.
	 * @return string
	 */
	public static function color_class( $score ) {
		if ( $score >= 85 ) {
			return 'bbas-gauge--secure';
		}
		if ( $score >= 70 ) {
			return 'bbas-gauge--strong';
		}
		if ( $score >= 50 ) {
			return 'bbas-gauge--moderate';
		}
		if ( $score >= 30 ) {
			return 'bbas-gauge--weak';
		}

		return 'bbas-gauge--critical';
	}

	/**
	 * Build a checklist row.
	 *
	 * @param string $id     ID.
	 * @param string $group  Group.
	 * @param string $label  Label.
	 * @param int    $weight Weight.
	 * @param string $state  ok|warn|off.
	 * @param string $key    Setting key.
	 * @param string $page   Page override.
	 * @param string $hint   Extra hint.
	 * @return array
	 */
	private static function item( $id, $group, $label, $weight, $state, $key = '', $page = '', $hint = '' ) {
		$link = '';
		if ( '' !== $key ) {
			$link = BotBlocker_Nav::url( $key, true );
		} elseif ( '' !== $page ) {
			$link = BotBlocker_Nav::page_url( $page, array(), $page );
		}

		return array(
			'id'     => $id,
			'group'  => $group,
			'label'  => $label,
			'weight' => (int) $weight,
			'state'  => $state,
			'link'   => $link,
			'hint'   => $hint,
		);
	}

	/**
	 * Group items for rendering.
	 *
	 * @param array  $items Items.
	 * @param string $force Force one group label.
	 * @return array
	 */
	private static function group_items( $items, $force = '' ) {
		$groups = array();
		foreach ( $items as $item ) {
			$name = '' !== $force ? $force : $item['group'];
			if ( ! isset( $groups[ $name ] ) ) {
				$groups[ $name ] = array( 'title' => $name, 'items' => array() );
			}
			$groups[ $name ]['items'][] = $item;
		}

		return array_values( $groups );
	}
}
