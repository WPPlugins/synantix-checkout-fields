<?php
/**
 * Display custom checkout fields in Admin Orders (HPOS), Emails, and Thank You page.
 *
 * @package Checkout_Control_WC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shows custom checkout fields in orders, emails and the thank-you page.
 */
class CCWC_Order_Display {

	/**
	 * Register hooks.
	 */
	public function __construct() {
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'render_admin_order_fields' ), 20 );
		add_filter( 'woocommerce_email_order_meta_fields', array( $this, 'add_email_order_meta_fields' ), 20, 3 );
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'render_thankyou_order_fields' ), 20 );
	}

	/**
	 * Retrieve snapshot fields from WC_Order meta (HPOS safe).
	 *
	 * @param \WC_Order $order Order object.
	 * @return array<string, array<string, mixed>>
	 */
	private function get_order_snapshot( $order ) {
		if ( ! $order instanceof \WC_Order ) {
			return array();
		}
		$snapshot = $order->get_meta( '_ccwc_order_fields_snapshot', true );
		return is_array( $snapshot ) ? $snapshot : array();
	}

	/**
	 * Format a stored value safely for display.
	 *
	 * @param array<string, mixed> $item Snapshot field entry.
	 * @return string
	 */
	private function format_output_html( $item ) {
		$display = isset( $item['display_value'] ) ? (string) $item['display_value'] : '';

		// Add-ons can render the field types they register (e.g. links or swatches).
		$custom = apply_filters( 'ccwc_order_field_html', null, $item );
		if ( null !== $custom ) {
			return $custom;
		}

		return nl2br( esc_html( $display ) );
	}

	/**
	 * Render custom fields in WP Admin Order detail screen.
	 *
	 * @param \WC_Order $order Order object.
	 */
	public function render_admin_order_fields( $order ) {
		$snapshot = $this->get_order_snapshot( $order );
		if ( empty( $snapshot ) ) {
			return;
		}

		$items = array_filter(
			$snapshot,
			function ( $item ) {
				return ! empty( $item['show_in_order'] ) && '' !== (string) $item['display_value'];
			}
		);

		if ( empty( $items ) ) {
			return;
		}

		echo '<div class="ccwc-admin-order-meta" style="margin-top:16px;padding:12px 14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;">';
		echo '<h4 style="margin:0 0 8px;font-size:13px;font-weight:700;color:#0f172a;">' . esc_html__( 'Additional fields (Checkout Fields)', 'synantix-checkout-fields' ) . '</h4>';
		foreach ( $items as $item ) {
			echo '<p style="margin:4px 0;font-size:12.5px;color:#334155;">';
			echo '<strong>' . esc_html( $item['label'] ? $item['label'] : $item['key'] ) . ':</strong> ';
			echo wp_kses_post( $this->format_output_html( $item ) );
			echo '</p>';
		}
		echo '</div>';
	}

	/**
	 * Inject custom fields into WooCommerce order emails.
	 *
	 * @param array<string, mixed> $fields        Existing email meta fields.
	 * @param bool                 $sent_to_admin Whether the email goes to the admin.
	 * @param \WC_Order            $order         Order object.
	 * @return array<string, mixed>
	 */
	public function add_email_order_meta_fields( $fields, $sent_to_admin, $order ) {
		$snapshot = $this->get_order_snapshot( $order );
		if ( empty( $snapshot ) ) {
			return $fields;
		}

		foreach ( $snapshot as $key => $item ) {
			if ( empty( $item['show_in_email'] ) || '' === (string) $item['display_value'] ) {
				continue;
			}
			$fields[ 'ccwc_' . $key ] = array(
				'label' => $item['label'] ? $item['label'] : $key,
				'value' => $item['display_value'],
			);
		}

		return $fields;
	}

	/**
	 * Display custom fields on Thank You & My Account View Order page.
	 *
	 * @param \WC_Order $order Order object.
	 */
	public function render_thankyou_order_fields( $order ) {
		$snapshot = $this->get_order_snapshot( $order );
		if ( empty( $snapshot ) ) {
			return;
		}

		$items = array_filter(
			$snapshot,
			function ( $item ) {
				return ! empty( $item['show_in_thankyou'] ) && '' !== (string) $item['display_value'];
			}
		);

		if ( empty( $items ) ) {
			return;
		}

		echo '<section class="ccwc-order-details-section" style="margin-top:24px;">';
		echo '<h2 class="woocommerce-order-details__title">' . esc_html__( 'Additional order information', 'synantix-checkout-fields' ) . '</h2>';
		echo '<table class="woocommerce-table woocommerce-table--custom-fields shop_table custom_fields">';
		echo '<tbody>';
		foreach ( $items as $item ) {
			echo '<tr>';
			echo '<th scope="row">' . esc_html( $item['label'] ? $item['label'] : $item['key'] ) . '</th>';
			echo '<td>' . wp_kses_post( $this->format_output_html( $item ) ) . '</td>';
			echo '</tr>';
		}
		echo '</tbody>';
		echo '</table>';
		echo '</section>';
	}
}
