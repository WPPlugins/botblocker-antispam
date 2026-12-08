<?php
/**
 * BotBlocker AntiSpam - Log storage.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Logger manages the custom log table, including its removal on uninstall.

class BotBlocker_Logger {

	private static $instance = null;
	private $table_name;
	private $settings;
	private static $table_checked = null;

	/**
	 * Singleton.
	 *
	 * @return BotBlocker_Logger
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		global $wpdb;
		$this->table_name = $wpdb->prefix . 'botblocker_logs';
		$this->settings   = BotBlocker_Settings::instance();
	}

	/**
	 * Drop the current site's log table during uninstall.
	 */
	public function drop_table() {
		global $wpdb;

		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $this->get_table_name() ) );
	}

	/**
	 * Fetch reviewed rows for classifier training.
	 *
	 * @param int $limit Maximum number of rows.
	 * @return array Reviewed log rows.
	 */
	public function get_training_rows( $limit ) {
		global $wpdb;

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT content, is_spam FROM %i WHERE reviewed = 1 AND content <> '' ORDER BY id DESC LIMIT %d",
				$this->get_table_name(),
				$limit
			)
		);
	}

	/**
	 * Fetch one page of logs for a personal data export.
	 *
	 * @param string $email Email address.
	 * @param int    $page Page number.
	 * @return array Matching log rows.
	 */
	public function get_rows_by_email( $email, $page ) {
		global $wpdb;

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM %i WHERE author_email = %s ORDER BY id ASC LIMIT 100 OFFSET %d",
				$this->get_table_name(),
				$email,
				max( 0, ( (int) $page - 1 ) * 100 )
			)
		);
	}

	/**
	 * Anonymize up to 100 matching log rows while preserving detection history.
	 *
	 * @param string $email Email address.
	 * @return int Number of matching rows selected for anonymization.
	 */
	public function anonymize_by_email( $email ) {
		global $wpdb;

		$table = $this->get_table_name();
		$rows  = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT id FROM %i WHERE author_email = %s ORDER BY id ASC LIMIT 100",
				$table,
				$email
			)
		);

		if ( empty( $rows ) ) {
			return 0;
		}

		$ids = array_map( 'absint', (array) $rows );
		foreach ( $ids as $row_id ) {
			$wpdb->query( $wpdb->prepare( "UPDATE %i SET author_email = '', author_name = '', ip_address = '', content = '', user_agent = '' WHERE id = %d", $table, $row_id ) );
		}

		$this->invalidate_stats_cache();

		return count( $ids );
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public function get_table_name() {
		$this->refresh_table();
		return $this->table_name;
	}

	/**
	 * Refresh the table name after a multisite switch.
	 */
	private function refresh_table() {
		global $wpdb;
		$table = $wpdb->prefix . 'botblocker_logs';
		if ( $table !== $this->table_name ) {
			$this->table_name    = $table;
			self::$table_checked = null;
		}
	}

	/**
	 * Whether the log table exists.
	 *
	 * @return bool
	 */
	public function table_exists() {
		global $wpdb;

		$this->refresh_table();

		if ( true === self::$table_checked ) {
			return true;
		}

		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $this->table_name ) );

		if ( $found === $this->table_name ) {
			self::$table_checked = true;
			return true;
		}

		// Try to create it once per request, but only from the admin side:
		// public requests must never run DDL.
		if ( class_exists( 'BotBlocker_Core' ) && function_exists( 'is_admin' ) && is_admin() ) {
			BotBlocker_Core::create_tables();
			$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $this->table_name ) );
			if ( $found === $this->table_name ) {
				self::$table_checked = true;
				return true;
			}
		}

		update_option( 'botblocker_last_db_error', __( 'Log table is missing and could not be created.', 'botblocker-antispam' ), false );
		return false;
	}

	/**
	 * Reset the table-exists cache (tests/activation).
	 */
	public static function reset_table_cache() {
		self::$table_checked = null;
	}

	/**
	 * Insert a log row.
	 *
	 * @param array $data Log data.
	 * @return int|false Insert id or false.
	 */
	public function log( $data ) {
		global $wpdb;

		$this->refresh_table();

		if ( ! $this->table_exists() ) {
			return false;
		}

		$defaults = array(
			'request_id'       => wp_generate_uuid4(),
			'form_type'        => 'comment',
			'author_name'      => '',
			'author_email'     => '',
			'content'          => '',
			'content_length'   => 0,
			'links_count'      => 0,
			'time_to_submit'   => 0,
			'is_spam'          => 0,
			'spam_score'       => 0,
			'detection_method' => 'local',
			'reasons'          => '',
			'action'           => 'allow',
			'held'             => 0,
			'ai_response'      => '',
			'ip_address'       => '',
			'user_agent'       => '',
			'reviewed'         => 0,
			'created_at'       => $this->now(),
		);

		$data = wp_parse_args( $data, $defaults );

		if ( ! $this->settings->get( 'log_content' ) ) {
			$data['content'] = '';
		}

		if ( empty( $data['ip_address'] ) ) {
			$data['ip_address'] = BotBlocker_Request::ip();
		}

		if ( $this->settings->get( 'anonymize_ip' ) ) {
			$data['ip_address'] = $this->anonymize_ip( $data['ip_address'] );
		}

		if ( empty( $data['user_agent'] ) ) {
			$data['user_agent'] = BotBlocker_Request::user_agent();
		}

		if ( is_array( $data['reasons'] ) ) {
			$data['reasons'] = wp_json_encode( array_values( $data['reasons'] ) );
		}

		if ( is_array( $data['ai_response'] ) ) {
			$data['ai_response'] = wp_json_encode( $data['ai_response'] );
		}

		$data['content']    = mb_substr( (string) $data['content'], 0, 5000 );
		$data['user_agent'] = mb_substr( (string) $data['user_agent'], 0, 255 );

		$result = $wpdb->insert( $this->table_name, $data );

		if ( false === $result ) {
			$error = isset( $wpdb->last_error ) ? (string) $wpdb->last_error : 'unknown database error';
			update_option( 'botblocker_last_db_error', sanitize_text_field( $error ), false );
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( '[BotBlocker logger] insert failed: ' . $error ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- WP_DEBUG only; leaves a server-side trace of failed log writes.
			}
			return false;
		}

		delete_option( 'botblocker_last_db_error' );
		$this->invalidate_stats_cache();

		return $result;
	}

	/**
	 * Current local MySQL time.
	 *
	 * @return string
	 */
	private function now() {
		return current_time( 'mysql' );
	}

	/**
	 * Local date N days ago in MySQL format.
	 *
	 * @param int $days Days.
	 * @return string
	 */
	private function date_from_days( $days ) {
		$timestamp = function_exists( 'current_time' ) ? (int) current_time( 'timestamp' ) : time();
		return gmdate( 'Y-m-d', $timestamp - ( (int) $days * DAY_IN_SECONDS ) );
	}

	/**
	 * Query logs.
	 *
	 * @param array $args Query args.
	 * @return array
	 */
	public function get_logs( $args = array() ) {
		global $wpdb;

		$this->refresh_table();

		$defaults = array(
			'per_page'  => 20,
			'page'      => 1,
			'orderby'   => 'created_at',
			'order'     => 'DESC',
			'is_spam'   => null,
			'form_type' => '',
			'date_from' => '',
			'date_to'   => '',
			'search'    => '',
			'reviewed'  => null,
			'held'      => null,
		);

		$args = wp_parse_args( $args, $defaults );

		$is_spam_on  = null === $args['is_spam'] ? 0 : 1;
		$is_spam_val = null === $args['is_spam'] ? 0 : (int) $args['is_spam'];

		$reviewed_on  = null === $args['reviewed'] ? 0 : 1;
		$reviewed_val = null === $args['reviewed'] ? 0 : (int) $args['reviewed'];

		$held_on  = null === $args['held'] ? 0 : 1;
		$held_val = null === $args['held'] ? 0 : (int) $args['held'];

		$form_val = (string) $args['form_type'];

		// MySQL strict mode validates both sides of OR, so inactive date filters
		// bind valid boundary values instead of an empty string.
		$from_on  = '' === (string) $args['date_from'] ? 0 : 1;
		$from_val = $from_on ? $args['date_from'] . ' 00:00:00' : '1970-01-01 00:00:00';

		$to_on  = '' === (string) $args['date_to'] ? 0 : 1;
		$to_val = $to_on ? $args['date_to'] . ' 23:59:59' : '9999-12-31 23:59:59';

		$search_val = '' === (string) $args['search'] ? '' : '%' . $wpdb->esc_like( $args['search'] ) . '%';

		$allowed_orderby = array( 'created_at', 'spam_score', 'content_length', 'time_to_submit' );
		if ( ! in_array( $args['orderby'], $allowed_orderby, true ) ) {
			$args['orderby'] = 'created_at';
		}

		$count = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE ( %d = 0 OR is_spam = %d ) AND ( %d = 0 OR reviewed = %d ) AND ( %d = 0 OR held = %d ) AND ( %s = \'\' OR form_type = %s ) AND ( %d = 0 OR created_at >= %s ) AND ( %d = 0 OR created_at <= %s ) AND ( %s = \'\' OR content LIKE %s OR author_name LIKE %s OR author_email LIKE %s OR ip_address LIKE %s )',
				$this->table_name,
				$is_spam_on,
				$is_spam_val,
				$reviewed_on,
				$reviewed_val,
				$held_on,
				$held_val,
				$form_val,
				$form_val,
				$from_on,
				$from_val,
				$to_on,
				$to_val,
				$search_val,
				$search_val,
				$search_val,
				$search_val,
				$search_val
			)
		);

		$per_page = (int) $args['per_page'];
		$page     = max( 1, (int) $args['page'] );
		$offset   = $per_page > 0 ? ( $page - 1 ) * $per_page : 0;
		// A zero per_page means "all rows" (CSV export); LIMIT is a no-op at this size.
		$limit = $per_page > 0 ? $per_page : PHP_INT_MAX;

		if ( 'ASC' === strtoupper( $args['order'] ) ) {
			$logs = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE ( %d = 0 OR is_spam = %d ) AND ( %d = 0 OR reviewed = %d ) AND ( %d = 0 OR held = %d ) AND ( %s = \'\' OR form_type = %s ) AND ( %d = 0 OR created_at >= %s ) AND ( %d = 0 OR created_at <= %s ) AND ( %s = \'\' OR content LIKE %s OR author_name LIKE %s OR author_email LIKE %s OR ip_address LIKE %s ) ORDER BY %i ASC LIMIT %d OFFSET %d',
					$this->table_name,
					$is_spam_on,
					$is_spam_val,
					$reviewed_on,
					$reviewed_val,
					$held_on,
					$held_val,
					$form_val,
					$form_val,
					$from_on,
					$from_val,
					$to_on,
					$to_val,
					$search_val,
					$search_val,
					$search_val,
					$search_val,
					$search_val,
					$args['orderby'],
					$limit,
					$offset
				)
			);
		} else {
			$logs = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE ( %d = 0 OR is_spam = %d ) AND ( %d = 0 OR reviewed = %d ) AND ( %d = 0 OR held = %d ) AND ( %s = \'\' OR form_type = %s ) AND ( %d = 0 OR created_at >= %s ) AND ( %d = 0 OR created_at <= %s ) AND ( %s = \'\' OR content LIKE %s OR author_name LIKE %s OR author_email LIKE %s OR ip_address LIKE %s ) ORDER BY %i DESC LIMIT %d OFFSET %d',
					$this->table_name,
					$is_spam_on,
					$is_spam_val,
					$reviewed_on,
					$reviewed_val,
					$held_on,
					$held_val,
					$form_val,
					$form_val,
					$from_on,
					$from_val,
					$to_on,
					$to_val,
					$search_val,
					$search_val,
					$search_val,
					$search_val,
					$search_val,
					$args['orderby'],
					$limit,
					$offset
				)
			);
		}
		return array(
			'logs'  => $logs,
			'total' => (int) $count,
			'pages' => $per_page > 0 ? (int) ceil( $count / $per_page ) : 1,
		);
	}

	/**
	 * Get one log row.
	 *
	 * @param int $id Log id.
	 * @return object|null
	 */
	public function get_log( $id ) {
		global $wpdb;
		$this->refresh_table();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $this->table_name, (int) $id ) );
	}

	/**
	 * Aggregate statistics for the dashboard.
	 *
	 * @param int $days Days window.
	 * @return array
	 */
	public function get_stats( $days = 30 ) {
		global $wpdb;

		$this->refresh_table();

		$days       = max( 1, (int) $days );
		$cache_key  = 'botblocker_stats_' . md5( $wpdb->prefix ) . '_' . $days;
		$cache_ttl  = max( 60, (int) $this->settings->get( 'stats_cache_ttl', 300 ) );
		$cached     = get_transient( $cache_key );

		if ( is_array( $cached ) ) {
			return $cached;
		}

		$date_from = $this->date_from_days( $days );

		$total = $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE created_at >= %s", $this->table_name, $date_from )
		);

		$spam_count = $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE is_spam = 1 AND created_at >= %s", $this->table_name, $date_from )
		);

		$legit_count = $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE is_spam = 0 AND created_at >= %s", $this->table_name, $date_from )
		);

		$avg_spam_score = $wpdb->get_var(
			$wpdb->prepare( "SELECT AVG(spam_score) FROM %i WHERE is_spam = 1 AND created_at >= %s", $this->table_name, $date_from )
		);

		$daily = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE(created_at) as date,
					COUNT(*) as total,
					SUM(is_spam) as spam,
					SUM(CASE WHEN is_spam = 0 THEN 1 ELSE 0 END) as legit
				FROM %i
				WHERE created_at >= %s
				GROUP BY DATE(created_at)
				ORDER BY date ASC",
				array( $this->table_name, $date_from )
			)
		);

		$by_form = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT form_type, COUNT(*) as count, SUM(is_spam) as spam
				FROM %i
				WHERE created_at >= %s
				GROUP BY form_type",
				array( $this->table_name, $date_from )
			)
		);

		$by_method = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT detection_method, COUNT(*) as count
				FROM %i
				WHERE is_spam = 1 AND created_at >= %s
				GROUP BY detection_method",
				array( $this->table_name, $date_from )
			)
		);

		$score_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT CASE
					WHEN spam_score < 0.2 THEN 0
					WHEN spam_score < 0.4 THEN 1
					WHEN spam_score < 0.6 THEN 2
					WHEN spam_score < 0.8 THEN 3
					ELSE 4
				END AS bucket,
				COUNT(*) as count
				FROM %i
				WHERE is_spam = 1 AND created_at >= %s
				GROUP BY bucket",
				array( $this->table_name, $date_from )
			)
		);

		$score_buckets = array_fill( 0, 5, 0 );
		foreach ( (array) $score_rows as $row ) {
			$bucket = isset( $row->bucket ) ? (int) $row->bucket : -1;
			if ( $bucket >= 0 && $bucket <= 4 ) {
				$score_buckets[ $bucket ] = (int) $row->count;
			}
		}

		$total_all = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i", $this->table_name ) );

		$days_with_data = is_array( $daily ) ? count( $daily ) : 0;

		$stats = array(
			'total'          => (int) $total,
			'spam_count'     => (int) $spam_count,
			'legit_count'    => (int) $legit_count,
			'avg_spam_score' => $avg_spam_score ? round( (float) $avg_spam_score, 3 ) : 0,
			'daily'          => $daily,
			'by_form'        => $by_form,
			'by_method'      => $by_method,
			'score_buckets'  => $score_buckets,
			'days_with_data' => $days_with_data,
			'one_day'        => 1 === $days_with_data,
			'total_all_time' => (int) $total_all,
			'block_rate'     => $total > 0 ? round( ( (int) $spam_count / (int) $total ) * 100, 1 ) : 0,
		);

		set_transient( $cache_key, $stats, $cache_ttl );

		return $stats;
	}

	/**
	 * Count held submissions (cached for 60 seconds).
	 *
	 * @return int
	 */
	public function count_held() {
		global $wpdb;

		$this->refresh_table();

		$key    = 'botblocker_held_count_' . md5( $wpdb->prefix );
		$cached = get_transient( $key );
		if ( false !== $cached ) {
			return (int) $cached;
		}

		$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE held = 1", $this->table_name ) );
		set_transient( $key, $count, MINUTE_IN_SECONDS );

		return $count;
	}

	/**
	 * Count rows since a number of hours ago.
	 *
	 * @param int       $hours Hours.
	 * @param bool|null $spam  Spam filter, null for all.
	 * @return int
	 */
	public function count_since_hours( $hours, $spam = null ) {
		global $wpdb;

		$this->refresh_table();

		$since = gmdate( 'Y-m-d H:i:s', ( (int) current_time( 'timestamp' ) ) - ( max( 1, (int) $hours ) * HOUR_IN_SECONDS ) );

		if ( null === $spam ) {
			return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE created_at >= %s", $this->table_name, $since ) );
		}

		return (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE is_spam = %d AND created_at >= %s", $this->table_name, $spam ? 1 : 0, $since )
		);
	}

	/**
	 * Count all rows.
	 *
	 * @return int
	 */
	public function count_all() {
		global $wpdb;
		$this->refresh_table();
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $this->table_name ) );
	}

	/**
	 * Clear statistics cache.
	 */
	public function invalidate_stats_cache() {
		global $wpdb;
		$base = 'botblocker_stats_' . md5( $wpdb->prefix ) . '_';
		delete_transient( $base . '30' );
		delete_transient( $base . '7' );
		delete_transient( $base . '90' );
		delete_transient( 'botblocker_held_count_' . md5( $wpdb->prefix ) );
		delete_transient( 'botblocker_counter_' . md5( $wpdb->prefix ) );
	}

	/**
	 * Delete old logs or truncate the table.
	 *
	 * @param int|null $days Keep this many days.
	 * @return int|false|\WP_Error Rows affected or error.
	 */
	public function clear_logs( $days = null ) {
		global $wpdb;

		$this->refresh_table();

		if ( ! $this->table_exists() ) {
			return new \WP_Error( 'botblocker_no_table', __( 'Log table does not exist.', 'botblocker-antispam' ) );
		}

		if ( null !== $days && '' !== $days ) {
			$date   = $this->date_from_days( (int) $days );
			$result = $wpdb->query(
				$wpdb->prepare( "DELETE FROM %i WHERE created_at < %s", $this->table_name, $date )
			);
		} else {
			$result = $wpdb->query( $wpdb->prepare( "TRUNCATE TABLE %i", $this->table_name ) );
		}

		if ( false === $result ) {
			$error = isset( $wpdb->last_error ) ? $wpdb->last_error : __( 'Unknown database error.', 'botblocker-antispam' );
			return new \WP_Error( 'botblocker_clear_failed', $error );
		}

		$this->invalidate_stats_cache();
		return (int) $result;
	}

	/**
	 * Update log review state.
	 *
	 * @param int   $id       Log id.
	 * @param array $data     Columns.
	 * @return bool
	 */
	public function update_log( $id, $data ) {
		global $wpdb;

		$this->refresh_table();

		$allowed = array( 'is_spam', 'detection_method', 'reviewed', 'reasons' );
		$clean   = array();

		foreach ( $data as $key => $value ) {
			if ( in_array( $key, $allowed, true ) ) {
				$clean[ $key ] = is_array( $value ) ? wp_json_encode( $value ) : $value;
			}
		}

		if ( empty( $clean ) ) {
			return false;
		}

		$result = $wpdb->update( $this->table_name, $clean, array( 'id' => (int) $id ) );
		$this->invalidate_stats_cache();
		return false !== $result;
	}

	/**
	 * Bulk update/delete logs.
	 *
	 * @param array  $ids    Log ids.
	 * @param string $action mark_spam|mark_legit|delete.
	 * @return int Number of affected rows.
	 */
	public function bulk_action( $ids, $action ) {
		global $wpdb;

		$this->refresh_table();

		$ids = array_values( array_filter( array_map( 'absint', (array) $ids ) ) );
		if ( empty( $ids ) ) {
			return 0;
		}

		$affected = 0;

		foreach ( $ids as $id ) {
			if ( 'delete' === $action ) {
				$affected += (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE id = %d', $this->table_name, $id ) );
			} elseif ( 'mark_spam' === $action ) {
				$affected += (int) $wpdb->query( $wpdb->prepare( "UPDATE %i SET is_spam = 1, reviewed = 1, detection_method = 'manual' WHERE id = %d", $this->table_name, $id ) );
			} elseif ( 'mark_legit' === $action ) {
				$affected += (int) $wpdb->query( $wpdb->prepare( "UPDATE %i SET is_spam = 0, reviewed = 1, detection_method = 'manual' WHERE id = %d", $this->table_name, $id ) );
			}
		}

		$this->invalidate_stats_cache();
		return $affected;
	}

	/**
	 * Export rows for CSV.
	 *
	 * @param array $args Filters.
	 * @return array
	 */
	public function export_rows( $args = array() ) {
		$args['per_page'] = 0;
		$result           = $this->get_logs( $args );

		$rows = array();
		foreach ( $result['logs'] as $log ) {
			$rows[] = array(
				'id'               => $log->id,
				'created_at'       => $log->created_at,
				'form_type'        => $log->form_type,
				'author_name'      => $log->author_name,
				'author_email'     => $log->author_email,
				'is_spam'          => $log->is_spam ? 'spam' : 'legit',
				'spam_score'       => $log->spam_score,
				'detection_method' => $log->detection_method,
				'reasons'          => $log->reasons,
				'action'           => isset( $log->action ) ? $log->action : '',
				'held'             => isset( $log->held ) ? (int) $log->held : 0,
				'ip_address'       => $log->ip_address,
				'content'          => $log->content,
			);
		}

		return $rows;
	}

	/**
	 * Anonymise an IP address.
	 *
	 * @param string $ip IP.
	 * @return string
	 */
	public function anonymize_ip( $ip ) {
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$parts = explode( '.', $ip );
			$parts[3] = '0';
			return implode( '.', $parts );
		}

		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$packed = inet_pton( $ip );
			// @codeCoverageIgnoreStart
			if ( false === $packed || 16 !== strlen( $packed ) ) {
				return '';
			}
			// @codeCoverageIgnoreEnd
			// Keep the /64 network prefix and zero the interface identifier.
			$masked = substr( $packed, 0, 8 ) . str_repeat( "\0", 8 );
			$result = inet_ntop( $masked );
			return $result ? (string) $result : '';
		}

		return '';
	}

	/**
	 * Last database error.
	 *
	 * @return string
	 */
	public function get_last_db_error() {
		return (string) get_option( 'botblocker_last_db_error', '' );
	}
}
