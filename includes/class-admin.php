<?php
/**
 * BotBlocker AntiSpam - Admin router.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin menu and page router.
 */
class BotBlocker_Admin {

	/**
	 * Singleton.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Menu slug.
	 *
	 * @var string
	 */
	private $page_slug = 'botblocker-antispam';

	/**
	 * Settings.
	 *
	 * @var BotBlocker_Settings
	 */
	private $settings;

	/**
	 * Logger.
	 *
	 * @var BotBlocker_Logger
	 */
	private $logger;

	/**
	 * AI client.
	 *
	 * @var BotBlocker_AI_Client
	 */
	private $ai_client;

	/**
	 * Instance.
	 *
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->settings  = BotBlocker_Settings::instance();
		$this->logger    = BotBlocker_Logger::instance();
		$this->ai_client = BotBlocker_AI_Client::instance();

		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_filter( 'plugin_action_links_' . BOTBLOCKER_PLUGIN_BASENAME, array( $this, 'add_plugin_links' ) );

		// Legacy actions are kept for one release so external integrations do not break.
		add_action( 'admin_init', array( $this, 'handle_actions' ) );
		add_action( 'wp_ajax_botblocker_stats', array( $this, 'ajax_get_stats' ) );
		add_action( 'wp_ajax_botblocker_ai_health', array( $this, 'ajax_ai_health' ) );
		add_action( 'wp_ajax_botblocker_clear_logs', array( $this, 'ajax_clear_logs' ) );
		add_action( 'wp_ajax_botblocker_get_log', array( $this, 'ajax_get_log' ) );
		add_action( 'wp_ajax_botblocker_review_log', array( $this, 'ajax_review_log' ) );

		BotBlocker_Admin_Assets::instance();
		BotBlocker_Admin_Actions::register();
		BotBlocker_Admin_Ajax::register();
	}

	/**
	 * Menu.
	 */
	public function add_admin_menu() {
		$cap   = BOTBLOCKER_CAPABILITY;
		$held  = $this->logger->count_held();
		$label = BOTBLOCKER_SHORT_NAME;

		if ( $held > 0 ) {
			$label .= ' <span class="update-plugins count-' . (int) $held . '"><span class="plugin-count">' . number_format_i18n( $held ) . '</span></span>';
		}

		add_menu_page(
			BOTBLOCKER_PLUGIN_NAME,
			$label,
			$cap,
			$this->page_slug,
			array( $this, 'render_dashboard' ),
			'dashicons-shield-alt',
			80
		);

		$pages = array(
			'dashboard' => __( 'Dashboard', 'botblocker-antispam' ),
			'logs'      => __( 'Logs', 'botblocker-antispam' ),
			'settings'  => __( 'Settings', 'botblocker-antispam' ),
			'tools'     => __( 'Tools', 'botblocker-antispam' ),
			'about'     => __( 'About', 'botblocker-antispam' ),
		);

		foreach ( $pages as $page => $title ) {
			$slug     = BotBlocker_Nav::pages()[ $page ];
			$callback = 'render_' . $page;
			$menu     = $title;
			if ( 'logs' === $page && $held > 0 ) {
				$menu .= ' <span class="update-plugins count-' . (int) $held . '"><span class="plugin-count">' . number_format_i18n( $held ) . '</span></span>';
			}

			add_submenu_page(
				$this->page_slug,
				$title,
				$menu,
				$cap,
				$slug,
				array( $this, $callback )
			);
		}
	}

	/**
	 * Enqueue assets.
	 *
	 * @param string $hook Hook.
	 */
	public function enqueue_admin_assets( $hook ) {
		BotBlocker_Admin_Assets::instance()->enqueue( $hook );
	}

	/**
	 * Render dashboard.
	 */
	public function render_dashboard() {
		$this->guard_page();
		BotBlocker_Layout_View::render( 'dashboard', BotBlocker_Dashboard_Data::build() );
	}

	/**
	 * Render logs.
	 */
	public function render_logs() {
		$this->guard_page();
		BotBlocker_Layout_View::render( 'logs', BotBlocker_Logs_Data::build() );
	}

	/**
	 * Render settings.
	 */
	public function render_settings() {
		$this->guard_page();
		BotBlocker_Layout_View::render( 'settings', BotBlocker_Settings_Data::build() );
	}

	/**
	 * Render tools.
	 */
	public function render_tools() {
		$this->guard_page();
		BotBlocker_Layout_View::render( 'tools', BotBlocker_Tools_Data::build() );
	}

	/**
	 * Render about.
	 */
	public function render_about() {
		$this->guard_page();
		BotBlocker_Layout_View::render( 'about', BotBlocker_About_Data::build() );
	}

	/**
	 * Capability check for page rendering.
	 */
	private function guard_page() {
		if ( ! current_user_can( BOTBLOCKER_CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'botblocker-antispam' ), 403 );
		}
	}

	/**
	 * Plugin action links.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function add_plugin_links( $links ) {
		$settings_link = '<a href="' . esc_url( BotBlocker_Nav::page_url( 'settings' ) ) . '">' . esc_html__( 'Settings', 'botblocker-antispam' ) . '</a>';
		array_unshift( $links, $settings_link );

		return $links;
	}

	/**
	 * Page window helper kept for backward compatibility.
	 *
	 * @param int $page  Page.
	 * @param int $pages Pages.
	 * @return array
	 */
	public function get_pagination_window( $page, $pages ) {
		return BotBlocker_Logs_Data::pagination_window( $page, $pages );
	}

	/**
	 * Whether a legacy export request is valid.
	 *
	 * @return bool
	 */
	public function export_requested() {
		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		return (bool) wp_verify_nonce( $nonce, 'botblocker_export' );
	}

	/**
	 * Legacy export filters.
	 *
	 * @return array
	 */
	public function export_filters() {
		return BotBlocker_Request::legacy_export_filters();
	}

	/**
	 * Legacy CSV builder.
	 *
	 * @param array $args Filters.
	 * @return string
	 */
	public function export_csv_string( $args = array() ) {
		$rows   = $this->logger->export_rows( $args );
		$header = array( 'id', 'created_at', 'form_type', 'author_name', 'author_email', 'status', 'spam_score', 'detection_method', 'reasons', 'ip_address', 'content' );
		$lines  = array( implode( ',', array_map( array( $this, 'csv_field' ), $header ) ) );

		foreach ( $rows as $row ) {
			$lines[] = implode( ',', array_map( array( $this, 'csv_field' ), array_values( $row ) ) );
		}

		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Legacy CSV escaping.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	private function csv_field( $value ) {
		$value = (string) $value;
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@' ), true ) ) {
			$value = "'" . $value;
		}
		if ( preg_match( '/[",\r\n]/', $value ) ) {
			$value = '"' . str_replace( '"', '""', $value ) . '"';
		}

		return $value;
	}

	/**
	 * Legacy allowlist training.
	 *
	 * @param array $ids Log ids.
	 */
	public function train_allowlist( $ids ) {
		BotBlocker_Admin_Ajax::add_to_allowlist( $ids );
	}

	/**
	 * Legacy admin-post handler for one release.
	 */
	public function handle_actions() {
		if ( ! current_user_can( BOTBLOCKER_CAPABILITY ) ) {
			return;
		}

		if ( isset( $_GET['botblocker_export'] ) ) {
			$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
			if ( wp_verify_nonce( $nonce, 'botblocker_export' ) ) {
				// @codeCoverageIgnoreStart
				nocache_headers();
				header( 'Content-Type: text/csv; charset=utf-8' );
				header( 'Content-Disposition: attachment; filename="botblocker-logs.csv"' );
				echo $this->export_csv_string( $this->export_filters() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, not HTML; escaping would corrupt the file.
				exit;
				// @codeCoverageIgnoreEnd
			}
			return;
		}

		if ( ! isset( $_POST['botblocker_action'] ) ) {
			return;
		}

		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'botblocker_admin_action' ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_POST['botblocker_action'] ) );

		if ( 'save_settings' === $action ) {
			$settings = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Legacy settings are sanitized field by field in legacy_save_settings().
			$this->legacy_save_settings( $settings, ! empty( $_POST['bb_ai_key_clear'] ) );
		} elseif ( 'bulk_logs' === $action ) {
			$ids  = isset( $_POST['log_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['log_ids'] ) ) : array();
			$bulk = isset( $_POST['bulk_action'] ) ? sanitize_key( wp_unslash( $_POST['bulk_action'] ) ) : '';
			$this->legacy_bulk_logs( $ids, $bulk );
		} elseif ( 'review_log' === $action ) {
			$id      = isset( $_POST['log_id'] ) ? absint( $_POST['log_id'] ) : 0;
			$verdict = isset( $_POST['verdict'] ) ? sanitize_key( wp_unslash( $_POST['verdict'] ) ) : '';
			$this->legacy_review_log( $id, $verdict );
		} elseif ( 'train_classifier' === $action ) {
			BotBlocker_Classifier::instance()->train();
			wp_safe_redirect( add_query_arg( array( 'page' => $this->page_slug . '-logs', 'bb-trained' => '1' ), admin_url( 'admin.php' ) ) );
			// @codeCoverageIgnoreStart
			exit;
			// @codeCoverageIgnoreEnd
		}
	}

	/**
	 * Legacy settings save.
	 *
	 * @param array $settings  Unslashed settings from the verified request.
	 * @param bool  $clear_key Whether to clear the stored API key.
	 */
	private function legacy_save_settings( $settings, $clear_key ) {
		$numeric = array(
			'timing_threshold'    => array( 1.0, 30.0, 2.0 ),
			'heuristic_threshold' => array( 0.05, 1.0, 0.6 ),
			'threshold_comment'   => array( 0.05, 1.0, 0.6 ),
			'threshold_registration' => array( 0.05, 1.0, 0.6 ),
			'threshold_cf7'       => array( 0.05, 1.0, 0.6 ),
			'threshold_wpforms'   => array( 0.05, 1.0, 0.6 ),
			'threshold_external'  => array( 0.05, 1.0, 0.6 ),
			'challenge_difficulty'=> array( 1, 5, 3 ),
			'ai_timeout'          => array( 0.5, 5.0, 1.5 ),
			'ai_failures_before_open' => array( 1, 20, 3 ),
			'ai_circuit_cooldown' => array( 60, 3600, 300 ),
			'rate_limit_attempts' => array( 1, 1000, 10 ),
			'rate_limit_window'   => array( 60, 86400, 600 ),
			'rate_limit_block'    => array( 60, 86400, 900 ),
			'duplicate_threshold' => array( 2, 100, 5 ),
			'duplicate_window'    => array( 60, 86400, 3600 ),
			'dnsbl_cache_ttl'     => array( 60, 86400, 3600 ),
			'retention_days'      => array( 0, 3650, 90 ),
			'stats_cache_ttl'     => array( 60, 3600, 300 ),
		);

		$booleans = array(
			'enabled', 'honeypot_enabled', 'timing_enabled', 'heuristic_enabled',
			'js_check_enabled', 'token_required', 'challenge_enabled',
			'ai_enabled', 'ai_fallback', 'ai_stub_mode', 'ai_allow_local',
			'ai_redact_pii', 'ai_verify_signature', 'ai_require_timestamp',
			'protect_comments', 'protect_registration', 'protect_cf7', 'protect_wpforms',
			'protect_elementor', 'protect_gravity', 'protect_ninja', 'protect_fluent',
			'protect_forminator', 'protect_woocommerce', 'protect_bbpress',
			'protect_buddypress', 'protect_newsletter', 'protect_rest',
			'protect_xmlrpc', 'protect_trackback', 'custom_form_enabled',
			'trusted_roles_bypass', 'bypass_logging', 'show_badge',
			'rate_limit_enabled', 'rate_limit_bypass_logged_in', 'disposable_email_enabled',
			'duplicate_content_enabled', 'delete_data_on_uninstall', 'anonymize_ip',
			'classifier_enabled', 'log_content', 'email_reports', 'counter_enabled',
		);

		$text = array(
			'ai_url', 'badge_position', 'badge_link', 'spam_action',
			'action_comment', 'action_registration', 'action_cf7', 'action_wpforms', 'action_external',
			'allowlist', 'blocklist', 'spam_keywords', 'spam_domains',
			'dnsbl_zones', 'email_report_email', 'counter_label', 'trusted_proxies',
		);

		$data = array();
		foreach ( $booleans as $field ) {
			$data[ $field ] = isset( $settings[ 'bb_' . $field ] ) ? 1 : 0;
		}
		foreach ( $numeric as $field => $range ) {
			$raw = isset( $settings[ 'bb_' . $field ] ) ? (float) $settings[ 'bb_' . $field ] : $range[2];
			$data[ $field ] = max( $range[0], min( $range[1], $raw ) );
		}
		foreach ( $text as $field ) {
			$raw = isset( $settings[ 'bb_' . $field ] ) ? $settings[ 'bb_' . $field ] : '';
			if ( in_array( $field, array( 'allowlist', 'blocklist', 'spam_keywords', 'spam_domains', 'dnsbl_zones', 'trusted_proxies' ), true ) ) {
				$data[ $field ] = sanitize_textarea_field( $raw );
			} elseif ( 'ai_url' === $field || 'badge_link' === $field ) {
				$data[ $field ] = esc_url_raw( $raw );
			} elseif ( 'email_report_email' === $field ) {
				$data[ $field ] = sanitize_email( $raw );
			} else {
				$data[ $field ] = sanitize_text_field( $raw );
			}
		}

		$data['spam_action'] = in_array( $data['spam_action'], array( 'spam', 'discard' ), true ) ? $data['spam_action'] : 'spam';
		foreach ( array( 'action_comment', 'action_registration', 'action_cf7', 'action_wpforms', 'action_external' ) as $action_key ) {
			$data[ $action_key ] = in_array( $data[ $action_key ], array( '', 'spam', 'hold', 'discard' ), true ) ? $data[ $action_key ] : '';
		}
		$data['badge_position'] = in_array( $data['badge_position'], array( 'bottom-right', 'bottom-left', 'top-right', 'top-left' ), true ) ? $data['badge_position'] : 'bottom-right';

		$new_key = isset( $settings['bb_ai_key'] ) ? trim( sanitize_text_field( $settings['bb_ai_key'] ) ) : '';
		if ( '' !== $new_key ) {
			$data['ai_key'] = $new_key;
		} elseif ( $clear_key ) {
			$data['ai_key'] = '';
		}

		$this->settings->set_multiple( $data );
		$this->settings->save();

		delete_transient( 'botblocker_health_cache' );
		delete_transient( 'botblocker_ai_circuit' );
		delete_transient( 'botblocker_ai_failures' );

		wp_safe_redirect( add_query_arg( array( 'page' => $this->page_slug . '-settings', 'bb-saved' => '1' ), admin_url( 'admin.php' ) ) );
		// @codeCoverageIgnoreStart
		exit;
		// @codeCoverageIgnoreEnd
	}

	/**
	 * Legacy bulk logs.
	 *
	 * @param array  $ids  Log IDs.
	 * @param string $bulk Bulk action.
	 */
	private function legacy_bulk_logs( $ids, $bulk ) {
		if ( empty( $ids ) || ! in_array( $bulk, array( 'mark_spam', 'mark_legit', 'delete' ), true ) ) {
			return;
		}

		if ( 'mark_legit' === $bulk ) {
			$this->train_allowlist( $ids );
		}

		$this->logger->bulk_action( $ids, $bulk );
		BotBlocker_Classifier::instance()->maybe_train();

		wp_safe_redirect( add_query_arg( array( 'page' => $this->page_slug . '-logs', 'bb-bulk' => '1' ), admin_url( 'admin.php' ) ) );
		// @codeCoverageIgnoreStart
		exit;
		// @codeCoverageIgnoreEnd
	}

	/**
	 * Legacy single review.
	 *
	 * @param int    $id      Log ID.
	 * @param string $verdict Review verdict.
	 */
	private function legacy_review_log( $id, $verdict ) {
		if ( ! $id || ! in_array( $verdict, array( 'spam', 'legit' ), true ) ) {
			return;
		}

		if ( 'legit' === $verdict ) {
			$this->train_allowlist( array( $id ) );
		}

		$this->logger->update_log(
			$id,
			array(
				'is_spam'          => 'spam' === $verdict ? 1 : 0,
				'detection_method' => 'manual',
				'reviewed'         => 1,
			)
		);
		BotBlocker_Classifier::instance()->maybe_train();

		wp_safe_redirect( add_query_arg( array( 'page' => $this->page_slug . '-logs', 'bb-reviewed' => '1' ), admin_url( 'admin.php' ) ) );
		// @codeCoverageIgnoreStart
		exit;
		// @codeCoverageIgnoreEnd
	}

	/**
	 * Legacy AJAX stats.
	 */
	public function ajax_get_stats() {
		check_ajax_referer( 'botblocker_admin_nonce', 'nonce' );
		if ( ! current_user_can( BOTBLOCKER_CAPABILITY ) ) {
			wp_die( '-1' );
		}
		wp_send_json_success( $this->logger->get_stats() );
	}

	/**
	 * Legacy AJAX AI health.
	 */
	public function ajax_ai_health() {
		check_ajax_referer( 'botblocker_admin_nonce', 'nonce' );
		if ( ! current_user_can( BOTBLOCKER_CAPABILITY ) ) {
			wp_die( '-1' );
		}
		wp_send_json_success( $this->ai_client->health_check() );
	}

	/**
	 * Legacy AJAX clear logs.
	 */
	public function ajax_clear_logs() {
		check_ajax_referer( 'botblocker_admin_nonce', 'nonce' );
		if ( ! current_user_can( BOTBLOCKER_CAPABILITY ) ) {
			wp_die( '-1' );
		}

		$days   = isset( $_POST['days'] ) ? absint( $_POST['days'] ) : 0;
		$result = $this->logger->clear_logs( $days > 0 ? $days : null );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
			return;
		}

		wp_send_json_success( array( 'deleted' => $result ) );
	}

	/**
	 * Legacy AJAX log detail.
	 */
	public function ajax_get_log() {
		check_ajax_referer( 'botblocker_admin_nonce', 'nonce' );
		if ( ! current_user_can( BOTBLOCKER_CAPABILITY ) ) {
			wp_die( '-1' );
		}

		$id  = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$log = $this->logger->get_log( $id );

		if ( ! $log ) {
			wp_send_json_error( array( 'message' => __( 'Log entry not found.', 'botblocker-antispam' ) ) );
			return;
		}

		wp_send_json_success( $log );
	}

	/**
	 * Legacy AJAX review.
	 */
	public function ajax_review_log() {
		check_ajax_referer( 'botblocker_admin_nonce', 'nonce' );
		if ( ! current_user_can( BOTBLOCKER_CAPABILITY ) ) {
			wp_die( '-1' );
		}

		$id      = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$verdict = isset( $_POST['verdict'] ) ? sanitize_key( wp_unslash( $_POST['verdict'] ) ) : '';

		if ( ! $id || ! in_array( $verdict, array( 'spam', 'legit' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'botblocker-antispam' ) ) );
			return;
		}

		if ( 'legit' === $verdict ) {
			$this->train_allowlist( array( $id ) );
		}

		$updated = $this->logger->update_log(
			$id,
			array(
				'is_spam'          => 'spam' === $verdict ? 1 : 0,
				'detection_method' => 'manual',
				'reviewed'         => 1,
			)
		);

		if ( ! $updated ) {
			wp_send_json_error( array( 'message' => __( 'Could not update the log entry.', 'botblocker-antispam' ) ) );
			return;
		}

		wp_send_json_success( array( 'id' => $id, 'verdict' => $verdict ) );
	}
}
