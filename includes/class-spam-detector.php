<?php
/**
 * BotBlocker AntiSpam - Detection engine.
 *
 * Layer 0: allowlist / blocklist.
 * Layer 1: honeypot.
 * Layer 2: signed JS token and timing token.
 * Layer 3: local proof-of-work.
 * Layer 4: heuristic content analysis with Unicode normalisation.
 * Layer 5: duplicate content, disposable email and optional user DNSBL.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotBlocker_SpamDetector {

	/**
	 * Hard cap on analysed content. Prevents CPU/memory abuse by large payloads
	 * and bounds regex work on attacker-controlled input.
	 */
	const MAX_CONTENT_LENGTH = 10000;

	private static $instance = null;
	private $settings;
	private $token;
	private $classifier;

	/**
	 * Built-in shortener list. Never used as a DNSBL; only URL inspection.
	 *
	 * @var array
	 */
	private $shorteners = array(
		'bit.ly', 'tinyurl.com', 't.co', 'goo.gl', 'ow.ly', 'buff.ly', 'is.gd',
		'rb.gy', 'cutt.ly', 'short.link', 'tiny.cc', 'lnkd.in', 'rebrand.ly',
	);

	/**
	 * Conservative disposable email list. Local only, no external API.
	 *
	 * @var array
	 */
	private $disposable_domains = array(
		'mailinator.com', 'guerrillamail.com', '10minutemail.com', 'tempmail.com',
		'temp-mail.org', 'throwawaymail.com', 'yopmail.com', 'getnada.com',
		'dispostable.com', 'sharklasers.com', 'trashmail.com', 'maildrop.cc',
		'fakeinbox.com', 'spamgourmet.com', 'mytemp.email', 'emailondeck.com',
	);

	/**
	 * Singleton.
	 *
	 * @return BotBlocker_SpamDetector
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->settings   = BotBlocker_Settings::instance();
		$this->token      = BotBlocker_Token::instance();
		$this->classifier = BotBlocker_Classifier::instance();
	}

	/**
	 * Run the local detection pipeline.
	 *
	 * @param array $data Submission data.
	 * @return array
	 */
	public function analyze( $data ) {
		$defaults = array(
			'content'            => '',
			'author_name'        => '',
			'author_email'       => '',
			'url'                => '',
			'form_type'          => 'comment',
			'form_id'            => '',
			'honeypot_value'     => '',
			'js_token'           => '',
			'start_time'         => 0,
			'submit_time'        => 0,
			'ip_address'         => '',
			'user_agent'         => '',
			'fingerprint'        => '',
			'challenge'          => '',
			'challenge_solution' => '',
			'accept_language'    => '',
			'referer'            => '',
			'token_expected'     => false,
		);

		$data = wp_parse_args( $data, $defaults );

		// Bound every downstream pass (normalisation, regex, repeat scan).
		if ( mb_strlen( (string) $data['content'] ) > self::MAX_CONTENT_LENGTH ) {
			$data['content'] = mb_substr( (string) $data['content'], 0, self::MAX_CONTENT_LENGTH );
		}

		$normalized = $this->normalize( $data['content'] );
		$links      = preg_match_all( '/https?:\/\/[^\s]{1,2048}/i', $normalized );

		$result = array(
			'is_spam'          => false,
			'spam_score'       => 0.0,
			'reasons'          => array(),
			'detection_method' => 'local',
			'request_id'       => wp_generate_uuid4(),
			'links_count'      => (int) $links,
			'content_length'   => mb_strlen( $data['content'] ),
			'hard_block'       => false,
			'hard_reason'      => '',
			'confidence'       => 1.0,
		);

		if ( ! $this->settings->get( 'enabled' ) ) {
			return $result;
		}

		if ( $this->is_allowlisted( $data, $normalized ) ) {
			$result['detection_method'] = 'allowlist';
			$result['reasons'][]        = 'allowlisted';
			return $result;
		}

		if ( $this->is_blocklisted( $data, $normalized ) ) {
			return $this->hard_block( $result, 'blocklisted', 'blocklist' );
		}

		// Honeypot: hard block, no further work.
		if ( $this->settings->get( 'honeypot_enabled' ) && ! empty( $data['honeypot_value'] ) ) {
			return $this->hard_block( $result, 'honeypot_triggered', 'honeypot' );
		}

		// Require signed token: a form we render must return a valid signed
		// form token. Trackbacks, XML-RPC and API calls never get one.
		if ( $this->settings->get( 'token_required' ) && ! empty( $data['token_expected'] ) && (int) $data['start_time'] <= 0 ) {
			return $this->hard_block( $result, 'missing_signed_token', 'token' );
		}

		$score   = 0;
		$reasons = array();

		// Signed JS token.
		if ( $this->settings->get( 'js_check_enabled' ) ) {
			$js_token = (string) $data['js_token'];

			if ( '' !== $js_token && ! $this->token->validate_js_token( $js_token, $data['form_id'] ? $data['form_id'] : $data['form_type'], $data['ip_address'] ) ) {
				$score += 0.4;
				$reasons[] = 'invalid_js_token';
			}
		}

		// Timing token.
		if ( $this->settings->get( 'timing_enabled' ) ) {
			$timing = $this->check_timing( (int) $data['start_time'], (int) $data['submit_time'] );
			$score += $timing['score'];
			if ( ! empty( $timing['reason'] ) ) {
				$reasons[] = $timing['reason'];
			}
		}

		// Local proof-of-work.
		if ( $this->settings->get( 'challenge_enabled' ) ) {
			$challenge = (string) $data['challenge'];
			$solution  = (string) $data['challenge_solution'];

			if ( '' === $challenge || '' === $solution ) {
				$score += 0.2;
				$reasons[] = 'no_challenge_solution';
			} elseif ( ! $this->token->validate_challenge( $challenge, $solution, $data['form_id'] ? $data['form_id'] : $data['form_type'], $data['ip_address'] ) ) {
				$score += 0.6;
				$reasons[] = 'invalid_challenge';
			}
		}

		// Heuristics.
		if ( $this->settings->get( 'heuristic_enabled' ) ) {
			$heuristic = $this->check_heuristic( $data, $normalized );
			$score    += $heuristic['score'];
			$reasons   = array_merge( $reasons, $heuristic['reasons'] );
			$result['links_count']    = $heuristic['links_count'];
			$result['content_length'] = $heuristic['content_length'];
		}

		// Author/email signals.
		$author = $this->check_author_signals( $data, $normalized );
		$score += $author['score'];
		$reasons = array_merge( $reasons, $author['reasons'] );

		// Local classifier, trained on reviewed logs. Bounded and additive.
		if ( $this->settings->get( 'classifier_enabled' ) ) {
			$probability = $this->classifier->score( $data['content'] );
			if ( null !== $probability ) {
				$result['classifier_score'] = round( (float) $probability, 4 );
				if ( $probability >= 0.75 ) {
					$score += min( 0.35, ( ( $probability - 0.75 ) / 0.25 ) * 0.35 );
					$reasons[] = 'classifier_spam';
				}
			}
		}

		// Duplicate content.
		if ( $this->settings->get( 'duplicate_content_enabled' ) ) {
			$duplicate = $this->check_duplicate( $data, $normalized );
			if ( $duplicate['duplicate'] ) {
				$result['reasons'] = array( 'duplicate_content' );
				$result['spam_score'] = 1.0;
				$result['is_spam'] = true;
				$result['detection_method'] = 'duplicate';
				$result['hard_block'] = true;
				$result['hard_reason'] = 'duplicate_content';
				return $result;
			}
		}

		// Optional user-provided DNSBL. Empty zones = feature disabled.
		$dnsbl_zone = $this->check_dnsbl( $data['ip_address'] );
		if ( '' !== $dnsbl_zone ) {
			return $this->hard_block( $result, 'dnsbl_listed', 'dnsbl' );
		}

		$score = max( 0.0, min( 1.0, $score ) );

		$result['spam_score'] = $score;
		$result['reasons']    = array_values( array_unique( $reasons ) );

		$threshold          = $this->settings->get_threshold( $data['form_type'] );
		$result['is_spam']  = $score >= $threshold;
		$result['detection_method'] = $result['is_spam'] ? 'heuristic' : 'local';

		return $result;
	}

	/**
	 * Mark a hard block result.
	 *
	 * @param array  $result Result.
	 * @param string $reason Reason code.
	 * @param string $method Detection method.
	 * @return array
	 */
	private function hard_block( $result, $reason, $method ) {
		$result['is_spam']          = true;
		$result['spam_score']       = 1.0;
		$result['reasons']          = array( $reason );
		$result['detection_method'] = $method;
		$result['hard_block']       = true;
		$result['hard_reason']      = $reason;
		return $result;
	}

	/**
	 * Check the allowlist.
	 *
	 * @param array  $data       Data.
	 * @param string $normalized Normalised content.
	 * @return bool
	 */
	private function is_allowlisted( $data, $normalized ) {
		// Keyword entries only match the author identity, never free text:
		// otherwise a spammer can include an allowlisted word and bypass every
		// layer. IP, email and domain entries keep their normal semantics.
		return $this->matches_list( $this->settings->get_lines( 'allowlist' ), $data, $normalized, false );
	}

	/**
	 * Check the blocklist.
	 *
	 * @param array  $data       Data.
	 * @param string $normalized Normalised content.
	 * @return bool
	 */
	private function is_blocklisted( $data, $normalized ) {
		return $this->matches_list( $this->settings->get_lines( 'blocklist' ), $data, $normalized );
	}

	/**
	 * Match an entry list against submission fields.
	 *
	 * Supported entries: IP, email, @domain, .domain, domain.tld, keyword.
	 *
	 * @param array  $entries    Entries.
	 * @param array  $data       Data.
	 * @param string $normalized Normalised content.
	 * @param bool   $match_content Whether plain keyword entries may match content.
	 * @return bool
	 */
	private function matches_list( $entries, $data, $normalized, $match_content = true ) {
		if ( empty( $entries ) ) {
			return false;
		}

		$ip      = strtolower( (string) $data['ip_address'] );
		$email   = strtolower( (string) $data['author_email'] );
		$url     = strtolower( (string) $data['url'] );
		$name    = strtolower( (string) $data['author_name'] );
		$text    = strtolower( $normalized );
		$domains = $match_content
			? $this->extract_domains( $text . ' ' . $url )
			: array_values( array_filter( array( $this->domain_of( $url ) ) ) );

		foreach ( $entries as $entry ) {
			$entry = strtolower( trim( $entry ) );
			if ( '' === $entry ) {
				continue;
			}

			if ( filter_var( $entry, FILTER_VALIDATE_IP ) ) {
				if ( $entry === $ip ) {
					return true;
				}
				continue;
			}

			if ( false !== strpos( $entry, '@' ) ) {
				// "@domain" covers the whole domain; a full address matches only itself.
				$matches = 0 === strpos( $entry, '@' )
					? substr( $email, -strlen( $entry ) ) === $entry
					: $email === $entry;
				if ( '' !== $email && $matches ) {
					return true;
				}
				continue;
			}

			if ( 0 === strpos( $entry, '.' ) ) {
				foreach ( $domains as $domain ) {
					if ( substr( $domain, -strlen( $entry ) ) === $entry ) {
						return true;
					}
				}
				continue;
			}

			if ( false !== strpos( $entry, '.' ) && false === strpos( $entry, ' ' ) ) {
				$host_entry = $this->bare_host( $entry );
				foreach ( $domains as $domain ) {
					if ( $domain === $host_entry || substr( $domain, -strlen( '.' . $host_entry ) ) === '.' . $host_entry ) {
						return true;
					}
				}
				if ( '' !== $email && substr( $email, -strlen( '@' . $entry ) ) === '@' . $entry ) {
					return true;
				}
				// Bare domains without a scheme: "spam.example" in body text.
				if ( preg_match( '/(^|[\s\/@.])' . preg_quote( $entry, '/' ) . '(?=$|[\s\/?#.,;:!])/i', $text ) ) {
					return true;
				}
				continue;
			}

			// A keyword is the whole author name; the blocklist also matches it as a whole word in the text.
			if ( '' !== $name && trim( $name ) === $entry ) {
				return true;
			}

			if ( $match_content && preg_match( '/(?<![\p{L}\p{N}_])' . preg_quote( $entry, '/' ) . '(?![\p{L}\p{N}_])/u', $text ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check timing token validity.
	 *
	 * @param int $start_time Token timestamp.
	 * @param int $submit_time Submit timestamp.
	 * @return array
	 */
	private function check_timing( $start_time, $submit_time ) {
		$result = array( 'score' => 0, 'reason' => '' );

		if ( $start_time <= 0 ) {
			return $result;
		}

		$threshold = max( 1.0, (float) $this->settings->get( 'timing_threshold', 2.0 ) );
		$elapsed   = $submit_time - $start_time;

		if ( $elapsed < 0 ) {
			$result['score']  = 0.4;
			$result['reason'] = 'negative_time';
		} elseif ( $elapsed < $threshold ) {
			// A single timing signal must never cross the 0.6 threshold by
			// itself: autofill and password managers submit in well under 2s.
			$result['score']  = min( 0.3, 0.3 * ( 1 - ( max( 0, $elapsed ) / $threshold ) ) );
			$result['reason'] = 'too_fast_submit';
		}

		return $result;
	}

	/**
	 * Heuristic content analysis.
	 *
	 * @param array  $data       Data.
	 * @param string $normalized Normalised content.
	 * @return array
	 */
	private function check_heuristic( $data, $normalized ) {
		$result = array( 'score' => 0, 'reasons' => array(), 'links_count' => 0, 'content_length' => 0 );
		$content = $normalized;

		if ( '' === trim( $content ) ) {
			$result['score']    = 0.1;
			$result['reasons'][] = 'empty_content';
			return $result;
		}

		$len         = mb_strlen( $content );
		$links_count = (int) preg_match_all( '/https?:\/\/[^\s]{1,2048}/i', $content );
		$letters     = (int) preg_match_all( '/[\p{L}]/u', $content );
		$cased       = (int) preg_match_all( '/[a-zA-Zа-яА-ЯёЁ]/u', $content );

		if ( $links_count > 3 ) {
			$result['score'] += min( 0.4, $links_count * 0.1 );
			$result['reasons'][] = 'excessive_links';
		}

		if ( $len > 0 && ( $links_count / $len ) > 0.05 ) {
			$result['score'] += 0.3;
			$result['reasons'][] = 'high_link_ratio';
		}

		if ( $len < 10 && $links_count > 0 ) {
			$result['score'] += 0.5;
			$result['reasons'][] = 'short_with_link';
		}

		// Capitalisation is only meaningful for cased scripts.
		if ( $len > 20 && $letters > 0 ) {
			$caps = (int) preg_match_all( '/\p{Lu}/u', $content );
			if ( $caps > 0 && ( $caps / $letters ) > 0.5 ) {
				$result['score'] += 0.3;
				$result['reasons'][] = 'excessive_caps';
			}
		}

		if ( $len > 30 ) {
			$chars = mb_str_split( $content );
			$unique = count( array_unique( $chars ) );
			$diversity = $unique / max( 1, $len );
			if ( $diversity < 0.15 ) {
				$result['score'] += 0.2;
				$result['reasons'][] = 'low_char_diversity';
			}
		}

		if ( $len > 30 ) {
			$repeats = $this->find_repeats( $content );
			if ( $repeats > 2 ) {
				$result['score'] += 0.25;
				$result['reasons'][] = 'repeated_content';
			}
		}

		// Vowel ratio only for Latin/Cyrillic text; CJK and Arabic are skipped.
		if ( $len > 15 && $cased > 0 && ( $cased / $len ) > 0.5 ) {
			$vowels = (int) preg_match_all( '/[aeiouаеёиоуыэюя]/iu', $content );
			if ( $vowels / $cased < 0.1 ) {
				$result['score'] += 0.2;
				$result['reasons'][] = 'possible_gibberish';
			}
		}

		if ( $len > 10 ) {
			$symbols = (int) preg_match_all( '/[^\p{L}\p{N}\s]/u', $content );
			if ( $symbols / $len > 0.4 ) {
				$result['score'] += 0.25;
				$result['reasons'][] = 'excessive_symbols';
			}
		}

		if ( $len > 10 && $this->has_mixed_script( $content ) ) {
			$result['score'] += 0.35;
			$result['reasons'][] = 'mixed_script';
		}

		$keywords = $this->spam_keywords();
		$hits     = 0;
		foreach ( $keywords as $keyword ) {
			$hits += (int) preg_match_all( '/' . preg_quote( $keyword, '/' ) . '/iu', $content );
		}
		if ( $hits >= 2 ) {
			$result['score'] += min( 0.4, $hits * 0.1 );
			$result['reasons'][] = 'spam_keywords';
		}

		$domains = $this->extract_domains( $content );
		if ( ! empty( array_intersect( $domains, $this->shorteners ) ) ) {
			$result['score'] += 0.25;
			$result['reasons'][] = 'url_shortener';
		}

		$custom_domains = $this->spam_domain_entries();
		if ( ! empty( $custom_domains ) && ! empty( array_intersect( $domains, $custom_domains ) ) ) {
			$result['score'] += 0.3;
			$result['reasons'][] = 'blocked_domain';
		}

		if ( count( array_unique( $domains ) ) >= 5 ) {
			$result['score'] += min( 0.2, ( count( array_unique( $domains ) ) - 4 ) * 0.1 );
			$result['reasons'][] = 'multiple_domains';
		}

		if ( $this->has_obfuscation( $data['content'] ) ) {
			$result['score'] += 0.25;
			$result['reasons'][] = 'obfuscated_content';
		}

		$result['content_length'] = mb_strlen( $data['content'] );
		$result['links_count']    = $links_count;

		return $result;
	}

	/**
	 * Author URL and email signals.
	 *
	 * @param array  $data       Data.
	 * @param string $normalized Normalised content.
	 * @return array
	 */
	private function check_author_signals( $data, $normalized ) {
		$result = array( 'score' => 0, 'reasons' => array() );
		$url    = (string) $data['url'];
		$email  = strtolower( (string) $data['author_email'] );
		$len    = mb_strlen( $normalized );
		$ua     = strtolower( (string) $data['user_agent'] );

		if ( '' === trim( $ua ) ) {
			$result['score'] += 0.25;
			$result['reasons'][] = 'missing_user_agent';
		} elseif ( preg_match( '/\b(curl|wget|python-requests|python|go-http|java\/|libwww|httpclient|bot\b|spider\b)/i', $ua ) ) {
			$result['score'] += 0.25;
			$result['reasons'][] = 'automation_user_agent';
		}

		if ( preg_match( '/mozilla/i', $ua ) && empty( $data['accept_language'] ) && empty( $data['referer'] ) && 'rest' !== $data['form_type'] ) {
			$result['score'] += 0.15;
			$result['reasons'][] = 'missing_client_headers';
		}

		if ( '' !== $url ) {
			$domain = $this->domain_of( $url );

			if ( $len < 50 ) {
				$result['score'] += 0.2;
				$result['reasons'][] = 'author_url_short_content';
			}

			if ( in_array( $domain, $this->shorteners, true ) ) {
				$result['score'] += 0.2;
				$result['reasons'][] = 'author_url_shortener';
			}

			$custom_domains = $this->spam_domain_entries();
			if ( in_array( $domain, $custom_domains, true ) ) {
				$result['score'] += 0.5;
				$result['reasons'][] = 'author_url_blocked_domain';
			}
		}

		if ( $this->settings->get( 'disposable_email_enabled' ) && '' !== $email && $this->is_disposable( $email ) ) {
			$result['score'] += 0.35;
			$result['reasons'][] = 'disposable_email';
		}

		return $result;
	}

	/**
	 * Track duplicate content per author/IP.
	 *
	 * @param array  $data       Data.
	 * @param string $normalized Normalised content.
	 * @return array
	 */
	private function check_duplicate( $data, $normalized ) {
		// Short acknowledgements ("Thanks!") are not a flood signal.
		if ( mb_strlen( trim( $normalized ) ) < 40 ) {
			return array( 'duplicate' => false );
		}

		$window    = max( 60, (int) $this->settings->get( 'duplicate_window', 3600 ) );
		$threshold = max( 2, (int) $this->settings->get( 'duplicate_threshold', 5 ) );
		$identity  = strtolower( trim( $data['author_email'] ) ) . '|' . $data['ip_address'];
		$key       = 'botblocker_dup_' . md5( mb_strtolower( trim( $normalized ) ) . '|' . $identity );
		$count     = (int) get_transient( $key ) + 1;

		set_transient( $key, $count, $window );

		return array( 'duplicate' => $count >= $threshold );
	}

	/**
	 * Query optional user-provided DNSBL zones. Empty zones disable the check.
	 *
	 * @param string $ip Client IP.
	 * @return string Matched zone or empty string.
	 */
	private function check_dnsbl( $ip ) {
		$zones = $this->settings->get_lines( 'dnsbl_zones' );

		if ( empty( $zones ) || ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			return '';
		}

		$reversed = implode( '.', array_reverse( explode( '.', $ip ) ) );
		$ttl      = max( 60, (int) $this->settings->get( 'dnsbl_cache_ttl', 3600 ) );

		foreach ( $zones as $zone ) {
			$zone = strtolower( trim( $zone ) );
			if ( '' === $zone || ! preg_match( '/^[a-z0-9.\-]+$/', $zone ) ) {
				continue;
			}

			$cache_key = 'botblocker_dnsbl_' . md5( $ip . '|' . $zone );
			$cached    = get_transient( $cache_key );
			if ( false !== $cached ) {
				if ( 'listed' === $cached ) {
					return $zone;
				}
				continue;
			}

			$query  = $reversed . '.' . $zone;
			$lookup = apply_filters( 'botblocker_dnsbl_lookup', null, $query, $ip, $zone );

			if ( null === $lookup ) {
				$lookup = gethostbyname( $query );
			}

			$listed = ( is_string( $lookup ) && $lookup !== $query && 0 === strpos( $lookup, '127.' ) );

			// Fail open: DNS errors never block a comment.
			set_transient( $cache_key, $listed ? 'listed' : 'clean', $ttl );

			if ( $listed ) {
				return $zone;
			}
		}

		return '';
	}

	/**
	 * Built-in plus user-defined spam keywords.
	 *
	 * @return array
	 */
	private function spam_keywords() {
		$built_in = array(
			'cheap', 'discount', 'winner', 'lottery', 'click here', 'free money',
			'free trial', 'viagra', 'cialis', 'casino', 'poker', 'gambling',
			'payday loan', 'forex', 'earn money', 'buy now',
			'купить', 'дешево', 'дешева', 'скидка', 'скидки', 'бесплатно',
			'казино', 'заработок', 'заработать', 'займ',
		);

		return array_merge( $built_in, $this->settings->get_lines( 'spam_keywords' ) );
	}

	/**
	 * Normalise Unicode/obfuscated content.
	 *
	 * @param string $content Raw content.
	 * @return string
	 */
	private function normalize( $content ) {
		$content = (string) $content;

		if ( class_exists( 'Normalizer' ) ) {
			$normalized = \Normalizer::normalize( html_entity_decode( $content, ENT_QUOTES, 'UTF-8' ), \Normalizer::FORM_KC );
			if ( false !== $normalized ) {
				$content = $normalized;
			}
		}

		// Zero-width and bidi control characters.
		$content = preg_replace( '/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}-\x{2064}\x{FEFF}]/u', '', $content );

		$content = preg_replace( '/hxxps?/i', 'http', $content );
		$content = preg_replace( '/\s*[\[\(\{]\s*(?:dot|точка)\s*[\]\)\}]\s*/iu', '.', $content );
		$content = preg_replace( '/\s+dot\s+/i', '.', $content );
		$content = preg_replace( '/\s+точка\s+/iu', '.', $content );

		// Decode long base64 fragments that turn into printable text. The
		// quantifier is bounded to keep the regex linear on large payloads.
		$content = preg_replace_callback(
			'/(?=[A-Za-z0-9+\/]{0,2048}\d)[A-Za-z0-9+\/]{24,512}={0,2}/',
			function ( $matches ) {
				$decoded = base64_decode( $matches[0], true );
				if ( false === $decoded || strlen( $decoded ) < 12 ) {
					return $matches[0];
				}
				if ( preg_match( '/^[\x20-\x7E\x{0400}-\x{04FF}\s]+$/u', $decoded ) ) {
					return $decoded;
				}
				return $matches[0];
			},
			$content
		);

		return $content;
	}

	/**
	 * Detect obvious obfuscation in the raw content.
	 *
	 * @param string $content Raw content.
	 * @return bool
	 */
	private function has_obfuscation( $content ) {
		return (bool) preg_match(
			'/(?:hxxp|[\[\(\{]\s*(?:dot|точка)\s*[\]\)\}]|\x{200B}|\x{FEFF}|(?=[A-Za-z0-9+\/]{0,2048}\d)[A-Za-z0-9+\/]{40,512}={0,2})/iu',
			(string) mb_substr( $content, 0, self::MAX_CONTENT_LENGTH )
		);
	}

	/**
	 * Detect Latin words that contain Cyrillic/Greek lookalikes ("pаypal").
	 *
	 * @param string $text Text.
	 * @return bool
	 */
	private function has_mixed_script( $text ) {
		return (bool) preg_match(
			'/(?:[\p{Latin}][\p{Cyrillic}\p{Greek}]|[\p{Cyrillic}\p{Greek}][\p{Latin}])/u',
			$text
		);
	}

	/**
	 * Find repeated multi-byte chunks.
	 *
	 * @param string $text Text.
	 * @return int
	 */
	private function find_repeats( $text ) {
		$repeats = 0;
		$length  = mb_strlen( $text );
		$seen    = array();

		for ( $i = 0; $i + 15 <= $length; $i += 15 ) {
			$chunk = trim( mb_substr( $text, $i, 15 ) );
			if ( mb_strlen( $chunk ) < 5 ) {
				continue;
			}
			if ( isset( $seen[ $chunk ] ) ) {
				$repeats++;
			} else {
				$seen[ $chunk ] = true;
			}
		}

		return $repeats;
	}

	/**
	 * Extract unique domains from text.
	 *
	 * @param string $text Text.
	 * @return array
	 */
	private function extract_domains( $text ) {
		preg_match_all( '/https?:\/\/([^\/\s?#]+)/i', $text, $matches );
		$domains = array();
		if ( ! empty( $matches[1] ) ) {
			foreach ( $matches[1] as $domain ) {
				$domain = $this->bare_host( $domain );
				if ( '' !== $domain ) {
					$domains[] = $domain;
				}
			}
		}
		return array_values( array_unique( $domains ) );
	}

	/**
	 * Extract the host from a URL.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private function domain_of( $url ) {
		$parsed = wp_parse_url( $url );
		return isset( $parsed['host'] ) ? $this->bare_host( $parsed['host'] ) : '';
	}

	/**
	 * Host as list entries name it: lowercase, no login, port or "www.".
	 *
	 * @param string $host Host, possibly with "user@" and ":port".
	 * @return string
	 */
	private function bare_host( $host ) {
		$host = strtolower( (string) $host );
		$at   = strrpos( $host, '@' );
		if ( false !== $at ) {
			$host = substr( $host, $at + 1 );
		}
		$host = preg_replace( '/:\d*$/', '', $host );
		$host = trim( $host, '. ' );
		return 0 === strpos( $host, 'www.' ) ? substr( $host, 4 ) : $host;
	}

	/**
	 * Spam domain entries in the same form as extracted hosts.
	 *
	 * @return array
	 */
	private function spam_domain_entries() {
		return array_values( array_filter( array_map( array( $this, 'bare_host' ), $this->settings->get_lines( 'spam_domains' ) ) ) );
	}

	/**
	 * Check disposable email domain.
	 *
	 * @param string $email Email.
	 * @return bool
	 */
	private function is_disposable( $email ) {
		if ( false === strpos( $email, '@' ) ) {
			return false;
		}

		$domain = substr( $email, strrpos( $email, '@' ) + 1 );
		$list   = apply_filters( 'botblocker_disposable_domains', $this->disposable_domains );

		return in_array( $domain, $list, true );
	}
}
