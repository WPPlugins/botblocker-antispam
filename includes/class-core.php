<?php
/**
 * BotBlocker AntiSpam - Core.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotBlocker_Core {

	private static $instance = null;

	/**
	 * Singleton.
	 *
	 * @return BotBlocker_Core
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->init_components();
		$this->register_hooks();
	}

	/**
	 * Initialize components.
	 */
	private function init_components() {
		BotBlocker_Settings::instance();
		BotBlocker_Logger::instance();
		BotBlocker_SpamDetector::instance();
		BotBlocker_Classifier::instance();
		BotBlocker_AI_Client::instance();
		BotBlocker_Protection::instance();

		if ( class_exists( 'BotBlocker_Privacy' ) ) {
			BotBlocker_Privacy::instance();
		}

		if ( is_admin() ) {
			BotBlocker_Admin::instance();
		}
	}

	/**
	 * Register core hooks.
	 */
	private function register_hooks() {
		add_action( 'init', array( $this, 'register_shortcodes' ) );
		add_action( 'init', array( $this, 'schedule_maintenance' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_public_assets' ) );
		add_action( 'login_enqueue_scripts', array( $this, 'enqueue_login_assets' ) );
		add_action( 'wp_footer', array( $this, 'render_protection_badge' ) );
		add_action( 'botblocker_daily_maintenance', array( $this, 'run_daily_maintenance' ) );
		add_action( 'botblocker_weekly_report', array( $this, 'send_weekly_report' ) );
		add_action( 'admin_notices', array( $this, 'render_admin_notices' ) );
		add_action( 'wp_initialize_site', array( $this, 'initialize_site' ), 20, 2 );
	}

	/**
	 * Enqueue public assets only where forms can appear.
	 */
	public function enqueue_public_assets() {
		$settings = BotBlocker_Settings::instance();

		if ( ! $settings->get( 'enabled' ) || is_admin() ) {
			return;
		}

		$should_load = is_singular() || is_page() || is_front_page() || is_home() || $settings->get( 'show_badge' );
		$should_load = (bool) apply_filters( 'botblocker_enqueue_assets', $should_load );

		if ( ! $should_load ) {
			return;
		}

		$this->load_public_assets();
	}

	/**
	 * Enqueue public assets on the native registration screen.
	 *
	 * The login screen skips wp_enqueue_scripts, so without this the JS token
	 * and proof-of-work fields printed by register_form stay empty.
	 */
	public function enqueue_login_assets() {
		$settings = BotBlocker_Settings::instance();

		if ( ! $settings->get( 'enabled' ) || ! $settings->get( 'protect_registration' ) ) {
			return;
		}

		if ( 'register' !== BotBlocker_Request::login_action() ) {
			return;
		}

		$this->load_public_assets();
	}

	/**
	 * Enqueue and localize the public script and stylesheet.
	 */
	private function load_public_assets() {
		$settings = BotBlocker_Settings::instance();

		$css_file = BOTBLOCKER_PLUGIN_DIR . 'public/css/public.css';
		$js_file  = BOTBLOCKER_PLUGIN_DIR . 'public/js/public.js';
		$css_ver  = file_exists( $css_file ) ? (string) filemtime( $css_file ) : BOTBLOCKER_VERSION;
		$js_ver   = file_exists( $js_file ) ? (string) filemtime( $js_file ) : BOTBLOCKER_VERSION;

		wp_enqueue_style( 'botblocker-public', BOTBLOCKER_PLUGIN_URL . 'public/css/public.css', array(), $css_ver );
		wp_enqueue_script(
			'botblocker-public',
			BOTBLOCKER_PLUGIN_URL . 'public/js/public.js',
			array(),
			$js_ver,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_localize_script( 'botblocker-public', 'BotBlockerPublic', array(
			'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
			'timestamp'         => time(),
			'honeypot'          => $settings->get( 'honeypot_enabled' ) ? BotBlocker_Protection::instance()->get_honeypot_name() : '',
			'challengeEnabled'  => (bool) $settings->get( 'challenge_enabled' ),
			'challengeDifficulty' => (int) $settings->get( 'challenge_difficulty', 3 ),
			// The block checkout posts JSON through wp.apiFetch; public.js sends
			// the signed fields as a header there. WooCommerce decides the page.
			'wooCheckout'       => $settings->get( 'protect_woocommerce' ) && function_exists( 'is_checkout' ) && is_checkout(),
			'strings'           => array(
				'error' => __( 'Submission could not be processed. Please try again.', 'botblocker-antispam' ),
			),
		) );

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'botblocker-public', 'botblocker-antispam', BOTBLOCKER_PLUGIN_DIR . 'languages' );
		}
	}

	/**
	 * Render the optional protection badge.
	 */
	public function render_protection_badge() {
		$settings = BotBlocker_Settings::instance();
		if ( ! $settings->get( 'show_badge' ) ) {
			return;
		}

		$positions = array( 'bottom-right', 'bottom-left', 'top-right', 'top-left' );
		$position  = $settings->get( 'badge_position', 'bottom-right' );
		$position  = in_array( $position, $positions, true ) ? $position : 'bottom-right';
		$link      = (string) $settings->get( 'badge_link', '' );
		$label     = __( 'Protected by BotBlocker AntiSpam by GLOBUS.studio', 'botblocker-antispam' );

		$tag = '' !== $link ? 'a' : 'div';
		?>
		<<?php echo esc_html( $tag ); ?> class="botblocker-badge botblocker-badge--<?php echo esc_attr( $position ); ?>"<?php if ( '' !== $link ) { printf( ' href="%s"', esc_url( $link ) ); } ?> title="<?php echo esc_attr( $label ); ?>" aria-label="<?php echo esc_attr( $label ); ?>">
			<span class="botblocker-badge__icon" aria-hidden="true">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
					<path d="M12 2L3 7v6c0 5.25 3.83 10.15 9 11 5.17-.85 9-5.75 9-11V7l-9-5z"/>
					<path d="M9 12l2 2 4-4"/>
				</svg>
			</span>
			<span class="botblocker-badge__text">
				<?php esc_html_e( 'Protected by BotBlocker', 'botblocker-antispam' ); ?>
			</span>
		</<?php echo esc_html( $tag ); ?>>
		<?php
	}

	/**
	 * Shortcodes for the public counter.
	 */
	public function register_shortcodes() {
		add_shortcode( 'botblocker_counter', array( $this, 'render_counter' ) );
	}

	/**
	 * Public spam counter shortcode.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function render_counter( $atts = array() ) {
		$settings = BotBlocker_Settings::instance();
		if ( ! $settings->get( 'counter_enabled' ) ) {
			return '';
		}

		$atts = shortcode_atts( array(
			'label' => $settings->get( 'counter_label', __( 'Spam blocked', 'botblocker-antispam' ) ),
		), $atts, 'botblocker_counter' );

		$cache_key = 'botblocker_counter_' . md5( $GLOBALS['wpdb']->prefix );
		$cached = get_transient( $cache_key );
		if ( false === $cached ) {
			$stats  = BotBlocker_Logger::instance()->get_stats( 30 );
			$cached = (int) $stats['spam_count'];
			set_transient( $cache_key, $cached, 300 );
		}

		return '<span class="botblocker-counter"><strong>' . esc_html( number_format_i18n( (int) $cached ) ) . '</strong> ' . esc_html( $atts['label'] ) . '</span>';
	}

	/**
	 * Prepare a newly created multisite blog.
	 *
	 * @param \WP_Site $site New site.
	 * @param array    $args Arguments.
	 */
	public function initialize_site( $site, $args = array() ) {
		if ( ! is_object( $site ) || empty( $site->blog_id ) ) {
			return;
		}

		switch_to_blog( (int) $site->blog_id );
		self::create_tables();
		BotBlocker_Settings::instance()->set_defaults();
		BotBlocker_Settings::instance()->reload();
		update_option( 'botblocker_db_version', BOTBLOCKER_DB_VERSION );
		restore_current_blog();
	}

	/**
	 * Schedule maintenance on demand (safe to call repeatedly).
	 */
	public function schedule_maintenance() {
		if ( ! wp_next_scheduled( 'botblocker_daily_maintenance' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'botblocker_daily_maintenance' );
		}

		if ( ! wp_next_scheduled( 'botblocker_weekly_report' ) && BotBlocker_Settings::instance()->get( 'email_reports' ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'weekly', 'botblocker_weekly_report' );
		}
	}

	/**
	 * Daily retention cleanup.
	 */
	public function run_daily_maintenance() {
		// Retrain the local classifier from the latest reviewed rows first.
		BotBlocker_Classifier::instance()->maybe_train();

		$days = (int) BotBlocker_Settings::instance()->get( 'retention_days', 90 );
		if ( $days > 0 ) {
			BotBlocker_Logger::instance()->clear_logs( $days );
		}
	}

	/**
	 * Weekly email report.
	 */
	public function send_weekly_report() {
		$settings = BotBlocker_Settings::instance();
		if ( ! $settings->get( 'email_reports' ) ) {
			return;
		}

		$to = sanitize_email( $settings->get( 'email_report_email', '' ) );
		if ( ! is_email( $to ) ) {
			return;
		}

		$stats = BotBlocker_Logger::instance()->get_stats( 7 );
		$subject = sprintf(
			/* translators: %s: site name */
			__( '[%s] BotBlocker weekly spam report', 'botblocker-antispam' ),
			wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES )
		);

		$body = sprintf(
			/* translators: 1: total, 2: spam, 3: legitimate, 4: block rate */
			__( "Requests analyzed: %1\$d\nSpam blocked: %2\$d\nLegitimate: %3\$d\nBlock rate: %4\$s%%", 'botblocker-antispam' ),
			(int) $stats['total'],
			(int) $stats['spam_count'],
			(int) $stats['legit_count'],
			$stats['block_rate']
		);

		wp_mail( $to, $subject, $body );
	}

	/**
	 * Admin notices for database/AI problems.
	 */
	public function render_admin_notices() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$db_error = get_option( 'botblocker_last_db_error', '' );
		if ( $db_error ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'BotBlocker database error:', 'botblocker-antispam' ) . ' ' . esc_html( $db_error ) . '</p></div>';
		}

		$settings = BotBlocker_Settings::instance();
		if ( $settings->get( 'ai_enabled' ) ) {
			$url = (string) $settings->get( 'ai_url', '' );
			if ( '' === $url ) {
				echo '<div class="notice notice-warning"><p>' . esc_html__( 'BotBlocker: AI analysis is enabled but no API URL is configured.', 'botblocker-antispam' ) . '</p></div>';
			}
		}
	}

	/**
	 * Create/upgrade the log table.
	 */
	public static function create_tables() {
		global $wpdb;

		$table_name      = $wpdb->prefix . 'botblocker_logs';
		$charset_collate = $wpdb->get_charset_collate();

		// dbDelta requires "CREATE TABLE <name>" without IF NOT EXISTS.
		$sql = "CREATE TABLE $table_name (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			request_id varchar(36) NOT NULL DEFAULT '',
			form_type varchar(30) NOT NULL DEFAULT 'comment',
			author_name varchar(100) DEFAULT '',
			author_email varchar(100) DEFAULT '',
			content text,
			content_length int unsigned DEFAULT 0,
			links_count int unsigned DEFAULT 0,
			time_to_submit float DEFAULT 0,
			is_spam tinyint(1) DEFAULT 0,
			spam_score float DEFAULT 0,
			detection_method varchar(50) DEFAULT 'local',
			reasons text,
			action varchar(20) NOT NULL DEFAULT 'allow',
			held tinyint(1) NOT NULL DEFAULT 0,
			ai_response text,
			ip_address varchar(45) DEFAULT '',
			user_agent varchar(255) DEFAULT '',
			reviewed tinyint(1) DEFAULT 0,
			created_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
			PRIMARY KEY  (id),
			KEY idx_request_id (request_id),
			KEY idx_is_spam (is_spam),
			KEY idx_form_type (form_type),
			KEY idx_created_at (created_at),
			KEY idx_ip_address (ip_address),
			KEY idx_reviewed (reviewed),
			KEY idx_held (held)
		) $charset_collate;";

		// @codeCoverageIgnoreStart
		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}
		// @codeCoverageIgnoreEnd
		dbDelta( $sql );

		BotBlocker_Logger::reset_table_cache();
	}

	/**
	 * Run pending schema upgrades without reactivation.
	 */
	public function maybe_upgrade_db() {
		$installed = get_option( 'botblocker_db_version', '0' );
		if ( version_compare( (string) $installed, BOTBLOCKER_DB_VERSION, '<' ) ) {
			self::create_tables();
			BotBlocker_Settings::instance()->set_defaults();
			update_option( 'botblocker_db_version', BOTBLOCKER_DB_VERSION );
			$this->schedule_maintenance();
		}
	}

	/**
	 * Activation.
	 *
	 * @param bool $network_wide Network-wide activation.
	 */
	public static function activate( $network_wide = false ) {
		if ( is_multisite() && $network_wide && function_exists( 'get_sites' ) ) {
			$sites = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
			foreach ( $sites as $site_id ) {
				switch_to_blog( $site_id );
				self::activate_site();
				restore_current_blog();
			}
			return;
		}

		self::activate_site();
	}

	/**
	 * Activate one site.
	 */
	private static function activate_site() {
		self::create_tables();
		BotBlocker_Settings::instance()->set_defaults();
		add_option( 'botblocker_activation_time', time() );
		update_option( 'botblocker_db_version', BOTBLOCKER_DB_VERSION );

		if ( function_exists( 'wp_next_scheduled' ) && ! wp_next_scheduled( 'botblocker_daily_maintenance' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'botblocker_daily_maintenance' );
		}
	}

	/**
	 * Deactivation.
	 *
	 * @param bool $network_wide Network-wide deactivation.
	 */
	public static function deactivate( $network_wide = false ) {
		if ( is_multisite() && $network_wide && function_exists( 'get_sites' ) ) {
			$sites = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
			foreach ( $sites as $site_id ) {
				switch_to_blog( $site_id );
				wp_clear_scheduled_hook( 'botblocker_daily_maintenance' );
				wp_clear_scheduled_hook( 'botblocker_weekly_report' );
				restore_current_blog();
			}
			return;
		}

		wp_clear_scheduled_hook( 'botblocker_daily_maintenance' );
		wp_clear_scheduled_hook( 'botblocker_weekly_report' );
	}

	/**
	 * Uninstall. Data is preserved unless the administrator opted in.
	 *
	 * @param bool $network_wide Network-wide uninstall.
	 */
	public static function uninstall( $network_wide = false ) {
		if ( is_multisite() && $network_wide && function_exists( 'get_sites' ) ) {
			$sites = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
			foreach ( $sites as $site_id ) {
				switch_to_blog( $site_id );
				self::uninstall_site();
				restore_current_blog();
			}
			return;
		}

		self::uninstall_site();
	}

	/**
	 * Uninstall one site.
	 */
	private static function uninstall_site() {
		wp_clear_scheduled_hook( 'botblocker_daily_maintenance' );
		wp_clear_scheduled_hook( 'botblocker_weekly_report' );

		global $wpdb;

		// Remove ephemeral plugin transients even when log data is preserved.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Cleanup of plugin transients during uninstall.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->options,
				'_transient_botblocker_%',
				'_transient_timeout_botblocker_%'
			)
		);

		$site_settings = get_option( 'botblocker_settings', array() );
		if ( empty( $site_settings['delete_data_on_uninstall'] ) ) {
			return;
		}

		delete_option( 'botblocker_settings' );
		delete_option( 'botblocker_activation_time' );
		delete_option( 'botblocker_db_version' );
		delete_option( 'botblocker_last_db_error' );
		delete_option( 'botblocker_classifier_model' );

		BotBlocker_Logger::instance()->drop_table();
	}
}
