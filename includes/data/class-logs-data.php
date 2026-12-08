<?php
/**
 * Logs view model.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Logs data.
 */
final class BotBlocker_Logs_Data {

	/**
	 * Build logs data.
	 *
	 * @return array
	 */
	public static function build() {
		$logger   = BotBlocker_Logger::instance();
		$settings = BotBlocker_Settings::instance();

		$query = BotBlocker_Request::logs_filters();
		$status   = $query['status'];
		$form     = $query['form'];
		$search   = $query['search'];
		$from     = $query['from'];
		$to       = $query['to'];
		$paged    = $query['paged'];
		$per_page = $query['per_page'];

		if ( ! in_array( $status, array( 'all', 'spam', 'legit', 'held' ), true ) ) {
			$status = 'all';
		}
		if ( ! in_array( $per_page, array( 20, 50, 100 ), true ) ) {
			$per_page = 20;
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from ) ) {
			$from = '';
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $to ) ) {
			$to = '';
		}

		$args = array(
			'page'      => $paged,
			'per_page'  => $per_page,
			'is_spam'   => 'spam' === $status ? 1 : ( 'legit' === $status ? 0 : null ),
			'held'      => 'held' === $status ? 1 : null,
			'form_type' => $form,
			'search'    => $search,
			'date_from' => $from,
			'date_to'   => $to,
		);

		$result    = $logger->get_logs( $args );
		$stats     = $logger->get_stats( 30 );
		$date_fmt  = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$rows      = array();

		foreach ( $result['logs'] as $log ) {
			$reasons = json_decode( (string) $log->reasons, true );
			$rows[]  = array(
				'id'        => (int) $log->id,
				'date'      => mysql2date( $date_fmt, $log->created_at ),
				'iso'       => mysql2date( 'c', $log->created_at ),
				'form'      => BotBlocker_UI::form_label( (string) $log->form_type ),
				'form_raw'  => (string) $log->form_type,
				'author'    => (string) $log->author_name,
				'email'     => (string) $log->author_email,
				'score'     => (float) $log->spam_score,
				'method'    => BotBlocker_UI::method_label( (string) $log->detection_method ),
				'ip'        => (string) $log->ip_address,
				'is_spam'   => (bool) $log->is_spam,
				'reviewed'  => (bool) $log->reviewed,
				'held'      => (bool) $log->held,
				'content'   => (string) $log->content,
				'reasons'   => is_array( $reasons ) ? $reasons : array(),
				'ai'        => (string) $log->ai_response,
				'agent'     => (string) $log->user_agent,
			);
		}

		$filter_args = array(
			'status'   => 'all' === $status ? '' : $status,
			'form'     => $form,
			's'        => $search,
			'from'     => $from,
			'to'       => $to,
			'per_page' => $per_page !== 20 ? $per_page : '',
		);

		return array(
			'rows'       => $rows,
			'total'      => (int) $result['total'],
			'pages'      => max( 1, (int) $result['pages'] ),
			'paged'      => $paged,
			'per_page'   => $per_page,
			'window'     => self::pagination_window( $paged, max( 1, (int) $result['pages'] ) ),
			'filters'    => array(
				'status'   => $status,
				'form'     => $form,
				's'        => $search,
				'from'     => $from,
				'to'       => $to,
				'per_page' => $per_page,
			),
			'filter_args'=> $filter_args,
			'has_filters'=> ( 'all' !== $status || '' !== $form || '' !== $search || '' !== $from || '' !== $to ),
			'stats'      => $stats,
			'held'       => $logger->count_held(),
			'form_types' => self::form_types(),
			'log_content'=> (bool) $settings->get( 'log_content' ),
			'export_url' => wp_nonce_url(
				add_query_arg(
					array_merge( array( 'action' => 'bbas_export_logs' ), array_filter( $filter_args ) ),
					admin_url( 'admin-post.php' )
				),
				'bbas_export_logs'
			),
		);
	}

	/**
	 * Available form types.
	 *
	 * @return array
	 */
	public static function form_types() {
		$types = array(
			'comment'      => __( 'Comments', 'botblocker-antispam' ),
			'registration' => __( 'Registration', 'botblocker-antispam' ),
			'cf7'          => __( 'Contact Form 7', 'botblocker-antispam' ),
			'wpforms'      => __( 'WPForms', 'botblocker-antispam' ),
			'elementor'    => __( 'Elementor', 'botblocker-antispam' ),
			'gravity'      => __( 'Gravity Forms', 'botblocker-antispam' ),
			'ninja'        => __( 'Ninja Forms', 'botblocker-antispam' ),
			'fluent'       => __( 'Fluent Forms', 'botblocker-antispam' ),
			'forminator'   => __( 'Forminator', 'botblocker-antispam' ),
			'woocommerce'  => __( 'WooCommerce', 'botblocker-antispam' ),
			'bbpress'      => __( 'bbPress', 'botblocker-antispam' ),
			'buddypress'   => __( 'BuddyPress', 'botblocker-antispam' ),
			'newsletter'   => __( 'Newsletter', 'botblocker-antispam' ),
			'external'     => __( 'Custom form', 'botblocker-antispam' ),
		);

		return $types;
	}

	/**
	 * Page window.
	 *
	 * @param int $page  Current page.
	 * @param int $pages Total pages.
	 * @return array
	 */
	public static function pagination_window( $page, $pages ) {
		$page  = max( 1, (int) $page );
		$pages = max( 1, (int) $pages );
		$start = max( 1, $page - 2 );
		$end   = min( $pages, $page + 2 );
		$out   = array();

		if ( $start > 1 ) {
			$out[] = 1;
			if ( $start > 2 ) {
				$out[] = '...';
			}
		}
		for ( $i = $start; $i <= $end; $i++ ) {
			$out[] = $i;
		}
		if ( $end < $pages ) {
			if ( $end < $pages - 1 ) {
				$out[] = '...';
			}
			$out[] = $pages;
		}

		return $out;
	}
}
