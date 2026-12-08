<?php
/**
 * BotBlocker AntiSpam - Secret storage helper.
 *
 * Encrypts sensitive option values (AI API key) with a key derived from the
 * site salts. Values are never stored in plaintext.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotBlocker_Crypto {

	const PREFIX = 'bbenc1:';

	/**
	 * Derive a binary encryption key from WordPress salts.
	 *
	 * @return string 32-byte key.
	 */
	private static function key() {
		$salt = function_exists( 'wp_salt' ) ? wp_salt( 'auth' ) : 'botblocker-antispam';
		return hash( 'sha256', 'botblocker-antispam|' . $salt, true );
	}

	/**
	 * Whether AES-256-GCM is available (filterable for legacy/fallback tests).
	 *
	 * @return bool
	 */
	private static function gcm_available() {
		$available = function_exists( 'openssl_encrypt' )
			&& function_exists( 'openssl_get_cipher_methods' )
			&& in_array( 'aes-256-gcm', openssl_get_cipher_methods(), true );

		/**
		 * Filters whether GCM encryption may be used.
		 *
		 * @param bool $available Whether openssl supports aes-256-gcm.
		 */
		return (bool) apply_filters( 'botblocker_crypto_gcm_available', $available );
	}

	/**
	 * Encrypt a value. Returns an empty string for empty input.
	 *
	 * @param string $plain Plaintext value.
	 * @return string Encrypted, prefixed value.
	 */
	public static function encrypt( $plain ) {
		$plain = (string) $plain;

		if ( '' === $plain ) {
			return '';
		}

		if ( 0 === strpos( $plain, self::PREFIX ) ) {
			return $plain;
		}

		$key = self::key();

		if ( self::gcm_available() ) {
			$iv     = random_bytes( 12 );
			$tag    = '';
			$cipher = openssl_encrypt( $plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'botblocker', 16 );
			if ( false !== $cipher && '' !== $tag ) {
				return self::PREFIX . 'g:' . base64_encode( $iv . $tag . $cipher );
			}
		}

		// Portable fallback: HMAC-SHA256 keystream + authentication tag.
		$nonce  = random_bytes( 16 );
		$cipher = self::xor_stream( $plain, $key, $nonce );
		$tag    = hash_hmac( 'sha256', $nonce . $cipher, $key, true );

		return self::PREFIX . 'x:' . base64_encode( $nonce . $tag . $cipher );
	}

	/**
	 * Decrypt a stored value. Plaintext legacy values pass through unchanged.
	 *
	 * @param string $value Stored value.
	 * @return string Plaintext value.
	 */
	public static function decrypt( $value ) {
		$value = (string) $value;

		if ( '' === $value || 0 !== strpos( $value, self::PREFIX ) ) {
			return $value;
		}

		$payload = substr( $value, strlen( self::PREFIX ) );
		$key     = self::key();

		if ( 0 === strpos( $payload, 'g:' ) ) {
			$raw = base64_decode( substr( $payload, 2 ), true );
			if ( false === $raw || strlen( $raw ) < 29 ) {
				return '';
			}
			$iv     = substr( $raw, 0, 12 );
			$tag    = substr( $raw, 12, 16 );
			$cipher = substr( $raw, 28 );

			if ( ! self::gcm_available() || ! function_exists( 'openssl_decrypt' ) ) {
				return '';
			}

			$plain = openssl_decrypt( $cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'botblocker' );
			return false === $plain ? '' : $plain;
		}

		if ( 0 === strpos( $payload, 'x:' ) ) {
			$raw = base64_decode( substr( $payload, 2 ), true );
			if ( false === $raw || strlen( $raw ) < 49 ) {
				return '';
			}
			$nonce  = substr( $raw, 0, 16 );
			$tag    = substr( $raw, 16, 32 );
			$cipher = substr( $raw, 48 );
			$check  = hash_hmac( 'sha256', $nonce . $cipher, $key, true );

			if ( ! hash_equals( $check, $tag ) ) {
				return '';
			}

			return self::xor_stream( $cipher, $key, $nonce );
		}

		return '';
	}

	/**
	 * Deterministic XOR keystream (fallback only).
	 *
	 * @param string $data  Input bytes.
	 * @param string $key   Binary key.
	 * @param string $nonce Nonce.
	 * @return string Output bytes.
	 */
	private static function xor_stream( $data, $key, $nonce ) {
		$length = strlen( $data );
		$out    = '';
		$block  = 0;

		while ( strlen( $out ) < $length ) {
			$out .= hash_hmac( 'sha256', $nonce . pack( 'N', $block ), $key, true );
			$block++;
		}

		return (string) $data ^ (string) substr( $out, 0, $length );
	}
}
