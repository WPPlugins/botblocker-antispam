<?php
/**
 * BotBlocker AntiSpam - Request context helper.
 *
 * Resolves the client IP with trusted-proxy support and builds a lightweight
 * fingerprint used by rate limiting and token binding.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotBlocker_Request {

	/**
	 * Read one sanitized arg from the query string.
	 *
	 * The only place that reads $_GET: bookmarkable admin views and the
	 * wp-login.php screen.
	 *
	 * @param string $key  Query arg name.
	 * @param string $type key|text|int.
	 * @return string|int|null Null when the arg is absent.
	 */
	private static function query_arg( $key, $type = 'text' ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only view routing; it does not change state.
		if ( ! isset( $_GET[ $key ] ) || ! is_scalar( $_GET[ $key ] ) ) {
			$value = null;
		} elseif ( 'key' === $type ) {
			$value = sanitize_key( wp_unslash( $_GET[ $key ] ) );
		} elseif ( 'int' === $type ) {
			$value = absint( wp_unslash( $_GET[ $key ] ) );
		} else {
			$value = sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		return $value;
	}

	/**
	 * Current wp-login.php screen, such as "register".
	 *
	 * @return string Empty when no action is given.
	 */
	public static function login_action() {
		return self::query_arg( 'action', 'key' ) ?? '';
	}

	/**
	 * Logs page filters.
	 *
	 * @return array{status:string,form:string,search:string,from:string,to:string,paged:int,per_page:int}
	 */
	public static function logs_filters() {
		$paged    = self::query_arg( 'paged', 'int' );
		$per_page = self::query_arg( 'per_page', 'int' );

		return array(
			'status'   => self::query_arg( 'status', 'key' ) ?? 'all',
			'form'     => self::query_arg( 'form', 'key' ) ?? '',
			'search'   => self::query_arg( 's' ) ?? '',
			'from'     => self::query_arg( 'from' ) ?? '',
			'to'       => self::query_arg( 'to' ) ?? '',
			'paged'    => null === $paged ? 1 : max( 1, $paged ),
			'per_page' => $per_page ?? 20,
		);
	}

	/**
	 * Settings page section and focused field.
	 *
	 * @return array{section:string,focus:string}
	 */
	public static function settings_view() {
		return array(
			'section' => self::query_arg( 'section', 'key' ) ?? '',
			'focus'   => self::query_arg( 'focus', 'key' ) ?? '',
		);
	}

	/**
	 * Tools page section.
	 *
	 * @return string
	 */
	public static function tools_section() {
		return self::query_arg( 'section', 'key' ) ?? 'diagnostics';
	}

	/**
	 * Dashboard range.
	 *
	 * @return string
	 */
	public static function dashboard_range() {
		return self::query_arg( 'range' ) ?? '30d';
	}

	/**
	 * Current admin page slug.
	 *
	 * @return string
	 */
	public static function admin_page() {
		return self::query_arg( 'page', 'key' ) ?? '';
	}

	/**
	 * Whether the "settings saved" notice should show.
	 *
	 * @return bool
	 */
	public static function settings_saved() {
		return ! empty( self::query_arg( 'bb-saved' ) );
	}

	/**
	 * Legacy CSV export filters.
	 *
	 * @return array{is_spam:int|null,form_type:string,search:string}
	 */
	public static function legacy_export_filters() {
		$spam = self::query_arg( 'spam_filter' );

		return array(
			'is_spam'   => null !== $spam && '' !== $spam ? (int) $spam : null,
			'form_type' => self::query_arg( 'form_filter', 'key' ) ?? '',
			'search'    => self::query_arg( 's' ) ?? '',
		);
	}

	/**
	 * Resolve the client IP.
	 *
	 * Only proxy headers are honoured when the direct peer is configured as a
	 * trusted proxy. Otherwise REMOTE_ADDR is the single source of truth.
	 *
	 * @return string
	 */
	public static function ip() {
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		if ( ! filter_var( $remote, FILTER_VALIDATE_IP ) ) {
			$remote = '127.0.0.1';
		}

		$settings = BotBlocker_Settings::instance();
		$trusted  = $settings->get_lines( 'trusted_proxies' );

		if ( empty( $trusted ) || ! self::ip_in_list( $remote, $trusted ) ) {
			return $remote;
		}

		// One source wins; headers are never merged. X-Forwarded-For is a hop
		// list the trusted proxy appends to, so its closest untrusted hop is
		// reliable. Single-value headers are used only when it is absent.
		if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$chain = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) );
			foreach ( array_reverse( $chain ) as $hop ) {
				$hop = trim( $hop );
				if ( filter_var( $hop, FILTER_VALIDATE_IP ) && ! self::ip_in_list( $hop, $trusted ) ) {
					return $hop;
				}
			}
			return $remote;
		}

		foreach ( array( 'HTTP_X_REAL_IP', 'HTTP_CF_CONNECTING_IP' ) as $header ) {
			if ( empty( $_SERVER[ $header ] ) ) {
				continue;
			}
			$value = trim( sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) ) );
			if ( filter_var( $value, FILTER_VALIDATE_IP ) && ! self::ip_in_list( $value, $trusted ) ) {
				return $value;
			}
			return $remote;
		}

		return $remote;
	}

	/**
	 * Current user agent.
	 *
	 * @return string
	 */
	public static function user_agent() {
		if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return '';
		}
		return sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );
	}

	/**
	 * Stable, privacy-friendly request fingerprint.
	 *
	 * @return string
	 */
	public static function fingerprint() {
		$parts = array(
			self::ip(),
			self::user_agent(),
			isset( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) : '',
		);

		return hash( 'sha256', implode( '|', $parts ) );
	}

	/**
	 * Check whether an IP matches any CIDR/plain entry in a list.
	 *
	 * @param string $ip    IP address.
	 * @param array  $list  List of IPs or CIDR ranges.
	 * @return bool
	 */
	private static function ip_in_list( $ip, $list ) {
		foreach ( $list as $entry ) {
			$entry = trim( $entry );
			if ( '' === $entry ) {
				continue;
			}

			if ( false === strpos( $entry, '/' ) ) {
				if ( $ip === $entry ) {
					return true;
				}
				continue;
			}

			if ( self::cidr_match( $ip, $entry ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * CIDR matcher for IPv4 and IPv6.
	 *
	 * @param string $ip   IP address.
	 * @param string $cidr CIDR range.
	 * @return bool
	 */
	private static function cidr_match( $ip, $cidr ) {
		list( $subnet, $bits ) = array_pad( explode( '/', $cidr, 2 ), 2, '' );

		if ( ! preg_match( '/^\d{1,3}$/', $bits ) ) {
			return false;
		}

		$bits = (int) $bits;

		$ip_bin     = @inet_pton( $ip );
		$subnet_bin = @inet_pton( $subnet );

		if ( false === $ip_bin || false === $subnet_bin || strlen( $ip_bin ) !== strlen( $subnet_bin ) ) {
			return false;
		}

		$max = strlen( $ip_bin ) * 8;
		if ( $bits < 0 || $bits > $max ) {
			return false;
		}

		$bytes = intdiv( $bits, 8 );
		$rest  = $bits % 8;

		if ( $bytes > 0 && substr( $ip_bin, 0, $bytes ) !== substr( $subnet_bin, 0, $bytes ) ) {
			return false;
		}

		if ( 0 === $rest ) {
			return true;
		}

		$mask = chr( 0xFF << ( 8 - $rest ) & 0xFF );
		return ( $ip_bin[ $bytes ] & $mask ) === ( $subnet_bin[ $bytes ] & $mask );
	}
}
