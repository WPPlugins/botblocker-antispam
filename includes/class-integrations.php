<?php
/**
 * BotBlocker AntiSpam - Form plugin adapters.
 *
 * Each adapter feeds the shared analysis pipeline and blocks the submission
 * through the plugin's documented API. Tokens and the honeypot are collected
 * from the request in one place so every adapter gets the same layers.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotBlocker_Integrations {

	private $protection;
	private $settings;
	private $processed = array();

	/**
	 * Constructor.
	 *
	 * @param BotBlocker_Protection $protection Protection instance.
	 */
	public function __construct( $protection ) {
		$this->protection = $protection;
		$this->settings   = BotBlocker_Settings::instance();
	}

	/**
	 * Register enabled adapters.
	 */
	public function register() {
		if ( $this->settings->get( 'protect_elementor' ) ) {
			add_action( 'elementor_pro/forms/validation', array( $this, 'elementor_validate' ), 10, 2 );
		}

		if ( $this->settings->get( 'protect_gravity' ) ) {
			add_filter( 'gform_validation', array( $this, 'gravity_validate' ), 10, 1 );
		}

		if ( $this->settings->get( 'protect_ninja' ) ) {
			add_filter( 'ninja_forms_submit_data', array( $this, 'ninja_validate' ), 10, 1 );
		}

		if ( $this->settings->get( 'protect_fluent' ) ) {
			add_filter( 'fluentform/validation_errors', array( $this, 'fluent_validation_errors' ), 10, 4 );
			add_filter( 'fluentform/validation_error', array( $this, 'fluent_validation_errors_legacy' ), 10, 4 );
		}

		if ( $this->settings->get( 'protect_forminator' ) ) {
			add_filter( 'forminator_custom_form_submit_errors', array( $this, 'forminator_validate' ), 10, 3 );
		}

		if ( $this->settings->get( 'protect_woocommerce' ) ) {
			add_action( 'woocommerce_checkout_process', array( $this, 'woocommerce_validate' ) );
			add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'woocommerce_store_api_validate' ), 10, 2 );
			add_action( 'woocommerce_after_checkout_billing_form', array( $this, 'render_woocommerce_fields' ) );
		}

		if ( $this->settings->get( 'protect_wpforms' ) ) {
			add_action( 'wpforms_display_fields_after', array( $this, 'render_wpforms_fields' ), 10, 1 );
		}

		if ( $this->settings->get( 'protect_bbpress' ) ) {
			add_filter( 'bbp_new_topic_pre_content', array( $this, 'bbpress_validate' ), 10, 1 );
			add_filter( 'bbp_new_reply_pre_content', array( $this, 'bbpress_validate' ), 10, 1 );
		}

		if ( $this->settings->get( 'protect_buddypress' ) ) {
			add_filter( 'bp_activity_content_before_save', array( $this, 'buddypress_validate' ), 10, 1 );
			add_action( 'bp_before_registration_submit_buttons', array( $this, 'render_buddypress_signup_fields' ) );
			add_action( 'bp_signup_validate', array( $this, 'buddypress_signup_validate' ) );
		}

		if ( $this->settings->get( 'protect_newsletter' ) ) {
			add_filter( 'newsletter_subscription', array( $this, 'newsletter_validate' ), 10, 2 );
		}
	}

	/**
	 * Run a cached analysis for one adapter.
	 *
	 * @param string $form_type Form type.
	 * @param string $content   Content.
	 * @param array  $extra     Extra fields.
	 * @param array  $source    Signed fields to read instead of $_POST.
	 * @return array Analysis result.
	 */
	private function analyze( $form_type, $content, $extra = array(), $source = null ) {
		// Include the signed tokens and honeypot for every adapter. The fields
		// are posted by the browser and read from the global request, so this
		// works even when a form plugin only forwards registered fields.
		$request = $this->protection->get_submission_data( $form_type, $source );

		$data = array_merge(
			$request,
			array(
				'content'      => $content,
				'form_type'    => $form_type,
				'author_name'  => '',
				'author_email' => '',
				'url'          => '',
				'ip_address'   => BotBlocker_Request::ip(),
				'user_agent'   => BotBlocker_Request::user_agent(),
				'submit_time'  => time(),
			),
			$extra
		);

		$data['form_type'] = $form_type;

		return $this->protection->analyze_submission( $data );
	}

	/**
	 * Cached spam verdict for one adapter.
	 *
	 * @param string $form_type Form type.
	 * @param string $content   Content.
	 * @param array  $extra     Extra fields.
	 * @param array  $source    Signed fields to read instead of $_POST.
	 * @return bool True when spam.
	 */
	private function is_spam( $form_type, $content, $extra = array(), $source = null ) {
		$hash = md5( $form_type . '|' . $content . '|' . wp_json_encode( $extra ) . '|' . wp_json_encode( $source ) );
		if ( isset( $this->processed[ $hash ] ) ) {
			return $this->processed[ $hash ];
		}

		$result = $this->analyze( $form_type, $content, $extra, $source );

		$this->processed[ $hash ] = ! empty( $result['block'] );
		return $this->processed[ $hash ];
	}

	/**
	 * Extract text from a generic field list.
	 *
	 * @param array $fields Fields.
	 * @return string
	 */
	private function join_fields( $fields ) {
		$parts = array();
		foreach ( (array) $fields as $field ) {
			if ( is_array( $field ) && isset( $field['value'] ) ) {
				$value = $field['value'];
				if ( is_array( $value ) ) {
					$value = implode( ' ', $value );
				}
				if ( is_string( $value ) && '' !== $value ) {
					$parts[] = $value;
				}
			} elseif ( is_array( $field ) && isset( $field['field_value'] ) ) {
				$value = $field['field_value'];
				if ( is_array( $value ) ) {
					$value = implode( ' ', $value );
				}
				if ( is_string( $value ) && '' !== $value ) {
					$parts[] = $value;
				}
			} elseif ( is_string( $field ) && '' !== $field ) {
				$parts[] = $field;
			}
		}
		return implode( ' ', $parts );
	}

	/**
	 * Recursively join scalar values from a nested request array.
	 *
	 * @param mixed $values Values.
	 * @return string
	 */
	private function join_values( $values ) {
		$parts = array();

		if ( is_array( $values ) || is_object( $values ) ) {
			foreach ( (array) $values as $value ) {
				$joined = $this->join_values( $value );
				if ( '' !== $joined ) {
					$parts[] = $joined;
				}
			}
		} elseif ( is_scalar( $values ) ) {
			$value = trim( (string) $values );
			if ( '' !== $value ) {
				$parts[] = $value;
			}
		}

		return implode( ' ', $parts );
	}

	/**
	 * Render an offscreen honeypot and signed fields inside a form.
	 *
	 * @param string $form Form type.
	 */
	private function render_fields( $form ) {
		$this->protection->render_form_fields( $form );
	}

	/**
	 * WPForms: render fields after the last form field.
	 *
	 * @param array $form_data Form data.
	 */
	public function render_wpforms_fields( $form_data = array() ) {
		$this->render_fields( 'wpforms' );
	}

	/**
	 * WooCommerce classic checkout fields.
	 */
	public function render_woocommerce_fields() {
		$this->render_fields( 'woocommerce' );
	}

	/**
	 * BuddyPress signup fields.
	 */
	public function render_buddypress_signup_fields() {
		$this->render_fields( 'buddypress' );
	}

	/**
	 * Elementor Pro forms.
	 *
	 * @param object $record       Form record.
	 * @param object $ajax_handler AJAX handler.
	 */
	public function elementor_validate( $record, $ajax_handler = null ) {
		$fields = array();
		if ( is_object( $record ) && method_exists( $record, 'get' ) ) {
			$fields = $record->get( 'fields' );
		}

		$email = $this->find_email( $fields );

		if ( $this->is_spam( 'elementor', $this->join_fields( $fields ), array( 'author_email' => $email ) ) && is_object( $ajax_handler ) && method_exists( $ajax_handler, 'add_error_message' ) ) {
			$ajax_handler->add_error_message( __( 'Submission could not be processed.', 'botblocker-antispam' ) );
		}
	}

	/**
	 * Gravity Forms.
	 *
	 * @param array $validation_result Validation result.
	 * @return array
	 */
	public function gravity_validate( $validation_result ) {
		$content = '';
		if ( isset( $validation_result['form']['fields'] ) && is_array( $validation_result['form']['fields'] ) ) {
			foreach ( $validation_result['form']['fields'] as $field ) {
				$id = isset( $field['id'] ) ? $field['id'] : 0;
				// phpcs:disable WordPress.Security.NonceVerification.Missing -- Gravity Forms owns the submission.
				if ( $id && isset( $_POST[ 'input_' . $id ] ) ) {
					$value = map_deep( wp_unslash( $_POST[ 'input_' . $id ] ), 'sanitize_text_field' );
					// phpcs:enable WordPress.Security.NonceVerification.Missing
					$content .= ' ' . ( is_array( $value ) ? implode( ' ', $value ) : $value );
				}
			}
		}

		if ( $this->is_spam( 'gravity', trim( $content ), array( 'author_email' => $this->find_email( $content ) ) ) ) {
			$validation_result['is_valid'] = false;
			$validation_result['form']['failed_validation'] = true;
			$validation_result['form']['validation_message'] = __( 'Submission could not be processed.', 'botblocker-antispam' );
		}

		return $validation_result;
	}

	/**
	 * Ninja Forms.
	 *
	 * @param array $form_data Form data.
	 * @return array
	 */
	public function ninja_validate( $form_data ) {
		$fields  = isset( $form_data['fields'] ) ? $form_data['fields'] : array();
		$content = $this->join_fields( $fields );

		if ( $this->is_spam( 'ninja', $content, array( 'author_email' => $this->find_email( $fields ) ) ) ) {
			if ( ! isset( $form_data['errors'] ) || ! is_array( $form_data['errors'] ) ) {
				$form_data['errors'] = array();
			}

			// Ninja Forms only aborts on field-level errors, read after the
			// field is processed. A top-level key is silently ignored.
			$field_id = 0;
			foreach ( $fields as $key => $field ) {
				$field_id = is_array( $field ) && isset( $field['id'] ) ? (int) $field['id'] : absint( $key );
				if ( $field_id ) {
					break;
				}
			}

			$message = __( 'Submission could not be processed.', 'botblocker-antispam' );

			if ( $field_id ) {
				$form_data['errors']['fields'][ $field_id ] = $message;
			} else {
				$form_data['errors']['form']['botblocker'] = $message;
			}
		}

		return $form_data;
	}

	/**
	 * Fluent Forms field validation.
	 *
	 * @param mixed $error    Existing error.
	 * @param array $field    Field.
	 * @param array $formData Form data.
	 * @param mixed $form     Form.
	 * @return mixed
	 */
	public function fluent_validate( $error, $field = array(), $formData = array(), $form = null ) {
		if ( ! empty( $error ) ) {
			return $error;
		}

		$fields  = isset( $formData['fields'] ) ? $formData['fields'] : $formData;
		$content = $this->join_fields( $fields );

		if ( $this->is_spam( 'fluent', $content, array( 'author_email' => $this->find_email( $fields ) ) ) ) {
			return array( __( 'Submission could not be processed.', 'botblocker-antispam' ) );
		}

		return $error;
	}

	/**
	 * Fluent Forms form-level validation errors (current API).
	 *
	 * @param array $errors   Errors.
	 * @param array $formData Form data.
	 * @param mixed $form     Form.
	 * @param array $fields   Fields.
	 * @return array
	 */
	public function fluent_validation_errors( $errors, $formData = array(), $form = null, $fields = array() ) {
		return $this->fluent_add_error( $errors, $formData, $fields );
	}

	/**
	 * Fluent Forms legacy form-level validation hook.
	 *
	 * @param array $errors   Errors.
	 * @param mixed $form     Form.
	 * @param array $fields   Fields.
	 * @param array $formData Form data.
	 * @return array
	 */
	public function fluent_validation_errors_legacy( $errors, $form = null, $fields = array(), $formData = array() ) {
		return $this->fluent_add_error( $errors, $formData, $fields );
	}

	/**
	 * Shared Fluent Forms error injection.
	 *
	 * @param array $errors   Errors.
	 * @param array $formData Form data.
	 * @param array $fields   Fields.
	 * @return array
	 */
	private function fluent_add_error( $errors, $formData, $fields ) {
		if ( ! is_array( $errors ) ) {
			$errors = array();
		}

		$content = $this->join_fields( $fields );
		if ( '' === trim( $content ) ) {
			// Fluent passes submitted values in $formData on the current API.
			$content = $this->join_values( $formData );
		}

		$email = $this->find_email( $fields );
		if ( '' === $email ) {
			$email = $this->find_email( $formData );
		}

		if ( $this->is_spam( 'fluent', $content, array( 'author_email' => $email ) ) ) {
			$errors['botblocker'] = array( __( 'Submission could not be processed.', 'botblocker-antispam' ) );
		}

		return $errors;
	}

	/**
	 * Forminator.
	 *
	 * @param array $errors           Errors.
	 * @param int   $form_id          Form id.
	 * @param array $field_data_array Field data.
	 * @return array
	 */
	public function forminator_validate( $errors, $form_id = 0, $field_data_array = array() ) {
		if ( ! is_array( $errors ) ) {
			$errors = array();
		}

		$content = $this->join_fields( $field_data_array );

		if ( $this->is_spam( 'forminator', $content, array( 'author_email' => $this->find_email( $field_data_array ) ) ) ) {
			// Forminator expects a list of field => message maps.
			$errors[] = array( 'botblocker' => __( 'Submission could not be processed.', 'botblocker-antispam' ) );
		}

		return $errors;
	}

	/**
	 * WooCommerce classic checkout.
	 */
	public function woocommerce_validate() {
		$content = '';
		$email   = '';
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce owns the checkout submission.
		foreach ( array( 'billing_first_name', 'billing_last_name', 'billing_company', 'order_comments' ) as $field ) {
			if ( ! empty( $_POST[ $field ] ) ) {
				$content .= ' ' . sanitize_textarea_field( wp_unslash( $_POST[ $field ] ) );
			}
		}
		if ( ! empty( $_POST['billing_email'] ) ) {
			$email = sanitize_email( wp_unslash( $_POST['billing_email'] ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if ( $this->is_spam( 'woocommerce', trim( $content ), array( 'author_email' => $email ) ) && function_exists( 'wc_add_notice' ) ) {
			wc_add_notice( __( 'Checkout could not be processed.', 'botblocker-antispam' ), 'error' );
		}
	}

	/**
	 * Signed fields sent with a Store API checkout request.
	 *
	 * The block checkout posts JSON, so public.js forwards the honeypot and
	 * tokens in one header instead of form fields.
	 *
	 * @param object|null $request Store API request.
	 * @return array|null Field values, or null when the header is absent.
	 */
	private function store_api_fields( $request ) {
		if ( ! is_object( $request ) || ! method_exists( $request, 'get_header' ) ) {
			return null;
		}

		$raw = $request->get_header( 'x_botblocker_fields' );
		if ( ! is_string( $raw ) || '' === $raw || strlen( $raw ) > 8192 ) {
			return null;
		}

		$decoded = json_decode( $raw, true );
		if ( ! is_array( $decoded ) ) {
			return null;
		}

		$fields = array();
		foreach ( $decoded as $key => $value ) {
			if ( is_string( $key ) && 0 === strpos( $key, 'bb_' ) && is_scalar( $value ) ) {
				$fields[ $key ] = (string) $value;
			}
		}

		return $fields;
	}

	/**
	 * WooCommerce Checkout Block (Store API).
	 *
	 * Runs once when the order is placed. Draft updates (PATCH) are not
	 * checked: they fire on every edit and carry no signed fields.
	 *
	 * @param object $order   Order.
	 * @param object $request Store API request.
	 * @throws \Exception When the order is spam and the Store API exception class exists.
	 */
	public function woocommerce_store_api_validate( $order = null, $request = null ) {
		if ( ! is_object( $order ) ) {
			return;
		}

		$first_name = method_exists( $order, 'get_billing_first_name' ) ? (string) $order->get_billing_first_name() : '';
		$last_name  = method_exists( $order, 'get_billing_last_name' ) ? (string) $order->get_billing_last_name() : '';
		$company    = method_exists( $order, 'get_billing_company' ) ? (string) $order->get_billing_company() : '';
		$note       = method_exists( $order, 'get_customer_note' ) ? (string) $order->get_customer_note() : '';
		$email      = method_exists( $order, 'get_billing_email' ) ? (string) $order->get_billing_email() : '';

		$extra = '';
		if ( is_object( $request ) && method_exists( $request, 'get_params' ) ) {
			$params = (array) $request->get_params();
			if ( isset( $params['additional_fields'] ) && is_array( $params['additional_fields'] ) ) {
				$extra = $this->join_values( $params['additional_fields'] );
			}
		}

		$content = implode( ' ', array_filter( array( $first_name, $last_name, $company, $note, $extra ) ) );

		if ( ! $this->is_spam( 'woocommerce', $content, array( 'author_email' => $email ), $this->store_api_fields( $request ) ) ) {
			return;
		}

		$exception = '\Automattic\WooCommerce\StoreApi\Exceptions\RouteException';

		if ( class_exists( $exception ) ) {
			// The Store API creates a draft order before this hook fires. A
			// rejected spam order must not stay in the database, otherwise it
			// still counts as an order and pollutes reports.
			if ( method_exists( $order, 'delete' ) ) {
				$order->delete( true );
			}

			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- WooCommerce returns the message as JSON, not HTML.
			throw new $exception( 'botblocker_spam', __( 'Checkout could not be processed.', 'botblocker-antispam' ), 403 );
		}

		if ( function_exists( 'wc_add_notice' ) ) {
			wc_add_notice( __( 'Checkout could not be processed.', 'botblocker-antispam' ), 'error' );
		}
	}

	/**
	 * bbPress topics/replies.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public function bbpress_validate( $content ) {
		if ( $this->is_spam( 'bbpress', $content ) && function_exists( 'bbp_add_error' ) ) {
			bbp_add_error( 'botblocker_spam', __( 'Content could not be posted.', 'botblocker-antispam' ) );
		}
		return $content;
	}

	/**
	 * BuddyPress activity.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public function buddypress_validate( $content ) {
		if ( $this->is_spam( 'buddypress', $content ) ) {
			if ( function_exists( 'bp_core_add_message' ) ) {
				bp_core_add_message( __( 'Content could not be posted.', 'botblocker-antispam' ), 'error' );
			}
			return '';
		}
		return $content;
	}

	/**
	 * BuddyPress signup form validation.
	 */
	public function buddypress_signup_validate() {
		global $bp;

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- BuddyPress owns the signup submission.
		$login = isset( $_POST['signup_username'] ) ? sanitize_text_field( wp_unslash( $_POST['signup_username'] ) ) : '';
		$email = isset( $_POST['signup_email'] ) ? sanitize_email( wp_unslash( $_POST['signup_email'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$result = $this->analyze(
			'buddypress',
			$login,
			array(
				'author_name'  => $login,
				'author_email' => $email,
			)
		);

		if ( empty( $result['block'] ) ) {
			return;
		}

		$message = __( 'Registration could not be completed. Please try again later.', 'botblocker-antispam' );

		if ( isset( $bp->signup ) && is_object( $bp->signup ) && isset( $bp->signup->errors ) && is_array( $bp->signup->errors ) ) {
			$bp->signup->errors['botblocker'] = $message;
			return;
		}

		if ( function_exists( 'bp_core_add_message' ) ) {
			bp_core_add_message( $message, 'error' );
		}
	}

	/**
	 * Newsletter plugin.
	 *
	 * @param mixed $subscription Subscription object or legacy result.
	 * @param mixed $existing_user Existing subscriber.
	 * @return mixed False blocks the subscription.
	 */
	public function newsletter_validate( $subscription = null, $existing_user = null ) {
		$email = '';
		$name  = '';

		if ( is_object( $subscription ) && isset( $subscription->data ) ) {
			$email = isset( $subscription->data->email ) ? sanitize_email( (string) $subscription->data->email ) : '';
			$name  = isset( $subscription->data->name ) ? sanitize_text_field( (string) $subscription->data->name ) : '';
		} else {
			foreach ( array( 'ne', 'email', 'name' ) as $field ) {
				// phpcs:disable WordPress.Security.NonceVerification.Missing -- Newsletter owns the subscription submission.
				if ( ! empty( $_POST[ $field ] ) ) {
					$value = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
				// phpcs:enable WordPress.Security.NonceVerification.Missing
					if ( '' === $email && false !== strpos( $value, '@' ) ) {
						$email = sanitize_email( $value );
					} elseif ( '' === $name ) {
						$name = $value;
					}
				}
			}
		}

		$result = $this->analyze(
			'newsletter',
			$email,
			array(
				'author_email' => $email,
				'author_name'  => $name,
			)
		);

		if ( ! empty( $result['block'] ) ) {
			return false;
		}

		return $subscription;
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
