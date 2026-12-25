<?php
/**
 * Field type definitions & registry.
 *
 * @package Checkout_Control_WC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Field type definitions and registry.
 */
class CCWC_Field_Registry {

	/**
	 * Return all registered field types. Add-ons can register more through the `ccwc_field_types` filter.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_field_types() {
		$free_types = array(
			'text'     => array(
				'label'            => __( 'Short text', 'synantix-checkout-fields' ),
				'category'         => 'basic',
				'is_pro'           => false,
				'has_options'      => false,
				'is_input'         => true,
				'supports_default' => true,
			),
			'textarea' => array(
				'label'            => __( 'Text area', 'synantix-checkout-fields' ),
				'category'         => 'basic',
				'is_pro'           => false,
				'has_options'      => false,
				'is_input'         => true,
				'supports_default' => true,
			),
			'number'   => array(
				'label'            => __( 'Number', 'synantix-checkout-fields' ),
				'category'         => 'basic',
				'is_pro'           => false,
				'has_options'      => false,
				'is_input'         => true,
				'supports_default' => true,
			),
			'email'    => array(
				'label'            => __( 'Email', 'synantix-checkout-fields' ),
				'category'         => 'basic',
				'is_pro'           => false,
				'has_options'      => false,
				'is_input'         => true,
				'supports_default' => true,
			),
			'tel'      => array(
				'label'            => __( 'Phone', 'synantix-checkout-fields' ),
				'category'         => 'basic',
				'is_pro'           => false,
				'has_options'      => false,
				'is_input'         => true,
				'supports_default' => true,
			),
			'select'   => array(
				'label'            => __( 'Dropdown list', 'synantix-checkout-fields' ),
				'category'         => 'choice',
				'is_pro'           => false,
				'has_options'      => true,
				'is_input'         => true,
				'supports_default' => true,
			),
			'radio'    => array(
				'label'            => __( 'Radio buttons', 'synantix-checkout-fields' ),
				'category'         => 'choice',
				'is_pro'           => false,
				'has_options'      => true,
				'is_input'         => true,
				'supports_default' => true,
			),
			'checkbox' => array(
				'label'            => __( 'Checkbox', 'synantix-checkout-fields' ),
				'category'         => 'choice',
				'is_pro'           => false,
				'has_options'      => false,
				'is_input'         => true,
				'supports_default' => true,
			),
			'hidden'   => array(
				'label'            => __( 'Hidden field', 'synantix-checkout-fields' ),
				'category'         => 'advanced',
				'is_pro'           => false,
				'has_options'      => false,
				'is_input'         => true,
				'supports_default' => true,
			),
			'heading'  => array(
				'label'            => __( 'Heading / Divider', 'synantix-checkout-fields' ),
				'category'         => 'layout',
				'is_pro'           => false,
				'has_options'      => false,
				'is_input'         => false,
				'supports_default' => false,
			),
			'html'     => array(
				'label'            => __( 'HTML info block', 'synantix-checkout-fields' ),
				'category'         => 'layout',
				'is_pro'           => false,
				'has_options'      => false,
				'is_input'         => false,
				'supports_default' => false,
			),
			'country'  => array(
				'label'            => __( 'Country (WooCommerce)', 'synantix-checkout-fields' ),
				'category'         => 'wc',
				'is_pro'           => false,
				'has_options'      => false,
				'is_input'         => true,
				'supports_default' => true,
				'system_only'      => true,
			),
			'state'    => array(
				'label'            => __( 'State / Region (WooCommerce)', 'synantix-checkout-fields' ),
				'category'         => 'wc',
				'is_pro'           => false,
				'has_options'      => false,
				'is_input'         => true,
				'supports_default' => true,
				'system_only'      => true,
			),
			'city'     => array(
				'label'            => __( 'Dynamic city selector (WooCommerce / shipping)', 'synantix-checkout-fields' ),
				'category'         => 'wc',
				'is_pro'           => false,
				'has_options'      => false,
				'is_input'         => true,
				'supports_default' => true,
				'system_only'      => true,
			),
		);

		return apply_filters( 'ccwc_field_types', $free_types );
	}

	/**
	 * Check whether a type is a non-input decorative/layout element.
	 *
	 * @param string $type Field type slug.
	 * @return bool
	 */
	public static function is_layout_type( $type ) {
		return in_array( $type, array( 'heading', 'html' ), true );
	}
}
