<?php
/**
 * Escaped markup helpers.
 *
 * @package BotBlocker_AntiSpam
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * UI helpers.
 */
final class BotBlocker_UI {

	/**
	 * SVG sprite icon.
	 *
	 * @param string $name  Icon name.
	 * @param string $class Extra classes.
	 * @return string
	 */
	public static function icon( $name, $class = 'bbas-ico--sm' ) {
		$name = self::icon_name( $name );

		return '<svg class="bbas-ico ' . esc_attr( $class ) . '" aria-hidden="true" focusable="false"><use href="#bbas-i-' . esc_attr( $name ) . '"></use></svg>';
	}

	/**
	 * Tooltip.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function help( $text ) {
		if ( '' === (string) $text ) {
			return '';
		}

		return '<span class="bbas-help"><span class="bbas-help-q" role="button" tabindex="0" aria-label="' . esc_attr__( 'Help', 'botblocker-antispam' ) . '">?</span><span class="bbas-help-tip">' . esc_html( $text ) . '</span></span>';
	}

	/**
	 * Print a sprite icon.
	 *
	 * @param string $name        Icon name.
	 * @param string $extra_class Extra classes.
	 */
	public static function render_icon( $name, $extra_class = 'bbas-ico--sm' ) {
		printf( '<svg class="bbas-ico %s" aria-hidden="true" focusable="false"><use href="#bbas-i-%s"></use></svg>', esc_attr( $extra_class ), esc_attr( self::icon_name( $name ) ) );
	}

	/**
	 * Print a chip.
	 *
	 * @param string $text Chip text.
	 * @param string $variant Colour variant.
	 */
	public static function render_chip( $text, $variant = 'blue' ) {
		printf( '<span class="bbas-chip bbas-chip--%s">%s</span>', esc_attr( self::chip_variant( $variant ) ), esc_html( $text ) );
	}

	/**
	 * Print a button-like link.
	 *
	 * @param string $url URL.
	 * @param string $label Label.
	 * @param string $icon Icon name.
	 * @param string $variant Button variant.
	 * @param bool   $new_tab Whether to open the link in a new tab.
	 * @param array  $data_attrs Extra data attributes. Null prints a bare attribute.
	 */
	public static function render_button_link( $url, $label, $icon = '', $variant = '', $new_tab = false, $data_attrs = array() ) {
		$class = 'bbas-btn' . ( '' !== $variant ? ' bbas-btn--' . $variant : '' );
		printf( '<a class="%s" href="%s"', esc_attr( $class ), esc_url( $url ) );
		if ( $new_tab ) {
			echo ' target="_blank" rel="noopener noreferrer"';
		}
		foreach ( $data_attrs as $name => $value ) {
			if ( ! preg_match( '/^data-[a-z0-9_-]+$/D', $name ) ) {
				continue;
			}
			printf( ' %s', esc_attr( $name ) );
			if ( null !== $value ) {
				printf( '="%s"', esc_attr( $value ) );
			}
		}
		echo '>';
		if ( '' !== $icon ) {
			self::render_icon( $icon );
		}
		printf( '<span>%s</span></a>', esc_html( $label ) );
	}

	/**
	 * Print a page heading title and details.
	 *
	 * @param array $args Title, sub, doc and optional chip text and variant.
	 */
	public static function render_pagehead_title( $args ) {
		$title = $args['title'] ?? '';
		$sub   = $args['sub'] ?? '';
		$doc   = $args['doc'] ?? '';

		printf( '<div><h1 class="bbas-pagehead-title">%s', esc_html( $title ) );
		if ( isset( $args['badge'] ) ) {
			echo ' ';
			self::render_chip( ...$args['badge'] );
		}
		echo '</h1>';
		if ( '' !== $sub ) {
			printf( '<div class="bbas-pagehead-sub">%s</div>', esc_html( $sub ) );
		}
		if ( '' !== $doc ) {
			self::render_doc_link( $doc );
		}
		echo '</div>';
	}

	/**
	 * Print the documentation link for a page heading.
	 *
	 * @param string $path Path or full URL.
	 */
	private static function render_doc_link( $path, $class = 'bbas-link bbas-pagehead-doc' ) {
		$url = self::documentation_url( $path );
		if ( '' === $url ) {
			return;
		}

		printf( '<a class="%s" href="%s" target="_blank" rel="noopener noreferrer">', esc_attr( $class ), esc_url( $url ) );
		esc_html_e( 'Read the documentation', 'botblocker-antispam' );
		echo ' ';
		self::render_icon( 'external', 'bbas-ico--xs' );
		echo '</a>';
	}

	/**
	 * Normalize a sprite icon name.
	 *
	 * @param string $name Icon name.
	 * @return string
	 */
	private static function icon_name( $name ) {
		$name = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $name );
		if ( '' === $name ) {
			$name = 'gear';
		}

		return $name;
	}

	/**
	 * Normalize a chip colour.
	 *
	 * @param string $variant Colour variant.
	 * @return string
	 */
	private static function chip_variant( $variant ) {
		$allowed = array( 'green', 'amber', 'red', 'violet', 'blue', 'addon' );

		return in_array( $variant, $allowed, true ) ? $variant : 'blue';
	}

	/**
	 * Resolve a documentation URL.
	 *
	 * @param string $path Path or full URL.
	 * @return string
	 */
	private static function documentation_url( $path ) {
		if ( ! defined( 'BOTBLOCKER_URL_DOCS' ) || '' === BOTBLOCKER_URL_DOCS ) {
			return '';
		}

		$url = BOTBLOCKER_URL_DOCS;
		if ( '' !== (string) $path && false === strpos( (string) $path, 'http' ) ) {
			$url = rtrim( BOTBLOCKER_URL_DOCS, '/' ) . '/#/' . rawurlencode( (string) $path );
		} elseif ( false !== strpos( (string) $path, 'http' ) ) {
			$url = (string) $path;
		}

		return $url;
	}

	/**
	 * Render one schema field.
	 *
	 * @param array $field Field definition.
	 * @param array $settings Settings.
	 * @return string
	 */
	public static function field( $field, $settings ) {
		$key   = $field['key'];
		$type  = isset( $field['type'] ) ? $field['type'] : 'text';
		$label = isset( $field['label'] ) ? $field['label'] : $key;
		$help  = isset( $field['help'] ) ? $field['help'] : '';
		$value = isset( $settings[ $key ] ) ? $settings[ $key ] : '';
		$id    = 'bbas-setting-' . $key;

		$attrs  = ' id="' . esc_attr( $id . '-row' ) . '" data-setting="' . esc_attr( $key ) . '" data-label="' . esc_attr( $label ) . '"';
		$attrs .= ' data-type="' . esc_attr( $type ) . '"';
		if ( ! empty( $field['condition'] ) ) {
			$attrs .= ' data-condition="' . esc_attr( (string) wp_json_encode( $field['condition'] ) ) . '"';
		}

		if ( 'toggle' === $type ) {
			return '<div class="bbas-togglerow"' . $attrs . '>'
				. '<div class="bbas-togglerow-main"><label class="bbas-togglerow-label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>'
				. ( '' !== $help ? '<div class="bbas-togglerow-desc">' . esc_html( $help ) . '</div>' : '' )
				. '</div>'
				. self::toggle( $key, (bool) $value, $id, '', $label )
				. '</div>';
		}

		$html  = '<label class="bbas-field"' . $attrs . '>';
		$html .= '<span class="bbas-field-label"><span>' . esc_html( $label ) . '</span>' . self::help( $help ) . '</span>';

		switch ( $type ) {
			case 'secret':
				$html .= '<span class="bbas-field-box"><input class="bbas-input bbas-input--mono" type="password" id="' . esc_attr( $id ) . '" name="bbas[' . esc_attr( $key ) . ']" value="" autocomplete="new-password" placeholder="•••••••• (leave blank to keep)" /></span>';
				$html .= '<span class="bbas-check"><input type="checkbox" name="bbas[' . esc_attr( $key ) . '_clear]" id="' . esc_attr( $id ) . '-clear" value="1" /> ' . esc_html__( 'Clear stored key', 'botblocker-antispam' ) . '</span>';
				break;

			case 'textarea':
			case 'list':
				$class = 'bbas-input bbas-input--textarea' . ( 'list' === $type ? ' bbas-input--mono' : '' );
				$html .= '<span class="bbas-field-box bbas-field-box--textarea"><textarea class="' . esc_attr( $class ) . '" id="' . esc_attr( $id ) . '" name="bbas[' . esc_attr( $key ) . ']" rows="' . ( 'list' === $type ? '6' : '4' ) . '" placeholder="' . esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : '' ) . '">' . esc_textarea( (string) $value ) . '</textarea></span>';
				if ( 'list' === $type ) {
					$lines = '' === trim( (string) $value ) ? 0 : count( preg_split( '/[\r\n]+/', trim( (string) $value ) ) );
					$html .= '<span class="bbas-field-desc"><span class="bbas-chip bbas-chip--kbd" data-line-count>' . esc_html( (string) $lines ) . '</span> ' . esc_html__( 'entries', 'botblocker-antispam' ) . '</span>';
				}
				break;

			case 'select':
				$html .= '<span class="bbas-field-box"><select class="bbas-input" id="' . esc_attr( $id ) . '" name="bbas[' . esc_attr( $key ) . ']">';
				foreach ( $field['options'] as $option_value => $option_label ) {
					$html .= '<option value="' . esc_attr( $option_value ) . '"' . selected( (string) $value, (string) $option_value, false ) . '>' . esc_html( $option_label ) . '</option>';
				}
				$html .= '</select></span>';
				break;

			case 'number':
				$html .= '<span class="bbas-field-box"><input class="bbas-input" type="number" id="' . esc_attr( $id ) . '" name="bbas[' . esc_attr( $key ) . ']" value="' . esc_attr( (string) $value ) . '" min="' . esc_attr( (string) $field['min'] ) . '" max="' . esc_attr( (string) $field['max'] ) . '" step="' . esc_attr( (string) $field['step'] ) . '"' . ( ! empty( $field['placeholder'] ) ? ' placeholder="' . esc_attr( $field['placeholder'] ) . '"' : '' ) . ' />';
				if ( ! empty( $field['unit'] ) ) {
					$html .= '<span class="bbas-field-suffix">' . esc_html( $field['unit'] ) . '</span>';
				}
				$html .= '</span>';
				break;

			case 'url':
			case 'email':
			case 'text':
			default:
				$input_type = 'url' === $type ? 'url' : ( 'email' === $type ? 'email' : 'text' );
				$html      .= '<input class="bbas-input" type="' . esc_attr( $input_type ) . '" id="' . esc_attr( $id ) . '" name="bbas[' . esc_attr( $key ) . ']" value="' . esc_attr( (string) $value ) . '" placeholder="' . esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : '' ) . '"' . ( ! empty( $field['maxlength'] ) ? ' maxlength="' . esc_attr( (string) $field['maxlength'] ) . '"' : '' ) . ' />';
				break;
		}

		$html .= '</label>';

		return $html;
	}

	/**
	 * AJAX toggle with hidden input.
	 *
	 * @param string $key     Key.
	 * @param bool   $checked State.
	 * @param string $id      Control id.
	 * @param string $color   Optional colour class.
	 * @param string $label   Accessible name.
	 * @return string
	 */
	public static function toggle( $key, $checked, $id = '', $color = '', $label = '' ) {
		$id    = '' !== $id ? $id : 'bbas-toggle-' . $key;
		$class = trim( 'bbas-toggle ' . $color . ( $checked ? ' is-on' : '' ) );
		$label = '' !== $label ? $label : __( 'Toggle setting', 'botblocker-antispam' );

		return '<span class="bbas-toggle-wrap">'
			. '<input type="hidden" name="bbas[' . esc_attr( $key ) . ']" value="' . ( $checked ? '1' : '0' ) . '" data-bbas-toggle-input="' . esc_attr( $key ) . '" />'
			. '<button type="button" id="' . esc_attr( $id ) . '" class="' . esc_attr( $class ) . '" role="switch" aria-checked="' . ( $checked ? 'true' : 'false' ) . '" aria-label="' . esc_attr( $label ) . '" data-bbas-toggle data-key="' . esc_attr( $key ) . '" data-value="' . ( $checked ? '1' : '0' ) . '"><span class="bbas-toggle-knob"></span></button>'
			. '</span>';
	}

	/**
	 * Human form type label.
	 *
	 * @param string $type Raw type.
	 * @return string
	 */
	public static function form_label( $type ) {
		$map = array(
			'comment'      => __( 'Comment', 'botblocker-antispam' ),
			'registration' => __( 'Registration', 'botblocker-antispam' ),
			'cf7'          => __( 'Contact Form 7', 'botblocker-antispam' ),
			'wpforms'      => __( 'WPForms', 'botblocker-antispam' ),
			'elementor'    => __( 'Elementor', 'botblocker-antispam' ),
			'gravity'      => __( 'Gravity Forms', 'botblocker-antispam' ),
			'ninja'        => __( 'Ninja Forms', 'botblocker-antispam' ),
			'fluent'       => __( 'Fluent Forms', 'botblocker-antispam' ),
			'forminator'   => __( 'Forminator', 'botblocker-antispam' ),
			'woocommerce'  => __( 'WooCommerce', 'botblocker-antispam' ),
			'bbpress'      => __( 'bbPress', 'botblocker-antispam' ),
			'buddypress'   => __( 'BuddyPress', 'botblocker-antispam' ),
			'newsletter'   => __( 'Newsletter', 'botblocker-antispam' ),
			'external'     => __( 'Custom form', 'botblocker-antispam' ),
		);

		return isset( $map[ $type ] ) ? $map[ $type ] : ucfirst( (string) $type );
	}

	/**
	 * Method label.
	 *
	 * @param string $method Raw method.
	 * @return string
	 */
	public static function method_label( $method ) {
		$map = array(
			'local'      => __( 'Local', 'botblocker-antispam' ),
			'manual'     => __( 'Manual', 'botblocker-antispam' ),
			'ai'         => BotBlocker_Settings_Schema::ai_ui_enabled() ? __( 'AI', 'botblocker-antispam' ) : __( 'External', 'botblocker-antispam' ),
			'classifier' => __( 'Classifier', 'botblocker-antispam' ),
			'rate_limit' => __( 'Rate limit', 'botblocker-antispam' ),
			'allowlist'  => __( 'Allowlist', 'botblocker-antispam' ),
			'blocklist'  => __( 'Blocklist', 'botblocker-antispam' ),
			'dnsbl'      => __( 'DNSBL', 'botblocker-antispam' ),
		);

		return isset( $map[ $method ] ) ? $map[ $method ] : ucfirst( (string) $method );
	}

	/**
	 * Tooltip.
	 *
	 * @param string $text Text.
	 */
	public static function render_help( $text ) {
		if ( '' === (string) $text ) {
			return;
		}

		printf( '<span class="bbas-help"><span class="bbas-help-q" role="button" tabindex="0" aria-label="%s">?</span><span class="bbas-help-tip">%s</span></span>', esc_attr__( 'Help', 'botblocker-antispam' ), esc_html( $text ) );
	}

	/**
	 * AJAX toggle with hidden input.
	 *
	 * @param string $key     Key.
	 * @param bool   $checked State.
	 * @param string $id      Control id.
	 * @param string $color   Optional colour class.
	 * @param string $label   Accessible name.
	 */
	public static function render_toggle( $key, $checked, $id = '', $color = '', $label = '' ) {
		$id    = '' !== $id ? $id : 'bbas-toggle-' . $key;
		$class = trim( 'bbas-toggle ' . $color . ( $checked ? ' is-on' : '' ) );
		$label = '' !== $label ? $label : __( 'Toggle setting', 'botblocker-antispam' );

		printf( '<span class="bbas-toggle-wrap"><input type="hidden" name="bbas[%s]" value="%s" data-bbas-toggle-input="%s" /><button type="button" id="%s" class="%s" role="switch" aria-checked="%s" aria-label="%s" data-bbas-toggle data-key="%s" data-value="%s"><span class="bbas-toggle-knob"></span></button></span>', esc_attr( $key ), ( $checked ? '1' : '0' ), esc_attr( $key ), esc_attr( $id ), esc_attr( $class ), ( $checked ? 'true' : 'false' ), esc_attr( $label ), esc_attr( $key ), ( $checked ? '1' : '0' ) );
	}

	/**
	 * Toggle row used in the rail.
	 *
	 * @param string $key     Key.
	 * @param bool   $checked State.
	 * @param string $label   Label.
	 * @param string $help    Help.
	 */
	public static function render_toggle_row( $key, $checked, $label, $help = '' ) {
		echo '<div class="bbas-statline">';
		self::render_toggle( $key, $checked, '', '', $label );
		printf( '<span class="bbas-statline-label">%s</span>', esc_html( $label ) );
		self::render_help( $help );
		echo '</div>';
	}

	/**
	 * Quick link card.
	 *
	 * @param array $args Title, sub, icon, url, accent.
	 */
	public static function render_quick_link( $args ) {
		$accent = isset( $args['accent'] ) ? $args['accent'] : 'blue';

		printf( '<a class="bbas-card bbas-ql" href="%s"><span class="bbas-ql-ic bbas-acc-%s">', esc_url( $args['url'] ), esc_attr( $accent ) );
		self::render_icon( $args['icon'], 'bbas-ico--md' );
		printf( '</span><span class="bbas-ql-body"><span class="bbas-ql-title">%s</span><span class="bbas-ql-sub">%s</span></span><span class="bbas-ql-arr bbas-dim">', esc_html( $args['title'] ), esc_html( $args['sub'] ) );
		self::render_icon( 'arrowR', 'bbas-ico--sm' );
		echo '</span></a>';
	}

	/**
	 * Gauge.
	 *
	 * @param int    $score Score.
	 * @param string $label Label.
	 */
	public static function render_gauge( $score, $label ) {
		$score = max( 0, min( 100, (int) $score ) );
		$color = BotBlocker_Health::color_class( $score );

		printf( '<div class="bbas-gauge %s" style="background: conic-gradient(var(--bbas-gauge-color) 0 %s%%, var(--bbas-s3) %s%% 100%%);"><div class="bbas-gauge-inner"><span class="bbas-gauge-n">%s%%</span><span class="bbas-gauge-lbl">%s</span></div></div>', esc_attr( $color ), esc_attr( (string) $score ), esc_attr( (string) $score ), esc_html( (string) $score ), esc_html( $label ) );
	}

	/**
	 * Empty state.
	 *
	 * @param string $text Text.
	 * @param string $icon Icon.
	 * @param string $size Size.
	 */
	public static function render_empty_state( $text, $icon = 'search', $size = 'md' ) {
		printf( '<div class="bbas-ph bbas-ph--%s bbas-col bbas-g-2" style="align-items:center;">', esc_attr( $size ) );
		self::render_icon( $icon, 'bbas-ico--lg' );
		printf( '<span>%s</span></div>', esc_html( $text ) );
	}

	/**
	 * Copy button.
	 *
	 * @param string $text Text to copy.
	 * @param string $label Accessible label.
	 */
	public static function render_copy_button( $text, $label = '' ) {
		$label = '' !== $label ? $label : __( 'Copy', 'botblocker-antispam' );

		printf( '<button type="button" class="bbas-btn bbas-btn--ghost bbas-btn--icon" data-bbas-copy="%s" aria-label="%s">', esc_attr( $text ), esc_attr( $label ) );
		self::render_icon( 'copy', 'bbas-ico--sm' );
		echo '</button>';
	}

	/**
	 * WordPress notice for inline use.
	 *
	 * @param string $message Message.
	 * @param string $type    info|success|warning|danger.
	 */
	public static function render_alert( $message, $type = 'info' ) {
		printf( '<div class="bbas-alert bbas-alert--%s" role="status">%s</div>', esc_attr( $type ), esc_html( $message ) );
	}

	/**
	 * Render one schema field.
	 *
	 * @param array $field Field definition.
	 * @param array $settings Settings.
	 */
	public static function render_field( $field, $settings ) {
		$key   = $field['key'];
		$type  = isset( $field['type'] ) ? $field['type'] : 'text';
		$label = isset( $field['label'] ) ? $field['label'] : $key;
		$help  = isset( $field['help'] ) ? $field['help'] : '';
		$value = isset( $settings[ $key ] ) ? $settings[ $key ] : '';
		$id    = 'bbas-setting-' . $key;

		$wrapper_class = 'toggle' === $type ? 'bbas-togglerow' : 'bbas-field';
		printf( '<%s class="%s" id="%s" data-setting="%s" data-label="%s" data-type="%s"',
			'toggle' === $type ? 'div' : 'label', esc_attr( $wrapper_class ), esc_attr( $id . '-row' ), esc_attr( $key ), esc_attr( $label ), esc_attr( $type ) );
		if ( ! empty( $field['condition'] ) ) {
			printf( ' data-condition="%s"', esc_attr( (string) wp_json_encode( $field['condition'] ) ) );
		}
		echo '>';

		if ( 'toggle' === $type ) {
			printf( '<div class="bbas-togglerow-main"><label class="bbas-togglerow-label" for="%s">%s</label>', esc_attr( $id ), esc_html( $label ) );
			if ( '' !== $help ) {
				printf( '<div class="bbas-togglerow-desc">%s</div>', esc_html( $help ) );
			}
			echo '</div>';
			self::render_toggle( $key, (bool) $value, $id, '', $label );
			echo '</div>';
			return;
		}

		printf( '<span class="bbas-field-label"><span>%s</span>', esc_html( $label ) );
		self::render_help( $help );
		echo '</span>';

		switch ( $type ) {
			case 'secret':
				printf( '<span class="bbas-field-box"><input class="bbas-input bbas-input--mono" type="password" id="%s" name="bbas[%s]" value="" autocomplete="new-password" placeholder="•••••••• (leave blank to keep)" /></span>', esc_attr( $id ), esc_attr( $key ) );
				printf( '<span class="bbas-check"><input type="checkbox" name="bbas[%s_clear]" id="%s-clear" value="1" /> %s</span>', esc_attr( $key ), esc_attr( $id ), esc_html__( 'Clear stored key', 'botblocker-antispam' ) );
				break;

			case 'textarea':
			case 'list':
				$class = 'bbas-input bbas-input--textarea' . ( 'list' === $type ? ' bbas-input--mono' : '' );
				printf( '<span class="bbas-field-box bbas-field-box--textarea"><textarea class="%s" id="%s" name="bbas[%s]" rows="%s" placeholder="%s">%s</textarea></span>', esc_attr( $class ), esc_attr( $id ), esc_attr( $key ), ( 'list' === $type ? '6' : '4' ), esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : '' ), esc_textarea( (string) $value ) );
				if ( 'list' === $type ) {
					$lines = '' === trim( (string) $value ) ? 0 : count( preg_split( '/[\r\n]+/', trim( (string) $value ) ) );
					printf( '<span class="bbas-field-desc"><span class="bbas-chip bbas-chip--kbd" data-line-count>%s</span> %s</span>', esc_html( (string) $lines ), esc_html__( 'entries', 'botblocker-antispam' ) );
				}
				break;

			case 'select':
				printf( '<span class="bbas-field-box"><select class="bbas-input" id="%s" name="bbas[%s]">', esc_attr( $id ), esc_attr( $key ) );
				foreach ( $field['options'] as $option_value => $option_label ) {
					printf( '<option value="%s"', esc_attr( $option_value ) );
					selected( (string) $value, (string) $option_value );
					printf( '>%s</option>', esc_html( $option_label ) );
				}
				echo '</select></span>';
				break;

			case 'number':
				printf( '<span class="bbas-field-box"><input class="bbas-input" type="number" id="%s" name="bbas[%s]" value="%s" min="%s" max="%s" step="%s" placeholder="%s" />', esc_attr( $id ), esc_attr( $key ), esc_attr( (string) $value ), esc_attr( (string) $field['min'] ), esc_attr( (string) $field['max'] ), esc_attr( (string) $field['step'] ), esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : '' ) );
				if ( ! empty( $field['unit'] ) ) {
					printf( '<span class="bbas-field-suffix">%s</span>', esc_html( $field['unit'] ) );
				}
				echo '</span>';
				break;

			case 'url':
			case 'email':
			case 'text':
			default:
				$input_type = 'url' === $type ? 'url' : ( 'email' === $type ? 'email' : 'text' );
				printf( '<input class="bbas-input" type="%s" id="%s" name="bbas[%s]" value="%s" placeholder="%s"', esc_attr( $input_type ), esc_attr( $id ), esc_attr( $key ), esc_attr( (string) $value ), esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : '' ) );
				if ( ! empty( $field['maxlength'] ) ) {
					printf( ' maxlength="%s"', esc_attr( (string) $field['maxlength'] ) );
				}
				echo ' />';
				break;
		}

		echo '</label>';
	}

	/**
	 * Info column used inside protect-layout.
	 *
	 * @param array $args Icon file, title, description, notes, doc.
	 */
	public static function render_info_column( $args ) {
		$icon  = isset( $args['icon'] ) ? (string) $args['icon'] : '';
		$title = isset( $args['title'] ) ? (string) $args['title'] : '';
		$desc  = isset( $args['description'] ) ? (string) $args['description'] : '';
		$notes = isset( $args['notes'] ) && is_array( $args['notes'] ) ? $args['notes'] : array();
		$doc   = isset( $args['doc'] ) ? (string) $args['doc'] : '';

		echo '<aside class="bbas-infocol">';
		if ( '' !== $icon ) {
			printf( '<div class="bbas-infocol-ic"><img src="%s" width="24" height="24" alt="" aria-hidden="true" /></div>', esc_url( BOTBLOCKER_PLUGIN_URL . 'admin/img/settings/' . $icon ) );
		}
		echo '<div class="bbas-infocol-body">';
		printf( '<h2 class="bbas-section-title bbas-fs-md bbas-tx">%s</h2>', esc_html( $title ) );
		if ( '' !== $desc ) {
			printf( '<p class="bbas-infocol-desc bbas-mt-2">%s</p>', esc_html( $desc ) );
		}
		foreach ( $notes as $note ) {
			$type = isset( $note['type'] ) ? $note['type'] : 'info';
			$type = 'warning' === $type ? 'warn' : $type;
			printf( '<div class="bbas-infocol-note bbas-infocol-note--%s">%s</div>', esc_attr( $type ), esc_html( $note['text'] ) );
		}
		if ( '' !== $doc && '' !== self::documentation_url( $doc ) ) {
			echo '<div class="bbas-infocol-doc">';
			self::render_doc_link( $doc, 'bbas-link bbas-fs-xs' );
			echo '</div>';
		}
		echo '<div class="bbas-infocol-version">';
		printf(
			/* translators: %s: plugin version */
			esc_html__( 'Antispam by BotBlocker %s', 'botblocker-antispam' ),
			esc_html( BOTBLOCKER_VERSION )
		);
		echo '</div></div></aside>';
	}

	/**
	 * Checklist row.
	 *
	 * @param array $item Item.
	 */
	public static function render_checklist_item( $item ) {
		$state = isset( $item['state'] ) ? $item['state'] : 'off';
		$class = 'bbas-status bbas-status--' . ( 'ok' === $state ? 'ok' : ( 'warn' === $state ? 'warn' : 'off' ) );
		$icon  = 'ok' === $state ? 'check' : ( 'warn' === $state ? 'warning' : 'x' );

		if ( ! empty( $item['link'] ) ) {
			printf( '<a class="%s" href="%s" style="text-decoration:none;">', esc_attr( $class ), esc_url( $item['link'] ) );
		} else {
			printf( '<div class="%s">', esc_attr( $class ) );
		}

		echo '<span class="bbas-status-ic">';
		self::render_icon( $icon );
		echo '</span>';
		printf( '<span class="bbas-status-label">%s', esc_html( $item['label'] ) );
		if ( 0 === (int) $item['weight'] ) {
			printf( ' <span class="bbas-chip bbas-chip--violet">%s</span>', esc_html__( 'Optional', 'botblocker-antispam' ) );
		}
		if ( ! empty( $item['hint'] ) ) {
			printf( '<span class="bbas-dim bbas-fs-2xs" style="display:block;">%s</span>', esc_html( $item['hint'] ) );
		}
		echo '</span>';

		if ( ! empty( $item['link'] ) ) {
			self::render_icon( 'arrowR', 'bbas-ico--xs bbas-ml-auto' );
			echo '</a>';
		} else {
			echo '</div>';
		}
	}

	/**
	 * Two-column field row.
	 *
	 * @param array $fields   Field definitions.
	 * @param array $settings Current settings.
	 */
	public static function render_field_pair( array $fields, array $settings ) {
		echo '<div class="bbas-field-pair">';
		foreach ( $fields as $field ) {
			self::render_field( $field, $settings );
		}
		echo '</div>';
	}
}
