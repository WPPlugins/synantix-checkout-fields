<?php
/**
 * Default WooCommerce fields & settings storage helpers.
 *
 * @package Checkout_Control_WC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default WooCommerce fields and settings helpers.
 */
class CCWC_Defaults {

	/**
	 * Core WooCommerce checkout field keys that cannot be permanently deleted (only disabled).
	 *
	 * @return array<string, string[]>
	 */
	public static function core_field_keys() {
		return array(
			'billing'  => array(
				'billing_first_name',
				'billing_last_name',
				'billing_company',
				'billing_country',
				'billing_address_1',
				'billing_address_2',
				'billing_city',
				'billing_state',
				'billing_postcode',
				'billing_phone',
				'billing_email',
			),
			'shipping' => array(
				'shipping_first_name',
				'shipping_last_name',
				'shipping_company',
				'shipping_country',
				'shipping_address_1',
				'shipping_address_2',
				'shipping_city',
				'shipping_state',
				'shipping_postcode',
			),
			'order'    => array(
				'order_comments',
			),
		);
	}

	/**
	 * Core fields commonly required by WooCommerce and courier plugins for shipping templates.
	 *
	 * @return string[]
	 */
	public static function essential_shipping_keys() {
		return array(
			'billing_first_name',
			'billing_last_name',
			'billing_country',
			'billing_address_1',
			'billing_city',
			'billing_state',
			'billing_phone',
			'billing_email',
			'shipping_first_name',
			'shipping_last_name',
			'shipping_country',
			'shipping_address_1',
			'shipping_city',
			'shipping_state',
		);
	}

	/**
	 * Fetch live default WooCommerce fields without our overrides.
	 *
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	public static function get_wc_default_fields() {
		if ( ! function_exists( 'WC' ) || ! WC()->countries ) {
			return self::fallback_defaults();
		}

		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}

		$base_country = WC()->countries->get_base_country();

		add_filter( 'ccwc_bypass_checkout_filter', '__return_true' );
		try {
			$wc_billing  = WC()->countries->get_address_fields( $base_country, 'billing_' );
			$wc_shipping = WC()->countries->get_address_fields( $base_country, 'shipping_' );
		} finally {
			remove_filter( 'ccwc_bypass_checkout_filter', '__return_true' );
		}

		$wc_order = array(
			'order_comments' => array(
				'type'        => 'textarea',
				'class'       => array( 'notes' ),
				'label'       => __( 'Order notes', 'synantix-checkout-fields' ),
				'placeholder' => __( 'Notes about your order, e.g. special notes for delivery.', 'synantix-checkout-fields' ),
				'priority'    => 10,
				'required'    => false,
			),
		);

		$cache = array(
			'billing'  => self::normalize_wc_section( $wc_billing, 'billing' ),
			'shipping' => self::normalize_wc_section( $wc_shipping, 'shipping' ),
			'order'    => self::normalize_wc_section( $wc_order, 'order' ),
		);

		return $cache;
	}

	/**
	 * Fallback defaults when WC()->countries is unavailable (e.g. CLI tests).
	 *
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	public static function fallback_defaults() {
		$billing = array(
			'billing_first_name' => array(
				'label'    => __( 'First name', 'synantix-checkout-fields' ),
				'required' => true,
				'class'    => array( 'form-row-first' ),
				'priority' => 10,
			),
			'billing_last_name'  => array(
				'label'    => __( 'Last name', 'synantix-checkout-fields' ),
				'required' => true,
				'class'    => array( 'form-row-last' ),
				'priority' => 20,
			),
			'billing_company'    => array(
				'label'    => __( 'Company name', 'synantix-checkout-fields' ),
				'required' => false,
				'class'    => array( 'form-row-wide' ),
				'priority' => 30,
			),
			'billing_country'    => array(
				'label'    => __( 'Country / Region', 'synantix-checkout-fields' ),
				'type'     => 'country',
				'required' => true,
				'class'    => array( 'form-row-wide' ),
				'priority' => 40,
			),
			'billing_address_1'  => array(
				'label'    => __( 'Street address', 'synantix-checkout-fields' ),
				'required' => true,
				'class'    => array( 'form-row-wide' ),
				'priority' => 50,
			),
			'billing_address_2'  => array(
				'label'    => __( 'Apartment, suite, etc.', 'synantix-checkout-fields' ),
				'required' => false,
				'class'    => array( 'form-row-wide' ),
				'priority' => 60,
			),
			'billing_state'      => array(
				'label'    => __( 'State / Region', 'synantix-checkout-fields' ),
				'type'     => 'state',
				'required' => true,
				'class'    => array( 'form-row-wide' ),
				'priority' => 70,
			),
			'billing_city'       => array(
				'label'    => __( 'Town / City', 'synantix-checkout-fields' ),
				'required' => true,
				'class'    => array( 'form-row-wide' ),
				'priority' => 80,
			),
			'billing_postcode'   => array(
				'label'    => __( 'Postcode / ZIP', 'synantix-checkout-fields' ),
				'required' => false,
				'class'    => array( 'form-row-wide' ),
				'priority' => 90,
			),
			'billing_phone'      => array(
				'label'    => __( 'Phone', 'synantix-checkout-fields' ),
				'type'     => 'tel',
				'required' => true,
				'class'    => array( 'form-row-wide' ),
				'priority' => 100,
			),
			'billing_email'      => array(
				'label'    => __( 'Email address', 'synantix-checkout-fields' ),
				'type'     => 'email',
				'required' => true,
				'class'    => array( 'form-row-wide' ),
				'priority' => 110,
			),
		);

		$shipping = array(
			'shipping_first_name' => array(
				'label'    => __( 'First name', 'synantix-checkout-fields' ),
				'required' => true,
				'class'    => array( 'form-row-first' ),
				'priority' => 10,
			),
			'shipping_last_name'  => array(
				'label'    => __( 'Last name', 'synantix-checkout-fields' ),
				'required' => true,
				'class'    => array( 'form-row-last' ),
				'priority' => 20,
			),
			'shipping_company'    => array(
				'label'    => __( 'Company', 'synantix-checkout-fields' ),
				'required' => false,
				'class'    => array( 'form-row-wide' ),
				'priority' => 30,
			),
			'shipping_country'    => array(
				'label'    => __( 'Country / Region', 'synantix-checkout-fields' ),
				'type'     => 'country',
				'required' => true,
				'class'    => array( 'form-row-wide' ),
				'priority' => 40,
			),
			'shipping_address_1'  => array(
				'label'    => __( 'Street address', 'synantix-checkout-fields' ),
				'required' => true,
				'class'    => array( 'form-row-wide' ),
				'priority' => 50,
			),
			'shipping_address_2'  => array(
				'label'    => __( 'Apartment, suite, etc.', 'synantix-checkout-fields' ),
				'required' => false,
				'class'    => array( 'form-row-wide' ),
				'priority' => 60,
			),
			'shipping_state'      => array(
				'label'    => __( 'State / Region', 'synantix-checkout-fields' ),
				'type'     => 'state',
				'required' => true,
				'class'    => array( 'form-row-wide' ),
				'priority' => 70,
			),
			'shipping_city'       => array(
				'label'    => __( 'Town / City', 'synantix-checkout-fields' ),
				'required' => true,
				'class'    => array( 'form-row-wide' ),
				'priority' => 80,
			),
			'shipping_postcode'   => array(
				'label'    => __( 'Postcode / ZIP', 'synantix-checkout-fields' ),
				'required' => false,
				'class'    => array( 'form-row-wide' ),
				'priority' => 90,
			),
		);

		$order = array(
			'order_comments' => array(
				'label'    => __( 'Order notes', 'synantix-checkout-fields' ),
				'type'     => 'textarea',
				'required' => false,
				'class'    => array( 'notes' ),
				'priority' => 10,
			),
		);

		return array(
			'billing'  => self::normalize_wc_section( $billing, 'billing' ),
			'shipping' => self::normalize_wc_section( $shipping, 'shipping' ),
			'order'    => self::normalize_wc_section( $order, 'order' ),
		);
	}

	/**
	 * Convert WC associative array fields into normalized indexed list.
	 *
	 * @param array<string, array<string, mixed>> $wc_fields Raw WC fields.
	 * @param string                              $section   Section slug.
	 * @return array<int, array<string, mixed>>
	 */
	public static function normalize_wc_section( $wc_fields, $section ) {
		$core_keys = self::core_field_keys();
		$core_list = isset( $core_keys[ $section ] ) ? $core_keys[ $section ] : array();
		$result    = array();
		$order_idx = 10;

		foreach ( $wc_fields as $key => $raw ) {
			$classes = isset( $raw['class'] ) && is_array( $raw['class'] ) ? $raw['class'] : array();
			$width   = 'full';
			if ( in_array( 'form-row-first', $classes, true ) ) {
				$width = 'half-first';
			} elseif ( in_array( 'form-row-last', $classes, true ) ) {
				$width = 'half-last';
			}

			$extra_classes = array_values( array_diff( $classes, array( 'form-row-first', 'form-row-last', 'form-row-wide' ) ) );

			$type = isset( $raw['type'] ) ? $raw['type'] : 'text';
			if ( 'billing_email' === $key ) {
				$type = 'email';
			} elseif ( 'billing_phone' === $key ) {
				$type = 'tel';
			}

			$options = array();
			if ( ! empty( $raw['options'] ) && is_array( $raw['options'] ) ) {
				foreach ( $raw['options'] as $opt_val => $opt_label ) {
					$options[] = array(
						'value' => (string) $opt_val,
						'label' => (string) $opt_label,
					);
				}
			}

			$result[] = self::normalize_field(
				array(
					'key'         => $key,
					'section'     => $section,
					'type'        => $type,
					'label'       => isset( $raw['label'] ) ? wp_strip_all_tags( (string) $raw['label'] ) : $key,
					'placeholder' => isset( $raw['placeholder'] ) ? (string) $raw['placeholder'] : '',
					'default'     => isset( $raw['default'] ) ? (string) $raw['default'] : '',
					'description' => isset( $raw['description'] ) ? (string) $raw['description'] : '',
					'required'    => ! empty( $raw['required'] ),
					'enabled'     => true,
					'width'       => $width,
					'priority'    => isset( $raw['priority'] ) ? absint( $raw['priority'] ) : $order_idx,
					'class'       => $extra_classes,
					'validate'    => isset( $raw['validate'] ) && is_array( $raw['validate'] ) ? $raw['validate'] : array(),
					'options'     => $options,
					'is_core'     => in_array( $key, $core_list, true ),
				)
			);

			$order_idx += 10;
		}

		usort(
			$result,
			function ( $a, $b ) {
				return (int) $a['priority'] <=> (int) $b['priority'];
			}
		);

		return $result;
	}

	/**
	 * Normalize a single field structure with safe defaults.
	 *
	 * @param array<string, mixed> $field Raw field definition.
	 * @return array<string, mixed>
	 */
	public static function normalize_field( $field ) {
		$defaults = array(
			'key'              => '',
			'section'          => 'billing',
			'type'             => 'text',
			'label'            => '',
			'placeholder'      => '',
			'default'          => '',
			'description'      => '',
			'html_content'     => '',
			'required'         => false,
			'enabled'          => true,
			'width'            => 'full',
			'priority'         => 10,
			'class'            => array(),
			'validate'         => array(),
			'options'          => array(),
			'custom_attrs'     => array(),
			'is_core'          => false,
			'show_in_email'    => true,
			'show_in_order'    => true,
			'show_in_thankyou' => true,
			'conditions'       => array(
				'enabled' => false,
				'match'   => 'all',
				'rules'   => array(),
			),
			'fee'              => array(
				'enabled'     => false,
				'type'        => 'fixed',
				'amount'      => 0,
				'label'       => '',
				'taxable'     => false,
				'option_fees' => array(),
			),
		);

		$merged = array_merge( $defaults, $field );

		$merged['key']      = sanitize_key( (string) $merged['key'] );
		$merged['section']  = sanitize_key( (string) $merged['section'] );
		$merged['type']     = sanitize_key( (string) $merged['type'] );
		$merged['priority'] = absint( $merged['priority'] );
		$merged['required'] = (bool) $merged['required'];
		$merged['enabled']  = (bool) $merged['enabled'];
		$merged['is_core']  = (bool) $merged['is_core'];

		if ( ! in_array( $merged['width'], array( 'half-first', 'half-last', 'full' ), true ) ) {
			$merged['width'] = 'full';
		}

		$merged['show_in_email']    = (bool) $merged['show_in_email'];
		$merged['show_in_order']    = (bool) $merged['show_in_order'];
		$merged['show_in_thankyou'] = (bool) $merged['show_in_thankyou'];

		return $merged;
	}

	/**
	 * Retrieve saved settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings() {
		$saved = get_option( CCWC_OPTION_KEY, null );

		if ( ! is_array( $saved ) || empty( $saved['fields'] ) ) {
			$defaults = self::get_wc_default_fields();
			return array(
				'version'         => CCWC_VERSION,
				'fields'          => $defaults,
				'custom_sections' => array(),
				'preferences'     => array(
					'delete_on_uninstall' => false,
					'hide_guide'          => false,
				),
			);
		}

		$saved['fields']          = is_array( $saved['fields'] ) ? $saved['fields'] : array();
		$saved['custom_sections'] = isset( $saved['custom_sections'] ) && is_array( $saved['custom_sections'] ) ? $saved['custom_sections'] : array();
		$saved['preferences']     = isset( $saved['preferences'] ) && is_array( $saved['preferences'] ) ? $saved['preferences'] : array();

		if ( function_exists( 'WC' ) && WC()->countries && function_exists( 'did_action' ) && did_action( 'woocommerce_init' ) ) {
			$synced = self::sync_with_live_wc_fields( $saved );
			$saved  = $synced['settings'];
		}

		return $saved;
	}

	/**
	 * Synchronize saved settings with live WooCommerce & third-party plugin fields (e.g. BlueExpress).
	 * Adds missing core/plugin fields and keeps specialized dynamic types (like 'city', 'state', 'country')
	 * without discarding user customizations or custom sections.
	 *
	 * @param array<string, mixed> $saved Current settings array.
	 * @return array{settings: array<string, mixed>, added_count: int, updated_count: int}
	 */
	public static function sync_with_live_wc_fields( $saved ) {
		static $is_syncing = false;
		if ( $is_syncing ) {
			return array(
				'settings'      => $saved,
				'added_count'   => 0,
				'updated_count' => 0,
			);
		}

		$is_syncing    = true;
		$added_count   = 0;
		$updated_count = 0;

		try {
			$live_sections = self::get_wc_default_fields();
			$system_types  = array( 'city', 'country', 'state' );

			foreach ( array( 'billing', 'shipping', 'order' ) as $section ) {
				if ( empty( $live_sections[ $section ] ) || ! is_array( $live_sections[ $section ] ) ) {
					continue;
				}
				if ( ! isset( $saved['fields'][ $section ] ) || ! is_array( $saved['fields'][ $section ] ) ) {
					$saved['fields'][ $section ] = array();
				}

				$existing_by_key = array();
				foreach ( $saved['fields'][ $section ] as $idx => $sf ) {
					if ( ! empty( $sf['key'] ) ) {
						$existing_by_key[ $sf['key'] ] = $idx;
					}
				}

				foreach ( $live_sections[ $section ] as $live_field ) {
					$lkey = $live_field['key'];
					if ( '' === $lkey ) {
						continue;
					}

					if ( ! isset( $existing_by_key[ $lkey ] ) ) {
						$saved['fields'][ $section ][] = $live_field;
						$existing_by_key[ $lkey ]      = count( $saved['fields'][ $section ] ) - 1;
						++$added_count;
					} else {
						$idx        = $existing_by_key[ $lkey ];
						$saved_item = $saved['fields'][ $section ][ $idx ];

						// Keep dynamic system types (e.g. BlueExpress 'city' selector) synced cleanly.
						if ( in_array( $live_field['type'], $system_types, true ) && ( $saved_item['type'] ?? 'text' ) === 'text' ) {
							$saved['fields'][ $section ][ $idx ]['type'] = $live_field['type'];
							++$updated_count;
						}
						if ( ! empty( $live_field['is_core'] ) && empty( $saved_item['is_core'] ) ) {
							$saved['fields'][ $section ][ $idx ]['is_core'] = true;
						}
					}
				}
			}
		} finally {
			$is_syncing = false;
		}

		return array(
			'settings'      => $saved,
			'added_count'   => $added_count,
			'updated_count' => $updated_count,
		);
	}

	/**
	 * Recursively sanitize a nested array of scalars (limited depth, text only).
	 *
	 * @param mixed $value Raw value.
	 * @param int   $depth Remaining depth.
	 * @return mixed
	 */
	public static function sanitize_deep( $value, $depth = 4 ) {
		if ( is_array( $value ) ) {
			if ( $depth <= 0 ) {
				return array();
			}
			$out = array();
			foreach ( array_slice( $value, 0, 200, true ) as $k => $v ) {
				$out[ is_int( $k ) ? $k : sanitize_key( (string) $k ) ] = self::sanitize_deep( $v, $depth - 1 );
			}
			return $out;
		}
		if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) ) {
			return $value;
		}
		return sanitize_text_field( (string) $value );
	}

	/**
	 * Sanitize entire settings payload before persisting.
	 *
	 * @param array<string, mixed> $payload Incoming data.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( $payload ) {
		$clean = array(
			'version'         => CCWC_VERSION,
			'fields'          => array(),
			'custom_sections' => array(),
			'preferences'     => array(
				'delete_on_uninstall' => ! empty( $payload['preferences']['delete_on_uninstall'] ),
				'hide_guide'          => ! empty( $payload['preferences']['hide_guide'] ),
			),
		);

		$core_all = array();
		foreach ( self::core_field_keys() as $sec_keys ) {
			$core_all = array_merge( $core_all, $sec_keys );
		}

		if ( ! empty( $payload['fields'] ) && is_array( $payload['fields'] ) ) {
			foreach ( $payload['fields'] as $section_id => $section_fields ) {
				$section_id = sanitize_key( (string) $section_id );
				if ( '' === $section_id || ! is_array( $section_fields ) ) {
					continue;
				}
				$clean['fields'][ $section_id ] = array();
				$priority                       = 10;

				foreach ( $section_fields as $raw_field ) {
					if ( ! is_array( $raw_field ) || empty( $raw_field['key'] ) ) {
						continue;
					}
					$key = sanitize_key( (string) $raw_field['key'] );
					// Keys starting with "_" are reserved for internal order meta.
					if ( '' === $key || 0 === strpos( $key, '_' ) ) {
						continue;
					}

					$classes = array();
					if ( ! empty( $raw_field['class'] ) ) {
						$raw_classes = is_array( $raw_field['class'] ) ? $raw_field['class'] : explode( ' ', (string) $raw_field['class'] );
						foreach ( $raw_classes as $cls ) {
							$cls = sanitize_html_class( trim( (string) $cls ) );
							if ( '' !== $cls ) {
								$classes[] = $cls;
							}
						}
					}

					$options = array();
					if ( ! empty( $raw_field['options'] ) && is_array( $raw_field['options'] ) ) {
						foreach ( $raw_field['options'] as $opt ) {
							if ( ! is_array( $opt ) ) {
								continue;
							}
							$val = isset( $opt['value'] ) ? sanitize_text_field( (string) $opt['value'] ) : '';
							$lbl = isset( $opt['label'] ) ? sanitize_text_field( (string) $opt['label'] ) : $val;
							if ( '' !== $val || '' !== $lbl ) {
								$options[] = array(
									'value' => $val,
									'label' => $lbl,
								);
							}
						}
					}

					$custom_attrs = array();
					if ( ! empty( $raw_field['custom_attrs'] ) && is_array( $raw_field['custom_attrs'] ) ) {
						foreach ( $raw_field['custom_attrs'] as $ak => $av ) {
							$custom_attrs[ sanitize_key( (string) $ak ) ] = sanitize_text_field( (string) $av );
						}
					}

					$clean_field = self::normalize_field(
						array(
							'key'              => $key,
							'section'          => $section_id,
							'type'             => isset( $raw_field['type'] ) ? sanitize_key( (string) $raw_field['type'] ) : 'text',
							'label'            => isset( $raw_field['label'] ) ? sanitize_text_field( (string) $raw_field['label'] ) : '',
							'placeholder'      => isset( $raw_field['placeholder'] ) ? sanitize_text_field( (string) $raw_field['placeholder'] ) : '',
							'default'          => isset( $raw_field['default'] ) ? sanitize_text_field( (string) $raw_field['default'] ) : '',
							'description'      => isset( $raw_field['description'] ) ? sanitize_text_field( (string) $raw_field['description'] ) : '',
							'html_content'     => isset( $raw_field['html_content'] ) ? wp_kses_post( (string) $raw_field['html_content'] ) : '',
							'required'         => ! empty( $raw_field['required'] ),
							'enabled'          => isset( $raw_field['enabled'] ) ? (bool) $raw_field['enabled'] : true,
							'width'            => isset( $raw_field['width'] ) ? sanitize_key( (string) $raw_field['width'] ) : 'full',
							'priority'         => $priority,
							'class'            => $classes,
							'validate'         => isset( $raw_field['validate'] ) && is_array( $raw_field['validate'] ) ? array_values( array_intersect( array_map( 'sanitize_key', $raw_field['validate'] ), array( 'email', 'phone', 'tel', 'postcode', 'state', 'number' ) ) ) : array(),
							'options'          => $options,
							'custom_attrs'     => $custom_attrs,
							'is_core'          => in_array( $key, $core_all, true ),
							'show_in_email'    => isset( $raw_field['show_in_email'] ) ? (bool) $raw_field['show_in_email'] : true,
							'show_in_order'    => isset( $raw_field['show_in_order'] ) ? (bool) $raw_field['show_in_order'] : true,
							'show_in_thankyou' => isset( $raw_field['show_in_thankyou'] ) ? (bool) $raw_field['show_in_thankyou'] : true,
							'conditions'       => isset( $raw_field['conditions'] ) && is_array( $raw_field['conditions'] ) ? self::sanitize_deep( $raw_field['conditions'] ) : array(),
							'fee'              => isset( $raw_field['fee'] ) && is_array( $raw_field['fee'] ) ? self::sanitize_deep( $raw_field['fee'] ) : array(),
						)
					);

					$clean['fields'][ $section_id ][] = $clean_field;
					$priority                        += 10;
				}
			}
		}

		foreach ( array( 'billing', 'shipping', 'order' ) as $base_sec ) {
			if ( ! isset( $clean['fields'][ $base_sec ] ) ) {
				$clean['fields'][ $base_sec ] = array();
			}
		}

		return apply_filters( 'ccwc_sanitize_settings', $clean, $payload );
	}

	/**
	 * Recursively sanitize a decoded JSON payload: keys with sanitize_key(),
	 * HTML content with wp_kses_post(), every other string as plain text
	 * (line breaks kept), and non-string scalars cast to safe types.
	 *
	 * @param mixed  $value Decoded value.
	 * @param string $key   Key of the value in its parent array.
	 * @return mixed
	 */
	public static function sanitize_payload( $value, $key = '' ) {
		if ( is_array( $value ) ) {
			$out = array();
			foreach ( $value as $k => $v ) {
				$clean_key         = is_int( $k ) ? $k : sanitize_key( (string) $k );
				$out[ $clean_key ] = self::sanitize_payload( $v, (string) $clean_key );
			}
			return $out;
		}
		if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) ) {
			return $value;
		}
		if ( is_string( $value ) ) {
			return 'html_content' === $key ? wp_kses_post( $value ) : sanitize_textarea_field( $value );
		}
		return '';
	}
}
