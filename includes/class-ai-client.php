<?php
/**
 * BotBlocker AntiSpam - AI HTTP API client.
 *
 * The backend is a plain HTTPS JSON endpoint. WebSocket URLs are rejected.
 * Includes a circuit breaker, strict response validation, replay protection
 * and optional PII redaction.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotBlocker_AI_Client {

	private static $instance = null;
	private $settings;

	/**
	 * Singleton.
	 *
	 * @return BotBlocker_AI_Client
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
	 * Analyze content through the configured AI API.
	 *
	 * When AI is disabled the client never affects the spam score. The stub is
	 * only available in an explicit debug mode.
	 *
	 * @param array $data Analysis data.
	 * @return array
	 */
	public function analyze( $data ) {
		$request_id = isset( $data['request_id'] ) ? (string) $data['request_id'] : wp_generate_uuid4();

		$result = array(
			'is_spam'           => false,
			'spam_score'        => 0.0,
			'confidence'        => 0.0,
			'reasons'           => array(),
			'language_detected' => 'unknown',
			'request_id'        => $request_id,
			'source'            => 'local',
		);

		if ( ! $this->settings->get( 'ai_enabled' ) ) {
			if ( $this->stub_allowed() ) {
				return array_merge( $result, $this->stub_analyze( $data ), array( 'source' => 'stub' ) );
			}
			return $result;
		}

		if ( $this->is_circuit_open() ) {
			$result['source']    = 'circuit_open';
			$result['reasons'][] = 'ai_circuit_open';
			return $result;
		}

		$remote = $this->send_to_backend( $data, $request_id );

		if ( false === $remote ) {
			if ( $this->stub_allowed() && $this->settings->get( 'ai_fallback' ) ) {
				return array_merge( $result, $this->stub_analyze( $data ), array( 'source' => 'stub_fallback' ) );
			}
			$result['source']    = 'ai_unavailable';
			$result['reasons'][] = 'ai_unavailable';
			return $result;
		}

		return array_merge( $result, $remote, array( 'source' => 'ai' ) );
	}

	/**
	 * Whether the debug stub may run.
	 *
	 * @return bool
	 */
	private function stub_allowed() {
		if ( ! $this->settings->get( 'ai_stub_mode' ) ) {
			return false;
		}
		return ( defined( 'WP_DEBUG' ) && WP_DEBUG ) || ( defined( 'BOTBLOCKER_AI_STUB' ) && BOTBLOCKER_AI_STUB );
	}

	/**
	 * Send the analysis payload.
	 *
	 * @param array  $data       Data.
	 * @param string $request_id Request id.
	 * @return array|false
	 */
	private function send_to_backend( $data, $request_id ) {
		$url = (string) $this->settings->get( 'ai_url', '' );

		if ( ! $this->validate_url( $url ) ) {
			$this->record_failure( 'invalid_url' );
			return false;
		}

		$payload = array(
			'action'     => 'analyze',
			'request_id' => $request_id,
			'data'       => array(
				'content'       => $this->redact( isset( $data['content'] ) ? $data['content'] : '' ),
				'author_name'   => $this->settings->get( 'ai_redact_pii' ) ? '[redacted]' : ( isset( $data['author_name'] ) ? $data['author_name'] : '' ),
				'author_email'  => $this->settings->get( 'ai_redact_pii' ) ? '[redacted]' : ( isset( $data['author_email'] ) ? $data['author_email'] : '' ),
				'url'           => $this->redact( isset( $data['url'] ) ? $data['url'] : '' ),
				'form_type'     => isset( $data['form_type'] ) ? $data['form_type'] : 'comment',
				'language_hint' => 'auto',
				'metadata'      => array(
					'time_to_submit' => isset( $data['time_to_submit'] ) ? (float) $data['time_to_submit'] : 0,
					'links_count'    => isset( $data['links_count'] ) ? (int) $data['links_count'] : 0,
					'content_length' => isset( $data['content_length'] ) ? (int) $data['content_length'] : 0,
				),
			),
			'timestamp'  => time(),
		);

		$payload_json = wp_json_encode( $payload );
		$key          = (string) $this->settings->get( 'ai_key', '' );

		$headers = array(
			'Content-Type' => 'application/json',
			'Accept'       => 'application/json',
			'X-Request-ID' => $request_id,
		);

		if ( '' !== $key ) {
			$headers['Authorization'] = 'Bearer ' . $key;
		}

		$response = wp_remote_post( $url, array(
			'body'       => $payload_json,
			'headers'    => $headers,
			'timeout'    => max( 0.5, min( 5.0, (float) $this->settings->get( 'ai_timeout', 1.5 ) ) ),
			'redirection'=> 0,
			'sslverify'  => true,
			'user-agent' => 'BotBlocker-AntiSpam/' . ( defined( 'BOTBLOCKER_VERSION' ) ? BOTBLOCKER_VERSION : '1.0' ),
		) );

		if ( is_wp_error( $response ) ) {
			$this->record_failure( $response->get_error_message() );
			return false;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( $code < 200 || $code >= 300 ) {
			$this->record_failure( 'HTTP ' . $code );
			return false;
		}

		$body    = wp_remote_retrieve_body( $response );
		$decoded = json_decode( $body, true );

		if ( ! is_array( $decoded ) || ! isset( $decoded['result'] ) || ! is_array( $decoded['result'] ) ) {
			$this->record_failure( 'invalid_payload' );
			return false;
		}

		if ( ! $this->verify_response( $decoded, $body, $request_id ) ) {
			$this->record_failure( 'invalid_signature_or_replay' );
			return false;
		}

		$this->reset_failures();

		$score      = isset( $decoded['result']['spam_score'] ) ? (float) $decoded['result']['spam_score'] : 0;
		$confidence = isset( $decoded['result']['confidence'] ) ? (float) $decoded['result']['confidence'] : 0;
		$reasons    = isset( $decoded['result']['reasons'] ) && is_array( $decoded['result']['reasons'] )
			? array_values( array_filter( array_map( 'sanitize_text_field', $decoded['result']['reasons'] ) ) )
			: array();

		return array(
			'is_spam'           => ! empty( $decoded['result']['is_spam'] ),
			'spam_score'        => max( 0.0, min( 1.0, $score ) ),
			'confidence'        => max( 0.0, min( 1.0, $confidence ) ),
			'reasons'           => $reasons,
			'language_detected' => isset( $decoded['result']['language_detected'] )
				? sanitize_text_field( $decoded['result']['language_detected'] ) : 'unknown',
			'request_id'        => $request_id,
		);
	}

	/**
	 * Verify request id, timestamp, signature and replay protection.
	 *
	 * @param array  $decoded    Decoded response body.
	 * @param string $body       Raw response body.
	 * @param string $request_id Expected request id.
	 * @return bool
	 */
	private function verify_response( $decoded, $body, $request_id ) {
		$response_id = '';
		if ( isset( $decoded['request_id'] ) ) {
			$response_id = (string) $decoded['request_id'];
		} elseif ( isset( $decoded['result']['request_id'] ) ) {
			$response_id = (string) $decoded['result']['request_id'];
		}

		if ( '' !== $response_id && ! hash_equals( (string) $request_id, $response_id ) ) {
			return false;
		}

		if ( '' === $response_id ) {
			// The protocol requires the backend to echo the request id.
			return false;
		}

		if ( $this->settings->get( 'ai_require_timestamp' ) ) {
			$timestamp = isset( $decoded['timestamp'] ) ? (int) $decoded['timestamp'] : 0;
			if ( $timestamp <= 0 || abs( time() - $timestamp ) > 300 ) {
				return false;
			}
		}

		$key = (string) $this->settings->get( 'ai_key', '' );
		if ( '' !== $key && $this->settings->get( 'ai_verify_signature' ) ) {
			$signature = isset( $decoded['signature'] ) ? (string) $decoded['signature'] : '';
			if ( '' === $signature ) {
				return false;
			}

			// Canonical form: request_id|timestamp|JSON(result).
			$timestamp = isset( $decoded['timestamp'] ) ? (string) $decoded['timestamp'] : '';
			$canonical = $response_id . '|' . $timestamp . '|' . wp_json_encode( $decoded['result'] );
			$expected  = hash_hmac( 'sha256', $canonical, $key );
			if ( ! hash_equals( $expected, $signature ) ) {
				return false;
			}
		}

		$nonce = isset( $decoded['nonce'] ) ? sanitize_text_field( $decoded['nonce'] ) : '';
		$require_nonce = ( '' !== $key && $this->settings->get( 'ai_verify_signature' ) );

		if ( $require_nonce && '' === $nonce ) {
			return false;
		}

		if ( '' !== $nonce ) {
			$key = 'botblocker_ai_nonce_' . substr( hash( 'sha256', $nonce ), 0, 32 );
			if ( false !== get_transient( $key ) ) {
				return false;
			}
			set_transient( $key, 1, 600 );
		}

		return true;
	}

	/**
	 * Circuit breaker state.
	 *
	 * @return bool
	 */
	private function is_circuit_open() {
		return false !== get_transient( 'botblocker_ai_circuit' );
	}

	/**
	 * Record a failure and open the circuit when the threshold is reached.
	 *
	 * @param string $message Error message.
	 */
	private function record_failure( $message ) {
		$cooldown = max( 60, (int) $this->settings->get( 'ai_circuit_cooldown', 300 ) );
		$failures = (int) get_transient( 'botblocker_ai_failures' ) + 1;

		set_transient( 'botblocker_ai_failures', $failures, $cooldown );
		set_transient( 'botblocker_ai_last_error', sanitize_text_field( $message ), $cooldown );

		if ( $failures >= max( 1, (int) $this->settings->get( 'ai_failures_before_open', 3 ) ) ) {
			set_transient( 'botblocker_ai_circuit', time() + $cooldown, $cooldown );
		}

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( '[BotBlocker AI] ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- WP_DEBUG only; leaves a server-side trace of AI API failures.
		}
	}

	/**
	 * Reset failure counters after a successful call.
	 */
	private function reset_failures() {
		delete_transient( 'botblocker_ai_failures' );
		delete_transient( 'botblocker_ai_circuit' );
		delete_transient( 'botblocker_ai_last_error' );
	}

	/**
	 * Last AI error, for the admin UI.
	 *
	 * @return string
	 */
	public function get_last_error() {
		return (string) get_transient( 'botblocker_ai_last_error' );
	}

	/**
	 * Redact obvious PII from outgoing content.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	private function redact( $content ) {
		$content = (string) $content;

		if ( ! $this->settings->get( 'ai_redact_pii' ) ) {
			return $content;
		}

		$content = preg_replace( '/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/', '[email]', $content );
		$content = preg_replace( '/\b(?:\d{1,3}\.){3}\d{1,3}\b/', '[ip]', $content );

		return $content;
	}

	/**
	 * Validate an AI endpoint URL, including DNS-based SSRF protection.
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	private function validate_url( $url ) {
		if ( '' === trim( $url ) ) {
			return false;
		}

		$parsed = wp_parse_url( $url );
		if ( ! $parsed || empty( $parsed['host'] ) || empty( $parsed['scheme'] ) ) {
			return false;
		}

		$scheme = strtolower( $parsed['scheme'] );
		$host   = strtolower( trim( $parsed['host'], '[]' ) );
		$debug  = defined( 'WP_DEBUG' ) && WP_DEBUG;
		$local  = (bool) $this->settings->get( 'ai_allow_local', false );

		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			// ws:// and wss:// are not supported by the WordPress HTTP API.
			return false;
		}

		$is_local_host = in_array( $host, array( 'localhost', '127.0.0.1', '::1', '0.0.0.0' ), true ) || $this->is_private_ip( $host );

		if ( $is_local_host && ! ( $local && $debug ) ) {
			return false;
		}

		if ( 'http' === $scheme && ! ( $local && $debug ) ) {
			// Plain HTTP leaks personal data and allows MITM tampering.
			return false;
		}

		$resolved = $this->resolve_host( $host );
		if ( empty( $resolved ) ) {
			return false;
		}

		foreach ( $resolved as $ip ) {
			if ( $this->is_private_ip( $ip ) && ! ( $local && $debug ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Resolve a hostname to a list of IPs.
	 *
	 * @param string $host Host or literal IP.
	 * @return array
	 */
	private function resolve_host( $host ) {
		if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
			return array( $host );
		}

		/**
		 * Filter the DNS resolution result for the AI endpoint.
		 *
		 * @param array|false $ips  Resolved IPs.
		 * @param string      $host Hostname.
		 */
		$ips = apply_filters( 'botblocker_ai_resolve_host', false, $host );

		if ( is_array( $ips ) ) {
			return $ips;
		}

		$ips = gethostbynamel( $host );
		return is_array( $ips ) ? $ips : array();
	}

	/**
	 * Check for private/reserved IP ranges (including metadata endpoints).
	 *
	 * @param string $ip IP.
	 * @return bool
	 */
	private function is_private_ip( $ip ) {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			// Hostnames are resolved separately; only real IPs are classified here.
			return false;
		}

		if ( in_array( $ip, array( '169.254.169.254', 'fd00:ec2::254' ), true ) ) {
			return true;
		}

		$public = filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
		return false === $public;
	}

	/**
	 * Deterministic debug stub. Never used unless ai_stub_mode + WP_DEBUG.
	 *
	 * @param array $data Data.
	 * @return array
	 */
	private function stub_analyze( $data ) {
		$content = isset( $data['content'] ) ? (string) $data['content'] : '';
		$score   = 0;
		$reasons = array();

		$len = mb_strlen( $content );
		if ( $len < 5 ) {
			$score += 0.3;
			$reasons[] = 'too_short';
		}

		preg_match_all( '/https?:\/\/\S+/i', $content, $links );
		$link_count = count( $links[0] );
		if ( $link_count > 2 ) {
			$score += 0.25 * $link_count;
			$reasons[] = 'too_many_links';
		}

		if ( preg_match( '/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/', $content ) ) {
			$score += 0.1;
			$reasons[] = 'contains_email';
		}

		$patterns = array(
			'/\b(?:buy|cheap|discount|free|viagra|casino|loan|lottery|winner)\b/i',
			'/\b(?:купить|скидка|бесплатно|заработок|кредит|казино)\b/iu',
		);

		foreach ( $patterns as $pattern ) {
			if ( preg_match_all( $pattern, $content ) > 2 ) {
				$score += 0.2;
				$reasons[] = 'spam_keywords';
				break;
			}
		}

		$score = max( 0.0, min( 1.0, $score ) );

		if ( empty( $reasons ) ) {
			$reasons[] = 'content_looks_legitimate';
		}

		return array(
			'is_spam'           => $score > 0.65,
			'spam_score'        => round( $score, 3 ),
			'confidence'        => 0.7,
			'reasons'           => $reasons,
			'language_detected' => 'unknown',
		);
	}

	/**
	 * Health check with an accurate status.
	 *
	 * @return array
	 */
	public function health_check() {
		$stub_available = $this->stub_allowed();

		if ( ! $this->settings->get( 'ai_enabled' ) ) {
			return array(
				'status'         => 'disabled',
				'message'        => __( 'AI analysis is disabled in settings.', 'botblocker-antispam' ),
				'stub_available' => $stub_available,
				'last_error'     => $this->get_last_error(),
			);
		}

		$cached = get_transient( 'botblocker_health_cache' );
		if ( false !== $cached ) {
			return $cached;
		}

		$url = (string) $this->settings->get( 'ai_url', '' );

		if ( ! $this->validate_url( $url ) ) {
			$result = array(
				'status'         => 'unreachable',
				'message'        => __( 'AI API URL is empty, invalid, plain HTTP in production, or points to a private/loopback address.', 'botblocker-antispam' ),
				'stub_available' => $stub_available,
				'url'            => $url,
				'last_error'     => $this->get_last_error(),
			);
			set_transient( 'botblocker_health_cache', $result, 300 );
			return $result;
		}

		$headers = array( 'Content-Type' => 'application/json' );
		$key     = (string) $this->settings->get( 'ai_key', '' );
		if ( '' !== $key ) {
			$headers['Authorization'] = 'Bearer ' . $key;
		}

		$response = wp_remote_post( $url, array(
			'body'        => wp_json_encode( array(
				'action'     => 'ping',
				'request_id' => wp_generate_uuid4(),
				'timestamp'  => time(),
			) ),
			'headers'     => $headers,
			'timeout'     => 2,
			'redirection' => 0,
		) );

		if ( is_wp_error( $response ) ) {
			$result = array(
				'status'         => 'unreachable',
				'message'        => sprintf(
					/* translators: %s: error message */
					__( 'Cannot connect to AI API: %s', 'botblocker-antispam' ),
					$response->get_error_message()
				),
				'stub_available' => $stub_available,
				'url'            => $url,
				'last_error'     => $this->get_last_error(),
			);
			set_transient( 'botblocker_health_cache', $result, 300 );
			return $result;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		$connected = ( $code >= 200 && $code < 300 );

		$result = array(
			'status'         => $connected ? 'connected' : 'unreachable',
			'message'        => $connected
				? __( 'AI API is reachable.', 'botblocker-antispam' )
				: sprintf(
					/* translators: %d: HTTP status code */
					__( 'AI API returned HTTP %d.', 'botblocker-antispam' ),
					$code
				),
			'stub_available' => $stub_available,
			'url'            => $url,
			'last_error'     => $this->get_last_error(),
		);

		set_transient( 'botblocker_health_cache', $result, 300 );
		return $result;
	}
}

