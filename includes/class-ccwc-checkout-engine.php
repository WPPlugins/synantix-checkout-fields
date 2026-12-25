<?php
/**
 * WooCommerce checkout field modification, rendering, validation & HPOS saving.
 *
 * @package Checkout_Control_WC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Applies the saved field configuration to the WooCommerce checkout.
 */
class CCWC_Checkout_Engine {

	/**
	 * Sections WooCommerce renders and validates natively.
	 */
	const NATIVE_SECTIONS = array( 'billing', 'shipping', 'order' );

	/**
	 * Register WooCommerce checkout hooks.
	 */
	public function __construct() {
		add_filter( 'woocommerce_checkout_fields', array( $this, 'filter_checkout_fields' ), 999 );
		add_filter( 'woocommerce_billing_fields', array( $this, 'filter_billing_fields' ), 999, 2 );
		add_filter( 'woocommerce_shipping_fields', array( $this, 'filter_shipping_fields' ), 999, 2 );
		add_filter( 'woocommerce_get_country_locale', array( $this, 'filter_country_locale' ), 999 );

		// Custom Free field renderers.
		add_filter( 'woocommerce_form_field_heading', array( $this, 'render_heading_field' ), 10, 4 );
		add_filter( 'woocommerce_form_field_html', array( $this, 'render_html_field' ), 10, 4 );
		add_filter( 'woocommerce_form_field_hidden', array( $this, 'render_hidden_field' ), 10, 4 );

		// Validation & HPOS persistence.
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate_checkout_fields' ), 20, 2 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save_order_meta' ), 20, 2 );

		// Frontend assets on checkout.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
	}

	/**
	 * Enqueue frontend CSS and JS strictly on checkout / my-account address edit.
	 */
	public function enqueue_frontend_assets() {
		if ( ! function_exists( 'is_checkout' ) || ( ! is_checkout() && ! is_wc_endpoint_url( 'edit-address' ) ) ) {
			return;
		}

		wp_enqueue_style(
			'ccwc-frontend',
			CCWC_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			CCWC_VERSION
		);

		wp_enqueue_script(
			'ccwc-frontend',
			CCWC_PLUGIN_URL . 'assets/js/frontend.js',
			array( 'jquery' ),
			CCWC_VERSION,
			true
		);
	}

	/**
	 * Main filter for woocommerce_checkout_fields.
	 *
	 * @param array<string, array<string, array<string, mixed>>> $wc_fields WC fields.
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	public function filter_checkout_fields( $wc_fields ) {
		if ( apply_filters( 'ccwc_bypass_checkout_filter', false ) ) {
			return $wc_fields;
		}

		$settings = CCWC_Defaults::get_settings();
		if ( empty( $settings['fields'] ) ) {
			return $wc_fields;
		}

		foreach ( array( 'billing', 'shipping', 'order' ) as $section ) {
			if ( ! isset( $settings['fields'][ $section ] ) ) {
				continue;
			}
			$existing              = isset( $wc_fields[ $section ] ) ? $wc_fields[ $section ] : array();
			$wc_fields[ $section ] = $this->apply_section_config( $existing, $settings['fields'][ $section ], $section );
		}

		return $wc_fields;
	}

	/**
	 * Also apply to My Account > Edit Address billing fields.
	 *
	 * @param array<string, array<string, mixed>> $fields  WC billing fields.
	 * @param string                              $country Country code.
	 * @return array<string, array<string, mixed>>
	 */
	public function filter_billing_fields( $fields, $country = '' ) {
		if ( apply_filters( 'ccwc_bypass_checkout_filter', false ) ) {
			return $fields;
		}
		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			return $fields;
		}
		$settings = CCWC_Defaults::get_settings();
		if ( empty( $settings['fields']['billing'] ) ) {
			return $fields;
		}
		return $this->apply_section_config( $fields, $settings['fields']['billing'], 'billing' );
	}

	/**
	 * Also apply to My Account > Edit Address shipping fields.
	 *
	 * @param array<string, array<string, mixed>> $fields  WC shipping fields.
	 * @param string                              $country Country code.
	 * @return array<string, array<string, mixed>>
	 */
	public function filter_shipping_fields( $fields, $country = '' ) {
		if ( apply_filters( 'ccwc_bypass_checkout_filter', false ) ) {
			return $fields;
		}
		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			return $fields;
		}
		$settings = CCWC_Defaults::get_settings();
		if ( empty( $settings['fields']['shipping'] ) ) {
			return $fields;
		}
		return $this->apply_section_config( $fields, $settings['fields']['shipping'], 'shipping' );
	}

	/**
	 * Prevent WooCommerce country locale JS from overwriting Checkout Fields explicit label/required/priority on address fields.
	 *
	 * @param array<string, array<string, array<string, mixed>>> $locale Country locale map.
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	public function filter_country_locale( $locale ) {
		if ( apply_filters( 'ccwc_bypass_checkout_filter', false ) ) {
			return $locale;
		}

		$settings = CCWC_Defaults::get_settings();
		if ( empty( $settings['fields']['billing'] ) ) {
			return $locale;
		}

		$base_defaults = array();
		$live          = CCWC_Defaults::get_wc_default_fields();
		if ( ! empty( $live['billing'] ) ) {
			foreach ( $live['billing'] as $live_field ) {
				$base_defaults[ $live_field['key'] ] = ! empty( $live_field['required'] );
			}
		}

		$overrides = array();
		foreach ( $settings['fields']['billing'] as $field ) {
			$short_key = str_replace( 'billing_', '', $field['key'] );
			if ( in_array( $short_key, array( 'address_1', 'address_2', 'city', 'state', 'postcode' ), true ) ) {
				$overrides[ $short_key ] = array(
					// Only force "required" when the merchant changed it from the store-country default,
					// so WooCommerce keeps its per-country rules (e.g. postcode) otherwise.
					'required' => ( isset( $base_defaults[ $field['key'] ] ) && ! empty( $field['required'] ) === $base_defaults[ $field['key'] ] ) ? null : ! empty( $field['required'] ),
					'priority' => (int) $field['priority'],
				);
			}
		}

		if ( empty( $overrides ) ) {
			return $locale;
		}

		foreach ( $locale as $country_code => $country_rules ) {
			foreach ( $overrides as $short_key => $rule ) {
				if ( isset( $locale[ $country_code ][ $short_key ] ) && empty( $locale[ $country_code ][ $short_key ]['hidden'] ) ) {
					$locale[ $country_code ][ $short_key ]['required'] = $rule['required'];
					$locale[ $country_code ][ $short_key ]['priority'] = $rule['priority'];
				}
			}
		}

		return $locale;
	}

	/**
	 * Transform a section's configured fields into WooCommerce field array format.
	 *
	 * @param array<string, array<string, mixed>> $wc_existing Existing WC fields.
	 * @param array<int, array<string, mixed>>    $configured  Saved fields.
	 * @param string                              $section     Section slug.
	 * @return array<string, array<string, mixed>>
	 */
	public function apply_section_config( $wc_existing, $configured, $section ) {
		$output          = array();
		$configured_keys = array();
		$is_pro          = (bool) apply_filters( 'ccwc_is_pro_active', false );
		$field_types     = CCWC_Field_Registry::get_field_types();

		foreach ( $configured as $raw_field ) {
			$field = CCWC_Defaults::normalize_field( $raw_field );
			$key   = $field['key'];
			if ( '' !== $key ) {
				$configured_keys[ $key ] = true;
			}

			if ( empty( $field['enabled'] ) ) {
				continue;
			}

			$type_meta = isset( $field_types[ $field['type'] ] ) ? $field_types[ $field['type'] ] : null;
			if ( $type_meta && ! empty( $type_meta['is_pro'] ) && ! $is_pro ) {
				continue;
			}

			$base = isset( $wc_existing[ $key ] ) ? $wc_existing[ $key ] : array();

			// Preserve dynamic third-party field types (e.g. BlueExpress 'city' selector)
			// unless the user explicitly changed it away from plain 'text', and safely fall back if plugin disabled.
			$render_type = $field['type'];
			$base_type   = isset( $base['type'] ) ? (string) $base['type'] : '';
			if ( '' !== $base_type && 'text' !== $base_type && 'text' === $render_type ) {
				$render_type = $base_type;
			}
			// A type registered by an add-on that is no longer active falls back to plain text.
			if ( ! isset( $field_types[ $render_type ] ) && '' === $base_type ) {
				$render_type = 'text';
			}
			if ( 'city' === $render_type && function_exists( 'has_filter' ) && ! has_filter( 'woocommerce_form_field_city' ) ) {
				$render_type = 'text';
			}

			$classes = is_array( $field['class'] ) ? $field['class'] : array();
			if ( 'half-first' === $field['width'] ) {
				$classes[] = 'form-row-first';
			} elseif ( 'half-last' === $field['width'] ) {
				$classes[] = 'form-row-last';
			} else {
				$classes[] = 'form-row-wide';
			}
			$classes[] = 'ccwc-field-wrapper';
			$classes[] = 'ccwc-type-' . $render_type;
			$classes   = array_values( array_unique( array_filter( $classes ) ) );

			$wc_def = array_merge(
				$base,
				array(
					'type'              => $render_type,
					'label'             => $field['label'],
					'placeholder'       => $field['placeholder'],
					'default'           => $field['default'],
					'description'       => $field['description'],
					'required'          => (bool) $field['required'],
					'priority'          => (int) $field['priority'],
					'class'             => $classes,
					'custom_attributes' => isset( $base['custom_attributes'] ) && is_array( $base['custom_attributes'] ) ? $base['custom_attributes'] : array(),
				)
			);

			if ( CCWC_Field_Registry::is_layout_type( $render_type ) ) {
				$wc_def['required'] = false;
			}

			if ( 'html' === $render_type ) {
				$wc_def['html_content'] = $field['html_content'];
			}

			if ( ! empty( $field['validate'] ) ) {
				$wc_def['validate'] = $field['validate'];
			}

			if ( ! empty( $field_types[ $render_type ]['has_options'] ) ) {
				if ( ! empty( $field['options'] ) ) {
					$opts = array();
					foreach ( $field['options'] as $opt ) {
						$opts[ $opt['value'] ] = $opt['label'];
					}
					$wc_def['options'] = $opts;
				} elseif ( ! empty( $base['options'] ) ) {
					$wc_def['options'] = $base['options'];
				}
			}

			if ( 'number' === $render_type && ! empty( $field['custom_attrs'] ) ) {
				foreach ( array( 'min', 'max', 'step' ) as $attr_key ) {
					if ( isset( $field['custom_attrs'][ $attr_key ] ) && '' !== $field['custom_attrs'][ $attr_key ] ) {
						$wc_def['custom_attributes'][ $attr_key ] = $field['custom_attrs'][ $attr_key ];
					}
				}
			}

			$wc_def['custom_attributes']['data-ccwc-key']     = $key;
			$wc_def['custom_attributes']['data-ccwc-section'] = $section;

			$wc_def = apply_filters( 'ccwc_prepare_wc_field', $wc_def, $field, $section );

			$output[ $key ] = $wc_def;
		}

		// Preserve any field injected dynamically by WooCommerce or third-party plugins (e.g. BlueExpress, gateways)
		// that was not explicitly removed or disabled inside Checkout Fields.
		foreach ( $wc_existing as $ext_key => $ext_def ) {
			if ( ! isset( $configured_keys[ $ext_key ] ) && ! isset( $output[ $ext_key ] ) ) {
				$output[ $ext_key ] = $ext_def;
			}
		}

		return $output;
	}

	/**
	 * Render Heading / Divider field.
	 *
	 * @param string               $field Unused default markup.
	 * @param string               $key   Field key.
	 * @param array<string, mixed> $args  Field arguments.
	 * @param mixed                $value Current value.
	 * @return string
	 */
	public function render_heading_field( $field, $key, $args, $value ) {
		$classes = ! empty( $args['class'] ) ? implode( ' ', array_map( 'esc_attr', $args['class'] ) ) : 'form-row-wide';
		$html    = '<div class="form-row ' . $classes . ' ccwc-heading-block" id="' . esc_attr( $key ) . '_field">';
		$html   .= '<h4 class="ccwc-heading-title">' . esc_html( $args['label'] ) . '</h4>';
		if ( ! empty( $args['description'] ) ) {
			$html .= '<p class="ccwc-heading-desc">' . esc_html( $args['description'] ) . '</p>';
		}
		$html .= '</div>';
		return $html;
	}

	/**
	 * Render HTML Info Banner field.
	 *
	 * @param string               $field Unused default markup.
	 * @param string               $key   Field key.
	 * @param array<string, mixed> $args  Field arguments.
	 * @param mixed                $value Current value.
	 * @return string
	 */
	public function render_html_field( $field, $key, $args, $value ) {
		$classes = ! empty( $args['class'] ) ? implode( ' ', array_map( 'esc_attr', $args['class'] ) ) : 'form-row-wide';
		$content = ! empty( $args['html_content'] ) ? $args['html_content'] : $args['description'];
		$html    = '<div class="form-row ' . $classes . ' ccwc-html-block" id="' . esc_attr( $key ) . '_field">';
		if ( ! empty( $args['label'] ) ) {
			$html .= '<div class="ccwc-html-title">' . esc_html( $args['label'] ) . '</div>';
		}
		$html .= '<div class="ccwc-html-body">' . wp_kses_post( $content ) . '</div>';
		$html .= '</div>';
		return $html;
	}

	/**
	 * Render Hidden input field.
	 *
	 * @param string               $field Unused default markup.
	 * @param string               $key   Field key.
	 * @param array<string, mixed> $args  Field arguments.
	 * @param mixed                $value Current value.
	 * @return string
	 */
	public function render_hidden_field( $field, $key, $args, $value ) {
		$val = '' !== $value ? $value : ( isset( $args['default'] ) ? $args['default'] : '' );
		return '<input type="hidden" name="' . esc_attr( $key ) . '" id="' . esc_attr( $key ) . '" value="' . esc_attr( $val ) . '" />';
	}

	/**
	 * Validate custom fields & respect Pro conditional visibility.
	 *
	 * @param array<string, mixed> $data   Posted checkout data.
	 * @param \WP_Error            $errors Checkout validation error object.
	 */
	public function validate_checkout_fields( $data, $errors ) {
		$settings   = CCWC_Defaults::get_settings();
		$all_fields = self::collect_active_fields( $settings );

		foreach ( $all_fields as $field ) {
			if ( ! self::is_field_processable( $field, $data ) ) {
				continue;
			}

			$key     = $field['key'];
			$visible = (bool) apply_filters( 'ccwc_is_field_conditionally_visible', true, $field, $data );

			if ( ! $visible ) {
				if ( $errors instanceof \WP_Error ) {
					$errors->remove( $key . '_required' );
				}
				continue;
			}

			$posted = self::get_posted_field_value( $key, $field, $data );
			$label  = $field['label'] ? $field['label'] : $key;

			// WooCommerce already enforces "required" on billing / shipping / order fields.
			// Only fields in other (Pro) sections need our own check.
			if ( ! empty( $field['required'] ) && ! $field['is_core'] && ! in_array( $field['section'], self::NATIVE_SECTIONS, true ) ) {
				$is_empty = is_array( $posted ) ? empty( $posted ) : ( '' === trim( (string) $posted ) );
				if ( $is_empty ) {
					$errors->add(
						'ccwc_required_' . $key,
						sprintf(
							/* translators: %s: Field label */
							__( '%s is a required field.', 'synantix-checkout-fields' ),
							'<strong>' . esc_html( $label ) . '</strong>'
						)
					);
					continue;
				}
			}

			if ( self::is_empty_value( $posted ) ) {
				do_action( 'ccwc_validate_checkout_field', $field, $posted, $data, $errors );
				continue;
			}

			$this->validate_value_format( $field, $posted, $label, $errors );

			do_action( 'ccwc_validate_checkout_field', $field, $posted, $data, $errors );
		}
	}

	/**
	 * Validate a non-empty posted value against the field type and configured options.
	 *
	 * @param array<string, mixed> $field  Normalized field.
	 * @param mixed                $posted Posted value.
	 * @param string               $label  Field label.
	 * @param \WP_Error            $errors Error collection.
	 */
	private function validate_value_format( $field, $posted, $label, $errors ) {
		$key  = $field['key'];
		$name = '<strong>' . esc_html( $label ) . '</strong>';

		$type_defs = CCWC_Field_Registry::get_field_types();
		if ( ! empty( $type_defs[ $field['type'] ]['has_options'] ) && ! empty( $field['options'] ) ) {
			$allowed = array();
			foreach ( $field['options'] as $opt ) {
				$allowed[] = (string) $opt['value'];
			}
			$values = is_array( $posted ) ? $posted : array( $posted );
			foreach ( $values as $value ) {
				if ( ! is_scalar( $value ) || ! in_array( (string) $value, $allowed, true ) ) {
					$errors->add(
						'ccwc_option_' . $key,
						sprintf(
							/* translators: %s: Field label */
							__( '%s has an invalid selection.', 'synantix-checkout-fields' ),
							$name
						)
					);
					return;
				}
			}
		}

		if ( 'email' === $field['type'] && ( ! is_string( $posted ) || ! is_email( $posted ) ) ) {
			$errors->add(
				'ccwc_email_' . $key,
				sprintf(
					/* translators: %s: Field label */
					__( '%s must be a valid email address.', 'synantix-checkout-fields' ),
					$name
				)
			);
			return;
		}

		if ( 'number' === $field['type'] ) {
			if ( ! is_numeric( $posted ) ) {
				$errors->add(
					'ccwc_number_' . $key,
					sprintf(
						/* translators: %s: Field label */
						__( '%s must be a number.', 'synantix-checkout-fields' ),
						$name
					)
				);
				return;
			}

			$num = (float) $posted;
			$min = isset( $field['custom_attrs']['min'] ) ? $field['custom_attrs']['min'] : '';
			$max = isset( $field['custom_attrs']['max'] ) ? $field['custom_attrs']['max'] : '';
			if ( '' !== $min && $num < (float) $min ) {
				$errors->add(
					'ccwc_min_' . $key,
					sprintf(
						/* translators: 1: Field label, 2: Minimum value */
						__( '%1$s must be greater than or equal to %2$s.', 'synantix-checkout-fields' ),
						$name,
						esc_html( $min )
					)
				);
			}
			if ( '' !== $max && $num > (float) $max ) {
				$errors->add(
					'ccwc_max_' . $key,
					sprintf(
						/* translators: 1: Field label, 2: Maximum value */
						__( '%1$s must be less than or equal to %2$s.', 'synantix-checkout-fields' ),
						$name,
						esc_html( $max )
					)
				);
			}
		}
	}

	/**
	 * Whether a value counts as "not filled in".
	 *
	 * @param mixed $value Posted value.
	 * @return bool
	 */
	private static function is_empty_value( $value ) {
		return is_array( $value ) ? empty( $value ) : ( '' === trim( (string) $value ) );
	}

	/**
	 * Whether a field takes part in validation / persistence for this checkout submission.
	 * Skips layout types, disabled fields, fields WooCommerce did not render (shipping when
	 * "ship to a different address" is off) and Pro-only types when Pro is inactive.
	 *
	 * @param array<string, mixed> $field Normalized field.
	 * @param array<string, mixed> $data  Posted checkout data.
	 * @return bool
	 */
	private static function is_field_processable( $field, $data ) {
		if ( empty( $field['enabled'] ) || CCWC_Field_Registry::is_layout_type( $field['type'] ) ) {
			return false;
		}

		if ( 'shipping' === $field['section'] ) {
			// Mirrors WC_Checkout::maybe_skip_fieldset().
			if ( empty( $data['ship_to_different_address'] ) ) {
				return false;
			}
			if ( function_exists( 'WC' ) && WC()->cart && ! WC()->cart->needs_shipping_address() ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Persist custom fields cleanly onto the WC_Order (HPOS compatible).
	 *
	 * @param \WC_Order            $order Order object.
	 * @param array<string, mixed> $data  Posted checkout data.
	 */
	public function save_order_meta( $order, $data ) {
		$settings   = CCWC_Defaults::get_settings();
		$all_fields = self::collect_active_fields( $settings );
		$snapshot   = array();

		foreach ( $all_fields as $field ) {
			if ( ! self::is_field_processable( $field, $data ) ) {
				continue;
			}
			// Never let a custom field overwrite WooCommerce / internal order meta.
			if ( ! empty( $field['is_core'] ) || 0 === strpos( $field['key'], '_' ) ) {
				continue;
			}

			$visible = (bool) apply_filters( 'ccwc_is_field_conditionally_visible', true, $field, $data );
			if ( ! $visible ) {
				continue;
			}

			$key    = $field['key'];
			$posted = self::get_posted_field_value( $key, $field, $data );
			$clean  = self::sanitize_field_value( $posted, $field );

			if ( '' === $clean || ( is_array( $clean ) && empty( $clean ) ) ) {
				continue;
			}

			$order->update_meta_data( $key, $clean );

			$display_value    = self::format_display_value( $clean, $field );
			$snapshot[ $key ] = array(
				'key'              => $key,
				'label'            => $field['label'],
				'type'             => $field['type'],
				'section'          => $field['section'],
				'value'            => $clean,
				'display_value'    => $display_value,
				'show_in_email'    => ! empty( $field['show_in_email'] ),
				'show_in_order'    => ! empty( $field['show_in_order'] ),
				'show_in_thankyou' => ! empty( $field['show_in_thankyou'] ),
			);
		}

		if ( ! empty( $snapshot ) ) {
			$order->update_meta_data( '_ccwc_order_fields_snapshot', $snapshot );
		}
	}

	/**
	 * Collect all active fields across standard sections + Pro custom sections.
	 *
	 * @param array<string, mixed> $settings Saved settings.
	 * @return array<int, array<string, mixed>>
	 */
	public static function collect_active_fields( $settings ) {
		$collected   = array();
		$is_pro      = (bool) apply_filters( 'ccwc_is_pro_active', false );
		$field_types = CCWC_Field_Registry::get_field_types();

		if ( ! empty( $settings['fields'] ) && is_array( $settings['fields'] ) ) {
			foreach ( $settings['fields'] as $section_id => $section_fields ) {
				if ( ! is_array( $section_fields ) ) {
					continue;
				}
				// Custom sections only exist (and render) when Pro is active.
				if ( ! $is_pro && ! in_array( $section_id, self::NATIVE_SECTIONS, true ) ) {
					continue;
				}
				foreach ( $section_fields as $field ) {
					$field = CCWC_Defaults::normalize_field( $field );
					if ( ! $is_pro && ! empty( $field_types[ $field['type'] ]['is_pro'] ) ) {
						continue;
					}
					$collected[] = $field;
				}
			}
		}
		return apply_filters( 'ccwc_collected_active_fields', $collected, $settings );
	}

	/**
	 * Extract posted value safely from WC checkout data or $_POST.
	 *
	 * @param string               $key   Field key.
	 * @param array<string, mixed> $field Normalized field.
	 * @param array<string, mixed> $data  Posted checkout data.
	 * @return mixed
	 */
	public static function get_posted_field_value( $key, $field, $data = array() ) {
		if ( isset( $data[ $key ] ) ) {
			return ( is_array( $data[ $key ] ) && ! self::accepts_array( $field ) ) ? '' : $data[ $key ];
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( isset( $_POST[ $key ] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$raw = map_deep( wp_unslash( $_POST[ $key ] ), 'sanitize_textarea_field' );
			// Only multi-value fields may post arrays.
			if ( is_array( $raw ) && ! self::accepts_array( $field ) ) {
				return '';
			}
			return $raw;
		}
		return '';
	}

	/**
	 * Whether a field type may post several values (an add-on can enable this).
	 *
	 * @param array<string, mixed> $field Normalized field.
	 * @return bool
	 */
	private static function accepts_array( $field ) {
		return (bool) apply_filters( 'ccwc_field_accepts_array', false, $field );
	}

	/**
	 * Sanitize value according to field type.
	 *
	 * @param mixed                $value Posted value.
	 * @param array<string, mixed> $field Normalized field.
	 * @return string|array<int, string>
	 */
	public static function sanitize_field_value( $value, $field ) {
		// Add-ons sanitize the value of the field types they register; non-null short-circuits.
		$custom = apply_filters( 'ccwc_sanitize_field_value', null, $value, $field );
		if ( null !== $custom ) {
			return $custom;
		}

		switch ( $field['type'] ) {
			case 'textarea':
				return sanitize_textarea_field( (string) $value );
			case 'email':
				return sanitize_email( (string) $value );
			case 'checkbox':
				return ! empty( $value ) ? '1' : '';
			default:
				return sanitize_text_field( (string) $value );
		}
	}

	/**
	 * Convert stored value into human-readable text.
	 *
	 * @param mixed                $value Stored value.
	 * @param array<string, mixed> $field Normalized field.
	 * @return string
	 */
	public static function format_display_value( $value, $field ) {
		if ( 'checkbox' === $field['type'] ) {
			return ! empty( $value ) ? __( 'Yes', 'synantix-checkout-fields' ) : __( 'No', 'synantix-checkout-fields' );
		}

		$type_defs = CCWC_Field_Registry::get_field_types();
		if ( ! empty( $type_defs[ $field['type'] ]['has_options'] ) && ! empty( $field['options'] ) ) {
			$map = array();
			foreach ( $field['options'] as $opt ) {
				$map[ $opt['value'] ] = $opt['label'];
			}
			if ( is_array( $value ) ) {
				$labels = array();
				foreach ( $value as $item ) {
					$labels[] = isset( $map[ $item ] ) ? $map[ $item ] : $item;
				}
				return implode( ', ', $labels );
			}
			return isset( $map[ (string) $value ] ) ? $map[ (string) $value ] : (string) $value;
		}

		if ( is_array( $value ) ) {
			return implode( ', ', $value );
		}

		return (string) $value;
	}
}
