<?php
/**
 * Dashboard view model.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dashboard data.
 */
final class BotBlocker_Dashboard_Data {

	/**
	 * Supported ranges in days.
	 *
	 * @return array
	 */
	public static function ranges() {
		return array( 7, 30, 90 );
	}

	/**
	 * Normalise a range request ("7d", "30", "90d") to days.
	 *
	 * @param mixed $range Raw range.
	 * @return int
	 */
	public static function normalise_range( $range ) {
		$range = strtolower( trim( (string) $range ) );
		$range = (int) rtrim( $range, 'd' );

		return in_array( $range, self::ranges(), true ) ? $range : 30;
	}

	/**
	 * Range from the current request.
	 *
	 * @return int
	 */
	public static function requested_range() {
		$range = BotBlocker_Request::dashboard_range();

		return self::normalise_range( $range );
	}

	/**
	 * Build dashboard data.
	 *
	 * @param int|null $days Optional range override.
	 * @return array
	 */
	public static function build( $days = null ) {
		$days     = null === $days ? self::requested_range() : self::normalise_range( $days );
		$settings = BotBlocker_Settings::instance();
		$logger   = BotBlocker_Logger::instance();
		$all      = $settings->get_all();
		$stats    = $logger->get_stats( $days );
		$health   = BotBlocker_Health::summary();
		$enabled  = ! empty( $all['enabled'] );

		$daily_map = array();
		foreach ( (array) $stats['daily'] as $row ) {
			$daily_map[ (string) $row->date ] = $row;
		}

		$labels = array();
		$spam   = array();
		$legit  = array();
		$total  = array();
		$sr     = array();
		$today  = (int) current_time( 'timestamp' );

		for ( $i = $days - 1; $i >= 0; $i-- ) {
			$ts   = $today - ( $i * DAY_IN_SECONDS );
			$date = gmdate( 'Y-m-d', $ts );
			$row  = isset( $daily_map[ $date ] ) ? $daily_map[ $date ] : null;
			$labels[] = wp_date( 'M j', $ts );
			$spam[]   = $row ? (int) $row->spam : 0;
			$legit[]  = $row ? (int) $row->legit : 0;
			$total[]  = $row ? (int) $row->total : 0;
			$sr[]     = array(
				'date'  => $labels[ count( $labels ) - 1 ],
				'spam'  => $row ? (int) $row->spam : 0,
				'legit' => $row ? (int) $row->legit : 0,
			);
		}

		$methods = array();
		foreach ( (array) $stats['by_method'] as $row ) {
			$methods[] = array(
				'label' => BotBlocker_UI::method_label( (string) $row->detection_method ),
				'value' => (int) $row->count,
			);
		}

		$forms = array();
		foreach ( (array) $stats['by_form'] as $row ) {
			$forms[] = array(
				'label' => BotBlocker_UI::form_label( (string) $row->form_type ),
				'count' => (int) $row->count,
				'spam'  => (int) $row->spam,
			);
		}
		usort(
			$forms,
			static function ( $a, $b ) {
				return $b['count'] <=> $a['count'];
			}
		);

		$scores = self::score_distribution( isset( $stats['score_buckets'] ) ? $stats['score_buckets'] : array() );

		$layer_labels = array();
		if ( $all['honeypot_enabled'] ) {
			$layer_labels[] = __( 'honeypot', 'botblocker-antispam' );
		}
		if ( $all['timing_enabled'] ) {
			$layer_labels[] = __( 'timing', 'botblocker-antispam' );
		}
		if ( $all['heuristic_enabled'] ) {
			$layer_labels[] = __( 'heuristics', 'botblocker-antispam' );
		}
		if ( $all['rate_limit_enabled'] ) {
			$layer_labels[] = __( 'rate limiting', 'botblocker-antispam' );
		}

		$form_count = 0;
		foreach ( array_keys( $all ) as $key ) {
			if ( 0 === strpos( $key, 'protect_' ) && ! empty( $all[ $key ] ) ) {
				++$form_count;
			}
		}

		$summary = '';
		if ( $layer_labels ) {
			$summary = sprintf(
				/* translators: 1: comma separated layers, 2: number of form types */
				_n( '%1$s is protecting %2$s form type.', '%1$s are protecting %2$s form types.', (int) $form_count, 'botblocker-antispam' ),
				self::join_words( $layer_labels ),
				number_format_i18n( $form_count )
			);
		} else {
			$summary = __( 'No protection layer is active right now.', 'botblocker-antispam' );
		}

		$ai = array( 'status' => 'disabled', 'message' => '' );
		if ( $all['ai_enabled'] ) {
			$cached = get_transient( 'botblocker_health_cache' );
			$ai     = is_array( $cached ) ? $cached : array( 'status' => 'unknown', 'message' => __( 'Not checked yet.', 'botblocker-antispam' ) );
		}

		$days_with_data = isset( $stats['days_with_data'] ) ? (int) $stats['days_with_data'] : 0;

		return array(
			'settings'    => $all,
			'stats'       => $stats,
			'health'      => $health,
			'enabled'     => $enabled,
			'summary'     => $summary,
			'range'       => array(
				'days'    => $days,
				'key'     => $days . 'd',
				'options' => self::ranges(),
			),
			'one_day'     => 1 === $days_with_data,
			'has_data'    => (int) $stats['total'] > 0,
			'chart'       => array(
				'labels'  => $labels,
				'spam'    => $spam,
				'legit'   => $legit,
				'total'   => $total,
				'methods' => $methods,
				'forms'   => array_slice( $forms, 0, 5 ),
				'scores'  => $scores,
				'sr'      => array(
					'activity' => $sr,
					'methods'  => $methods,
					'scores'   => $scores,
				),
			),
			'ai'          => $ai,
			'held'        => $logger->count_held(),
			'total_all'   => (int) $stats['total_all_time'],
			'forms_count' => $form_count,
		);
	}

	/**
	 * Chart payload for AJAX period switching.
	 *
	 * @param int|string $range Range.
	 * @return array
	 */
	public static function chart_payload( $range ) {
		$days = self::normalise_range( $range );
		$data = self::build( $days );

		return array(
			'range'       => $data['range']['key'],
			'range_days'  => $days,
			'one_day'     => (bool) $data['one_day'],
			'empty'       => ! $data['has_data'],
			'labels'      => $data['chart']['labels'],
			'series'      => array(
				'spam'  => $data['chart']['spam'],
				'legit' => $data['chart']['legit'],
				'total' => $data['chart']['total'],
			),
			'methods'     => $data['chart']['methods'],
			'forms'       => $data['chart']['forms'],
			'scores'      => $data['chart']['scores'],
			'sr'          => $data['chart']['sr'],
			'kpi'         => array(
				'total'        => (int) $data['stats']['total'],
				'spam'         => (int) $data['stats']['spam_count'],
				'legit'        => (int) $data['stats']['legit_count'],
				'block_rate'   => (float) $data['stats']['block_rate'],
				'total_all'    => (int) $data['total_all'],
				'activity_sub' => sprintf(
					/* translators: %d: number of days */
					__( 'Submissions over the last %d days', 'botblocker-antispam' ),
					$days
				),
				'total_sub'    => sprintf(
					/* translators: 1: number of days, 2: total number of submissions */
					__( '%1$d days · all time: %2$s', 'botblocker-antispam' ),
					$days,
					number_format_i18n( $data['total_all'] )
				),
				'rate_sub'   => sprintf(
					/* translators: %s: percentage of spam submissions */
					__( '%s%% of submissions', 'botblocker-antispam' ),
					number_format_i18n( (float) $data['stats']['block_rate'], 1 )
				),
				'legit_sub'  => sprintf(
					/* translators: %d: number of days */
					_n( '%d day', '%d days', $days, 'botblocker-antispam' ),
					$days
				),
			),
		);
	}

	/**
	 * Five score buckets with labels.
	 *
	 * @param array $buckets Raw counts.
	 * @return array
	 */
	private static function score_distribution( $buckets ) {
		$labels = array( '0–20', '20–40', '40–60', '60–80', '80–100' );
		$out    = array();

		for ( $i = 0; $i < 5; $i++ ) {
			$out[] = array(
				'bucket' => $labels[ $i ],
				'count'  => isset( $buckets[ $i ] ) ? (int) $buckets[ $i ] : 0,
			);
		}

		return $out;
	}

	/**
	 * Join words with commas and "and".
	 *
	 * @param array $words Words.
	 * @return string
	 */
	private static function join_words( $words ) {
		if ( count( $words ) <= 1 ) {
			return (string) reset( $words );
		}

		$last = array_pop( $words );

		return implode( ', ', $words ) . ' ' . __( 'and', 'botblocker-antispam' ) . ' ' . $last;
	}
}
