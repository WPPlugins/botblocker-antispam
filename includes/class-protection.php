<?php
/**
 * BotBlocker AntiSpam - Protection layer.
 *
 * Hooks into WordPress comments, registration, REST, XML-RPC, trackbacks and
 * popular form plugins. All decisions flow through a single analysis pipeline.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotBlocker_Protection {

	private static $instance = null;
	private $settings;
	private $detector;
	private $ai_client;
	private $logger;
	private $token;
	private $rate_limiter;

	private $comment_fields_rendered = false;
	private $force_spam_comment      = false;
	private $force_hold_comment      = false;
	private $mark_hold_comment       = false;
	private $discard_comment         = false;

	/**
	 * Singleton.
	 *
	 * @return BotBlocker_Protection
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->settings     = BotBlocker_Settings::instance();
		$this->detector     = BotBlocker_SpamDetector::instance();
		$this->ai_client    = BotBlocker_AI_Client::instance();
		$this->logger       = BotBlocker_Logger::instance();
		$this->token        = BotBlocker_Token::instance();
		$this->rate_limiter = BotBlocker_RateLimiter::instance();

		$this->register_hooks();
	}

	/**
	 * Register hooks according to settings.
	 */
	private function register_hooks() {
		if ( $this->settings->get( 'protect_comments' ) ) {
			add_action( 'pre_comment_on_post', array( $this, 'protect_comment' ), 1 );
			add_action( 'comment_form_after_fields', array( $this, 'render_comment_fields' ) );
			add_action( 'comment_form', array( $this, 'render_comment_fields_fallback' ) );
		}

		// Cleans up blocked comments and checks saved trackbacks and pingbacks.
		if ( $this->settings->get( 'protect_comments' ) || $this->settings->get( 'protect_trackback' ) ) {
			add_action( 'wp_insert_comment', array( $this, 'inspect_inserted_comment' ), 10, 2 );
		}

		if ( $this->settings->get( 'protect_comments' ) || $this->settings->get( 'protect_rest' ) || $this->settings->get( 'protect_xmlrpc' ) || $this->settings->get( 'protect_trackback' ) ) {
			add_filter( 'pre_comment_approved', array( $this, 'filter_comment_approved' ), 999, 2 );
		}

		if ( $this->settings->get( 'protect_registration' ) ) {
			add_action( 'register_form', array( $this, 'render_registration_fields' ) );
			add_action( 'register_post', array( $this, 'protect_registration' ), 1, 3 );
		}

		if ( $this->settings->get( 'protect_cf7' ) ) {
			add_filter( 'wpcf7_spam', array( $this, 'protect_cf7' ), 10, 1 );
			add_filter( 'wpcf7_form_elements', array( $this, 'add_cf7_form_elements' ) );
			add_filter( 'wpcf7_form_hidden_fields', array( $this, 'add_cf7_hidden_fields' ) );
		}

		if ( $this->settings->get( 'protect_wpforms' ) ) {
			add_action( 'wpforms_process', array( $this, 'protect_wpforms' ), 10, 3 );
		}

		if ( $this->settings->get( 'protect_rest' ) ) {
			add_filter( 'rest_pre_insert_comment', array( $this, 'protect_rest_comment' ), 10, 2 );
		}

		if ( $this->settings->get( 'protect_xmlrpc' ) ) {
			add_action( 'xmlrpc_call', array( $this, 'protect_xmlrpc' ), 10, 3 );
		}

		if ( $this->settings->get( 'protect_trackback' ) ) {
			add_action( 'pre_trackback_post', array( $this, 'protect_trackback' ), 10, 1 );
		}

		if ( $this->settings->get( 'custom_form_enabled' ) ) {
			add_filter( 'botblocker_custom_form', array( $this, 'filter_custom_form' ), 10, 2 );
		}

		add_action( 'wp_ajax_nopriv_botblocker_generate_token', array( $this, 'ajax_generate_token' ) );
		add_action( 'wp_ajax_botblocker_generate_token', array( $this, 'ajax_generate_token' ) );

		// External form adapters.
		$integrations = new BotBlocker_Integrations( $this );
		$integrations->register();
	}

	/**
	 * Issue a JS token, timing token and proof-of-work challenge.
	 */
	public function ajax_generate_token() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Public token issuance is rate-limited and precedes form submission.
		$form = isset( $_POST['form'] ) ? sanitize_key( wp_unslash( $_POST['form'] ) ) : 'comment';
		$form = $form ? $form : 'comment';
		$ip   = BotBlocker_Request::ip();

		// Bound token minting per IP so the endpoint cannot be used as a
		// transient-write amplifier.
		if ( ! $this->rate_limiter->allow( 'token', $ip, 60, 60 ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Too many requests. Please try again later.', 'botblocker-antispam' ) ),
				429
			);
			return;
		}

		// Reuse one bundle per IP/form for a short window: pages usually carry
		// several forms and reloads should not multiply stored tokens.
		$cache_key = 'botblocker_tok_bundle_' . md5( $ip . '|' . $form );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) && ! empty( $cached['token'] ) ) {
			wp_send_json_success( $cached );
			return;
		}

		$data = array(
			'token'       => $this->token->issue_js_token( $form, $ip ),
			'form_token'  => $this->token->issue_form_token( $form ),
			'challenge'   => '',
			'solution_hint' => '',
			'difficulty'  => 0,
			'form'        => $form,
		);

		if ( $this->settings->get( 'challenge_enabled' ) ) {
			$difficulty         = max( 1, min( 5, (int) $this->settings->get( 'challenge_difficulty', 3 ) ) );
			$data['challenge']  = $this->token->issue_challenge( $form, $ip, $difficulty );
			$data['difficulty'] = $difficulty;
		}

		set_transient( $cache_key, $data, 30 );

		wp_send_json_success( $data );
	}

	/**
	 * Render comment form fields inside the form.
	 *
	 * @param int $post_id Post id.
	 */
	public function render_comment_fields( $post_id = 0 ) {
		if ( $this->comment_fields_rendered ) {
			return;
		}
		$this->comment_fields_rendered = true;
		$this->render_form_fields( 'comment' );
	}

	/**
	 * Fallback for themes that do not fire comment_form_after_fields.
	 *
	 * @param int $post_id Post id.
	 */
	public function render_comment_fields_fallback( $post_id = 0 ) {
		if ( $this->comment_fields_rendered ) {
			return;
		}
		$this->comment_fields_rendered = true;
		$this->render_form_fields( 'comment' );
	}

	/**
	 * Render registration fields inside the form.
	 */
	public function render_registration_fields() {
		$this->render_form_fields( 'registration' );
	}

	/**
	 * HTML for honeypot and signed token fields.
	 *
	 * @param string $form Form type.
	 * @return string
	 */
	public function get_form_fields_html( $form = 'comment' ) {
		ob_start();
		$this->render_form_fields( $form );
		return ob_get_clean();
	}

	/**
	 * Print the honeypot and signed token fields.
	 *
	 * @param string $form Form type.
	 */
	public function render_form_fields( $form = 'comment' ) {
		if ( $this->settings->get( 'honeypot_enabled' ) ) {
			$name = $this->honeypot_name();
			echo '<div class="bb-form-extra" aria-hidden="true" style="position:absolute;left:-9999px;top:0;width:1px;height:1px;overflow:hidden;">';
			printf( '<label for="%s">%s</label>', esc_attr( $name ), esc_html__( 'Leave this field empty', 'botblocker-antispam' ) );
			printf( '<input type="text" id="%s" name="%s" value="" tabindex="-1" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore="true" />', esc_attr( $name ), esc_attr( $name ) );
			echo '</div>';
		}

		printf( '<input type="hidden" name="bb_form_type" value="%s" />', esc_attr( $form ) );
		printf( '<input type="hidden" name="bb_form_token" value="%s" />', esc_attr( $this->token->issue_form_token( $form ) ) );
		echo '<input type="hidden" name="bb_js_token" class="bb-js-token" value="" />';
		echo '<input type="hidden" name="bb_start_time" class="bb-start-time" value="" />';
		echo '<input type="hidden" name="bb_challenge" class="bb-challenge" value="" />';
		echo '<input type="hidden" name="bb_challenge_solution" class="bb-challenge-solution" value="" />';
	}

	/**
	 * Render honeypot fields (public API).
	 */
	public function render_honeypot_fields() {
		$this->render_form_fields( 'comment' );
	}

	/**
	 * Render JS challenge fields (public API).
	 */
	public function render_js_challenge() {
		$this->render_form_fields( 'comment' );
	}

	/**
	 * Honeypot field name (public for the client-side injector).
	 *
	 * @return string
	 */
	public function get_honeypot_name() {
		return $this->honeypot_name();
	}

	/**
	 * Honeypot field name, derived from the site salt.
	 *
	 * @return string
	 */
	private function honeypot_name() {
		static $name = null;
		if ( null === $name ) {
			$salt = function_exists( 'wp_salt' ) ? wp_salt( 'nonce' ) : 'botblocker';
			$name = 'bb_' . substr( hash_hmac( 'sha256', 'honeypot', $salt ), 0, 10 );
		}
		return $name;
	}

	/**
	 * Add real offscreen honeypot fields to CF7 forms.
	 *
	 * @param string $html Form HTML.
	 * @return string
	 */
	public function add_cf7_form_elements( $html ) {
		if ( ! $this->settings->get( 'honeypot_enabled' ) ) {
			return $html;
		}
		$name = $this->honeypot_name();
		$field  = '<div class="bb-form-extra" aria-hidden="true" style="position:absolute;left:-9999px;top:0;width:1px;height:1px;overflow:hidden;">';
		$field .= '<label for="' . esc_attr( $name ) . '">' . esc_html__( 'Leave this field empty', 'botblocker-antispam' ) . '</label>';
		$field .= '<input type="text" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="" tabindex="-1" autocomplete="off" data-lpignore="true" data-1p-ignore="true" />';
		$field .= '</div>';

		return $html . $field;
	}

	/**
	 * Add CF7 hidden token fields (tokens only, never honeypot).
	 *
	 * @param array $hidden_fields Hidden fields.
	 * @return array
	 */
	public function add_cf7_hidden_fields( $hidden_fields ) {
		$hidden_fields['bb_form_type']          = 'cf7';
		$hidden_fields['bb_js_token']           = '';
		$hidden_fields['bb_form_token']         = $this->token->issue_form_token( 'cf7' );
		$hidden_fields['bb_start_time']         = '';
		$hidden_fields['bb_challenge']          = '';
		$hidden_fields['bb_challenge_solution'] = '';
		return $hidden_fields;
	}

	/**
	 * Protect WordPress comments.
	 *
	 * @param int $comment_post_id Post id.
	 * @return int
	 */
	public function protect_comment( $comment_post_id ) {
		$data = $this->get_submission_data( 'comment' );

		$analysis = $this->run_analysis( $data );

		if ( ! empty( $analysis['block'] ) ) {
			$this->force_spam_comment = true;
			$this->discard_comment    = 'discard' === ( isset( $analysis['action'] ) ? $analysis['action'] : '' );
		} elseif ( ! empty( $analysis['held'] ) ) {
			$this->force_hold_comment = true;
			$this->mark_hold_comment  = true;
		}

		return $comment_post_id;
	}

	/**
	 * Force a comment to spam for the current submission only.
	 *
	 * @param string|int $approved    Approval status.
	 * @param array      $commentdata Comment data.
	 * @return string|int
	 */
	public function filter_comment_approved( $approved, $commentdata = array() ) {
		if ( $this->force_spam_comment ) {
			$this->force_spam_comment = false;
			return 'spam';
		}
		if ( $this->force_hold_comment ) {
			$this->force_hold_comment = false;
			return 0;
		}
		return $approved;
	}

	/**
	 * Delete discarded comments / inspect trackbacks after insertion.
	 *
	 * @param int        $id      Comment id.
	 * @param \WP_Comment $comment Comment object.
	 */
	public function inspect_inserted_comment( $id, $comment = null ) {
		// Clear a hold flag that never reached pre_comment_approved.
		$this->force_hold_comment = false;

		if ( $this->mark_hold_comment ) {
			$this->mark_hold_comment = false;
			if ( function_exists( 'add_comment_meta' ) ) {
				add_comment_meta( $id, '_botblocker_held', 1, true );
			}
		}

		if ( $this->discard_comment ) {
			$this->discard_comment = false;
			wp_delete_comment( $id, true );
			return;
		}

		if ( ! is_object( $comment ) ) {
			return;
		}

		$type = $comment->comment_type;
		if ( ! in_array( $type, array( 'trackback', 'pingback' ), true ) || ! $this->settings->get( 'protect_trackback' ) ) {
			return;
		}

		$data = array(
			'content'       => $comment->comment_content,
			'author_name'   => $comment->comment_author,
			'author_email'  => $comment->comment_author_email,
			'url'           => $comment->comment_author_url,
			'form_type'     => 'trackback',
			'ip_address'    => BotBlocker_Request::ip(),
			'user_agent'    => BotBlocker_Request::user_agent(),
			'submit_time'   => time(),
		);

		$analysis = $this->run_analysis( $data );

		if ( ! empty( $analysis['is_spam'] ) && function_exists( 'wp_set_comment_status' ) ) {
			wp_set_comment_status( $id, 'spam' );
		}
	}

	/**
	 * Protect registration.
	 *
	 * @param string    $sanitized_user_login Login.
	 * @param string    $user_email           Email.
	 * @param \WP_Error $errors               Errors.
	 * @return string
	 */
	public function protect_registration( $sanitized_user_login, $user_email = '', $errors = null ) {
		$data = $this->get_submission_data( 'registration' );
		$data['content']      = $sanitized_user_login;
		$data['author_name']  = $sanitized_user_login;
		$data['author_email'] = $user_email;

		$analysis = $this->run_analysis( $data );

		if ( ! empty( $analysis['is_spam'] ) && $errors instanceof \WP_Error ) {
			$errors->add(
				'botblocker_spam',
				esc_html__( 'Registration could not be completed. Please try again later.', 'botblocker-antispam' )
			);
		}

		return $sanitized_user_login;
	}

	/**
	 * Protect Contact Form 7.
	 *
	 * @param bool $spam Current spam state.
	 * @return bool
	 */
	public function protect_cf7( $spam ) {
		if ( $spam ) {
			return $spam;
		}

		$data = $this->get_submission_data( 'cf7' );

		if ( class_exists( 'WPCF7_Submission' ) ) {
			$submission = \WPCF7_Submission::get_instance();
			if ( $submission ) {
				$posted = $submission->get_posted_data();
				$data['content'] = $this->extract_content_from_cf7( $posted );
				$email = $this->find_email( $posted );
				if ( '' !== $email ) {
					$data['author_email'] = $email;
				}
				$data['author_name']  = isset( $posted['your-name'] ) && is_string( $posted['your-name'] ) ? sanitize_text_field( $posted['your-name'] ) : $data['author_name'];
			}
		}

		$analysis = $this->run_analysis( $data );

		return ! empty( $analysis['is_spam'] ) ? true : $spam;
	}

	/**
	 * Protect WPForms.
	 *
	 * @param array $fields    Fields.
	 * @param array $entry     Entry.
	 * @param array $form_data Form data.
	 */
	public function protect_wpforms( $fields, $entry, $form_data ) {
		if ( empty( $form_data['id'] ) ) {
			return;
		}

		$data = $this->get_submission_data( 'wpforms' );
		$data['content'] = $this->extract_content_from_wpforms( $fields );
		$email = $this->find_email( $fields );
		if ( '' !== $email ) {
			$data['author_email'] = $email;
		}

		$analysis = $this->run_analysis( $data );

		if ( ! empty( $analysis['is_spam'] ) ) {
			if ( function_exists( 'wpforms' ) ) {
				$process = wpforms()->get( 'process' );
				if ( $process && isset( $process->errors ) ) {
					$process->errors[ (int) $form_data['id'] ]['header'] = esc_html__( 'Submission could not be processed.', 'botblocker-antispam' );
				}
			}
		}
	}

	/**
	 * Protect REST comment creation.
	 *
	 * @param array            $prepared Prepared comment.
	 * @param \WP_REST_Request $request  Request.
	 * @return array|\WP_Error
	 */
	public function protect_rest_comment( $prepared, $request = null ) {
		$params = $request && method_exists( $request, 'get_params' ) ? $request->get_params() : array();
		$data   = array(
			'content'      => isset( $params['content'] ) ? wp_kses_post( $params['content'] ) : '',
			'author_name'  => isset( $params['author_name'] ) ? sanitize_text_field( $params['author_name'] ) : '',
			'author_email' => isset( $params['author_email'] ) ? sanitize_email( $params['author_email'] ) : '',
			'url'          => isset( $params['author_url'] ) ? esc_url_raw( $params['author_url'] ) : '',
			'form_type'    => 'comment',
			'js_token'     => isset( $params['bb_js_token'] ) ? sanitize_text_field( $params['bb_js_token'] ) : '',
			'token_expected' => false,
			'ip_address'   => BotBlocker_Request::ip(),
			'user_agent'   => BotBlocker_Request::user_agent(),
			'submit_time'  => time(),
		);

		$data = array_merge( $this->get_submission_data( 'comment' ), $data );

		$analysis = $this->run_analysis( $data );

		if ( ! empty( $analysis['block'] ) ) {
			if ( is_array( $prepared ) ) {
				$prepared['comment_approved'] = 'spam';
			}
		} elseif ( ! empty( $analysis['held'] ) ) {
			if ( is_array( $prepared ) ) {
				$prepared['comment_approved'] = 0;
			}
		}

		return $prepared;
	}

	/**
	 * Protect XML-RPC comments.
	 *
	 * @param string      $method XML-RPC method.
	 * @param array       $args   Arguments.
	 * @param object|null $server XML-RPC server that fired the call (WordPress 5.7+).
	 */
	public function protect_xmlrpc( $method, $args = array(), $server = null ) {
		if ( 'wp.newComment' !== $method ) {
			return;
		}

		// WordPress `wp.newComment` takes [blog_id, username, password, post_id, comment_struct].
		// Accept index 4 (real contract) and fall back to index 3 for callers that
		// pass the struct directly.
		$comment = array();
		if ( isset( $args[4] ) && is_array( $args[4] ) ) {
			$comment = $args[4];
		} elseif ( isset( $args[3] ) && is_array( $args[3] ) ) {
			$comment = $args[3];
		}

		$data    = array(
			'content'      => isset( $comment['content'] ) ? wp_kses_post( $comment['content'] ) : '',
			'author_name'  => isset( $comment['author'] ) ? sanitize_text_field( $comment['author'] ) : '',
			'author_email' => isset( $comment['author_email'] ) ? sanitize_email( $comment['author_email'] ) : '',
			'url'          => isset( $comment['author_url'] ) ? esc_url_raw( $comment['author_url'] ) : '',
			'form_type'    => 'comment',
			'ip_address'   => BotBlocker_Request::ip(),
			'user_agent'   => BotBlocker_Request::user_agent(),
			'submit_time'  => time(),
		);

		$analysis = $this->run_analysis( $data );

		if ( ! empty( $analysis['held'] ) ) {
			$this->force_hold_comment = true;
			$this->mark_hold_comment  = true;
			return;
		}

		if ( ! empty( $analysis['block'] ) ) {
			$message = __( 'Comment could not be posted.', 'botblocker-antispam' );
			if ( ! is_object( $server ) && isset( $GLOBALS['wp_xmlrpc_server'] ) ) {
				$server = $GLOBALS['wp_xmlrpc_server'];
			}
			// IXR_Error is not Throwable; the server sends the fault and exits.
			if ( is_object( $server ) && method_exists( $server, 'error' ) && class_exists( '\IXR_Error' ) ) {
				$server->error( new \IXR_Error( 403, $message ) );
				return;
			}
			// @codeCoverageIgnoreStart
			if ( function_exists( 'wp_die' ) ) {
				wp_die( esc_html( $message ), '', array( 'response' => 403 ) );
			}
			// @codeCoverageIgnoreEnd
		}
	}

	/**
	 * Protect trackbacks.
	 *
	 * @param int $tb_id Trackback id.
	 */
	public function protect_trackback( $tb_id = 0 ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WordPress trackback clients submit without a plugin nonce.
		$data = array(
			'content'      => isset( $_POST['excerpt'] ) ? sanitize_textarea_field( wp_unslash( $_POST['excerpt'] ) ) : '',
			'author_name'  => isset( $_POST['blog_name'] ) ? sanitize_text_field( wp_unslash( $_POST['blog_name'] ) ) : '',
			'url'          => isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '',
			// phpcs:enable WordPress.Security.NonceVerification.Missing
			'form_type'    => 'trackback',
			'ip_address'   => BotBlocker_Request::ip(),
			'user_agent'   => BotBlocker_Request::user_agent(),
			'submit_time'  => time(),
		);

		$analysis = $this->run_analysis( $data );

		if ( ! empty( $analysis['block'] ) ) {
			if ( ! headers_sent() ) {
				status_header( 202 );
			}
			if ( function_exists( 'wp_die' ) ) {
				wp_die( esc_html__( 'Trackback accepted.', 'botblocker-antispam' ), '', array( 'response' => 202 ) );
			}
		}
	}

	/**
	 * Public custom-form filter.
	 *
	 * Usage: apply_filters( 'botblocker_custom_form', array(), $data );
	 *
	 * @param array $result Current result.
	 * @param array $data   Submission data.
	 * @return array
	 */
	public function filter_custom_form( $result = array(), $data = array() ) {
		if ( ! is_array( $data ) || empty( $data ) ) {
			return $result;
		}
		return $this->analyze_submission( $data );
	}

	/**
	 * Analyze any submission (public API for custom forms).
	 *
	 * @param array $data Submission data.
	 * @return array
	 */
	public function analyze_submission( $data ) {
		$data = wp_parse_args( $data, array(
			'content'      => '',
			'author_name'  => '',
			'author_email' => '',
			'url'          => '',
			'form_type'    => 'external',
			'form_id'      => '',
			'honeypot_value' => '',
			'js_token'     => '',
			'start_time'   => 0,
			'submit_time'  => time(),
			'challenge'    => '',
			'challenge_solution' => '',
		) );

		$data['ip_address'] = isset( $data['ip_address'] ) && $data['ip_address'] ? $data['ip_address'] : BotBlocker_Request::ip();
		$data['user_agent'] = isset( $data['user_agent'] ) && $data['user_agent'] ? $data['user_agent'] : BotBlocker_Request::user_agent();

		return $this->run_analysis( $data );
	}

	/**
	 * Build submission data from the current request.
	 *
	 * @param string     $form_type Form type.
	 * @param array|null $source    Field values to read instead of $_POST, e.g. the
	 *                              signed fields a Store API request carries.
	 * @return array
	 */
	public function get_submission_data( $form_type = 'comment', $source = null ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Public submissions provide BotBlocker tokens and challenge fields.
		$post = is_array( $source ) ? $source : $_POST;

		$form_token = $this->posted_text( $post, 'bb_form_token' );
		$form_id    = isset( $post['bb_form_type'] ) && is_scalar( $post['bb_form_type'] ) ? sanitize_key( wp_unslash( (string) $post['bb_form_type'] ) ) : $form_type;

		$start_time = $this->token->validate_form_token( $form_token, $form_id );

		// Timing starts only from a signed token. An unsigned bb_start_time is
		// attacker-controlled and must never earn "human speed" credit.
		if ( ! $start_time ) {
			$start_time = 0;
		}

		return array(
			'content'            => isset( $post['comment'] ) && is_scalar( $post['comment'] ) ? sanitize_textarea_field( wp_unslash( (string) $post['comment'] ) ) : '',
			'author_name'        => $this->posted_text( $post, 'author' ),
			'author_email'       => isset( $post['email'] ) && is_scalar( $post['email'] ) ? sanitize_email( wp_unslash( (string) $post['email'] ) ) : '',
			'url'                => isset( $post['url'] ) && is_scalar( $post['url'] ) ? esc_url_raw( wp_unslash( (string) $post['url'] ) ) : '',
			'form_type'          => $form_type,
			'form_id'            => $form_id,
			'honeypot_value'     => $this->get_honeypot_value( $post ),
			'js_token'           => $this->posted_text( $post, 'bb_js_token' ),
			'start_time'         => $start_time,
			'submit_time'        => time(),
			'ip_address'         => BotBlocker_Request::ip(),
			'user_agent'         => BotBlocker_Request::user_agent(),
			'fingerprint'        => BotBlocker_Request::fingerprint(),
			'accept_language'    => isset( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) : '',
			'referer'            => isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '',
			'challenge'          => $this->posted_text( $post, 'bb_challenge' ),
			'challenge_solution' => $this->posted_text( $post, 'bb_challenge_solution' ),
			// Our forms carry the signed token field; see "Require signed token".
			'token_expected'     => true,
		);
	}

	/**
	 * Sanitized single-line value from a submitted field list.
	 *
	 * @param array  $post Submitted fields.
	 * @param string $key  Field name.
	 * @return string
	 */
	private function posted_text( $post, $key ) {
		return isset( $post[ $key ] ) && is_scalar( $post[ $key ] ) ? sanitize_text_field( wp_unslash( (string) $post[ $key ] ) ) : '';
	}

	/**
	 * Honeypot value, including legacy field names.
	 *
	 * @param array $post Submitted fields.
	 * @return string
	 */
	private function get_honeypot_value( $post ) {
		$fields = array(
			$this->honeypot_name(),
			'bb_contact_phone',
			'bb_contact_org',
			'bb_contact_social',
		);

		$values = array();

		foreach ( $fields as $field ) {
			$value = $this->posted_text( $post, $field );
			if ( '' !== $value ) {
				$values[] = $value;
			}
		}

		return implode( '|', $values );
	}

	/**
	 * Core analysis pipeline.
	 *
	 * @param array $data Submission data.
	 * @return array
	 */
	private function run_analysis( $data ) {
		if ( ! $this->settings->get( 'enabled' ) ) {
			// Master switch off: no HTTP, no database writes.
			return $this->clean_result( $data );
		}

		$data = wp_parse_args( $data, array(
			'form_type'    => 'comment',
			'author_name'  => '',
			'author_email' => '',
			'url'          => '',
			'content'      => '',
			'honeypot_value' => '',
			'ip_address'   => BotBlocker_Request::ip(),
			'user_agent'   => BotBlocker_Request::user_agent(),
			'fingerprint'  => BotBlocker_Request::fingerprint(),
			'submit_time'  => time(),
			'js_token'     => '',
			'start_time'   => 0,
			'challenge'    => '',
			'challenge_solution' => '',
			'accept_language' => '',
			'referer'      => '',
		) );

		if ( $this->should_bypass( $data ) ) {
			$result = $this->clean_result( $data );
			$result['detection_method'] = 'bypass';
			$result['reasons']          = array( 'trusted_user' );

			if ( $this->settings->get( 'bypass_logging' ) ) {
				$this->write_log( $data, $result );
			}

			return $result;
		}

		$local = $this->detector->analyze( $data );

		$rate_values = array(
			'ip'          => $data['ip_address'],
			'email'       => strtolower( (string) $data['author_email'] ),
			'fingerprint' => $data['fingerprint'],
			'form'        => $data['form_type'],
		);

		// Rate limits apply to allowlisted visitors too: an allowlist entry must
		// not turn an IP into an unlimited submission proxy.
		// Logged-in customers/subscribers are not anonymous burst traffic.
		$rate = $this->should_bypass_rate_limit()
			? array( 'blocked' => false, 'retry_after' => 0, 'scope' => '' )
			: $this->rate_limiter->check( $rate_values );

		if ( isset( $local['detection_method'] ) && 'allowlist' === $local['detection_method'] && empty( $rate['blocked'] ) ) {
			$local = $this->apply_action( $local, $data );
			$this->write_log( $data, $local );
			return $local;
		}

		// Hard blocks are terminal: no AI call, but repeated attempts are not logged forever.
		if ( ! empty( $local['hard_block'] ) ) {
			$local = $this->apply_action( $local, $data );
			if ( empty( $rate['blocked'] ) || $this->rate_limiter->should_log_block( $rate_values ) ) {
				$this->write_log( $data, $local );
			}
			if ( ! empty( $rate['blocked'] ) ) {
				$local['retry_after'] = $rate['retry_after'];
			}
			return $local;
		}

		if ( ! empty( $rate['blocked'] ) ) {
			$blocked = $local;
			$blocked['is_spam']          = true;
			$blocked['spam_score']       = 1.0;
			$blocked['reasons']          = array( 'rate_limited' );
			$blocked['detection_method'] = 'rate_limit';
			$blocked['hard_block']       = true;
			$blocked['hard_reason']      = 'rate_limited';
			$blocked['retry_after']      = $rate['retry_after'];
			$blocked                     = $this->apply_action( $blocked, $data );

			if ( $this->rate_limiter->should_log_block( $rate_values ) ) {
				$this->write_log( $data, $blocked );
			}

			return $blocked;
		}

		$final = $local;

		if ( $this->settings->get( 'ai_enabled' ) ) {
			$start = isset( $data['start_time'] ) ? (int) $data['start_time'] : 0;
			$end   = isset( $data['submit_time'] ) ? (int) $data['submit_time'] : time();
			$elapsed = ( $start > 0 && $end >= $start ) ? $end - $start : 0;

			$metrics = array(
				'request_id'     => $local['request_id'],
				'time_to_submit' => $elapsed,
				'links_count'    => (int) $local['links_count'],
				'content_length' => (int) $local['content_length'],
			);

			$ai = $this->ai_client->analyze( array_merge( $data, $metrics ) );

			if ( $this->ai_contributes( $ai ) ) {
				if ( ! empty( $ai['is_spam'] ) ) {
					$final['spam_score'] = max( (float) $local['spam_score'], (float) $ai['spam_score'] );
					$final['is_spam']    = true;

					if ( empty( $local['is_spam'] ) || (float) $ai['spam_score'] >= (float) $local['spam_score'] ) {
						$final['detection_method'] = 'ai';
						$final['reasons']          = array_values( array_unique( $ai['reasons'] ) );
					}
				}

				$final['confidence'] = (float) $ai['confidence'];
			}

			$final['ai_response'] = $ai;
		}

		$final = $this->apply_action( $final, $data );
		$this->write_log( $data, $final );

		if ( ! empty( $final['is_spam'] ) ) {
			// Extension point for integrators (notifications, counters, training).
			do_action( 'botblocker_spam_detected', $data, $final );
		}

		return $final;
	}

	/**
	 * Resolve the configured action for a verdict.
	 *
	 * Hard blocks and rate limits are always blocked. Soft spam can be blocked,
	 * silently dropped or held for moderation depending on form policy.
	 *
	 * @param array $result Result.
	 * @param array $data   Submission data.
	 * @return array
	 */
	private function apply_action( $result, $data ) {
		$result['action'] = 'allow';
		$result['block']  = false;
		$result['held']   = false;

		if ( empty( $result['is_spam'] ) ) {
			return $result;
		}

		$form_type = isset( $data['form_type'] ) ? (string) $data['form_type'] : 'comment';

		// Hard blocks and rate limits are not moderatable.
		if ( ! empty( $result['hard_block'] ) || 'rate_limit' === ( isset( $result['detection_method'] ) ? $result['detection_method'] : '' ) ) {
			$result['action'] = 'spam';
			$result['block']  = true;
			return $result;
		}

		$action = $this->settings->get_action( $form_type );

		// Only comments and trackbacks have a pending queue. Elsewhere (registration,
		// checkout, contact forms) a hold would let the submission through.
		if ( 'hold' === $action && ! in_array( $form_type, array( 'comment', 'trackback' ), true ) ) {
			$action = 'spam';
		}

		$result['action'] = $action;

		if ( 'hold' === $action ) {
			$result['held'] = true;
			return $result;
		}

		$result['block'] = true;
		return $result;
	}

	/**
	 * Whether the current logged-in user skips anonymous rate limits.
	 *
	 * @return bool
	 */
	private function should_bypass_rate_limit() {
		if ( ! $this->settings->get( 'rate_limit_bypass_logged_in' ) ) {
			return false;
		}

		$logged_in = function_exists( 'is_user_logged_in' ) ? is_user_logged_in() : false;
		if ( ! $logged_in ) {
			return false;
		}

		return ! function_exists( 'current_user_can' ) || current_user_can( 'read' );
	}

	/**
	 * Whether an AI response may influence the decision.
	 *
	 * @param array $ai AI result.
	 * @return bool
	 */
	private function ai_contributes( $ai ) {
		if ( empty( $ai ) || ! is_array( $ai ) ) {
			return false;
		}

		if ( isset( $ai['source'] ) && in_array( $ai['source'], array( 'ai_unavailable', 'circuit_open', 'local' ), true ) ) {
			return false;
		}

		// Low-confidence responses never create a block.
		if ( (float) $ai['confidence'] < 0.4 && ( ! empty( $ai['is_spam'] ) || (float) $ai['spam_score'] > 0 ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Determine whether the current user bypasses detection.
	 *
	 * @param array $data Submission data.
	 * @return bool
	 */
	private function should_bypass( $data ) {
		$bypass = (bool) apply_filters( 'botblocker_bypass', false, $data );

		if ( ! $bypass && $this->settings->get( 'trusted_roles_bypass' ) ) {
			$logged_in = function_exists( 'is_user_logged_in' ) ? is_user_logged_in() : ( function_exists( 'get_current_user_id' ) && get_current_user_id() > 0 );
			if ( $logged_in && function_exists( 'current_user_can' ) && current_user_can( 'moderate_comments' ) ) {
				$bypass = true;
			}
		}

		return $bypass;
	}

	/**
	 * Empty clean result.
	 *
	 * @param array $data Data.
	 * @return array
	 */
	private function clean_result( $data ) {
		return array(
			'is_spam'          => false,
			'spam_score'       => 0,
			'reasons'          => array(),
			'detection_method' => 'local',
			'request_id'       => wp_generate_uuid4(),
			'links_count'      => (int) preg_match_all( '/https?:\/\/\S+/i', isset( $data['content'] ) ? $data['content'] : '' ),
			'content_length'   => mb_strlen( isset( $data['content'] ) ? $data['content'] : '' ),
			'hard_block'       => false,
			'confidence'       => 1.0,
			'action'           => 'allow',
			'block'            => false,
			'held'             => false,
		);
	}

	/**
	 * Persist one analysis result.
	 *
	 * @param array $data   Submission data.
	 * @param array $result Analysis result.
	 */
	private function write_log( $data, $result ) {
		$start = isset( $data['start_time'] ) ? (int) $data['start_time'] : 0;
		$end   = isset( $data['submit_time'] ) ? (int) $data['submit_time'] : time();
		$elapsed = ( $start > 0 && $end >= $start ) ? $end - $start : 0;

		$this->logger->log( array(
			'request_id'       => isset( $result['request_id'] ) ? $result['request_id'] : wp_generate_uuid4(),
			'form_type'        => isset( $data['form_type'] ) ? $data['form_type'] : 'comment',
			'author_name'      => isset( $data['author_name'] ) ? $data['author_name'] : '',
			'author_email'     => isset( $data['author_email'] ) ? $data['author_email'] : '',
			'content'          => isset( $data['content'] ) ? $data['content'] : '',
			'content_length'   => isset( $result['content_length'] ) ? $result['content_length'] : mb_strlen( isset( $data['content'] ) ? $data['content'] : '' ),
			'links_count'      => isset( $result['links_count'] ) ? $result['links_count'] : 0,
			'time_to_submit'   => $elapsed,
			'is_spam'          => ! empty( $result['is_spam'] ) ? 1 : 0,
			'spam_score'       => isset( $result['spam_score'] ) ? $result['spam_score'] : 0,
			'detection_method' => isset( $result['detection_method'] ) ? $result['detection_method'] : 'local',
			'reasons'          => isset( $result['reasons'] ) ? $result['reasons'] : array(),
			'action'           => isset( $result['action'] ) ? $result['action'] : 'allow',
			'held'             => ! empty( $result['held'] ) ? 1 : 0,
			'ai_response'      => isset( $result['ai_response'] ) ? $result['ai_response'] : '',
			'ip_address'       => isset( $data['ip_address'] ) ? $data['ip_address'] : BotBlocker_Request::ip(),
			'user_agent'       => isset( $data['user_agent'] ) ? $data['user_agent'] : BotBlocker_Request::user_agent(),
		) );
	}

	/**
	 * Extract text from WPForms fields.
	 *
	 * @param array $fields Fields.
	 * @return string
	 */
	public function extract_content_from_wpforms( $fields ) {
		$parts = array();
		foreach ( $fields as $field ) {
			if ( is_array( $field ) && isset( $field['value'] ) && is_string( $field['value'] ) && '' !== $field['value'] ) {
				$parts[] = $field['value'];
			} elseif ( is_string( $field ) && '' !== $field ) {
				$parts[] = $field;
			}
		}
		return implode( ' ', $parts );
	}

	/**
	 * Extract text from CF7 posted data.
	 *
	 * @param array $posted Posted data.
	 * @return string
	 */
	public function extract_content_from_cf7( $posted ) {
		$parts = array();
		foreach ( (array) $posted as $value ) {
			if ( is_string( $value ) && mb_strlen( $value ) > 3 ) {
				$parts[] = $value;
			}
		}
		return implode( ' ', $parts );
	}

	/**
	 * Find the first email address in a nested field array.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	private function find_email( $value ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $item ) {
				$email = $this->find_email( $item );
				if ( '' !== $email ) {
					return $email;
				}
			}
			return '';
		}

		if ( is_string( $value ) && preg_match( '/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/', $value, $matches ) ) {
			return sanitize_email( $matches[0] );
		}

		return '';
	}
}
