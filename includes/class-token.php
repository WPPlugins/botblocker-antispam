<?php
/**
 * BotBlocker AntiSpam - Signed tokens and local proof-of-work.
 *
 * All tokens are HMAC-signed with a salt-derived key. Client tokens (JS token,
 * proof-of-work challenge) are stored in transients and accept a small, bounded
 * number of uses so a visitor can retry a failed submission without reloading.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotBlocker_Token {

	const FORM_TTL      = 86400; // 24 hours.
	const JS_TTL        = 7200;  // 2 hours.
	const CHALLENGE_TTL = 900;   // 15 minutes.
	const MAX_USES      = 5;     // Retries allowed per client token.

	private static $instance = null;

	/**
	 * Singleton.
	 *
	 * @return BotBlocker_Token
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Signing key derived from the nonce salt.
	 *
	 * @return string
	 */
	private function key() {
		$salt = function_exists( 'wp_salt' ) ? wp_salt( 'nonce' ) : 'botblocker-antispam';
		return hash( 'sha256', 'botblocker-token|' . $salt, true );
	}

	/**
	 * Base64url encode.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	private function b64url_encode( $value ) {
		return rtrim( strtr( base64_encode( $value ), '+/', '-_' ), '=' );
	}

	/**
	 * Base64url decode.
	 *
	 * @param string $value Encoded value.
	 * @return string|false
	 */
	private function b64url_decode( $value ) {
		$value = strtr( $value, '-_', '+/' );
		$pad   = strlen( $value ) % 4;
		if ( $pad ) {
			$value .= str_repeat( '=', 4 - $pad );
		}
		return base64_decode( $value, true );
	}

	/**
	 * Issue a signed token.
	 *
	 * @param string $scope     Token scope: form|js|challenge.
	 * @param string $form      Form identifier.
	 * @param int    $ttl       Lifetime in seconds.
	 * @param bool   $single    Store as one-time token.
	 * @param string $ip        IP binding (empty = unbound).
	 * @param int    $difficulty Proof-of-work difficulty for challenges.
	 * @return string
	 */
	private function issue( $scope, $form, $ttl, $single, $ip, $difficulty = 0 ) {
		$payload = array(
			't' => time(),
			'n' => bin2hex( random_bytes( 8 ) ),
			's' => $scope,
			'f' => (string) $form,
		);

		if ( $difficulty > 0 ) {
			$payload['d'] = (int) $difficulty;
		}

		$json = wp_json_encode( $payload );
		$body = $this->b64url_encode( $json );
		$sig  = $this->sign( $body, $scope, $ip, $ttl );
		$token = $body . '.' . $sig;

		if ( $single ) {
			set_transient( $this->transient_key( $token ), array( 'uses' => 0 ), $ttl );
		}

		return $token;
	}

	/**
	 * Compute a token signature.
	 *
	 * @param string $body  Encoded payload.
	 * @param string $scope Scope.
	 * @param string $ip    IP binding.
	 * @param int    $ttl   TTL included so tokens cannot be re-scoped.
	 * @return string
	 */
	private function sign( $body, $scope, $ip, $ttl ) {
		$data = $body . '|' . $scope . '|' . (string) $ttl . '|' . $ip;
		return substr( hash_hmac( 'sha256', $data, $this->key() ), 0, 32 );
	}

	/**
	 * Transient key for a one-time token.
	 *
	 * @param string $token Token.
	 * @return string
	 */
	private function transient_key( $token ) {
		return 'botblocker_tok_' . substr( hash( 'sha256', $token ), 0, 32 );
	}

	/**
	 * Decode and verify a token.
	 *
	 * @param string $token  Token.
	 * @param string $scope  Expected scope.
	 * @param string $form   Expected form (empty = any).
	 * @param string $ip     Expected IP binding.
	 * @param int    $ttl    Expected TTL.
	 * @return array|false Payload on success.
	 */
	private function verify( $token, $scope, $form, $ip, $ttl ) {
		if ( ! is_string( $token ) || '' === $token ) {
			return false;
		}

		$parts = explode( '.', $token );
		if ( 2 !== count( $parts ) ) {
			return false;
		}

		list( $body, $sig ) = $parts;

		$expected = $this->sign( $body, $scope, $ip, $ttl );
		if ( ! hash_equals( $expected, $sig ) ) {
			return false;
		}

		$json = $this->b64url_decode( $body );
		if ( false === $json ) {
			return false;
		}

		$payload = json_decode( $json, true );
		if ( ! is_array( $payload ) || ! isset( $payload['t'], $payload['s'] ) ) {
			return false;
		}

		if ( $scope !== $payload['s'] ) {
			return false;
		}

		if ( '' !== $form && isset( $payload['f'] ) && (string) $form !== (string) $payload['f'] ) {
			return false;
		}

		$issued = (int) $payload['t'];
		$now    = time();

		if ( $issued > $now + 60 ) {
			return false;
		}

		if ( $now - $issued > $ttl ) {
			return false;
		}

		return $payload;
	}

	/**
	 * Consume one use of a stored client token.
	 *
	 * @param string $token Token.
	 * @param int    $ttl   Token lifetime, used when re-storing the counter.
	 * @return bool True when a use was available.
	 */
	private function consume( $token, $ttl = 0 ) {
		$key  = $this->transient_key( $token );
		$data = get_transient( $key );

		if ( false === $data ) {
			return false;
		}

		// Scalar values are legacy one-time tokens.
		if ( ! is_array( $data ) ) {
			delete_transient( $key );
			return true;
		}

		$uses = isset( $data['uses'] ) ? (int) $data['uses'] : 0;
		if ( $uses >= self::MAX_USES ) {
			delete_transient( $key );
			return false;
		}

		$data['uses'] = $uses + 1;

		if ( $data['uses'] >= self::MAX_USES ) {
			delete_transient( $key );
		} else {
			set_transient( $key, $data, max( 60, (int) $ttl ) );
		}

		return true;
	}

	/**
	 * Issue a page timing/form token (not single-use, cache friendly).
	 *
	 * @param string $form Form identifier.
	 * @return string
	 */
	public function issue_form_token( $form = 'comment' ) {
		return $this->issue( 'form', $form, self::FORM_TTL, false, '' );
	}

	/**
	 * Validate a page timing/form token.
	 *
	 * @param string $token Token.
	 * @param string $form  Form identifier.
	 * @return int Unix timestamp when the token is valid, 0 otherwise.
	 */
	public function validate_form_token( $token, $form = '' ) {
		$payload = $this->verify( $token, 'form', $form, '', self::FORM_TTL );
		return $payload ? (int) $payload['t'] : 0;
	}

	/**
	 * Issue a JS challenge token for the current request.
	 *
	 * @param string $form Form identifier.
	 * @param string $ip   Client IP.
	 * @return string
	 */
	public function issue_js_token( $form = 'comment', $ip = '' ) {
		return $this->issue( 'js', $form, self::JS_TTL, true, $ip );
	}

	/**
	 * Validate and consume a JS token.
	 *
	 * @param string $token Token.
	 * @param string $form  Form identifier.
	 * @param string $ip    Client IP.
	 * @return bool
	 */
	public function validate_js_token( $token, $form = '', $ip = '' ) {
		$payload = $this->verify( $token, 'js', $form, $ip, self::JS_TTL );
		if ( ! $payload ) {
			return false;
		}
		return $this->consume( $token, self::JS_TTL );
	}

	/**
	 * Issue a proof-of-work challenge.
	 *
	 * @param string $form       Form identifier.
	 * @param string $ip         Client IP.
	 * @param int    $difficulty Hex zeroes required.
	 * @return string
	 */
	public function issue_challenge( $form = 'comment', $ip = '', $difficulty = 3 ) {
		return $this->issue( 'challenge', $form, self::CHALLENGE_TTL, true, $ip, max( 1, min( 6, (int) $difficulty ) ) );
	}

	/**
	 * Verify a proof-of-work solution and consume the challenge.
	 *
	 * @param string $challenge Challenge token.
	 * @param string $solution  Client nonce.
	 * @param string $form      Form identifier.
	 * @param string $ip        Client IP.
	 * @return bool
	 */
	public function validate_challenge( $challenge, $solution, $form = '', $ip = '' ) {
		$payload = $this->verify( $challenge, 'challenge', $form, $ip, self::CHALLENGE_TTL );
		if ( ! $payload ) {
			return false;
		}

		$difficulty = isset( $payload['d'] ) ? (int) $payload['d'] : 3;
		$solution   = preg_replace( '/[^a-zA-Z0-9]/', '', (string) $solution );
		if ( '' === $solution || strlen( $solution ) > 32 ) {
			return false;
		}

		$hash = hash( 'sha256', $challenge . ':' . $solution );
		if ( 0 !== strpos( $hash, str_repeat( '0', $difficulty ) ) ) {
			return false;
		}

		return $this->consume( $challenge, self::CHALLENGE_TTL );
	}
}
