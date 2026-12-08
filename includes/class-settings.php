<?php
/**
 * BotBlocker AntiSpam - Settings.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotBlocker_Settings {

	private static $instance = null;
	private $settings = array();
	private $option_key = 'botblocker_settings';

	private $defaults = array(
		// Master switch and layers.
		'enabled'                 => true,
		'honeypot_enabled'        => true,
		'timing_enabled'          => true,
		'timing_threshold'        => 2.0,
		'heuristic_enabled'       => true,
		'heuristic_threshold'     => 0.6,
		'js_check_enabled'        => true,
		'token_required'          => false,
		'challenge_enabled'       => false,
		'challenge_difficulty'    => 3,

		// Per-form thresholds.
		'threshold_comment'       => 0.6,
		'threshold_registration'  => 0.6,
		'threshold_cf7'           => 0.6,
		'threshold_wpforms'       => 0.6,
		'threshold_external'      => 0.6,

		// AI (HTTP API only).
		'ai_enabled'              => false,
		'ai_url'                  => '',
		'ai_key'                  => '',
		'ai_fallback'             => true,
		'ai_stub_mode'            => false,
		'ai_allow_local'          => false,
		'ai_timeout'              => 1.5,
		'ai_redact_pii'           => true,
		'ai_verify_signature'     => true,
		'ai_require_timestamp'    => true,
		'ai_failures_before_open' => 3,
		'ai_circuit_cooldown'     => 300,

		// Form integrations.
		'protect_comments'        => true,
		'protect_registration'    => true,
		'protect_cf7'             => true,
		'protect_wpforms'         => true,
		'protect_elementor'       => true,
		'protect_gravity'         => true,
		'protect_ninja'           => true,
		'protect_fluent'          => true,
		'protect_forminator'      => true,
		'protect_woocommerce'     => true,
		'protect_bbpress'         => true,
		'protect_buddypress'      => true,
		'protect_newsletter'      => true,
		'protect_rest'            => true,
		'protect_xmlrpc'          => true,
		'protect_trackback'       => true,
		'custom_form_enabled'     => true,

		// Workflow.
		'trusted_roles_bypass'    => true,
		'bypass_logging'          => false,
		'show_badge'              => false,
		'badge_position'          => 'bottom-right',
		'badge_link'              => 'https://globus.studio/botblocker',
		'spam_action'             => 'spam',
		'action_comment'          => '',
		'action_registration'     => '',
		'action_cf7'              => '',
		'action_wpforms'          => '',
		'action_external'         => '',

		// Rate limiting.
		'rate_limit_enabled'      => true,
		'rate_limit_attempts'     => 10,
		'rate_limit_window'       => 600,
		'rate_limit_block'        => 900,
		'rate_limit_bypass_logged_in' => true,

		// Detection lists.
		'allowlist'               => '',
		'blocklist'               => '',
		'disposable_email_enabled'=> true,
		'duplicate_content_enabled'=> true,
		'duplicate_threshold'     => 5,
		'duplicate_window'        => 3600,
		'spam_keywords'           => '',
		'spam_domains'            => '',
		'dnsbl_zones'             => '',
		'dnsbl_cache_ttl'         => 3600,

		// Local classifier trained on reviewed logs.
		'classifier_enabled'      => true,
		'classifier_min_samples'  => 40,

		// Privacy and retention.
		'retention_days'          => 90,
		'delete_data_on_uninstall'=> false,
		'anonymize_ip'            => false,
		'log_content'             => false,

		// Performance.
		'stats_cache_ttl'         => 300,

		// Reports and display.
		'email_reports'           => false,
		'email_report_email'      => '',
		'counter_enabled'         => false,
		'counter_label'           => 'Spam blocked',

		// Infrastructure.
		'trusted_proxies'         => '',
	);

	/**
	 * Singleton.
	 *
	 * @return BotBlocker_Settings
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->load();
		add_action( 'switch_blog', array( $this, 'reload' ), 1, 0 );
	}

	/**
	 * Reload settings after a multisite blog switch.
	 */
	public function reload() {
		$this->load();
	}

	/**
	 * Load and migrate settings.
	 */
	private function load() {
		$saved = get_option( $this->option_key, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		// Migrate legacy WebSocket settings to the HTTP AI API setting.
		if ( ! isset( $saved['ai_url'] ) && ! empty( $saved['ai_ws_url'] ) ) {
			$old = (string) $saved['ai_ws_url'];
			if ( 'ws://localhost:8089' === $old || 'wss://localhost:8089' === $old ) {
				// Legacy default pointed nowhere; do not resurrect it.
				$saved['ai_url'] = '';
			} else {
				$saved['ai_url'] = preg_replace( '#^wss?://#i', 'https://', $old );
			}
		}
		unset( $saved['ai_ws_url'], $saved['ai_ws_key'] );

		if ( isset( $saved['ai_key'] ) ) {
			$saved['ai_key'] = BotBlocker_Crypto::decrypt( $saved['ai_key'] );
		}

		$this->settings = wp_parse_args( $saved, $this->defaults );
	}

	/**
	 * Get a setting.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback.
	 * @return mixed
	 */
	public function get( $key, $default = null ) {
		return isset( $this->settings[ $key ] ) ? $this->settings[ $key ] : $default;
	}

	/**
	 * All settings (decrypted in memory).
	 *
	 * @return array
	 */
	public function get_all() {
		return $this->settings;
	}

	/**
	 * Known defaults.
	 *
	 * @return array
	 */
	public function get_defaults() {
		return $this->defaults;
	}

	/**
	 * Set a single value at runtime.
	 *
	 * @param string $key   Key.
	 * @param mixed  $value Value.
	 */
	public function set( $key, $value ) {
		$this->settings[ $key ] = $value;
	}

	/**
	 * Set multiple values with type coercion.
	 *
	 * @param array $data Values.
	 */
	public function set_multiple( $data ) {
		foreach ( $data as $key => $value ) {
			if ( ! array_key_exists( $key, $this->defaults ) ) {
				continue;
			}

			$type = gettype( $this->defaults[ $key ] );
			if ( 'boolean' === $type ) {
				$value = (bool) $value;
			} elseif ( 'integer' === $type ) {
				$value = (int) $value;
			} elseif ( 'double' === $type ) {
				$value = (float) $value;
			} else {
				$value = (string) $value;
			}

			$this->settings[ $key ] = $value;
		}
	}

	/**
	 * Persist settings. The AI key is encrypted at rest.
	 */
	public function save() {
		$stored = $this->settings;
		if ( ! empty( $stored['ai_key'] ) ) {
			$stored['ai_key'] = BotBlocker_Crypto::encrypt( $stored['ai_key'] );
		}
		update_option( $this->option_key, $stored, false );
	}

	/**
	 * Replace settings with an already sanitized array.
	 *
	 * Unknown keys supplied by third-party code are preserved because the
	 * schema sanitizer starts from the current values.
	 *
	 * @param array $clean Sanitized settings.
	 */
	public function save_clean( $clean ) {
		$clean = is_array( $clean ) ? $clean : array();
		$this->settings = wp_parse_args( $clean, $this->defaults );
		$this->save();
	}

	/**
	 * Option key.
	 *
	 * @return string
	 */
	public function get_option_key() {
		return $this->option_key;
	}

	/**
	 * Install defaults if the option does not exist.
	 */
	public function set_defaults() {
		if ( ! get_option( $this->option_key ) ) {
			update_option( $this->option_key, $this->defaults, false );
		}
	}

	/**
	 * Reset to defaults.
	 */
	public function reset() {
		$this->settings = $this->defaults;
		$this->save();
	}

	/**
	 * Whether spam should be discarded.
	 *
	 * @return bool
	 */
	public function is_spam_action_discard() {
		return 'discard' === $this->get( 'spam_action' );
	}

	/**
	 * Whether spam should be marked as spam.
	 *
	 * @return bool
	 */
	public function is_spam_action_spam() {
		return 'spam' === $this->get( 'spam_action' );
	}

	/**
	 * Parse a newline/comma separated list setting.
	 *
	 * @param string $key Setting key.
	 * @return array
	 */
	public function get_lines( $key ) {
		$raw = (string) $this->get( $key, '' );
		if ( '' === trim( $raw ) ) {
			return array();
		}

		$parts = preg_split( '/[\r\n,;]+/', $raw );
		$out   = array();
		foreach ( $parts as $part ) {
			$part = trim( $part );
			if ( '' !== $part ) {
				$out[] = $part;
			}
		}

		return array_values( array_unique( $out ) );
	}

	/**
	 * Action for a spam verdict of a form type.
	 *
	 * Values: spam | hold | discard. Empty per-form value inherits the global
	 * spam_action.
	 *
	 * @param string $form_type Form type.
	 * @return string
	 */
	public function get_action( $form_type ) {
		$map = array(
			'comment'      => 'action_comment',
			'registration' => 'action_registration',
			'cf7'          => 'action_cf7',
			'wpforms'      => 'action_wpforms',
		);

		$key     = isset( $map[ $form_type ] ) ? $map[ $form_type ] : 'action_external';
		$action  = (string) $this->get( $key, '' );
		$allowed = array( 'spam', 'hold', 'discard' );

		if ( ! in_array( $action, $allowed, true ) ) {
			$action = (string) $this->get( 'spam_action', 'spam' );
		}

		return in_array( $action, $allowed, true ) ? $action : 'spam';
	}

	/**
	 * Threshold for a form type.
	 *
	 * @param string $form_type Form type.
	 * @return float
	 */
	public function get_threshold( $form_type ) {
		$map = array(
			'comment'      => 'threshold_comment',
			'registration' => 'threshold_registration',
			'cf7'          => 'threshold_cf7',
			'wpforms'      => 'threshold_wpforms',
		);

		$key = isset( $map[ $form_type ] ) ? $map[ $form_type ] : 'threshold_external';
		$value = $this->get( $key, '' );
		if ( '' === $value || null === $value ) {
			// An empty per-form value inherits the global threshold.
			$value = $this->get( 'heuristic_threshold', 0.6 );
		}

		return max( 0.05, min( 1.0, (float) $value ) );
	}
}
